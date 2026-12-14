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
 * Data generator for local_debt.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_debt_generator extends component_generator_base {
    /**
     * Charges a user an item. Unless a due date is given, the item is already overdue, so access is blocked.
     *
     * @param int $userid
     * @param float $amount
     * @param string $currency
     * @param int|null $duedate
     * @param string $title
     * @return stdClass The item.
     */
    public function charge(
        int $userid,
        float $amount,
        string $currency = 'USD',
        ?int $duedate = null,
        string $title = 'Tuition'
    ): stdClass {
        return \local_debt\manager::create_item($userid, $title, $amount, $currency, $duedate ?? time() - 2 * DAYSECS);
    }

    /**
     * Charges a user, for Behat.
     *
     * @param array|stdClass $record userid, amount, and optionally currency, title, note and duedate.
     * @return stdClass The item.
     */
    public function create_debt($record): stdClass {
        $record = (array) $record;
        if (empty($record['userid']) || !isset($record['amount'])) {
            throw new coding_exception('userid and amount are required');
        }
        return \local_debt\manager::create_item(
            (int) $record['userid'],
            $record['title'] ?? 'Tuition',
            (float) $record['amount'],
            $record['currency'] ?? 'USD',
            isset($record['duedate']) ? (int) $record['duedate'] : time() - 2 * DAYSECS,
            $record['note'] ?? ''
        );
    }

    /**
     * Creates a fee.
     *
     * @param array|stdClass $record name, currency, duetype, targettype, targetid, roleid, active, and instalments:
     *     a list of [amount, duedate or duedays]. Defaults to one instalment of 100 due in 30 days.
     * @return stdClass The fee with its instalments.
     */
    public function create_fee($record = []): stdClass {
        $record = (array) $record;
        $instalments = $record['instalments'] ?? [['amount' => 100, 'duedate' => time() + 30 * DAYSECS]];
        unset($record['instalments']);
        $data = (object) array_merge([
            'name' => 'Fee ' . random_string(4),
            'currency' => 'USD',
            'duetype' => \local_debt\fee::DUE_FIXED,
            'targettype' => \local_debt\fee::TARGET_NONE,
            'targetid' => 0,
            'roleid' => 0,
            'active' => 1,
        ], $record);
        $id = \local_debt\fee::save($data, $instalments);
        return \local_debt\fee::get($id);
    }
}
