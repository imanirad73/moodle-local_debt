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

/**
 * Hook callbacks for local_debt.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Adds "Charge users" and "Give a discount" to the bulk user actions.
     *
     * @param \core_user\hook\extend_bulk_user_actions $hook
     */
    public static function extend_bulk_user_actions(\core_user\hook\extend_bulk_user_actions $hook): void {
        if (has_capability('local/debt:manage', \context_system::instance())) {
            $hook->add_action('local_debt_charge', new \action_link(
                new \moodle_url('/local/debt/charge.php'),
                get_string('chargeusers', 'local_debt')
            ), get_string('pluginname', 'local_debt'));
            $hook->add_action('local_debt_discount', new \action_link(
                new \moodle_url('/local/debt/discount.php'),
                get_string('givediscount', 'local_debt')
            ), get_string('pluginname', 'local_debt'));
        }
    }

    /**
     * Keeps users with an outstanding balance away from pages that are not allowed.
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        local\access::before_http_headers($PAGE);
    }
}
