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
 * Form to let a user keep access until a date although a payment is overdue.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pass_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $pass = $this->_customdata['pass'] ?? null;

        $mform->addElement('hidden', 'userid', $this->_customdata['userid']);
        $mform->setType('userid', PARAM_INT);

        $mform->addElement('static', 'passinfo', '', get_string('allowaccess_help', 'local_debt'));

        $mform->addElement('date_selector', 'timeuntil', get_string('allowaccessuntil', 'local_debt'));
        $mform->setDefault('timeuntil', $pass ? (int) $pass->timeuntil : time() + 7 * DAYSECS);

        $mform->addElement('textarea', 'note', get_string('reason', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addRule('note', null, 'required', null, 'client');
        if ($pass) {
            $mform->setDefault('note', $pass->note);
        }

        $this->add_action_buttons(true, get_string('allowaccess', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if ((int) $data['timeuntil'] < usergetmidnight(time())) {
            $errors['timeuntil'] = get_string('dateinpast', 'local_debt');
        }
        if (trim($data['note'] ?? '') === '') {
            $errors['note'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Returns the end of the chosen day: the pass lasts the whole day.
     *
     * @return int|null
     */
    public function get_time_until(): ?int {
        $data = $this->get_data();
        return $data ? (int) $data->timeuntil + DAYSECS - 1 : null;
    }
}
