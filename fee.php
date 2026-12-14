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
 * Creates, changes or deletes a fee.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\fee;

$id = optional_param('id', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/local/debt/fee.php', ['id' => $id]);
admin_externalpage_setup('local_debt_fees', '', null, $url);
require_capability('local/debt:manage', context_system::instance());
$returnurl = new moodle_url('/local/debt/fees.php');

$fee = $id ? fee::get($id) : null;
$used = $fee && fee::is_used($id);

if ($fee && $delete) {
    if ($used) {
        throw new moodle_exception('feeinuse', 'local_debt', $returnurl);
    }
    if ($confirm && confirm_sesskey()) {
        fee::delete($id);
        redirect($returnurl, get_string('feedeleted', 'local_debt'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $PAGE->navbar->add(format_string($fee->name));
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmdeletefee', 'local_debt', format_string($fee->name)),
        new moodle_url($url, ['delete' => 1, 'confirm' => 1, 'sesskey' => sesskey()]),
        $returnurl
    );
    echo $OUTPUT->footer();
    die();
}

$form = new \local_debt\form\fee_form(new moodle_url('/local/debt/fee.php'), ['fee' => $fee, 'used' => $used]);
if ($fee) {
    $form->set_data($fee);
}

if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($submitted = $form->get_fee()) {
    [$data, $instalments] = $submitted;
    $feeid = fee::save($data, $instalments);
    $charged = fee::sync(fee::get($feeid));
    $message = get_string('feesaved', 'local_debt');
    if ($charged) {
        $message .= ' ' . get_string('feechargednow', 'local_debt', $charged);
    }
    redirect($returnurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$title = $fee ? format_string($fee->name) : get_string('addfee', 'local_debt');
$PAGE->navbar->add($title);
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
