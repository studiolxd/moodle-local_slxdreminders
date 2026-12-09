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

namespace local_slxdreminders\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\database_table;
use core_privacy\local\metadata\types\subsystem_link;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_slxdreminders\manager;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(provider::class)]
/**
 * Tests for the privacy provider.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdreminders\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass First learner (reminders in both courses). */
    private \stdClass $user1;

    /** @var \stdClass Second learner (reminders in the first course). */
    private \stdClass $user2;

    /** @var \context_course First course context. */
    private \context_course $context1;

    /** @var \context_course Second course context. */
    private \context_course $context2;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $this->user1 = $gen->create_user();
        $this->user2 = $gen->create_user();
        $course1 = $gen->create_course();
        $course2 = $gen->create_course();
        $this->context1 = \context_course::instance($course1->id);
        $this->context2 = \context_course::instance($course2->id);
        $logs = [
            [$this->user1, $course1, manager::TYPE_INACTIVITY, 8, 1700000000],
            [$this->user1, $course1, manager::TYPE_ENDDATE, 7, 1700100000],
            [$this->user1, $course2, manager::TYPE_ENDDATE, 1, 1700200000],
            [$this->user2, $course1, manager::TYPE_INACTIVITY, 9, 1700300000],
        ];
        foreach ($logs as [$user, $course, $type, $threshold, $timesent]) {
            $DB->insert_record('local_slxdreminders_log', (object) [
                'userid' => $user->id,
                'courseid' => $course->id,
                'type' => $type,
                'threshold' => $threshold,
                'timesent' => $timesent,
            ]);
        }
        // Per-course settings hold no personal data.
        manager::set_course_settings($course1->id, false, true);
    }

    /**
     * The log table and the link to the messaging subsystem are described.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('local_slxdreminders'))->get_collection();
        $this->assertCount(2, $items);
        $this->assertInstanceOf(database_table::class, $items[0]);
        $this->assertSame('local_slxdreminders_log', $items[0]->get_name());
        $this->assertSame(
            ['userid', 'courseid', 'type', 'threshold', 'timesent'],
            array_keys($items[0]->get_privacy_fields())
        );
        $this->assertInstanceOf(subsystem_link::class, $items[1]);
        $this->assertSame('core_message', $items[1]->get_name());
    }

    /**
     * The contexts of a user are the courses where the user received reminders.
     */
    public function test_get_contexts_for_userid(): void {
        $contextids = provider::get_contexts_for_userid($this->user1->id)->get_contextids();
        $this->assertEqualsCanonicalizing([$this->context1->id, $this->context2->id], $contextids);

        $contextids = provider::get_contexts_for_userid($this->user2->id)->get_contextids();
        $this->assertEquals([$this->context1->id], array_values($contextids));

        $other = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($other->id)->get_contextids());
    }

    /**
     * The users of a course context are the learners who received reminders in it.
     */
    public function test_get_users_in_context(): void {
        $userlist = new userlist($this->context1, 'local_slxdreminders');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->user1->id, $this->user2->id], $userlist->get_userids());

        $userlist = new userlist(\context_system::instance(), 'local_slxdreminders');
        provider::get_users_in_context($userlist);
        $this->assertEmpty($userlist->get_userids());
    }

    /**
     * The reminders received are exported per course.
     */
    public function test_export_user_data(): void {
        $this->export_context_data_for_user($this->user1->id, $this->context1, 'local_slxdreminders');
        $path = [get_string('privacy:path', 'local_slxdreminders')];

        $writer = writer::with_context($this->context1);
        $this->assertTrue($writer->has_any_data());
        $reminders = $writer->get_data($path)->reminders;
        $this->assertCount(2, $reminders);
        $this->assertSame(get_string('typeinactivity', 'local_slxdreminders'), $reminders[0]->type);
        $this->assertEquals(8, $reminders[0]->threshold);
        $this->assertSame(\core_privacy\local\request\transform::datetime(1700000000), $reminders[0]->timesent);
        $this->assertSame(get_string('typeenddate', 'local_slxdreminders'), $reminders[1]->type);

        // Nothing is exported for a course where the user has no reminders.
        $this->export_context_data_for_user($this->user2->id, $this->context2, 'local_slxdreminders');
        $this->assertFalse(writer::with_context($this->context2)->has_any_data());
    }

    /**
     * Deleting a course context removes the log of every user in that course only.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context($this->context1);
        $this->assertEquals(0, $DB->count_records('local_slxdreminders_log', ['courseid' => $this->context1->instanceid]));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log', ['courseid' => $this->context2->instanceid]));

        // Other context levels are ignored.
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log'));
    }

    /**
     * Deleting a user's data removes it only in the approved contexts.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $contextlist = new approved_contextlist($this->user1, 'local_slxdreminders', [$this->context1->id]);
        provider::delete_data_for_user($contextlist);

        $this->assertEquals(0, $DB->count_records(
            'local_slxdreminders_log',
            ['userid' => $this->user1->id, 'courseid' => $this->context1->instanceid]
        ));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log', ['userid' => $this->user1->id]));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log', ['userid' => $this->user2->id]));
    }

    /**
     * Deleting the data of several users removes it only for those users in that context.
     */
    public function test_delete_data_for_users(): void {
        global $DB;
        $userlist = new approved_userlist($this->context1, 'local_slxdreminders', [$this->user1->id]);
        provider::delete_data_for_users($userlist);

        $this->assertEquals(0, $DB->count_records(
            'local_slxdreminders_log',
            ['userid' => $this->user1->id, 'courseid' => $this->context1->instanceid]
        ));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log', ['userid' => $this->user1->id]));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_log', ['userid' => $this->user2->id]));

        // An empty list deletes nothing.
        provider::delete_data_for_users(new approved_userlist($this->context1, 'local_slxdreminders', []));
        $this->assertEquals(2, $DB->count_records('local_slxdreminders_log'));
    }
}
