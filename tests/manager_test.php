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

#[CoversClass(manager::class)]
/**
 * Tests for the reminder manager.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdreminders\manager
 */
final class manager_test extends \advanced_testcase {
    /**
     * Adds an entry to the log of reminders sent.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $type
     * @param int $threshold
     * @param int $timesent
     */
    private function add_log(int $userid, int $courseid, string $type, int $threshold, int $timesent): void {
        global $DB;
        $DB->insert_record('local_slxdreminders_log', (object) [
            'userid' => $userid,
            'courseid' => $courseid,
            'type' => $type,
            'threshold' => $threshold,
            'timesent' => $timesent,
        ]);
    }

    /**
     * Runs the manager with the messages redirected to a sink.
     *
     * @param int $now Timestamp used as "now".
     * @return array [stats, messages]
     */
    private function run_reminders(int $now): array {
        $sink = $this->redirectMessages();
        $stats = (new manager($now))->run();
        $messages = $sink->get_messages();
        $sink->close();
        return [$stats, $messages];
    }

    /**
     * Thresholds are parsed, de-duplicated and sorted.
     */
    public function test_parse_thresholds(): void {
        $this->assertSame([1, 7], manager::parse_thresholds(' 7, 1,7 ,x,0'));
        $this->assertSame([3, 14], manager::parse_thresholds('14;3'));
        $this->assertSame([], manager::parse_thresholds(''));
    }

    /**
     * Placeholder values are escaped in HTML.
     */
    public function test_replace_placeholders(): void {
        $values = ['{firstname}' => 'A<b>', '{coursename}' => 'C&D'];
        $this->assertSame('<p>A&lt;b&gt; C&amp;D</p>', manager::replace_placeholders(
            '<p>{firstname} {coursename}</p>',
            $values,
            true
        ));
        $this->assertSame('A<b> C&D', manager::replace_placeholders('{firstname} {coursename}', $values, false));
    }

    /**
     * The configuration falls back to the defaults for unset values.
     */
    public function test_get_config(): void {
        $this->resetAfterTest();
        set_config('inactivitydays', 10, 'local_slxdreminders');
        unset_config('logretention', 'local_slxdreminders');

        $config = manager::get_config();
        $this->assertEquals(10, $config->inactivitydays);
        $this->assertEquals(365, $config->logretention);
        $this->assertEquals('7,1', $config->enddatethresholds);
    }

    /**
     * Per-course settings default to enabled and are created or updated.
     */
    public function test_course_settings(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();

        $this->assertEquals((object) ['inactivity' => 1, 'enddate' => 1], manager::get_course_settings($course->id));

        manager::set_course_settings($course->id, false, true);
        $this->assertEquals((object) ['inactivity' => 0, 'enddate' => 1], manager::get_course_settings($course->id));

        manager::set_course_settings($course->id, true, false);
        $this->assertEquals((object) ['inactivity' => 1, 'enddate' => 0], manager::get_course_settings($course->id));
        $this->assertEquals(1, $DB->count_records('local_slxdreminders_course', ['courseid' => $course->id]));
    }

    /**
     * The end of the training is the course end or the enrolment end, whichever comes first.
     */
    public function test_get_end_time(): void {
        $course = (object) ['enddate' => 2000];
        $this->assertSame(2000, manager::get_end_time($course, (object) ['unlimited' => 1, 'maxtimeend' => 0]));
        $this->assertSame(1500, manager::get_end_time($course, (object) ['unlimited' => 0, 'maxtimeend' => 1500]));
        $this->assertSame(2000, manager::get_end_time($course, (object) ['unlimited' => 0, 'maxtimeend' => 2500]));
        // An enrolment without end (unlimited) wins over a limited one.
        $this->assertSame(2000, manager::get_end_time($course, (object) ['unlimited' => 1, 'maxtimeend' => 1500]));

        $nodate = (object) ['enddate' => 0];
        $this->assertSame(0, manager::get_end_time($nodate, (object) ['unlimited' => 1, 'maxtimeend' => 0]));
        $this->assertSame(1500, manager::get_end_time($nodate, (object) ['unlimited' => 0, 'maxtimeend' => 1500]));
    }

    /**
     * Templates use the configured text, or the default text when empty.
     */
    public function test_get_template(): void {
        $this->resetAfterTest();
        set_config('inactivitysubject', '', 'local_slxdreminders');
        set_config('inactivitybody', '<p> </p>', 'local_slxdreminders');
        set_config('enddatesubject', 'Ends on {enddate}', 'local_slxdreminders');

        $manager = new manager();
        $this->assertSame(
            get_string('defaultinactivitysubject', 'local_slxdreminders'),
            $manager->get_template(manager::TYPE_INACTIVITY, 'subject')
        );
        $this->assertSame(
            get_string('defaultinactivitybody', 'local_slxdreminders'),
            $manager->get_template(manager::TYPE_INACTIVITY, 'body')
        );
        $this->assertSame('Ends on {enddate}', $manager->get_template(manager::TYPE_ENDDATE, 'subject'));
    }

    /**
     * The message is built from the templates, with the values escaped in HTML only.
     */
    public function test_build_message(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $user = $gen->create_user(['lastname' => 'Pérez']);
        $user->firstname = 'Ana<b>';
        $course = $gen->create_course(['fullname' => 'Course & Co']);
        $courseurl = (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false);

        $message = (new manager())->build_message(manager::TYPE_INACTIVITY, $user, $course, 9, 0, 40.0);

        $this->assertSame('local_slxdreminders', $message->component);
        $this->assertSame(manager::TYPE_INACTIVITY, $message->name);
        $this->assertSame(1, $message->notification);
        $this->assertEquals($course->id, $message->courseid);
        $this->assertEquals($user->id, $message->userto->id);
        $this->assertEquals(\core_user::NOREPLY_USER, $message->userfrom->id);
        $this->assertSame('We are waiting for you in the course "Course & Co"', $message->subject);
        $this->assertSame($courseurl, $message->contexturl);
        $this->assertSame('Course & Co', $message->contexturlname);

        // HTML version: escaped values, layout, button and footer.
        $this->assertStringContainsString('Ana&lt;b&gt;', $message->fullmessagehtml);
        $this->assertStringNotContainsString('Ana<b>', $message->fullmessagehtml);
        $this->assertStringContainsString('Course &amp; Co', $message->fullmessagehtml);
        $this->assertStringContainsString('9 days', $message->fullmessagehtml);
        $this->assertStringContainsString('40 %', $message->fullmessagehtml);
        $this->assertStringContainsString('href="' . $courseurl . '"', $message->fullmessagehtml);
        $this->assertStringContainsString('#0f6cbf', $message->fullmessagehtml);
        $this->assertStringContainsString('/message/notificationpreferences.php', $message->fullmessagehtml);

        // Plain text version: no HTML tags, link to the course.
        $this->assertSame(FORMAT_PLAIN, $message->fullmessageformat);
        $this->assertStringNotContainsString('<p>', $message->fullmessage);
        $this->assertStringContainsString('Go to the course: ' . $courseurl, $message->fullmessage);
        $this->assertStringContainsString('Ana<b>', $message->fullmessage);
        $this->assertStringContainsString('notification preferences', $message->fullmessage);
        $this->assertStringEndsWith("\n", $message->fullmessage);
        $this->assertStringEndsNotWith("\n\n", $message->fullmessage);
    }

    /**
     * The end date reminder shows the end date, the missing progress and the configured colour.
     */
    public function test_build_message_enddate(): void {
        $this->resetAfterTest();
        set_config('emailcolor', '#123456', 'local_slxdreminders');
        $gen = $this->getDataGenerator();
        $user = $gen->create_user();
        $course = $gen->create_course();
        $endtime = make_timestamp(2026, 11, 30, 12);

        $message = (new manager())->build_message(manager::TYPE_ENDDATE, $user, $course, 1, $endtime, null);

        $enddate = userdate($endtime, get_string('strftimedate', 'langconfig'), \core_date::get_user_timezone($user));
        $this->assertSame(manager::TYPE_ENDDATE, $message->name);
        $this->assertStringContainsString($enddate, $message->subject);
        $this->assertStringContainsString('1 day', $message->fullmessagehtml);
        $this->assertStringContainsString(get_string('noprogress', 'local_slxdreminders'), $message->fullmessagehtml);
        $this->assertStringContainsString('#123456', $message->fullmessagehtml);
    }

    /**
     * An invalid colour setting cannot inject CSS in the e-mail.
     */
    public function test_build_message_invalid_colour(): void {
        $this->resetAfterTest();
        set_config('emailcolor', 'red;background:url(x)', 'local_slxdreminders');
        $gen = $this->getDataGenerator();

        $message = (new manager())->build_message(
            manager::TYPE_INACTIVITY,
            $gen->create_user(),
            $gen->create_course(),
            8,
            0,
            null
        );

        $this->assertStringNotContainsString('url(x)', $message->fullmessagehtml);
        $this->assertStringContainsString('#0f6cbf', $message->fullmessagehtml);
    }

    /**
     * Only active learners of visible, started, unfinished, uncompleted courses are candidates.
     */
    public function test_get_candidates(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $now = time();

        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => 0]);
        $future = $gen->create_course(['startdate' => $now + DAYSECS, 'enddate' => 0]);
        $ended = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => $now - DAYSECS]);

        $student = $gen->create_user();
        $gen->enrol_user($student->id, $course->id, 'student', 'manual', $now - 10 * DAYSECS);
        $gen->enrol_user($student->id, $future->id, 'student');
        $gen->enrol_user($student->id, $ended->id, 'student');

        $teacher = $gen->create_user();
        $gen->enrol_user($teacher->id, $course->id, 'editingteacher');

        $completed = $gen->create_user();
        $gen->enrol_user($completed->id, $course->id, 'student');
        $DB->insert_record('course_completions', (object) [
            'userid' => $completed->id,
            'course' => $course->id,
            'timeenrolled' => $now - 10 * DAYSECS,
            'timecompleted' => $now - DAYSECS,
            'reaggregate' => 0,
        ]);

        $expired = $gen->create_user();
        $gen->enrol_user($expired->id, $course->id, 'student', 'manual', $now - 20 * DAYSECS, $now - DAYSECS);
        $notstarted = $gen->create_user();
        $gen->enrol_user($notstarted->id, $course->id, 'student', 'manual', $now + DAYSECS);
        $suspendedenrol = $gen->create_user();
        $gen->enrol_user($suspendedenrol->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        foreach ([['suspended' => 1], ['auth' => 'nologin'], ['confirmed' => 0]] as $record) {
            $gen->enrol_user($gen->create_user($record)->id, $course->id, 'student');
        }
        $noemail = $gen->create_user();
        $gen->enrol_user($noemail->id, $course->id, 'student');
        $DB->set_field('user', 'email', '', ['id' => $noemail->id]);

        $candidates = (new manager($now))->get_candidates();
        $this->assertSame(["{$student->id}-{$course->id}"], array_keys($candidates));
        $candidate = reset($candidates);
        $this->assertEquals(1, $candidate->unlimited);
        $this->assertEquals(0, $candidate->lastaccess);

        // Restricted to some courses.
        $this->assertCount(1, (new manager($now, false, [$course->id]))->get_candidates());
        $this->assertCount(0, (new manager($now, false, [$future->id]))->get_candidates());
        $this->assertCount(0, (new manager($now, false, []))->get_candidates());

        // Other recipient roles.
        $teacherrole = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        set_config('roles', $teacherrole, 'local_slxdreminders');
        $this->assertSame(["{$teacher->id}-{$course->id}"], array_keys((new manager($now))->get_candidates()));
    }

    /**
     * End date and inactivity reminders are sent once, and filtered by course state and user state.
     */
    public function test_run(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $now = time();

        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => $now + 7 * DAYSECS]);
        $nodate = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => 0]);
        $hidden = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => 0, 'visible' => 0]);
        $active = $gen->create_user();
        $inactive = $gen->create_user();
        $suspended = $gen->create_user(['suspended' => 1]);
        foreach ([$active, $inactive, $suspended] as $user) {
            $gen->enrol_user($user->id, $course->id, 'student', 'manual', $now - 20 * DAYSECS);
        }
        $gen->enrol_user($inactive->id, $nodate->id, 'student', 'manual', $now - 20 * DAYSECS);
        $gen->enrol_user($inactive->id, $hidden->id, 'student', 'manual', $now - 20 * DAYSECS);
        $gen->create_user_course_lastaccess($active, $course, $now - DAYSECS);
        $gen->create_user_course_lastaccess($inactive, $nodate, $now - 8 * DAYSECS);
        $gen->create_user_course_lastaccess($inactive, $hidden, $now - 8 * DAYSECS);

        [$stats, $messages] = $this->run_reminders($now);

        $this->assertSame(2, $stats['enddate']);
        $this->assertSame(1, $stats['inactivity']);
        $this->assertCount(3, $messages);
        $this->assertEquals(0, $DB->count_records('local_slxdreminders_log', ['userid' => $suspended->id]));
        $this->assertEquals(0, $DB->count_records('local_slxdreminders_log', ['courseid' => $hidden->id]));
        $this->assertEquals(1, $DB->count_records(
            'local_slxdreminders_log',
            ['userid' => $inactive->id, 'courseid' => $nodate->id, 'type' => manager::TYPE_INACTIVITY, 'threshold' => 8]
        ));

        // A second run on the same day sends nothing.
        [$stats, $messages] = $this->run_reminders($now + 60);
        $this->assertSame(0, $stats['enddate'] + $stats['inactivity']);
        $this->assertCount(0, $messages);
    }

    /**
     * Inactivity reminders are repeated after the configured days, up to the maximum.
     */
    public function test_run_inactivity_resend_and_maximum(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('inactivityresenddays', 7, 'local_slxdreminders');
        set_config('inactivitymax', 2, 'local_slxdreminders');
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course(['startdate' => $now - 60 * DAYSECS, 'enddate' => 0]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');
        $gen->create_user_course_lastaccess($user, $course, $now - 10 * DAYSECS);

        $this->assertSame(1, $this->run_reminders($now)[0]['inactivity']);
        $this->assertSame(0, $this->run_reminders($now + DAYSECS)[0]['inactivity']);
        $this->assertSame(1, $this->run_reminders($now + 7 * DAYSECS)[0]['inactivity']);
        $this->assertSame(0, $this->run_reminders($now + 14 * DAYSECS)[0]['inactivity']);

        $thresholds = $DB->get_fieldset_select(
            'local_slxdreminders_log',
            'threshold',
            'userid = ? ORDER BY timesent',
            [$user->id]
        );
        $this->assertEquals([10, 17], $thresholds);
    }

    /**
     * The end date reminder has priority and the inactivity one is postponed to the next day.
     */
    public function test_run_one_reminder_per_day(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => $now + 7 * DAYSECS]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');
        $gen->create_user_course_lastaccess($user, $course, $now - 10 * DAYSECS);

        [$stats, $messages] = $this->run_reminders($now);
        $this->assertSame(['enddate' => 1, 'inactivity' => 0], array_intersect_key($stats, ['enddate' => 0, 'inactivity' => 0]));
        $this->assertSame(manager::TYPE_ENDDATE, $messages[0]->eventtype);

        [$stats, $messages] = $this->run_reminders($now + 21 * HOURSECS);
        $this->assertSame(['enddate' => 0, 'inactivity' => 1], array_intersect_key($stats, ['enddate' => 0, 'inactivity' => 0]));
        $this->assertSame(manager::TYPE_INACTIVITY, $messages[0]->eventtype);
    }

    /**
     * Only the smallest threshold reached is sent, and extending the end date re-arms the reminders.
     */
    public function test_run_enddate_thresholds(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('inactivityenabled', 0, 'local_slxdreminders');
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => $now + DAYSECS]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');

        // Enrolled late: both thresholds (7 and 1) are reached, only the 1-day reminder is sent.
        [$stats, $messages] = $this->run_reminders($now);
        $this->assertSame(1, $stats['enddate']);
        $this->assertCount(1, $messages);
        $this->assertSame(0, $this->run_reminders($now + 2 * HOURSECS)[0]['enddate']);

        // The end date is extended by 20 days: the reminders are re-armed for the new date.
        $newend = $now + 21 * DAYSECS;
        $DB->set_field('course', 'enddate', $newend, ['id' => $course->id]);
        $this->assertSame(1, $this->run_reminders($newend - 7 * DAYSECS)[0]['enddate']);
        $this->assertSame(1, $this->run_reminders($newend - DAYSECS)[0]['enddate']);

        $thresholds = $DB->get_fieldset_select(
            'local_slxdreminders_log',
            'threshold',
            'userid = ? ORDER BY timesent',
            [$user->id]
        );
        $this->assertEquals([1, 7, 1], $thresholds);
    }

    /**
     * The end of the enrolment triggers the end date reminder when the course has no end date.
     */
    public function test_run_enddate_enrolment_end(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => 0]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student', 'manual', $now - DAYSECS, $now + 7 * DAYSECS);

        $this->assertSame(1, $this->run_reminders($now)[0]['enddate']);
        $this->assertEquals(7, $DB->get_field('local_slxdreminders_log', 'threshold', ['userid' => $user->id]));
    }

    /**
     * Nothing is sent when the reminders are disabled site-wide or for the course.
     */
    public function test_run_disabled(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course(['startdate' => $now - 30 * DAYSECS, 'enddate' => $now + 7 * DAYSECS]);
        $user = $gen->create_user();
        $gen->enrol_user($user->id, $course->id, 'student');
        $gen->create_user_course_lastaccess($user, $course, $now - 10 * DAYSECS);

        manager::set_course_settings($course->id, false, false);
        [$stats, $messages] = $this->run_reminders($now);
        $this->assertSame(0, $stats['enddate'] + $stats['inactivity']);
        $this->assertCount(0, $messages);

        manager::set_course_settings($course->id, true, true);
        set_config('inactivityenabled', 0, 'local_slxdreminders');
        set_config('enddateenabled', 0, 'local_slxdreminders');
        [$stats, $messages] = $this->run_reminders($now);
        $this->assertSame(0, $stats['enddate'] + $stats['inactivity']);
        $this->assertCount(0, $messages);

        // Only the end date reminder enabled site-wide.
        set_config('enddateenabled', 1, 'local_slxdreminders');
        [$stats] = $this->run_reminders($now);
        $this->assertSame(['enddate' => 1, 'inactivity' => 0], array_intersect_key($stats, ['enddate' => 0, 'inactivity' => 0]));
    }

    /**
     * Learners with every activity completed or with an invalid e-mail address get no reminder.
     */
    public function test_run_skips_completed_progress_and_invalid_email(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $now = time();
        $course = $gen->create_course([
            'startdate' => $now - 30 * DAYSECS,
            'enddate' => $now + 7 * DAYSECS,
            'enablecompletion' => COMPLETION_ENABLED,
        ]);
        $page = $gen->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $done = $gen->create_user();
        $pending = $gen->create_user();
        $bademail = $gen->create_user(['email' => 'not-an-email']);
        foreach ([$done, $pending, $bademail] as $user) {
            $gen->enrol_user($user->id, $course->id, 'student');
        }
        $cm = get_fast_modinfo($course)->get_cm($page->cmid);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $done->id);

        // The scheduled task runs as the admin user (cron), who can see every activity.
        $this->setAdminUser();

        [$stats, $messages] = $this->run_reminders($now);

        $this->assertSame(1, $stats['enddate']);
        $this->assertCount(1, $messages);
        $this->assertEquals($pending->id, $messages[0]->useridto);
        $this->assertStringContainsString('0 %', $messages[0]->fullmessagehtml);
        $this->assertEquals(0, $DB->count_records_select(
            'local_slxdreminders_log',
            'userid <> ?',
            [$pending->id]
        ));
    }

    /**
     * Log entries older than the retention period are deleted.
     */
    public function test_purge_log(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $user = $gen->create_user();
        $course = $gen->create_course();
        $now = time();
        $this->add_log($user->id, $course->id, manager::TYPE_INACTIVITY, 8, $now - 31 * DAYSECS);
        $this->add_log($user->id, $course->id, manager::TYPE_ENDDATE, 7, $now - 29 * DAYSECS);

        set_config('logretention', 0, 'local_slxdreminders');
        $this->assertSame(0, (new manager($now))->purge_log());
        $this->assertEquals(2, $DB->count_records('local_slxdreminders_log'));

        set_config('logretention', 30, 'local_slxdreminders');
        $this->assertSame(1, (new manager($now))->purge_log());
        $this->assertEquals(
            [manager::TYPE_ENDDATE],
            $DB->get_fieldset_select('local_slxdreminders_log', 'type', '1 = 1')
        );
    }
}
