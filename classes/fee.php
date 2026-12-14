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

use core_payment\helper as payment_helper;
use stdClass;

/**
 * Fees: an amount in one or more instalments, charged to users by hand or automatically.
 *
 * A fee can be charged automatically to the members of a cohort or to the users who have a role in a course. Users
 * who join later are charged when they join. A user is charged a fee only once: an item that was cancelled or waived
 * is not charged again.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fee {
    /** @var string Charged only by hand. */
    public const TARGET_NONE = 'none';

    /** @var string Charged to the members of a cohort. */
    public const TARGET_COHORT = 'cohort';

    /** @var string Charged to the users with a role in a course. */
    public const TARGET_COURSE = 'course';

    /** @var string Instalments fall due on fixed dates. */
    public const DUE_FIXED = 'fixed';

    /** @var string Instalments fall due a number of days after the user is charged. */
    public const DUE_RELATIVE = 'relative';

    /** @var string An overdue payment blocks the whole site. */
    public const BLOCK_SITE = 'site';

    /** @var string An overdue payment of a course fee blocks only that course. */
    public const BLOCK_COURSE = 'course';

    /** @var string No late fee. */
    public const LATE_NONE = 'none';

    /** @var string A fixed late fee for each instalment paid late. */
    public const LATE_FIXED = 'fixed';

    /** @var string A late fee that is a percentage of the instalment paid late. */
    public const LATE_PERCENT = 'percent';

    /**
     * Returns a fee with its instalments in ->instalments.
     *
     * @param int $feeid
     * @return stdClass
     */
    public static function get(int $feeid): stdClass {
        global $DB;
        $fee = $DB->get_record('local_debt_fee', ['id' => $feeid], '*', MUST_EXIST);
        $fee->instalments = array_values($DB->get_records('local_debt_instalment', ['feeid' => $feeid], 'sortorder, id'));
        return $fee;
    }

    /**
     * Returns all fees, active ones first, with their instalments.
     *
     * @return stdClass[]
     */
    public static function get_all(): array {
        global $DB;
        $fees = $DB->get_records('local_debt_fee', null, 'active DESC, name, id');
        foreach ($fees as $fee) {
            $fee->instalments = [];
        }
        foreach ($DB->get_records('local_debt_instalment', null, 'sortorder, id') as $instalment) {
            if (isset($fees[$instalment->feeid])) {
                $fees[$instalment->feeid]->instalments[] = $instalment;
            }
        }
        return $fees;
    }

    /**
     * Returns the fees to choose from when charging users by hand.
     *
     * @return array id => name
     */
    public static function get_menu(): array {
        $menu = [];
        foreach (self::get_all() as $fee) {
            if ($fee->active) {
                $total = manager::format_amount(self::get_total($fee), $fee->currency);
                $menu[$fee->id] = format_string($fee->name) . ' (' . $total . ')';
            }
        }
        return $menu;
    }

    /**
     * Returns the sum of the instalments.
     *
     * @param stdClass $fee
     * @return float
     */
    public static function get_total(stdClass $fee): float {
        $total = 0.0;
        foreach ($fee->instalments as $instalment) {
            $total += (float) $instalment->amount;
        }
        return round($total, 5);
    }

    /**
     * Whether users were already charged this fee. Then its currency and instalments can no longer change.
     *
     * @param int $feeid
     * @return bool
     */
    public static function is_used(int $feeid): bool {
        global $DB;
        return $DB->record_exists('local_debt_item', ['feeid' => $feeid]);
    }

    /**
     * Creates or updates a fee.
     *
     * @param stdClass $data name, currency, duetype, targettype, targetid, roleid, active, and id to update.
     * @param array $instalments Each with amount and duedate or duedays. Ignored when the fee is in use.
     * @return int Fee id.
     */
    public static function save(stdClass $data, array $instalments): int {
        global $DB, $USER;
        $now = time();
        $fee = (object) [
            'name' => trim($data->name),
            'targettype' => $data->targettype ?? self::TARGET_NONE,
            'targetid' => (int) ($data->targetid ?? 0),
            'roleid' => (int) ($data->roleid ?? 0),
            'active' => empty($data->active) ? 0 : 1,
            'latefeetype' => self::LATE_NONE,
            'latefeevalue' => 0,
            'latefeedays' => 0,
            'blockscope' => self::BLOCK_SITE,
            'timemodified' => $now,
            'usermodified' => (int) $USER->id,
        ];
        $latevalue = round((float) ($data->latefeevalue ?? 0), 5);
        $latetype = $data->latefeetype ?? self::LATE_NONE;
        if (in_array($latetype, [self::LATE_FIXED, self::LATE_PERCENT], true) && is_finite($latevalue) && $latevalue > 0) {
            $fee->latefeetype = $latetype;
            $fee->latefeevalue = $latetype === self::LATE_PERCENT ? min(100.0, $latevalue) : $latevalue;
            $fee->latefeedays = max(0, (int) ($data->latefeedays ?? 0));
        }
        if ($fee->targettype === self::TARGET_COURSE && ($data->blockscope ?? '') === self::BLOCK_COURSE) {
            $fee->blockscope = self::BLOCK_COURSE;
        }
        if ($fee->targettype === self::TARGET_NONE) {
            $fee->targetid = 0;
            $fee->roleid = 0;
        } else if ($fee->targettype === self::TARGET_COHORT) {
            $fee->roleid = 0;
        }

        $transaction = $DB->start_delegated_transaction();
        $used = !empty($data->id) && self::is_used((int) $data->id);
        if (!$used) {
            if (!manager::is_valid_currency($data->currency) || !$instalments) {
                throw new \coding_exception('A fee needs a valid currency and at least one instalment');
            }
            $fee->currency = $data->currency;
            $fee->duetype = $data->duetype === self::DUE_RELATIVE ? self::DUE_RELATIVE : self::DUE_FIXED;
        }
        if (!empty($data->id)) {
            $fee->id = (int) $data->id;
            $DB->update_record('local_debt_fee', $fee);
        } else {
            $fee->timecreated = $now;
            $fee->id = $DB->insert_record('local_debt_fee', $fee);
        }
        if (!$used) {
            $DB->delete_records('local_debt_instalment', ['feeid' => $fee->id]);
            $sortorder = 0;
            foreach ($instalments as $instalment) {
                $DB->insert_record('local_debt_instalment', (object) [
                    'feeid' => $fee->id,
                    'sortorder' => $sortorder++,
                    'amount' => round((float) $instalment['amount'], 5),
                    'duedate' => $fee->duetype === self::DUE_FIXED ? (int) $instalment['duedate'] : 0,
                    'duedays' => $fee->duetype === self::DUE_RELATIVE ? max(0, (int) $instalment['duedays']) : 0,
                ]);
            }
        }
        $transaction->allow_commit();
        // What the fee blocks may have changed for everybody who owes it.
        \cache::make('local_debt', 'debtors')->purge();
        return $fee->id;
    }

    /**
     * Deletes a fee nobody was charged.
     *
     * @param int $feeid
     */
    public static function delete(int $feeid): void {
        global $DB;
        if (self::is_used($feeid)) {
            throw new \moodle_exception('feeinuse', 'local_debt');
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('local_debt_instalment', ['feeid' => $feeid]);
        $DB->delete_records('local_debt_fee', ['id' => $feeid]);
        $transaction->allow_commit();
    }

    /**
     * Describes who is charged the fee automatically.
     *
     * @param stdClass $fee
     * @return string
     */
    public static function describe_target(stdClass $fee): string {
        global $DB;
        switch ($fee->targettype) {
            case self::TARGET_COHORT:
                $name = $DB->get_field('cohort', 'name', ['id' => $fee->targetid]);
                return $name === false ? get_string('targetmissing', 'local_debt')
                    : get_string('targetcohortof', 'local_debt', format_string($name));
            case self::TARGET_COURSE:
                $course = $DB->get_record('course', ['id' => $fee->targetid], 'id, fullname');
                if (!$course) {
                    return get_string('targetmissing', 'local_debt');
                }
                $roles = role_fix_names(get_all_roles(), \context_course::instance($course->id), ROLENAME_ALIAS, true);
                return get_string('targetcourseof', 'local_debt', (object) [
                    'role' => $roles[$fee->roleid] ?? '?',
                    'course' => format_string($course->fullname),
                ]);
            default:
                return get_string('targetnone', 'local_debt');
        }
    }

    /**
     * Describes when an instalment falls due.
     *
     * @param stdClass $fee
     * @param stdClass $instalment
     * @return string
     */
    public static function describe_due(stdClass $fee, stdClass $instalment): string {
        if ($fee->duetype === self::DUE_RELATIVE) {
            return get_string('duedaysafter', 'local_debt', (int) $instalment->duedays);
        }
        return userdate((int) $instalment->duedate, get_string('strftimedate', 'langconfig'));
    }

    /**
     * Charges a fee to a user, unless they were already charged it.
     *
     * @param stdClass $fee With instalments.
     * @param int $userid
     * @param int|null $since When the user joined, for relative due dates. Now when null.
     * @param string $note Shown in the history.
     * @return bool Whether the user was charged.
     */
    public static function charge_user(stdClass $fee, int $userid, ?int $since = null, string $note = ''): bool {
        global $CFG, $DB;
        if (!$fee->instalments) {
            return false;
        }
        // A separate lock from the one of the user's items, which manager::create_item() takes.
        return manager::locked('fee_' . $fee->id . '_' . $userid, function () use ($CFG, $DB, $fee, $userid, $since, $note) {
            if ($DB->record_exists('local_debt_item', ['feeid' => $fee->id, 'userid' => $userid])) {
                return false;
            }
            $now = time();
            $base = $since === null ? $now : max($since, (int) $fee->timecreated);
            $count = count($fee->instalments);

            // Titles are stored, so they are written in the site language, the same for everybody.
            $cleanup = force_current_language($CFG->lang);
            $titles = [];
            foreach ($fee->instalments as $i => $instalment) {
                $titles[$i] = $count === 1 ? $fee->name : get_string('instalmenttitle', 'local_debt', (object) [
                    'name' => $fee->name,
                    'number' => $i + 1,
                    'count' => $count,
                ]);
            }
            force_current_language($cleanup);

            $transaction = $DB->start_delegated_transaction();
            foreach ($fee->instalments as $i => $instalment) {
                $duedate = $fee->duetype === self::DUE_RELATIVE
                    ? $base + (int) $instalment->duedays * DAYSECS
                    : (int) $instalment->duedate;
                manager::create_item(
                    $userid,
                    $titles[$i],
                    (float) $instalment->amount,
                    $fee->currency,
                    $duedate,
                    $note,
                    (int) $fee->id,
                    (int) $instalment->id,
                    false
                );
            }
            $transaction->allow_commit();
            manager::notify($userid, manager::TXN_CHARGE, $fee->name, self::get_total($fee), $fee->currency);
            return true;
        });
    }

    /**
     * Returns the users the fee is charged to automatically who were not charged yet, with when they joined.
     *
     * @param stdClass $fee
     * @param int $userid Only this user, 0 for all.
     * @return array userid => time joined
     */
    public static function get_pending_users(stdClass $fee, int $userid = 0): array {
        global $CFG, $DB;
        $params = ['feeid' => $fee->id, 'guestid' => $CFG->siteguest];
        $userwhere = '';
        if ($userid) {
            $userwhere = 'AND u.id = :userid';
            $params['userid'] = $userid;
        }
        $notcharged = "NOT EXISTS (SELECT 1 FROM {local_debt_item} i WHERE i.feeid = :feeid AND i.userid = u.id)";

        if ($fee->targettype === self::TARGET_COHORT) {
            $params['cohortid'] = $fee->targetid;
            $sql = "SELECT u.id, cm.timeadded AS since
                      FROM {cohort_members} cm
                      JOIN {user} u ON u.id = cm.userid
                     WHERE cm.cohortid = :cohortid AND u.deleted = 0 AND u.id <> :guestid {$userwhere} AND {$notcharged}";
        } else if ($fee->targettype === self::TARGET_COURSE) {
            $context = \context_course::instance((int) $fee->targetid, IGNORE_MISSING);
            if (!$context || !$fee->roleid) {
                return [];
            }
            $params['contextid'] = $context->id;
            $params['roleid'] = $fee->roleid;
            $sql = "SELECT u.id, MIN(ra.timemodified) AS since
                      FROM {role_assignments} ra
                      JOIN {user} u ON u.id = ra.userid
                     WHERE ra.contextid = :contextid AND ra.roleid = :roleid AND u.deleted = 0 AND u.id <> :guestid
                           {$userwhere} AND {$notcharged}
                  GROUP BY u.id";
        } else {
            return [];
        }
        return $DB->get_records_sql_menu($sql, $params);
    }

    /**
     * Charges the fee to everybody it applies to automatically who was not charged yet.
     *
     * @param stdClass $fee With instalments.
     * @param int $userid Only this user, 0 for all.
     * @return int Number of users charged.
     */
    public static function sync(stdClass $fee, int $userid = 0): int {
        if (!$fee->active || $fee->targettype === self::TARGET_NONE) {
            return 0;
        }
        $count = 0;
        foreach (self::get_pending_users($fee, $userid) as $pendinguserid => $since) {
            if (self::charge_user($fee, (int) $pendinguserid, (int) $since)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Charges the active fees of a cohort or a course to a user who just joined it.
     *
     * @param string $targettype TARGET_COHORT or TARGET_COURSE
     * @param int $targetid
     * @param int $userid
     * @return int Number of fees charged.
     */
    public static function sync_target_user(string $targettype, int $targetid, int $userid): int {
        global $DB;
        $count = 0;
        $feeids = $DB->get_fieldset_select(
            'local_debt_fee',
            'id',
            'targettype = ? AND targetid = ? AND active = 1',
            [$targettype, $targetid]
        );
        foreach ($feeids as $feeid) {
            $count += self::sync(self::get((int) $feeid), $userid);
        }
        return $count;
    }

    /**
     * Charges every active fee to everybody it applies to automatically.
     *
     * @return int Number of charges made.
     */
    public static function sync_all(): int {
        global $DB;
        $count = 0;
        $feeids = $DB->get_fieldset_select('local_debt_fee', 'id', "active = 1 AND targettype <> ?", [self::TARGET_NONE]);
        foreach ($feeids as $feeid) {
            $count += self::sync(self::get((int) $feeid));
        }
        return $count;
    }

    /**
     * Returns how many users were charged a fee, how many paid it in full and what is left to pay.
     *
     * @param int $feeid
     * @return stdClass users, paidusers, outstanding
     */
    public static function get_summary(int $feeid): stdClass {
        global $DB;
        $sql = "SELECT i.userid,
                       SUM(CASE WHEN i.status = :open THEN i.amount - i.discount - i.paid ELSE 0 END) AS outstanding
                  FROM {local_debt_item} i
                 WHERE i.feeid = :feeid AND i.status <> :cancelled
              GROUP BY i.userid";
        $rows = $DB->get_records_sql($sql, [
            'open' => manager::STATUS_OPEN,
            'feeid' => $feeid,
            'cancelled' => manager::STATUS_CANCELLED,
        ]);
        $summary = (object) ['users' => count($rows), 'paidusers' => 0, 'outstanding' => 0.0];
        foreach ($rows as $row) {
            if ((float) $row->outstanding <= manager::EPSILON) {
                $summary->paidusers++;
            }
            $summary->outstanding += (float) $row->outstanding;
        }
        return $summary;
    }

    /**
     * Describes the late fee of a fee, for the list of fees.
     *
     * @param stdClass $fee
     * @return string
     */
    public static function describe_late_fee(stdClass $fee): string {
        if (($fee->latefeetype ?? self::LATE_NONE) === self::LATE_NONE) {
            return get_string('latefee_none', 'local_debt');
        }
        $a = (object) [
            'value' => $fee->latefeetype === self::LATE_PERCENT
                ? format_float((float) $fee->latefeevalue, -1) . '%'
                : manager::format_amount((float) $fee->latefeevalue, $fee->currency),
            'days' => (int) $fee->latefeedays,
        ];
        return get_string('latefeesummary', 'local_debt', $a);
    }

    /**
     * Works out the late fee for an instalment of a fee.
     *
     * @param stdClass $fee
     * @param stdClass $item The instalment the user owes.
     * @return float 0 when there is none.
     */
    public static function get_late_fee_amount(stdClass $fee, stdClass $item): float {
        if ($fee->latefeetype === self::LATE_FIXED) {
            return round((float) $fee->latefeevalue, 5);
        }
        if ($fee->latefeetype === self::LATE_PERCENT) {
            return payment_helper::get_rounded_cost((float) $item->amount * (float) $fee->latefeevalue / 100, $item->currency);
        }
        return 0.0;
    }

    /**
     * Charges the late fees of instalments that are still not paid a number of days after their due date.
     *
     * Each instalment gets at most one late fee, and late fees do not get late fees themselves.
     *
     * @param int|null $now
     * @return int How many late fees were charged.
     */
    public static function apply_late_fees(?int $now = null): int {
        global $CFG, $DB;
        $now = $now ?? time();
        $count = 0;
        $fees = $DB->get_records_select('local_debt_fee', 'latefeetype <> ? AND latefeevalue > 0', [self::LATE_NONE]);
        foreach ($fees as $fee) {
            // Overdue from the day after the due date, then the days the fee allows.
            $before = $now - DAYSECS * (1 + (int) $fee->latefeedays);
            $sql = "SELECT i.*
                      FROM {local_debt_item} i
                 LEFT JOIN {local_debt_item} l ON l.parentid = i.id
                     WHERE i.feeid = :feeid AND i.status = :open AND i.instalmentid IS NOT NULL
                           AND i.parentid IS NULL AND i.duedate <= :before AND l.id IS NULL
                  ORDER BY i.duedate, i.id";
            $items = $DB->get_records_sql($sql, ['feeid' => $fee->id, 'open' => manager::STATUS_OPEN, 'before' => $before]);
            foreach ($items as $item) {
                $amount = self::get_late_fee_amount($fee, $item);
                if ($amount <= manager::EPSILON || manager::get_remaining($item) <= manager::EPSILON) {
                    continue;
                }
                // Titles are stored, so they are written in the site language, the same for everybody.
                $cleanup = force_current_language($CFG->lang);
                $title = get_string('latefeetitle', 'local_debt', $item->title);
                force_current_language($cleanup);
                manager::create_item(
                    (int) $item->userid,
                    $title,
                    $amount,
                    $item->currency,
                    $now,
                    '',
                    (int) $fee->id,
                    null,
                    true,
                    (int) $item->id
                );
                $count++;
            }
        }
        return $count;
    }

    /**
     * Returns the id of the role proposed for course fees: the first student role.
     *
     * @return int
     */
    public static function get_default_roleid(): int {
        $roles = get_archetype_roles('student');
        return $roles ? (int) reset($roles)->id : 0;
    }
}
