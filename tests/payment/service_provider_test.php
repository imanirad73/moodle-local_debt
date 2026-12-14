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

namespace local_debt\payment;

use local_debt\local\payment_request;
use local_debt\manager;

/**
 * Tests for online payments of balances.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\payment\service_provider
 * @covers     \local_debt\local\payment_request
 */
final class service_provider_test extends \advanced_testcase {
    /** @var \core_payment\account */
    private $account;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('notifyusers', 0, 'local_debt');
        \core\plugininfo\paygw::enable_plugin('paypal', 1);
        $this->account = $this->getDataGenerator()->get_plugin_generator('core_payment')
            ->create_payment_account(['gateways' => 'paypal']);
        set_config('paymentaccount', $this->account->get('id'), 'local_debt');
    }

    /**
     * Creates a payment record as a gateway would.
     *
     * @param int $userid
     * @param int $itemid
     * @param float $amount
     * @param string $currency
     * @return int
     */
    private function create_payment(int $userid, int $itemid, float $amount, string $currency = 'USD'): int {
        return $this->getDataGenerator()->get_plugin_generator('core_payment')->create_payment([
            'accountid' => $this->account->get('id'),
            'component' => 'local_debt',
            'paymentarea' => 'debt',
            'itemid' => $itemid,
            'userid' => $userid,
            'amount' => $amount,
            'currency' => $currency,
        ]);
    }

    public function test_get_payable_is_capped_by_balance(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 60);

        $payable = service_provider::get_payable('debt', $request->id);
        $this->assertEqualsWithDelta(60, $payable->get_amount(), 0.00001);
        $this->assertSame('USD', $payable->get_currency());
        $this->assertEquals($this->account->get('id'), $payable->get_account_id());

        // The balance went down in the meantime (a manager recorded a payment).
        manager::record_payment($user->id, 70, 'USD');
        $payable = service_provider::get_payable('debt', $request->id);
        $this->assertEqualsWithDelta(30, $payable->get_amount(), 0.00001);
    }

    public function test_get_payable_fails_without_balance(): void {
        $user = $this->getDataGenerator()->create_user();
        $request = payment_request::get_or_create($user->id, 'USD', 60);
        $this->expectException(\moodle_exception::class);
        service_provider::get_payable('debt', $request->id);
    }

    public function test_get_payable_fails_without_payment_account(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 60);
        set_config('paymentaccount', 0, 'local_debt');
        $this->expectException(\moodle_exception::class);
        service_provider::get_payable('debt', $request->id);
    }

    public function test_get_payable_rejects_unknown_area(): void {
        $this->expectException(\coding_exception::class);
        service_provider::get_payable('other', 1);
    }

    public function test_deliver_order_applies_payment_once(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 40);
        $paymentid = $this->create_payment($user->id, $request->id, 40);

        $this->assertTrue(service_provider::deliver_order('debt', $request->id, $paymentid, $user->id));
        $this->assertTrue(service_provider::deliver_order('debt', $request->id, $paymentid, $user->id));

        $this->assertEqualsWithDelta(60, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertEquals(1, $DB->count_records('local_debt_txn', ['userid' => $user->id, 'paymentid' => $paymentid]));
        $stored = $DB->get_record('local_debt_payreq', ['id' => $request->id]);
        $this->assertEquals(payment_request::STATUS_PAID, $stored->status);
        $this->assertEquals($paymentid, $stored->paymentid);

        // A paid request can no longer be paid.
        $this->expectException(\moodle_exception::class);
        service_provider::get_payable('debt', $request->id);
    }

    public function test_deliver_order_credits_recorded_payment_amount(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 40);
        // The balance changed after the request was made, so the gateway charged less.
        $paymentid = $this->create_payment($user->id, $request->id, 25);

        service_provider::deliver_order('debt', $request->id, $paymentid, $user->id);
        $this->assertEqualsWithDelta(75, manager::get_balance($user->id, 'USD'), 0.00001);
    }

    public function test_deliver_order_rejects_another_user(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 40);
        $paymentid = $this->create_payment($other->id, $request->id, 40);

        $this->assertFalse(service_provider::deliver_order('debt', $request->id, $paymentid, $other->id));
        $this->assertEqualsWithDelta(100, manager::get_balance($user->id, 'USD'), 0.00001);
    }

    public function test_get_or_create_reuses_pending_request(): void {
        $user = $this->getDataGenerator()->create_user();
        $first = payment_request::get_or_create($user->id, 'USD', 40);
        $this->assertEquals($first->id, payment_request::get_or_create($user->id, 'USD', 40)->id);
        $this->assertNotEquals($first->id, payment_request::get_or_create($user->id, 'USD', 30)->id);
        $this->assertNotEquals($first->id, payment_request::get_or_create($user->id, 'EUR', 40)->id);
    }

    public function test_get_minimum_amount(): void {
        set_config('minpaymentpercent', 25, 'local_debt');
        $this->assertEqualsWithDelta(50, payment_request::get_minimum_amount(200, 'USD'), 0.00001);

        set_config('minpaymentpercent', 0, 'local_debt');
        $this->assertEqualsWithDelta(0.01, payment_request::get_minimum_amount(200, 'USD'), 0.00001);
        // Never more than the balance itself.
        set_config('minpaymentpercent', 100, 'local_debt');
        $this->assertEqualsWithDelta(200, payment_request::get_minimum_amount(200, 'USD'), 0.00001);
    }

    public function test_get_options(): void {
        $user = $this->getDataGenerator()->create_user();
        $debts = $this->getDataGenerator()->get_plugin_generator('local_debt');
        set_config('allowpartial', 0, 'local_debt');

        $this->assertSame([], payment_request::get_options($user->id, 'USD'));

        // One item: only the whole balance.
        $debts->charge($user->id, 100, 'USD');
        $options = payment_request::get_options($user->id, 'USD');
        $this->assertSame([payment_request::OPTION_ALL], array_keys($options));

        // Another item not due yet: what is due now, or everything.
        $next = time() + 20 * DAYSECS;
        $debts->charge($user->id, 50, 'USD', $next);
        $debts->charge($user->id, 70, 'USD', $next + 30 * DAYSECS);
        $options = payment_request::get_options($user->id, 'USD');
        $this->assertSame([payment_request::OPTION_DUE, payment_request::OPTION_ALL], array_keys($options));
        $this->assertEqualsWithDelta(100, $options[payment_request::OPTION_DUE]['amount'], 0.00001);
        $this->assertEqualsWithDelta(220, $options[payment_request::OPTION_ALL]['amount'], 0.00001);

        // Nothing due: the next instalment, or everything.
        manager::record_payment($user->id, 100, 'USD');
        $options = payment_request::get_options($user->id, 'USD');
        $this->assertSame([payment_request::OPTION_NEXT, payment_request::OPTION_ALL], array_keys($options));
        $this->assertEqualsWithDelta(50, $options[payment_request::OPTION_NEXT]['amount'], 0.00001);
        $this->assertSame($next, $options[payment_request::OPTION_NEXT]['duedate']);

        // Other amounts, from the minimum share of the balance.
        set_config('allowpartial', 1, 'local_debt');
        set_config('minpaymentpercent', 10, 'local_debt');
        $options = payment_request::get_options($user->id, 'USD');
        $this->assertEqualsWithDelta(12, $options[payment_request::OPTION_OTHER]['min'], 0.00001);
        $this->assertEqualsWithDelta(120, $options[payment_request::OPTION_OTHER]['max'], 0.00001);
    }

    public function test_get_account_id_requires_available_account(): void {
        $this->assertEquals($this->account->get('id'), payment_request::get_account_id());
        set_config('paymentaccount', 999999, 'local_debt');
        $this->assertSame(0, payment_request::get_account_id());
        $empty = $this->getDataGenerator()->get_plugin_generator('core_payment')->create_payment_account();
        set_config('paymentaccount', $empty->get('id'), 'local_debt');
        $this->assertSame(0, payment_request::get_account_id());
    }

    public function test_get_payable_refuses_another_logged_in_user(): void {
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 60);

        $this->setUser($user);
        $this->assertEqualsWithDelta(60, service_provider::get_payable('debt', $request->id)->get_amount(), 0.00001);

        $this->setUser($other);
        $this->expectException(\moodle_exception::class);
        service_provider::get_payable('debt', $request->id);
    }

    public function test_second_delivery_with_another_payment_is_not_credited(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $request = payment_request::get_or_create($user->id, 'USD', 50);
        $payment1 = $this->create_payment($user->id, $request->id, 50);
        $payment2 = $this->create_payment($user->id, $request->id, 50);

        $this->assertTrue(payment_request::deliver($request->id, $payment1, $user->id));
        $this->assertTrue(payment_request::deliver($request->id, $payment2, $user->id));

        $this->assertEqualsWithDelta(50, manager::get_balance($user->id, 'USD'), 0.00001);
        $this->assertEquals(1, $DB->count_records(
            'local_debt_txn',
            ['userid' => $user->id, 'type' => manager::TXN_PAYMENT]
        ));
        $this->assertEquals($payment1, $DB->get_field('local_debt_payreq', 'paymentid', ['id' => $request->id]));
    }

    public function test_user_is_unblocked_after_paying_everything(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        // Cache the debt status, as a page load would.
        $this->assertTrue(manager::has_debt($user->id));

        $request = payment_request::get_or_create($user->id, 'USD', 100);
        $paymentid = $this->create_payment($user->id, $request->id, 100);
        service_provider::deliver_order('debt', $request->id, $paymentid, $user->id);

        $this->assertFalse(manager::has_debt($user->id));
    }

    public function test_is_currency_payable(): void {
        // The PayPal gateway of the account accepts USD but not IRR.
        $this->assertTrue(payment_request::is_currency_payable('USD'));
        $this->assertFalse(payment_request::is_currency_payable('IRR'));
        set_config('paymentaccount', 0, 'local_debt');
        $this->assertFalse(payment_request::is_currency_payable('USD'));
    }

    /**
     * Creates a parent who may pay for a child, through a role in the child's user context.
     *
     * @param int $childid
     * @return \stdClass The parent.
     */
    private function create_parent(int $childid): \stdClass {
        $parent = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'parent' . $childid]);
        set_role_contextlevels($roleid, [CONTEXT_USER]);
        $context = \context_user::instance($childid);
        assign_capability('local/debt:payforchild', CAP_ALLOW, $roleid, $context->id);
        role_assign($roleid, $parent->id, $context->id);
        return $parent;
    }

    public function test_parent_pays_for_child(): void {
        $child = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $parent = $this->create_parent($child->id);
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($child->id, 100, 'USD');

        $this->assertTrue(payment_request::can_pay_for($parent->id, $child->id));
        $this->assertFalse(payment_request::can_pay_for($parent->id, $other->id));
        $this->assertFalse(payment_request::can_pay_for($child->id, $parent->id));
        $this->assertEquals([$child->id], array_keys(payment_request::get_children($parent->id)));
        $this->assertEmpty(payment_request::get_children($other->id));

        $request = payment_request::get_or_create($child->id, 'USD', 100, $parent->id);
        $this->assertEquals($parent->id, $request->payerid);
        $this->assertNotEquals($request->id, payment_request::get_or_create($child->id, 'USD', 100)->id);

        $this->setUser($parent);
        $this->assertEqualsWithDelta(100, service_provider::get_payable('debt', $request->id)->get_amount(), 0.00001);
        $successurl = service_provider::get_success_url('debt', $request->id)->out(false);
        $this->assertStringContainsString('userid=' . $child->id, $successurl);
        $this->setUser($other);
        try {
            service_provider::get_payable('debt', $request->id);
            $this->fail('Expected an exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidpaymentrequest', $e->errorcode);
        }

        // The gateway reports the parent as the payer; the child's debt is paid.
        $this->assertFalse(service_provider::deliver_order('debt', $request->id, 0, $other->id));
        $paymentid = $this->create_payment($parent->id, $request->id, 100);
        $this->assertTrue(service_provider::deliver_order('debt', $request->id, $paymentid, $parent->id));
        $this->assertFalse(manager::has_debt($child->id));
    }
}
