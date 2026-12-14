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

use local_debt\manager;

/**
 * Tests for the payment reminders.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\task\send_reminders
 */
final class send_reminders_test extends \advanced_testcase {
    public function test_reminders_are_sent_once(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('notifyusers', 0, 'local_debt');
        set_config('reminddays', 3, 'local_debt');
        set_config('notifyoverdue', 1, 'local_debt');
        $generator = $this->getDataGenerator();
        $user1 = $generator->create_user();
        $user2 = $generator->create_user();
        $now = time();

        manager::create_item($user1->id, 'Soon A', 10, 'USD', $now + 2 * DAYSECS);
        manager::create_item($user1->id, 'Soon B', 10, 'USD', $now + DAYSECS);
        manager::create_item($user1->id, 'Far', 10, 'USD', $now + 10 * DAYSECS);
        manager::create_item($user2->id, 'Late', 10, 'USD', $now - 2 * DAYSECS);

        $sink = $this->redirectMessages();
        $task = new send_reminders();
        ob_start();
        $task->execute();
        $task->execute();
        ob_end_clean();
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(2, $messages);
        $byuser = [];
        foreach ($messages as $message) {
            $byuser[$message->useridto] = $message;
        }
        $this->assertStringContainsString('Soon A', $byuser[$user1->id]->fullmessage);
        $this->assertStringContainsString('Soon B', $byuser[$user1->id]->fullmessage);
        $this->assertStringNotContainsString('Far', $byuser[$user1->id]->fullmessage);
        $this->assertSame('reminder', $byuser[$user1->id]->eventtype);
        $this->assertStringContainsString('Late', $byuser[$user2->id]->fullmessage);
        $this->assertStringContainsString('overdue', $byuser[$user2->id]->subject);
    }

    public function test_nothing_is_sent_when_switched_off(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('notifyusers', 0, 'local_debt');
        set_config('reminddays', 0, 'local_debt');
        set_config('notifyoverdue', 0, 'local_debt');
        $user = $this->getDataGenerator()->create_user();
        manager::create_item($user->id, 'Soon', 10, 'USD', time() + DAYSECS);
        manager::create_item($user->id, 'Late', 10, 'USD', time() - 2 * DAYSECS);

        $sink = $this->redirectMessages();
        ob_start();
        (new send_reminders())->execute();
        ob_end_clean();
        $this->assertCount(0, $sink->get_messages());
        $sink->close();
    }
}
