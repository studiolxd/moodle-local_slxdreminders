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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Per-course settings form: switch each reminder type on or off for one course.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_settings extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        global $OUTPUT;
        $mform = $this->_form;
        $sitewide = $this->_customdata['sitewide'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        foreach (['inactivity', 'enddate'] as $type) {
            $label = get_string('type' . $type, 'local_slxdreminders');
            $mform->addElement('advcheckbox', $type, $label, get_string('coursesend' . $type, 'local_slxdreminders'));
            if (empty($sitewide->{$type . 'enabled'})) {
                $mform->addElement(
                    'static',
                    $type . 'off',
                    '',
                    $OUTPUT->render_from_template('local_slxdreminders/sitewide_disabled', ['type' => $type])
                );
            }
        }

        $this->add_action_buttons();
    }
}
