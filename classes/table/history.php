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
 * Lists the ledger entries of one user.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class history extends \table_sql {
    /** @var array Ledger entry type names. */
    protected $types;

    /**
     * Constructor.
     *
     * @param string $uniqueid
     * @param int $userid
     */
    public function __construct(string $uniqueid, int $userid) {
        parent::__construct($uniqueid);
        $this->types = manager::get_txn_types();

        $columns = ['timecreated', 'type', 'amount', 'balance', 'note', 'actor'];
        $headers = [
            get_string('date'),
            get_string('type', 'local_debt'),
            get_string('amount', 'local_debt'),
            get_string('balanceafter', 'local_debt'),
            get_string('note', 'local_debt'),
            get_string('changedby', 'local_debt'),
        ];
        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->sortable(true, 'timecreated', SORT_DESC);
        $this->no_sorting('note');
        $this->no_sorting('actor');
        $this->collapsible(false);

        $namefields = \core_user\fields::for_name()->get_sql('m', false, 'actor', '', false)->selects;
        $this->set_sql(
            "t.id, t.type, t.currency, t.amount, t.balance, t.note, t.paymentid, t.timecreated, t.usermodified, {$namefields}",
            '{local_debt_txn} t LEFT JOIN {user} m ON m.id = t.usermodified',
            't.userid = :userid',
            ['userid' => $userid]
        );
    }

    /**
     * Date of the change.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_timecreated($row): string {
        return userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig'));
    }

    /**
     * Type of the change.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_type($row): string {
        return $this->types[$row->type] ?? s($row->type);
    }

    /**
     * Amount of the change, negative for payments and waivers.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_amount($row): string {
        $amount = manager::format_amount((float) $row->amount, $row->currency);
        if (in_array($row->type, [manager::TXN_PAYMENT, manager::TXN_MANUALPAYMENT, manager::TXN_WAIVE], true)) {
            return '−' . $amount;
        }
        return $row->type === manager::TXN_SET ? '= ' . $amount : '+' . $amount;
    }

    /**
     * Balance after the change.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_balance($row): string {
        return manager::format_amount((float) $row->balance, $row->currency);
    }

    /**
     * Note, as plain text.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_note($row): string {
        return s((string) $row->note);
    }

    /**
     * Who made the change.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_actor($row): string {
        if (empty($row->usermodified)) {
            return get_string('system', 'local_debt');
        }
        $actor = new \stdClass();
        foreach (\core_user\fields::get_name_fields() as $field) {
            $actor->$field = $row->{'actor' . $field} ?? '';
        }
        return fullname($actor);
    }
}
