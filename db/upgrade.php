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
 * Upgrade steps for local_debt.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin database.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool
 */
function xmldb_local_debt_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026121300) {
        // The development versions stored one float amount per user without currency or history.
        $table = new xmldb_table('local_debt');

        $key = new xmldb_key('userid', XMLDB_KEY_FOREIGN_UNIQUE, ['userid'], 'user', ['id']);
        $dbman->drop_key($table, $key);

        $field = new xmldb_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, 'USD', 'userid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0', 'currency');
        $dbman->change_field_type($table, $field);
        $dbman->change_field_default($table, $field);

        $fields = [
            new xmldb_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'amount'),
            new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated'),
            new xmldb_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // The default value was only needed to fill existing rows.
        $field = new xmldb_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null, 'userid');
        $dbman->change_field_default($table, $field);

        $key = new xmldb_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $dbman->add_key($table, $key);
        $key = new xmldb_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $dbman->add_key($table, $key);
        $index = new xmldb_index('userid-currency', XMLDB_INDEX_UNIQUE, ['userid', 'currency']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Ledger table.
        $table = new xmldb_table('local_debt_txn');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('balance', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('paymentid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('paymentid', XMLDB_KEY_FOREIGN, ['paymentid'], 'payments', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Online payment requests.
        $table = new xmldb_table('local_debt_payreq');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('paymentid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('paymentid', XMLDB_KEY_FOREIGN, ['paymentid'], 'payments', ['id']);
        $table->add_index('status-timecreated', XMLDB_INDEX_NOTUNIQUE, ['status', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Imported balances get the configured currency (USD when none is set), no negative amounts,
        // and one ledger entry each. Re-running this step does not duplicate the ledger entries.
        $currency = (string) get_config('local_debt', 'currency');
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = 'USD';
        }
        $now = time();
        $DB->execute('UPDATE {local_debt} SET amount = 0 WHERE amount < 0');
        $DB->execute(
            'UPDATE {local_debt} SET currency = ?, timecreated = ?, timemodified = ? WHERE timecreated = 0',
            [$currency, $now, $now]
        );
        $rs = $DB->get_recordset_select('local_debt', 'amount > 0');
        foreach ($rs as $debt) {
            if ($DB->record_exists('local_debt_txn', ['userid' => $debt->userid, 'currency' => $debt->currency])) {
                continue;
            }
            $DB->insert_record('local_debt_txn', (object) [
                'userid' => $debt->userid,
                'currency' => $debt->currency,
                'type' => 'set',
                'amount' => $debt->amount,
                'balance' => $debt->amount,
                'note' => '',
                'usermodified' => 0,
                'timecreated' => $now,
            ]);
        }
        $rs->close();

        upgrade_plugin_savepoint(true, 2026121300, 'local', 'debt');
    }

    if ($oldversion < 2026121400) {
        // Fees, their instalments and the items users owe replace the single balance per currency.
        $table = new xmldb_table('local_debt_fee');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('duetype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'fixed');
        $table->add_field('targettype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'none');
        $table->add_field('targetid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('roleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('targettype-targetid', XMLDB_INDEX_NOTUNIQUE, ['targettype', 'targetid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_debt_instalment');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('feeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('duedate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('duedays', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('feeid', XMLDB_KEY_FOREIGN, ['feeid'], 'local_debt_fee', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_debt_item');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('feeid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('instalmentid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('paid', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('duedate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reminded', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('feeid', XMLDB_KEY_FOREIGN, ['feeid'], 'local_debt_fee', ['id']);
        $table->add_key('instalmentid', XMLDB_KEY_FOREIGN, ['instalmentid'], 'local_debt_instalment', ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('userid-status', XMLDB_INDEX_NOTUNIQUE, ['userid', 'status']);
        $table->add_index('status-duedate', XMLDB_INDEX_NOTUNIQUE, ['status', 'duedate']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_debt_txn');
        $field = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'balance');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $dbman->add_key($table, new xmldb_key('itemid', XMLDB_KEY_FOREIGN, ['itemid'], 'local_debt_item', ['id']));
        }

        // Every outstanding balance becomes one item that is already due, so that nobody gains or loses access.
        $table = new xmldb_table('local_debt');
        if ($dbman->table_exists($table)) {
            $title = get_string('openingbalance', 'local_debt');
            $now = time();
            $rs = $DB->get_recordset_select('local_debt', 'amount > 0');
            foreach ($rs as $debt) {
                $DB->insert_record('local_debt_item', (object) [
                    'userid' => $debt->userid,
                    'feeid' => null,
                    'instalmentid' => null,
                    'title' => $title,
                    'currency' => $debt->currency,
                    'amount' => $debt->amount,
                    'paid' => 0,
                    'duedate' => $now - DAYSECS,
                    'status' => 0,
                    'reminded' => 2,
                    'timecreated' => $now,
                    'timemodified' => $now,
                    'usermodified' => 0,
                ]);
            }
            $rs->close();
            $dbman->drop_table($table);
        }

        upgrade_plugin_savepoint(true, 2026121400, 'local', 'debt');
    }

    if ($oldversion < 2026121401) {
        // Late fees of fees, discounts on items and temporary access passes.
        $table = new xmldb_table('local_debt_fee');
        $fields = [
            new xmldb_field('latefeetype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'none', 'active'),
            new xmldb_field('latefeevalue', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0', 'latefeetype'),
            new xmldb_field('latefeedays', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '0', 'latefeevalue'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('local_debt_item');
        $field = new xmldb_field('parentid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'instalmentid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $dbman->add_key($table, new xmldb_key('parentid', XMLDB_KEY_FOREIGN, ['parentid'], 'local_debt_item', ['id']));
        }
        $field = new xmldb_field('discount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0', 'amount');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_debt_pass');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timeuntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN_UNIQUE, ['userid'], 'user', ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026121401, 'local', 'debt');
    }

    if ($oldversion < 2026121402) {
        // What overdue course fees block, payers, credit and payment allocations.
        $table = new xmldb_table('local_debt_fee');
        $field = new xmldb_field('blockscope', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'site', 'latefeedays');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_debt_payreq');
        $field = new xmldb_field('payerid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'userid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $dbman->add_key($table, new xmldb_key('payerid', XMLDB_KEY_FOREIGN, ['payerid'], 'user', ['id']));
        }

        $table = new xmldb_table('local_debt_credit');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('userid-currency', XMLDB_INDEX_UNIQUE, ['userid', 'currency']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_debt_alloc');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('txnid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '20, 5', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('txnid', XMLDB_KEY_FOREIGN, ['txnid'], 'local_debt_txn', ['id']);
        $table->add_key('itemid', XMLDB_KEY_FOREIGN, ['itemid'], 'local_debt_item', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // The cached debt status now also says which courses are blocked.
        cache_helper::purge_by_definition('local_debt', 'debtors');

        upgrade_plugin_savepoint(true, 2026121402, 'local', 'debt');
    }

    return true;
}
