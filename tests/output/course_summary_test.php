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

namespace local_slxdreminders\output;

use local_slxdreminders\manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the summary of the reminders sent in a course and the page templates.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdreminders\output\course_summary
 */
#[CoversClass(course_summary::class)]
final class course_summary_test extends \advanced_testcase {
    /**
     * Renderer used by the tests.
     *
     * @return \renderer_base
     */
    protected function renderer(): \renderer_base {
        global $PAGE;
        return $PAGE->get_renderer('core');
    }

    /**
     * One row per reminder type, with zeros for the types not sent yet.
     */
    public function test_export_and_render(): void {
        $this->resetAfterTest();
        $time = make_timestamp(2026, 10, 1, 9, 0);
        $summary = new course_summary([
            manager::TYPE_INACTIVITY => (object) ['type' => manager::TYPE_INACTIVITY, 'total' => '4', 'learners' => '3',
                'lastsent' => $time],
        ]);
        $data = $summary->export_for_template($this->renderer());
        $this->assertCount(2, $data['types']);
        $this->assertSame(manager::TYPE_INACTIVITY, $data['types'][0]['type']);
        $this->assertSame(4, $data['types'][0]['total']);
        $this->assertSame(3, $data['types'][0]['learners']);
        $this->assertSame(userdate($time), $data['types'][0]['lastsent']);
        $this->assertSame(0, $data['types'][1]['total']);
        $this->assertSame('-', $data['types'][1]['lastsent']);

        $html = $this->renderer()->render($summary);
        $this->assertStringContainsString('<table class="generaltable table table-hover">', $html);
        $this->assertStringContainsString(get_string('typeinactivity', 'local_slxdreminders'), $html);
        $this->assertStringContainsString(get_string('learnersreached', 'local_slxdreminders'), $html);
        $this->assertStringContainsString('<td class="cell">4</td>', $html);
    }

    /**
     * Introduction of the page and warning of the form.
     */
    public function test_page_templates(): void {
        $html = $this->renderer()->render_from_template('local_slxdreminders/course_intro', []);
        $this->assertStringContainsString('<p>' . get_string('coursesettings_desc', 'local_slxdreminders') . '</p>', $html);
        $html = $this->renderer()->render_from_template('local_slxdreminders/sitewide_disabled', ['type' => 'enddate']);
        $this->assertStringContainsString('<span class="text-warning">' .
            get_string('sitewidedisabled', 'local_slxdreminders') . '</span>', $html);
    }
}
