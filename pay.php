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
 * Shows the outstanding balance of the current user and lets them pay it online.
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

$currency = optional_param('currency', '', PARAM_ALPHA);
$paid = optional_param('paid', 0, PARAM_BOOL);

$context = context_system::instance();
$balances = manager::get_balances($USER->id);
if ($currency !== '' && !isset($balances[$currency])) {
    $currency = '';
}
if ($currency === '' && count($balances) === 1) {
    $currency = array_key_first($balances);
}

$url = new moodle_url('/local/debt/pay.php', $currency !== '' ? ['currency' => $currency] : []);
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
    $options = payment_request::get_options($USER->id, $currency);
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
        $request = payment_request::get_or_create($USER->id, $currency, $amount);
        if (\core_payment\helper::get_available_gateways('local_debt', payment_request::PAYMENTAREA, $request->id)) {
            $payment = [
                'cost' => manager::format_amount($amount, $currency),
                'itemid' => $request->id,
                'description' => get_string('paymentdescription', 'local_debt', format_string($SITE->fullname)),
                'successurl' => (new moodle_url('/local/debt/pay.php', ['paid' => 1]))->out(false),
                'changeurl' => $form ? $url->out(false) : null,
            ];
        } else {
            $unavailable = true;
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('paypagetitle', 'local_debt'));

if ($paid) {
    echo $OUTPUT->notification(get_string('paymentthanks', 'local_debt'), \core\output\notification::NOTIFY_SUCCESS);
}

if (!$balances) {
    echo $OUTPUT->notification(get_string('nobalance', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
    echo $OUTPUT->continue_button(new moodle_url('/my/'));
} else {
    if (\local_debt\local\access::is_enabled()) {
        $pass = manager::get_pass($USER->id);
        if ($pass && manager::has_overdue_debt($USER->id)) {
            $status = get_string('statuspass', 'local_debt', userdate($pass->timeuntil, get_string('strftimedate', 'langconfig')));
            $type = \core\output\notification::NOTIFY_WARNING;
        } else if (manager::has_overdue_debt($USER->id)) {
            $status = get_string('statusblocked', 'local_debt');
            $type = \core\output\notification::NOTIFY_ERROR;
        } else {
            $blocktime = manager::get_block_time(manager::get_first_due_date($USER->id));
            $status = get_string('statusnotblocked', 'local_debt', userdate($blocktime, get_string('strftimedate', 'langconfig')));
            $type = \core\output\notification::NOTIFY_INFO;
        }
        echo $OUTPUT->notification($status, $type, false);
    }

    $items = [];
    $now = time();
    if ($currency !== '') {
        foreach (manager::get_items($USER->id, $currency) as $item) {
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
            'payurl' => (new moodle_url('/local/debt/pay.php', ['currency' => $code]))->out(false),
        ];
    }
    echo $OUTPUT->render_from_template('local_debt/statement', [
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

$supportmessage = get_config('local_debt', 'supportmessage');
if (!empty($supportmessage)) {
    echo $OUTPUT->box(format_text($supportmessage, FORMAT_HTML, ['context' => $context]), 'generalbox mt-3');
}

echo $OUTPUT->footer();
