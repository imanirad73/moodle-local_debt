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
 * Persian strings for local_debt.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accessblocked'] = 'شما بدهی پرداخت‌نشده دارید. برای ادامهٔ استفاده از درس‌های سایت، لطفاً آن را پرداخت کنید.';
$string['accessheading'] = 'دسترسی';
$string['action'] = 'عملیات';
$string['action_charge'] = 'افزودن بدهی';
$string['action_manualpayment'] = 'ثبت پرداختی که خارج از سایت دریافت شده';
$string['action_set'] = 'تعیین بدهی به مبلغ';
$string['action_waive'] = 'بخشیدن کل بدهی';
$string['allcurrencies'] = 'همهٔ واحدهای پول';
$string['allowedpaths'] = 'صفحه‌های باز برای بدهکاران';
$string['allowedpaths_desc'] = 'کاربرانی که بدهی دارند، علاوه بر مسدود شدن درس‌هایشان، فقط می‌توانند این صفحه‌ها را باز کنند. هر مسیر در یک خط و نسبت به نشانی سایت. مسیری که به <code>*</code> ختم شود با همهٔ صفحه‌هایی که با آن شروع می‌شوند منطبق است و مسیری که به <code>/</code> ختم شود با صفحهٔ index آن پوشه. این صفحه‌ها همیشه باز هستند: {$a}.';
$string['allowpartial'] = 'اجازهٔ پرداخت بخشی از بدهی';
$string['allowpartial_desc'] = 'کاربران بتوانند بدهی خود را به صورت قسطی بپردازند و هر بار مبلغ پرداخت را خودشان انتخاب کنند.';
$string['amount'] = 'مبلغ';
$string['amount_help'] = 'مبلغ بدهی به واحد پول انتخاب‌شده.';
$string['amountoutofrange'] = 'مبلغی در محدودهٔ مجاز وارد کنید.';
$string['amountoverbalance'] = 'مبلغ پرداخت نمی‌تواند بیشتر از بدهی فعلی ({$a}) باشد.';
$string['amountrange'] = 'می‌توانید مبلغی بین {$a->min} و {$a->max} پرداخت کنید.';
$string['amounttopay'] = 'مبلغ قابل پرداخت';
$string['balanceafter'] = 'مانده پس از تغییر';
$string['balanceintro'] = 'بدهی پرداخت‌نشدهٔ شما:';
$string['balanceof'] = 'بدهی {$a}';
$string['balanceupdated'] = 'بدهی به‌روزرسانی شد.';
$string['cachedef_debtors'] = 'کاربران دارای بدهی';
$string['changeamount'] = 'پرداخت مبلغ دیگر';
$string['changebalance'] = 'تغییر بدهی';
$string['changedby'] = 'تغییر توسط';
$string['chargedusers'] = 'بدهی {$a} کاربر به‌روزرسانی شد.';
$string['chargeusers'] = 'ثبت بدهی برای کاربران';
$string['chargeusers_help'] = 'برای ثبت بدهی، کاربران را در «عملیات گروهی روی کاربران» انتخاب کنید و «ثبت بدهی برای کاربران» را بزنید.';
$string['continuetopayment'] = 'ادامه و پرداخت';
$string['currency'] = 'واحد پول';
$string['currency_desc'] = 'واحد پولی که هنگام ثبت بدهی پیشنهاد می‌شود. پرداخت آنلاین فقط برای واحدهای پولی ممکن است که درگاه‌های حساب پرداخت انتخاب‌شده از آن‌ها پشتیبانی می‌کنند.';
$string['debt:exempt'] = 'حفظ دسترسی با وجود بدهی';
$string['debt:manage'] = 'ثبت بدهی برای کاربران و تغییر بدهی‌ها';
$string['debt:view'] = 'مشاهدهٔ بدهی‌ها و سابقهٔ آن‌ها';
$string['debtors'] = 'بدهی‌ها';
$string['debtreminder'] = 'شما بدهی پرداخت‌نشده دارید، به همین دلیل درس‌هایتان در دسترس نیست. {$a}';
$string['enabled'] = 'مسدودسازی دسترسی';
$string['enabled_desc'] = 'درس‌ها و دیگر صفحه‌ها برای کاربرانی که بدهی دارند مسدود شود. اگر خاموش باشد، بدهی‌ها همچنان نگهداری می‌شوند و قابل پرداخت هستند، اما چیزی مسدود نمی‌شود.';
$string['eventbalanceupdated'] = 'بدهی به‌روزرسانی شد';
$string['eventpaymentreceived'] = 'پرداخت آنلاین دریافت شد';
$string['hidesettled'] = 'پنهان کردن بدهی‌های تسویه‌شده';
$string['history'] = 'سابقه';
$string['invalidaction'] = 'یک عملیات انتخاب کنید.';
$string['invalidamount'] = 'یک مبلغ معتبر وارد کنید.';
$string['invalidcurrency'] = 'یک واحد پول معتبر انتخاب کنید.';
$string['invalidpaymentrequest'] = 'این پرداخت دیگر معتبر نیست. لطفاً دوباره از صفحهٔ پرداخت شروع کنید.';
$string['lastchange'] = 'آخرین تغییر';
$string['lastchangeon'] = 'به‌روزرسانی در {$a}';
$string['locktimeout'] = 'بدهی در حال تغییر توسط درخواست دیگری است. لطفاً چند لحظه بعد دوباره تلاش کنید.';
$string['messagebody'] = 'بدهی شما در {$a->site} تغییر کرد.

{$a->change}: {$a->amount}
بدهی پرداخت‌نشده: {$a->balance}';
$string['messageprovider:balanceupdated'] = 'تغییرات بدهی شما';
$string['messagesmall'] = '{$a->change}: {$a->amount}. بدهی پرداخت‌نشده: {$a->balance}';
$string['messagesubject'] = 'بدهی شما در {$a->site} تغییر کرد';
$string['minpaymentpercent'] = 'حداقل پرداخت';
$string['minpaymentpercent_desc'] = 'کمترین بخشی از بدهی که کاربر می‌تواند در هر بار پرداخت کند، به درصد. ۰٪ یعنی هر مبلغی.';
$string['mode'] = 'کاربرانی که از قبل بدهی دارند';
$string['mode_add'] = 'مبلغ به بدهی فعلی‌شان اضافه شود';
$string['mode_help'] = 'با کاربران انتخاب‌شده‌ای که از قبل در این واحد پول بدهی دارند چه شود. برای کاربرانی که بدهی ندارند همیشه همین مبلغ ثبت می‌شود.';
$string['mode_ifnone'] = 'بدهی‌شان تغییر نکند';
$string['mode_set'] = 'بدهی‌شان با این مبلغ جایگزین شود';
$string['nobalance'] = 'بدهی پرداخت‌نشده‌ای وجود ندارد.';
$string['note'] = 'توضیح';
$string['note_help'] = 'دلیل این تغییر، مثلاً «شهریهٔ نیم‌سال پاییز». در سابقهٔ بدهی به کارکنانی که اجازهٔ مشاهدهٔ بدهی‌ها را دارند نشان داده می‌شود.';
$string['nothingtopay'] = 'چیزی برای پرداخت وجود ندارد.';
$string['nothingtowaive'] = 'در این واحد پول بدهی‌ای برای بخشیدن وجود ندارد.';
$string['notifyusers'] = 'اطلاع‌رسانی به کاربران';
$string['notifyusers_desc'] = 'وقتی برای کاربر بدهی ثبت می‌شود یا پرداختی ثبت می‌شود، به او اعلان ارسال شود.';
$string['onlinepaymentunavailable'] = 'پرداخت آنلاین در دسترس نیست. لطفاً برای تسویهٔ بدهی با مدیریت سایت تماس بگیرید.';
$string['outstandingbalance'] = 'بدهی پرداخت‌نشده';
$string['paymentaccount'] = 'حساب پرداخت';
$string['paymentaccount_desc'] = 'حساب پرداختی که برای پرداخت آنلاین استفاده می‌شود. در <a href="{$a}">حساب‌های پرداخت</a> یک حساب بسازید و درگاه‌ها را فعال کنید. بدون حساب، کاربران نمی‌توانند آنلاین پرداخت کنند.';
$string['paymentdescription'] = 'بدهی پرداخت‌نشده در {$a}';
$string['paymentheading'] = 'پرداخت';
$string['paymentthanks'] = 'سپاس‌گزاریم، پرداخت شما دریافت شد.';
$string['paynow'] = 'پرداخت آنلاین';
$string['paypagetitle'] = 'بدهی پرداخت‌نشده';
$string['paythis'] = 'پرداخت بدهی {$a}';
$string['pluginname'] = 'بدهی';
$string['privacy:metadata:core_message'] = 'این افزونه دربارهٔ تغییرات بدهی به کاربران اعلان ارسال می‌کند.';
$string['privacy:metadata:core_payment'] = 'پرداخت‌های آنلاین بدهی در زیرسیستم پرداخت ذخیره می‌شوند.';
$string['privacy:metadata:local_debt'] = 'بدهی پرداخت‌نشدهٔ هر کاربر در هر واحد پول.';
$string['privacy:metadata:local_debt:amount'] = 'مبلغ بدهی.';
$string['privacy:metadata:local_debt:currency'] = 'واحد پول بدهی.';
$string['privacy:metadata:local_debt:timecreated'] = 'زمان ایجاد بدهی.';
$string['privacy:metadata:local_debt:timemodified'] = 'زمان آخرین تغییر بدهی.';
$string['privacy:metadata:local_debt:userid'] = 'کاربر بدهکار.';
$string['privacy:metadata:local_debt:usermodified'] = 'کاربری که آخرین بار بدهی را تغییر داد.';
$string['privacy:metadata:local_debt_payreq'] = 'مبالغی که کاربران برای پرداخت آنلاین انتخاب کرده‌اند.';
$string['privacy:metadata:local_debt_payreq:amount'] = 'مبلغ انتخاب‌شده.';
$string['privacy:metadata:local_debt_payreq:currency'] = 'واحد پول پرداخت.';
$string['privacy:metadata:local_debt_payreq:paymentid'] = 'پرداختی که این مبلغ را پرداخت کرد.';
$string['privacy:metadata:local_debt_payreq:status'] = 'اینکه پرداخت شده است یا نه.';
$string['privacy:metadata:local_debt_payreq:timecreated'] = 'زمان ایجاد.';
$string['privacy:metadata:local_debt_payreq:timemodified'] = 'زمان آخرین تغییر.';
$string['privacy:metadata:local_debt_payreq:userid'] = 'کاربر پرداخت‌کننده.';
$string['privacy:metadata:local_debt_txn'] = 'سابقهٔ همهٔ تغییرات بدهی.';
$string['privacy:metadata:local_debt_txn:amount'] = 'مبلغ تغییر.';
$string['privacy:metadata:local_debt_txn:balance'] = 'مانده پس از تغییر.';
$string['privacy:metadata:local_debt_txn:currency'] = 'واحد پول تغییر.';
$string['privacy:metadata:local_debt_txn:note'] = 'دلیلی که برای تغییر ثبت شده.';
$string['privacy:metadata:local_debt_txn:paymentid'] = 'پرداخت آنلاین مربوط به این تغییر.';
$string['privacy:metadata:local_debt_txn:timecreated'] = 'زمان تغییر.';
$string['privacy:metadata:local_debt_txn:type'] = 'نوع تغییر: بدهی، پرداخت یا بخشش.';
$string['privacy:metadata:local_debt_txn:userid'] = 'کاربری که بدهی‌اش تغییر کرد.';
$string['privacy:metadata:local_debt_txn:usermodified'] = 'کاربری که تغییر را انجام داد.';
$string['selectedusers'] = 'کاربران انتخاب‌شده';
$string['settings'] = 'تنظیمات';
$string['showsettled'] = 'نمایش بدهی‌های تسویه‌شده';
$string['supportmessage'] = 'پیام صفحهٔ پرداخت';
$string['supportmessage_desc'] = 'در صفحهٔ پرداخت به کاربران نشان داده می‌شود، مثلاً راه تماس با امور مالی یا پرداخت از طریق واریز بانکی.';
$string['system'] = 'سیستم';
$string['taskcleanuprequests'] = 'حذف درخواست‌های پرداخت پرداخت‌نشده';
$string['txn_charge'] = 'ثبت بدهی';
$string['txn_manualpayment'] = 'ثبت پرداخت';
$string['txn_payment'] = 'پرداخت آنلاین';
$string['txn_set'] = 'تعیین بدهی';
$string['txn_waive'] = 'بخشیده شد';
$string['type'] = 'نوع';
$string['userbalancetitle'] = '{$a->user}: {$a->plugin}';
$string['userhasbalance'] = 'بدهی پرداخت‌نشده: {$a}';
$string['userisexempt'] = 'این کاربر معاف است و مسدود نمی‌شود.';
$string['viewbalance'] = 'مشاهدهٔ بدهی';
$string['viewdetails'] = 'جزئیات';
