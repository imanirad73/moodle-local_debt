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

namespace local_debt\local;

use core_payment\helper as payment_helper;
use local_debt\manager;
use stdClass;

/**
 * The amount a user chose to pay online. Its id is the itemid given to the payment subsystem.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payment_request {
    /** @var int Waiting for payment. */
    public const STATUS_PENDING = 0;

    /** @var int Paid and applied to the balance. */
    public const STATUS_PAID = 1;

    /** @var string Payment choice: what is due now. */
    public const OPTION_DUE = 'due';

    /** @var string Payment choice: the next instalment, when nothing is due yet. */
    public const OPTION_NEXT = 'next';

    /** @var string Payment choice: the whole balance. */
    public const OPTION_ALL = 'all';

    /** @var string Payment choice: an amount the user enters. */
    public const OPTION_OTHER = 'other';

    /** @var string Payment area used with the payment subsystem. */
    public const PAYMENTAREA = 'debt';

    /**
     * Returns the payment account set in the plugin settings.
     *
     * @return int Account id, 0 when none is set or it is not usable.
     */
    public static function get_account_id(): int {
        $accountid = (int) get_config('local_debt', 'paymentaccount');
        if (!$accountid) {
            return 0;
        }
        try {
            $account = new \core_payment\account($accountid);
        } catch (\dml_missing_record_exception $e) {
            return 0;
        }
        return $account->is_available() ? $accountid : 0;
    }

    /**
     * Whether an enabled gateway of the payment account accepts this currency.
     *
     * @param string $currency
     * @return bool
     */
    public static function is_currency_payable(string $currency): bool {
        $accountid = self::get_account_id();
        if (!$accountid) {
            return false;
        }
        foreach ((new \core_payment\account($accountid))->get_gateways() as $gateway) {
            if (!$gateway->get('enabled')) {
                continue;
            }
            $currencies = component_class_callback(
                '\\paygw_' . $gateway->get('gateway') . '\\gateway',
                'get_supported_currencies',
                [],
                []
            );
            if (in_array($currency, $currencies, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns the smallest amount the user may pay when choosing the amount themselves.
     *
     * @param float $balance
     * @param string $currency
     * @return float
     */
    public static function get_minimum_amount(float $balance, string $currency): float {
        $percent = max(0, min(100, (int) get_config('local_debt', 'minpaymentpercent')));
        $minimum = payment_helper::get_rounded_cost($balance * $percent / 100, $currency);
        $smallest = payment_helper::get_rounded_cost(0.01, $currency) ?: 1.0;
        return min($balance, max($minimum, $smallest));
    }

    /**
     * Returns the amounts a user can choose to pay in a currency.
     *
     * The choices are what is due now (or, when nothing is due yet, the next instalment) and the whole balance. When
     * partial payments are allowed, the user can also enter another amount.
     *
     * @param int $userid
     * @param string $currency
     * @return array Keyed by OPTION_ constant: amount, and duedate for the next instalment. The 'other' option has
     *     min and max instead of amount.
     */
    public static function get_options(int $userid, string $currency): array {
        $balances = manager::get_balances($userid);
        if (!isset($balances[$currency])) {
            return [];
        }
        $balance = $balances[$currency];
        $total = round($balance->amount, 5);
        $options = [];
        if ($balance->due > manager::EPSILON && $balance->due < $total - manager::EPSILON) {
            $options[self::OPTION_DUE] = ['amount' => round($balance->due, 5)];
        } else if ($balance->due <= manager::EPSILON) {
            $items = manager::get_items($userid, $currency);
            $next = reset($items);
            $remaining = manager::get_remaining($next);
            if ($remaining < $total - manager::EPSILON) {
                $options[self::OPTION_NEXT] = ['amount' => $remaining, 'duedate' => (int) $next->duedate];
            }
        }
        $options[self::OPTION_ALL] = ['amount' => $total];
        if (get_config('local_debt', 'allowpartial')) {
            $minimum = self::get_minimum_amount($total, $currency);
            if ($minimum < $total - manager::EPSILON) {
                $options[self::OPTION_OTHER] = ['min' => $minimum, 'max' => $total];
            }
        }
        return $options;
    }

    /**
     * Whether a user may pay what another user owes: themselves, or a child they are a parent of.
     *
     * A parent is given local/debt:payforchild in the user context of the child, through a role such as "Parent".
     *
     * @param int $payerid
     * @param int $userid
     * @return bool
     */
    public static function can_pay_for(int $payerid, int $userid): bool {
        if ($payerid === $userid) {
            return true;
        }
        $context = \context_user::instance($userid, IGNORE_MISSING);
        return $context && $payerid > 0 && has_capability('local/debt:payforchild', $context, $payerid);
    }

    /**
     * Returns the users whose debts a user may pay, such as the children of a parent.
     *
     * @param int $payerid
     * @return stdClass[] Users, by id.
     */
    public static function get_children(int $payerid): array {
        global $DB;
        $fields = implode(', ', array_map(fn($field) => 'u.' . $field, \core_user\fields::get_name_fields()));
        $sql = "SELECT DISTINCT u.id, {$fields}
                  FROM {role_assignments} ra
                  JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :userlevel
                  JOIN {user} u ON u.id = ctx.instanceid AND u.deleted = 0
                 WHERE ra.userid = :payerid AND u.id <> :self";
        $users = $DB->get_records_sql($sql, ['userlevel' => CONTEXT_USER, 'payerid' => $payerid, 'self' => $payerid]);
        return array_filter($users, fn($user) => self::can_pay_for($payerid, (int) $user->id));
    }

    /**
     * Returns a pending request for this amount, creating it when needed.
     *
     * @param int $userid User who owes the amount.
     * @param string $currency
     * @param float $amount
     * @param int|null $payerid User who pays it for them, such as a parent; null when they pay themselves.
     * @return stdClass
     */
    public static function get_or_create(int $userid, string $currency, float $amount, ?int $payerid = null): stdClass {
        global $DB;
        $amount = round($amount, 5);
        $payerid = $payerid === $userid ? null : $payerid;
        $existing = $DB->get_records('local_debt_payreq', [
            'userid' => $userid,
            'currency' => $currency,
            'status' => self::STATUS_PENDING,
        ], 'id DESC');
        foreach ($existing as $request) {
            $samepayer = (int) $request->payerid === (int) $payerid;
            if ($samepayer && abs((float) $request->amount - $amount) < 0.000005) {
                return $request;
            }
        }
        $now = time();
        $request = (object) [
            'userid' => $userid,
            'payerid' => $payerid,
            'currency' => $currency,
            'amount' => $amount,
            'status' => self::STATUS_PENDING,
            'paymentid' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $request->id = $DB->insert_record('local_debt_payreq', $request);
        return $request;
    }

    /**
     * Returns a pending request, or throws.
     *
     * @param int $id
     * @return stdClass
     * @throws \moodle_exception
     */
    public static function get_pending(int $id): stdClass {
        global $DB;
        $request = $DB->get_record('local_debt_payreq', ['id' => $id, 'status' => self::STATUS_PENDING]);
        if (!$request) {
            throw new \moodle_exception('invalidpaymentrequest', 'local_debt');
        }
        return $request;
    }

    /**
     * Returns the amount to charge now: the requested amount, capped by the current balance.
     *
     * @param stdClass $request
     * @return float
     */
    public static function get_payable_amount(stdClass $request): float {
        $balance = manager::get_balance((int) $request->userid, $request->currency);
        return min((float) $request->amount, $balance);
    }

    /**
     * Applies a successful payment. Safe to call more than once for the same request.
     *
     * @param int $id Request id.
     * @param int $paymentid
     * @param int $userid User who paid: the user who owes the amount, or the payer of the request.
     * @return bool
     */
    public static function deliver(int $id, int $paymentid, int $userid): bool {
        global $DB;
        // The lock makes concurrent calls for the same request (for example a gateway's return page and its
        // server callback) wait for each other, so that the second one sees the request as paid.
        return manager::locked('payreq_' . $id, function () use ($DB, $id, $paymentid, $userid): bool {
            $request = $DB->get_record('local_debt_payreq', ['id' => $id]);
            if (!$request || !in_array($userid, [(int) $request->userid, (int) $request->payerid], true)) {
                return false;
            }
            if ((int) $request->status === self::STATUS_PAID) {
                return true;
            }

            // Credit what the payment subsystem recorded, which is what the gateway charged without surcharge.
            $amount = (float) $request->amount;
            $payment = $DB->get_record('payments', ['id' => $paymentid]);
            if ($payment && $payment->currency === $request->currency && (float) $payment->amount > 0) {
                $amount = (float) $payment->amount;
            }

            // The request is marked paid in the same transaction as the balance change.
            manager::record_payment(
                (int) $request->userid,
                $amount,
                $request->currency,
                $paymentid,
                '',
                function () use ($DB, $request, $paymentid): void {
                    $request->status = self::STATUS_PAID;
                    $request->paymentid = $paymentid;
                    $request->timemodified = time();
                    $DB->update_record('local_debt_payreq', $request);
                }
            );
            return true;
        });
    }

    /**
     * Whether a user may see a request: who owes it or who pays it.
     *
     * @param stdClass $request
     * @param int $userid
     * @return bool
     */
    public static function is_own(stdClass $request, int $userid): bool {
        return in_array($userid, [(int) $request->userid, (int) $request->payerid], true);
    }

    /**
     * Deletes pending requests older than the given age.
     *
     * @param int $maxage Seconds.
     * @return int Number of deleted requests.
     */
    public static function delete_stale(int $maxage): int {
        global $DB;
        $select = 'status = :status AND timecreated < :before';
        $params = ['status' => self::STATUS_PENDING, 'before' => time() - $maxage];
        $count = $DB->count_records_select('local_debt_payreq', $select, $params);
        $DB->delete_records_select('local_debt_payreq', $select, $params);
        return $count;
    }
}
