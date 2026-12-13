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
 * Form to charge the users selected in the bulk user actions.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class charge_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement(
            'static',
            'selectedusers',
            get_string('selectedusers', 'local_debt'),
            $this->_customdata['count']
        );

        $modes = [
            manager::MODE_ADD => get_string('mode_add', 'local_debt'),
            manager::MODE_SET => get_string('mode_set', 'local_debt'),
            manager::MODE_IFNONE => get_string('mode_ifnone', 'local_debt'),
        ];
        $mform->addElement('select', 'mode', get_string('mode', 'local_debt'), $modes);
        $mform->addHelpButton('mode', 'mode', 'local_debt');

        $mform->addElement('float', 'amount', get_string('amount', 'local_debt'));
        $mform->addRule('amount', null, 'required', null, 'client');
        $mform->addHelpButton('amount', 'amount', 'local_debt');

        $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), manager::get_currency_menu());
        $mform->setDefault('currency', manager::get_default_currency());

        $mform->addElement('textarea', 'note', get_string('note', 'local_debt'), ['rows' => 3, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addHelpButton('note', 'note', 'local_debt');

        $this->add_action_buttons(true, get_string('chargeusers', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $amount = (float) ($data['amount'] ?? 0);
        $allowzero = ($data['mode'] ?? '') === manager::MODE_SET;
        if (!is_finite($amount) || $amount < 0 || (!$allowzero && $amount <= 0)) {
            $errors['amount'] = get_string('invalidamount', 'local_debt');
        }
        if (!manager::is_valid_currency($data['currency'] ?? '')) {
            $errors['currency'] = get_string('invalidcurrency', 'local_debt');
        }
        return $errors;
    }
}
