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

/**
 * Page for add debt to users
 *
 * @package    local_debt
 * @copyright  2025 Ali Imani rad <airid73@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
global $SESSION;

$bulk = !empty($SESSION->bulk_users);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
$return = new moodle_url($returnurl ?: '/admin/user/user_bulk.php');

if($bulk) {
    $form = new \local_debt\local\form\add_debt();
    if ($form->is_cancelled()) {
        redirect($return);
    } else if ($fromform = $form->get_data()) {

        if(!empty($users = $SESSION->bulk_users)) {
            $debt = new \local_debt\debt();
            $debt->create_debt($fromform->amount, $fromform->update);
            foreach($users as $userid) {
                $debt->update(intval($userid));
            }
            \core\notification::success(get_string('debtsuccessbulk', 'local_debt'));
        }

        unset($SESSION->bulk_users);
        redirect($return);
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('add_debt', 'local_debt'));
    $form->display();
    echo $OUTPUT->footer();
} else {
    redirect($return);
}