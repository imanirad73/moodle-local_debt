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

namespace local_debt\event;

/**
 * Event triggered when an online payment is applied to the balance of a user.
 *
 * @property-read array $other {
 *      - string type: ledger entry type
 *      - string currency: ISO 4217 code
 *      - float amount: amount of the change
 *      - float balance: balance after the change
 *      - int paymentid: id of the core_payment record
 * }
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payment_received extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_debt_txn';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventpaymentreceived', 'local_debt');
    }

    #[\Override]
    public function get_description() {
        return "An online payment with id '{$this->other['paymentid']}' of {$this->other['amount']} " .
            "{$this->other['currency']} was received from the user with id '{$this->relateduserid}'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/local/debt/user.php', ['id' => $this->relateduserid]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
        foreach (['type', 'currency', 'amount', 'balance', 'paymentid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return self::NOT_MAPPED;
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
