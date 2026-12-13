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
 * Balance and history of one user, with the form to change the balance.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\manager;

$userid = required_param('id', PARAM_INT);

$url = new moodle_url('/local/debt/user.php', ['id' => $userid]);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
$context = context_system::instance();
require_capability('local/debt:view', $context);
$user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
$canmanage = has_capability('local/debt:manage', $context);

$balances = manager::get_balances($user->id, false);
$form = null;
if ($canmanage && !isguestuser($user)) {
    $outstanding = array_filter($balances, fn($b) => $b->amount > 0);
    $currency = $outstanding ? array_key_first($outstanding) : manager::get_default_currency();
    $form = new \local_debt\form\adjust_form($url, ['userid' => $user->id, 'currency' => $currency]);
    if ($data = $form->get_data()) {
        $note = trim($data->note);
        $amount = (float) ($data->amount ?? 0);
        switch ($data->action) {
            case manager::TXN_CHARGE:
                manager::charge($user->id, $amount, $data->currency, manager::MODE_ADD, $note);
                break;
            case manager::TXN_SET:
                manager::charge($user->id, $amount, $data->currency, manager::MODE_SET, $note);
                break;
            case manager::TXN_MANUALPAYMENT:
                manager::record_payment($user->id, $amount, $data->currency, null, $note);
                break;
            case manager::TXN_WAIVE:
                manager::waive($user->id, $data->currency, $note);
                break;
        }
        redirect($url, get_string('balanceupdated', 'local_debt'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$PAGE->navbar->add(fullname($user), $url);
$PAGE->set_title(get_string('userbalancetitle', 'local_debt', (object) [
    'user' => fullname($user),
    'plugin' => get_string('pluginname', 'local_debt'),
]));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('balanceof', 'local_debt', fullname($user)));
echo html_writer::div(html_writer::link(
    new moodle_url('/user/profile.php', ['id' => $user->id]),
    get_string('viewprofile')
), 'mb-3');

$outstanding = array_filter($balances, fn($b) => $b->amount > 0);
if ($outstanding) {
    $items = [];
    foreach ($outstanding as $balance) {
        $items[] = manager::format_amount((float) $balance->amount, $balance->currency);
    }
    echo $OUTPUT->notification(
        get_string('userhasbalance', 'local_debt', implode(', ', $items)),
        \core\output\notification::NOTIFY_WARNING,
        false
    );
    if (\local_debt\local\access::is_exempt($user->id)) {
        echo $OUTPUT->notification(get_string('userisexempt', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
    }
} else {
    echo $OUTPUT->notification(get_string('nobalance', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
}

if ($form) {
    echo $OUTPUT->heading(get_string('changebalance', 'local_debt'), 3);
    $form->display();
}

echo $OUTPUT->heading(get_string('history', 'local_debt'), 3);
$table = new \local_debt\table\history('local_debt_history', $user->id);
$table->define_baseurl($url);
$table->out(30, true);

echo $OUTPUT->footer();
