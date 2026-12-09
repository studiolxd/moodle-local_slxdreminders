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

use local_slxdreminders\manager;

/**
 * Daily task that sends the automatic reminders (end date and inactivity) to learners.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_reminders extends \core\task\scheduled_task {
    /**
     * Name shown in the scheduled tasks admin page.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('tasksendreminders', 'local_slxdreminders');
    }

    /**
     * Runs the reminders.
     */
    public function execute(): void {
        $stats = (new manager(null, true))->run();
        mtrace("local_slxdreminders: {$stats['enddate']} end date reminder(s), {$stats['inactivity']} inactivity " .
            "reminder(s) sent; {$stats['purged']} old log entries deleted.");
    }
}
