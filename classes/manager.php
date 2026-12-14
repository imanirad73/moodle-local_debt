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
 * Reads and changes what users owe. Every change is written to the ledger.
 *
 * What a user owes is a list of items, each with an amount, a due date and the part already paid. The balance in a
 * currency is the sum of what is left on the open items. Payments are applied to the items that fall due first.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var int Item status: something is left to pay. */
    public const STATUS_OPEN = 0;

    /** @var int Item status: paid in full. */
    public const STATUS_PAID = 1;

    /** @var int Item status: what was left was waived. */
    public const STATUS_WAIVED = 2;

    /** @var int Item status: cancelled, for example charged by mistake. */
    public const STATUS_CANCELLED = 3;

    /** @var string Ledger entry: a new item. */
    public const TXN_CHARGE = 'charge';

    /** @var string Ledger entry: the amount of an item was changed. */
    public const TXN_EDIT = 'edit';

    /** @var string Ledger entry: a discount on an item. */
    public const TXN_DISCOUNT = 'discount';

    /** @var string Ledger entry: online payment through a payment gateway. */
    public const TXN_PAYMENT = 'payment';

    /** @var string Ledger entry: payment recorded by a manager. */
    public const TXN_MANUALPAYMENT = 'manualpayment';

    /** @var string Ledger entry: what was left on an item was waived. */
    public const TXN_WAIVE = 'waive';

    /** @var string Ledger entry: an item was cancelled. */
    public const TXN_CANCEL = 'cancel';

    /** @var string Ledger entry of version 1: balance replaced by a manager. Only shown in the history. */
    public const TXN_SET = 'set';

    /** @var float Amounts below this are treated as zero. */
    public const EPSILON = 0.000005;

    /**
     * Returns the ledger entry types with their display names.
     *
     * @return array type => name
     */
    public static function get_txn_types(): array {
        $types = [];
        $all = [
            self::TXN_CHARGE, self::TXN_EDIT, self::TXN_DISCOUNT, self::TXN_PAYMENT, self::TXN_MANUALPAYMENT,
            self::TXN_WAIVE, self::TXN_CANCEL, self::TXN_SET,
        ];
        foreach ($all as $type) {
            $types[$type] = get_string('txn_' . $type, 'local_debt');
        }
        return $types;
    }

    /**
     * Returns the item statuses with their display names.
     *
     * @return array status => name
     */
    public static function get_status_names(): array {
        return [
            self::STATUS_OPEN => get_string('status_open', 'local_debt'),
            self::STATUS_PAID => get_string('status_paid', 'local_debt'),
            self::STATUS_WAIVED => get_string('status_waived', 'local_debt'),
            self::STATUS_CANCELLED => get_string('status_cancelled', 'local_debt'),
        ];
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
     * Returns the number of days after the due date during which access is not yet blocked.
     *
     * @return int
     */
    public static function get_grace_days(): int {
        return max(0, (int) get_config('local_debt', 'gracedays'));
    }

    /**
     * Whether the due day of an item is over.
     *
     * @param int $duedate
     * @param int|null $now
     * @return bool
     */
    public static function is_overdue(int $duedate, ?int $now = null): bool {
        return $duedate + DAYSECS <= ($now ?? time());
    }

    /**
     * Returns the time from which an item due on this date blocks access, after the grace period.
     *
     * @param int $duedate
     * @return int
     */
    public static function get_block_time(int $duedate): int {
        return $duedate + DAYSECS * (1 + self::get_grace_days());
    }

    /**
     * Returns what is left to pay on an item.
     *
     * @param stdClass $item
     * @return float
     */
    public static function get_remaining(stdClass $item): float {
        if ((int) $item->status !== self::STATUS_OPEN) {
            return 0.0;
        }
        return max(0.0, round((float) $item->amount - (float) $item->discount - (float) $item->paid, 5));
    }

    /**
     * Returns an item.
     *
     * @param int $itemid
     * @return stdClass
     */
    public static function get_item(int $itemid): stdClass {
        global $DB;
        return $DB->get_record('local_debt_item', ['id' => $itemid], '*', MUST_EXIST);
    }

    /**
     * Returns the items of a user, the ones falling due first first.
     *
     * @param int $userid
     * @param string|null $currency Only this currency.
     * @param bool $openonly Only items with something left to pay.
     * @return stdClass[]
     */
    public static function get_items(int $userid, ?string $currency = null, bool $openonly = true): array {
        global $DB;
        $params = ['userid' => $userid];
        if ($openonly) {
            $params['status'] = self::STATUS_OPEN;
        }
        if ($currency !== null) {
            $params['currency'] = $currency;
        }
        return $DB->get_records('local_debt_item', $params, 'duedate, id');
    }

    /**
     * Returns the outstanding balances of a user, keyed by currency.
     *
     * Each balance has: currency, amount (all that is left), due (what is due by today), overdue (what is past its
     * due day), nextdue (due date of the first open item).
     *
     * @param int $userid
     * @return stdClass[] currency => balance
     */
    public static function get_balances(int $userid): array {
        $now = time();
        $balances = [];
        foreach (self::get_items($userid) as $item) {
            $remaining = self::get_remaining($item);
            if ($remaining <= self::EPSILON) {
                continue;
            }
            if (!isset($balances[$item->currency])) {
                $balances[$item->currency] = (object) [
                    'currency' => $item->currency,
                    'amount' => 0.0,
                    'due' => 0.0,
                    'overdue' => 0.0,
                    'nextdue' => (int) $item->duedate,
                ];
            }
            $balance = $balances[$item->currency];
            $balance->amount += $remaining;
            if ((int) $item->duedate <= $now) {
                $balance->due += $remaining;
            }
            if (self::is_overdue((int) $item->duedate, $now)) {
                $balance->overdue += $remaining;
            }
        }
        ksort($balances);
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
        $sum = $DB->get_field_sql(
            'SELECT SUM(amount - discount - paid) FROM {local_debt_item} WHERE userid = ? AND currency = ? AND status = ?',
            [$userid, $currency, self::STATUS_OPEN]
        );
        return max(0.0, round((float) $sum, 5));
    }

    /**
     * Returns the due date of the first open item of a user. Cached, safe to call on every page.
     *
     * @param int $userid
     * @return int 0 when nothing is owed.
     */
    public static function get_first_due_date(int $userid): int {
        global $DB;
        if ($userid <= 0) {
            return 0;
        }
        $cache = \cache::make('local_debt', 'debtors');
        $value = $cache->get($userid);
        if ($value === false) {
            $value = (int) $DB->get_field_sql(
                'SELECT MIN(duedate) FROM {local_debt_item} WHERE userid = ? AND status = ?',
                [$userid, self::STATUS_OPEN]
            );
            $cache->set($userid, $value);
        }
        return (int) $value;
    }

    /**
     * Whether the user owes anything, due or not.
     *
     * @param int $userid
     * @return bool
     */
    public static function has_debt(int $userid): bool {
        return self::get_first_due_date($userid) > 0;
    }

    /**
     * Whether the user has an item that is overdue for longer than the grace period, so access is blocked.
     *
     * @param int $userid
     * @return bool
     */
    public static function has_overdue_debt(int $userid): bool {
        $first = self::get_first_due_date($userid);
        return $first > 0 && self::get_block_time($first) <= time();
    }

    /**
     * Charges a user a new item.
     *
     * @param int $userid
     * @param string $title What the charge is for.
     * @param float $amount Positive.
     * @param string $currency ISO 4217 code
     * @param int $duedate
     * @param string $note Shown in the history.
     * @param int|null $feeid Fee the item comes from.
     * @param int|null $instalmentid Instalment of that fee.
     * @param bool $notify Tell the user, if enabled in the settings.
     * @param int|null $parentid Item this is the late fee of.
     * @return stdClass The item.
     */
    public static function create_item(
        int $userid,
        string $title,
        float $amount,
        string $currency,
        int $duedate,
        string $note = '',
        ?int $feeid = null,
        ?int $instalmentid = null,
        bool $notify = true,
        ?int $parentid = null
    ): stdClass {
        global $DB;
        self::validate($amount, $currency);
        $title = trim($title);
        if ($title === '') {
            throw new \coding_exception('An item needs a title');
        }
        return self::locked(
            self::user_lock($userid),
            function () use ($DB, $userid, $title, $amount, $currency, $duedate, $note, $feeid, $instalmentid, $notify, $parentid) {
                $now = time();
                $item = (object) [
                    'userid' => $userid,
                    'feeid' => $feeid,
                    'instalmentid' => $instalmentid,
                    'parentid' => $parentid,
                    'title' => \core_text::substr($title, 0, 255),
                    'currency' => $currency,
                    'amount' => round($amount, 5),
                    'discount' => 0,
                    'paid' => 0,
                    'duedate' => $duedate,
                    'status' => self::STATUS_OPEN,
                    'reminded' => 0,
                    'timecreated' => $now,
                    'timemodified' => $now,
                    'usermodified' => self::actor(),
                ];
                $transaction = $DB->start_delegated_transaction();
                $item->id = $DB->insert_record('local_debt_item', $item);
                $txn = self::log($userid, $currency, self::TXN_CHARGE, $item->amount, $note, $item->id, null);
                $transaction->allow_commit();
                self::after_change($txn, $notify ? $item->title : null);
                return $item;
            }
        );
    }

    /**
     * Changes the title, amount or due date of an open item.
     *
     * @param int $itemid
     * @param string $title
     * @param float $amount Not less than what was already paid and given as a discount.
     * @param int $duedate
     * @param string $note
     * @return stdClass The item.
     */
    public static function update_item(int $itemid, string $title, float $amount, int $duedate, string $note = ''): stdClass {
        global $DB;
        $item = self::get_item($itemid);
        self::validate($amount, $item->currency);
        return self::locked(self::user_lock((int) $item->userid), function () use ($DB, $itemid, $title, $amount, $duedate, $note) {
            $item = self::get_item($itemid);
            if ((int) $item->status !== self::STATUS_OPEN) {
                throw new \moodle_exception('itemclosed', 'local_debt');
            }
            $amount = round($amount, 5);
            if ($amount < (float) $item->paid + (float) $item->discount - self::EPSILON) {
                throw new \moodle_exception('amountbelowpaid', 'local_debt');
            }
            $change = round($amount - (float) $item->amount, 5);
            $item->title = \core_text::substr(trim($title) ?: $item->title, 0, 255);
            $item->amount = $amount;
            if ((int) $item->duedate !== $duedate) {
                $item->duedate = $duedate;
                $item->reminded = 0;
            }
            if (self::get_remaining($item) <= self::EPSILON) {
                $item->status = self::STATUS_PAID;
            }
            $item->timemodified = time();
            $item->usermodified = self::actor();

            $transaction = $DB->start_delegated_transaction();
            $DB->update_record('local_debt_item', $item);
            $txn = null;
            if (abs($change) > self::EPSILON) {
                $txn = self::log((int) $item->userid, $item->currency, self::TXN_EDIT, $change, $note, $item->id, null);
            }
            $transaction->allow_commit();
            if ($txn) {
                self::after_change($txn, null);
            } else {
                self::purge_cache((int) $item->userid);
            }
            return $item;
        });
    }

    /**
     * Waives what is left on an open item.
     *
     * @param int $itemid
     * @param string $note
     * @return bool False when the item was not open.
     */
    public static function waive_item(int $itemid, string $note = ''): bool {
        return self::close_item($itemid, self::STATUS_WAIVED, self::TXN_WAIVE, $note);
    }

    /**
     * Cancels an open item on which nothing was paid yet.
     *
     * @param int $itemid
     * @param string $note
     * @return bool False when the item was not open.
     */
    public static function cancel_item(int $itemid, string $note = ''): bool {
        $item = self::get_item($itemid);
        if ((float) $item->paid > self::EPSILON) {
            throw new \moodle_exception('cannotcancelpaid', 'local_debt');
        }
        return self::close_item($itemid, self::STATUS_CANCELLED, self::TXN_CANCEL, $note);
    }

    /**
     * Gives a user a discount on some of their open items.
     *
     * A percentage is taken off what is left on each item. A fixed amount works like a payment nobody has to make:
     * it goes to the items that fall due first. Items with nothing left are settled.
     *
     * @param int $userid
     * @param int[] $itemids Open items of the user, in one currency for a fixed amount.
     * @param bool $percent Whether the value is a percentage.
     * @param float $value Percentage (0-100) or amount.
     * @param string $note Reason, shown in the history.
     * @return float Total discount given.
     */
    public static function give_discount(int $userid, array $itemids, bool $percent, float $value, string $note = ''): float {
        global $DB;
        if (!is_finite($value) || $value <= self::EPSILON || ($percent && $value > 100)) {
            throw new \coding_exception('Invalid discount: ' . $value);
        }
        return self::locked(self::user_lock($userid), function () use ($DB, $userid, $itemids, $percent, $value, $note) {
            $items = array_filter(self::get_items($userid), fn($item) => in_array((int) $item->id, $itemids));
            if (!$percent && count(array_unique(array_column($items, 'currency'))) > 1) {
                throw new \coding_exception('A fixed discount must be in one currency');
            }
            $left = round($value, 5);
            $total = 0.0;
            $now = time();
            $txns = [];
            $transaction = $DB->start_delegated_transaction();
            foreach ($items as $item) {
                $remaining = self::get_remaining($item);
                if ($percent) {
                    $part = payment_helper::get_rounded_cost($remaining * $value / 100, $item->currency);
                } else {
                    $part = min($left, $remaining);
                    $left = round($left - $part, 5);
                }
                $part = min($part, $remaining);
                if ($part <= self::EPSILON) {
                    continue;
                }
                $item->discount = round((float) $item->discount + $part, 5);
                if (self::get_remaining($item) <= self::EPSILON) {
                    $item->status = (float) $item->paid > self::EPSILON ? self::STATUS_PAID : self::STATUS_WAIVED;
                }
                $item->timemodified = $now;
                $item->usermodified = self::actor();
                $DB->update_record('local_debt_item', $item);
                $txns[] = self::log($userid, $item->currency, self::TXN_DISCOUNT, $part, $note, $item->id, null);
                $total += $part;
            }
            $transaction->allow_commit();
            foreach ($txns as $txn) {
                self::after_change($txn, null);
            }
            if (!$txns) {
                self::purge_cache($userid);
            }
            return round($total, 5);
        });
    }

    /**
     * Returns the pass that keeps a user's access until a date, if it has not expired.
     *
     * @param int $userid
     * @return stdClass|null
     */
    public static function get_pass(int $userid): ?stdClass {
        global $DB;
        $pass = $DB->get_record('local_debt_pass', ['userid' => $userid]);
        return $pass && (int) $pass->timeuntil > time() ? $pass : null;
    }

    /**
     * Lets a user keep access until a date although a payment is overdue.
     *
     * @param int $userid
     * @param int $timeuntil
     * @param string $note Reason.
     */
    public static function set_pass(int $userid, int $timeuntil, string $note): void {
        global $DB;
        $pass = $DB->get_record('local_debt_pass', ['userid' => $userid]);
        $record = (object) [
            'userid' => $userid,
            'timeuntil' => $timeuntil,
            'note' => $note,
            'usermodified' => self::actor(),
            'timecreated' => time(),
        ];
        if ($pass) {
            $record->id = $pass->id;
            $DB->update_record('local_debt_pass', $record);
        } else {
            $DB->insert_record('local_debt_pass', $record);
        }
    }

    /**
     * Ends the pass of a user.
     *
     * @param int $userid
     */
    public static function remove_pass(int $userid): void {
        global $DB;
        $DB->delete_records('local_debt_pass', ['userid' => $userid]);
    }

    /**
     * Records a payment and applies it to the open items that fall due first.
     *
     * What exceeds the balance is recorded in the ledger but not kept as credit.
     *
     * @param int $userid
     * @param float $amount Amount paid, positive.
     * @param string $currency ISO 4217 code
     * @param int|null $paymentid core_payment id for online payments, null for a payment recorded by a manager.
     * @param string $note
     * @param callable|null $within Runs in the same database transaction and under the same lock, before the items
     *     change. Used to mark an online payment request as paid together with the payment.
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
        self::validate($amount, $currency);
        $type = $paymentid ? self::TXN_PAYMENT : self::TXN_MANUALPAYMENT;
        return self::locked(
            self::user_lock($userid),
            function () use ($DB, $userid, $amount, $currency, $paymentid, $note, $type, $within): stdClass {
                $transaction = $DB->start_delegated_transaction();
                if ($within) {
                    $within();
                }
                $left = round($amount, 5);
                $now = time();
                foreach (self::get_items($userid, $currency) as $item) {
                    if ($left <= self::EPSILON) {
                        break;
                    }
                    $part = min($left, self::get_remaining($item));
                    $item->paid = round((float) $item->paid + $part, 5);
                    if (self::get_remaining($item) <= self::EPSILON) {
                        $item->status = self::STATUS_PAID;
                    }
                    $item->timemodified = $now;
                    $DB->update_record('local_debt_item', $item);
                    $left = round($left - $part, 5);
                }
                $txn = self::log($userid, $currency, $type, round($amount, 5), $note, null, $paymentid);
                $transaction->allow_commit();
                self::after_change($txn, null);
                return $txn;
            }
        );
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
     * Returns the lock name for the items of a user.
     *
     * @param int $userid
     * @return string
     */
    public static function user_lock(int $userid): string {
        return 'user_' . $userid;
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
     * Closes an open item as waived or cancelled.
     *
     * @param int $itemid
     * @param int $status
     * @param string $type
     * @param string $note
     * @return bool
     */
    private static function close_item(int $itemid, int $status, string $type, string $note): bool {
        global $DB;
        $item = self::get_item($itemid);
        return self::locked(self::user_lock((int) $item->userid), function () use ($DB, $itemid, $status, $type, $note): bool {
            $item = self::get_item($itemid);
            $remaining = self::get_remaining($item);
            if ((int) $item->status !== self::STATUS_OPEN) {
                return false;
            }
            $item->status = $status;
            $item->timemodified = time();
            $item->usermodified = self::actor();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record('local_debt_item', $item);
            $txn = self::log((int) $item->userid, $item->currency, $type, $remaining, $note, $item->id, null);
            $transaction->allow_commit();
            self::after_change($txn, null);
            return true;
        });
    }

    /**
     * Checks the arguments of a change.
     *
     * @param float $amount
     * @param string $currency
     * @throws \coding_exception
     */
    private static function validate(float $amount, string $currency): void {
        if (!is_finite($amount) || $amount <= self::EPSILON) {
            throw new \coding_exception('Invalid amount: ' . $amount);
        }
        if (!self::is_valid_currency($currency)) {
            throw new \coding_exception('Invalid currency: ' . $currency);
        }
    }

    /**
     * Returns the id of the user making the change, 0 for the system.
     *
     * @return int
     */
    private static function actor(): int {
        global $USER;
        return isloggedin() ? (int) $USER->id : 0;
    }

    /**
     * Writes a ledger entry with the balance after the change. Call within the transaction of the change.
     *
     * @param int $userid
     * @param string $currency
     * @param string $type TXN_ constant
     * @param float $amount Positive, except for an edit that lowered the amount of an item.
     * @param string $note
     * @param int|null $itemid
     * @param int|null $paymentid
     * @return stdClass The ledger entry.
     */
    private static function log(
        int $userid,
        string $currency,
        string $type,
        float $amount,
        string $note,
        ?int $itemid,
        ?int $paymentid
    ): stdClass {
        global $DB;
        $txn = (object) [
            'userid' => $userid,
            'currency' => $currency,
            'type' => $type,
            'amount' => round($amount, 5),
            'balance' => self::get_balance($userid, $currency),
            'itemid' => $itemid,
            'note' => $note,
            'paymentid' => $paymentid,
            'usermodified' => self::actor(),
            'timecreated' => time(),
        ];
        $txn->id = $DB->insert_record('local_debt_txn', $txn);
        return $txn;
    }

    /**
     * Clears the cache, triggers events and notifies the user after a change was committed.
     *
     * @param stdClass $txn Ledger entry.
     * @param string|null $title What a new charge is for, null to notify only payments.
     */
    private static function after_change(stdClass $txn, ?string $title): void {
        self::purge_cache((int) $txn->userid);

        $other = ['type' => $txn->type, 'currency' => $txn->currency, 'amount' => $txn->amount, 'balance' => $txn->balance];
        $context = \context_system::instance();
        event\balance_updated::create([
            'objectid' => $txn->id,
            'relateduserid' => $txn->userid,
            'context' => $context,
            'other' => $other,
        ])->trigger();
        if ($txn->type === self::TXN_PAYMENT) {
            event\payment_received::create([
                'objectid' => $txn->id,
                'relateduserid' => $txn->userid,
                'context' => $context,
                'other' => $other + ['paymentid' => $txn->paymentid],
            ])->trigger();
        }

        if ($title !== null) {
            self::notify((int) $txn->userid, self::TXN_CHARGE, $title, (float) $txn->amount, $txn->currency);
        } else if (in_array($txn->type, [self::TXN_PAYMENT, self::TXN_MANUALPAYMENT], true)) {
            self::notify((int) $txn->userid, $txn->type, null, (float) $txn->amount, $txn->currency);
        }
    }

    /**
     * Tells the user about a charge or a payment, if enabled in the settings.
     *
     * @param int $userid
     * @param string $type TXN_ constant
     * @param string|null $title What a charge is for.
     * @param float $amount
     * @param string $currency
     */
    public static function notify(int $userid, string $type, ?string $title, float $amount, string $currency): void {
        global $DB;
        if (!get_config('local_debt', 'notifyusers')) {
            return;
        }
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
        if (!$user || isguestuser($user)) {
            return;
        }

        // Write the message in the language of the recipient, not of the user who made the change.
        $cleanup = force_current_language($user->lang);
        $a = (object) [
            'change' => get_string('txn_' . $type, 'local_debt') . ($title !== null ? ': ' . $title : ''),
            'amount' => self::format_amount($amount, $currency),
            'balance' => self::format_amount(self::get_balance($userid, $currency), $currency),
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
