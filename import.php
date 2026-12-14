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
 * Imports charges from a CSV file: upload, check every row, then confirm.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/csvlib.class.php');

use local_debt\local\importer;
use local_debt\manager;

$iid = optional_param('iid', 0, PARAM_INT);
$userfield = optional_param('userfield', 'username', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/local/debt/import.php');
admin_externalpage_setup('local_debt_import', '', null, $url);
require_capability('local/debt:manage', context_system::instance());
if (!in_array($userfield, importer::USERFIELDS, true)) {
    $userfield = 'username';
}

if (!$iid) {
    $form = new \local_debt\form\import_form($url);
    if ($data = $form->get_data()) {
        $iid = csv_import_reader::get_new_iid('local_debt_import');
        $cir = new csv_import_reader($iid, 'local_debt_import');
        $count = $cir->load_csv_content($form->get_file_content('csvfile'), $data->encoding, $data->delimiter);
        $error = $cir->get_error();
        if ($count === false || $error) {
            $cir->cleanup(true);
            redirect($url, $error ?: get_string('importemptyfile', 'local_debt'), null, \core\output\notification::NOTIFY_ERROR);
        }
        redirect(new moodle_url($url, ['iid' => $iid, 'userfield' => $data->userfield]));
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('importcharges', 'local_debt'));
    $form->display();
    echo $OUTPUT->footer();
    die();
}

// Read and check every row of the uploaded file.
$cir = new csv_import_reader($iid, 'local_debt_import');
$importer = new importer($userfield);
$columns = $cir->get_columns();
$error = $columns ? $importer->set_columns($columns) : get_string('importemptyfile', 'local_debt');
if ($error) {
    $cir->cleanup(true);
    redirect($url, $error, null, \core\output\notification::NOTIFY_ERROR);
}
$rows = [];
$cir->init();
while ($line = $cir->next()) {
    $rows[] = $importer->read_row($line);
}
$cir->close();
$valid = count(array_filter($rows, fn($row) => !$row->errors));

if ($confirm && confirm_sesskey()) {
    $count = importer::import($rows);
    $cir->cleanup(true);
    redirect(
        new moodle_url('/local/debt/index.php'),
        get_string('importdone', 'local_debt', $count),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importcharges', 'local_debt'));
echo $OUTPUT->notification(get_string('importsummary', 'local_debt', (object) [
    'valid' => $valid,
    'invalid' => count($rows) - $valid,
]), $valid === count($rows) ? \core\output\notification::NOTIFY_INFO : \core\output\notification::NOTIFY_WARNING, false);

$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = [
    get_string('importrow', 'local_debt'),
    get_string('user'),
    get_string('item', 'local_debt'),
    get_string('amount', 'local_debt'),
    get_string('duedate', 'local_debt'),
    get_string('note', 'local_debt'),
    get_string('status'),
];
foreach ($rows as $i => $row) {
    $status = $row->errors
        ? html_writer::span(implode(' ', $row->errors), 'text-danger')
        : html_writer::span(get_string('importok', 'local_debt'), 'text-success');
    $table->data[] = [
        $i + 2,
        $row->user ? fullname($row->user) . ' (' . s($row->identifier) . ')' : s($row->identifier),
        s($row->title),
        $row->amount > 0 && manager::is_valid_currency($row->currency)
            ? manager::format_amount($row->amount, $row->currency)
            : '',
        $row->duedate ? userdate($row->duedate, get_string('strftimedate', 'langconfig')) : '',
        s($row->note),
        $status,
    ];
}
echo html_writer::table($table);

$buttons = '';
if ($valid) {
    $buttons .= html_writer::div($OUTPUT->single_button(
        new moodle_url($url, ['iid' => $iid, 'userfield' => $userfield, 'confirm' => 1]),
        get_string('importconfirm', 'local_debt', $valid),
        'post',
        ['type' => single_button::BUTTON_PRIMARY]
    ), 'mr-2 me-2 mb-2');
}
$buttons .= html_writer::div($OUTPUT->single_button($url, get_string('cancel'), 'get'), 'mr-2 me-2 mb-2');
echo html_writer::div($buttons, 'd-flex flex-wrap');
echo $OUTPUT->footer();
