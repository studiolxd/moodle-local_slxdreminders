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

namespace local_slxdreminders\form;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the per-course settings form.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdreminders\form\course_settings
 */
#[CoversClass(course_settings::class)]
final class course_settings_test extends \advanced_testcase {
    /**
     * Submitted values are returned as data.
     */
    public function test_submit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $sitewide = (object) ['inactivityenabled' => 1, 'enddateenabled' => 1];

        course_settings::mock_submit(['id' => 5, 'inactivity' => 0, 'enddate' => 1]);
        $data = (new course_settings(null, ['sitewide' => $sitewide]))->get_data();

        $this->assertEquals(5, $data->id);
        $this->assertEquals(0, $data->inactivity);
        $this->assertEquals(1, $data->enddate);
    }

    /**
     * A warning is shown for the reminder types disabled site-wide.
     */
    public function test_sitewide_disabled_warning(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $warning = get_string('sitewidedisabled', 'local_slxdreminders');

        $form = new course_settings(null, ['sitewide' => (object) ['inactivityenabled' => 1, 'enddateenabled' => 1]]);
        $this->assertStringNotContainsString($warning, $form->render());

        $form = new course_settings(null, ['sitewide' => (object) ['inactivityenabled' => 0, 'enddateenabled' => 1]]);
        $this->assertSame(1, substr_count($form->render(), $warning));
    }
}
