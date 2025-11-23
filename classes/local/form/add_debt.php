<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_debt\local\form;

defined('MOODLE_INTERNAL') || die();
require_once("$CFG->libdir/formslib.php");

/**
 * Form to add debts to users.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imani rad <airid73@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_debt extends \moodleform
{
    /**
     * Form definition.
     */
    public function definition(): void
    {
        $mform = $this->_form;

        $options = array(
            'replace' => get_string('replace_amount', 'local_debt'),
            'plus' => get_string('plus_amount', 'local_debt'),
            'keep' => get_string('keep_amount', 'local_debt'),
        );
        $mform->addElement('select', 'update', get_string('update_amount', 'local_debt'), $options);
        $mform->addHelpButton('update', 'update_amount', 'local_debt');

        $mform->addElement('text', 'amount', get_string('amount', 'local_debt'));
        $mform->setType('amount', PARAM_TEXT);
        $mform->addHelpButton('amount', 'amount', 'local_debt');
        $mform->addRule('amount', get_string('amount_empty', 'local_debt'), 'required');

        $this->add_action_buttons(true, get_string('resetconfirm', 'local_debt'));
    }

    /**
     * Form validation.
     *
     * Server side rules do not work for uploaded files, implement serverside rules here if needed.
     *
     * @param array $data array of ("fieldname"=>value) of submitted data
     * @param array $files array of uploaded files "element_name"=>tmp_file_path
     * @return array of "element_name"=>"error_description" if there are errors,
     *         or an empty array if everything is OK (true allowed for backwards compatibility too).
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $validoptions = ['replace', 'plus', 'keep'];
        if (!in_array($data['update'], $validoptions, true)) {
            $errors['update'] = get_string('invalid_update', 'local_debt');
        }

        if($data['amount'] == '' || (float)$data['amount'] <= 0 || !preg_match('/^[0-9]+(\.[0-9]+)?$/', $data['amount'])) {
            $errors['amount'] = get_string('invalid_amount', 'local_debt');
        }

        return $errors;
    }
}