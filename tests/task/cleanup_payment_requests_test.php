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

namespace local_debt\task;

use local_debt\local\payment_request;

/**
 * Tests for the cleanup of unpaid payment requests.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\task\cleanup_payment_requests
 */
final class cleanup_payment_requests_test extends \advanced_testcase {
    public function test_execute_deletes_only_old_pending_requests(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $old = payment_request::get_or_create($user->id, 'USD', 10);
        $recent = payment_request::get_or_create($user->id, 'USD', 20);
        $paid = payment_request::get_or_create($user->id, 'USD', 30);
        $longago = time() - 30 * DAYSECS;
        $DB->set_field('local_debt_payreq', 'timecreated', $longago, ['id' => $old->id]);
        $DB->set_field('local_debt_payreq', 'timecreated', $longago, ['id' => $paid->id]);
        $DB->set_field('local_debt_payreq', 'status', payment_request::STATUS_PAID, ['id' => $paid->id]);

        $this->expectOutputRegex('/Deleted 1 unpaid payment requests/');
        (new cleanup_payment_requests())->execute();

        $this->assertFalse($DB->record_exists('local_debt_payreq', ['id' => $old->id]));
        $this->assertTrue($DB->record_exists('local_debt_payreq', ['id' => $recent->id]));
        $this->assertTrue($DB->record_exists('local_debt_payreq', ['id' => $paid->id]));
    }
}
