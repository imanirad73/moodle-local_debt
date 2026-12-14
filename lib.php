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

/**
 * Callbacks that core still looks up in lib.php.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Refuses courses and activities to users with an outstanding balance.
 *
 * Called by require_login() after the user passed every other check.
 *
 * @param stdClass|int|null $courseorid
 * @param bool|null $autologinguest
 * @param stdClass|cm_info|null $cm
 * @param bool|null $setwantsurltome
 * @param bool|null $preventredirect
 */
function local_debt_after_require_login(
    $courseorid = null,
    $autologinguest = null,
    $cm = null,
    $setwantsurltome = null,
    $preventredirect = null
): void {
    \local_debt\local\access::after_require_login($courseorid, $cm, (bool) $preventredirect);
}

/**
 * Refuses web service and AJAX functions to users with an outstanding balance, except the allowed ones.
 *
 * Called by core before every external function. Never replaces the function: it either throws or returns false.
 *
 * @param stdClass $externalfunctioninfo Function description, with the name in ->name.
 * @param array $params
 * @return bool Always false, so that the function runs normally when allowed.
 */
function local_debt_override_webservice_execution($externalfunctioninfo, $params) {
    \local_debt\local\access::check_external_function((string) $externalfunctioninfo->name);
    return false;
}

/**
 * Adds the balance of a user to their profile.
 *
 * @param \core_user\output\myprofile\tree $tree
 * @param stdClass $user The user whose profile is shown.
 * @param bool $iscurrentuser
 * @param stdClass|null $course
 */
function local_debt_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course): void {
    global $USER;
    if (isguestuser($user) || !isloggedin()) {
        return;
    }
    $context = \context_system::instance();
    if (has_capability('local/debt:view', $context)) {
        $url = new moodle_url('/local/debt/user.php', ['id' => $user->id]);
    } else if ($iscurrentuser && \local_debt\manager::has_debt($user->id)) {
        $url = \local_debt\local\access::get_pay_url();
    } else if (
        !$iscurrentuser && \local_debt\manager::has_debt($user->id)
            && \local_debt\local\payment_request::can_pay_for((int) $USER->id, (int) $user->id)
    ) {
        // A parent viewing the profile of their child.
        $url = new moodle_url('/local/debt/pay.php', ['userid' => $user->id]);
    } else {
        return;
    }

    $balances = \local_debt\manager::get_balances($user->id);
    $parts = [];
    foreach ($balances as $balance) {
        $parts[] = \local_debt\manager::format_amount((float) $balance->amount, $balance->currency);
    }
    $content = $parts ? implode(', ', $parts) : get_string('nobalance', 'local_debt');

    $category = new \core_user\output\myprofile\category(
        'local_debt',
        get_string('pluginname', 'local_debt'),
        'contact'
    );
    $tree->add_category($category);
    $tree->add_node(new \core_user\output\myprofile\node(
        'local_debt',
        'balance',
        get_string('outstandingbalance', 'local_debt'),
        null,
        $url,
        $content
    ));
}
