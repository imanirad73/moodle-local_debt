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
 * Shows what the current user, or a child they pay for, owes and lets them pay it online.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_debt\local\payment_request;
use local_debt\manager;

require_login(null, false);
if (isguestuser()) {
    redirect(get_login_url());
}

$userid = optional_param('userid', (int) $USER->id, PARAM_INT);
$currency = optional_param('currency', '', PARAM_ALPHA);
$paid = optional_param('paid', 0, PARAM_BOOL);

$self = $userid === (int) $USER->id;
if (!$self && !payment_request::can_pay_for((int) $USER->id, $userid)) {
    throw new required_capability_exception(
        context_user::instance($userid, IGNORE_MISSING) ?: context_system::instance(),
        'local/debt:payforchild',
        'nopermissions',
        ''
    );
}
$user = $self ? $USER : core_user::get_user($userid, '*', MUST_EXIST);

$context = context_system::instance();
$balances = manager::get_balances($userid);
if ($currency !== '' && !isset($balances[$currency])) {
    $currency = '';
}
if ($currency === '' && count($balances) === 1) {
    $currency = array_key_first($balances);
}

$params = $self ? [] : ['userid' => $userid];
$baseurl = new moodle_url('/local/debt/pay.php', $params);
$url = new moodle_url($baseurl, $currency !== '' ? ['currency' => $currency] : []);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('paypagetitle', 'local_debt'));
$PAGE->set_heading(format_string($SITE->fullname));

$accountid = payment_request::get_account_id();
$form = null;
$payment = null;
$unavailable = false;

if ($currency !== '') {
    $options = payment_request::get_options($userid, $currency);
    $amount = null;
    if ($accountid && payment_request::is_currency_payable($currency)) {
        if (count($options) > 1) {
            $form = new \local_debt\form\pay_form($url, ['currency' => $currency, 'options' => $options]);
            $amount = $form->get_amount();
        } else {
            $amount = (float) $options[payment_request::OPTION_ALL]['amount'];
        }
    } else {
        $unavailable = true;
    }

    if ($amount !== null) {
        $request = payment_request::get_or_create($userid, $currency, $amount, (int) $USER->id);
        if (\core_payment\helper::get_available_gateways('local_debt', payment_request::PAYMENTAREA, $request->id)) {
            $payment = [
                'cost' => manager::format_amount($amount, $currency),
                'itemid' => $request->id,
                'description' => get_string('paymentdescription', 'local_debt', format_string($SITE->fullname)),
                'successurl' => (new moodle_url($baseurl, ['paid' => 1]))->out(false),
                'changeurl' => $form ? $url->out(false) : null,
            ];
        } else {
            $unavailable = true;
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($self ? get_string('paypagetitle', 'local_debt') : get_string('balanceof', 'local_debt', fullname($user)));

if ($paid) {
    echo $OUTPUT->notification(get_string('paymentthanks', 'local_debt'), \core\output\notification::NOTIFY_SUCCESS);
}

// Children whose debts this user pays.
if ($self) {
    $children = [];
    foreach (payment_request::get_children($userid) as $child) {
        $parts = [];
        foreach (manager::get_balances((int) $child->id) as $code => $balance) {
            $parts[] = manager::format_amount($balance->amount, $code);
        }
        if ($parts) {
            $children[] = html_writer::link(
                new moodle_url('/local/debt/pay.php', ['userid' => $child->id]),
                fullname($child)
            ) . ': ' . implode(', ', $parts);
        }
    }
    if ($children) {
        echo $OUTPUT->heading(get_string('yourchildren', 'local_debt'), 3);
        echo html_writer::alist($children, ['class' => 'mb-4']);
    }
}

$credits = manager::get_credits($userid);
if ($credits) {
    $parts = [];
    foreach ($credits as $code => $credit) {
        $parts[] = manager::format_amount($credit, $code);
    }
    echo $OUTPUT->notification(
        get_string('creditinfo', 'local_debt', implode(', ', $parts)),
        \core\output\notification::NOTIFY_INFO,
        false
    );
}

if (!$balances) {
    echo $OUTPUT->notification(get_string('nobalance', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
    if ($self) {
        echo $OUTPUT->continue_button(new moodle_url('/my/'));
    }
} else {
    if (\local_debt\local\access::is_enabled()) {
        $who = fullname($user);
        $pass = manager::get_pass($userid);
        $blockedcourses = manager::get_blocked_courses($userid);
        $date = fn(int $time) => userdate($time, get_string('strftimedate', 'langconfig'));
        if ($pass && (manager::has_overdue_debt($userid) || $blockedcourses)) {
            $status = $self ? get_string('statuspass', 'local_debt', $date($pass->timeuntil))
                : get_string('childstatuspass', 'local_debt', (object) ['user' => $who, 'date' => $date($pass->timeuntil)]);
            $type = \core\output\notification::NOTIFY_WARNING;
        } else if (manager::has_overdue_debt($userid)) {
            $status = $self ? get_string('statusblocked', 'local_debt') : get_string('childstatusblocked', 'local_debt', $who);
            $type = \core\output\notification::NOTIFY_ERROR;
        } else if ($blockedcourses) {
            $names = [];
            foreach ($blockedcourses as $courseid) {
                $course = get_course($courseid);
                $names[] = format_string($course->fullname, true, ['context' => context_course::instance($courseid)]);
            }
            $status = get_string($self ? 'statusblockedcourses' : 'childstatusblockedcourses', 'local_debt', (object) [
                'user' => $who,
                'courses' => implode(', ', $names),
            ]);
            $type = \core\output\notification::NOTIFY_ERROR;
        } else {
            $blocktime = manager::get_block_time(manager::get_first_due_date($userid));
            $status = $self ? get_string('statusnotblocked', 'local_debt', $date($blocktime))
                : get_string('childstatusnotblocked', 'local_debt', (object) ['user' => $who, 'date' => $date($blocktime)]);
            $type = \core\output\notification::NOTIFY_INFO;
        }
        echo $OUTPUT->notification($status, $type, false);
    }

    $items = [];
    $now = time();
    if ($currency !== '') {
        foreach (manager::get_items($userid, $currency) as $item) {
            $duedate = (int) $item->duedate;
            $items[] = [
                'title' => format_string($item->title),
                'duedate' => userdate($duedate, get_string('strftimedate', 'langconfig')),
                'amount' => manager::format_amount((float) $item->amount, $item->currency),
                'remaining' => manager::format_amount(manager::get_remaining($item), $item->currency),
                'overdue' => manager::is_overdue($duedate, $now),
                'duetoday' => $duedate <= $now && !manager::is_overdue($duedate, $now),
            ];
        }
    }
    $list = [];
    foreach ($balances as $code => $balance) {
        $list[] = [
            'amount' => manager::format_amount($balance->amount, $code),
            'currency' => $code,
            'selected' => $code === $currency,
            'payurl' => (new moodle_url($baseurl, ['currency' => $code]))->out(false),
        ];
    }
    echo $OUTPUT->render_from_template('local_debt/statement', [
        'intro' => $self ? null : get_string('balanceintroof', 'local_debt', fullname($user)),
        'balances' => $list,
        'choose' => count($list) > 1,
        'items' => $items,
        'hasitems' => !empty($items),
    ]);

    if ($unavailable) {
        echo $OUTPUT->notification(
            get_string('onlinepaymentunavailable', 'local_debt'),
            \core\output\notification::NOTIFY_INFO,
            false
        );
    } else if ($payment) {
        echo $OUTPUT->render_from_template('local_debt/payment_region', $payment);
    } else if ($form) {
        $form->display();
    }
}

// Payments made, with their receipts.
$payments = $DB->get_records_select(
    'local_debt_txn',
    'userid = ? AND type IN (?, ?)',
    [$userid, manager::TXN_PAYMENT, manager::TXN_MANUALPAYMENT],
    'timecreated DESC, id DESC',
    '*',
    0,
    10
);
if ($payments) {
    echo $OUTPUT->heading(get_string('yourpayments', 'local_debt'), 3, 'mt-4');
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [get_string('date'), get_string('amount', 'local_debt'), get_string('receipt', 'local_debt')];
    foreach ($payments as $txn) {
        $table->data[] = [
            userdate($txn->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            manager::format_amount((float) $txn->amount, $txn->currency),
            html_writer::link(
                new moodle_url('/local/debt/receipt.php', ['id' => $txn->id]),
                get_string('viewreceipt', 'local_debt')
            ),
        ];
    }
    echo html_writer::table($table);
}

$supportmessage = get_config('local_debt', 'supportmessage');
if (!empty($supportmessage)) {
    echo $OUTPUT->box(format_text($supportmessage, FORMAT_HTML, ['context' => $context]), 'generalbox mt-3');
}

echo $OUTPUT->footer();
