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
 * Records a payment a user made offline, for example in cash or by bank transfer.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\manager;

$userid = required_param('userid', PARAM_INT);

$url = new moodle_url('/local/debt/payment.php', ['userid' => $userid]);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
require_capability('local/debt:manage', context_system::instance());

$user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
$return = new moodle_url('/local/debt/user.php', ['id' => $user->id]);
$balances = manager::get_balances($user->id);
if (!$balances) {
    redirect($return, get_string('nobalance', 'local_debt'));
}

$formurl = new moodle_url('/local/debt/payment.php');
$form = new \local_debt\form\payment_form($formurl, ['userid' => $user->id, 'balances' => $balances]);
if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    manager::record_payment($user->id, (float) $data->amount, $data->currency, null, trim($data->note));
    redirect($return, get_string('paymentrecorded', 'local_debt'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->navbar->add(fullname($user), $return);
$PAGE->navbar->add(get_string('recordpayment', 'local_debt'));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('recordpaymentfor', 'local_debt', fullname($user)));
echo $OUTPUT->paragraph(get_string('recordpayment_help', 'local_debt'));
$form->display();
echo $OUTPUT->footer();
