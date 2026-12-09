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

/**
 * Per-course settings of the automatic reminders, with a summary of the reminders sent.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Load Moodle config. __DIR__ resolves symlinks, so the standard
// '../../config.php' breaks when this plugin dir is symlinked into
// Moodle for development. Resolve config.php via the web document root
// (the Moodle web root in both the legacy and 5.x `public/` layouts);
// fall back to the relative path for CLI / non-symlinked installs.
require_once(
    (!empty($_SERVER['DOCUMENT_ROOT'])
        && is_file(rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'))
        ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'
        : __DIR__ . '/../../config.php'
);
require_once($CFG->libdir . '/formslib.php');

use local_slxdreminders\manager;
use local_slxdreminders\output\course_summary;

$courseid = required_param('id', PARAM_INT);
if ($courseid == SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/slxdreminders:managecourse', $context);

$url = new moodle_url('/local/slxdreminders/course.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('coursesettings', 'local_slxdreminders'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$sitewide = manager::get_config();
$form = new \local_slxdreminders\form\course_settings($url, ['sitewide' => $sitewide]);
$current = manager::get_course_settings($course->id);
$form->set_data(['id' => $course->id, 'inactivity' => $current->inactivity, 'enddate' => $current->enddate]);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
} else if ($data = $form->get_data()) {
    manager::set_course_settings($course->id, !empty($data->inactivity), !empty($data->enddate));
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// Aggregated counts only: no list of learners is shown.
$counts = $DB->get_records_sql(
    "SELECT type, COUNT(1) AS total, COUNT(DISTINCT userid) AS learners, MAX(timesent) AS lastsent
       FROM {local_slxdreminders_log}
      WHERE courseid = :courseid
   GROUP BY type",
    ['courseid' => $course->id]
);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coursesettings', 'local_slxdreminders'));
echo $OUTPUT->render_from_template('local_slxdreminders/course_intro', []);
$form->display();
echo $OUTPUT->heading(get_string('summary', 'local_slxdreminders'), 3);
echo $OUTPUT->render(new course_summary($counts));
echo $OUTPUT->footer();
