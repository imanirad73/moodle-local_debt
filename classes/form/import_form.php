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

use local_debt\local\importer;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/csvlib.class.php');

/**
 * Form to upload a CSV file of charges.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('static', 'importinfo', '', get_string('importcharges_help', 'local_debt'));
        $example = \html_writer::tag(
            'pre',
            "user,title,amount,currency,duedate,note\nstudent1,Books,25,USD,2026-09-23,\nstudent2,Trip,40,,,",
            ['dir' => 'ltr', 'style' => 'text-align: left']
        );
        $mform->addElement('static', 'importexample', get_string('importexample', 'local_debt'), $example);

        $mform->addElement('filepicker', 'csvfile', get_string('file'), null, ['accepted_types' => ['.csv', '.txt']]);
        $mform->addRule('csvfile', null, 'required');

        $fields = [];
        foreach (importer::USERFIELDS as $field) {
            $fields[$field] = get_string($field);
        }
        $mform->addElement('select', 'userfield', get_string('importuserfield', 'local_debt'), $fields);
        $mform->addHelpButton('userfield', 'importuserfield', 'local_debt');

        $delimiters = \csv_import_reader::get_delimiter_list();
        $mform->addElement('select', 'delimiter', get_string('csvdelimiter', 'tool_uploaduser'), $delimiters);
        $mform->setDefault('delimiter', 'comma');

        $mform->addElement('select', 'encoding', get_string('encoding', 'tool_uploaduser'), \core_text::get_encodings());
        $mform->setDefault('encoding', 'UTF-8');

        $this->add_action_buttons(false, get_string('importpreview', 'local_debt'));
    }
}
