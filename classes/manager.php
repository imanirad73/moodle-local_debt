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

use core\message\message;
use core_payment\helper as payment_helper;
use moodle_url;
use stdClass;

/**
 * Reads and changes user balances. Every change is written to the ledger.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string Add the amount to the current balance. */
    public const MODE_ADD = 'add';

    /** @var string Replace the current balance with the amount. */
    public const MODE_SET = 'set';

    /** @var string Charge only users who have no outstanding balance in this currency. */
    public const MODE_IFNONE = 'ifnone';

    /** @var string Ledger entry: amount added to the balance. */
    public const TXN_CHARGE = 'charge';

    /** @var string Ledger entry: balance replaced by a manager. */
    public const TXN_SET = 'set';

    /** @var string Ledger entry: online payment through a payment gateway. */
    public const TXN_PAYMENT = 'payment';

    /** @var string Ledger entry: payment recorded by a manager. */
    public const TXN_MANUALPAYMENT = 'manualpayment';

    /** @var string Ledger entry: balance cleared by a manager. */
    public const TXN_WAIVE = 'waive';

    /** @var float Amounts below this are treated as zero. */
    private const EPSILON = 0.000005;

    /**
     * Returns the ledger entry types with their display names.
     *
     * @return array type => name
     */
    public static function get_txn_types(): array {
        $types = [];
        foreach ([self::TXN_CHARGE, self::TXN_SET, self::TXN_PAYMENT, self::TXN_MANUALPAYMENT, self::TXN_WAIVE] as $type) {
            $types[$type] = get_string('txn_' . $type, 'local_debt');
        }
        return $types;
    }

    /**
     * Returns the default currency for new charges.
     *
     * @return string ISO 4217 code
     */
    public static function get_default_currency(): string {
        $currency = (string) get_config('local_debt', 'currency');
        return self::is_valid_currency($currency) ? $currency : 'USD';
    }

    /**
     * Returns the currencies a manager can charge in.
     *
     * Currencies supported by the enabled payment gateways come first, because only those can be paid online.
     *
     * @return array code => name
     */
    public static function get_currency_menu(): array {
        $all = get_string_manager()->get_list_of_currencies();
        $menu = [];
        foreach (payment_helper::get_supported_currencies() as $code) {
            if (isset($all[$code])) {
                $menu[$code] = $all[$code] . ' (' . $code . ')';
            }
        }
        foreach ($all as $code => $name) {
            if (!isset($menu[$code])) {
                $menu[$code] = $name . ' (' . $code . ')';
            }
        }
        return $menu;
    }

    /**
     * Whether the code is a known ISO 4217 currency.
     *
     * @param string $currency
     * @return bool
     */
    public static function is_valid_currency(string $currency): bool {
        return $currency !== '' && array_key_exists($currency, get_string_manager()->get_list_of_currencies('en'));
    }

    /**
     * Formats an amount with the currency for display.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public static function format_amount(float $amount, string $currency): string {
        return payment_helper::get_cost_as_string($amount, $currency);
    }

    /**
     * Returns the balances of a user, keyed by currency.
     *
     * @param int $userid
     * @param bool $outstandingonly Leave out balances that are zero.
     * @return stdClass[] currency => local_debt record
     */
    public static function get_balances(int $userid, bool $outstandingonly = true): array {
        global $DB;
        $select = 'userid = :userid';
        if ($outstandingonly) {
            $select .= ' AND amount > 0';
        }
        $balances = [];
        foreach ($DB->get_records_select('local_debt', $select, ['userid' => $userid], 'currency') as $record) {
            $balances[$record->currency] = $record;
        }
        return $balances;
    }

    /**
     * Returns the outstanding balance of a user in a currency.
     *
     * @param int $userid
     * @param string $currency
     * @return float
     */
    public static function get_balance(int $userid, string $currency): float {
        global $DB;
        $amount = $DB->get_field('local_debt', 'amount', ['userid' => $userid, 'currency' => $currency]);
        return $amount === false ? 0.0 : (float) $amount;
    }

    /**
     * Whether the user has an outstanding balance in any currency. Cached, safe to call on every page.
     *
     * @param int $userid
     * @return bool
     */
    public static function has_debt(int $userid): bool {
        global $DB;
        if ($userid <= 0) {
            return false;
        }
        $cache = \cache::make('local_debt', 'debtors');
        $value = $cache->get($userid);
        if ($value === false) {
            $value = $DB->record_exists_select('local_debt', 'userid = ? AND amount > 0', [$userid]) ? 1 : 0;
            $cache->set($userid, $value);
        }
        return (bool) $value;
    }

    /**
     * Charges a user.
     *
     * @param int $userid
     * @param float $amount Amount to add or set. Must be positive, except in MODE_SET where zero is allowed.
     * @param string $currency ISO 4217 code
     * @param string $mode One of the MODE_ constants.
     * @param string $note Reason shown in the history.
     * @return bool Whether the balance changed.
     */
    public static function charge(
        int $userid,
        float $amount,
        string $currency,
        string $mode = self::MODE_ADD,
        string $note = ''
    ): bool {
        self::validate($amount, $currency, $mode === self::MODE_SET);
        return self::locked(
            self::balance_lock($userid, $currency),
            function () use ($userid, $amount, $currency, $mode, $note): bool {
                $current = self::get_balance($userid, $currency);
                switch ($mode) {
                    case self::MODE_ADD:
                        $new = $current + $amount;
                        $type = self::TXN_CHARGE;
                        break;
                    case self::MODE_IFNONE:
                        if ($current > self::EPSILON) {
                            return false;
                        }
                        $new = $amount;
                        $type = self::TXN_CHARGE;
                        break;
                    case self::MODE_SET:
                        $new = $amount;
                        $type = self::TXN_SET;
                        break;
                    default:
                        throw new \coding_exception('Unknown charge mode: ' . $mode);
                }
                self::apply($userid, $currency, $new, $type, $amount, $note, null);
                return true;
            }
        );
    }

    /**
     * Records a payment. The balance never goes below zero.
     *
     * @param int $userid
     * @param float $amount Amount paid, positive.
     * @param string $currency ISO 4217 code
     * @param int|null $paymentid core_payment id for online payments, null for a payment recorded by a manager.
     * @param string $note
     * @param callable|null $within Runs in the same database transaction and under the same lock, before the balance
     *     changes. Used to mark an online payment request as paid together with the payment.
     * @return stdClass The ledger entry.
     */
    public static function record_payment(
        int $userid,
        float $amount,
        string $currency,
        ?int $paymentid = null,
        string $note = '',
        ?callable $within = null
    ): stdClass {
        global $DB;
        self::validate($amount, $currency, false);
        $type = $paymentid ? self::TXN_PAYMENT : self::TXN_MANUALPAYMENT;
        return self::locked(
            self::balance_lock($userid, $currency),
            function () use ($DB, $userid, $amount, $currency, $paymentid, $note, $type, $within): stdClass {
                $transaction = $DB->start_delegated_transaction();
                if ($within) {
                    $within();
                }
                $new = max(0.0, self::get_balance($userid, $currency) - $amount);
                $txn = self::apply($userid, $currency, $new, $type, $amount, $note, $paymentid);
                $transaction->allow_commit();
                self::purge_cache($userid);
                return $txn;
            }
        );
    }

    /**
     * Clears the whole balance of a user in a currency.
     *
     * @param int $userid
     * @param string $currency
     * @param string $note
     * @return bool False when there was nothing to waive.
     */
    public static function waive(int $userid, string $currency, string $note = ''): bool {
        return self::locked(self::balance_lock($userid, $currency), function () use ($userid, $currency, $note): bool {
            $current = self::get_balance($userid, $currency);
            if ($current <= self::EPSILON) {
                return false;
            }
            self::apply($userid, $currency, 0.0, self::TXN_WAIVE, $current, $note, null);
            return true;
        });
    }

    /**
     * Runs a function while holding a lock, so that concurrent changes cannot overwrite each other.
     *
     * @param string $resource Lock name.
     * @param callable $callback
     * @return mixed What the function returns.
     * @throws \moodle_exception When the lock cannot be obtained in time.
     */
    public static function locked(string $resource, callable $callback) {
        $lock = \core\lock\lock_config::get_lock_factory('local_debt')->get_lock($resource, 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout', 'local_debt');
        }
        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    /**
     * Returns the lock name of a balance.
     *
     * @param int $userid
     * @param string $currency
     * @return string
     */
    private static function balance_lock(int $userid, string $currency): string {
        return 'balance_' . $userid . '_' . $currency;
    }

    /**
     * Removes the cached debt status of a user.
     *
     * @param int $userid
     */
    public static function purge_cache(int $userid): void {
        \cache::make('local_debt', 'debtors')->delete($userid);
    }

    /**
     * Checks the arguments of a change.
     *
     * @param float $amount
     * @param string $currency
     * @param bool $allowzero
     * @throws \coding_exception
     */
    private static function validate(float $amount, string $currency, bool $allowzero): void {
        if (!is_finite($amount) || $amount < 0 || (!$allowzero && $amount <= self::EPSILON)) {
            throw new \coding_exception('Invalid amount: ' . $amount);
        }
        if (!self::is_valid_currency($currency)) {
            throw new \coding_exception('Invalid currency: ' . $currency);
        }
    }

    /**
     * Stores a new balance and its ledger entry, then triggers events and notifies the user.
     *
     * @param int $userid
     * @param string $currency
     * @param float $newbalance
     * @param string $type TXN_ constant
     * @param float $amount Amount of the change, positive.
     * @param string $note
     * @param int|null $paymentid
     * @return stdClass The ledger entry.
     */
    private static function apply(
        int $userid,
        string $currency,
        float $newbalance,
        string $type,
        float $amount,
        string $note,
        ?int $paymentid
    ): stdClass {
        global $DB, $USER;

        $now = time();
        $actor = isloggedin() ? (int) $USER->id : 0;
        $newbalance = round($newbalance, 5);
        if ($newbalance < self::EPSILON) {
            $newbalance = 0.0;
        }

        $transaction = $DB->start_delegated_transaction();
        $record = $DB->get_record('local_debt', ['userid' => $userid, 'currency' => $currency]);
        if ($record) {
            $record->amount = $newbalance;
            $record->timemodified = $now;
            $record->usermodified = $actor;
            $DB->update_record('local_debt', $record);
        } else {
            $record = (object) [
                'userid' => $userid,
                'currency' => $currency,
                'amount' => $newbalance,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $actor,
            ];
            $record->id = $DB->insert_record('local_debt', $record);
        }

        $txn = (object) [
            'userid' => $userid,
            'currency' => $currency,
            'type' => $type,
            'amount' => round($amount, 5),
            'balance' => $newbalance,
            'note' => $note,
            'paymentid' => $paymentid,
            'usermodified' => $actor,
            'timecreated' => $now,
        ];
        $txn->id = $DB->insert_record('local_debt_txn', $txn);
        $transaction->allow_commit();

        self::purge_cache($userid);

        $other = ['type' => $type, 'currency' => $currency, 'amount' => $txn->amount, 'balance' => $newbalance];
        $context = \context_system::instance();
        event\balance_updated::create([
            'objectid' => $txn->id,
            'relateduserid' => $userid,
            'context' => $context,
            'other' => $other,
        ])->trigger();
        if ($type === self::TXN_PAYMENT) {
            event\payment_received::create([
                'objectid' => $txn->id,
                'relateduserid' => $userid,
                'context' => $context,
                'other' => $other + ['paymentid' => $paymentid],
            ])->trigger();
        }

        self::notify($txn);
        return $txn;
    }

    /**
     * Tells the user about a change of their balance, if enabled in the settings.
     *
     * @param stdClass $txn Ledger entry.
     */
    private static function notify(stdClass $txn): void {
        global $DB;
        if (!get_config('local_debt', 'notifyusers')) {
            return;
        }
        $user = $DB->get_record('user', ['id' => $txn->userid, 'deleted' => 0]);
        if (!$user || isguestuser($user)) {
            return;
        }

        // Write the message in the language of the recipient, not of the user who made the change.
        $cleanup = force_current_language($user->lang);
        $a = (object) [
            'change' => get_string('txn_' . $txn->type, 'local_debt'),
            'amount' => self::format_amount((float) $txn->amount, $txn->currency),
            'balance' => self::format_amount((float) $txn->balance, $txn->currency),
            'site' => format_string(get_site()->fullname),
        ];
        $url = new moodle_url('/local/debt/pay.php');

        $message = new message();
        $message->component = 'local_debt';
        $message->name = 'balanceupdated';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string('messagesubject', 'local_debt', $a);
        $message->fullmessage = get_string('messagebody', 'local_debt', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = get_string('messagesmall', 'local_debt', $a);
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = get_string('viewbalance', 'local_debt');
        force_current_language($cleanup);
        message_send($message);
    }
}
