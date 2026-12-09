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
use renderer_base;

/**
 * Summary of the reminders sent in a course: aggregated counts only, no list of learners.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_summary implements \renderable, \templatable {
    /** @var array Counts by type: total, learners, lastsent. */
    protected array $counts;

    /**
     * Constructor.
     *
     * @param array $counts records by type (fields total, learners and lastsent)
     */
    public function __construct(array $counts) {
        $this->counts = $counts;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $types = [];
        foreach ([manager::TYPE_INACTIVITY, manager::TYPE_ENDDATE] as $type) {
            $row = $this->counts[$type] ?? null;
            $types[] = [
                'type' => $type,
                'name' => get_string('type' . $type, 'local_slxdreminders'),
                'total' => $row ? (int) $row->total : 0,
                'learners' => $row ? (int) $row->learners : 0,
                'lastsent' => $row ? userdate($row->lastsent) : '-',
            ];
        }
        return ['types' => $types];
    }
}
