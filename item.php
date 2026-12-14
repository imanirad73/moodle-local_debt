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
 * Changes, waives or cancels an item a user owes.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\manager;

$id = required_param('id', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);

$url = new moodle_url('/local/debt/item.php', ['id' => $id, 'action' => $action]);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
require_capability('local/debt:manage', context_system::instance());

$item = manager::get_item($id);
$user = $DB->get_record('user', ['id' => $item->userid, 'deleted' => 0], '*', MUST_EXIST);
$return = new moodle_url('/local/debt/user.php', ['id' => $user->id]);
if ((int) $item->status !== manager::STATUS_OPEN) {
    throw new moodle_exception('itemclosed', 'local_debt', $return);
}
if (!in_array($action, ['edit', 'waive', 'cancel'], true)) {
    throw new moodle_exception('invalidaction', 'local_debt', $return);
}
if ($action === 'cancel' && (float) $item->paid > manager::EPSILON) {
    throw new moodle_exception('cannotcancelpaid', 'local_debt', $return);
}

// The form sends the item and the action itself.
$formurl = new moodle_url('/local/debt/item.php');
if ($action === 'edit') {
    $form = new \local_debt\form\item_form($formurl, ['item' => $item]);
} else {
    $form = new \local_debt\form\close_item_form($formurl, ['item' => $item, 'action' => $action, 'a' => (object) [
        'title' => format_string($item->title),
        'amount' => manager::format_amount(manager::get_remaining($item), $item->currency),
        'user' => fullname($user),
    ]]);
}

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    $note = trim($data->note);
    if ($action === 'edit') {
        manager::update_item($id, $data->title, (float) $data->amount, (int) $data->duedate, $note);
    } else if ($action === 'waive') {
        manager::waive_item($id, $note);
    } else {
        manager::cancel_item($id, $note);
    }
    redirect($return, get_string('balanceupdated', 'local_debt'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->navbar->add(fullname($user), $return);
$PAGE->navbar->add(get_string('action_' . $action, 'local_debt'));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('action_' . $action, 'local_debt') . ': ' . format_string($item->title));
$form->display();
echo $OUTPUT->footer();
