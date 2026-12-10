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

use core\message\message;
use core_completion\progress;
use stdClass;

/**
 * Selects the learners who need a reminder, builds the e-mail and sends it.
 *
 * Two reminder types are handled, in this order:
 *  - enddate: the end of the course, or of the learner's enrolment, whichever comes first, is close;
 *  - inactivity: the learner has not accessed the course for a number of days.
 *
 * Only learners with an active enrolment, one of the configured roles in the course, an e-mail address,
 * a non-suspended, non-deleted account and an uncompleted course are considered. Hidden courses, courses
 * not started yet and finished courses are skipped. Every reminder sent is logged to avoid duplicates.
 *
 * @package    local_slxdreminders
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string Inactivity reminder type (also the message provider name). */
    public const TYPE_INACTIVITY = 'inactivity';

    /** @var string End date reminder type (also the message provider name). */
    public const TYPE_ENDDATE = 'enddate';

    /** @var int Tolerance applied to time windows, so that a daily task run a bit earlier is not skipped. */
    public const TOLERANCE = HOURSECS;

    /** @var int Minimum time between two reminders of any type to the same learner in the same course. */
    public const MIN_GAP = 20 * HOURSECS;

    /** @var int Current timestamp used for every calculation of this run. */
    protected int $now;

    /** @var stdClass Plugin configuration with defaults applied. */
    protected stdClass $config;

    /** @var array Counters of the last run. */
    protected array $stats = [];

    /** @var bool Whether to print progress with mtrace(). */
    protected bool $verbose;

    /** @var int[]|null Restrict the run to these courses (null = all courses). */
    protected ?array $courseids;

    /**
     * Constructor.
     *
     * @param int|null $now Timestamp to use as "now" (defaults to time()).
     * @param bool $verbose Print a line for every reminder sent.
     * @param int[]|null $courseids Restrict the run to these courses (null = all courses).
     */
    public function __construct(?int $now = null, bool $verbose = false, ?array $courseids = null) {
        $this->now = $now ?? time();
        $this->verbose = $verbose;
        $this->courseids = $courseids;
        $this->config = self::get_config();
    }

    /**
     * Returns the plugin configuration with defaults for any unset value.
     *
     * @return stdClass
     */
    public static function get_config(): stdClass {
        $config = (object) array_merge([
            'inactivityenabled' => 1,
            'inactivitydays' => 7,
            'inactivityresenddays' => 7,
            'inactivitymax' => 3,
            'inactivitysubject' => '',
            'inactivitybody' => '',
            'enddateenabled' => 1,
            'enddatethresholds' => '7,1',
            'enddatesubject' => '',
            'enddatebody' => '',
            'roles' => '',
            'emailcolor' => '#0f6cbf',
            'logretention' => 365,
        ], (array) get_config('local_slxdreminders'));
        return $config;
    }

    /**
     * Parses the end date thresholds setting ("7,1") into a sorted list of positive integers.
     *
     * @param string $value
     * @return int[] Thresholds in days, ascending.
     */
    public static function parse_thresholds(string $value): array {
        $thresholds = [];
        foreach (preg_split('/[\s,;]+/', $value, -1, PREG_SPLIT_NO_EMPTY) as $item) {
            $days = (int) $item;
            if ($days > 0) {
                $thresholds[$days] = $days;
            }
        }
        sort($thresholds);
        return $thresholds;
    }

    /**
     * Returns the ids of the roles whose holders receive reminders (student by default).
     *
     * @return int[]
     */
    protected function get_role_ids(): array {
        global $DB;
        $roles = array_filter(array_map('intval', explode(',', (string) $this->config->roles)));
        if (!$roles) {
            $roles = array_keys($DB->get_records('role', ['archetype' => 'student'], '', 'id'));
        }
        return array_values($roles);
    }

    /**
     * Runs both reminder types and the log clean-up.
     *
     * @return array Counters: enddate, inactivity, purged.
     */
    public function run(): array {
        $this->stats = ['enddate' => 0, 'inactivity' => 0, 'purged' => $this->purge_log()];

        [$enddate, $inactivity] = $this->get_enabled_types();
        if (!$enddate && !$inactivity) {
            return $this->stats;
        }

        $bycourse = [];
        foreach ($this->get_candidates() as $candidate) {
            $bycourse[$candidate->courseid][] = $candidate;
        }

        foreach ($bycourse as $courseid => $candidates) {
            $course = get_course($courseid);
            $coursesettings = self::get_course_settings($courseid);
            $history = $this->get_history($courseid);
            foreach ($candidates as $candidate) {
                $userhistory = $history[$candidate->userid] ?? [];
                if ($enddate && $coursesettings->enddate) {
                    $this->process_enddate($course, $candidate, $userhistory);
                }
                if ($inactivity && $coursesettings->inactivity) {
                    $this->process_inactivity($course, $candidate, $userhistory);
                }
            }
        }
        return $this->stats;
    }

    /**
     * Returns which reminder types are enabled site-wide with a usable configuration.
     *
     * @return bool[] [enddate, inactivity]
     */
    protected function get_enabled_types(): array {
        $enddate = !empty($this->config->enddateenabled) && self::parse_thresholds($this->config->enddatethresholds);
        $inactivity = !empty($this->config->inactivityenabled) && (int) $this->config->inactivitydays > 0
            && (int) $this->config->inactivitymax > 0;
        return [$enddate, $inactivity];
    }

    /**
     * Returns one row per learner and course that may need a reminder.
     *
     * Each row has: userid, courseid, enrolstart (earliest start of the active enrolments), unlimited
     * (1 when any active enrolment has no end), maxtimeend (latest enrolment end), lastaccess (0 when the
     * learner never accessed the course).
     *
     * @return stdClass[]
     */
    public function get_candidates(): array {
        global $DB;

        $roleids = $this->get_role_ids();
        if (!$roleids) {
            return [];
        }
        [$rolesql, $params] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'role');
        $coursesql = '';
        if ($this->courseids !== null) {
            if (!$this->courseids) {
                return [];
            }
            [$insql, $courseparams] = $DB->get_in_or_equal($this->courseids, SQL_PARAMS_NAMED, 'course');
            $coursesql = "AND c.id $insql";
            $params += $courseparams;
        }

        $sql = "SELECT " . $DB->sql_concat('u.id', "'-'", 'c.id') . " AS id,
                       u.id AS userid, c.id AS courseid,
                       MIN(CASE WHEN ue.timestart > ue.timecreated THEN ue.timestart ELSE ue.timecreated END) AS enrolstart,
                       MAX(CASE WHEN ue.timeend = 0 THEN 1 ELSE 0 END) AS unlimited,
                       MAX(ue.timeend) AS maxtimeend,
                       COALESCE(MAX(ula.timeaccess), 0) AS lastaccess
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid AND e.status = :enrolenabled
                  JOIN {course} c ON c.id = e.courseid
                  JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :contextcourse
                  JOIN {user} u ON u.id = ue.userid
             LEFT JOIN {user_lastaccess} ula ON ula.userid = u.id AND ula.courseid = c.id
             LEFT JOIN {course_completions} cc ON cc.userid = u.id AND cc.course = c.id AND cc.timecompleted IS NOT NULL
                 WHERE ue.status = :ueactive
                   AND ue.timestart <= :now1
                   AND (ue.timeend = 0 OR ue.timeend > :now2)
                   AND c.id <> :siteid
                   $coursesql
                   AND c.visible = 1
                   AND c.startdate <= :now3
                   AND (c.enddate = 0 OR c.enddate > :now4)
                   AND u.deleted = 0
                   AND u.suspended = 0
                   AND u.confirmed = 1
                   AND u.auth <> 'nologin'
                   AND u.email <> ''
                   AND cc.id IS NULL
                   AND EXISTS (SELECT 1
                                 FROM {role_assignments} ra
                                WHERE ra.userid = u.id AND ra.contextid = ctx.id AND ra.roleid $rolesql)
              GROUP BY u.id, c.id
              ORDER BY c.id, u.id";
        $params += [
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'contextcourse' => CONTEXT_COURSE,
            'ueactive' => ENROL_USER_ACTIVE,
            'now1' => $this->now,
            'now2' => $this->now,
            'now3' => $this->now,
            'now4' => $this->now,
            'siteid' => SITEID,
        ];
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Returns the per-course settings (both reminder types allowed unless switched off for the course).
     *
     * @param int $courseid
     * @return stdClass With inactivity and enddate flags.
     */
    public static function get_course_settings(int $courseid): stdClass {
        global $DB;
        $record = $DB->get_record('local_slxdreminders_course', ['courseid' => $courseid]);
        return (object) [
            'inactivity' => $record ? (int) $record->inactivity : 1,
            'enddate' => $record ? (int) $record->enddate : 1,
        ];
    }

    /**
     * Saves the per-course settings.
     *
     * @param int $courseid
     * @param bool $inactivity Allow inactivity reminders in the course.
     * @param bool $enddate Allow end date reminders in the course.
     */
    public static function set_course_settings(int $courseid, bool $inactivity, bool $enddate): void {
        global $DB;
        $record = $DB->get_record('local_slxdreminders_course', ['courseid' => $courseid]);
        $data = (object) [
            'courseid' => $courseid,
            'inactivity' => (int) $inactivity,
            'enddate' => (int) $enddate,
            'timemodified' => time(),
        ];
        if ($record) {
            $data->id = $record->id;
            $DB->update_record('local_slxdreminders_course', $data);
        } else {
            $DB->insert_record('local_slxdreminders_course', $data);
        }
    }

    /**
     * Loads the reminders already sent in a course, grouped by learner.
     *
     * @param int $courseid
     * @return array userid => list of log records.
     */
    protected function get_history(int $courseid): array {
        global $DB;
        $history = [];
        $records = $DB->get_records('local_slxdreminders_log', ['courseid' => $courseid], 'timesent ASC');
        foreach ($records as $record) {
            $history[$record->userid][] = $record;
        }
        return $history;
    }

    /**
     * Returns the effective end of the training for a learner: the course end date or the end of the
     * enrolment, whichever comes first (0 when there is none).
     *
     * @param stdClass $course
     * @param stdClass $candidate Row from get_candidates().
     * @return int
     */
    public static function get_end_time(stdClass $course, stdClass $candidate): int {
        $ends = [];
        if (!empty($course->enddate)) {
            $ends[] = (int) $course->enddate;
        }
        if (empty($candidate->unlimited) && !empty($candidate->maxtimeend)) {
            $ends[] = (int) $candidate->maxtimeend;
        }
        return $ends ? min($ends) : 0;
    }

    /**
     * Sends the end date reminder to a learner if a threshold has been reached and not sent yet.
     *
     * Only the smallest threshold reached is sent, so a learner enrolled late does not get several
     * reminders at once. A reminder counts for a threshold only if it was sent for the current end date,
     * so extending the course or the enrolment re-arms the reminders.
     *
     * @param stdClass $course
     * @param stdClass $candidate
     * @param array $userhistory Log records of this learner in this course (updated when a reminder is sent).
     */
    protected function process_enddate(stdClass $course, stdClass $candidate, array &$userhistory): void {
        $endtime = self::get_end_time($course, $candidate);
        if (!$endtime || $endtime <= $this->now) {
            return;
        }
        $remaining = $endtime - $this->now;
        $reached = array_filter(
            self::parse_thresholds($this->config->enddatethresholds),
            fn(int $days) => $remaining <= $days * DAYSECS + self::TOLERANCE
        );
        if (!$reached) {
            return;
        }
        $threshold = min($reached);
        $windowstart = $endtime - $threshold * DAYSECS - DAYSECS;
        foreach ($userhistory as $log) {
            if ($log->type === self::TYPE_ENDDATE && (int) $log->threshold === $threshold && $log->timesent >= $windowstart) {
                return;
            }
        }
        $days = (int) ceil($remaining / DAYSECS);
        if ($this->send(self::TYPE_ENDDATE, $course, $candidate, $threshold, $days, $endtime)) {
            $userhistory[] = (object) ['type' => self::TYPE_ENDDATE, 'threshold' => $threshold, 'timesent' => $this->now];
        }
    }

    /**
     * Sends the inactivity reminder to a learner who has not accessed the course for the configured days,
     * respecting the minimum interval between reminders and the maximum number per course.
     *
     * When the learner never accessed the course, inactivity is counted from the start of the enrolment.
     *
     * @param stdClass $course
     * @param stdClass $candidate
     * @param array $userhistory Log records of this learner in this course (updated when a reminder is sent).
     */
    protected function process_inactivity(stdClass $course, stdClass $candidate, array &$userhistory): void {
        $since = (int) $candidate->lastaccess ?: (int) $candidate->enrolstart;
        if (!$since) {
            return;
        }
        $inactive = $this->now - $since;
        if ($inactive < (int) $this->config->inactivitydays * DAYSECS || !$this->can_resend_inactivity($userhistory)) {
            return;
        }

        $days = (int) floor($inactive / DAYSECS);
        if ($this->send(self::TYPE_INACTIVITY, $course, $candidate, $days, $days, self::get_end_time($course, $candidate))) {
            $userhistory[] = (object) ['type' => self::TYPE_INACTIVITY, 'threshold' => $days, 'timesent' => $this->now];
        }
    }

    /**
     * Checks the reminders already sent to a learner in a course: the inactivity reminder can be sent again
     * only below the maximum per course, after the interval between reminders, and never on the same day as
     * any other reminder.
     *
     * @param array $userhistory Log records of this learner in this course.
     * @return bool
     */
    protected function can_resend_inactivity(array $userhistory): bool {
        $count = 0;
        $lastinactivity = 0;
        $lastany = 0;
        foreach ($userhistory as $log) {
            $lastany = max($lastany, (int) $log->timesent);
            if ($log->type === self::TYPE_INACTIVITY) {
                $count++;
                $lastinactivity = max($lastinactivity, (int) $log->timesent);
            }
        }
        if ($count >= (int) $this->config->inactivitymax) {
            return false;
        }
        $resend = (int) $this->config->inactivityresenddays * DAYSECS - self::TOLERANCE;
        if ($lastinactivity && $this->now - $lastinactivity < $resend) {
            return false;
        }
        // Never send two reminders to the same learner for the same course on the same day.
        return !$lastany || $this->now - $lastany >= self::MIN_GAP;
    }

    /**
     * Builds, sends and logs one reminder.
     *
     * @param string $type Reminder type.
     * @param stdClass $course
     * @param stdClass $candidate
     * @param int $threshold Value stored in the log.
     * @param int $days Value of the {days} placeholder.
     * @param int $endtime Value of the {enddate} placeholder (0 when none).
     * @return bool Whether the reminder was sent and logged.
     */
    protected function send(
        string $type,
        stdClass $course,
        stdClass $candidate,
        int $threshold,
        int $days,
        int $endtime
    ): bool {
        global $DB;

        $user = \core_user::get_user($candidate->userid);
        if (!$user || !\core_user::is_real_user($user->id) || !validate_email($user->email)) {
            return false;
        }

        $progress = progress::get_course_progress_percentage($course, $user->id);
        if ($progress !== null && $progress >= 100) {
            // Every activity is already completed: nothing to remind.
            return false;
        }

        $message = $this->build_message($type, $user, $course, $days, $endtime, $progress);
        $messageid = message_send($message);
        if (!$messageid) {
            return false;
        }

        $DB->insert_record('local_slxdreminders_log', (object) [
            'userid' => $user->id,
            'courseid' => $course->id,
            'type' => $type,
            'threshold' => $threshold,
            'timesent' => $this->now,
        ]);
        $this->stats[$type]++;
        if ($this->verbose) {
            mtrace("  {$type}: user {$user->id}, course {$course->id}, threshold {$threshold}, days {$days}");
        }
        return true;
    }

    /**
     * Builds the notification for a learner, in the learner's language.
     *
     * @param string $type Reminder type.
     * @param stdClass $user Recipient.
     * @param stdClass $course
     * @param int $days Value of the {days} placeholder.
     * @param int $endtime Value of the {enddate} placeholder (0 when none).
     * @param float|null $progress Course progress percentage (null when not available).
     * @return message
     */
    public function build_message(
        string $type,
        stdClass $user,
        stdClass $course,
        int $days,
        int $endtime,
        ?float $progress
    ): message {
        $forcedlang = !empty($user->lang) && get_string_manager()->translation_exists($user->lang, false);
        if ($forcedlang) {
            force_current_language($user->lang);
        }
        try {
            $placeholders = $this->get_placeholders($user, $course, $days, $endtime, $progress);
            $subject = self::replace_placeholders($this->get_template($type, 'subject'), $placeholders, false);
            $bodyhtml = self::replace_placeholders($this->get_template($type, 'body'), $placeholders, true);
            $html = $this->render_email($type, $bodyhtml, $placeholders);
            $text = $this->render_email_text($type, $bodyhtml, $placeholders);
        } finally {
            if ($forcedlang) {
                force_current_language('');
            }
        }

        $message = new message();
        $message->component = 'local_slxdreminders';
        $message->name = $type;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $text;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $html;
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->courseid = $course->id;
        $message->contexturl = $placeholders['{courseurl}'];
        $message->contexturlname = $placeholders['{coursename}'];
        return $message;
    }

    /**
     * Returns the subject or body template configured for a type, or the default text of the current language.
     *
     * @param string $type Reminder type.
     * @param string $part subject or body.
     * @return string
     */
    public function get_template(string $type, string $part): string {
        $value = trim((string) ($this->config->{$type . $part} ?? ''));
        if ($value === '' || (html_is_blank($value) && $part === 'body')) {
            $value = get_string("default{$type}{$part}", 'local_slxdreminders');
        }
        return $value;
    }

    /**
     * Returns the placeholder values (not escaped) for a learner and course.
     *
     * @param stdClass $user
     * @param stdClass $course
     * @param int $days
     * @param int $endtime
     * @param float|null $progress
     * @return array placeholder => value
     */
    protected function get_placeholders(stdClass $user, stdClass $course, int $days, int $endtime, ?float $progress): array {
        global $SITE;
        $context = \context_course::instance($course->id);
        $timezone = \core_date::get_user_timezone($user);
        return [
            '{firstname}' => $user->firstname,
            '{lastname}' => $user->lastname,
            '{coursename}' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            '{courseurl}' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            '{days}' => (string) $days,
            '{daystext}' => $days == 1 ? get_string('numday', 'core', $days) : get_string('numdays', 'core', $days),
            '{enddate}' => $endtime ? userdate($endtime, get_string('strftimedate', 'langconfig'), $timezone)
                : get_string('noenddate', 'local_slxdreminders'),
            '{progress}' => $progress === null ? get_string('noprogress', 'local_slxdreminders')
                : format_float($progress, 0) . ' %',
            '{sitename}' => format_string($SITE->fullname, true, ['context' => \context_system::instance(),
                'escape' => false]),
        ];
    }

    /**
     * Replaces the placeholders of a template.
     *
     * @param string $template
     * @param array $placeholders placeholder => raw value
     * @param bool $html Escape the values for HTML.
     * @return string
     */
    public static function replace_placeholders(string $template, array $placeholders, bool $html): string {
        if ($html) {
            $placeholders = array_map('s', $placeholders);
        }
        return strtr($template, $placeholders);
    }

    /**
     * Removes bold tags before the plain text conversion, which would otherwise turn them into capitals.
     *
     * @param string $html
     * @return string
     */
    protected static function strip_emphasis(string $html): string {
        return preg_replace('#</?(strong|b)(\s[^>]*)?>#i', '', $html);
    }

    /**
     * Parameters of the footer string.
     *
     * @param array $placeholders
     * @return stdClass
     */
    protected function get_footer_params(array $placeholders): stdClass {
        return (object) [
            'coursename' => s($placeholders['{coursename}']),
            'sitename' => s($placeholders['{sitename}']),
        ];
    }

    /**
     * Footer of the e-mail: why the learner gets it, and the link to switch these notices off.
     *
     * The two parts are separate so that a theme whose e-mail layout already links to the notification
     * preferences can leave the second one out.
     *
     * @param array $placeholders
     * @return array footer and footerpreferences, as HTML.
     */
    protected function get_footer(array $placeholders): array {
        $url = (new \moodle_url('/message/notificationpreferences.php'))->out(false);
        return [
            'footer' => get_string('emailfooter', 'local_slxdreminders', $this->get_footer_params($placeholders)),
            'footerpreferences' => get_string('emailfooterpreferences', 'local_slxdreminders', $url),
        ];
    }

    /**
     * Wraps the body in the HTML e-mail layout.
     *
     * @param string $type Reminder type.
     * @param string $bodyhtml Body with placeholders already replaced.
     * @param array $placeholders
     * @return string
     */
    protected function render_email(string $type, string $bodyhtml, array $placeholders): string {
        global $OUTPUT;
        $color = (string) $this->config->emailcolor;
        if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $color)) {
            $color = '#0f6cbf';
        }
        return $OUTPUT->render_from_template('local_slxdreminders/email', [
            'lang' => current_language(),
            'color' => $color,
            'sitename' => $placeholders['{sitename}'],
            'heading' => get_string("emailheading{$type}", 'local_slxdreminders'),
            'body' => $bodyhtml,
            'buttonurl' => $placeholders['{courseurl}'],
            'buttontext' => get_string('emailbutton', 'local_slxdreminders'),
        ] + $this->get_footer($placeholders));
    }

    /**
     * Plain text version of the e-mail, from the template local_slxdreminders/email_text.
     *
     * @param string $type Reminder type.
     * @param string $bodyhtml Body with placeholders already replaced.
     * @param array $placeholders
     * @return string
     */
    protected function render_email_text(string $type, string $bodyhtml, array $placeholders): string {
        global $OUTPUT;
        $footer = $this->get_footer($placeholders);
        $text = $OUTPUT->render_from_template('local_slxdreminders/email_text', [
            'lang' => current_language(),
            'sitename' => $placeholders['{sitename}'],
            'heading' => get_string("emailheading{$type}", 'local_slxdreminders'),
            'bodytext' => html_to_text(self::strip_emphasis($bodyhtml)),
            'buttonurl' => $placeholders['{courseurl}'],
            'buttontext' => get_string('emailbutton', 'local_slxdreminders'),
            'footertext' => html_to_text($footer['footer'] . ' ' . $footer['footerpreferences']),
        ]);
        return rtrim(str_replace("\r\n", "\n", $text)) . "\n";
    }

    /**
     * Deletes the log entries older than the configured retention period (data minimisation).
     *
     * @return int Number of entries deleted.
     */
    public function purge_log(): int {
        global $DB;
        $days = (int) $this->config->logretention;
        if ($days <= 0) {
            return 0;
        }
        $select = 'timesent < :cutoff';
        $params = ['cutoff' => $this->now - $days * DAYSECS];
        $count = $DB->count_records_select('local_slxdreminders_log', $select, $params);
        if ($count) {
            $DB->delete_records_select('local_slxdreminders_log', $select, $params);
        }
        return $count;
    }
}
