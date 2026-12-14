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

namespace local_debt\table;

use local_debt\manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/tablelib.php');

/**
 * Lists users who owe something, one row per user and currency.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class debtors extends \table_sql {
    /** @var string[] Identity fields shown, such as email, as allowed by the site settings. */
    protected $identityfields;

    /**
     * Constructor.
     *
     * @param string $uniqueid
     * @param bool $overdueonly Only users with an overdue amount.
     * @param string $currency Only this currency, or all when empty.
     * @param int $feeid Only what is owed for this fee, or everything when 0.
     */
    public function __construct(string $uniqueid, bool $overdueonly, string $currency = '', int $feeid = 0) {
        parent::__construct($uniqueid);
        $context = \context_system::instance();
        $this->identityfields = \core_user\fields::get_identity_fields($context, false);

        $columns = ['fullname'];
        $headers = [get_string('fullnameuser')];
        foreach ($this->identityfields as $field) {
            $columns[] = $field;
            $headers[] = \core_user\fields::get_display_name($field);
        }
        $columns = array_merge($columns, ['currency', 'outstanding', 'overdue', 'nextdue', 'actions']);
        $headers = array_merge($headers, [
            get_string('currency', 'local_debt'),
            get_string('outstandingbalance', 'local_debt'),
            get_string('overdueamount', 'local_debt'),
            get_string('firstduedate', 'local_debt'),
            get_string('actions'),
        ]);
        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->no_sorting('actions');
        $this->sortable(true, 'overdue', SORT_DESC);
        $this->collapsible(false);
        $this->initialbars(false);

        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        foreach ($this->identityfields as $field) {
            $namefields .= ', u.' . $field;
        }
        $params = [
            'open' => \local_debt\manager::STATUS_OPEN,
            'overduebefore' => time() - DAYSECS,
        ];
        $itemwhere = 'i.status = :open';
        if ($currency !== '') {
            $itemwhere .= ' AND i.currency = :currency';
            $params['currency'] = $currency;
        }
        if ($feeid) {
            $itemwhere .= ' AND i.feeid = :feeid';
            $params['feeid'] = $feeid;
        }
        $from = "(SELECT MIN(i.id) AS id, i.userid, i.currency,
                         SUM(i.amount - i.discount - i.paid) AS outstanding,
                         SUM(CASE WHEN i.duedate <= :overduebefore THEN i.amount - i.discount - i.paid ELSE 0 END) AS overdue,
                         MIN(i.duedate) AS nextdue
                    FROM {local_debt_item} i
                   WHERE {$itemwhere}
                GROUP BY i.userid, i.currency) d
                 JOIN {user} u ON u.id = d.userid";
        $where = 'u.deleted = 0';
        if ($overdueonly) {
            $where .= ' AND d.overdue > 0';
        }
        $this->set_sql("d.id, d.userid, d.currency, d.outstanding, d.overdue, d.nextdue, {$namefields}", $from, $where, $params);
    }

    /**
     * Full name linked to the balance details of the user.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_fullname($row): string {
        $name = fullname($row);
        if ($this->is_downloading()) {
            return self::spreadsheet_safe($name);
        }
        return \html_writer::link(new \moodle_url('/local/debt/user.php', ['id' => $row->userid]), $name);
    }

    /**
     * Formats an amount, as a plain number when downloading.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    protected function amount(float $amount, string $currency): string {
        if ($this->is_downloading()) {
            return (string) \core_payment\helper::get_rounded_cost($amount, $currency);
        }
        return manager::format_amount($amount, $currency);
    }

    /**
     * What is left to pay.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_outstanding($row): string {
        return $this->amount((float) $row->outstanding, $row->currency);
    }

    /**
     * What is past its due day.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_overdue($row): string {
        if ((float) $row->overdue <= manager::EPSILON) {
            return $this->is_downloading() ? '0' : '-';
        }
        return $this->amount((float) $row->overdue, $row->currency);
    }

    /**
     * Due date of the first open item.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_nextdue($row): string {
        return userdate($row->nextdue, get_string('strftimedate', 'langconfig'));
    }

    /**
     * Link to the details page.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_actions($row): string {
        if ($this->is_downloading()) {
            return '';
        }
        return \html_writer::link(
            new \moodle_url('/local/debt/user.php', ['id' => $row->userid]),
            get_string('viewdetails', 'local_debt')
        );
    }
    /**
     * Identity fields.
     *
     * @param string $column
     * @param \stdClass $row
     * @return string|null
     */
    public function other_cols($column, $row) {
        if (!in_array($column, $this->identityfields, true)) {
            return null;
        }
        $value = (string) ($row->$column ?? '');
        return $this->is_downloading() ? self::spreadsheet_safe($value) : s($value);
    }

    /**
     * Stops a spreadsheet from reading a downloaded value as a formula.
     *
     * @param string $value
     * @return string
     */
    public static function spreadsheet_safe(string $value): string {
        if ($value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
            return "'" . $value;
        }
        return $value;
    }
}
