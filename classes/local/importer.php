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

use local_debt\manager;
use stdClass;

/**
 * Reads charges from the rows of a CSV file and checks them before they are imported.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /** @var string[] Columns a file may have. */
    public const COLUMNS = ['user', 'title', 'amount', 'currency', 'duedate', 'note'];

    /** @var string[] Columns a file must have. */
    public const REQUIRED = ['user', 'title', 'amount'];

    /** @var string[] User fields that can identify users. */
    public const USERFIELDS = ['username', 'email', 'idnumber'];

    /** @var string User field the user column holds. */
    protected string $userfield;

    /** @var int[] Column index of each known column. */
    protected array $map = [];

    /** @var array Users found so far, by identifier. */
    protected array $users = [];

    /**
     * Constructor.
     *
     * @param string $userfield One of USERFIELDS.
     */
    public function __construct(string $userfield) {
        if (!in_array($userfield, self::USERFIELDS, true)) {
            throw new \coding_exception('Invalid user field: ' . $userfield);
        }
        $this->userfield = $userfield;
    }

    /**
     * Reads the header row.
     *
     * @param string[] $columns
     * @return string|null An error message, or null when the header is fine.
     */
    public function set_columns(array $columns): ?string {
        $this->map = [];
        foreach ($columns as $i => $column) {
            $name = \core_text::strtolower(trim($column));
            if (in_array($name, self::COLUMNS, true) && !isset($this->map[$name])) {
                $this->map[$name] = $i;
            }
        }
        $missing = array_diff(self::REQUIRED, array_keys($this->map));
        return $missing ? get_string('importmissingcolumns', 'local_debt', implode(', ', $missing)) : null;
    }

    /**
     * Checks a row of the file.
     *
     * @param array $row Values in the order of the header.
     * @return stdClass userid, user (the user record), title, amount, currency, duedate, note and errors (list of messages).
     */
    public function read_row(array $row): stdClass {
        global $CFG, $DB;
        $value = fn(string $column) => isset($this->map[$column]) ? trim((string) ($row[$this->map[$column]] ?? '')) : '';
        $result = (object) [
            'identifier' => $value('user'),
            'userid' => 0,
            'user' => null,
            'title' => clean_param($value('title'), PARAM_TEXT),
            'amount' => 0.0,
            'currency' => \core_text::strtoupper($value('currency')) ?: manager::get_default_currency(),
            'duedate' => 0,
            'note' => clean_param($value('note'), PARAM_TEXT),
            'errors' => [],
        ];

        if ($result->identifier === '') {
            $result->errors[] = get_string('importnouser', 'local_debt');
        } else {
            $key = \core_text::strtolower($result->identifier);
            if (!array_key_exists($key, $this->users)) {
                $select = $this->userfield === 'username' ? 'username = ?' : $DB->sql_equal($this->userfield, '?', false);
                $users = $DB->get_records_select(
                    'user',
                    "{$select} AND deleted = 0 AND mnethostid = ? AND id <> ?",
                    [$this->userfield === 'username' ? $key : $result->identifier, $CFG->mnet_localhost_id, $CFG->siteguest],
                    '',
                    'id, ' . implode(', ', \core_user\fields::get_name_fields()) . ', username, email',
                    0,
                    2
                );
                $this->users[$key] = count($users) === 1 ? reset($users) : count($users);
            }
            $user = $this->users[$key];
            if (is_object($user)) {
                $result->user = $user;
                $result->userid = (int) $user->id;
            } else {
                $result->errors[] = get_string($user ? 'importmanyusers' : 'importusernotfound', 'local_debt');
            }
        }

        if ($result->title === '') {
            $result->errors[] = get_string('importnotitle', 'local_debt');
        }
        $result->title = \core_text::substr($result->title, 0, 255);

        $amount = unformat_float(str_replace(',', '', $value('amount')), true);
        if ($amount === false || $amount === null || !is_finite($amount) || $amount <= 0) {
            $result->errors[] = get_string('invalidamount', 'local_debt');
        } else {
            $result->amount = round($amount, 5);
        }

        if (!manager::is_valid_currency($result->currency)) {
            $result->errors[] = get_string('invalidcurrency', 'local_debt');
        }

        $date = $value('duedate');
        if ($date === '') {
            $result->duedate = usergetmidnight(time());
        } else if (($time = self::parse_date($date)) === null) {
            $result->errors[] = get_string('importinvaliddate', 'local_debt', s($date));
        } else {
            $result->duedate = $time;
        }
        return $result;
    }

    /**
     * Reads a date written as year-month-day in the calendar of the current user.
     *
     * @param string $date Such as 2026-09-23, or 1405/07/01 in the Persian calendar.
     * @return int|null Midnight of that day in the user's timezone, or null if it is not a valid date.
     */
    public static function parse_date(string $date): ?int {
        if (!preg_match('~^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$~', trim($date), $matches)) {
            return null;
        }
        [, $year, $month, $day] = array_map('intval', $matches);
        $calendar = \core_calendar\type_factory::get_calendar_instance();
        if ($month < 1 || $month > 12 || $day < 1 || $day > $calendar->get_num_days_in_month($year, $month)) {
            return null;
        }
        $gregorian = $calendar->convert_to_gregorian($year, $month, $day);
        return make_timestamp($gregorian['year'], $gregorian['month'], $gregorian['day']);
    }

    /**
     * Creates the items of the rows without errors.
     *
     * @param stdClass[] $rows As read_row() returns them.
     * @return int How many items were created.
     */
    public static function import(array $rows): int {
        $count = 0;
        foreach ($rows as $row) {
            if ($row->errors) {
                continue;
            }
            manager::create_item($row->userid, $row->title, $row->amount, $row->currency, $row->duedate, $row->note);
            $count++;
        }
        return $count;
    }
}
