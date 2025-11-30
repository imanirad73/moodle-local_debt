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
 * Contains debt functions.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imani rad <airid73@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_debt;

defined('MOODLE_INTERNAL') || die();

class debt
{
    /**
     * @var float The debt amount
     */
    private $amount;

    /**
     * @var string Type of debt update
     */
    private $type;

    /**
     * Initializing debt parameters
     *
     * @param string $amount The debt amount
     * @param string $type Type of debt update.
     */
    public function create_debt(string $amount, string $type): void
    {
        $this->amount = (float)$amount;
        $this->type = $type;
    }

    /**
     * Updates user debt if needed
     *
     * @param int $userid The id of user
     * @return bool True/False
     */
    public function update(int $userid): bool
    {
        global $DB;
        try {
            $has_debt = $DB->get_record('local_debt', array('userid' => $userid));
            if($has_debt) {
                if($this->type === 'replace') {
                    $has_debt->amount = number_format($this->amount,2,'.','');
                    $DB->update_record('local_debt', $has_debt);
                } else if($this->type === 'plus') {
                    $has_debt->amount = number_format(($this->amount + (float)$has_debt->amount),2,'.','');
                    $DB->update_record('local_debt', $has_debt);
                }
            } else {
                $data = new \stdClass();
                $data->userid = $userid;
                $data->amount = number_format($this->amount,2,'.','');
                $DB->insert_record('local_debt', $data);
            }
        } catch (\Exception $e) {
            debugging('Exception while trying to process debt: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
        return true;
    }

    /**
     * Gets debt status of one user
     *
     * @param int $userid The id of user
     * @return bool True/False
     */
    public function is_debtor(int $userid): bool
    {
        global $DB;
        $has_debt = $DB->get_record('local_debt', array('userid' => $userid));
        if($has_debt) {
            return true;
        } else {
            return false;
        }
    }
}