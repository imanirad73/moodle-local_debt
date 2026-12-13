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
 * Lists users with a balance.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$includesettled = optional_param('settled', 0, PARAM_BOOL);
$currency = optional_param('currency', '', PARAM_ALPHA);
$download = optional_param('download', '', PARAM_ALPHA);

$params = ['settled' => (int) $includesettled];
if ($currency !== '') {
    $params['currency'] = $currency;
}
$url = new moodle_url('/local/debt/index.php', $params);
admin_externalpage_setup('local_debt_debtors', '', null, $url);
$context = context_system::instance();
require_capability('local/debt:view', $context);

$table = new \local_debt\table\debtors('local_debt_debtors', (bool) $includesettled, $currency);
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
    echo $OUTPUT->single_button(
        new moodle_url('/admin/user/user_bulk.php'),
        get_string('chargeusers', 'local_debt'),
        'get',
        ['type' => single_button::BUTTON_PRIMARY]
    );
}

$currencies = $DB->get_fieldset_sql('SELECT DISTINCT currency FROM {local_debt} ORDER BY currency');
if (count($currencies) > 1) {
    $options = array_combine($currencies, $currencies);
    $select = new single_select(
        new moodle_url('/local/debt/index.php', ['settled' => (int) $includesettled]),
        'currency',
        $options,
        $currency,
        ['' => get_string('allcurrencies', 'local_debt')]
    );
    $select->set_label(get_string('currency', 'local_debt'));
    echo $OUTPUT->render($select);
}

$toggle = new moodle_url($url, ['settled' => $includesettled ? 0 : 1]);
echo html_writer::div(html_writer::link(
    $toggle,
    get_string($includesettled ? 'hidesettled' : 'showsettled', 'local_debt')
), 'my-3');

$table->out(50, true);

echo $OUTPUT->footer();
