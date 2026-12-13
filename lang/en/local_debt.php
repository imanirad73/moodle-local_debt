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

$string['accessblocked'] = 'You have an outstanding balance. Please pay it to continue using the courses on this site.';
$string['accessheading'] = 'Access';
$string['action'] = 'Action';
$string['action_charge'] = 'Add a charge';
$string['action_manualpayment'] = 'Record a payment received offline';
$string['action_set'] = 'Set the balance to';
$string['action_waive'] = 'Waive the whole balance';
$string['allcurrencies'] = 'All currencies';
$string['allowedpaths'] = 'Pages open to debtors';
$string['allowedpaths_desc'] = 'Users with an outstanding balance can open only these pages, besides their courses being blocked. One path per line, relative to the site address. A path ending in <code>*</code> matches every page that starts with it; a path ending in <code>/</code> matches the index page of that folder. These are always open: {$a}.';
$string['allowpartial'] = 'Allow partial payments';
$string['allowpartial_desc'] = 'Let users pay their balance in instalments, choosing how much to pay each time.';
$string['amount'] = 'Amount';
$string['amount_help'] = 'The amount to charge, in the selected currency.';
$string['amountoutofrange'] = 'Enter an amount within the allowed range.';
$string['amountoverbalance'] = 'The payment cannot be more than the outstanding balance ({$a}).';
$string['amountrange'] = 'You can pay between {$a->min} and {$a->max}.';
$string['amounttopay'] = 'Amount to pay';
$string['balanceafter'] = 'Balance after';
$string['balanceintro'] = 'Your outstanding balance:';
$string['balanceof'] = 'Balance of {$a}';
$string['balanceupdated'] = 'The balance has been updated.';
$string['cachedef_debtors'] = 'Users with an outstanding balance';
$string['changeamount'] = 'Pay a different amount';
$string['changebalance'] = 'Change the balance';
$string['changedby'] = 'Changed by';
$string['chargedusers'] = 'The balance of {$a} user(s) has been updated.';
$string['chargeusers'] = 'Charge users';
$string['chargeusers_help'] = 'To charge users, select them in Bulk user actions and choose "Charge users".';
$string['continuetopayment'] = 'Continue to payment';
$string['currency'] = 'Currency';
$string['currency_desc'] = 'Currency proposed when charging users. Users can pay online only in currencies supported by a payment gateway of the selected payment account.';
$string['debt:exempt'] = 'Keep access while having an outstanding balance';
$string['debt:manage'] = 'Charge users and change balances';
$string['debt:view'] = 'View balances and their history';
$string['debtors'] = 'Balances';
$string['debtreminder'] = 'You have an outstanding balance, so your courses are not available. {$a}';
$string['enabled'] = 'Block access';
$string['enabled_desc'] = 'Block courses and other pages for users with an outstanding balance. When off, balances are still kept and can be paid, but nothing is blocked.';
$string['eventbalanceupdated'] = 'Balance updated';
$string['eventpaymentreceived'] = 'Online payment received';
$string['hidesettled'] = 'Hide settled balances';
$string['history'] = 'History';
$string['invalidaction'] = 'Choose an action.';
$string['invalidamount'] = 'Enter a valid amount.';
$string['invalidcurrency'] = 'Choose a valid currency.';
$string['invalidpaymentrequest'] = 'This payment is no longer valid. Please start again from the payment page.';
$string['lastchange'] = 'Last change';
$string['lastchangeon'] = 'updated {$a}';
$string['locktimeout'] = 'The balance is being changed by another request. Please try again in a moment.';
$string['messagebody'] = 'Your balance at {$a->site} has changed.

{$a->change}: {$a->amount}
Outstanding balance: {$a->balance}';
$string['messageprovider:balanceupdated'] = 'Changes to your outstanding balance';
$string['messagesmall'] = '{$a->change}: {$a->amount}. Outstanding balance: {$a->balance}';
$string['messagesubject'] = 'Your balance at {$a->site} has changed';
$string['minpaymentpercent'] = 'Minimum payment';
$string['minpaymentpercent_desc'] = 'The smallest part of the outstanding balance a user can pay at once, as a percentage. 0% means any amount.';
$string['mode'] = 'Users who already have a balance';
$string['mode_add'] = 'Add the amount to their balance';
$string['mode_help'] = 'What to do with selected users who already have a balance in this currency. Users without a balance are always charged the amount.';
$string['mode_ifnone'] = 'Leave their balance unchanged';
$string['mode_set'] = 'Replace their balance with the amount';
$string['nobalance'] = 'There is no outstanding balance.';
$string['note'] = 'Note';
$string['note_help'] = 'The reason for this change, for example "Tuition, autumn term". It is shown in the balance history to staff who can view balances.';
$string['nothingtopay'] = 'There is nothing to pay.';
$string['nothingtowaive'] = 'There is no balance to waive in this currency.';
$string['notifyusers'] = 'Notify users';
$string['notifyusers_desc'] = 'Send users a notification when they are charged or a payment is recorded.';
$string['onlinepaymentunavailable'] = 'Online payment is not available. Please contact the site administration to settle your balance.';
$string['outstandingbalance'] = 'Outstanding balance';
$string['paymentaccount'] = 'Payment account';
$string['paymentaccount_desc'] = 'Payment account used for online payments. Create one and enable gateways in <a href="{$a}">Payment accounts</a>. With no account, users cannot pay online.';
$string['paymentdescription'] = 'Outstanding balance at {$a}';
$string['paymentheading'] = 'Payment';
$string['paymentthanks'] = 'Thank you, your payment has been received.';
$string['paynow'] = 'Pay now';
$string['paypagetitle'] = 'Outstanding balance';
$string['paythis'] = 'Pay the {$a} balance';
$string['pluginname'] = 'Debt';
$string['privacy:metadata:core_message'] = 'The plugin sends notifications to users about changes to their balance.';
$string['privacy:metadata:core_payment'] = 'Online payments of balances are stored by the payment subsystem.';
$string['privacy:metadata:local_debt'] = 'Outstanding balance of each user in each currency.';
$string['privacy:metadata:local_debt:amount'] = 'The outstanding amount.';
$string['privacy:metadata:local_debt:currency'] = 'The currency of the balance.';
$string['privacy:metadata:local_debt:timecreated'] = 'When the balance was created.';
$string['privacy:metadata:local_debt:timemodified'] = 'When the balance last changed.';
$string['privacy:metadata:local_debt:userid'] = 'The user who owes the balance.';
$string['privacy:metadata:local_debt:usermodified'] = 'The user who last changed the balance.';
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
$string['privacy:metadata:local_debt_txn:note'] = 'The reason given for the change.';
$string['privacy:metadata:local_debt_txn:paymentid'] = 'The online payment of this change.';
$string['privacy:metadata:local_debt_txn:timecreated'] = 'When the change was made.';
$string['privacy:metadata:local_debt_txn:type'] = 'The kind of change: charge, payment or waiver.';
$string['privacy:metadata:local_debt_txn:userid'] = 'The user whose balance changed.';
$string['privacy:metadata:local_debt_txn:usermodified'] = 'The user who made the change.';
$string['selectedusers'] = 'Selected users';
$string['settings'] = 'Settings';
$string['showsettled'] = 'Show settled balances';
$string['supportmessage'] = 'Message on the payment page';
$string['supportmessage_desc'] = 'Shown to users on the payment page, for example how to contact the finance office or pay by bank transfer.';
$string['system'] = 'System';
$string['taskcleanuprequests'] = 'Delete unpaid payment requests';
$string['txn_charge'] = 'Charge';
$string['txn_manualpayment'] = 'Payment recorded';
$string['txn_payment'] = 'Online payment';
$string['txn_set'] = 'Balance set';
$string['txn_waive'] = 'Waived';
$string['type'] = 'Type';
$string['userbalancetitle'] = '{$a->user}: {$a->plugin}';
$string['userhasbalance'] = 'Outstanding balance: {$a}';
$string['userisexempt'] = 'This user is exempt and is not blocked.';
$string['viewbalance'] = 'View your balance';
$string['viewdetails'] = 'Details';
