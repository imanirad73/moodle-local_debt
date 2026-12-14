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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to record a payment received offline, for example in cash or by bank transfer.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payment_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $balances = $this->_customdata['balances'];

        $mform->addElement('hidden', 'userid', $this->_customdata['userid']);
        $mform->setType('userid', PARAM_INT);

        $currencies = [];
        foreach ($balances as $code => $balance) {
            $currencies[$code] = get_string('currencyowed', 'local_debt', (object) [
                'currency' => $code,
                'amount' => manager::format_amount($balance->amount, $code),
            ]);
        }
        $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), $currencies);

        $mform->addElement('float', 'amount', get_string('amountreceived', 'local_debt'));
        $mform->addRule('amount', null, 'required', null, 'client');
        $mform->addHelpButton('amount', 'amountreceived', 'local_debt');
        if (count($balances) === 1) {
            $mform->setDefault('amount', reset($balances)->amount);
        }

        $mform->addElement('textarea', 'note', get_string('note', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addHelpButton('note', 'paymentnote', 'local_debt');

        $this->add_action_buttons(true, get_string('recordpayment', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $balances = $this->_customdata['balances'];
        $currency = $data['currency'] ?? '';
        if (!isset($balances[$currency])) {
            $errors['currency'] = get_string('invalidcurrency', 'local_debt');
            return $errors;
        }
        $amount = (float) ($data['amount'] ?? 0);
        $balance = manager::get_balance((int) $this->_customdata['userid'], $currency);
        if (!is_finite($amount) || $amount <= 0) {
            $errors['amount'] = get_string('invalidamount', 'local_debt');
        } else if ($amount > $balance + manager::EPSILON) {
            $errors['amount'] = get_string('amountoverbalance', 'local_debt', manager::format_amount($balance, $currency));
        }
        return $errors;
    }
}
