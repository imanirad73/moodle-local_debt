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
 * A printable receipt for a payment.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_debt\local\payment_request;
use local_debt\manager;

$id = required_param('id', PARAM_INT);

require_login(null, false);
$txn = $DB->get_record('local_debt_txn', ['id' => $id], '*', MUST_EXIST);
if (!in_array($txn->type, [manager::TXN_PAYMENT, manager::TXN_MANUALPAYMENT], true)) {
    throw new moodle_exception('invalidrecord', 'error');
}
$payment = $txn->paymentid ? $DB->get_record('payments', ['id' => $txn->paymentid]) : null;

// Who owes it, who paid it, a parent of who owes it, or staff who can see balances.
$context = context_system::instance();
$allowed = (int) $txn->userid === (int) $USER->id
    || ($payment && (int) $payment->userid === (int) $USER->id)
    || payment_request::can_pay_for((int) $USER->id, (int) $txn->userid);
if (!$allowed) {
    require_capability('local/debt:view', $context);
}

$user = core_user::get_user($txn->userid, '*', MUST_EXIST);
$url = new moodle_url('/local/debt/receipt.php', ['id' => $id]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('receipt', 'local_debt'));
$PAGE->set_heading(format_string($SITE->fullname));
$PAGE->requires->js_amd_inline("document.getElementById('local_debt-print')
    .addEventListener('click', function() { window.print(); });");

$rows = [
    get_string('receiptnumber', 'local_debt') => (string) $txn->id,
    get_string('date') => userdate($txn->timecreated, get_string('strftimedatetime', 'langconfig')),
    get_string('receivedfrom', 'local_debt') => fullname($user),
];
if ($payment && (int) $payment->userid !== (int) $txn->userid) {
    $payer = core_user::get_user($payment->userid);
    if ($payer) {
        $rows[get_string('paidby', 'local_debt')] = fullname($payer);
    }
}
$rows[get_string('amountreceived', 'local_debt')] = html_writer::tag(
    'strong',
    manager::format_amount((float) $txn->amount, $txn->currency)
);
$rows[get_string('paymentmethod', 'local_debt')] = $txn->type === manager::TXN_PAYMENT
    ? get_string('paymentmethod_online', 'local_debt', $payment ? get_string('pluginname', 'paygw_' . $payment->gateway) : '')
    : get_string('paymentmethod_recorded', 'local_debt');
if ((string) $txn->note !== '') {
    $rows[get_string('note', 'local_debt')] = s($txn->note);
}

echo $OUTPUT->header();
echo html_writer::start_div('local_debt-receipt');
echo $OUTPUT->heading(get_string('receipt', 'local_debt'));
echo html_writer::div(format_string($SITE->fullname), 'h5 mb-3');

$table = new html_table();
$table->attributes['class'] = 'generaltable';
foreach ($rows as $label => $value) {
    $cell = new html_table_cell($label);
    $cell->header = true;
    $cell->attributes['scope'] = 'row';
    $table->data[] = [$cell, $value];
}
echo html_writer::table($table);

// What the payment paid.
$allocations = manager::get_allocations((int) $txn->id);
$applied = 0.0;
if ($allocations) {
    echo $OUTPUT->heading(get_string('receiptitems', 'local_debt'), 4);
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [get_string('item', 'local_debt'), get_string('amount', 'local_debt')];
    foreach ($allocations as $item) {
        $table->data[] = [format_string($item->title), manager::format_amount((float) $item->allocated, $txn->currency)];
        $applied += (float) $item->allocated;
    }
    echo html_writer::table($table);
}
$credited = round((float) $txn->amount - $applied, 5);
if ($allocations && $credited > manager::EPSILON) {
    echo html_writer::tag('p', get_string('receiptcredit', 'local_debt', manager::format_amount($credited, $txn->currency)));
}
$balance = manager::format_amount((float) $txn->balance, $txn->currency);
echo html_writer::tag('p', get_string('receiptbalance', 'local_debt', $balance));
echo html_writer::end_div();

echo html_writer::tag('button', get_string('printreceipt', 'local_debt'), [
    'type' => 'button',
    'id' => 'local_debt-print',
    'class' => 'btn btn-primary d-print-none',
]);
echo $OUTPUT->footer();
