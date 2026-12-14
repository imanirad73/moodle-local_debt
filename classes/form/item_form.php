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
 * Form to change the title, amount or due date of an item.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $item = $this->_customdata['item'];

        $mform->addElement('hidden', 'id', $item->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'action', 'edit');
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement('text', 'title', get_string('itemtitle', 'local_debt'), ['size' => 50]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->setDefault('title', $item->title);

        $mform->addElement('float', 'amount', get_string('amountwithcurrency', 'local_debt', $item->currency));
        $mform->setDefault('amount', (float) $item->amount);
        if ((float) $item->paid > 0) {
            $mform->addElement('static', 'paidinfo', '', get_string(
                'alreadypaid',
                'local_debt',
                manager::format_amount((float) $item->paid, $item->currency)
            ));
        }

        $mform->addElement('date_selector', 'duedate', get_string('duedate', 'local_debt'));
        $mform->setDefault('duedate', (int) $item->duedate);

        $mform->addElement('textarea', 'note', get_string('note', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addHelpButton('note', 'note', 'local_debt');

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $item = $this->_customdata['item'];
        $amount = (float) ($data['amount'] ?? 0);
        if (!is_finite($amount) || $amount <= 0) {
            $errors['amount'] = get_string('invalidamount', 'local_debt');
        } else if ($amount < (float) $item->paid + (float) $item->discount - manager::EPSILON) {
            $errors['amount'] = get_string('amountbelowpaid', 'local_debt');
        }
        return $errors;
    }
}
