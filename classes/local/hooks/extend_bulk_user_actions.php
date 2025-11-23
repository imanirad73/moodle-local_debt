<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Extend user bulk actions menu
 *
 * @package    local_debt
 * @copyright  2025 Ali Imani rad <airid73@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_debt\local\hooks;

class extend_bulk_user_actions
{
    /**
     * Add action to add Debts to users
     *
     * @param \core_user\hook\extend_bulk_user_actions $hook
     */
    public static function callback(\core_user\hook\extend_bulk_user_actions $hook): void {
        if (has_capability('moodle/site:config', \context_system::instance())) {
            $hook->add_action('local_debt_add', new \action_link(
                new \moodle_url('/local/debt/add_debt.php'),
                get_string('add_debt', 'local_debt')
            ));
        }
    }
}