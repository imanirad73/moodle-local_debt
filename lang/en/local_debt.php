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

/**
 * English strings for local_debt.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accessblocked'] = 'You have an overdue payment. Please pay it to continue using the courses on this site.';
$string['accessheading'] = 'Access';
$string['action_cancel'] = 'Cancel';
$string['action_edit'] = 'Edit';
$string['action_waive'] = 'Waive';
$string['addfee'] = 'Add a fee';
$string['addinstalment'] = 'Add another instalment';
$string['allcurrencies'] = 'All currencies';
$string['allfees'] = 'All fees';
$string['allowaccess'] = 'Allow access until a date';
$string['allowaccess_help'] = 'The user keeps access to the site and the courses until the end of the chosen day, even if a payment is overdue. What they owe does not change, and reminders are still sent.';
$string['allowaccessuntil'] = 'Allow access until';
$string['allowedpaths'] = 'Pages open to debtors';
$string['allowedpaths_desc'] = 'Users with an outstanding balance can open only these pages, besides their courses being blocked. One path per line, relative to the site address. A path ending in <code>*</code> matches every page that starts with it; a path ending in <code>/</code> matches the index page of that folder. These are always open: {$a}.';
$string['allowpartial'] = 'Allow other amounts';
$string['allowpartial_desc'] = 'Besides paying what is due or the whole balance, let users enter the amount they want to pay.';
$string['alreadypaid'] = '{$a} has already been paid on this item. The amount cannot be lower than that.';
$string['amount'] = 'Amount';
$string['amountbelowpaid'] = 'The amount cannot be lower than what has already been paid.';
$string['amountoutofrange'] = 'Enter an amount within the allowed range.';
$string['amountoverbalance'] = 'The payment cannot be more than the outstanding balance ({$a}).';
$string['amountrange'] = 'You can pay between {$a->min} and {$a->max}.';
$string['amountreceived'] = 'Amount received';
$string['amountreceived_help'] = 'The payment is applied to the items that fall due first.';
$string['amounttopay'] = 'Amount to pay';
$string['amountwithcurrency'] = 'Amount ({$a})';
$string['balanceafter'] = 'Balance after';
$string['balanceintro'] = 'Your outstanding balance:';
$string['balanceof'] = 'Balance of {$a}';
$string['balanceupdated'] = 'The balance has been updated.';
$string['cachedef_debtors'] = 'Users with an outstanding balance';
$string['cannotcancelpaid'] = 'Part of this item has been paid, so it cannot be cancelled. Waive what is left instead.';
$string['changeamount'] = 'Pay a different amount';
$string['changedby'] = 'Changed by';
$string['changepass'] = 'Change access permission';
$string['chargedusers'] = '{$a} user(s) have been charged.';
$string['chargetype'] = 'What to charge';
$string['chargetype_fee'] = 'A fee';
$string['chargetype_oneoff'] = 'A one-off amount';
$string['chargeuser'] = 'Charge';
$string['chargeusers'] = 'Charge users';
$string['chargeusers_help'] = 'Fees can charge the members of a cohort or the students of a course automatically. To charge other users, select them in Bulk user actions and choose "Charge users".';
$string['confirmcancel'] = 'Cancel "{$a->title}" for {$a->user}? Use this for a charge made by mistake. It is kept in the history.';
$string['confirmdeletefee'] = 'Delete the fee "{$a}"? Nobody has been charged it yet.';
$string['confirmremovepass'] = 'End the access permission of {$a}? If a payment is overdue, they are blocked right away.';
$string['confirmwaive'] = 'Waive what is left on "{$a->title}" ({$a->amount}) for {$a->user}? Use this for a scholarship or to write off what is left.';
$string['continuetopayment'] = 'Continue to payment';
$string['currency'] = 'Currency';
$string['currency_desc'] = 'Currency proposed when charging users. Users can pay online only in currencies supported by a payment gateway of the selected payment account.';
$string['currencyowed'] = '{$a->currency} (owes {$a->amount})';
$string['dateinpast'] = 'The date cannot be in the past.';
$string['debt:exempt'] = 'Keep access while having an outstanding balance';
$string['debt:manage'] = 'Charge users and change balances';
$string['debt:view'] = 'View balances and their history';
$string['debtors'] = 'Balances';
$string['debtreminder'] = 'You have an overdue payment, so your courses are not available. {$a}';
$string['discount'] = 'Discount';
$string['discountgiven'] = 'A discount was given to {$a} user(s).';
$string['discountinfo'] = 'A discount lowers what is left to pay. What was already paid does not change.';
$string['discountscope'] = 'Discount on';
$string['discountscope_all'] = 'Everything left to pay in a currency';
$string['discountscope_fee'] = 'What is left of a fee';
$string['discounttype'] = 'Discount type';
$string['discounttype_amount'] = 'A fixed amount';
$string['discounttype_percent'] = 'A percentage of what is left';
$string['discountvalue'] = 'Percentage or amount';
$string['discountvalue_help'] = 'For a percentage, enter a number up to 100: 20 takes 20% off what is left on each item. A fixed amount is taken off the items that fall due first.';
$string['duedate'] = 'Due date';
$string['duedate_help'] = 'Users who have not paid by the end of this day are blocked, after the grace period set in the settings.';
$string['duedays'] = 'Days after joining';
$string['duedaysafter'] = '{$a} days after joining';
$string['duetoday'] = 'Due today';
$string['duetype'] = 'Due dates';
$string['duetype_fixed'] = 'On fixed dates, the same for everybody (for example a school year)';
$string['duetype_help'] = 'Fixed dates suit a school year: everybody pays on the same dates, and somebody who joins late owes the instalments that are already due at once. Days after joining suit courses that start whenever a student enrols: each student gets their own dates.';
$string['duetype_relative'] = 'A number of days after each user joins (for example a course)';
$string['enabled'] = 'Block access';
$string['enabled_desc'] = 'Block courses and other pages for users with an overdue payment. When off, what users owe is still kept and can be paid, but nothing is blocked.';
$string['eventbalanceupdated'] = 'Balance updated';
$string['eventpaymentreceived'] = 'Online payment received';
$string['fee'] = 'Fee';
$string['fee_help'] = 'Users already charged this fee are left out, so it is safe to select them again.';
$string['feeactive'] = 'Active';
$string['feeactive_help'] = 'Only active fees can be charged. Turn this off to stop charging users who join later; what users already owe is kept.';
$string['feecharged'] = '{$a->charged} user(s) have been charged. {$a->skipped} user(s) already had this fee.';
$string['feechargednow'] = '{$a} user(s) have been charged.';
$string['feedeleted'] = 'The fee has been deleted.';
$string['feeinuse'] = 'Users have been charged this fee, so it cannot be deleted. Make it inactive instead.';
$string['feename'] = 'Name';
$string['feename_help'] = 'What the fee is for, for example "Tuition 2027, grade 10". Users see this name.';
$string['fees'] = 'Fees';
$string['feesaved'] = 'The fee has been saved.';
$string['feesintro'] = 'A fee is an amount in one or more instalments. It can be charged automatically to the members of a cohort or to the users with a role in a course, including those who join later, or charged by hand.';
$string['feeusednotice'] = 'Users have been charged this fee, so its currency and instalments can no longer change. To change what one user owes, edit their items.';
$string['firstduedate'] = 'First due date';
$string['givediscount'] = 'Give a discount';
$string['gracedays'] = 'Grace period';
$string['gracedays_desc'] = 'How long after a due date users keep access before they are blocked.';
$string['gracenone'] = 'None: block the day after the due date';
$string['hideclosed'] = 'Show only what is left to pay';
$string['history'] = 'History';
$string['importcharges'] = 'Import charges';
$string['importcharges_help'] = 'Upload a CSV file with one charge per row. The first row names the columns. user, title and amount are required. currency (the default currency when empty), duedate (year-month-day in your calendar, today when empty) and note are optional. You can check every row before anything is imported.';
$string['importconfirm'] = 'Import {$a} charge(s)';
$string['importdone'] = '{$a} charge(s) have been imported.';
$string['importemptyfile'] = 'The file is empty or could not be read.';
$string['importexample'] = 'Example';
$string['importinvaliddate'] = 'The due date "{$a}" is not valid. Use year-month-day.';
$string['importmanyusers'] = 'More than one user matches.';
$string['importmissingcolumns'] = 'The file has no column named: {$a}.';
$string['importnotitle'] = 'The title is missing.';
$string['importnouser'] = 'The user is missing.';
$string['importok'] = 'Ready';
$string['importpreview'] = 'Check the file';
$string['importrow'] = 'Row';
$string['importsummary'] = '{$a->valid} row(s) can be imported. {$a->invalid} row(s) have errors and will be skipped.';
$string['importuserfield'] = 'Users are identified by';
$string['importuserfield_help'] = 'What the user column of the file holds.';
$string['importusernotfound'] = 'No user found.';
$string['inactive'] = 'Inactive';
$string['instalmentamount'] = 'Amount';
$string['instalmentnumber'] = 'Instalment {$a}';
$string['instalments'] = 'Instalments';
$string['instalmenttitle'] = '{$a->name} (instalment {$a->number} of {$a->count})';
$string['invalidaction'] = 'Choose an action.';
$string['invalidamount'] = 'Enter a valid amount.';
$string['invalidcurrency'] = 'Choose a valid currency.';
$string['invaliddays'] = 'Enter 0 or more days.';
$string['invalidpaymentrequest'] = 'This payment is no longer valid. Please start again from the payment page.';
$string['invalidpercent'] = 'Enter a percentage greater than 0 and at most 100.';
$string['item'] = 'Item';
$string['itemclosed'] = 'This item has already been paid, waived or cancelled.';
$string['items'] = 'Items';
$string['itemtitle'] = 'What it is for';
$string['itemtitle_help'] = 'For example "Books" or "School trip". Users see this.';
$string['latefee'] = 'Late payment';
$string['latefee_fixed'] = 'A fixed amount for each instalment';
$string['latefee_none'] = 'No late fee';
$string['latefee_percent'] = 'A percentage of the instalment';
$string['latefeedays'] = 'Days after the due date';
$string['latefeedays_help'] = 'The late fee is charged when an instalment is still not paid this many days after its due date. Each instalment gets at most one late fee.';
$string['latefeesummary'] = 'Late fee: {$a->value}, {$a->days} days after the due date';
$string['latefeetitle'] = 'Late fee: {$a}';
$string['latefeetype'] = 'Late fee';
$string['latefeetype_help'] = 'Optional. Charge users who pay an instalment late. The late fee is a new item, due at once; the instalment itself does not change. It can be changed at any time and applies to instalments that become late afterwards.';
$string['latefeevalue'] = 'Amount or percentage';
$string['locktimeout'] = 'The balance is being changed by another request. Please try again in a moment.';
$string['messagebody'] = 'Your balance at {$a->site} has changed.

{$a->change}: {$a->amount}
Outstanding balance: {$a->balance}';
$string['messageprovider:balanceupdated'] = 'Changes to your outstanding balance';
$string['messageprovider:reminder'] = 'Reminders of payments falling due';
$string['messagesmall'] = '{$a->change}: {$a->amount}. Outstanding balance: {$a->balance}';
$string['messagesubject'] = 'Your balance at {$a->site} has changed';
$string['minpaymentpercent'] = 'Minimum payment';
$string['minpaymentpercent_desc'] = 'The smallest part of the outstanding balance a user can pay at once, as a percentage. 0% means any amount.';
$string['nobalance'] = 'There is no outstanding balance.';
$string['nofees'] = 'There are no fees yet.';
$string['nofeesyet'] = 'To charge the same amount in instalments, <a href="{$a}">add a fee</a> first.';
$string['noinstalments'] = 'Enter the amount of at least one instalment.';
$string['noitems'] = 'Nothing has been charged to this user.';
$string['noopenitems'] = 'Nothing is left to pay.';
$string['note'] = 'Note';
$string['note_help'] = 'The reason for this change, for example "Tuition, autumn term". It is shown in the balance history to staff who can view balances.';
$string['nothingtopay'] = 'There is nothing to pay.';
$string['notifyoverdue'] = 'Tell users when a payment is overdue';
$string['notifyoverdue_desc'] = 'Send users a notification once when the due date of a payment has passed.';
$string['notifyusers'] = 'Notify users';
$string['notifyusers_desc'] = 'Send users a notification when they are charged or a payment is recorded.';
$string['numusers'] = '{$a} user(s)';
$string['ofwhichoverdue'] = '({$a} overdue)';
$string['onlinepaymentunavailable'] = 'Online payment is not available. Please contact the site administration to settle your balance.';
$string['openingbalance'] = 'Opening balance';
$string['otheramount'] = 'Amount';
$string['otheramount_help'] = 'The payment is applied to the instalments that fall due first.';
$string['outstandingbalance'] = 'Outstanding balance';
$string['overdue'] = 'Overdue';
$string['overdueamount'] = 'Overdue';
$string['paid'] = 'Paid';
$string['passremoved'] = 'The access permission has ended.';
$string['passsaved'] = 'The access permission has been saved.';
$string['passuntil'] = 'This user may use the site until {$a}, even if a payment is overdue.';
$string['paymentaccount'] = 'Payment account';
$string['paymentaccount_desc'] = 'Payment account used for online payments. Create one and enable gateways in <a href="{$a}">Payment accounts</a>. With no account, users cannot pay online.';
$string['paymentdescription'] = 'Outstanding balance at {$a}';
$string['paymentheading'] = 'Payment';
$string['paymentnote'] = 'Note';
$string['paymentnote_help'] = 'For example "Cash, receipt 1024" or "Bank transfer of 3 March". It is shown in the history.';
$string['paymentrecorded'] = 'The payment has been recorded.';
$string['paymentthanks'] = 'Thank you, your payment has been received.';
$string['paynow'] = 'Pay now';
$string['payoption_all'] = 'The whole balance: {$a}';
$string['payoption_due'] = 'What is due now: {$a}';
$string['payoption_next'] = 'The next instalment, due {$a->date}: {$a->amount}';
$string['payoption_other'] = 'Another amount';
$string['paypagetitle'] = 'Outstanding balance';
$string['paythis'] = 'Pay the {$a} balance';
$string['pluginname'] = 'Debt';
$string['privacy:metadata:core_message'] = 'The plugin sends notifications to users about changes to their balance.';
$string['privacy:metadata:core_payment'] = 'Online payments of balances are stored by the payment subsystem.';
$string['privacy:metadata:local_debt_fee'] = 'Fees defined by managers.';
$string['privacy:metadata:local_debt_fee:timemodified'] = 'When the fee last changed.';
$string['privacy:metadata:local_debt_fee:usermodified'] = 'The user who last changed the fee.';
$string['privacy:metadata:local_debt_item'] = 'What each user owes, item by item.';
$string['privacy:metadata:local_debt_item:amount'] = 'The amount of the item.';
$string['privacy:metadata:local_debt_item:currency'] = 'The currency of the item.';
$string['privacy:metadata:local_debt_item:discount'] = 'The discount given on it.';
$string['privacy:metadata:local_debt_item:duedate'] = 'When the item falls due.';
$string['privacy:metadata:local_debt_item:paid'] = 'How much of it has been paid.';
$string['privacy:metadata:local_debt_item:status'] = 'Whether it is open, paid, waived or cancelled.';
$string['privacy:metadata:local_debt_item:timecreated'] = 'When the user was charged.';
$string['privacy:metadata:local_debt_item:timemodified'] = 'When the item last changed.';
$string['privacy:metadata:local_debt_item:title'] = 'What the item is for.';
$string['privacy:metadata:local_debt_item:userid'] = 'The user who owes the item.';
$string['privacy:metadata:local_debt_item:usermodified'] = 'The user who last changed the item.';
$string['privacy:metadata:local_debt_pass'] = 'Permissions to keep access until a date although a payment is overdue.';
$string['privacy:metadata:local_debt_pass:note'] = 'Why it was given.';
$string['privacy:metadata:local_debt_pass:timecreated'] = 'When it was given.';
$string['privacy:metadata:local_debt_pass:timeuntil'] = 'Until when it lasts.';
$string['privacy:metadata:local_debt_pass:userid'] = 'The user who may keep access.';
$string['privacy:metadata:local_debt_pass:usermodified'] = 'The user who gave it.';
$string['privacy:metadata:local_debt_payreq'] = 'Amounts users chose to pay online.';
$string['privacy:metadata:local_debt_payreq:amount'] = 'The amount chosen.';
$string['privacy:metadata:local_debt_payreq:currency'] = 'The currency of the payment.';
$string['privacy:metadata:local_debt_payreq:paymentid'] = 'The payment that paid it.';
$string['privacy:metadata:local_debt_payreq:status'] = 'Whether it has been paid.';
$string['privacy:metadata:local_debt_payreq:timecreated'] = 'When it was created.';
$string['privacy:metadata:local_debt_payreq:timemodified'] = 'When it last changed.';
$string['privacy:metadata:local_debt_payreq:userid'] = 'The user paying.';
$string['privacy:metadata:local_debt_txn'] = 'History of every change to a balance.';
$string['privacy:metadata:local_debt_txn:amount'] = 'The amount of the change.';
$string['privacy:metadata:local_debt_txn:balance'] = 'The balance after the change.';
$string['privacy:metadata:local_debt_txn:currency'] = 'The currency of the change.';
$string['privacy:metadata:local_debt_txn:itemid'] = 'The item the change is about.';
$string['privacy:metadata:local_debt_txn:note'] = 'The reason given for the change.';
$string['privacy:metadata:local_debt_txn:paymentid'] = 'The online payment of this change.';
$string['privacy:metadata:local_debt_txn:timecreated'] = 'When the change was made.';
$string['privacy:metadata:local_debt_txn:type'] = 'The kind of change: charge, payment, waiver or cancellation.';
$string['privacy:metadata:local_debt_txn:userid'] = 'The user whose balance changed.';
$string['privacy:metadata:local_debt_txn:usermodified'] = 'The user who made the change.';
$string['reason'] = 'Reason';
$string['reasonis'] = 'Reason: {$a}';
$string['recordpayment'] = 'Record a payment';
$string['recordpayment_help'] = 'Record money received outside the site, for example in cash or by bank transfer.';
$string['recordpaymentfor'] = 'Record a payment from {$a}';
$string['remaining'] = 'Left to pay';
$string['reminddays'] = 'Remind users before a due date';
$string['reminddays_desc'] = 'Send users a reminder this many days before a payment falls due.';
$string['reminderheading'] = 'Notifications';
$string['reminderline'] = '- {$a->title}: {$a->amount}, due {$a->date}';
$string['reminderoverduebody'] = 'These payments at {$a->site} are overdue:

{$a->items}

Please pay them to keep access to your courses.';
$string['reminderoverduesubject'] = 'You have an overdue payment at {$a->site}';
$string['reminderupcomingbody'] = 'These payments at {$a->site} fall due soon:

{$a->items}';
$string['reminderupcomingsubject'] = 'A payment at {$a->site} falls due soon';
$string['remindnever'] = 'Do not remind';
$string['removepass'] = 'End it';
$string['selectedusers'] = 'Selected users';
$string['settings'] = 'Settings';
$string['showall'] = 'Everybody who owes something';
$string['showclosed'] = 'Show paid, waived and cancelled items too';
$string['showoverdue'] = 'Only overdue';
$string['status_cancelled'] = 'Cancelled';
$string['status_open'] = 'Open';
$string['status_paid'] = 'Paid';
$string['status_waived'] = 'Waived';
$string['statusblocked'] = 'A payment is overdue, so your courses are blocked until you pay what is due.';
$string['statusnotblocked'] = 'Nothing is overdue, so your courses are open. If the next payment is not made, they will be blocked on {$a}.';
$string['statuspass'] = 'A payment is overdue, but you may keep using your courses until {$a}. Please pay before then.';
$string['supportmessage'] = 'Message on the payment page';
$string['supportmessage_desc'] = 'Shown to users on the payment page, for example how to contact the finance office or pay by bank transfer.';
$string['system'] = 'System';
$string['target_cohort'] = 'Members of a cohort';
$string['target_course'] = 'Users with a role in a course';
$string['target_none'] = 'Nobody automatically: I will charge it by hand';
$string['targetcohortof'] = 'Members of the cohort {$a}';
$string['targetcourseof'] = '{$a->role} in {$a->course}';
$string['targetmissing'] = 'The cohort or course no longer exists';
$string['targetnone'] = 'Charged by hand';
$string['targettype'] = 'Charge automatically to';
$string['targettype_help'] = 'When you save, everybody who matches is charged at once, and those who join later are charged when they join. Nobody is charged the same fee twice.';
$string['taskapplylatefees'] = 'Charge late fees';
$string['taskcleanuprequests'] = 'Delete unpaid payment requests';
$string['tasksendreminders'] = 'Send payment reminders';
$string['tasksyncfees'] = 'Charge fees to new cohort members and course users';
$string['txn_cancel'] = 'Cancelled';
$string['txn_charge'] = 'Charge';
$string['txn_discount'] = 'Discount';
$string['txn_edit'] = 'Amount changed';
$string['txn_manualpayment'] = 'Payment recorded';
$string['txn_payment'] = 'Online payment';
$string['txn_set'] = 'Balance set';
$string['txn_waive'] = 'Waived';
$string['type'] = 'Type';
$string['userbalancetitle'] = '{$a->user}: {$a->plugin}';
$string['userhasbalance'] = 'Outstanding balance: {$a}';
$string['userisblocked'] = 'A payment is overdue, so this user is blocked.';
$string['userisexempt'] = 'This user is exempt and is not blocked.';
$string['userscharged'] = 'Users charged';
$string['userschargedsummary'] = '{$a->users} (paid in full: {$a->paidusers})';
$string['viewbalance'] = 'View your balance';
$string['viewdetails'] = 'Details';
$string['viewusers'] = 'Users';
$string['whopays'] = 'Who pays';
