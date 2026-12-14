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
 * Tests for the manager of what users owe.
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

    public function test_create_item_writes_item_and_ledger_entry(): void {
        global $DB;
        $admin = get_admin();
        $this->setUser($admin);
        $user = $this->getDataGenerator()->create_user();
        $due = time() + 10 * DAYSECS;

        $this->assertFalse(manager::has_debt($user->id));
        $item = manager::create_item($user->id, 'Books', 150.5, 'USD', $due, 'Term 1');

        $this->assertSame('Books', $item->title);
        $this->assertEquals(manager::STATUS_OPEN, $item->status);
        $this->assertEqualsWithDelta(150.5, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertTrue(manager::has_debt($user->id));
        $this->assertFalse(manager::has_overdue_debt($user->id));
        $this->assertSame($due, manager::get_first_due_date($user->id));

        $txn = $DB->get_record('local_debt_txn', ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertSame(manager::TXN_CHARGE, $txn->type);
        $this->assertEquals($item->id, $txn->itemid);
        $this->assertEqualsWithDelta(150.5, (float) $txn->amount, 0.00001);
        $this->assertEqualsWithDelta(150.5, (float) $txn->balance, 0.00001);
        $this->assertSame('Term 1', $txn->note);
        $this->assertEquals($admin->id, $txn->usermodified);
    }

    public function test_create_item_rejects_bad_arguments(): void {
        $user = $this->getDataGenerator()->create_user();
        foreach ([[0, 'USD', 'A'], [-1, 'USD', 'A'], [10, 'XYZ', 'A'], [10, 'USD', ' ']] as [$amount, $currency, $title]) {
            try {
                manager::create_item($user->id, $title, $amount, $currency, time());
                $this->fail('Expected an exception');
            } catch (\coding_exception $e) {
                $this->assertFalse(manager::has_debt($user->id));
            }
        }
    }

    public function test_get_balances_splits_due_and_overdue(): void {
        $user = $this->getDataGenerator()->create_user();
        $now = time();
        manager::create_item($user->id, 'Old', 10, 'USD', $now - 3 * DAYSECS);
        manager::create_item($user->id, 'Today', 20, 'USD', $now - HOURSECS);
        manager::create_item($user->id, 'Later', 40, 'USD', $now + 5 * DAYSECS);
        manager::create_item($user->id, 'Fees', 2000000, 'IRR', $now + DAYSECS);

        $balances = manager::get_balances($user->id);
        $this->assertSame(['IRR', 'USD'], array_keys($balances));
        $usd = $balances['USD'];
        $this->assertEqualsWithDelta(70, $usd->amount, 0.00001);
        $this->assertEqualsWithDelta(30, $usd->due, 0.00001);
        $this->assertEqualsWithDelta(10, $usd->overdue, 0.00001);
        $this->assertSame($now - 3 * DAYSECS, $usd->nextdue);
        $this->assertEqualsWithDelta(0, $balances['IRR']->due, 0.00001);
    }

    public function test_payment_is_applied_to_items_falling_due_first(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $now = time();
        $second = manager::create_item($user->id, 'Second', 100, 'USD', $now + 30 * DAYSECS);
        $first = manager::create_item($user->id, 'First', 100, 'USD', $now - 5 * DAYSECS);
        $third = manager::create_item($user->id, 'Third', 100, 'USD', $now + 60 * DAYSECS);
        $this->assertTrue(manager::has_overdue_debt($user->id));

        manager::record_payment($user->id, 150, 'USD');
        $this->assertEquals(manager::STATUS_PAID, manager::get_item($first->id)->status);
        $this->assertEqualsWithDelta(50, (float) manager::get_item($second->id)->paid, 0.00001);
        $this->assertEquals(manager::STATUS_OPEN, manager::get_item($second->id)->status);
        $this->assertEqualsWithDelta(0, (float) manager::get_item($third->id)->paid, 0.00001);
        $this->assertEqualsWithDelta(150, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertFalse(manager::has_overdue_debt($user->id));
        $this->assertSame($now + 30 * DAYSECS, manager::get_first_due_date($user->id));

        // An online payment larger than the balance clears everything; the ledger keeps the real amount.
        $txn = manager::record_payment($user->id, 200, 'USD', 42);
        $this->assertSame(manager::TXN_PAYMENT, $txn->type);
        $this->assertEquals(42, $txn->paymentid);
        $this->assertEqualsWithDelta(200, (float) $txn->amount, 0.00001);
        $this->assertEqualsWithDelta(0, (float) $txn->balance, 0.00001);
        $this->assertFalse(manager::has_debt($user->id));
        $this->assertEquals(1, $DB->count_records('local_debt_txn', ['userid' => $user->id, 'type' => manager::TXN_MANUALPAYMENT]));
    }

    public function test_update_item(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $item = manager::create_item($user->id, 'Tuition', 100, 'USD', time() - 5 * DAYSECS);
        manager::record_payment($user->id, 30, 'USD');
        $this->assertTrue(manager::has_overdue_debt($user->id));

        $later = time() + 10 * DAYSECS;
        manager::update_item($item->id, 'Tuition, discounted', 80, $later, 'Sibling discount');
        $item = manager::get_item($item->id);
        $this->assertSame('Tuition, discounted', $item->title);
        $this->assertEqualsWithDelta(50, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertFalse(manager::has_overdue_debt($user->id));

        $txn = $DB->get_record('local_debt_txn', ['itemid' => $item->id, 'type' => manager::TXN_EDIT], '*', MUST_EXIST);
        $this->assertEqualsWithDelta(-20, (float) $txn->amount, 0.00001);
        $this->assertSame('Sibling discount', $txn->note);

        // Lowering the amount to what was paid settles the item.
        manager::update_item($item->id, 'Tuition', 30, $later);
        $this->assertEquals(manager::STATUS_PAID, manager::get_item($item->id)->status);
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_update_item_refuses_amount_below_paid(): void {
        $user = $this->getDataGenerator()->create_user();
        $item = manager::create_item($user->id, 'Tuition', 100, 'USD', time());
        manager::record_payment($user->id, 30, 'USD');
        $this->expectException(\moodle_exception::class);
        manager::update_item($item->id, 'Tuition', 20, time());
    }

    public function test_waive_and_cancel_items(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $paidpart = manager::create_item($user->id, 'Tuition', 100, 'USD', time() - 5 * DAYSECS);
        $mistake = manager::create_item($user->id, 'Trip', 40, 'USD', time() + DAYSECS);
        manager::record_payment($user->id, 30, 'USD');

        $this->assertTrue(manager::waive_item($paidpart->id, 'Scholarship'));
        $this->assertFalse(manager::waive_item($paidpart->id));
        $this->assertEquals(manager::STATUS_WAIVED, manager::get_item($paidpart->id)->status);
        $txn = $DB->get_record('local_debt_txn', ['itemid' => $paidpart->id, 'type' => manager::TXN_WAIVE], '*', MUST_EXIST);
        $this->assertEqualsWithDelta(70, (float) $txn->amount, 0.00001);
        $this->assertFalse(manager::has_overdue_debt($user->id));

        $this->assertTrue(manager::cancel_item($mistake->id, 'Charged twice'));
        $this->assertEquals(manager::STATUS_CANCELLED, manager::get_item($mistake->id)->status);
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_block_time_follows_grace_period(): void {
        $due = make_timestamp(2026, 10, 1);
        $this->assertSame($due + DAYSECS, manager::get_block_time($due));
        set_config('gracedays', 5, 'local_debt');
        $this->assertSame($due + 6 * DAYSECS, manager::get_block_time($due));
        $this->assertFalse(manager::is_overdue($due, $due + DAYSECS - 1));
        $this->assertTrue(manager::is_overdue($due, $due + DAYSECS));
    }

    public function test_cache_is_invalidated_on_change(): void {
        $user = $this->getDataGenerator()->create_user();
        // Prime the cache with "no debt".
        $this->assertFalse(manager::has_debt($user->id));
        $item = manager::create_item($user->id, 'Books', 5, 'USD', time() - 3 * DAYSECS);
        $this->assertTrue(manager::has_overdue_debt($user->id));
        manager::update_item($item->id, 'Books', 5, time() + 3 * DAYSECS);
        $this->assertFalse(manager::has_overdue_debt($user->id));
        manager::record_payment($user->id, 5, 'USD');
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_events_are_triggered(): void {
        $user = $this->getDataGenerator()->create_user();
        $sink = $this->redirectEvents();

        manager::create_item($user->id, 'Books', 50, 'USD', time());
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
        manager::create_item($user->id, 'Books', 50, 'USD', time());
        $this->assertCount(0, $sink->get_messages());

        set_config('notifyusers', 1, 'local_debt');
        $item = manager::create_item($user->id, 'Trip', 50, 'USD', time());
        manager::record_payment($user->id, 10, 'USD');
        // Changes made by managers to items are not notified.
        manager::update_item($item->id, 'Trip', 60, time());
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(2, $messages);
        $this->assertEquals($user->id, $messages[0]->useridto);
        $this->assertSame('local_debt', $messages[0]->component);
        $this->assertSame('balanceupdated', $messages[0]->eventtype);
        $this->assertStringContainsString('Trip', $messages[0]->fullmessage);
    }

    public function test_percent_discount_lowers_what_is_left(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $a = manager::create_item($user->id, 'Term 1', 100, 'USD', time() + DAYSECS);
        $b = manager::create_item($user->id, 'Term 2', 200, 'USD', time() + 30 * DAYSECS);
        manager::record_payment($user->id, 50, 'USD');

        $total = manager::give_discount($user->id, [$a->id, $b->id], true, 10, 'Sibling');
        // 10% of 50 left on the first item, 10% of 200 on the second.
        $this->assertEqualsWithDelta(25, $total, 0.00001);
        $this->assertEqualsWithDelta(225, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertEqualsWithDelta(5, (float) manager::get_item($a->id)->discount, 0.00001);
        $this->assertEqualsWithDelta(45, manager::get_remaining(manager::get_item($a->id)), 0.00001);

        $txns = $DB->get_records('local_debt_txn', ['userid' => $user->id, 'type' => manager::TXN_DISCOUNT], 'id');
        $this->assertCount(2, $txns);
        $this->assertSame('Sibling', reset($txns)->note);
        $this->assertEqualsWithDelta(225, (float) end($txns)->balance, 0.00001);
    }

    public function test_fixed_discount_goes_to_items_due_first_and_settles_them(): void {
        $user = $this->getDataGenerator()->create_user();
        $later = manager::create_item($user->id, 'Later', 100, 'USD', time() + 30 * DAYSECS);
        $first = manager::create_item($user->id, 'First', 40, 'USD', time() - 5 * DAYSECS);
        $this->assertTrue(manager::has_overdue_debt($user->id));

        $total = manager::give_discount($user->id, [$first->id, $later->id], false, 60);
        $this->assertEqualsWithDelta(60, $total, 0.00001);
        $this->assertEquals(manager::STATUS_WAIVED, manager::get_item($first->id)->status);
        $this->assertEqualsWithDelta(80, manager::get_remaining(manager::get_item($later->id)), 0.00001);
        $this->assertFalse(manager::has_overdue_debt($user->id));

        // More than is left: only what is left is taken off.
        $this->assertEqualsWithDelta(80, manager::give_discount($user->id, [$later->id], false, 500), 0.00001);
        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_discount_rejects_bad_values_and_other_users_items(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $item = manager::create_item($other->id, 'Other', 100, 'USD', time());
        $this->assertEqualsWithDelta(0, manager::give_discount($user->id, [$item->id], true, 50), 0.00001);
        $this->assertEqualsWithDelta(100, manager::get_balance($other->id, 'USD'), 0.00001);

        foreach ([[true, 0], [true, 101], [false, -5]] as [$percent, $value]) {
            try {
                manager::give_discount($other->id, [$item->id], $percent, $value);
                $this->fail('Expected an exception');
            } catch (\coding_exception $e) {
                $this->assertEqualsWithDelta(100, manager::get_balance($other->id, 'USD'), 0.00001);
            }
        }
    }

    public function test_amount_cannot_go_below_paid_and_discount(): void {
        $user = $this->getDataGenerator()->create_user();
        $item = manager::create_item($user->id, 'Fee', 100, 'USD', time());
        manager::give_discount($user->id, [$item->id], false, 30);
        manager::record_payment($user->id, 20, 'USD');

        manager::update_item($item->id, 'Fee', 60, time(), '');
        $this->assertEqualsWithDelta(10, manager::get_balance($user->id, 'USD'), 0.00001);
        try {
            manager::update_item($item->id, 'Fee', 40, time(), '');
            $this->fail('Expected an exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('amountbelowpaid', $e->errorcode);
        }
        manager::update_item($item->id, 'Fee', 50, time(), '');
        $this->assertEquals(manager::STATUS_PAID, manager::get_item($item->id)->status);
    }

    public function test_pass(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->assertNull(manager::get_pass($user->id));

        manager::set_pass($user->id, time() + DAYSECS, 'Waiting for the bank');
        $this->assertSame('Waiting for the bank', manager::get_pass($user->id)->note);
        manager::set_pass($user->id, time() + 2 * DAYSECS, 'Longer');
        $this->assertSame('Longer', manager::get_pass($user->id)->note);

        manager::set_pass($user->id, time() - 1, 'Expired');
        $this->assertNull(manager::get_pass($user->id));

        manager::set_pass($user->id, time() + DAYSECS, 'Again');
        manager::remove_pass($user->id);
        $this->assertNull(manager::get_pass($user->id));
    }

    public function test_overpayment_is_kept_as_credit_and_used_for_new_items(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $first = manager::create_item($user->id, 'Term 1', 100, 'USD', time());
        $txn = manager::record_payment($user->id, 130, 'USD', null, 'Cash');

        $this->assertFalse(manager::has_debt($user->id));
        $this->assertEqualsWithDelta(30, manager::get_credit($user->id, 'USD'), 0.00001);
        $this->assertSame(['USD' => 30.0], manager::get_credits($user->id));
        $allocations = manager::get_allocations((int) $txn->id);
        $this->assertCount(1, $allocations);
        $this->assertEquals($first->id, $allocations[0]->id);
        $this->assertEqualsWithDelta(100, (float) $allocations[0]->allocated, 0.00001);
        $this->assertTrue($DB->record_exists('local_debt_txn', ['userid' => $user->id, 'type' => manager::TXN_CREDIT]));

        // The credit pays the next charge in the same currency, not in another one.
        manager::create_item($user->id, 'Books', 50, 'EUR', time());
        $second = manager::create_item($user->id, 'Term 2', 50, 'USD', time());
        $this->assertEqualsWithDelta(30, (float) manager::get_item($second->id)->paid, 0.00001);
        $this->assertEqualsWithDelta(20, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertEqualsWithDelta(0, manager::get_credit($user->id, 'USD'), 0.00001);

        $third = manager::create_item($user->id, 'Trip', 10, 'USD', time());
        $this->assertEqualsWithDelta(0, (float) manager::get_item($third->id)->paid, 0.00001);
    }

    public function test_cancelling_a_paid_item_keeps_the_payment_as_credit(): void {
        $user = $this->getDataGenerator()->create_user();
        $item = manager::create_item($user->id, 'Wrong charge', 100, 'USD', time());
        manager::record_payment($user->id, 40, 'USD');

        $this->assertTrue(manager::cancel_item($item->id, 'Charged by mistake'));
        $this->assertEquals(manager::STATUS_CANCELLED, manager::get_item($item->id)->status);
        $this->assertFalse(manager::has_debt($user->id));
        $this->assertEqualsWithDelta(40, manager::get_credit($user->id, 'USD'), 0.00001);
    }

    public function test_refund(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        manager::record_payment($user->id, 50, 'USD');
        $this->assertEqualsWithDelta(50, manager::get_credit($user->id, 'USD'), 0.00001);

        manager::refund($user->id, 'USD', 20, 'Cash back');
        $this->assertEqualsWithDelta(30, manager::get_credit($user->id, 'USD'), 0.00001);
        $txn = $DB->get_record('local_debt_txn', ['userid' => $user->id, 'type' => manager::TXN_REFUND], '*', MUST_EXIST);
        $this->assertSame('Cash back', $txn->note);

        $this->expectException(\moodle_exception::class);
        manager::refund($user->id, 'USD', 31);
    }
}
