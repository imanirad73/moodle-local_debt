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

namespace local_debt\form;

use local_debt\fee;
use local_debt\local\payment_request;

/**
 * Tests for the validation of the plugin forms.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\form\charge_form
 * @covers     \local_debt\form\item_form
 * @covers     \local_debt\form\payment_form
 * @covers     \local_debt\form\pay_form
 * @covers     \local_debt\form\fee_form
 * @covers     \local_debt\form\discount_form
 * @covers     \local_debt\form\pass_form
 */
final class forms_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notifyusers', 0, 'local_debt');
    }

    public function test_charge_form_validation(): void {
        $fee = $this->getDataGenerator()->get_plugin_generator('local_debt')->create_fee();
        $inactive = $this->getDataGenerator()->get_plugin_generator('local_debt')->create_fee(['active' => 0]);
        $form = new charge_form(new \moodle_url('/local/debt/charge.php'), ['who' => '3']);

        $oneoff = ['type' => charge_form::TYPE_ONEOFF, 'title' => 'Books', 'amount' => 10, 'currency' => 'USD',
            'duedate' => time(), 'note' => ''];
        $this->assertEmpty($form->validation($oneoff, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 0] + $oneoff, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => -5] + $oneoff, []));
        $this->assertArrayHasKey('currency', $form->validation(['currency' => 'XYZ'] + $oneoff, []));
        $this->assertArrayHasKey('title', $form->validation(['title' => ' '] + $oneoff, []));

        $this->assertEmpty($form->validation(['type' => charge_form::TYPE_FEE, 'feeid' => $fee->id], []));
        $this->assertArrayHasKey('feeid', $form->validation(['type' => charge_form::TYPE_FEE, 'feeid' => $inactive->id], []));
    }

    public function test_item_form_validation(): void {
        $user = $this->getDataGenerator()->create_user();
        $item = $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        \local_debt\manager::record_payment($user->id, 30, 'USD');
        $item = \local_debt\manager::get_item($item->id);
        $form = new item_form(new \moodle_url('/local/debt/item.php'), ['item' => $item]);
        $base = ['id' => $item->id, 'title' => 'Tuition', 'duedate' => time(), 'note' => ''];

        $this->assertEmpty($form->validation(['amount' => 30] + $base, []));
        $this->assertEmpty($form->validation(['amount' => 150] + $base, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 29] + $base, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 0] + $base, []));
    }

    public function test_payment_form_validation(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_debt')->charge($user->id, 100, 'USD');
        $balances = \local_debt\manager::get_balances($user->id);
        $form = new payment_form(new \moodle_url('/local/debt/payment.php'), ['userid' => $user->id, 'balances' => $balances]);
        $base = ['userid' => $user->id, 'currency' => 'USD', 'note' => ''];

        $this->assertEmpty($form->validation(['amount' => 100] + $base, []));
        $this->assertEmpty($form->validation(['amount' => 1] + $base, []));
        // More than is owed is kept as credit.
        $this->assertEmpty($form->validation(['amount' => 101] + $base, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 0] + $base, []));
        $this->assertArrayHasKey('currency', $form->validation(['amount' => 10, 'currency' => 'EUR'] + $base, []));
    }

    public function test_pay_form_validation(): void {
        $options = [
            payment_request::OPTION_DUE => ['amount' => 40.0],
            payment_request::OPTION_ALL => ['amount' => 100.0],
            payment_request::OPTION_OTHER => ['min' => 20.0, 'max' => 100.0],
        ];
        $form = new pay_form(new \moodle_url('/local/debt/pay.php'), ['currency' => 'USD', 'options' => $options]);
        $base = ['currency' => 'USD'];

        $this->assertEmpty($form->validation(['option' => payment_request::OPTION_DUE] + $base, []));
        $this->assertArrayHasKey('optiongroup', $form->validation(['option' => payment_request::OPTION_NEXT] + $base, []));
        $other = ['option' => payment_request::OPTION_OTHER] + $base;
        $this->assertEmpty($form->validation(['amount' => 20] + $other, []));
        $this->assertEmpty($form->validation(['amount' => 100] + $other, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 19.99] + $other, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 100.01] + $other, []));
    }

    public function test_fee_form_validation(): void {
        $form = new fee_form(new \moodle_url('/local/debt/fee.php'), []);
        $base = [
            'id' => 0, 'name' => 'Tuition', 'currency' => 'USD', 'duetype' => fee::DUE_FIXED,
            'instamount' => [100, ''], 'instduedate' => [time(), time()], 'instduedays' => [0, 0],
            'targettype' => fee::TARGET_NONE, 'active' => 1,
        ];
        $this->assertEmpty($form->validation($base, []));
        $this->assertArrayHasKey('name', $form->validation(['name' => ''] + $base, []));
        $this->assertArrayHasKey('instamount[0]', $form->validation(['instamount' => ['', 0]] + $base, []));
        $this->assertArrayHasKey('cohortid', $form->validation(['targettype' => fee::TARGET_COHORT] + $base, []));
        $this->assertArrayHasKey('courseid', $form->validation(['targettype' => fee::TARGET_COURSE, 'roleid' => 5] + $base, []));
        $relative = ['duetype' => fee::DUE_RELATIVE, 'instduedays' => [-1, 0]] + $base;
        $this->assertArrayHasKey('instduedays[0]', $form->validation($relative, []));
    }

    public function test_discount_form_validation(): void {
        $fee = $this->getDataGenerator()->get_plugin_generator('local_debt')->create_fee();
        $form = new discount_form(new \moodle_url('/local/debt/discount.php'), ['who' => '2']);
        $base = ['scope' => discount_form::SCOPE_FEE, 'feeid' => $fee->id, 'currency' => 'USD',
            'type' => discount_form::TYPE_PERCENT, 'value' => 20, 'note' => 'Sibling'];

        $this->assertEmpty($form->validation($base, []));
        $this->assertArrayHasKey('value', $form->validation(['value' => 101] + $base, []));
        $this->assertArrayHasKey('value', $form->validation(['value' => 0] + $base, []));
        $this->assertEmpty($form->validation(['type' => discount_form::TYPE_AMOUNT, 'value' => 500] + $base, []));
        $this->assertArrayHasKey('note', $form->validation(['note' => ' '] + $base, []));
        $this->assertArrayHasKey('feeid', $form->validation(['feeid' => 0] + $base, []));
        $all = ['scope' => discount_form::SCOPE_ALL, 'currency' => 'XYZ'] + $base;
        $this->assertArrayHasKey('currency', $form->validation($all, []));
    }

    public function test_pass_form_validation(): void {
        $user = $this->getDataGenerator()->create_user();
        $form = new pass_form(new \moodle_url('/local/debt/pass.php'), ['userid' => $user->id]);
        $base = ['userid' => $user->id, 'timeuntil' => time() + DAYSECS, 'note' => 'Bank transfer'];

        $this->assertEmpty($form->validation($base, []));
        $this->assertEmpty($form->validation(['timeuntil' => usergetmidnight(time())] + $base, []));
        $this->assertArrayHasKey('timeuntil', $form->validation(['timeuntil' => time() - 2 * DAYSECS] + $base, []));
        $this->assertArrayHasKey('note', $form->validation(['note' => ''] + $base, []));
    }

    public function test_fee_form_late_fee_validation(): void {
        $form = new fee_form(new \moodle_url('/local/debt/fee.php'));
        $base = ['name' => 'Tuition', 'currency' => 'USD', 'duetype' => fee::DUE_FIXED, 'instamount' => [100],
            'instduedate' => [time()], 'instduedays' => [0], 'targettype' => fee::TARGET_NONE,
            'latefeetype' => fee::LATE_PERCENT, 'latefeevalue' => 5, 'latefeedays' => 3];

        $this->assertEmpty($form->validation($base, []));
        $this->assertArrayHasKey('latefeevalue', $form->validation(['latefeevalue' => 150] + $base, []));
        $this->assertArrayHasKey('latefeedays', $form->validation(['latefeedays' => -1] + $base, []));
        $this->assertEmpty($form->validation(['latefeetype' => fee::LATE_NONE, 'latefeevalue' => 0] + $base, []));
    }

    public function test_fee_form_shows_saved_cohort_and_late_fee(): void {
        global $PAGE;
        $PAGE->set_url('/local/debt/fee.php');
        $cohort = $this->getDataGenerator()->create_cohort(['name' => 'Class of 2027']);
        $fee = $this->getDataGenerator()->get_plugin_generator('local_debt')->create_fee([
            'targettype' => fee::TARGET_COHORT,
            'targetid' => $cohort->id,
            'latefeetype' => fee::LATE_PERCENT,
            'latefeevalue' => 5,
            'latefeedays' => 7,
        ]);
        $form = new fee_form(new \moodle_url('/local/debt/fee.php'), ['fee' => $fee]);
        $form->set_data($fee);
        $html = $form->render();

        $this->assertMatchesRegularExpression('/<option value="' . $cohort->id . '" selected>Class of 2027<\/option>/', $html);
        $this->assertEquals(1, preg_match('/<input[^>]*name="latefeevalue"[^>]*>/', $html, $matches));
        $this->assertStringContainsString('value="5"', $matches[0]);
    }
}
