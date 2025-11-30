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
 * Restrict user access if is debtor
 *
 * @package    local_debt
 * @copyright  2025 Ali Imani rad <airid73@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_debt\local\hooks;

use moodle_url;

class access_guard
{
    /**
     * Add action to add Debts to users
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function callback(\core\hook\output\before_http_headers $hook): void {
        global $USER, $PAGE;

        if (!isloggedin() || isguestuser()) {
            return;
        }

        if (!$PAGE->context) {
            return;
        }

        $contextlevel = $PAGE->context->contextlevel;

        if ($contextlevel == CONTEXT_COURSE || $contextlevel == CONTEXT_MODULE) {

            if ($contextlevel === CONTEXT_COURSE &&
                $PAGE->context->instanceid == SITEID) {
                return;
            }

            if ($contextlevel === CONTEXT_MODULE) {
                $courseid = $PAGE->context->get_course_context(false)->instanceid;
                if ($courseid == SITEID) {
                    return;
                }
            }

            $debt = (new \local_debt\debt())->is_debtor($USER->id);
            if ($debt) {
                redirect(
                    new \moodle_url('/local/debt/pay.php'),
                    get_string('debtor_msg', 'local_debt'),
                    null,
                    \core\output\notification::NOTIFY_ERROR
                );
            }
        }

    }
}