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

namespace local_debt\payment;

use core_payment\local\entities\payable;
use local_debt\local\payment_request;

/**
 * Lets users pay their balance through the payment subsystem.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class service_provider implements \core_payment\local\callback\service_provider {
    /**
     * Returns the amount, currency and payment account of a payment request.
     *
     * @param string $paymentarea
     * @param int $itemid Payment request id.
     * @return payable
     */
    public static function get_payable(string $paymentarea, int $itemid): payable {
        global $USER;
        self::check_area($paymentarea);
        $request = payment_request::get_pending($itemid);
        // Only who owes it or who pays it may see or pay a request. Gateway callbacks without a session are still allowed.
        if (isloggedin() && !isguestuser() && !payment_request::is_own($request, (int) $USER->id)) {
            throw new \moodle_exception('invalidpaymentrequest', 'local_debt');
        }
        $accountid = payment_request::get_account_id();
        if (!$accountid) {
            throw new \moodle_exception('onlinepaymentunavailable', 'local_debt');
        }
        $amount = payment_request::get_payable_amount($request);
        if ($amount <= 0) {
            throw new \moodle_exception('nothingtopay', 'local_debt');
        }
        return new payable($amount, $request->currency, $accountid);
    }

    /**
     * Returns the page shown after a successful payment.
     *
     * @param string $paymentarea
     * @param int $itemid
     * @return \moodle_url
     */
    public static function get_success_url(string $paymentarea, int $itemid): \moodle_url {
        global $DB;
        $params = ['paid' => 1];
        $request = $DB->get_record('local_debt_payreq', ['id' => $itemid]);
        if ($request && $request->payerid) {
            $params['userid'] = $request->userid;
        }
        return new \moodle_url('/local/debt/pay.php', $params);
    }

    /**
     * Applies a successful payment to the balance of the user.
     *
     * @param string $paymentarea
     * @param int $itemid Payment request id.
     * @param int $paymentid
     * @param int $userid
     * @return bool
     */
    public static function deliver_order(string $paymentarea, int $itemid, int $paymentid, int $userid): bool {
        self::check_area($paymentarea);
        return payment_request::deliver($itemid, $paymentid, $userid);
    }

    /**
     * Refuses unknown payment areas.
     *
     * @param string $paymentarea
     */
    private static function check_area(string $paymentarea): void {
        if ($paymentarea !== payment_request::PAYMENTAREA) {
            throw new \coding_exception('Unknown payment area: ' . $paymentarea);
        }
    }
}
