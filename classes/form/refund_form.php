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
 * Form to record that credit was paid back to a user.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class refund_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $credits = $this->_customdata['credits'];

        $mform->addElement('hidden', 'userid', $this->_customdata['userid']);
        $mform->setType('userid', PARAM_INT);

        $mform->addElement('static', 'refundinfo', '', get_string('refundinfo', 'local_debt'));

        $menu = [];
        foreach ($credits as $currency => $amount) {
            $menu[$currency] = get_string('currencycredit', 'local_debt', (object) [
                'currency' => $currency,
                'amount' => manager::format_amount($amount, $currency),
            ]);
        }
        $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), $menu);

        $mform->addElement('float', 'amount', get_string('refundamount', 'local_debt'));
        $mform->setDefault('amount', reset($credits));

        $mform->addElement('textarea', 'note', get_string('note', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addRule('note', null, 'required', null, 'client');

        $this->add_action_buttons(true, get_string('refund', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $credits = $this->_customdata['credits'];
        $currency = $data['currency'] ?? '';
        $amount = (float) ($data['amount'] ?? 0);
        if (!isset($credits[$currency])) {
            $errors['currency'] = get_string('invalidcurrency', 'local_debt');
        } else if (!is_finite($amount) || $amount <= 0) {
            $errors['amount'] = get_string('invalidamount', 'local_debt');
        } else if ($amount > $credits[$currency] + manager::EPSILON) {
            $errors['amount'] = get_string('refundovercredit', 'local_debt');
        }
        if (trim($data['note'] ?? '') === '') {
            $errors['note'] = get_string('required');
        }
        return $errors;
    }
}
