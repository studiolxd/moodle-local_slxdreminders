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

namespace local_slxdreminders;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(observer::class)]
/**
 * Tests for the event observers.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdreminders\observer
 */
final class observer_test extends \advanced_testcase {
    /**
     * Creates two users with reminders logged in two courses, and settings for both courses.
     *
     * @return array [user1, user2, course1, course2]
     */
    private function create_data(): array {
        global $DB;
        $gen = $this->getDataGenerator();
        $users = [$gen->create_user(), $gen->create_user()];
        $courses = [$gen->create_course(), $gen->create_course()];
        foreach ($courses as $course) {
            manager::set_course_settings($course->id, false, true);
            foreach ($users as $user) {
                $DB->insert_record('local_slxdreminders_log', (object) [
                    'userid' => $user->id,
                    'courseid' => $course->id,
                    'type' => manager::TYPE_INACTIVITY,
                    'threshold' => 8,
                    'timesent' => time(),
                ]);
            }
        }
        return [$users[0], $users[1], $courses[0], $courses[1]];
    }

    /**
     * Deleting a course removes its log and its settings.
     */
    public function test_course_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        [, , $course1, $course2] = $this->create_data();

        delete_course($course1, false);

        $this->assertEquals(0, $DB->count_records('local_slxdreminders_log', ['courseid' => $course1->id]));
        $this->assertEquals(0, $DB->count_records('local_slxdreminders_course', ['courseid' => $course1->id]));
        $this->assertEquals(2, $DB->count_records('local_slxdreminders_log', ['courseid' => $course2->id]));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_course', ['courseid' => $course2->id]));
    }

    /**
     * Deleting a user removes the user's log only.
     */
    public function test_user_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        [$user1, $user2] = $this->create_data();

        delete_user($user1);

        $this->assertEquals(0, $DB->count_records('local_slxdreminders_log', ['userid' => $user1->id]));
        $this->assertEquals(2, $DB->count_records('local_slxdreminders_log', ['userid' => $user2->id]));
        $this->assertEquals(2, $DB->count_records('local_slxdreminders_course'));
    }
}
