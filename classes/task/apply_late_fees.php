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

namespace local_debt\task;

use local_debt\fee;

/**
 * Charges the late fees of instalments that are still not paid some days after their due date.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class apply_late_fees extends \core\task\scheduled_task {
    #[\Override]
    public function get_name() {
        return get_string('taskapplylatefees', 'local_debt');
    }

    #[\Override]
    public function execute() {
        $count = fee::apply_late_fees();
        mtrace("Charged {$count} late fee(s).");
    }
}
