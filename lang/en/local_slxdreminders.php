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
 * English strings for local_slxdreminders.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['body'] = 'Message body';
$string['coursesendenddate'] = 'Send reminders when the end date is approaching';
$string['coursesendinactivity'] = 'Send reminders to inactive learners';
$string['coursesettings'] = 'Automatic reminders';
$string['coursesettings_desc'] = 'This course sends automatic e-mails to learners according to the site-wide settings. Here you can switch off each reminder type for this course only.';
$string['defaultenddatebody'] = '<p>Hello {firstname},</p>
<p>This is a reminder that the course <strong>{coursename}</strong> ends on <strong>{enddate}</strong> (time left: {daystext}).</p>
<p>Your current progress is: <strong>{progress}</strong>. You still have time to complete it.</p>
<p>If you have any questions, please check the help section of the platform.</p>';
$string['defaultenddatesubject'] = 'The course "{coursename}" ends on {enddate}';
$string['defaultinactivitybody'] = '<p>Hello {firstname},</p>
<p>You have not accessed the course <strong>{coursename}</strong> for {daystext}.</p>
<p>Your current progress is: <strong>{progress}</strong>. You can pick up right where you left off, at your own pace and whenever suits you best.</p>';
$string['defaultinactivitysubject'] = 'We are waiting for you in the course "{coursename}"';
$string['emailbutton'] = 'Go to the course';
$string['emailcolor'] = 'E-mail colour';
$string['emailcolor_desc'] = 'Brand colour of the header, title and button of the e-mails.';
$string['emailfooter'] = 'You are receiving this message because you have an active enrolment in "{$a->coursename}" on {$a->sitename}. This is an automatic notice: please do not reply to this e-mail.';
$string['emailfooterpreferences'] = 'You can switch these notices off in your <a href="{$a}">notification preferences</a>.';
$string['emailheadingenddate'] = 'Your course is about to end';
$string['emailheadinginactivity'] = 'We miss you';
$string['enabled'] = 'Enabled';
$string['enabled_desc'] = 'Send this reminder type in the whole site. It can also be switched off for a single course in the course administration.';
$string['enddateinfo'] = 'Reminder to learners who have not completed the course when its end is approaching: the course end date or the end of the learner\'s enrolment, whichever comes first. It is sent once per threshold.';
$string['enddatethresholds'] = 'Days before the end';
$string['enddatethresholds_desc'] = 'Comma-separated list of days before the end when the reminder is sent. For example, "7,1" sends one reminder a week before and another one the day before.';
$string['generalinfo'] = 'Reminders are sent by a daily scheduled task (by default at 9:00). The time can be changed in <a href="{$a}">Scheduled tasks</a>. Only learners with an active enrolment, an active account and an e-mail address, in visible, started, unfinished courses they have not completed yet, receive reminders. Each learner can switch them off in their notification preferences.';
$string['inactivitydays'] = 'Days without access';
$string['inactivitydays_desc'] = 'Learners who have not accessed the course for this number of days are notified. If they never accessed it, days are counted from the start of the enrolment.';
$string['inactivityinfo'] = 'Reminder to learners who have not accessed a course they have not completed for a while.';
$string['inactivitymax'] = 'Maximum reminders per course';
$string['inactivitymax_desc'] = 'Maximum number of inactivity reminders a learner receives for the same course.';
$string['inactivityresenddays'] = 'Days between reminders';
$string['inactivityresenddays_desc'] = 'If the learner still does not access the course, the reminder is repeated after at least this number of days.';
$string['lastsent'] = 'Last sent';
$string['learnersreached'] = 'Learners';
$string['logretention'] = 'Log retention (days)';
$string['logretention_desc'] = 'Log entries of the reminders sent are deleted after this number of days (data minimisation). 0 = never delete.';
$string['messageprovider:enddate'] = 'Course end reminder';
$string['messageprovider:inactivity'] = 'Course inactivity reminder';
$string['noenddate'] = 'no end date';
$string['noprogress'] = 'no progress data';
$string['placeholders'] = 'You can use these placeholders: {firstname}, {lastname}, {coursename}, {courseurl}, {days} (number of days without access or left until the end), {daystext} (the same with the unit, e.g. "7 days"), {enddate} (end date), {progress} (progress percentage) and {sitename}. If left empty, each learner gets the default text in their own language; to write your own text in several languages, use the multi-language content filter.';
$string['pluginname'] = 'Automatic reminders';
$string['privacy:metadata:core_message'] = 'Reminders are sent as notifications through the Moodle messaging system.';
$string['privacy:metadata:log'] = 'Log of the automatic reminders sent, to avoid duplicates and for statistics.';
$string['privacy:metadata:log:courseid'] = 'Course the reminder refers to.';
$string['privacy:metadata:log:threshold'] = 'Days without access (inactivity) or threshold in days before the end (end date).';
$string['privacy:metadata:log:timesent'] = 'Time the reminder was sent.';
$string['privacy:metadata:log:type'] = 'Reminder type.';
$string['privacy:metadata:log:userid'] = 'Learner who received the reminder.';
$string['privacy:path'] = 'Automatic reminders';
$string['remindersent'] = 'Reminders sent';
$string['roles'] = 'Recipient roles';
$string['roles_desc'] = 'Only users with one of these roles in the course receive reminders.';
$string['sitewidedisabled'] = 'This reminder type is disabled in the site-wide settings.';
$string['slxdreminders:managecourse'] = 'Configure the automatic reminders of a course';
$string['subject'] = 'Subject';
$string['summary'] = 'Reminders sent in this course';
$string['tasksendreminders'] = 'Send automatic reminders to learners';
$string['type'] = 'Type';
$string['typeenddate'] = 'End date reminder';
$string['typeinactivity'] = 'Inactivity reminder';
