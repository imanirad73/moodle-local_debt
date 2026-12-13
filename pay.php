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
    $balance = (float) $balances[$currency]->amount;
    $amount = null;
    if ($accountid && payment_request::is_currency_payable($currency)) {
        $minimum = payment_request::get_minimum_amount($balance, $currency);
        if ($minimum < $balance) {
            $form = new \local_debt\form\pay_form(
                $url,
                ['currency' => $currency, 'balance' => $balance, 'minimum' => $minimum]
            );
            if ($data = $form->get_data()) {
                $amount = (float) $data->amount;
            }
        } else {
            $amount = $balance;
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
    $items = [];
    foreach ($balances as $code => $record) {
        $items[] = [
            'amount' => manager::format_amount((float) $record->amount, $code),
            'currency' => $code,
            'selected' => $code === $currency,
            'payurl' => (new moodle_url('/local/debt/pay.php', ['currency' => $code]))->out(false),
            'lastchange' => get_string(
                'lastchangeon',
                'local_debt',
                userdate($record->timemodified, get_string('strftimedate', 'langconfig'))
            ),
        ];
    }
    echo $OUTPUT->render_from_template('local_debt/balances', [
        'balances' => $items,
        'choose' => count($items) > 1,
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
