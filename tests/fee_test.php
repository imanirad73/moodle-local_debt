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

namespace local_debt;

/**
 * Tests for fees and charging them automatically.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\fee
 * @covers     \local_debt\observer
 */
final class fee_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/cohort/lib.php');
        $this->resetAfterTest();
        set_config('notifyusers', 0, 'local_debt');
    }

    /**
     * Runs the ad hoc tasks queued by the event observer.
     *
     * Tests run inside a database transaction, so the observer queues the charge instead of making it.
     */
    private function run_queued_charges(): void {
        ob_start();
        $this->runAdhocTasks(task\charge_fees::class);
        ob_end_clean();
    }

    /**
     * Returns the plugin data generator.
     *
     * @return \local_debt_generator
     */
    private function debts(): \local_debt_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_debt');
    }

    public function test_save_and_get(): void {
        $d1 = make_timestamp(2026, 10, 1);
        $d2 = make_timestamp(2027, 1, 1);
        $fee = $this->debts()->create_fee([
            'name' => 'Tuition',
            'currency' => 'EUR',
            'instalments' => [['amount' => 300, 'duedate' => $d1], ['amount' => 200.5, 'duedate' => $d2]],
        ]);
        $this->assertSame('Tuition', $fee->name);
        $this->assertCount(2, $fee->instalments);
        $this->assertEqualsWithDelta(500.5, fee::get_total($fee), 0.00001);
        $this->assertEquals($d2, $fee->instalments[1]->duedate);
        $this->assertFalse(fee::is_used((int) $fee->id));

        // Before anybody is charged, everything can change.
        fee::save((object) ['id' => $fee->id, 'name' => 'Tuition 2027', 'currency' => 'USD', 'duetype' => fee::DUE_FIXED,
            'targettype' => fee::TARGET_NONE, 'active' => 1], [['amount' => 900, 'duedate' => $d1]]);
        $fee = fee::get((int) $fee->id);
        $this->assertSame('USD', $fee->currency);
        $this->assertCount(1, $fee->instalments);
    }

    public function test_used_fee_keeps_its_instalments(): void {
        $user = $this->getDataGenerator()->create_user();
        $fee = $this->debts()->create_fee(['name' => 'Tuition']);
        fee::charge_user($fee, $user->id);
        $this->assertTrue(fee::is_used((int) $fee->id));

        fee::save((object) ['id' => $fee->id, 'name' => 'Renamed', 'currency' => 'EUR', 'duetype' => fee::DUE_RELATIVE,
            'targettype' => fee::TARGET_NONE, 'active' => 0], [['amount' => 1, 'duedays' => 1]]);
        $saved = fee::get((int) $fee->id);
        $this->assertSame('Renamed', $saved->name);
        $this->assertEquals(0, $saved->active);
        $this->assertSame('USD', $saved->currency);
        $this->assertSame(fee::DUE_FIXED, $saved->duetype);
        $this->assertEquals($fee->instalments[0]->id, $saved->instalments[0]->id);

        $this->expectException(\moodle_exception::class);
        fee::delete((int) $fee->id);
    }

    public function test_charge_user_with_fixed_dates(): void {
        $user = $this->getDataGenerator()->create_user();
        $d1 = time() - 10 * DAYSECS;
        $d2 = time() + 50 * DAYSECS;
        $fee = $this->debts()->create_fee([
            'name' => 'Tuition',
            'instalments' => [['amount' => 300, 'duedate' => $d1], ['amount' => 200, 'duedate' => $d2]],
        ]);

        $this->assertTrue(fee::charge_user($fee, $user->id));
        $this->assertFalse(fee::charge_user($fee, $user->id));

        $items = array_values(manager::get_items($user->id));
        $this->assertCount(2, $items);
        $this->assertSame('Tuition (instalment 1 of 2)', $items[0]->title);
        $this->assertEquals($d1, $items[0]->duedate);
        $this->assertEquals($fee->instalments[1]->id, $items[1]->instalmentid);
        $this->assertEquals($fee->id, $items[1]->feeid);
        $this->assertEqualsWithDelta(500, manager::get_balance($user->id, 'USD'), 0.00001);
        // Joining late, the first instalment is already overdue.
        $this->assertTrue(manager::has_overdue_debt($user->id));
    }

    public function test_charge_user_with_relative_dates(): void {
        $user = $this->getDataGenerator()->create_user();
        $fee = $this->debts()->create_fee([
            'name' => 'Course',
            'duetype' => fee::DUE_RELATIVE,
            'instalments' => [['amount' => 50, 'duedays' => 0], ['amount' => 50, 'duedays' => 30]],
        ]);
        $joined = time() + 100;
        fee::charge_user($fee, $user->id, $joined);
        $items = array_values(manager::get_items($user->id));
        $this->assertEquals($joined, $items[0]->duedate);
        $this->assertEquals($joined + 30 * DAYSECS, $items[1]->duedate);

        // Somebody who joined before the fee existed counts from when the fee was created.
        $other = $this->getDataGenerator()->create_user();
        fee::charge_user($fee, $other->id, $fee->timecreated - 365 * DAYSECS);
        $items = array_values(manager::get_items($other->id));
        $this->assertEquals($fee->timecreated, $items[0]->duedate);
    }

    public function test_one_instalment_uses_the_fee_name(): void {
        $user = $this->getDataGenerator()->create_user();
        $fee = $this->debts()->create_fee(['name' => 'Books']);
        fee::charge_user($fee, $user->id);
        $items = manager::get_items($user->id);
        $this->assertSame('Books', reset($items)->title);
    }

    public function test_cancelled_fee_is_not_charged_again(): void {
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        $fee = $this->debts()->create_fee(['targettype' => fee::TARGET_COHORT, 'targetid' => $cohort->id]);
        $this->assertSame(1, fee::sync($fee));

        $items = manager::get_items($user->id);
        manager::cancel_item((int) reset($items)->id);
        $this->assertSame(0, fee::sync($fee));
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_cohort_members_are_charged_now_and_when_they_join(): void {
        $generator = $this->getDataGenerator();
        $cohort = $generator->create_cohort();
        $before = $generator->create_user();
        $outsider = $generator->create_user();
        cohort_add_member($cohort->id, $before->id);

        $fee = $this->debts()->create_fee(['targettype' => fee::TARGET_COHORT, 'targetid' => $cohort->id]);
        $this->assertSame(1, fee::sync($fee));
        $this->assertTrue(manager::has_debt($before->id));
        $this->assertFalse(manager::has_debt($outsider->id));

        // A new member is charged by the event observer.
        $after = $generator->create_user();
        cohort_add_member($cohort->id, $after->id);
        $this->run_queued_charges();
        $this->assertTrue(manager::has_debt($after->id));
        $this->assertSame(0, fee::sync_all());
    }

    public function test_course_role_holders_are_charged_now_and_when_they_join(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $before = $generator->create_user();
        $teacher = $generator->create_user();
        $generator->enrol_user($before->id, $course->id, 'student');
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');

        $fee = $this->debts()->create_fee([
            'targettype' => fee::TARGET_COURSE,
            'targetid' => $course->id,
            'roleid' => fee::get_default_roleid(),
        ]);
        $this->assertSame(1, fee::sync($fee));
        $this->assertTrue(manager::has_debt($before->id));
        $this->assertFalse(manager::has_debt($teacher->id));

        $after = $generator->create_user();
        $generator->enrol_user($after->id, $course->id, 'student');
        $this->run_queued_charges();
        $this->assertTrue(manager::has_debt($after->id));

        $summary = fee::get_summary((int) $fee->id);
        $this->assertSame(2, $summary->users);
        $this->assertSame(0, $summary->paidusers);
        $this->assertEqualsWithDelta(200, $summary->outstanding, 0.00001);
    }

    public function test_inactive_fee_is_not_charged_automatically(): void {
        $generator = $this->getDataGenerator();
        $cohort = $generator->create_cohort();
        $user = $generator->create_user();
        $this->debts()->create_fee(['targettype' => fee::TARGET_COHORT, 'targetid' => $cohort->id, 'active' => 0]);
        cohort_add_member($cohort->id, $user->id);
        $this->run_queued_charges();
        $this->assertFalse(manager::has_debt($user->id));
        $this->assertSame(0, fee::sync_all());
    }

    public function test_get_menu_lists_active_fees(): void {
        $active = $this->debts()->create_fee(['name' => 'Active']);
        $inactive = $this->debts()->create_fee(['name' => 'Inactive', 'active' => 0]);
        $menu = fee::get_menu();
        $this->assertArrayHasKey($active->id, $menu);
        $this->assertArrayNotHasKey($inactive->id, $menu);
    }

    public function test_delete_unused_fee(): void {
        global $DB;
        $fee = $this->debts()->create_fee();
        fee::delete((int) $fee->id);
        $this->assertFalse($DB->record_exists('local_debt_fee', ['id' => $fee->id]));
        $this->assertFalse($DB->record_exists('local_debt_instalment', ['feeid' => $fee->id]));
    }

    public function test_late_fees(): void {
        $user = $this->getDataGenerator()->create_user();
        $now = time();
        $fee = $this->debts()->create_fee([
            'name' => 'Tuition',
            'latefeetype' => fee::LATE_PERCENT,
            'latefeevalue' => 10,
            'latefeedays' => 3,
            'instalments' => [
                ['amount' => 300, 'duedate' => $now - 10 * DAYSECS],
                ['amount' => 200, 'duedate' => $now - 2 * DAYSECS],
                ['amount' => 100, 'duedate' => $now + 30 * DAYSECS],
            ],
        ]);
        $paid = $this->getDataGenerator()->create_user();
        fee::charge_user($fee, $user->id);
        fee::charge_user($fee, $paid->id);
        manager::record_payment($paid->id, 600, 'USD');

        // Only the first instalment is late by more than three days, and only for the user who did not pay it.
        $this->assertSame(1, fee::apply_late_fees($now));
        $late = array_values(array_filter(manager::get_items($user->id), fn($item) => $item->parentid));
        $this->assertCount(1, $late);
        $this->assertSame('Late fee: Tuition (instalment 1 of 3)', $late[0]->title);
        $this->assertEqualsWithDelta(30, (float) $late[0]->amount, 0.00001);
        $this->assertEquals($fee->id, $late[0]->feeid);
        $this->assertNull($late[0]->instalmentid);

        // Each instalment gets one late fee, and late fees get none.
        $this->assertSame(0, fee::apply_late_fees($now));
        $this->assertSame(1, fee::apply_late_fees($now + 2 * DAYSECS));
        $this->assertSame(0, fee::apply_late_fees($now + 20 * DAYSECS));
        $this->assertEqualsWithDelta(650, manager::get_balance($user->id, 'USD'), 0.00001);

        // Late fees stay editable after the fee is used, and can be turned off.
        fee::save((object) ['id' => $fee->id, 'name' => 'Tuition', 'targettype' => fee::TARGET_NONE, 'active' => 1,
            'latefeetype' => fee::LATE_FIXED, 'latefeevalue' => 5, 'latefeedays' => 0], []);
        $this->assertSame(fee::LATE_FIXED, fee::get((int) $fee->id)->latefeetype);
        $this->assertSame(1, fee::apply_late_fees($now + 40 * DAYSECS));
        fee::save((object) ['id' => $fee->id, 'name' => 'Tuition', 'targettype' => fee::TARGET_NONE, 'active' => 1], []);
        $this->assertSame(fee::LATE_NONE, fee::get((int) $fee->id)->latefeetype);
    }

    public function test_late_fee_task(): void {
        $user = $this->getDataGenerator()->create_user();
        $fee = $this->debts()->create_fee([
            'latefeetype' => fee::LATE_FIXED,
            'latefeevalue' => 7,
            'instalments' => [['amount' => 100, 'duedate' => time() - 5 * DAYSECS]],
        ]);
        fee::charge_user($fee, $user->id);
        ob_start();
        (new task\apply_late_fees())->execute();
        ob_end_clean();
        $this->assertEqualsWithDelta(107, manager::get_balance($user->id, 'USD'), 0.00001);
    }
}
