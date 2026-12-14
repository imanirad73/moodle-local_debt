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

/**
 * Lets a user keep access until a date although a payment is overdue, or ends that.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\manager;

$userid = required_param('userid', PARAM_INT);
$remove = optional_param('remove', 0, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/local/debt/pass.php', ['userid' => $userid]);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
require_capability('local/debt:manage', context_system::instance());
$user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
$return = new moodle_url('/local/debt/user.php', ['id' => $userid]);
$PAGE->navbar->add(fullname($user), $return);
$PAGE->navbar->add(get_string('allowaccess', 'local_debt'));

if ($remove) {
    if ($confirm && confirm_sesskey()) {
        manager::remove_pass($userid);
        redirect($return, get_string('passremoved', 'local_debt'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmremovepass', 'local_debt', fullname($user)),
        new moodle_url($url, ['remove' => 1, 'confirm' => 1, 'sesskey' => sesskey()]),
        $return
    );
    echo $OUTPUT->footer();
    die();
}

$form = new \local_debt\form\pass_form(new moodle_url('/local/debt/pass.php'), [
    'userid' => $userid,
    'pass' => manager::get_pass($userid),
]);
if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    manager::set_pass($userid, $form->get_time_until(), trim($data->note));
    redirect($return, get_string('passsaved', 'local_debt'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('allowaccess', 'local_debt') . ': ' . fullname($user));
$form->display();
echo $OUTPUT->footer();
