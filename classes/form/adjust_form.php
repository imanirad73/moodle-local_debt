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
 * Form to change the balance of one user.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class adjust_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', $this->_customdata['userid']);
        $mform->setType('id', PARAM_INT);

        $actions = [
            manager::TXN_CHARGE => get_string('action_charge', 'local_debt'),
            manager::TXN_MANUALPAYMENT => get_string('action_manualpayment', 'local_debt'),
            manager::TXN_SET => get_string('action_set', 'local_debt'),
            manager::TXN_WAIVE => get_string('action_waive', 'local_debt'),
        ];
        $mform->addElement('select', 'action', get_string('action', 'local_debt'), $actions);

        $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), manager::get_currency_menu());
        $mform->setDefault('currency', $this->_customdata['currency'] ?? manager::get_default_currency());

        $mform->addElement('float', 'amount', get_string('amount', 'local_debt'));
        $mform->setDefault('amount', 0);
        $mform->hideIf('amount', 'action', 'eq', manager::TXN_WAIVE);

        $mform->addElement('textarea', 'note', get_string('note', 'local_debt'), ['rows' => 3, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addHelpButton('note', 'note', 'local_debt');

        $this->add_action_buttons(false, get_string('savechanges'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $currency = $data['currency'] ?? '';
        if (!manager::is_valid_currency($currency)) {
            $errors['currency'] = get_string('invalidcurrency', 'local_debt');
            return $errors;
        }
        $action = $data['action'] ?? '';
        $amount = (float) ($data['amount'] ?? 0);
        $balance = manager::get_balance((int) $this->_customdata['userid'], $currency);

        switch ($action) {
            case manager::TXN_CHARGE:
            case manager::TXN_MANUALPAYMENT:
                if (!is_finite($amount) || $amount <= 0) {
                    $errors['amount'] = get_string('invalidamount', 'local_debt');
                } else if ($action === manager::TXN_MANUALPAYMENT && $amount > $balance + 0.000005) {
                    $errors['amount'] = get_string(
                        'amountoverbalance',
                        'local_debt',
                        manager::format_amount($balance, $currency)
                    );
                }
                break;
            case manager::TXN_SET:
                if (!is_finite($amount) || $amount < 0) {
                    $errors['amount'] = get_string('invalidamount', 'local_debt');
                }
                break;
            case manager::TXN_WAIVE:
                if ($balance <= 0) {
                    $errors['currency'] = get_string('nothingtowaive', 'local_debt');
                }
                break;
            default:
                $errors['action'] = get_string('invalidaction', 'local_debt');
        }
        return $errors;
    }
}
