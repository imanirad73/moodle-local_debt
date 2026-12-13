# Changelog

All notable changes to this plugin are documented in this file.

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
