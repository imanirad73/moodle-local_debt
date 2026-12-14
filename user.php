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
 * What one user owes: balances, items and history, with the actions a manager can take.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\manager;

$userid = required_param('id', PARAM_INT);
$showall = optional_param('all', 0, PARAM_BOOL);

$url = new moodle_url('/local/debt/user.php', ['id' => $userid]);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
$context = context_system::instance();
require_capability('local/debt:view', $context);
$user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
$canmanage = has_capability('local/debt:manage', $context) && !isguestuser($user);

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

// Summary.
$balances = manager::get_balances($user->id);
if ($balances) {
    $parts = [];
    foreach ($balances as $code => $balance) {
        $text = manager::format_amount($balance->amount, $code);
        if ($balance->overdue > manager::EPSILON) {
            $text .= ' ' . get_string('ofwhichoverdue', 'local_debt', manager::format_amount($balance->overdue, $code));
        }
        $parts[] = $text;
    }
    echo $OUTPUT->notification(
        get_string('userhasbalance', 'local_debt', implode(', ', $parts)),
        \core\output\notification::NOTIFY_WARNING,
        false
    );
    if (\local_debt\local\access::is_exempt($user->id)) {
        echo $OUTPUT->notification(get_string('userisexempt', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
    } else if (\local_debt\local\access::is_enabled() && !manager::get_pass($user->id)) {
        if (manager::has_overdue_debt($user->id)) {
            echo $OUTPUT->notification(get_string('userisblocked', 'local_debt'), \core\output\notification::NOTIFY_ERROR, false);
        } else if ($blockedcourses = manager::get_blocked_courses($user->id)) {
            $names = array_map(fn($id) => format_string(get_course($id)->fullname), $blockedcourses);
            echo $OUTPUT->notification(
                get_string('userisblockedcourses', 'local_debt', implode(', ', $names)),
                \core\output\notification::NOTIFY_ERROR,
                false
            );
        }
    }
} else {
    echo $OUTPUT->notification(get_string('nobalance', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
}
$credits = manager::get_credits($user->id);
if ($credits) {
    $parts = [];
    foreach ($credits as $code => $credit) {
        $parts[] = manager::format_amount($credit, $code);
    }
    echo $OUTPUT->notification(
        get_string('usercredit', 'local_debt', implode(', ', $parts)),
        \core\output\notification::NOTIFY_INFO,
        false
    );
}
$pass = manager::get_pass($user->id);
if ($pass) {
    $text = get_string('passuntil', 'local_debt', userdate($pass->timeuntil, get_string('strftimedate', 'langconfig')));
    if ($pass->note !== '') {
        $text .= ' ' . get_string('reasonis', 'local_debt', s($pass->note));
    }
    if ($canmanage) {
        $text .= ' ' . html_writer::link(
            new moodle_url('/local/debt/pass.php', ['userid' => $user->id, 'remove' => 1]),
            get_string('removepass', 'local_debt')
        );
    }
    echo $OUTPUT->notification($text, \core\output\notification::NOTIFY_INFO, false);
}

// Actions.
if ($canmanage) {
    $buttons = [$OUTPUT->single_button(
        new moodle_url('/local/debt/charge.php', ['userid' => $user->id]),
        get_string('chargeuser', 'local_debt'),
        'get',
        ['type' => single_button::BUTTON_PRIMARY]
    )];
    if ($balances) {
        $buttons[] = $OUTPUT->single_button(
            new moodle_url('/local/debt/payment.php', ['userid' => $user->id]),
            get_string('recordpayment', 'local_debt'),
            'get'
        );
        $buttons[] = $OUTPUT->single_button(
            new moodle_url('/local/debt/discount.php', ['userid' => $user->id]),
            get_string('givediscount', 'local_debt'),
            'get'
        );
    }
    if ($credits) {
        $buttons[] = $OUTPUT->single_button(
            new moodle_url('/local/debt/refund.php', ['userid' => $user->id]),
            get_string('refund', 'local_debt'),
            'get'
        );
    }
    $buttons[] = $OUTPUT->single_button(
        new moodle_url('/local/debt/pass.php', ['userid' => $user->id]),
        get_string($pass ? 'changepass' : 'allowaccess', 'local_debt'),
        'get'
    );
    $buttons = implode('', array_map(fn($button) => html_writer::div($button, 'mr-2 me-2 mb-2'), $buttons));
    echo html_writer::div($buttons, 'd-flex flex-wrap mb-3');
}

// Items.
echo $OUTPUT->heading(get_string('items', 'local_debt'), 3);
$items = manager::get_items($user->id, null, !$showall);
if (!$items) {
    echo $OUTPUT->paragraph(get_string($showall ? 'noitems' : 'noopenitems', 'local_debt'));
} else {
    $statuses = manager::get_status_names();
    $now = time();
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [
        get_string('item', 'local_debt'),
        get_string('duedate', 'local_debt'),
        get_string('amount', 'local_debt'),
        get_string('discount', 'local_debt'),
        get_string('paid', 'local_debt'),
        get_string('remaining', 'local_debt'),
        get_string('status'),
    ];
    if ($canmanage) {
        $table->head[] = get_string('actions');
    }
    foreach ($items as $item) {
        $open = (int) $item->status === manager::STATUS_OPEN;
        $due = userdate($item->duedate, get_string('strftimedate', 'langconfig'));
        if ($open && manager::is_overdue((int) $item->duedate, $now)) {
            $due .= ' ' . html_writer::span(get_string('overdue', 'local_debt'), 'badge bg-danger text-white');
        }
        $row = [
            format_string($item->title),
            $due,
            manager::format_amount((float) $item->amount, $item->currency),
            manager::format_amount((float) $item->discount, $item->currency),
            manager::format_amount((float) $item->paid, $item->currency),
            manager::format_amount(manager::get_remaining($item), $item->currency),
            $statuses[(int) $item->status] ?? '',
        ];
        if ($canmanage) {
            $actions = [];
            if ($open) {
                foreach (['edit', 'waive', 'cancel'] as $action) {
                    $actions[] = html_writer::link(
                        new moodle_url('/local/debt/item.php', ['id' => $item->id, 'action' => $action]),
                        get_string('action_' . $action, 'local_debt')
                    );
                }
            }
            $row[] = implode(' | ', $actions);
        }
        $table->data[] = $row;
    }
    echo html_writer::table($table);
}
echo html_writer::div(html_writer::link(
    new moodle_url($url, ['all' => $showall ? 0 : 1]),
    get_string($showall ? 'hideclosed' : 'showclosed', 'local_debt')
), 'mb-4');

// History.
echo $OUTPUT->heading(get_string('history', 'local_debt'), 3);
$table = new \local_debt\table\history('local_debt_history', $user->id);
$table->define_baseurl($url);
$table->out(30, true);

echo $OUTPUT->footer();
