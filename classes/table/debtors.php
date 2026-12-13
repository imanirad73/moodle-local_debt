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
 * Lists the balances of all users.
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
     * @param bool $includesettled Also list balances that are zero.
     * @param string $currency Only this currency, or all when empty.
     */
    public function __construct(string $uniqueid, bool $includesettled, string $currency = '') {
        parent::__construct($uniqueid);
        $context = \context_system::instance();
        $this->identityfields = \core_user\fields::get_identity_fields($context, false);

        $columns = ['fullname'];
        $headers = [get_string('fullnameuser')];
        foreach ($this->identityfields as $field) {
            $columns[] = $field;
            $headers[] = \core_user\fields::get_display_name($field);
        }
        $columns = array_merge($columns, ['currency', 'amount', 'timemodified', 'actions']);
        $headers = array_merge($headers, [
            get_string('currency', 'local_debt'),
            get_string('outstandingbalance', 'local_debt'),
            get_string('lastchange', 'local_debt'),
            get_string('actions'),
        ]);
        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->no_sorting('actions');
        $this->sortable(true, 'amount', SORT_DESC);
        $this->collapsible(false);

        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        foreach ($this->identityfields as $field) {
            $namefields .= ', u.' . $field;
        }
        $where = 'u.deleted = 0';
        $params = [];
        if (!$includesettled) {
            $where .= ' AND d.amount > 0';
        }
        if ($currency !== '') {
            $where .= ' AND d.currency = :currency';
            $params['currency'] = $currency;
        }
        $this->set_sql(
            "d.id, d.userid, d.currency, d.amount, d.timemodified, {$namefields}",
            '{local_debt} d JOIN {user} u ON u.id = d.userid',
            $where,
            $params
        );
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
     * Formatted amount.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_amount($row): string {
        if ($this->is_downloading()) {
            return (string) \core_payment\helper::get_rounded_cost((float) $row->amount, $row->currency);
        }
        return manager::format_amount((float) $row->amount, $row->currency);
    }

    /**
     * Time of the last change.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_timemodified($row): string {
        return userdate($row->timemodified, get_string('strftimedatetimeshort', 'langconfig'));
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
