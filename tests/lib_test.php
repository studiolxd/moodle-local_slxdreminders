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

use PHPUnit\Framework\Attributes\CoversFunction;

#[CoversFunction('local_slxdreminders_extend_navigation_course')]
/**
 * Tests for the callbacks in lib.php.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::local_slxdreminders_extend_navigation_course
 */
final class lib_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/slxdreminders/lib.php');
    }

    /**
     * Returns whether the link is added to the course administration for the current user.
     *
     * @param \stdClass $course
     * @return bool
     */
    private function has_link(\stdClass $course): bool {
        $navigation = new \navigation_node(['text' => 'root', 'key' => 'root']);
        local_slxdreminders_extend_navigation_course($navigation, $course, \context_course::instance($course->id));
        return (bool) $navigation->find('local_slxdreminders', \navigation_node::TYPE_SETTING);
    }

    /**
     * Only users who can manage the course reminders get the link, and never on the front page.
     */
    public function test_extend_navigation_course(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');

        $this->setUser($teacher);
        $this->assertTrue($this->has_link($course));

        $this->setUser($student);
        $this->assertFalse($this->has_link($course));

        $this->setAdminUser();
        $this->assertTrue($this->has_link($course));
        $this->assertFalse($this->has_link(get_site()));
    }
}
