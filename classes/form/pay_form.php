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

use local_debt\local\payment_request;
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
        $options = $this->_customdata['options'];

        $mform->addElement('hidden', 'currency', $currency);
        $mform->setType('currency', PARAM_ALPHA);

        $radios = [];
        foreach ($options as $key => $option) {
            if ($key === payment_request::OPTION_OTHER) {
                $label = get_string('payoption_other', 'local_debt');
            } else if ($key === payment_request::OPTION_NEXT) {
                $label = get_string('payoption_next', 'local_debt', (object) [
                    'amount' => manager::format_amount($option['amount'], $currency),
                    'date' => userdate($option['duedate'], get_string('strftimedate', 'langconfig')),
                ]);
            } else {
                $label = get_string('payoption_' . $key, 'local_debt', manager::format_amount($option['amount'], $currency));
            }
            $radios[] = $mform->createElement('radio', 'option', '', $label, $key);
        }
        $mform->addGroup($radios, 'optiongroup', get_string('amounttopay', 'local_debt'), \html_writer::empty_tag('br'), false);
        $mform->setDefault('option', array_key_first($options));

        if (isset($options[payment_request::OPTION_OTHER])) {
            $other = $options[payment_request::OPTION_OTHER];
            $mform->addElement('float', 'amount', get_string('otheramount', 'local_debt'));
            $mform->setDefault('amount', $other['max']);
            $mform->addHelpButton('amount', 'otheramount', 'local_debt');
            $mform->hideIf('amount', 'option', 'neq', payment_request::OPTION_OTHER);
            $mform->addElement('static', 'amountrange', '', get_string('amountrange', 'local_debt', (object) [
                'min' => manager::format_amount($other['min'], $currency),
                'max' => manager::format_amount($other['max'], $currency),
            ]));
            $mform->hideIf('amountrange', 'option', 'neq', payment_request::OPTION_OTHER);
        }

        $this->add_action_buttons(false, get_string('continuetopayment', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $options = $this->_customdata['options'];
        $key = $data['option'] ?? '';
        if (!isset($options[$key])) {
            $errors['optiongroup'] = get_string('required');
        } else if ($key === payment_request::OPTION_OTHER) {
            $amount = (float) ($data['amount'] ?? 0);
            $range = $options[$key];
            if (!is_finite($amount) || $amount < $range['min'] - manager::EPSILON || $amount > $range['max'] + manager::EPSILON) {
                $errors['amount'] = get_string('amountoutofrange', 'local_debt');
            }
        }
        return $errors;
    }

    /**
     * Returns the amount chosen in the submitted form.
     *
     * @return float|null Null when the form was not submitted or not valid.
     */
    public function get_amount(): ?float {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $options = $this->_customdata['options'];
        if ($data->option === payment_request::OPTION_OTHER) {
            return (float) $data->amount;
        }
        return (float) $options[$data->option]['amount'];
    }
}
