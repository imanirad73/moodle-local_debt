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

use local_debt\manager;

/**
 * Tests for the access rules applied to users with an outstanding balance.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\local\access
 */
final class access_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('notifyusers', 0, 'local_debt');
    }

    /**
     * Paths checked against the default list of allowed pages.
     *
     * @return array
     */
    public static function default_paths_provider(): array {
        return [
            'dashboard folder' => ['/my/', true],
            'dashboard' => ['/my/index.php', true],
            'profile' => ['/user/profile.php', true],
            'edit profile' => ['/user/edit.php', true],
            'login' => ['/login/index.php', true],
            'logout' => ['/login/logout.php', true],
            'pay page' => ['/local/debt/pay.php', true],
            'payment gateway' => ['/payment/gateway/paypal/return.php', true],
            'policies' => ['/admin/tool/policy/index.php', true],
            'site home' => ['/index.php', false],
            'course' => ['/course/view.php', false],
            'activity' => ['/mod/forum/view.php', false],
            'my courses' => ['/my/courses.php', false],
            'similar prefix' => ['/local/debtx/pay.php', false],
        ];
    }

    /**
     * Test the default allowed pages.
     *
     * @dataProvider default_paths_provider
     * @param string $path
     * @param bool $expected
     */
    public function test_default_allowed_paths(string $path, bool $expected): void {
        $this->assertSame($expected, access::is_path_allowed($path));
    }

    public function test_custom_allowed_paths(): void {
        set_config('allowedpaths', "# Comment\n/my/courses.php\n\n/blog/*\n", 'local_debt');
        $this->assertTrue(access::is_path_allowed('/my/courses.php'));
        $this->assertTrue(access::is_path_allowed('/blog/index.php'));
        // The payment pages stay allowed whatever the setting says.
        $this->assertTrue(access::is_path_allowed('/local/debt/pay.php'));
        $this->assertTrue(access::is_path_allowed('/login/logout.php'));
        $this->assertFalse(access::is_path_allowed('/my/index.php'));
    }

    public function test_local_path(): void {
        $this->assertSame('/my/index.php', access::local_path(new \moodle_url('/my/', ['x' => 1])));
        $this->assertSame('/index.php', access::local_path(new \moodle_url('/')));
        $this->assertSame('/course/view.php', access::local_path(new \moodle_url('/course/view.php', ['id' => 2])));
        $this->assertNull(access::local_path(new \moodle_url('https://example.org/my/')));
    }

    public function test_is_exempt(): void {
        $generator = $this->getDataGenerator();
        $course1 = $generator->create_course();
        $course2 = $generator->create_course();
        $student = $generator->create_user();
        $teacher = $generator->create_user();
        $manager = $generator->create_user();
        $generator->enrol_user($student->id, $course1->id, 'student');
        $generator->enrol_user($teacher->id, $course1->id, 'editingteacher');
        $generator->enrol_user($teacher->id, $course2->id, 'student');
        $generator->role_assign('manager', $manager->id, \context_system::instance()->id);

        $ctx1 = \context_course::instance($course1->id);
        $ctx2 = \context_course::instance($course2->id);

        $this->assertTrue(access::is_exempt(get_admin()->id, $ctx2));
        $this->assertTrue(access::is_exempt($manager->id, $ctx2));
        $this->assertFalse(access::is_exempt($student->id, $ctx1));
        $this->assertFalse(access::is_exempt($student->id));

        // A teacher keeps access to the courses they teach and to site pages, not to courses they study in.
        $this->assertTrue(access::is_exempt($teacher->id, $ctx1));
        $this->assertFalse(access::is_exempt($teacher->id, $ctx2));
        $this->assertTrue(access::is_exempt($teacher->id));
    }

    public function test_must_block_course(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $page = $generator->create_module('page', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('page', $page->id);
        $frontpagepage = $generator->create_module('page', ['course' => SITEID]);
        $frontpagecm = get_coursemodule_from_instance('page', $frontpagepage->id);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');

        $this->assertFalse(access::must_block_course($student->id, $course->id, null));

        $item = $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD');
        $this->assertTrue(access::must_block_course($student->id, $course->id, null));
        $this->assertTrue(access::must_block_course($student->id, $course, null));
        $this->assertTrue(access::must_block_course($student->id, $course->id, $cm));
        $this->assertTrue(access::must_block_course($student->id, SITEID, $frontpagecm));
        // Site-level pages are handled by the page check, not here.
        $this->assertFalse(access::must_block_course($student->id, SITEID, null));
        $this->assertFalse(access::must_block_course($student->id, null, null));

        set_config('enabled', 0, 'local_debt');
        $this->assertFalse(access::must_block_course($student->id, $course->id, null));
        set_config('enabled', 1, 'local_debt');

        manager::waive_item($item->id);
        $this->assertFalse(access::must_block_course($student->id, $course->id, null));
    }

    public function test_items_not_yet_due_do_not_block(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $debts = $generator->get_plugin_generator('local_debt');

        // Due in ten days, due today: not blocked yet.
        $debts->charge($student->id, 100, 'USD', time() + 10 * DAYSECS);
        $debts->charge($student->id, 100, 'USD', time() - HOURSECS);
        $this->assertTrue(manager::has_debt($student->id));
        $this->assertFalse(manager::has_overdue_debt($student->id));
        $this->assertFalse(access::must_block_course($student->id, $course->id, null));

        // The due day is over.
        $debts->charge($student->id, 100, 'USD', time() - DAYSECS - HOURSECS);
        $this->assertTrue(access::must_block_course($student->id, $course->id, null));
    }

    public function test_grace_period_delays_blocking(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD', time() - 3 * DAYSECS);

        $this->assertTrue(access::must_block_course($student->id, $course->id, null));
        set_config('gracedays', 7, 'local_debt');
        $this->assertFalse(access::must_block_course($student->id, $course->id, null));
        set_config('gracedays', 1, 'local_debt');
        $this->assertTrue(access::must_block_course($student->id, $course->id, null));
    }

    public function test_after_require_login_throws_when_redirect_is_prevented(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);

        // No debt: nothing happens.
        access::after_require_login($course->id, null, true);

        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('accessblocked', 'local_debt'));
        access::after_require_login($course->id, null, true);
    }

    public function test_after_require_login_ignores_guests_and_exempt_users(): void {
        $this->expectNotToPerformAssertions();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($teacher->id, 100, 'USD');

        $this->setUser($teacher);
        access::after_require_login($course->id, null, true);

        $this->setGuestUser();
        access::after_require_login($course->id, null, true);
    }

    /**
     * Function names checked against the allowed list.
     *
     * @return array
     */
    public static function functions_provider(): array {
        return [
            'payment' => ['core_payment_get_available_gateways', true],
            'gateway' => ['paygw_paypal_create_transaction_complete', true],
            'site info' => ['core_webservice_get_site_info', true],
            'popup notifications' => ['message_popup_get_popup_notifications', true],
            'search' => ['core_search_get_results', false],
            'course contents' => ['core_course_get_contents', false],
            'dashboard timeline' => ['core_calendar_get_action_events_by_timesort', true],
            'calendar events' => ['core_calendar_get_calendar_events', false],
            'forum posts' => ['mod_forum_get_discussion_posts', false],
            'similar prefix' => ['core_paymentx_something', false],
        ];
    }

    /**
     * Test the allowed web service functions.
     *
     * @dataProvider functions_provider
     * @param string $function
     * @param bool $expected
     */
    public function test_is_function_allowed(string $function, bool $expected): void {
        $this->assertSame($expected, access::is_function_allowed($function));
    }

    public function test_external_functions_are_refused_to_debtors(): void {
        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        // AJAX calls need the session key.
        $_POST['sesskey'] = sesskey();

        $result = \core_external\external_api::call_external_function('core_course_get_categories', []);
        $this->assertFalse($result['error']);

        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD');
        $result = \core_external\external_api::call_external_function('core_course_get_categories', []);
        $this->assertTrue($result['error']);
        $this->assertSame('accessblocked', $result['exception']->errorcode);

        $result = \core_external\external_api::call_external_function('core_webservice_get_site_info', []);
        $this->assertFalse($result['error']);
    }

    public function test_before_http_headers_redirects_from_pages_not_allowed(): void {
        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD');

        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/index.php');
        $this->expectException(\moodle_exception::class);
        access::before_http_headers($page);
    }

    public function test_before_http_headers_shows_reminder_on_allowed_pages(): void {
        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);

        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/my/');

        // No balance: nothing to say.
        access::before_http_headers($page);
        $this->assertEmpty(\core\notification::fetch());

        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD');
        access::before_http_headers($page);
        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('/local/debt/pay.php', $notifications[0]->get_message());

        // No reminder on the payment page itself.
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/local/debt/pay.php');
        access::before_http_headers($page);
        $this->assertEmpty(\core\notification::fetch());
    }

    public function test_pass_keeps_access_until_it_expires(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->get_plugin_generator('local_debt')->charge($student->id, 100, 'USD');
        $this->assertTrue(access::is_blocked($student->id));

        manager::set_pass($student->id, time() + DAYSECS, 'Promised to pay on Monday');
        $this->assertFalse(access::is_blocked($student->id));
        $this->assertFalse(access::must_block_course($student->id, $course->id, null));
        $this->setUser($student);
        access::check_external_function('core_course_get_courses');

        manager::set_pass($student->id, time() - 1, 'Over');
        $this->assertTrue(access::must_block_course($student->id, $course->id, null));
    }

    public function test_course_fee_can_block_only_its_course(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($student->id, $other->id, 'student');
        $debts = $generator->get_plugin_generator('local_debt');
        $fee = $debts->create_fee([
            'targettype' => \local_debt\fee::TARGET_COURSE,
            'targetid' => $course->id,
            'roleid' => $generator->create_role(),
            'blockscope' => \local_debt\fee::BLOCK_COURSE,
            'instalments' => [['amount' => 100, 'duedate' => time() - 5 * DAYSECS]],
        ]);
        \local_debt\fee::charge_user($fee, $student->id);

        $this->assertFalse(manager::has_overdue_debt($student->id));
        $this->assertSame([(int) $course->id], manager::get_blocked_courses($student->id));
        $this->assertTrue(access::must_block_course($student->id, $course->id, null));
        $this->assertFalse(access::must_block_course($student->id, $other->id, null));
        $this->assertFalse(access::is_blocked($student->id));

        // A one-off charge still blocks the whole site.
        $debts->charge($student->id, 10, 'USD');
        $this->assertTrue(access::must_block_course($student->id, $other->id, null));

        // Changing the fee to block the site applies at once.
        \local_debt\fee::save((object) ['id' => $fee->id, 'name' => $fee->name, 'targettype' => \local_debt\fee::TARGET_COURSE,
            'targetid' => $course->id, 'roleid' => $fee->roleid, 'active' => 1, 'blockscope' => \local_debt\fee::BLOCK_SITE], []);
        $this->assertSame([], manager::get_blocked_courses($student->id));
    }
}
