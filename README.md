# Debt (`local_debt`)

> [!NOTE]
> **Beta release (MATURITY_BETA).** The plugin is feature-complete and being tested.
> Try it on a test site first and report any problems in the [issue tracker](https://github.com/imanirad73/moodle-local_debt/issues).

Define tuition and other fees, charge them to students in instalments with due dates, and block access
to courses only when a payment is overdue. Students pay online through any Moodle payment gateway and get
access back as soon as what is due is paid.

## Features

- **Fees with instalments.** A fee is an amount in one or more instalments. Instalments fall due either on
  fixed dates, the same for everybody (a school year), or a number of days after each student joins
  (courses that start whenever a student enrols).
- **Automatic charging.** A fee can be charged to the members of a cohort or to the users with a role in a
  course (for example the students of a course). People who join later are charged when they join.
  Nobody is charged the same fee twice.
- **Charging by hand.** Charge a fee or a one-off amount (books, a trip) to one user, or to many users at once
  from *Bulk user actions*.
- **Blocking only when overdue.** Users are blocked when a payment is past its due date, after an optional
  grace period, not as soon as they owe something. They are sent to a payment page from every course,
  activity and site page; the dashboard, their profile, login, site policies and the payment pages stay
  open (the list of open pages is configurable). Web services and the Moodle app are restricted in the
  same way.
- Teachers keep access to the courses they teach, and managers and site administrators are never
  blocked (capability `local/debt:exempt`).
- **Online payment** through Moodle's payment subsystem, so it works with every installed payment gateway.
  Students choose to pay what is due now (or the next instalment), the whole balance, or, if allowed,
  another amount. Payments are applied to the instalments that fall due first.
- **Optional late fees** per fee: a fixed amount or a percentage of each instalment that is still not paid a
  number of days after its due date.
- **Discounts:** a percentage or a fixed amount off what is left of a fee, or off everything a user owes in a
  currency, for one user or many users at once.
- **Temporary access:** let a blocked user keep access until a date (for example while a bank transfer
  arrives), with the reason.
- **CSV import** of charges, with a check of every row before anything is imported.
- **Per-course blocking:** a course fee can block only its own course, so a student who is late with one
  course keeps access to the rest of the site and their other courses.
- **Parents pay for their children:** a parent role can see and pay what its children owe.
- **Credit and refunds:** money paid beyond what a user owes (or paid on a cancelled charge) is kept as credit
  and used for their next charges; credit can be refunded.
- **Printable receipts** for every payment, showing what it paid for.
- **Simple tools for the finance office:** record payments received offline (cash, bank transfer), and edit,
  waive (scholarship) or cancel (charged by mistake) a single item. Every change is kept in a
  history with who made it and why.
- List of everybody who owes something, filtered by fee, currency or overdue only, with CSV/Excel download.
- Notifications when users are charged or a payment is recorded, reminders before a due date and a notice
  when a payment is overdue.
- Several currencies: each fee or charge has its own currency; the site setting gives the default.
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
| Block access | Turns blocking on or off. When off, what users owe is kept and can still be paid. |
| Grace period | How many days after a due date users keep access before they are blocked. |
| Pages open to debtors | Pages a blocked user can still open, one path per line (`/my/`, `/user/profile.php`, …). A path ending in `*` matches every page under it. Login, site policies, the payment pages, contacting site support and data privacy requests are always open. |
| Notify users | Send a notification when a user is charged or a payment is recorded. |
| Remind users before a due date | Send a reminder this many days before a payment falls due. |
| Tell users when a payment is overdue | Send a notification once when a due date has passed. |
| Currency | Currency proposed for new fees and charges. |
| Payment account | Account whose gateways are offered for online payment. Without one, users are asked to contact the site administration. |
| Allow other amounts | Besides what is due and the whole balance, let users enter the amount they pay. |
| Minimum payment | Smallest part of the balance (in %) a user can pay when entering another amount. |
| Message on the payment page | Text shown on the payment page, for example bank transfer details or office hours. |

To pay online, create a payment account in *Site administration → General → Payments → Payment accounts*,
enable a gateway for it and select it in the plugin settings.

## Usage

### Defining a fee

1. Go to *Site administration → Users → Debt → Fees* and press **Add a fee**.
2. Give it a name that students will see, for example "Tuition 2027, grade 10", and choose the currency.
3. Choose how instalments fall due:
   - **On fixed dates** for a school year: enter the amount and due date of each instalment.
     Students who join late owe the instalments that are already due at once.
   - **A number of days after each user joins** for courses: enter the amount of each instalment and
     after how many days it falls due (0 = when the student joins).
4. Choose who is charged automatically: the members of a cohort, the users with a role in a course
   (Student by default), or nobody (you charge it by hand).
5. Optionally, under **Late payment**, choose a late fee: a fixed amount or a percentage of the instalment,
   charged when an instalment is still not paid a number of days after its due date. Each instalment gets
   at most one late fee; it is a new item, due at once.
6. For a course fee, choose what an overdue payment blocks: the whole site (default) or only that course.
7. Save. Everybody who matches is charged at once, and those who join later are charged when they join.

Once users have been charged a fee, its currency and instalments are locked; its name, who pays, the late
fee, what it blocks and whether it is active can still be changed. To stop charging new users,
make the fee inactive; what users already owe is kept.

### Charging by hand

- One user: open the user from *Debt → Balances* (or *Outstanding balance* on their profile) and press
  **Charge**.
- Many users: select them in *Site administration → Users → Bulk user actions* and choose
  **Charge users** in the *Debt* group.

Choose a fee, or a one-off amount with what it is for, its currency and due date.

### Importing charges from a file

*Debt → Import charges* (or **Import charges** on the *Balances* page) reads a CSV file with one charge per
row. The first row names the columns:

| Column | Required | Content |
|---|---|---|
| `user` | Yes | The user's username, email address or ID number (chosen on the form) |
| `title` | Yes | What the charge is for |
| `amount` | Yes | The amount, for example `250` or `1250.50` |
| `currency` | No | Three-letter code; the default currency when empty |
| `duedate` | No | Year-month-day in your calendar (for example `2026-09-23`, or `1405-07-01` in the Persian calendar); today when empty |
| `note` | No | Shown in the history |

Every row is checked first and the problems are listed. Only the rows without errors are imported, after
you confirm.

### Handling payments and changes

*Site administration → Users → Debt → Balances* lists everybody who owes something, with the overdue
amount and the first due date. Open a user to:

- **Record a payment** received offline. It is applied to the items that fall due first; anything above
  what the user owes is kept as credit.
- **Edit** an item: its title, amount or due date (for example to give more time).
- **Give a discount**: a percentage of what is left, or a fixed amount, on one fee or on everything the user
  owes in a currency. A fixed amount is taken off the items that fall due first. To give many users a
  discount, select them in *Bulk user actions* and choose **Give a discount**.
- **Allow access until a date**: the user keeps access although a payment is overdue, until the end of that
  day. What they owe does not change and reminders are still sent. It can be ended at any time.
- **Waive** what is left on an item, for example for a scholarship.
- **Cancel** an item that was charged by mistake. What was already paid on it is kept as credit.
- **Refund credit**: record money paid back to the user from their credit (nothing goes through a
  payment gateway).

Credit is used automatically for the user's next charge in the same currency. Every payment has a
**Receipt** link in the history, with a print button.

Every change asks for a note or reason and is kept in the history.

### For parents

To let parents pay for their children, create a role (for example "Parent") that can be assigned in the
user context, allow `local/debt:payforchild` in it, and assign each parent that role in their child's
user context (*the child's profile → Preferences → Assign roles relative to this user*). A parent then sees
their children's balances on the *Outstanding balance* page and on each child's profile, and can pay
online for them. The receipt shows who paid.

### For students

The *Outstanding balance* page lists what a student owes, with due dates, and says whether their courses
are blocked or when they will be. A student who opens a course with a payment overdue is taken there.
They choose how much to pay, press **Pay now** and complete the payment with one of the gateways. Access
comes back right after the payment is confirmed. The same page lists their last payments, with a
receipt for each.

## Capabilities

| Capability | Description | Default roles |
|---|---|---|
| `local/debt:view` | View fees, balances and their history | Manager |
| `local/debt:manage` | Define fees, charge users, record payments and change what users owe | Manager |
| `local/debt:payforchild` | See and pay what another user owes. Given to parents in the user context of their child. | None |
| `local/debt:exempt` | Keep access while having an overdue payment. Checked in each course, so a teacher keeps access to the courses they teach but not to the courses they study in. | Manager, Teacher, Non-editing teacher |

Site administrators are always exempt.

## Scheduled tasks

| Task | Default schedule | Purpose |
|---|---|---|
| Charge late fees (`\local_debt\task\apply_late_fees`) | Daily at 01:xx | Charges the late fee of each instalment that is still not paid the set number of days after its due date. |
| Charge fees to new cohort members and course users (`\local_debt\task\sync_fees`) | Hourly | Users are normally charged when they join; this catches anybody added in a way that triggers no event. |
| Send payment reminders (`\local_debt\task\send_reminders`) | Daily at 08:xx | Reminds users before a due date and tells them when a payment is overdue, once per item. |
| Delete unpaid payment requests (`\local_debt\task\cleanup_payment_requests`) | Daily at 03:xx | Removes amounts users chose to pay but never paid, after 7 days. |

## Privacy

The plugin stores, for each user, the items they owe (what for, amount, discount, amount paid, due date and
status), the history of changes to them (amount, note and the user who made the change) with how each
payment was applied, their credit, the amounts they or someone paying for them (such as a parent) chose to
pay online, and any permission to keep access until a date (with its reason and who gave it). For fees it stores the user who last changed them. Online payments
themselves are stored by Moodle's payment subsystem.

It implements the Moodle Privacy API, so this data can be exported and deleted through the
standard data-privacy tools.

## Languages

English and Persian (فارسی) are included, with full right-to-left support.
Further translations are welcome via [AMOS](https://lang.moodle.org/).

## Upgrading

Replace the plugin folder with the new version (or `git pull`) and visit
*Site administration → Notifications*. See [CHANGES.md](CHANGES.md) for what changed.

When upgrading from 1.x, each outstanding balance becomes one item called "Opening balance" that is
already due, so nobody gains or loses access. Fees can then be defined for what users are charged next.

## Uninstalling

*Site administration → Plugins → Plugins overview → Uninstall*. All fees, the items users owe,
their history and pending payment requests are deleted. Payment records kept by the payment subsystem are not removed.

## Support and bug reports

Please report bugs and request features in the
[issue tracker](https://github.com/imanirad73/moodle-local_debt/issues).
For security issues, do not open a public issue — email airid73@gmail.com instead.

## Moodle release support

| Plugin version | Moodle versions |
|---|---|
| 2.0 | 4.5 – 5.3 |
| 1.0 | 4.5 – 5.3 |

## Author

Ali Imanirad — [imanirad.ir](https://imanirad.ir)

## License

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See [LICENSE](LICENSE).

© 2025–2026 Ali Imanirad
