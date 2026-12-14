@local @local_debt
Feature: Managers give discounts, let users keep access for a while and import charges
  In order to handle the cases each school has
  As a manager
  I need to give discounts, allow access until a date and import charges from a file

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Sara      | Second   | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "local_debt > debts" exist:
      | user     | amount | currency | title   |
      | student1 | 120    | USD      | Tuition |

  Scenario: A manager gives a percentage discount
    Given I am on the "student1" "local_debt > user balance" page logged in as "admin"
    And I press "Give a discount"
    And I set the following fields to these values:
      | Percentage or amount | 25      |
      | Reason               | Sibling |
    When I press "Give a discount"
    Then I should see "A discount was given to 1 user(s)."
    And I should see "90.00"
    And I should see "30.00" in the "Tuition" "table_row"
    And I should see "Sibling"

  Scenario: A manager lets a blocked student keep access until a date
    Given I am on the "student1" "local_debt > user balance" page logged in as "admin"
    And I should see "A payment is overdue, so this user is blocked."
    And I press "Allow access until a date"
    And I set the field "Reason" to "Bank transfer on the way"
    When I press "Allow access until a date"
    Then I should see "The access permission has been saved."
    And I should see "This user may use the site until"
    And I should see "Bank transfer on the way"
    And I should not see "A payment is overdue, so this user is blocked."
    And I log out
    And I am on the "Course 1" "course" page logged in as "student1"
    And I should see "Course 1" in the "page-header" "region"
    And I visit "/local/debt/pay.php"
    And I should see "A payment is overdue, but you may keep using your courses until"

  @javascript @_file_upload
  Scenario: A manager imports charges from a CSV file
    Given I log in as "admin"
    And I visit "/local/debt/import.php"
    And I upload "local/debt/tests/fixtures/charges.csv" file to "File" filemanager
    When I press "Check the file"
    Then I should see "1 row(s) can be imported. 1 row(s) have errors and will be skipped."
    And I should see "No user found." in the "nobody" "table_row"
    And I press "Import 1 charge(s)"
    And I should see "1 charge(s) have been imported."
    And I should see "Sara Second"

  Scenario: A payment above what is owed becomes credit, with a receipt, and can be refunded
    Given I am on the "student1" "local_debt > user balance" page logged in as "admin"
    And I press "Record a payment"
    And I set the following fields to these values:
      | Amount received | 150          |
      | Note            | Paid in cash |
    And I press "Record a payment"
    And I should see "Credit:"
    When I click on "Receipt" "link" in the "Paid in cash" "table_row"
    Then I should see "Receipt number"
    And I should see "Sam Student"
    And I should see "Tuition"
    And I should see "Kept as credit:"
    And I should see "30.00"
    And I am on the "student1" "local_debt > user balance" page
    And I press "Refund credit"
    And I set the following fields to these values:
      | Amount paid back | 30            |
      | Note             | Cash returned |
    And I press "Refund credit"
    And I should see "The refund has been recorded."
    And "Refund credit" "button" should not exist
    And I should see "Cash returned"
