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

namespace local_debt\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_debt\local\payment_request;
use local_debt\manager;

/**
 * Tests for the privacy provider.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\privacy\provider
 */
final class provider_test extends provider_testcase {
    /** @var \stdClass Manager who changes balances. */
    private $manageruser;

    /** @var \stdClass */
    private $user1;

    /** @var \stdClass */
    private $user2;

    /** @var \stdClass User without any data. */
    private $user3;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('notifyusers', 0, 'local_debt');
        $generator = $this->getDataGenerator();
        $this->manageruser = $generator->create_user();
        $this->user1 = $generator->create_user();
        $this->user2 = $generator->create_user();
        $this->user3 = $generator->create_user();

        $this->setUser($this->manageruser);
        $debts = $this->getDataGenerator()->get_plugin_generator('local_debt');
        $debts->charge($this->user1->id, 100, 'USD', null, 'Tuition');
        manager::record_payment($this->user1->id, 40, 'USD', null, 'Cash');
        $debts->charge($this->user2->id, 50, 'EUR');
        $debts->create_fee(['name' => 'Books']);
        payment_request::get_or_create($this->user1->id, 'USD', 60);
        manager::set_pass($this->user1->id, time() + DAYSECS, 'Bank transfer on the way');
        $this->setUser();
    }

    public function test_get_contexts_for_userid(): void {
        $systemid = \context_system::instance()->id;
        $this->assertEquals([$systemid], provider::get_contexts_for_userid($this->user1->id)->get_contextids());
        $this->assertEquals([$systemid], provider::get_contexts_for_userid($this->manageruser->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($this->user3->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist(\context_system::instance(), 'local_debt');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing(
            [$this->manageruser->id, $this->user1->id, $this->user2->id],
            $userlist->get_userids()
        );

        $userlist = new userlist(\context_course::instance(SITEID), 'local_debt');
        provider::get_users_in_context($userlist);
        $this->assertEmpty($userlist->get_userids());
    }

    public function test_export_user_data(): void {
        $context = \context_system::instance();
        $contextlist = new approved_contextlist($this->user1, 'local_debt', [$context->id]);
        provider::export_user_data($contextlist);

        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $data = $writer->get_data([get_string('pluginname', 'local_debt')]);
        $this->assertCount(1, $data->items);
        $this->assertSame('USD', $data->items[0]['currency']);
        $this->assertSame('Tuition', $data->items[0]['title']);
        $this->assertEquals(40, $data->items[0]['paid']);
        $this->assertCount(2, $data->history);
        $this->assertSame('Cash', $data->history[1]['note']);
        $this->assertCount(1, $data->paymentrequests);
        $this->assertSame('Bank transfer on the way', $data->accesspass['note']);
        $this->assertEquals(0, $data->items[0]['discount']);
    }

    public function test_delete_data_for_user(): void {
        global $DB;
        $context = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->user1, 'local_debt', [$context->id]));

        $this->assertFalse($DB->record_exists('local_debt_item', ['userid' => $this->user1->id]));
        $this->assertFalse($DB->record_exists('local_debt_txn', ['userid' => $this->user1->id]));
        $this->assertFalse($DB->record_exists('local_debt_payreq', ['userid' => $this->user1->id]));
        $this->assertFalse($DB->record_exists('local_debt_pass', ['userid' => $this->user1->id]));
        $this->assertFalse(manager::has_debt($this->user1->id));
        $this->assertTrue($DB->record_exists('local_debt_item', ['userid' => $this->user2->id]));
    }

    public function test_delete_data_for_manager_keeps_other_users_records(): void {
        global $DB;
        $context = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->manageruser, 'local_debt', [$context->id]));

        $this->assertTrue($DB->record_exists('local_debt_item', ['userid' => $this->user2->id]));
        $this->assertFalse($DB->record_exists('local_debt_txn', ['usermodified' => $this->manageruser->id]));
        $this->assertFalse($DB->record_exists('local_debt_item', ['usermodified' => $this->manageruser->id]));
        $this->assertFalse($DB->record_exists('local_debt_fee', ['usermodified' => $this->manageruser->id]));
        $this->assertFalse($DB->record_exists('local_debt_pass', ['usermodified' => $this->manageruser->id]));
        $this->assertTrue($DB->record_exists('local_debt_pass', ['userid' => $this->user1->id]));
        $this->assertTrue($DB->record_exists('local_debt_fee', ['name' => 'Books']));
    }

    public function test_delete_data_for_users(): void {
        global $DB;
        $context = \context_system::instance();
        provider::delete_data_for_users(new approved_userlist($context, 'local_debt', [$this->user2->id]));

        $this->assertFalse($DB->record_exists('local_debt_item', ['userid' => $this->user2->id]));
        $this->assertTrue($DB->record_exists('local_debt_item', ['userid' => $this->user1->id]));
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertEquals(0, $DB->count_records('local_debt_item'));
        $this->assertEquals(0, $DB->count_records('local_debt_txn'));
        $this->assertEquals(0, $DB->count_records('local_debt_payreq'));
        $this->assertEquals(0, $DB->count_records('local_debt_pass'));
    }

    public function test_payment_records_are_handled_for_core_payment(): void {
        global $DB;
        \core\plugininfo\paygw::enable_plugin('paypal', 1);
        $paymentgenerator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $paymentgenerator->create_payment_account(['gateways' => 'paypal']);
        $request = payment_request::get_or_create($this->user1->id, 'USD', 60);
        $paymentid = $paymentgenerator->create_payment([
            'accountid' => $account->get('id'),
            'component' => 'local_debt',
            'paymentarea' => 'debt',
            'itemid' => $request->id,
            'userid' => $this->user1->id,
            'amount' => 60,
            'currency' => 'USD',
        ]);
        // The PayPal gateway exports its own record of the payment.
        $DB->insert_record('paygw_paypal', ['paymentid' => $paymentid, 'pp_orderid' => 'TEST-1']);
        payment_request::deliver($request->id, $paymentid, $this->user1->id);

        $this->assertEquals(SYSCONTEXTID, provider::get_contextid_for_payment('debt', $request->id));

        $userlist = new userlist(\context_system::instance(), 'core_payment');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->user1->id], $userlist->get_userids());

        // Exporting on behalf of core_payment exports the payment.
        $context = \context_system::instance();
        provider::export_user_data(new approved_contextlist($this->user1, 'core_payment', [$context->id]));
        $this->assertTrue(writer::with_context($context)->has_any_data());

        // Deleting on behalf of core_payment removes the payment but leaves the plugin data alone.
        $context = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->user1, 'core_payment', [$context->id]));
        $this->assertFalse($DB->record_exists('payments', ['id' => $paymentid]));
        $this->assertTrue($DB->record_exists('local_debt_item', ['userid' => $this->user1->id]));
    }

    public function test_credit_and_payments_for_others(): void {
        global $DB;
        $context = \context_system::instance();
        manager::record_payment($this->user1->id, 100, 'USD');
        payment_request::get_or_create($this->user2->id, 'EUR', 50, $this->user3->id);

        $contextlist = new approved_contextlist($this->user1, 'local_debt', [$context->id]);
        provider::export_user_data($contextlist);
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_debt')]);
        $this->assertEquals(40, $data->credit[0]['amount']);

        // The payer is found and exported too.
        $this->assertCount(1, provider::get_contexts_for_userid($this->user3->id));
        writer::reset();
        provider::export_user_data(new approved_contextlist($this->user3, 'local_debt', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_debt')]);
        $this->assertCount(1, $data->paymentsforothers);

        provider::delete_data_for_user(new approved_contextlist($this->user1, 'local_debt', [$context->id]));
        $this->assertFalse($DB->record_exists('local_debt_credit', ['userid' => $this->user1->id]));
        $this->assertEquals(0, $DB->count_records('local_debt_alloc'));

        provider::delete_data_for_user(new approved_contextlist($this->user3, 'local_debt', [$context->id]));
        $this->assertFalse($DB->record_exists('local_debt_payreq', ['payerid' => $this->user3->id]));
        $this->assertTrue($DB->record_exists('local_debt_payreq', ['userid' => $this->user2->id]));
    }
}
