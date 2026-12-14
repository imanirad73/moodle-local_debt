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
 * Gives one user, or the users selected in bulk user actions, a discount.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_debt\form\discount_form;
use local_debt\manager;

$userid = optional_param('userid', 0, PARAM_INT);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

if ($userid) {
    $url = new moodle_url('/local/debt/discount.php', ['userid' => $userid]);
    admin_externalpage_setup('local_debt_debtors', '', null, $url);
    $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
    $userids = [$userid];
    $return = new moodle_url('/local/debt/user.php', ['id' => $userid]);
    $who = fullname($user);
    $PAGE->navbar->add($who, $return);
} else {
    $url = new moodle_url('/local/debt/discount.php', ['returnurl' => $returnurl]);
    admin_externalpage_setup('userbulk', '', ['returnurl' => $returnurl], $url);
    $return = new moodle_url($returnurl ?: '/admin/user/user_bulk.php');
    if (empty($SESSION->bulk_users)) {
        redirect($return);
    }
    [$insql, $params] = $DB->get_in_or_equal($SESSION->bulk_users);
    $userids = $DB->get_fieldset_select('user', 'id', "id {$insql} AND deleted = 0", $params);
    $who = get_string('numusers', 'local_debt', count($userids));
}
require_capability('local/debt:manage', context_system::instance());

$PAGE->set_url($url);
$form = new discount_form($url, ['who' => $who]);

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    $percent = $data->type === discount_form::TYPE_PERCENT;
    $count = 0;
    foreach ($userids as $id) {
        $itemids = [];
        foreach (manager::get_items((int) $id) as $item) {
            $match = $data->scope === discount_form::SCOPE_FEE
                ? (int) $item->feeid === (int) $data->feeid
                : $item->currency === $data->currency;
            if ($match) {
                $itemids[] = (int) $item->id;
            }
        }
        if ($itemids && manager::give_discount((int) $id, $itemids, $percent, (float) $data->value, trim($data->note)) > 0) {
            $count++;
        }
    }
    redirect(
        $return,
        get_string('discountgiven', 'local_debt', $count),
        null,
        $count ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('givediscount', 'local_debt'));
$form->display();
echo $OUTPUT->footer();
