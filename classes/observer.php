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

namespace local_debt;

/**
 * Charges fees to users who join a cohort or get a role in a course.
 *
 * A failure here must never stop the enrolment or the cohort change, so errors are only reported. Inside a database
 * transaction the charge is left to an ad hoc task, so that it cannot undo the change that triggered it. The scheduled
 * task that synchronises fees charges whoever was missed.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A user was added to a cohort.
     *
     * @param \core\event\cohort_member_added $event
     */
    public static function cohort_member_added(\core\event\cohort_member_added $event): void {
        self::sync(fee::TARGET_COHORT, (int) $event->objectid, (int) $event->relateduserid);
    }

    /**
     * A user got a role.
     *
     * @param \core\event\role_assigned $event
     */
    public static function role_assigned(\core\event\role_assigned $event): void {
        $context = $event->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        self::sync(fee::TARGET_COURSE, (int) $context->instanceid, (int) $event->relateduserid);
    }

    /**
     * Charges the fees of a cohort or course to a user, reporting errors instead of throwing them.
     *
     * @param string $targettype
     * @param int $targetid
     * @param int $userid
     */
    private static function sync(string $targettype, int $targetid, int $userid): void {
        global $DB;
        $params = ['targettype' => $targettype, 'targetid' => $targetid, 'active' => 1];
        if (!$DB->record_exists('local_debt_fee', $params)) {
            return;
        }
        if ($DB->is_transaction_started()) {
            $task = new task\charge_fees();
            $task->set_custom_data(['targettype' => $targettype, 'targetid' => $targetid, 'userid' => $userid]);
            \core\task\manager::queue_adhoc_task($task);
            return;
        }
        try {
            fee::sync_target_user($targettype, $targetid, $userid);
        } catch (\Throwable $e) {
            debugging('local_debt: could not charge fees to user ' . $userid . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
