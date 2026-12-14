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
 * Lists users who owe something.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\fee;

$overdueonly = optional_param('overdue', 0, PARAM_BOOL);
$currency = optional_param('currency', '', PARAM_ALPHA);
$feeid = optional_param('feeid', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

$params = array_filter(['overdue' => (int) $overdueonly, 'currency' => $currency, 'feeid' => $feeid]);
$url = new moodle_url('/local/debt/index.php', $params);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
$context = context_system::instance();
require_capability('local/debt:view', $context);

$table = new \local_debt\table\debtors('local_debt_debtors', (bool) $overdueonly, $currency, $feeid);
$table->define_baseurl($url);
$table->is_downloadable(true);
$table->show_download_buttons_at([TABLE_P_BOTTOM]);
if ($table->is_downloading($download, 'debtors-' . date('Ymd'))) {
    $table->out(100, false);
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('debtors', 'local_debt'));

if (has_capability('local/debt:manage', $context)) {
    echo $OUTPUT->paragraph(get_string('chargeusers_help', 'local_debt'));
    $buttons = [
        $OUTPUT->single_button(
            new moodle_url('/admin/user/user_bulk.php'),
            get_string('chargeusers', 'local_debt'),
            'get',
            ['type' => single_button::BUTTON_PRIMARY]
        ),
        $OUTPUT->single_button(new moodle_url('/local/debt/import.php'), get_string('importcharges', 'local_debt'), 'get'),
    ];
    $buttons = implode('', array_map(fn($button) => html_writer::div($button, 'mr-2 me-2 mb-2'), $buttons));
    echo html_writer::div($buttons, 'd-flex flex-wrap mb-3');
}

// Filters. Each one keeps the others.
$without = fn(string $name) => new moodle_url('/local/debt/index.php', array_diff_key($params, [$name => 1]));
$filters = [];
$fees = [];
foreach (fee::get_all() as $fee) {
    $fees[$fee->id] = format_string($fee->name);
}
if ($fees) {
    $select = new single_select($without('feeid'), 'feeid', $fees, $feeid, ['' => get_string('allfees', 'local_debt')]);
    $select->set_label(get_string('fee', 'local_debt'));
    $filters[] = $OUTPUT->render($select);
}
$currencies = $DB->get_fieldset_sql('SELECT DISTINCT currency FROM {local_debt_item} ORDER BY currency');
if (count($currencies) > 1) {
    $select = new single_select(
        $without('currency'),
        'currency',
        array_combine($currencies, $currencies),
        $currency,
        ['' => get_string('allcurrencies', 'local_debt')]
    );
    $select->set_label(get_string('currency', 'local_debt'));
    $filters[] = $OUTPUT->render($select);
}
$show = [0 => get_string('showall', 'local_debt'), 1 => get_string('showoverdue', 'local_debt')];
$select = new single_select($without('overdue'), 'overdue', $show, (int) $overdueonly, null);
$select->set_label(get_string('show'));
$filters[] = $OUTPUT->render($select);
$filters = array_map(fn($filter) => html_writer::div($filter, 'mr-4 me-4 mb-2'), $filters);
echo html_writer::div(implode('', $filters), 'd-flex flex-wrap my-3');

$table->out(50, false);

echo $OUTPUT->footer();
