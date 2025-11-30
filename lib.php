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
 * Library methods for the local_debt plugin.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imani rad <airid73@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

//function local_debt_before_http_headers() {
//    global $USER;
//
//    if (!isloggedin() || isguestuser()) {
//        return;
//    }
//
//    $debt = (new local_debt\debt)->is_debtor($USER->id);
//    if($debt) {
//        redirect(
//            new moodle_url('/local/debt/pay.php'),
//            get_string('debtor_msg', 'local_debt'),
//            null,
//            \core\output\notification::NOTIFY_ERROR
//        );
//    }
//}