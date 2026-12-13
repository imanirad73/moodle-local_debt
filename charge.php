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
 * Charges the users selected in the bulk user actions.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\manager;

$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

admin_externalpage_setup('userbulk', '', ['returnurl' => $returnurl], new moodle_url('/local/debt/charge.php'));
require_capability('local/debt:manage', context_system::instance());

$return = new moodle_url($returnurl ?: '/admin/user/user_bulk.php');
if (empty($SESSION->bulk_users)) {
    redirect($return);
}

[$insql, $params] = $DB->get_in_or_equal($SESSION->bulk_users);
$userids = $DB->get_fieldset_select(
    'user',
    'id',
    "id {$insql} AND deleted = 0 AND id <> ?",
    array_merge($params, [$CFG->siteguest])
);

$PAGE->set_url(new moodle_url('/local/debt/charge.php', ['returnurl' => $returnurl]));
$form = new \local_debt\form\charge_form($PAGE->url, ['count' => count($userids)]);

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    $changed = 0;
    foreach ($userids as $userid) {
        if (manager::charge((int) $userid, (float) $data->amount, $data->currency, $data->mode, trim($data->note))) {
            $changed++;
        }
    }
    redirect(
        $return,
        get_string('chargedusers', 'local_debt', $changed),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('chargeusers', 'local_debt'));
$form->display();
echo $OUTPUT->footer();
