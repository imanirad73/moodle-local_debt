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
 * Form where a user chooses how much of the balance to pay now.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pay_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $currency = $this->_customdata['currency'];
        $balance = $this->_customdata['balance'];
        $minimum = $this->_customdata['minimum'];

        $mform->addElement('hidden', 'currency', $currency);
        $mform->setType('currency', PARAM_ALPHA);

        $mform->addElement('float', 'amount', get_string('amounttopay', 'local_debt'));
        $mform->setDefault('amount', $balance);
        $mform->addRule('amount', null, 'required', null, 'client');
        $mform->addElement('static', 'amountrange', '', get_string('amountrange', 'local_debt', (object) [
            'min' => manager::format_amount($minimum, $currency),
            'max' => manager::format_amount($balance, $currency),
        ]));

        $this->add_action_buttons(false, get_string('continuetopayment', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $amount = (float) ($data['amount'] ?? 0);
        $epsilon = 0.000005;
        if (
            !is_finite($amount) || $amount < $this->_customdata['minimum'] - $epsilon
                || $amount > $this->_customdata['balance'] + $epsilon
        ) {
            $errors['amount'] = get_string('amountoutofrange', 'local_debt');
        }
        return $errors;
    }
}
