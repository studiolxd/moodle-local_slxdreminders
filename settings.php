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
 * Site settings for local_slxdreminders.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_slxdreminders', new lang_string('pluginname', 'local_slxdreminders'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $plugin = 'local_slxdreminders';
        $placeholders = new lang_string('placeholders', $plugin);

        // General.
        $settings->add(new admin_setting_heading(
            "{$plugin}/general",
            new lang_string('general'),
            new lang_string('generalinfo', $plugin, (new moodle_url('/admin/tool/task/scheduledtasks.php'))->out())
        ));
        $settings->add(new admin_setting_pickroles(
            "{$plugin}/roles",
            new lang_string('roles', $plugin),
            new lang_string('roles_desc', $plugin),
            ['student']
        ));
        $settings->add(new admin_setting_configcolourpicker(
            "{$plugin}/emailcolor",
            new lang_string('emailcolor', $plugin),
            new lang_string('emailcolor_desc', $plugin),
            '#0f6cbf'
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/logretention",
            new lang_string('logretention', $plugin),
            new lang_string('logretention_desc', $plugin),
            365,
            PARAM_INT
        ));

        // Inactivity reminder.
        $settings->add(new admin_setting_heading(
            "{$plugin}/inactivity",
            new lang_string('typeinactivity', $plugin),
            new lang_string('inactivityinfo', $plugin)
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/inactivityenabled",
            new lang_string('enabled', $plugin),
            new lang_string('enabled_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/inactivitydays",
            new lang_string('inactivitydays', $plugin),
            new lang_string('inactivitydays_desc', $plugin),
            7,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/inactivityresenddays",
            new lang_string('inactivityresenddays', $plugin),
            new lang_string('inactivityresenddays_desc', $plugin),
            7,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/inactivitymax",
            new lang_string('inactivitymax', $plugin),
            new lang_string('inactivitymax_desc', $plugin),
            3,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/inactivitysubject",
            new lang_string('subject', $plugin),
            $placeholders,
            get_string('defaultinactivitysubject', $plugin),
            PARAM_TEXT,
            80
        ));
        $settings->add(new admin_setting_confightmleditor(
            "{$plugin}/inactivitybody",
            new lang_string('body', $plugin),
            $placeholders,
            get_string('defaultinactivitybody', $plugin)
        ));

        // End date reminder.
        $settings->add(new admin_setting_heading(
            "{$plugin}/enddate",
            new lang_string('typeenddate', $plugin),
            new lang_string('enddateinfo', $plugin)
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/enddateenabled",
            new lang_string('enabled', $plugin),
            new lang_string('enabled_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/enddatethresholds",
            new lang_string('enddatethresholds', $plugin),
            new lang_string('enddatethresholds_desc', $plugin),
            '7,1',
            '/^\s*\d+(\s*,\s*\d+)*\s*$/'
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/enddatesubject",
            new lang_string('subject', $plugin),
            $placeholders,
            get_string('defaultenddatesubject', $plugin),
            PARAM_TEXT,
            80
        ));
        $settings->add(new admin_setting_confightmleditor(
            "{$plugin}/enddatebody",
            new lang_string('body', $plugin),
            $placeholders,
            get_string('defaultenddatebody', $plugin)
        ));
    }
}
