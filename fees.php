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
 * Lists the fees.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\fee;
use local_debt\manager;

admin_externalpage_setup('local_debt_fees');
$context = context_system::instance();
require_capability('local/debt:view', $context);
$canmanage = has_capability('local/debt:manage', $context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('fees', 'local_debt'));
echo $OUTPUT->paragraph(get_string('feesintro', 'local_debt'));

if ($canmanage) {
    echo $OUTPUT->single_button(
        new moodle_url('/local/debt/fee.php'),
        get_string('addfee', 'local_debt'),
        'get',
        ['type' => single_button::BUTTON_PRIMARY]
    );
}

$fees = fee::get_all();
if (!$fees) {
    echo $OUTPUT->notification(get_string('nofees', 'local_debt'), \core\output\notification::NOTIFY_INFO, false);
    echo $OUTPUT->footer();
    die();
}

$table = new html_table();
$table->attributes['class'] = 'generaltable mt-3';
$table->head = [
    get_string('feename', 'local_debt'),
    get_string('instalments', 'local_debt'),
    get_string('whopays', 'local_debt'),
    get_string('userscharged', 'local_debt'),
    get_string('outstandingbalance', 'local_debt'),
    get_string('actions'),
];
foreach ($fees as $fee) {
    $summary = fee::get_summary((int) $fee->id);
    $instalments = [];
    foreach ($fee->instalments as $instalment) {
        $instalments[] = manager::format_amount((float) $instalment->amount, $fee->currency) . ' — ' .
            fee::describe_due($fee, $instalment);
    }
    $name = format_string($fee->name);
    if (!$fee->active) {
        $name .= ' ' . html_writer::span(get_string('inactive', 'local_debt'), 'badge bg-secondary text-white');
    }
    $actions = [html_writer::link(
        new moodle_url('/local/debt/index.php', ['feeid' => $fee->id]),
        get_string('viewusers', 'local_debt')
    )];
    if ($canmanage) {
        $actions[] = html_writer::link(new moodle_url('/local/debt/fee.php', ['id' => $fee->id]), get_string('edit'));
        if (!$summary->users && !fee::is_used((int) $fee->id)) {
            $actions[] = html_writer::link(
                new moodle_url('/local/debt/fee.php', ['id' => $fee->id, 'delete' => 1]),
                get_string('delete')
            );
        }
    }
    $table->data[] = [
        $name,
        html_writer::div(html_writer::tag('strong', manager::format_amount(fee::get_total($fee), $fee->currency))) .
            html_writer::alist($instalments, ['class' => 'list-unstyled small mb-0']) .
            ($fee->latefeetype !== fee::LATE_NONE ? html_writer::div(fee::describe_late_fee($fee), 'small text-muted') : ''),
        fee::describe_target($fee) . ($fee->blockscope === fee::BLOCK_COURSE
            ? html_writer::div(get_string('blockscope_course', 'local_debt'), 'small text-muted')
            : ''),
        get_string('userschargedsummary', 'local_debt', $summary),
        manager::format_amount($summary->outstanding, $fee->currency),
        implode(' | ', $actions),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
