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

namespace local_debt\privacy;

use context;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_debt.
 *
 * Items, the ledger and payment requests belong to the system context. The same class is the consumer
 * provider of the payment subsystem: when it is called on behalf of core_payment (the contextlist or userlist
 * names that component), it handles only the payment records of this plugin.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_payment\privacy\consumer_provider,
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_debt_item', [
            'userid' => 'privacy:metadata:local_debt_item:userid',
            'title' => 'privacy:metadata:local_debt_item:title',
            'currency' => 'privacy:metadata:local_debt_item:currency',
            'amount' => 'privacy:metadata:local_debt_item:amount',
            'discount' => 'privacy:metadata:local_debt_item:discount',
            'paid' => 'privacy:metadata:local_debt_item:paid',
            'duedate' => 'privacy:metadata:local_debt_item:duedate',
            'status' => 'privacy:metadata:local_debt_item:status',
            'timecreated' => 'privacy:metadata:local_debt_item:timecreated',
            'timemodified' => 'privacy:metadata:local_debt_item:timemodified',
            'usermodified' => 'privacy:metadata:local_debt_item:usermodified',
        ], 'privacy:metadata:local_debt_item');
        $collection->add_database_table('local_debt_fee', [
            'usermodified' => 'privacy:metadata:local_debt_fee:usermodified',
            'timemodified' => 'privacy:metadata:local_debt_fee:timemodified',
        ], 'privacy:metadata:local_debt_fee');
        $collection->add_database_table('local_debt_txn', [
            'userid' => 'privacy:metadata:local_debt_txn:userid',
            'currency' => 'privacy:metadata:local_debt_txn:currency',
            'type' => 'privacy:metadata:local_debt_txn:type',
            'amount' => 'privacy:metadata:local_debt_txn:amount',
            'balance' => 'privacy:metadata:local_debt_txn:balance',
            'itemid' => 'privacy:metadata:local_debt_txn:itemid',
            'note' => 'privacy:metadata:local_debt_txn:note',
            'paymentid' => 'privacy:metadata:local_debt_txn:paymentid',
            'usermodified' => 'privacy:metadata:local_debt_txn:usermodified',
            'timecreated' => 'privacy:metadata:local_debt_txn:timecreated',
        ], 'privacy:metadata:local_debt_txn');
        $collection->add_database_table('local_debt_payreq', [
            'userid' => 'privacy:metadata:local_debt_payreq:userid',
            'payerid' => 'privacy:metadata:local_debt_payreq:payerid',
            'currency' => 'privacy:metadata:local_debt_payreq:currency',
            'amount' => 'privacy:metadata:local_debt_payreq:amount',
            'status' => 'privacy:metadata:local_debt_payreq:status',
            'paymentid' => 'privacy:metadata:local_debt_payreq:paymentid',
            'timecreated' => 'privacy:metadata:local_debt_payreq:timecreated',
            'timemodified' => 'privacy:metadata:local_debt_payreq:timemodified',
        ], 'privacy:metadata:local_debt_payreq');
        $collection->add_database_table('local_debt_pass', [
            'userid' => 'privacy:metadata:local_debt_pass:userid',
            'timeuntil' => 'privacy:metadata:local_debt_pass:timeuntil',
            'note' => 'privacy:metadata:local_debt_pass:note',
            'usermodified' => 'privacy:metadata:local_debt_pass:usermodified',
            'timecreated' => 'privacy:metadata:local_debt_pass:timecreated',
        ], 'privacy:metadata:local_debt_pass');
        $collection->add_database_table('local_debt_credit', [
            'userid' => 'privacy:metadata:local_debt_credit:userid',
            'currency' => 'privacy:metadata:local_debt_credit:currency',
            'amount' => 'privacy:metadata:local_debt_credit:amount',
            'timemodified' => 'privacy:metadata:local_debt_credit:timemodified',
        ], 'privacy:metadata:local_debt_credit');
        $collection->add_database_table('local_debt_alloc', [
            'txnid' => 'privacy:metadata:local_debt_alloc:txnid',
            'itemid' => 'privacy:metadata:local_debt_alloc:itemid',
            'amount' => 'privacy:metadata:local_debt_alloc:amount',
        ], 'privacy:metadata:local_debt_alloc');
        $collection->add_subsystem_link('core_payment', [], 'privacy:metadata:core_payment');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        $params = ['u1' => $userid, 'u2' => $userid];
        if (
            $DB->record_exists_select('local_debt_item', 'userid = :u1 OR usermodified = :u2', $params)
                || $DB->record_exists_select('local_debt_txn', 'userid = :u1 OR usermodified = :u2', $params)
                || $DB->record_exists_select('local_debt_payreq', 'userid = :u1 OR payerid = :u2', $params)
                || $DB->record_exists('local_debt_credit', ['userid' => $userid])
                || $DB->record_exists('local_debt_fee', ['usermodified' => $userid])
                || $DB->record_exists_select('local_debt_pass', 'userid = :u1 OR usermodified = :u2', $params)
        ) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof context_system) {
            return;
        }
        if ($userlist->get_component() === 'core_payment') {
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {payments} WHERE component = :component',
                ['component' => 'local_debt']
            );
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_debt_item}', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_debt_item} WHERE usermodified > 0', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_debt_fee} WHERE usermodified > 0', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_debt_txn}', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_debt_txn} WHERE usermodified > 0', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_debt_payreq}', []);
        $userlist->add_from_sql('payerid', 'SELECT payerid FROM {local_debt_payreq} WHERE payerid IS NOT NULL', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_debt_credit}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_debt_pass}', []);
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_debt_pass} WHERE usermodified > 0', []);
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        if (!in_array(SYSCONTEXTID, $contextlist->get_contextids())) {
            return;
        }
        $userid = (int) $contextlist->get_user()->id;
        $context = context_system::instance();
        $subcontext = [get_string('pluginname', 'local_debt')];

        if ($contextlist->get_component() === 'core_payment') {
            $payments = $DB->get_records_sql(
                'SELECT DISTINCT paymentarea, itemid FROM {payments} WHERE component = :component AND userid = :userid',
                ['component' => 'local_debt', 'userid' => $userid]
            );
            foreach ($payments as $payment) {
                \core_payment\privacy\provider::export_payment_data_for_user_in_context(
                    $context,
                    $subcontext,
                    $userid,
                    'local_debt',
                    $payment->paymentarea,
                    (int) $payment->itemid
                );
            }
            return;
        }

        $statuses = \local_debt\manager::get_status_names();
        $items = [];
        foreach ($DB->get_records('local_debt_item', ['userid' => $userid], 'duedate, id') as $record) {
            $items[] = [
                'title' => $record->title,
                'currency' => $record->currency,
                'amount' => \core_payment\helper::get_rounded_cost((float) $record->amount, $record->currency),
                'discount' => \core_payment\helper::get_rounded_cost((float) $record->discount, $record->currency),
                'paid' => \core_payment\helper::get_rounded_cost((float) $record->paid, $record->currency),
                'duedate' => transform::date($record->duedate),
                'status' => $statuses[(int) $record->status] ?? $record->status,
                'timecreated' => transform::datetime($record->timecreated),
                'timemodified' => transform::datetime($record->timemodified),
            ];
        }

        $types = \local_debt\manager::get_txn_types();
        $history = [];
        foreach ($DB->get_records('local_debt_txn', ['userid' => $userid], 'timecreated, id') as $record) {
            $history[] = [
                'type' => $types[$record->type] ?? $record->type,
                'currency' => $record->currency,
                'amount' => \core_payment\helper::get_rounded_cost((float) $record->amount, $record->currency),
                'balance' => \core_payment\helper::get_rounded_cost((float) $record->balance, $record->currency),
                'note' => $record->note,
                'timecreated' => transform::datetime($record->timecreated),
            ];
        }

        $requests = [];
        foreach ($DB->get_records('local_debt_payreq', ['userid' => $userid], 'timecreated, id') as $record) {
            $requests[] = [
                'currency' => $record->currency,
                'amount' => \core_payment\helper::get_rounded_cost((float) $record->amount, $record->currency),
                'paid' => transform::yesno($record->status == \local_debt\local\payment_request::STATUS_PAID),
                'timecreated' => transform::datetime($record->timecreated),
            ];
        }

        $credits = [];
        foreach ($DB->get_records('local_debt_credit', ['userid' => $userid], 'currency') as $record) {
            $credits[] = [
                'currency' => $record->currency,
                'amount' => \core_payment\helper::get_rounded_cost((float) $record->amount, $record->currency),
                'timemodified' => transform::datetime($record->timemodified),
            ];
        }

        $forothers = [];
        foreach ($DB->get_records('local_debt_payreq', ['payerid' => $userid], 'timecreated, id') as $record) {
            $forothers[] = [
                'currency' => $record->currency,
                'amount' => \core_payment\helper::get_rounded_cost((float) $record->amount, $record->currency),
                'paid' => transform::yesno($record->status == \local_debt\local\payment_request::STATUS_PAID),
                'timecreated' => transform::datetime($record->timecreated),
            ];
        }

        $pass = null;
        if ($record = $DB->get_record('local_debt_pass', ['userid' => $userid])) {
            $pass = [
                'timeuntil' => transform::date($record->timeuntil),
                'note' => $record->note,
                'timecreated' => transform::datetime($record->timecreated),
            ];
        }

        $changedbyuser = $DB->count_records('local_debt_txn', ['usermodified' => $userid])
            + $DB->count_records('local_debt_pass', ['usermodified' => $userid]);

        if ($items || $history || $requests || $credits || $forothers || $pass || $changedbyuser) {
            writer::with_context($context)->export_data($subcontext, (object) [
                'items' => $items,
                'history' => $history,
                'paymentrequests' => $requests,
                'credit' => $credits,
                'paymentsforothers' => $forothers,
                'accesspass' => $pass,
                'changesmadebyuser' => $changedbyuser,
            ]);
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;
        if (!$context instanceof context_system) {
            return;
        }
        \core_payment\privacy\provider::delete_data_for_payment_sql(
            'SELECT id FROM {payments} WHERE component = :component',
            ['component' => 'local_debt']
        );
        $DB->delete_records('local_debt_alloc');
        $DB->delete_records('local_debt_item');
        $DB->delete_records('local_debt_txn');
        $DB->delete_records('local_debt_credit');
        $DB->delete_records('local_debt_payreq');
        $DB->delete_records('local_debt_pass');
        \cache::make('local_debt', 'debtors')->purge();
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        if (!in_array(SYSCONTEXTID, $contextlist->get_contextids())) {
            return;
        }
        self::delete_users([(int) $contextlist->get_user()->id], $contextlist->get_component() === 'core_payment');
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        self::delete_users(array_map('intval', $userlist->get_userids()), $userlist->get_component() === 'core_payment');
    }

    #[\Override]
    public static function get_contextid_for_payment(string $paymentarea, int $itemid): ?int {
        return SYSCONTEXTID;
    }

    /**
     * Deletes the data of some users.
     *
     * @param int[] $userids
     * @param bool $paymentsonly Only delete the payment records (called on behalf of core_payment).
     */
    private static function delete_users(array $userids, bool $paymentsonly): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        if ($paymentsonly) {
            \core_payment\privacy\provider::delete_data_for_payment_sql(
                "SELECT id FROM {payments} WHERE component = :component AND userid {$insql}",
                ['component' => 'local_debt'] + $params
            );
            return;
        }
        $DB->delete_records_select(
            'local_debt_alloc',
            "txnid IN (SELECT id FROM {local_debt_txn} WHERE userid {$insql})",
            $params
        );
        $DB->delete_records_select('local_debt_item', "userid {$insql}", $params);
        $DB->delete_records_select('local_debt_credit', "userid {$insql}", $params);
        $DB->delete_records_select('local_debt_txn', "userid {$insql}", $params);
        $DB->delete_records_select('local_debt_payreq', "userid {$insql}", $params);
        $DB->delete_records_select('local_debt_pass', "userid {$insql}", $params);
        // Keep the records changed by these users for the other users, without saying who changed them.
        $DB->set_field_select('local_debt_item', 'usermodified', 0, "usermodified {$insql}", $params);
        $DB->set_field_select('local_debt_fee', 'usermodified', 0, "usermodified {$insql}", $params);
        $DB->set_field_select('local_debt_txn', 'usermodified', 0, "usermodified {$insql}", $params);
        $DB->set_field_select('local_debt_pass', 'usermodified', 0, "usermodified {$insql}", $params);
        $DB->set_field_select('local_debt_payreq', 'payerid', null, "payerid {$insql}", $params);
        foreach ($userids as $userid) {
            \local_debt\manager::purge_cache($userid);
        }
    }
}
