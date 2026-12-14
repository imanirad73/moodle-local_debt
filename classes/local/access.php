<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_debt\local;

use context;
use context_course;
use context_module;
use context_system;
use local_debt\manager;
use moodle_page;
use moodle_url;

/**
 * Decides whether a user with an outstanding balance may open a page, and enforces it.
 *
 * Two checks work together:
 * - after require_login() for a course or an activity, the user is sent to the payment page
 *   (or gets an exception for AJAX, web service and file requests);
 * - before the headers of any other page are sent, pages that are not on the allowed list redirect.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /** @var string[] Pages that stay open whatever the setting says, so that login, policies and payment keep working. */
    public const ALWAYS_ALLOWED = [
        '/local/debt/*',
        '/login/*',
        '/payment/*',
        '/admin/tool/policy/*',
        '/admin/tool/mfa/*',
        '/user/policy.php',
        '/user/edit.php',
        '/user/contactsitesupport.php',
        '/admin/tool/dataprivacy/*',
        '/message/output/popup/notifications.php',
    ];

    /** @var string[] Default value of the allowedpaths setting. */
    public const DEFAULT_ALLOWED = [
        '/my/',
        '/user/profile.php',
        '/user/preferences.php',
        '/user/language.php',
    ];

    /**
     * @var string[] Web service and AJAX functions a debtor may call: payment, login, policies, notifications and
     * what the pages that stay open need. A name ending in '*' matches every function that starts with it.
     */
    public const ALLOWED_FUNCTIONS = [
        'core_payment_*',
        'paygw_*',
        'tool_policy_*',
        'tool_mobile_*',
        'tool_mfa_*',
        'core_auth_*',
        'core_session_*',
        'core_output_*',
        'core_get_string',
        'core_get_strings',
        'core_get_component_strings',
        'core_get_user_dates',
        'core_fetch_notifications',
        'core_webservice_get_site_info',
        'message_popup_*',
        'core_message_get_messages',
        'core_message_get_unread_notification_count',
        'core_message_mark_notification_read',
        'core_message_mark_all_notifications_as_read',
        'core_user_get_user_preferences',
        'core_user_set_user_preferences',
        'core_user_update_user_preferences',
        'core_user_update_picture',
        'core_user_view_user_profile',
        // Read-only lists shown by the blocks of the dashboard, which stays open. What they list stays blocked.
        'core_calendar_get_action_events_by_timesort',
        'core_calendar_get_action_events_by_courses',
        'core_calendar_get_calendar_monthly_view',
        'core_calendar_get_calendar_upcoming_view',
        'core_course_get_enrolled_courses_by_timeline_classification',
        'core_course_get_recent_courses',
        'block_recentlyaccesseditems_get_recent_items',
        'block_starredcourses_get_starred_courses',
        // Interface helpers.
        'tool_usertours_*',
        'media_videojs_get_language',
    ];

    /**
     * Whether blocking is switched on.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        $enabled = get_config('local_debt', 'enabled');
        return $enabled === false || !empty($enabled);
    }

    /**
     * Returns the URL of the payment page.
     *
     * @return moodle_url
     */
    public static function get_pay_url(): moodle_url {
        return new moodle_url('/local/debt/pay.php');
    }

    /**
     * Returns the patterns of the pages a debtor may open.
     *
     * @return string[]
     */
    public static function get_allowed_paths(): array {
        $setting = get_config('local_debt', 'allowedpaths');
        $lines = $setting === false ? self::DEFAULT_ALLOWED : preg_split('/\R/', (string) $setting);
        $paths = self::ALWAYS_ALLOWED;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $paths[] = $line;
        }
        return array_values(array_unique($paths));
    }

    /**
     * Whether a debtor may open the page at this path.
     *
     * A pattern ending in '*' matches every path that starts with it, '/dir/' matches '/dir/index.php',
     * any other pattern must match exactly.
     *
     * @param string $path Path relative to wwwroot, such as '/my/index.php'.
     * @return bool
     */
    public static function is_path_allowed(string $path): bool {
        $path = self::normalise_path($path);
        foreach (self::get_allowed_paths() as $pattern) {
            if (str_ends_with($pattern, '*')) {
                if (str_starts_with($path, substr($pattern, 0, -1))) {
                    return true;
                }
            } else if ($path === self::normalise_path($pattern)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns the path of a URL on this site relative to wwwroot, without the query string.
     *
     * @param moodle_url $url
     * @return string|null Null for URLs outside this site.
     */
    public static function local_path(moodle_url $url): ?string {
        try {
            $local = $url->out_as_local_url(false);
        } catch (\coding_exception $e) {
            return null;
        }
        return self::normalise_path($local);
    }

    /**
     * Whether the user keeps access while having a balance.
     *
     * Site administrators and users with local/debt:exempt in the system context are always exempt. In a course,
     * the capability is checked in that course (a teacher can teach while a debt blocks the courses they study in).
     * Elsewhere, the capability in any course is enough.
     *
     * @param int $userid
     * @param context|null $context The context of the page, null for site-level pages.
     * @return bool
     */
    public static function is_exempt(int $userid, ?context $context = null): bool {
        if (is_siteadmin($userid)) {
            return true;
        }
        if (has_capability('local/debt:exempt', context_system::instance(), $userid)) {
            return true;
        }
        $coursecontext = $context ? $context->get_course_context(false) : false;
        if ($coursecontext && $coursecontext->instanceid != SITEID) {
            return has_capability('local/debt:exempt', $context, $userid);
        }
        return !empty(get_user_capability_course('local/debt:exempt', $userid, false, '', '', 1));
    }

    /**
     * Whether an overdue payment blocks the user, unless a pass lets them keep access for now.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_blocked(int $userid): bool {
        return manager::has_overdue_debt($userid) && !manager::get_pass($userid);
    }

    /**
     * Whether require_login() for this course or activity must be refused to the user.
     *
     * @param int $userid
     * @param mixed $courseorid Course object or id, as passed to require_login().
     * @param \stdClass|\cm_info|null $cm
     * @return bool
     */
    public static function must_block_course(int $userid, $courseorid, $cm): bool {
        if (!self::is_enabled()) {
            return false;
        }
        if ($cm) {
            $context = context_module::instance($cm->id, IGNORE_MISSING);
        } else {
            $courseid = is_object($courseorid) ? (int) $courseorid->id : (int) $courseorid;
            if ($courseid <= 0 || $courseid == SITEID) {
                return false;
            }
            $context = context_course::instance($courseid, IGNORE_MISSING);
        }
        if (!$context) {
            return false;
        }
        $coursecontext = $context->get_course_context(false);
        $courseid = $coursecontext ? (int) $coursecontext->instanceid : 0;
        $blocked = manager::has_overdue_debt($userid)
            || ($courseid && in_array($courseid, manager::get_blocked_courses($userid), true));
        if (!$blocked || manager::get_pass($userid)) {
            return false;
        }
        return !self::is_exempt($userid, $context);
    }

    /**
     * Called after require_login() succeeds.
     *
     * @param mixed $courseorid
     * @param \stdClass|\cm_info|null $cm
     * @param bool $preventredirect
     */
    public static function after_require_login($courseorid, $cm, bool $preventredirect): void {
        global $USER;
        if (!self::applies_to_current_user()) {
            return;
        }
        if (!self::must_block_course((int) $USER->id, $courseorid, $cm)) {
            return;
        }
        if ($preventredirect || AJAX_SCRIPT || WS_SERVER) {
            throw new \moodle_exception('accessblocked', 'local_debt', self::get_pay_url());
        }
        redirect(
            self::get_pay_url(),
            get_string('accessblocked', 'local_debt'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }

    /**
     * Called before the HTTP headers of a page are sent.
     *
     * Redirects a debtor away from pages that are not allowed, and shows a reminder on the allowed ones.
     *
     * @param moodle_page $page
     */
    public static function before_http_headers(moodle_page $page): void {
        global $USER;
        if (AJAX_SCRIPT || WS_SERVER || !self::applies_to_current_user() || !self::is_enabled()) {
            return;
        }
        if (in_array($page->pagelayout, ['redirect', 'maintenance'], true)) {
            return;
        }
        $userid = (int) $USER->id;
        if (!manager::has_overdue_debt($userid)) {
            return;
        }

        $url = $page->has_set_url() ? $page->url : new moodle_url(qualified_me());
        $path = self::local_path($url);
        if ($path !== null && self::is_path_allowed($path)) {
            if (!str_starts_with($path, '/local/debt/') && !self::is_exempt($userid, $page->context)) {
                $link = \html_writer::link(self::get_pay_url(), get_string('paynow', 'local_debt'));
                \core\notification::warning(get_string('debtreminder', 'local_debt', $link));
            }
            return;
        }
        if (manager::get_pass($userid) || self::is_exempt($userid, $page->context)) {
            return;
        }
        redirect(
            self::get_pay_url(),
            get_string('accessblocked', 'local_debt'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }

    /**
     * Whether a debtor may call this web service or AJAX function.
     *
     * @param string $functionname
     * @return bool
     */
    public static function is_function_allowed(string $functionname): bool {
        foreach (self::ALLOWED_FUNCTIONS as $pattern) {
            if (str_ends_with($pattern, '*')) {
                if (str_starts_with($functionname, substr($pattern, 0, -1))) {
                    return true;
                }
            } else if ($functionname === $pattern) {
                return true;
            }
        }
        return false;
    }

    /**
     * Called before any web service or AJAX function runs. Refuses functions that are not allowed to debtors.
     *
     * Functions that work on a course call require_login() for it and are refused there too; this check also
     * covers functions that only validate the system context, such as search, calendar or course listings.
     *
     * @param string $functionname
     * @throws \moodle_exception
     */
    public static function check_external_function(string $functionname): void {
        global $USER;
        if (!self::applies_to_current_user() || !self::is_enabled() || self::is_function_allowed($functionname)) {
            return;
        }
        $userid = (int) $USER->id;
        if (self::is_blocked($userid) && !self::is_exempt($userid)) {
            throw new \moodle_exception('accessblocked', 'local_debt', self::get_pay_url());
        }
    }

    /**
     * Whether there is a real logged-in user to check.
     *
     * @return bool
     */
    private static function applies_to_current_user(): bool {
        if (during_initial_install()) {
            return false;
        }
        return isloggedin() && !isguestuser();
    }

    /**
     * Strips the query string and maps a folder to its index.php.
     *
     * @param string $path
     * @return string
     */
    private static function normalise_path(string $path): string {
        $path = preg_replace('/[?#].*$/', '', $path);
        if ($path === '' || $path === null) {
            $path = '/';
        }
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        if (str_ends_with($path, '/')) {
            $path .= 'index.php';
        }
        return $path;
    }
}
