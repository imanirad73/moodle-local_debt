# Changelog

All notable changes to this plugin are documented in this file.

## [2.2.1] - 2026-12-14

### Fixed
- Editing a fee charged to a cohort showed an empty cohort field, and the late fee value was shown
  with trailing zeros.

## [2.2.0] - 2026-12-14

### Added
- Course fees can block only their own course instead of the whole site.
- Parents can see and pay what their children owe, with the new capability `local/debt:payforchild`
  given in the user context of the child.
- Credit: money paid beyond what a user owes, or paid on a cancelled item, is kept as credit and used for
  their next charges. Managers can record refunds of credit.
- Printable receipts for every payment, showing which items it paid; students see their last payments on
  the payment page.

### Changed
- Items on which something was paid can now be cancelled; what was paid becomes credit.
- A recorded payment may be larger than what the user owes; the rest becomes credit.

### Fixed
- The list of balances no longer shows letter bars for filtering by name.
- Changes made in the same second are listed in the order they were made.

## [2.1.0] - 2026-12-14

### Added
- Discounts: a percentage or a fixed amount off what is left of a fee, or off everything a user owes in a
  currency. For one user from their page, or for many users from Bulk user actions ("Give a discount").
  Items show the discount, and the history records it.
- Late fees: each fee can charge a fixed amount or a percentage of an instalment that is still not paid a
  number of days after its due date. New daily scheduled task "Charge late fees".
- Temporary access: let a blocked user keep access until a date, with the reason. It can be changed or
  ended at any time.
- Import charges from a CSV file, identifying users by username, email address or ID number. Every row is
  checked and shown before anything is imported.

## [2.0.0] - 2026-12-14

### Added
- Fees: an amount in one or more instalments, due on fixed dates or a number of days after each user joins.
- Automatic charging of fees to the members of a cohort or to the users with a role in a course, including
  users who join later. Nobody is charged the same fee twice.
- Items with due dates: what a user owes is now a list of items instead of a single balance. Payments are
  applied to the items that fall due first.
- Grace period setting: users are blocked only when a payment is overdue for longer than the grace period.
- Reminders before a due date and a notice when a payment is overdue (new message provider).
- Payment page: choose to pay what is due now or the next instalment, the whole balance, or another amount.
- Managers can edit, waive or cancel single items, and charge one user directly from their page.
- Balances list: overdue amount, first due date, and filters by fee and overdue only.
- Scheduled tasks to charge fees to users missed by events and to send reminders.

### Changed
- Users who owe something that is not due yet keep access to their courses.
- Charging from Bulk user actions charges a fee or a one-off amount with a due date. The "replace the
  balance" and "only users without a balance" modes are gone; fees are never charged twice instead.
- "Allow partial payments" is now "Allow other amounts": users can always pay what is due.

### Upgrade notes
- Each outstanding balance becomes one item, "Opening balance", that is already due, so nobody gains or
  loses access. Its history is kept.

## [1.0.0] - 2026-12-13

First public release (beta). Rewrite of the earlier development versions.

### Added
- Balances per user and currency, with a full history of every change.
- Charge users from Bulk user actions: add to the balance, replace it, or charge only users without one.
- Blocking of courses, activities and site pages for users with a balance, with a configurable list of
  pages that stay open, and the `local/debt:exempt` capability for teachers and managers.
- Online payment of balances through the Moodle payment subsystem, with optional partial payments.
- Balance management for managers: list of balances, recording offline payments, setting and waiving balances.
- Balance on the user profile, notifications, events, scheduled cleanup of unpaid payment requests.
- Capabilities `local/debt:view`, `local/debt:manage` and `local/debt:exempt`.
- Privacy API provider, PHPUnit and Behat tests, English and Persian language packs.

### Changed
- Requires Moodle 4.5 or later.
- Amounts are stored as decimals with a currency. Balances from the development versions are kept and
  set to USD; change them from the balance page if needed.

### Fixed
- The page that charged users had no login or capability check.
