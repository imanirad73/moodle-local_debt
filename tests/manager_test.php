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
 * Tests for the balance manager.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\manager
 */
final class manager_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('currency', 'USD', 'local_debt');
        set_config('notifyusers', 0, 'local_debt');
    }

    public function test_charge_creates_balance_and_ledger_entry(): void {
        global $DB;
        $admin = get_admin();
        $this->setUser($admin);
        $user = $this->getDataGenerator()->create_user();

        $this->assertFalse(manager::has_debt($user->id));
        $changed = manager::charge($user->id, 150.5, 'USD', manager::MODE_ADD, 'Tuition');

        $this->assertTrue($changed);
        $this->assertEqualsWithDelta(150.5, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertTrue(manager::has_debt($user->id));

        $txns = $DB->get_records('local_debt_txn', ['userid' => $user->id]);
        $this->assertCount(1, $txns);
        $txn = reset($txns);
        $this->assertSame(manager::TXN_CHARGE, $txn->type);
        $this->assertEqualsWithDelta(150.5, (float) $txn->amount, 0.00001);
        $this->assertEqualsWithDelta(150.5, (float) $txn->balance, 0.00001);
        $this->assertSame('Tuition', $txn->note);
        $this->assertEquals($admin->id, $txn->usermodified);
    }

    public function test_charge_add_mode_accumulates(): void {
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 100, 'USD');
        manager::charge($user->id, 25.25, 'USD', manager::MODE_ADD);
        $this->assertEqualsWithDelta(125.25, manager::get_balance($user->id, 'USD'), 0.00001);
    }

    public function test_charge_set_mode_replaces(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 100, 'USD');
        manager::charge($user->id, 40, 'USD', manager::MODE_SET);

        $this->assertEqualsWithDelta(40, manager::get_balance($user->id, 'USD'), 0.00001);
        $last = $DB->get_records('local_debt_txn', ['userid' => $user->id], 'id DESC', '*', 0, 1);
        $this->assertSame(manager::TXN_SET, reset($last)->type);
    }

    public function test_charge_set_mode_to_zero_clears_debt(): void {
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 100, 'USD');
        manager::charge($user->id, 0, 'USD', manager::MODE_SET);
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_charge_ifnone_mode_skips_users_with_balance(): void {
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        manager::charge($user1->id, 100, 'USD');

        $this->assertFalse(manager::charge($user1->id, 70, 'USD', manager::MODE_IFNONE));
        $this->assertTrue(manager::charge($user2->id, 70, 'USD', manager::MODE_IFNONE));

        $this->assertEqualsWithDelta(100, manager::get_balance($user1->id, 'USD'), 0.00001);
        $this->assertEqualsWithDelta(70, manager::get_balance($user2->id, 'USD'), 0.00001);
    }

    public function test_charge_rejects_non_positive_amount(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->expectException(\coding_exception::class);
        manager::charge($user->id, 0, 'USD');
    }

    public function test_charge_rejects_unknown_currency(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->expectException(\coding_exception::class);
        manager::charge($user->id, 10, 'XYZ');
    }

    public function test_balances_are_kept_per_currency(): void {
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 10, 'USD');
        manager::charge($user->id, 2000000, 'IRR');

        $balances = manager::get_balances($user->id);
        $this->assertEqualsCanonicalizing(['USD', 'IRR'], array_keys($balances));
        $this->assertEqualsWithDelta(2000000, manager::get_balance($user->id, 'IRR'), 0.00001);

        manager::waive($user->id, 'USD');
        $this->assertTrue(manager::has_debt($user->id));
        $this->assertSame(['IRR'], array_keys(manager::get_balances($user->id)));
    }

    public function test_record_payment_reduces_balance_and_never_goes_below_zero(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 100, 'USD');

        manager::record_payment($user->id, 30, 'USD');
        $this->assertEqualsWithDelta(70, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertTrue(manager::has_debt($user->id));

        $txn = manager::record_payment($user->id, 90, 'USD', 42);
        $this->assertEqualsWithDelta(0, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertFalse(manager::has_debt($user->id));
        $this->assertSame(manager::TXN_PAYMENT, $txn->type);
        $this->assertEquals(42, $txn->paymentid);
        $this->assertEqualsWithDelta(90, (float) $txn->amount, 0.00001);

        $manual = $DB->count_records('local_debt_txn', ['userid' => $user->id, 'type' => manager::TXN_MANUALPAYMENT]);
        $this->assertEquals(1, $manual);
    }

    public function test_waive_clears_balance(): void {
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 100, 'USD');

        $this->assertTrue(manager::waive($user->id, 'USD', 'Scholarship'));
        $this->assertFalse(manager::has_debt($user->id));
        $this->assertFalse(manager::waive($user->id, 'USD'));
    }

    public function test_has_debt_cache_is_invalidated_on_change(): void {
        $user = $this->getDataGenerator()->create_user();
        // Prime the cache with "no debt".
        $this->assertFalse(manager::has_debt($user->id));
        manager::charge($user->id, 5, 'USD');
        $this->assertTrue(manager::has_debt($user->id));
        manager::record_payment($user->id, 5, 'USD');
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_events_are_triggered(): void {
        $user = $this->getDataGenerator()->create_user();
        $sink = $this->redirectEvents();

        manager::charge($user->id, 50, 'USD');
        manager::record_payment($user->id, 20, 'USD', 7);

        $events = $sink->get_events();
        $sink->close();
        $classes = array_map('get_class', $events);
        $this->assertEquals([
            event\balance_updated::class,
            event\balance_updated::class,
            event\payment_received::class,
        ], $classes);
        $this->assertEquals($user->id, $events[0]->relateduserid);
        $this->assertSame('USD', $events[0]->other['currency']);
        $this->assertEquals(7, $events[2]->other['paymentid']);
    }

    public function test_notification_is_sent_when_enabled(): void {
        $this->preventResetByRollback();
        $user = $this->getDataGenerator()->create_user();

        $sink = $this->redirectMessages();
        manager::charge($user->id, 50, 'USD');
        $this->assertCount(0, $sink->get_messages());

        set_config('notifyusers', 1, 'local_debt');
        manager::charge($user->id, 50, 'USD');
        manager::record_payment($user->id, 10, 'USD');
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(2, $messages);
        $this->assertEquals($user->id, $messages[0]->useridto);
        $this->assertSame('local_debt', $messages[0]->component);
        $this->assertSame('balanceupdated', $messages[0]->eventtype);
    }
}
