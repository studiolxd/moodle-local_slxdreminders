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
 * Upgrade steps for local_slxdreminders.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * @param int $oldversion Version installed before this upgrade.
 * @return bool
 */
function xmldb_local_slxdreminders_upgrade($oldversion) {
    if ($oldversion < 2026121000) {
        // Subjects and bodies used to be saved with the default text of the site's language, so every learner got it
        // in that language. Empty them where they still hold a default text: an empty one is the default text in the
        // learner's own language.
        $stringmanager = get_string_manager();
        $languages = array_keys($stringmanager->get_list_of_translations(true));
        foreach (['inactivity', 'enddate'] as $type) {
            foreach (['subject', 'body'] as $part) {
                $value = trim((string) get_config('local_slxdreminders', $type . $part));
                if ($value === '') {
                    continue;
                }
                foreach ($languages as $lang) {
                    $default = $stringmanager->get_string("default{$type}{$part}", 'local_slxdreminders', null, $lang);
                    if ($value === trim($default)) {
                        set_config($type . $part, '', 'local_slxdreminders');
                        break;
                    }
                }
            }
        }
        upgrade_plugin_savepoint(true, 2026121000, 'local', 'slxdreminders');
    }

    return true;
}
