@local @local_debt
Feature: Users with an outstanding balance are sent to the payment page
  In order to collect tuition
  As a manager
  I need users with an outstanding balance to lose access to courses until they pay

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "local_debt > debts" exist:
      | user     | amount | currency | note    |
      | student1 | 120    | USD      | Tuition |

  Scenario: A student with a balance is sent from a course to the payment page
    When I am on the "Course 1" "course" page logged in as "student1"
    Then I should see "You have an outstanding balance. Please pay it to continue using the courses on this site."
    And I should see "Your outstanding balance:"
    And I should see "120.00"
    And I should see "Online payment is not available."

  Scenario: A student with a balance can still open the dashboard and their profile
    Given I log in as "student1"
    When I am on the "student1" "user > profile" page
    Then I should see "Outstanding balance"
    And I should see "You have an outstanding balance, so your courses are not available."
    And I visit "/my/"
    And I should see "You have an outstanding balance, so your courses are not available."

  Scenario: A teacher with a balance keeps access to the course they teach
    Given the following "local_debt > debts" exist:
      | user     | amount | currency |
      | teacher1 | 50     | USD      |
    When I am on the "Course 1" "course" page logged in as "teacher1"
    Then I should not see "You have an outstanding balance. Please pay it to continue"
    And I should not see "Your outstanding balance:"
    And I should see "Course 1" in the "page-header" "region"
    And I should see "Participants"

  Scenario: A manager records a payment and the student gets access back
    Given I log in as "admin"
    And I navigate to "Users > Debt > Balances" in site administration
    And I click on "Details" "link" in the "Sam Student" "table_row"
    And I should see "Outstanding balance:"
    And I should see "Tuition"
    And I set the following fields to these values:
      | Action   | Record a payment received offline |
      | Currency | US Dollar (USD)                   |
      | Amount   | 120                               |
      | Note     | Paid in cash                      |
    When I press "Save changes"
    Then I should see "The balance has been updated."
    And I should see "There is no outstanding balance."
    And I should see "Paid in cash"
    And I log out
    And I am on the "Course 1" "course" page logged in as "student1"
    And I should not see "You have an outstanding balance. Please pay it to continue"
    And I should not see "Your outstanding balance:"
    And I should see "Course 1" in the "page-header" "region"
    And I should see "Participants"
