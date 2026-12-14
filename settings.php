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
 * Admin settings and pages for local_debt.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('users', new admin_category('local_debt', new lang_string('pluginname', 'local_debt')));

$ADMIN->add('local_debt', new admin_externalpage(
    'local_debt_debtors',
    new lang_string('debtors', 'local_debt'),
    new moodle_url('/local/debt/index.php'),
    'local/debt:view'
));

$ADMIN->add('local_debt', new admin_externalpage(
    'local_debt_fees',
    new lang_string('fees', 'local_debt'),
    new moodle_url('/local/debt/fees.php'),
    'local/debt:view'
));

$ADMIN->add('local_debt', new admin_externalpage(
    'local_debt_import',
    new lang_string('importcharges', 'local_debt'),
    new moodle_url('/local/debt/import.php'),
    'local/debt:manage'
));

$settings = new admin_settingpage('local_debt_settings', new lang_string('settings', 'local_debt'));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'local_debt/accessheading',
        new lang_string('accessheading', 'local_debt'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_debt/enabled',
        new lang_string('enabled', 'local_debt'),
        new lang_string('enabled_desc', 'local_debt'),
        1
    ));

    $days = [];
    foreach ([0, 1, 2, 3, 5, 7, 10, 14, 21, 30, 45, 60] as $i) {
        $days[$i] = $i ? new lang_string('numdays', '', $i) : new lang_string('gracenone', 'local_debt');
    }
    $settings->add(new admin_setting_configselect(
        'local_debt/gracedays',
        new lang_string('gracedays', 'local_debt'),
        new lang_string('gracedays_desc', 'local_debt'),
        0,
        $days
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_debt/allowedpaths',
        new lang_string('allowedpaths', 'local_debt'),
        new lang_string('allowedpaths_desc', 'local_debt', implode(', ', \local_debt\local\access::ALWAYS_ALLOWED)),
        implode("\n", \local_debt\local\access::DEFAULT_ALLOWED),
        PARAM_RAW_TRIMMED,
        60,
        8
    ));

    $settings->add(new admin_setting_heading(
        'local_debt/reminderheading',
        new lang_string('reminderheading', 'local_debt'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_debt/notifyusers',
        new lang_string('notifyusers', 'local_debt'),
        new lang_string('notifyusers_desc', 'local_debt'),
        1
    ));

    $days = [0 => new lang_string('remindnever', 'local_debt')];
    foreach ([1, 2, 3, 5, 7, 10, 14] as $i) {
        $days[$i] = new lang_string('numdays', '', $i);
    }
    $settings->add(new admin_setting_configselect(
        'local_debt/reminddays',
        new lang_string('reminddays', 'local_debt'),
        new lang_string('reminddays_desc', 'local_debt'),
        3,
        $days
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_debt/notifyoverdue',
        new lang_string('notifyoverdue', 'local_debt'),
        new lang_string('notifyoverdue_desc', 'local_debt'),
        1
    ));

    $settings->add(new admin_setting_heading(
        'local_debt/paymentheading',
        new lang_string('paymentheading', 'local_debt'),
        ''
    ));

    $settings->add(new admin_setting_configselect(
        'local_debt/currency',
        new lang_string('currency', 'local_debt'),
        new lang_string('currency_desc', 'local_debt'),
        'USD',
        \local_debt\manager::get_currency_menu()
    ));

    $accounts = [0 => new lang_string('none')] + \core_payment\helper::get_payment_accounts_menu(context_system::instance());
    $settings->add(new admin_setting_configselect(
        'local_debt/paymentaccount',
        new lang_string('paymentaccount', 'local_debt'),
        new lang_string('paymentaccount_desc', 'local_debt', (new moodle_url('/payment/accounts.php'))->out()),
        0,
        $accounts
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_debt/allowpartial',
        new lang_string('allowpartial', 'local_debt'),
        new lang_string('allowpartial_desc', 'local_debt'),
        1
    ));

    $percents = [];
    for ($i = 0; $i <= 100; $i += 5) {
        $percents[$i] = $i . '%';
    }
    $settings->add(new admin_setting_configselect(
        'local_debt/minpaymentpercent',
        new lang_string('minpaymentpercent', 'local_debt'),
        new lang_string('minpaymentpercent_desc', 'local_debt'),
        0,
        $percents
    ));
    $settings->hide_if('local_debt/minpaymentpercent', 'local_debt/allowpartial');

    $settings->add(new admin_setting_confightmleditor(
        'local_debt/supportmessage',
        new lang_string('supportmessage', 'local_debt'),
        new lang_string('supportmessage_desc', 'local_debt'),
        ''
    ));
}

$ADMIN->add('local_debt', $settings);
$settings = null;
