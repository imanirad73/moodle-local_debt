@local @local_debt
Feature: Users with an overdue payment are sent to the payment page
  In order to collect tuition
  As a manager
  I need users with an overdue payment to lose access to courses until they pay

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Sara      | Second   | student2@example.com |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "local_debt > debts" exist:
      | user     | amount | currency | title   |
      | student1 | 120    | USD      | Tuition |

  Scenario: A student with an overdue payment is sent from a course to the payment page
    When I am on the "Course 1" "course" page logged in as "student1"
    Then I should see "You have an overdue payment. Please pay it to continue using the courses on this site."
    And I should see "Your outstanding balance:"
    And I should see "Tuition"
    And I should see "120.00"
    And I should see "Overdue"
    And I should see "Online payment is not available."

  Scenario: A payment that is not due yet does not block the student
    Given the following "local_debt > debts" exist:
      | user     | amount | currency | title | duedate      |
      | student2 | 90     | USD      | Books | ##+10 days## |
    When I am on the "Course 1" "course" page logged in as "student2"
    Then I should see "Course 1" in the "page-header" "region"
    And I should not see "You have an overdue payment"
    And I visit "/local/debt/pay.php"
    And I should see "Nothing is overdue, so your courses are open."
    And I should see "Books"

  Scenario: A student with an overdue payment can still open the dashboard and their profile
    Given I log in as "student1"
    When I am on the "student1" "user > profile" page
    Then I should see "Outstanding balance"
    And I should see "You have an overdue payment, so your courses are not available."
    And I visit "/my/"
    And I should see "You have an overdue payment, so your courses are not available."

  Scenario: A teacher with an overdue payment keeps access to the course they teach
    Given the following "local_debt > debts" exist:
      | user     | amount | currency |
      | teacher1 | 50     | USD      |
    When I am on the "Course 1" "course" page logged in as "teacher1"
    Then I should not see "You have an overdue payment. Please pay it to continue"
    And I should not see "Your outstanding balance:"
    And I should see "Course 1" in the "page-header" "region"
    And I should see "Participants"

  Scenario: A manager records a payment and the student gets access back
    Given I log in as "admin"
    And I navigate to "Users > Debt > Balances" in site administration
    And I click on "Details" "link" in the "Sam Student" "table_row"
    And I should see "A payment is overdue, so this user is blocked."
    And I should see "Tuition"
    And I press "Record a payment"
    And I set the following fields to these values:
      | Amount received | 120          |
      | Note            | Paid in cash |
    When I press "Record a payment"
    Then I should see "The payment has been recorded."
    And I should see "There is no outstanding balance."
    And I should see "Paid in cash"
    And I log out
    And I am on the "Course 1" "course" page logged in as "student1"
    And I should not see "You have an overdue payment. Please pay it to continue"
    And I should see "Course 1" in the "page-header" "region"
    And I should see "Participants"

  Scenario: A manager waives an item
    Given I log in as "admin"
    And I am on the "student1" "user > profile" page
    And I follow "Outstanding balance"
    And I click on "Waive" "link" in the "Tuition" "table_row"
    And I set the field "Reason" to "Scholarship"
    When I press "Waive"
    Then I should see "There is no outstanding balance."
    And I should see "Scholarship"

  @javascript
  Scenario: A manager creates a course fee and the students of the course are charged
    Given I log in as "admin"
    And I navigate to "Users > Debt > Fees" in site administration
    And I press "Add a fee"
    And I set the following fields to these values:
      | Name                     | Course fee                    |
      | Currency                 | US Dollar (USD)               |
      | instamount[0]            | 80                            |
      | Charge automatically to  | Users with a role in a course |
    And I click on "A number of days after each user joins (for example a course)" "radio"
    And I set the field "instduedays[0]" to "7"
    And I set the field "Course" to "Course 1"
    And I set the field "Role" to "Student"
    When I press "Save changes"
    Then I should see "The fee has been saved. 2 user(s) have been charged."
    And I should see "Student in Course 1"
    And I should see "2 (paid in full: 0)"
    And I click on "Users" "link" in the "Course fee" "table_row"
    And I should see "Sam Student"
    And I should see "Sara Second"
    And I should not see "Terry Teacher"
