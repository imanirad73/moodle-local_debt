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

use core\message\message;
use local_debt\manager;

/**
 * Reminds users of instalments that fall due soon, and tells them when one is overdue.
 *
 * Each item is reminded at most once before its due date and once after it. A user gets one message for all their
 * items of the same kind.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_reminders extends \core\task\scheduled_task {
    /** @var int Not reminded yet. */
    public const REMINDED_NONE = 0;

    /** @var int Reminded before the due date. */
    public const REMINDED_BEFORE = 1;

    /** @var int Told that the item is overdue. */
    public const REMINDED_OVERDUE = 2;

    #[\Override]
    public function get_name() {
        return get_string('tasksendreminders', 'local_debt');
    }

    #[\Override]
    public function execute() {
        global $DB;
        $now = time();

        $days = max(0, (int) get_config('local_debt', 'reminddays'));
        if ($days > 0) {
            $select = 'status = :status AND reminded = :reminded AND duedate <= :until AND duedate > :overdue';
            $items = $DB->get_records_select('local_debt_item', $select, [
                'status' => manager::STATUS_OPEN,
                'reminded' => self::REMINDED_NONE,
                'until' => $now + $days * DAYSECS,
                'overdue' => $now - DAYSECS,
            ], 'userid, duedate, id');
            $count = $this->send($items, 'upcoming', self::REMINDED_BEFORE);
            mtrace("Reminded {$count} user(s) of instalments falling due.");
        }

        if (get_config('local_debt', 'notifyoverdue')) {
            $select = 'status = :status AND reminded < :reminded AND duedate <= :overdue';
            $items = $DB->get_records_select('local_debt_item', $select, [
                'status' => manager::STATUS_OPEN,
                'reminded' => self::REMINDED_OVERDUE,
                'overdue' => $now - DAYSECS,
            ], 'userid, duedate, id');
            $count = $this->send($items, 'overdue', self::REMINDED_OVERDUE);
            mtrace("Told {$count} user(s) about overdue instalments.");
        }
    }

    /**
     * Sends one message per user and marks the items as reminded.
     *
     * @param \stdClass[] $items Sorted by user.
     * @param string $kind upcoming or overdue
     * @param int $reminded Value stored in the items.
     * @return int Number of users messaged.
     */
    private function send(array $items, string $kind, int $reminded): int {
        global $DB;
        $byuser = [];
        foreach ($items as $item) {
            $byuser[$item->userid][] = $item;
        }
        $count = 0;
        foreach ($byuser as $userid => $useritems) {
            $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0]);
            if ($user && !isguestuser($user)) {
                $this->send_message($user, $useritems, $kind);
                $count++;
            }
            [$insql, $params] = $DB->get_in_or_equal(array_column($useritems, 'id'));
            $DB->set_field_select('local_debt_item', 'reminded', $reminded, "id {$insql}", $params);
        }
        return $count;
    }

    /**
     * Sends the message about some items to a user.
     *
     * @param \stdClass $user
     * @param \stdClass[] $items
     * @param string $kind upcoming or overdue
     */
    private function send_message(\stdClass $user, array $items, string $kind): void {
        $cleanup = force_current_language($user->lang);
        $lines = [];
        foreach ($items as $item) {
            $lines[] = get_string('reminderline', 'local_debt', (object) [
                'title' => format_string($item->title),
                'amount' => manager::format_amount(manager::get_remaining($item), $item->currency),
                'date' => userdate($item->duedate, get_string('strftimedate', 'langconfig'), $user->timezone),
            ]);
        }
        $a = (object) [
            'site' => format_string(get_site()->fullname),
            'items' => implode("\n", $lines),
            'count' => count($items),
        ];
        $url = new \moodle_url('/local/debt/pay.php');

        $message = new message();
        $message->component = 'local_debt';
        $message->name = 'reminder';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string('reminder' . $kind . 'subject', 'local_debt', $a);
        $message->fullmessage = get_string('reminder' . $kind . 'body', 'local_debt', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = get_string('reminder' . $kind . 'subject', 'local_debt', $a);
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = get_string('viewbalance', 'local_debt');
        force_current_language($cleanup);
        message_send($message);
    }
}
