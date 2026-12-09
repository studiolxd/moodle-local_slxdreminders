@local @local_slxdreminders
Feature: Automatic reminders of a course
  In order to control the reminder e-mails sent to the learners of my course
  As a teacher
  I need to switch each reminder type off for my course and see how many reminders were sent

  Background:
    Given the following "courses" exist:
      | fullname | shortname | startdate    | enddate     |
      | Course 1 | C1        | ##-30 days## | ##+3 days## |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  # JavaScript is required: without it, Behat does not submit the hidden value of an unchecked advcheckbox.
  @javascript
  Scenario: A teacher switches off the inactivity reminders of a course
    Given I am on the "Course 1" course page logged in as teacher1
    When I navigate to "Automatic reminders" in current page administration
    Then the field "Inactivity reminder" matches value "1"
    And the field "End date reminder" matches value "1"
    And I set the field "Inactivity reminder" to "0"
    And I press "Save changes"
    And I should see "Changes saved"
    And the field "Inactivity reminder" matches value "0"
    And the field "End date reminder" matches value "1"

  Scenario: A teacher is warned about the reminder types disabled site-wide
    Given the following config values are set as admin:
      | config            | value | plugin              |
      | inactivityenabled | 0     | local_slxdreminders |
    When I am on the "Course 1" course page logged in as teacher1
    And I navigate to "Automatic reminders" in current page administration
    Then I should see "This reminder type is disabled in the site-wide settings."

  Scenario: The summary of the course shows the reminders sent by the scheduled task
    Given I run the scheduled task "\local_slxdreminders\task\send_reminders"
    When I am on the "Course 1" course page logged in as teacher1
    And I navigate to "Automatic reminders" in current page administration
    Then the following should exist in the "generaltable" table:
      | Type                | Reminders sent | Learners |
      | End date reminder   | 1              | 1        |
      | Inactivity reminder | 0              | 0        |
    And I should not see "Student One"

  Scenario: Learners cannot configure the reminders of a course
    When I am on the "Course 1" course page logged in as student1
    Then "Automatic reminders" "link" should not exist
