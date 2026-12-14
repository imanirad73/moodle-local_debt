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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to waive or cancel an item, with the reason.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class close_item_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $action = $this->_customdata['action'];

        $mform->addElement('hidden', 'id', $this->_customdata['item']->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'action', $action);
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement('static', 'explain', '', get_string('confirm' . $action, 'local_debt', $this->_customdata['a']));
        if ($action === 'cancel' && (float) $this->_customdata['item']->paid > 0) {
            $mform->addElement('static', 'paidcredit', '', get_string('cancelkeepscredit', 'local_debt', $this->_customdata['a']));
        }

        $mform->addElement('textarea', 'note', get_string('reason', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addRule('note', null, 'required', null, 'client');

        $this->add_action_buttons(true, get_string('action_' . $action, 'local_debt'));
    }
}
