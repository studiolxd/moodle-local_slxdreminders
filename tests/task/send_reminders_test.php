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

namespace local_slxdreminders\task;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the scheduled task that sends the reminders.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdreminders\task\send_reminders
 */
#[CoversClass(send_reminders::class)]
final class send_reminders_test extends \advanced_testcase {
    /**
     * The task is registered with its name.
     */
    public function test_get_name(): void {
        $task = \core\task\manager::get_scheduled_task(send_reminders::class);
        $this->assertInstanceOf(send_reminders::class, $task);
        $this->assertSame(get_string('tasksendreminders', 'local_slxdreminders'), $task->get_name());
    }

    /**
     * The task sends the reminders due and reports what it did.
     */
    public function test_execute(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => $now + 7 * DAYSECS]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');

        $sink = $this->redirectMessages();
        $this->expectOutputRegex('/enddate: user ' . $user->id . ', course ' . $course->id . '.*' .
            '1 end date reminder\(s\), 0 inactivity reminder\(s\) sent; 0 old log entries deleted/s');
        (new send_reminders())->execute();
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log', ['userid' => $user->id]));
    }
}
