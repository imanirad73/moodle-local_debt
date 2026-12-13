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
     * Charges a user.
     *
     * @param array|stdClass $record userid, amount, and optionally currency and note.
     * @return stdClass The balance record.
     */
    public function create_debt($record): stdClass {
        global $DB;
        $record = (array) $record;
        if (empty($record['userid']) || !isset($record['amount'])) {
            throw new coding_exception('userid and amount are required');
        }
        $currency = $record['currency'] ?? 'USD';
        \local_debt\manager::charge(
            (int) $record['userid'],
            (float) $record['amount'],
            $currency,
            \local_debt\manager::MODE_ADD,
            $record['note'] ?? ''
        );
        return $DB->get_record('local_debt', ['userid' => $record['userid'], 'currency' => $currency], '*', MUST_EXIST);
    }
}
