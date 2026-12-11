# Automatic reminders (`local_slxdreminders`)

Español: [README.es.md](README.es.md)

Moodle local plugin that sends **automatic e-mails to learners** to support follow-up in self-paced courses (without
a tutor):

1. **Inactivity reminder**: to learners who have not accessed a course they have not completed for *N* days.
2. **End date reminder**: to learners who have not completed the course when its end date is approaching.

Developed by Studio LXD. It is generic: the texts, the colour of the e-mails and the recipient roles are set in the
settings.

## What it is for

Automated e-mails to learners to support follow-up of their training: at least automatic reminders after a given
period of inactivity, and reminders when the end date of the training is approaching, configurable by the
organisation and respecting data protection.

| Requirement | How it is met |
|---|---|
| Automated sending | Daily scheduled task `\local_slxdreminders\task\send_reminders` (09:00 by default). |
| Reminders after a given period of inactivity | Configurable days without access (7 by default), repeated every *M* days (7), up to *K* reminders per course (3). |
| Reminder when the end of the training is approaching | Configurable thresholds in days (by default "7,1": one week before and the day before). The course end date or the end of the learner's enrolment is used, whichever comes first. One e-mail per threshold. |
| Configurable by the organisation | Editable subjects and texts with placeholders, brand colour, recipient roles, enabling per type and disabling per course. |
| Data protection | See the [Data protection](#data-protection) section. |

## Installation

1. Copy the folder to `local/slxdreminders` (in Moodle 5.1 or later, `public/local/slxdreminders`).
2. Run the upgrade: *Site administration > Notifications*, or `php admin/cli/upgrade.php`.
3. Review the configuration (below). Moodle cron must be running for the task to run.

## Requirements

- Moodle 4.5 to 5.3 (`requires = 2024100700`, `supported = [405, 503]`) and PHP 8.1 or later (the minimum required by
  the Moodle version).
- Moodle cron running (the scheduled task is what sends the reminders).
- No dependencies on other plugins.
- For the `{progress}` placeholder to show a percentage, the course must have completion tracking enabled and
  activities with completion.

## Configuration

### General (*Site administration > Plugins > Local plugins > Automatic reminders*)

| Setting | Default | Description |
|---|---|---|
| Recipient roles | Student | Only users with one of these roles in the course receive reminders. |
| E-mail colour | `#0f6cbf` (Moodle blue) | Colour of the header, title and button (ideally the same as the site theme). |
| Log retention (days) | 365 | Older log entries of the reminders sent are deleted automatically. 0 = never delete. |

**Inactivity reminder**

| Setting | Default | Description |
|---|---|---|
| Enabled | Yes | Enables or disables this reminder type in the whole site. |
| Days without access | 7 | Days without accessing the course before the reminder is sent. If the learner never accessed it, days are counted from the start of the enrolment. |
| Days between reminders | 7 | If the learner still does not access the course, the reminder is repeated after at least this number of days. |
| Maximum reminders per course | 3 | Maximum number of inactivity reminders per learner and course. |
| Subject / Message body | Default texts (see the examples) | Editable. If left empty, the default text in the learner's language is used. |

**End date reminder**

| Setting | Default | Description |
|---|---|---|
| Enabled | Yes | Enables or disables this reminder type in the whole site. |
| Days before the end | `7,1` | List of days before the end on which the reminder is sent. |
| Subject / Message body | Default texts (see the examples) | Editable. |

**Placeholders** that can be used in subjects and bodies:

| Placeholder | Value |
|---|---|
| `{firstname}`, `{lastname}` | The learner's first name and last name. |
| `{coursename}` | Course name. |
| `{courseurl}` | Link to the course (the e-mail already includes a "Go to the course" button). |
| `{days}` | Number of days: without access (inactivity) or left until the end (end date). |
| `{daystext}` | The same with the unit and the right plural: "1 day", "7 days". |
| `{enddate}` | End date (course or enrolment, whichever comes first), in the learner's time zone. |
| `{progress}` | Course progress percentage (`core_completion\progress`), e.g. "40 %", or "no progress data". |
| `{sitename}` | Site name. |

### Sending time

The task runs every day at 9:00 (random minute). It can be changed in *Site administration > Server > Tasks >
Scheduled tasks* ("Send automatic reminders to learners").

### Per course

In each course, *More > Automatic reminders* (capability `local/slxdreminders:managecourse`, "Configure the automatic
reminders of a course", held by editing teachers and managers) lets you **switch off** each reminder type for that
course only, and shows how many reminders have been sent (totals only, no list of learners).

### Each learner's preferences

The e-mails are sent through the **Moodle messaging API** (providers `inactivity` and `enddate`, "Course inactivity
reminder" and "Course end reminder"), so each learner can switch them off in *Preferences > Notification
preferences*. By default they are enabled by e-mail and as web notifications. The link to these preferences is in the
footer of every e-mail.

## Who receives reminders

They are only sent to learners who meet **all** of the following:

- Active enrolment (enrolment method enabled, enrolment not suspended, within its dates).
- One of the recipient roles in the course context.
- Account not deleted, not suspended, confirmed and with an e-mail address.
- Course visible, already started and not finished (the course end date has not passed).
- Course **not completed** (no course completion recorded and progress below 100 %).

In addition:

- **Never two e-mails on the same day** for the same learner and course: the end date reminder takes priority and the
  inactivity reminder is postponed to the next day.
- The end date reminder is sent **once per threshold**. If the learner enrols late, only the nearest threshold is sent
  (not several at once). If the end date is extended, the reminders are re-enabled for the new date.
- A tolerance of 1 hour is applied to the time limits, so that small variations in when cron runs do not delay a
  reminder by a whole day.

## E-mail examples

These are the default English texts. The screenshots were generated with the plugin (sample course) and show the
Spanish version.

### Inactivity reminder

![Inactivity reminder](docs/ejemplo-inactividad.png)

```
Subject: We are waiting for you in the course "Basic digital skills"

Hello Ana,

You have not accessed the course Basic digital skills for 9 days.

Your current progress is: 40 %. You can pick up right where you left off,
at your own pace and whenever suits you best.

Go to the course: https://example.com/course/view.php?id=…
```

### End date reminder

![End date reminder](docs/ejemplo-finalizacion.png)

```
Subject: The course "Basic digital skills" ends on 30 November 2026

Hello Ana,

This is a reminder that the course Basic digital skills ends on 30 November
2026 (time left: 7 days).

Your current progress is: 65 %. You still have time to complete it.

If you have any questions, please check the help section of the platform.
```

Common footer: *"You are receiving this message because you have an active enrolment in "…" on {site name}. This is
an automatic notice: please do not reply to this e-mail. You can switch these notices off in your notification
preferences."*

The full HTML and the plain-text version of each example (in Spanish) are in [`docs/`](docs/). The sender is the
site's *no-reply* address.

## Templates

All the output for users comes from Mustache templates, which any theme can override in
`theme/<theme>/templates/local_slxdreminders/` without changing the plugin.

| Template | Where it is used |
|---|---|
| `local_slxdreminders/email` | HTML version of the e-mails (inline styles). |
| `local_slxdreminders/email_text` | Plain-text version of the e-mails. |
| `local_slxdreminders/course_intro` | Introduction of the course settings page. |
| `local_slxdreminders/course_summary` | Summary of the reminders sent in the course (aggregated figures only). |
| `local_slxdreminders/sitewide_disabled` | Notice in the course form when a reminder type is disabled site-wide. |

## Data protection

- **Minimal data in the e-mail**: name, course, dates and progress percentage. No profile data (ID number, date of
  birth, etc.) is included.
- **Minimal log** (`local_slxdreminders_log`): learner, course, type, threshold and time sent. It is used to avoid
  repeating reminders and for aggregated statistics. It is **deleted automatically** after 365 days (configurable),
  when the course is deleted and when the user is deleted.
- **Privacy API** implemented: export and deletion of the data per user and per course (GDPR rights of access and
  erasure). The content of the messages is stored by the `core_message` subsystem.
- **Right to object**: each learner can switch the reminders off in their notification preferences.
- The course page only shows **totals**, never a list of learners.

## Structure

| File | Contents |
|---|---|
| `classes/manager.php` | Logic: recipient selection, templates, sending and logging. |
| `classes/task/send_reminders.php` | Daily scheduled task. |
| `classes/privacy/provider.php` | Privacy API. |
| `classes/observer.php` | Clean-up when courses or users are deleted. |
| `classes/form/course_settings.php`, `course.php`, `lib.php` | Course settings page and link in the course menu. |
| `db/messages.php` | Message providers `inactivity` and `enddate`. |
| `db/install.xml` | Tables `local_slxdreminders_log` and `local_slxdreminders_course`. |
| `templates/` | Mustache templates of the e-mails and the course page (see [Templates](#templates)). |
| `classes/output/course_summary.php` | Data of the course reminders summary. |
| `tests/` | PHPUnit and Behat tests (see [Tests](#tests)). |
| `.github/workflows/ci.yml` | Continuous integration with `moodle-plugin-ci` on GitHub Actions. |

## Tests

**PHPUnit** (`vendor/bin/phpunit --testsuite local_slxdreminders_testsuite`), 34 tests:

| File | What it covers |
|---|---|
| `tests/manager_test.php` | Configuration and defaults, per-course settings, end date calculation (course or enrolment), templates, message building (HTML escaping, plain text, colour, footer), recipient selection (roles, enrolment, account, course, completion), full sending without duplicates, repetition and maximum of inactivity reminders, one e-mail per day, end date thresholds and re-enabling when the date is extended, disabling per site and per course, 100 % progress and invalid e-mail address, and log purging. |
| `tests/task/send_reminders_test.php` | Registration and execution of the scheduled task. |
| `tests/observer_test.php` | Clean-up when courses and users are deleted. |
| `tests/privacy/provider_test.php` | Privacy API: metadata, contexts, users, export and deletion (`provider_testcase`). |
| `tests/lib_test.php` | Link in the course administration only with the capability, and never on the front page. |
| `tests/form/course_settings_test.php` | Course form and notice for reminder types disabled site-wide. |
| `tests/output/course_summary_test.php` | Course reminders summary (one row per reminder type) and the templates of the course page (introduction and site-wide disabled notice). |

**Behat** (`tests/behat/course_settings.feature`, tag `@local_slxdreminders`): a teacher switches off a reminder type
in their course, sees the notice for the types disabled site-wide and the summary of reminders sent after the
scheduled task runs; learners do not see the link.

## Continuous integration

`.github/workflows/ci.yml` runs with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) 4:
phplint, phpmd (informational), phpcs and phpdoc (0 warnings), validate, savepoints, mustache, grunt, PHPUnit and Behat
on Moodle 4.5, 5.1, 5.2 and 5.3 (PHP 8.1 to 8.4, PostgreSQL 17 and MariaDB 11.4).

## Licence

GNU GPL v3 or later. © 2026 Studio LXD.
