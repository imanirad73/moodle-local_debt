# Debt (`local_debt`)

> [!NOTE]
> **Beta release (MATURITY_BETA).** The plugin is feature-complete and being tested.
> Try it on a test site first and report any problems in the [issue tracker](https://github.com/imanirad73/moodle-local_debt/issues).

Charge users an amount (for example tuition) and block their access to courses until they pay it.
Users pay online through any Moodle payment gateway, in one go or in instalments, and get access back
as soon as the balance is settled.

## Features

- Charge many users at once from *Bulk user actions*: add to their balance, replace it, or charge only
  users who do not owe anything yet.
- One balance per user and currency. Each charge can use any currency; the site setting gives the default.
- Users with an outstanding balance are sent to a payment page from every course, activity and
  site page. The dashboard, their profile, login, site policies and the payment pages stay open
  (the list of open pages is configurable). Web services and the Moodle app are restricted in the same
  way: only login, payment, policy and notification functions keep working.
- Teachers keep access to the courses they teach, and managers and site administrators are never
  blocked (capability `local/debt:exempt`).
- Online payment through Moodle's payment subsystem, so it works with every installed payment gateway.
  Only gateways that support the currency of the balance are offered.
- Optional partial payments (instalments) with a minimum percentage per payment.
- Managers can record payments received offline, set or waive a balance, and see the full history
  of every balance, with who changed it and why.
- List of all balances with filters and CSV/Excel download.
- Notifications to users when they are charged or a payment is recorded.
- Events for every change, for logs and reports.

## Requirements

- Moodle 4.5 or later (tested up to 5.3)
- PHP 8.1 or later
- For online payments: a payment account with at least one enabled payment gateway
  (*Site administration → General → Payments*).

## Installation

### Manual installation from a ZIP file

1. Download the latest release ZIP from the
   [Releases](https://github.com/imanirad73/moodle-local_debt/releases) page.
2. Extract it into `<moodle dirroot>/local/debt`
   (for Moodle 5.1 and later: `<moodle dirroot>/public/local/debt`).
3. Log in as an administrator and visit *Site administration → Notifications* to finish the installation.

### Installation with Git

```bash
cd <moodle dirroot>          # add /public for Moodle 5.1+
git clone https://github.com/imanirad73/moodle-local_debt.git local/debt
```
Then visit *Site administration → Notifications*.

## Configuration

Settings are in *Site administration → Users → Debt → Settings*.

| Setting | Description |
|---|---|
| Block access | Turns blocking on or off. When off, balances are kept and can still be paid. |
| Pages open to debtors | Pages a user with a balance can still open, one path per line (`/my/`, `/user/profile.php`, …). A path ending in `*` matches every page under it. Login, site policies, the payment pages, contacting site support and data privacy requests are always open. |
| Notify users | Send a notification when a user is charged or a payment is recorded. |
| Currency | Currency proposed when charging users. |
| Payment account | Account whose gateways are offered for online payment. Without one, users are asked to contact the site administration. |
| Allow partial payments | Let users choose how much to pay each time. |
| Minimum payment | Smallest part of the balance (in %) a user can pay at once. |
| Message on the payment page | Text shown on the payment page, for example bank transfer details or office hours. |

To pay online, create a payment account in *Site administration → General → Payments → Payment accounts*,
enable a gateway for it and select it in the plugin settings.

## Usage

### Charging users

1. Go to *Site administration → Users → Bulk user actions* and select the users.
2. Choose **Charge users** in the *Debt* group of the action menu.
3. Enter the amount, currency and a note (for example "Tuition, autumn term") and choose what happens
   to users who already have a balance.

### Managing a balance

*Site administration → Users → Debt → Balances* lists every outstanding balance. Open a user to:

- add a charge,
- record a payment received offline (cash, bank transfer),
- set the balance to a new amount,
- waive the whole balance,

and to see the history of all changes. The balance is also shown on the user's profile.

### For users

A user with a balance who opens a course is taken to *Outstanding balance*, which shows what they owe.
They choose the amount (when partial payments are allowed), press **Pay now** and complete the payment
with one of the gateways. Access comes back right after the payment is confirmed.

## Capabilities

| Capability | Description | Default roles |
|---|---|---|
| `local/debt:view` | View balances and their history | Manager |
| `local/debt:manage` | Charge users and change balances | Manager |
| `local/debt:exempt` | Keep access while having an outstanding balance. Checked in each course, so a teacher keeps access to the courses they teach but not to the courses they study in. | Manager, Teacher, Non-editing teacher |

Site administrators are always exempt.

## Scheduled tasks

| Task | Default schedule | Purpose |
|---|---|---|
| Delete unpaid payment requests (`\local_debt\task\cleanup_payment_requests`) | Daily at 03:xx | Removes amounts users chose to pay but never paid, after 7 days. |

## Privacy

The plugin stores, for each user, their balance per currency, the history of changes to it (amount,
note and the user who made the change) and the amounts they chose to pay online. Online payments
themselves are stored by Moodle's payment subsystem.

It implements the Moodle Privacy API, so this data can be exported and deleted through the
standard data-privacy tools.

## Languages

English and Persian (فارسی) are included, with full right-to-left support.
Further translations are welcome via [AMOS](https://lang.moodle.org/).

## Upgrading

Replace the plugin folder with the new version (or `git pull`) and visit
*Site administration → Notifications*. See [CHANGES.md](CHANGES.md) for what changed.

## Uninstalling

*Site administration → Plugins → Plugins overview → Uninstall*. All balances, their history and
pending payment requests are deleted. Payment records kept by the payment subsystem are not removed.

## Support and bug reports

Please report bugs and request features in the
[issue tracker](https://github.com/imanirad73/moodle-local_debt/issues).
For security issues, do not open a public issue — email airid73@gmail.com instead.

## Moodle release support

| Plugin version | Moodle versions |
|---|---|
| 1.0 | 4.5 – 5.3 |

## Author

Ali Imanirad — [imanirad.ir](https://imanirad.ir)

## License

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See [LICENSE](LICENSE).

© 2025–2026 Ali Imanirad
