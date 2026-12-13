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

use local_debt\manager;

/**
 * Tests for the validation of the plugin forms.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\form\charge_form
 * @covers     \local_debt\form\adjust_form
 * @covers     \local_debt\form\pay_form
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
        $form = new charge_form(new \moodle_url('/local/debt/charge.php'), ['count' => 3]);
        $valid = ['mode' => manager::MODE_ADD, 'amount' => 10, 'currency' => 'USD', 'note' => ''];

        $this->assertEmpty($form->validation($valid, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => 0] + $valid, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => -5] + $valid, []));
        $this->assertArrayHasKey('currency', $form->validation(['currency' => 'XYZ'] + $valid, []));
        // Setting balances to zero is allowed.
        $this->assertEmpty($form->validation(['mode' => manager::MODE_SET, 'amount' => 0] + $valid, []));
    }

    public function test_adjust_form_validation(): void {
        $user = $this->getDataGenerator()->create_user();
        manager::charge($user->id, 100, 'USD');
        $form = new adjust_form(new \moodle_url('/local/debt/user.php', ['id' => $user->id]), ['userid' => $user->id]);
        $base = ['id' => $user->id, 'currency' => 'USD', 'note' => ''];

        $this->assertEmpty($form->validation(['action' => manager::TXN_CHARGE, 'amount' => 5] + $base, []));
        $this->assertArrayHasKey('amount', $form->validation(['action' => manager::TXN_CHARGE, 'amount' => 0] + $base, []));
        $this->assertEmpty($form->validation(['action' => manager::TXN_MANUALPAYMENT, 'amount' => 100] + $base, []));
        $this->assertArrayHasKey(
            'amount',
            $form->validation(['action' => manager::TXN_MANUALPAYMENT, 'amount' => 101] + $base, [])
        );
        $this->assertEmpty($form->validation(['action' => manager::TXN_SET, 'amount' => 0] + $base, []));
        $this->assertEmpty($form->validation(['action' => manager::TXN_WAIVE, 'amount' => 0] + $base, []));
        $this->assertArrayHasKey(
            'currency',
            $form->validation(['action' => manager::TXN_WAIVE, 'currency' => 'EUR', 'amount' => 0] + $base, [])
        );
        $this->assertArrayHasKey('action', $form->validation(['action' => 'other', 'amount' => 1] + $base, []));
    }

    public function test_pay_form_validation(): void {
        $form = new pay_form(
            new \moodle_url('/local/debt/pay.php'),
            ['currency' => 'USD', 'balance' => 100.0, 'minimum' => 20.0]
        );
        $this->assertEmpty($form->validation(['currency' => 'USD', 'amount' => 20], []));
        $this->assertEmpty($form->validation(['currency' => 'USD', 'amount' => 100], []));
        $this->assertArrayHasKey('amount', $form->validation(['currency' => 'USD', 'amount' => 19.99], []));
        $this->assertArrayHasKey('amount', $form->validation(['currency' => 'USD', 'amount' => 100.01], []));
    }
}
