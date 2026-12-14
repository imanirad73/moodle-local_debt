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

$string['accessblocked'] = 'شما پرداخت سررسیدگذشته دارید. برای ادامهٔ استفاده از درس‌های سایت، لطفاً آن را پرداخت کنید.';
$string['accessheading'] = 'دسترسی';
$string['action_cancel'] = 'لغو';
$string['action_edit'] = 'ویرایش';
$string['action_waive'] = 'بخشودگی';
$string['addfee'] = 'افزودن شهریه';
$string['addinstalment'] = 'افزودن قسط دیگر';
$string['allcurrencies'] = 'همهٔ واحدهای پول';
$string['allfees'] = 'همهٔ شهریه‌ها';
$string['allowaccess'] = 'اجازهٔ دسترسی تا یک تاریخ';
$string['allowaccess_help'] = 'کاربر تا پایان روز انتخاب‌شده به سایت و درس‌ها دسترسی دارد، حتی اگر سررسید یک پرداخت گذشته باشد. بدهی او تغییر نمی‌کند و یادآوری‌ها همچنان فرستاده می‌شوند.';
$string['allowaccessuntil'] = 'اجازهٔ دسترسی تا';
$string['allowedpaths'] = 'صفحه‌های باز برای بدهکاران';
$string['allowedpaths_desc'] = 'کاربرانی که بدهی دارند، علاوه بر مسدود شدن درس‌هایشان، فقط می‌توانند این صفحه‌ها را باز کنند. هر مسیر در یک خط و نسبت به نشانی سایت. مسیری که به <code>*</code> ختم شود با همهٔ صفحه‌هایی که با آن شروع می‌شوند منطبق است و مسیری که به <code>/</code> ختم شود با صفحهٔ index آن پوشه. این صفحه‌ها همیشه باز هستند: {$a}.';
$string['allowpartial'] = 'اجازهٔ پرداخت مبلغ دلخواه';
$string['allowpartial_desc'] = 'علاوه بر پرداخت مبلغ سررسیدشده یا کل بدهی، کاربران بتوانند مبلغ دلخواه خود را وارد کنند.';
$string['alreadypaid'] = '{$a} از این بدهی پرداخت شده است. مبلغ نمی‌تواند کمتر از آن باشد.';
$string['amount'] = 'مبلغ';
$string['amountbelowpaid'] = 'مبلغ نمی‌تواند کمتر از مبلغ پرداخت‌شده باشد.';
$string['amountoutofrange'] = 'مبلغی در محدودهٔ مجاز وارد کنید.';
$string['amountoverbalance'] = 'مبلغ پرداخت نمی‌تواند بیشتر از بدهی فعلی ({$a}) باشد.';
$string['amountrange'] = 'می‌توانید مبلغی بین {$a->min} و {$a->max} پرداخت کنید.';
$string['amountreceived'] = 'مبلغ دریافتی';
$string['amountreceived_help'] = 'پرداخت به ترتیب سررسید اعمال می‌شود؛ اول بدهی‌ای که زودتر سررسید دارد.';
$string['amounttopay'] = 'مبلغ قابل پرداخت';
$string['amountwithcurrency'] = 'مبلغ ({$a})';
$string['balanceafter'] = 'مانده پس از تغییر';
$string['balanceintro'] = 'بدهی پرداخت‌نشدهٔ شما:';
$string['balanceof'] = 'بدهی {$a}';
$string['balanceupdated'] = 'بدهی به‌روزرسانی شد.';
$string['cachedef_debtors'] = 'کاربران دارای بدهی';
$string['cannotcancelpaid'] = 'بخشی از این بدهی پرداخت شده، پس نمی‌توان آن را لغو کرد. به جای آن، باقی‌مانده را ببخشید.';
$string['changeamount'] = 'پرداخت مبلغ دیگر';
$string['changedby'] = 'تغییر توسط';
$string['changepass'] = 'تغییر اجازهٔ دسترسی';
$string['chargedusers'] = 'برای {$a} کاربر بدهی ثبت شد.';
$string['chargetype'] = 'چه چیزی ثبت شود';
$string['chargetype_fee'] = 'یک شهریه';
$string['chargetype_oneoff'] = 'یک مبلغ موردی';
$string['chargeuser'] = 'ثبت بدهی';
$string['chargeusers'] = 'ثبت بدهی برای کاربران';
$string['chargeusers_help'] = 'شهریه‌ها می‌توانند به‌طور خودکار برای اعضای یک گروه سراسری (cohort) یا دانش‌آموزان یک درس ثبت شوند. برای ثبت بدهی برای کاربران دیگر، آن‌ها را در «عملیات گروهی روی کاربران» انتخاب کنید و «ثبت بدهی برای کاربران» را بزنید.';
$string['confirmcancel'] = '«{$a->title}» برای {$a->user} لغو شود؟ این گزینه برای بدهی‌ای است که اشتباه ثبت شده. در سابقه باقی می‌ماند.';
$string['confirmdeletefee'] = 'شهریهٔ «{$a}» حذف شود؟ هنوز برای کسی ثبت نشده است.';
$string['confirmremovepass'] = 'اجازهٔ دسترسی {$a} پایان یابد؟ اگر سررسید پرداختی گذشته باشد، بی‌درنگ مسدود می‌شود.';
$string['confirmwaive'] = 'باقی‌ماندهٔ «{$a->title}» ({$a->amount}) برای {$a->user} بخشیده شود؟ این گزینه برای بورسیه یا چشم‌پوشی از باقی‌مانده است.';
$string['continuetopayment'] = 'ادامه و پرداخت';
$string['currency'] = 'واحد پول';
$string['currency_desc'] = 'واحد پولی که هنگام ثبت بدهی پیشنهاد می‌شود. پرداخت آنلاین فقط برای واحدهای پولی ممکن است که درگاه‌های حساب پرداخت انتخاب‌شده از آن‌ها پشتیبانی می‌کنند.';
$string['currencyowed'] = '{$a->currency} (بدهی: {$a->amount})';
$string['dateinpast'] = 'تاریخ نمی‌تواند در گذشته باشد.';
$string['debt:exempt'] = 'حفظ دسترسی با وجود بدهی';
$string['debt:manage'] = 'ثبت بدهی برای کاربران و تغییر بدهی‌ها';
$string['debt:view'] = 'مشاهدهٔ بدهی‌ها و سابقهٔ آن‌ها';
$string['debtors'] = 'بدهی‌ها';
$string['debtreminder'] = 'شما پرداخت سررسیدگذشته دارید، به همین دلیل درس‌هایتان در دسترس نیست. {$a}';
$string['discount'] = 'تخفیف';
$string['discountgiven'] = 'به {$a} کاربر تخفیف داده شد.';
$string['discountinfo'] = 'تخفیف، مبلغ باقی‌مانده برای پرداخت را کم می‌کند. آنچه پیش‌تر پرداخت شده تغییر نمی‌کند.';
$string['discountscope'] = 'تخفیف روی';
$string['discountscope_all'] = 'همهٔ باقی‌مانده‌ها در یک واحد پول';
$string['discountscope_fee'] = 'باقی‌ماندهٔ یک شهریه';
$string['discounttype'] = 'نوع تخفیف';
$string['discounttype_amount'] = 'مبلغ ثابت';
$string['discounttype_percent'] = 'درصدی از باقی‌مانده';
$string['discountvalue'] = 'درصد یا مبلغ';
$string['discountvalue_help'] = 'برای درصد، عددی تا ۱۰۰ وارد کنید: ۲۰ یعنی ۲۰٪ از باقی‌ماندهٔ هر مورد کم شود. مبلغ ثابت از مواردی کم می‌شود که زودتر سررسید دارند.';
$string['duedate'] = 'تاریخ سررسید';
$string['duedate_help'] = 'کاربرانی که تا پایان این روز پرداخت نکنند، پس از مهلت ارفاقیِ تعیین‌شده در تنظیمات مسدود می‌شوند.';
$string['duedays'] = 'روز پس از پیوستن';
$string['duedaysafter'] = '{$a} روز پس از پیوستن';
$string['duetoday'] = 'سررسید امروز';
$string['duetype'] = 'تاریخ‌های سررسید';
$string['duetype_fixed'] = 'در تاریخ‌های ثابت، برای همه یکسان (مثلاً سال تحصیلی)';
$string['duetype_help'] = 'تاریخ‌های ثابت مناسب سال تحصیلی است: همه در تاریخ‌های یکسان پرداخت می‌کنند و کسی که دیرتر بپیوندد، اقساطی را که سررسیدشان گذشته یکجا بدهکار می‌شود. «روز پس از پیوستن» مناسب دوره‌هایی است که هر زمان دانش‌آموز ثبت‌نام کند شروع می‌شوند: هر دانش‌آموز تاریخ‌های خودش را دارد.';
$string['duetype_relative'] = 'چند روز پس از پیوستن هر کاربر (مثلاً یک دوره)';
$string['enabled'] = 'مسدودسازی دسترسی';
$string['enabled_desc'] = 'درس‌ها و دیگر صفحه‌ها برای کاربرانی که پرداخت سررسیدگذشته دارند مسدود شود. اگر خاموش باشد، بدهی‌ها همچنان نگهداری می‌شوند و قابل پرداخت هستند، اما چیزی مسدود نمی‌شود.';
$string['eventbalanceupdated'] = 'بدهی به‌روزرسانی شد';
$string['eventpaymentreceived'] = 'پرداخت آنلاین دریافت شد';
$string['fee'] = 'شهریه';
$string['fee_help'] = 'کاربرانی که این شهریه از قبل برایشان ثبت شده کنار گذاشته می‌شوند، پس انتخاب دوبارهٔ آن‌ها مشکلی ندارد.';
$string['feeactive'] = 'فعال';
$string['feeactive_help'] = 'فقط شهریه‌های فعال قابل ثبت هستند. با خاموش کردن، برای کاربرانی که بعداً می‌پیوندند ثبت نمی‌شود؛ بدهی‌های ثبت‌شده باقی می‌مانند.';
$string['feecharged'] = 'برای {$a->charged} کاربر ثبت شد. {$a->skipped} کاربر این شهریه را از قبل داشتند.';
$string['feechargednow'] = 'برای {$a} کاربر ثبت شد.';
$string['feedeleted'] = 'شهریه حذف شد.';
$string['feeinuse'] = 'این شهریه برای کاربرانی ثبت شده، پس نمی‌توان آن را حذف کرد. به جای آن غیرفعالش کنید.';
$string['feename'] = 'نام';
$string['feename_help'] = 'شهریه برای چیست، مثلاً «شهریهٔ ۱۴۰۶، پایهٔ دهم». کاربران این نام را می‌بینند.';
$string['fees'] = 'شهریه‌ها';
$string['feesaved'] = 'شهریه ذخیره شد.';
$string['feesintro'] = 'شهریه مبلغی است در یک یا چند قسط. می‌توان آن را به‌طور خودکار برای اعضای یک گروه سراسری (cohort) یا کاربرانی که در یک درس نقش مشخصی دارند ثبت کرد (شامل کسانی که بعداً می‌پیوندند)، یا آن را دستی ثبت کرد.';
$string['feeusednotice'] = 'این شهریه برای کاربرانی ثبت شده، پس واحد پول و اقساط آن دیگر قابل تغییر نیست. برای تغییر بدهی یک کاربر، موارد بدهی او را ویرایش کنید.';
$string['firstduedate'] = 'نخستین سررسید';
$string['givediscount'] = 'تخفیف دادن';
$string['gracedays'] = 'مهلت ارفاقی';
$string['gracedays_desc'] = 'کاربران پس از تاریخ سررسید تا چه مدت دسترسی خود را حفظ می‌کنند و بعد مسدود می‌شوند.';
$string['gracenone'] = 'بدون مهلت: از روز بعد از سررسید مسدود شود';
$string['hideclosed'] = 'فقط نمایش باقی‌مانده‌ها';
$string['history'] = 'سابقه';
$string['importcharges'] = 'درون‌ریزی بدهی‌ها';
$string['importcharges_help'] = 'یک فایل CSV بارگذاری کنید که هر سطر آن یک بدهی است. سطر اول نام ستون‌ها است. ستون‌های user (کاربر)، title (شرح) و amount (مبلغ) لازم‌اند. ستون‌های currency (واحد پول؛ اگر خالی باشد، واحد پیش‌فرض)، duedate (سال-ماه-روز در تقویم شما؛ اگر خالی باشد، امروز) و note (یادداشت) اختیاری‌اند. پیش از ثبت، همهٔ سطرها را می‌توانید بررسی کنید.';
$string['importconfirm'] = 'ثبت {$a} بدهی';
$string['importdone'] = '{$a} بدهی ثبت شد.';
$string['importemptyfile'] = 'فایل خالی است یا خوانده نشد.';
$string['importexample'] = 'نمونه';
$string['importinvaliddate'] = 'تاریخ سررسید «{$a}» درست نیست. به شکل سال-ماه-روز بنویسید.';
$string['importmanyusers'] = 'بیش از یک کاربر با این مشخصه پیدا شد.';
$string['importmissingcolumns'] = 'این ستون‌ها در فایل نیستند: {$a}.';
$string['importnotitle'] = 'شرح وارد نشده است.';
$string['importnouser'] = 'کاربر وارد نشده است.';
$string['importok'] = 'آماده';
$string['importpreview'] = 'بررسی فایل';
$string['importrow'] = 'سطر';
$string['importsummary'] = '{$a->valid} سطر آمادهٔ ثبت است. {$a->invalid} سطر خطا دارد و ثبت نمی‌شود.';
$string['importuserfield'] = 'شناسایی کاربران با';
$string['importuserfield_help'] = 'ستون user در فایل، کدام مشخصهٔ کاربر را دارد.';
$string['importusernotfound'] = 'کاربری پیدا نشد.';
$string['inactive'] = 'غیرفعال';
$string['instalmentamount'] = 'مبلغ';
$string['instalmentnumber'] = 'قسط {$a}';
$string['instalments'] = 'اقساط';
$string['instalmenttitle'] = '{$a->name} (قسط {$a->number} از {$a->count})';
$string['invalidaction'] = 'یک عملیات انتخاب کنید.';
$string['invalidamount'] = 'یک مبلغ معتبر وارد کنید.';
$string['invalidcurrency'] = 'یک واحد پول معتبر انتخاب کنید.';
$string['invaliddays'] = 'عدد ۰ یا بیشتر وارد کنید.';
$string['invalidpaymentrequest'] = 'این پرداخت دیگر معتبر نیست. لطفاً دوباره از صفحهٔ پرداخت شروع کنید.';
$string['invalidpercent'] = 'درصدی بیشتر از ۰ و حداکثر ۱۰۰ وارد کنید.';
$string['item'] = 'شرح';
$string['itemclosed'] = 'این بدهی قبلاً پرداخت، بخشوده یا لغو شده است.';
$string['items'] = 'موارد بدهی';
$string['itemtitle'] = 'بابت';
$string['itemtitle_help'] = 'مثلاً «کتاب» یا «اردوی مدرسه». کاربران این را می‌بینند.';
$string['latefee'] = 'دیرکرد پرداخت';
$string['latefee_fixed'] = 'مبلغ ثابت برای هر قسط';
$string['latefee_none'] = 'بدون جریمهٔ دیرکرد';
$string['latefee_percent'] = 'درصدی از مبلغ قسط';
$string['latefeedays'] = 'چند روز پس از سررسید';
$string['latefeedays_help'] = 'اگر قسطی تا این تعداد روز پس از سررسید پرداخت نشود، جریمهٔ دیرکرد ثبت می‌شود. برای هر قسط حداکثر یک جریمه ثبت می‌شود.';
$string['latefeesummary'] = 'جریمهٔ دیرکرد: {$a->value}، {$a->days} روز پس از سررسید';
$string['latefeetitle'] = 'جریمهٔ دیرکرد: {$a}';
$string['latefeetype'] = 'جریمهٔ دیرکرد';
$string['latefeetype_help'] = 'اختیاری. از کسانی که قسطی را دیر می‌پردازند جریمه گرفته شود. جریمه یک بدهی تازه است که بی‌درنگ سررسید می‌شود و خود قسط تغییر نمی‌کند. هر زمان می‌توان آن را تغییر داد و برای قسط‌هایی که از آن پس دیر شوند اعمال می‌شود.';
$string['latefeevalue'] = 'مبلغ یا درصد';
$string['locktimeout'] = 'بدهی در حال تغییر توسط درخواست دیگری است. لطفاً چند لحظه بعد دوباره تلاش کنید.';
$string['messagebody'] = 'بدهی شما در {$a->site} تغییر کرد.

{$a->change}: {$a->amount}
بدهی پرداخت‌نشده: {$a->balance}';
$string['messageprovider:balanceupdated'] = 'تغییرات بدهی شما';
$string['messageprovider:reminder'] = 'یادآوری پرداخت‌هایی که سررسیدشان نزدیک است';
$string['messagesmall'] = '{$a->change}: {$a->amount}. بدهی پرداخت‌نشده: {$a->balance}';
$string['messagesubject'] = 'بدهی شما در {$a->site} تغییر کرد';
$string['minpaymentpercent'] = 'حداقل پرداخت';
$string['minpaymentpercent_desc'] = 'کمترین بخشی از بدهی که کاربر می‌تواند در هر بار پرداخت کند، به درصد. ۰٪ یعنی هر مبلغی.';
$string['nobalance'] = 'بدهی پرداخت‌نشده‌ای وجود ندارد.';
$string['nofees'] = 'هنوز شهریه‌ای تعریف نشده است.';
$string['nofeesyet'] = 'برای ثبت یک مبلغ یکسان به صورت قسطی، ابتدا <a href="{$a}">یک شهریه بسازید</a>.';
$string['noinstalments'] = 'مبلغ دست‌کم یک قسط را وارد کنید.';
$string['noitems'] = 'برای این کاربر چیزی ثبت نشده است.';
$string['noopenitems'] = 'چیزی برای پرداخت باقی نمانده است.';
$string['note'] = 'توضیح';
$string['note_help'] = 'دلیل این تغییر، مثلاً «شهریهٔ نیم‌سال پاییز». در سابقهٔ بدهی به کارکنانی که اجازهٔ مشاهدهٔ بدهی‌ها را دارند نشان داده می‌شود.';
$string['nothingtopay'] = 'چیزی برای پرداخت وجود ندارد.';
$string['notifyoverdue'] = 'اطلاع به کاربران هنگام گذشتن سررسید';
$string['notifyoverdue_desc'] = 'وقتی تاریخ سررسید یک پرداخت گذشت، یک بار به کاربر اعلان ارسال شود.';
$string['notifyusers'] = 'اطلاع‌رسانی به کاربران';
$string['notifyusers_desc'] = 'وقتی برای کاربر بدهی ثبت می‌شود یا پرداختی ثبت می‌شود، به او اعلان ارسال شود.';
$string['numusers'] = '{$a} کاربر';
$string['ofwhichoverdue'] = '({$a} سررسیدگذشته)';
$string['onlinepaymentunavailable'] = 'پرداخت آنلاین در دسترس نیست. لطفاً برای تسویهٔ بدهی با مدیریت سایت تماس بگیرید.';
$string['openingbalance'] = 'ماندهٔ اولیه';
$string['otheramount'] = 'مبلغ';
$string['otheramount_help'] = 'پرداخت به ترتیب سررسید روی اقساط اعمال می‌شود؛ اول قسطی که زودتر سررسید دارد.';
$string['outstandingbalance'] = 'بدهی پرداخت‌نشده';
$string['overdue'] = 'سررسیدگذشته';
$string['overdueamount'] = 'سررسیدگذشته';
$string['paid'] = 'پرداخت‌شده';
$string['passremoved'] = 'اجازهٔ دسترسی پایان یافت.';
$string['passsaved'] = 'اجازهٔ دسترسی ذخیره شد.';
$string['passuntil'] = 'این کاربر تا {$a} می‌تواند از سایت استفاده کند، حتی اگر سررسید پرداختی گذشته باشد.';
$string['paymentaccount'] = 'حساب پرداخت';
$string['paymentaccount_desc'] = 'حساب پرداختی که برای پرداخت آنلاین استفاده می‌شود. در <a href="{$a}">حساب‌های پرداخت</a> یک حساب بسازید و درگاه‌ها را فعال کنید. بدون حساب، کاربران نمی‌توانند آنلاین پرداخت کنند.';
$string['paymentdescription'] = 'بدهی پرداخت‌نشده در {$a}';
$string['paymentheading'] = 'پرداخت';
$string['paymentnote'] = 'توضیح';
$string['paymentnote_help'] = 'مثلاً «نقدی، رسید ۱۰۲۴» یا «واریز بانکی ۱۲ اسفند». در سابقه نشان داده می‌شود.';
$string['paymentrecorded'] = 'پرداخت ثبت شد.';
$string['paymentthanks'] = 'سپاس‌گزاریم، پرداخت شما دریافت شد.';
$string['paynow'] = 'پرداخت آنلاین';
$string['payoption_all'] = 'کل بدهی: {$a}';
$string['payoption_due'] = 'مبلغ سررسیدشده: {$a}';
$string['payoption_next'] = 'قسط بعدی، با سررسید {$a->date}: {$a->amount}';
$string['payoption_other'] = 'مبلغ دیگر';
$string['paypagetitle'] = 'بدهی پرداخت‌نشده';
$string['paythis'] = 'پرداخت بدهی {$a}';
$string['pluginname'] = 'بدهی';
$string['privacy:metadata:core_message'] = 'این افزونه دربارهٔ تغییرات بدهی به کاربران اعلان ارسال می‌کند.';
$string['privacy:metadata:core_payment'] = 'پرداخت‌های آنلاین بدهی در زیرسیستم پرداخت ذخیره می‌شوند.';
$string['privacy:metadata:local_debt_fee'] = 'شهریه‌هایی که مدیران تعریف کرده‌اند.';
$string['privacy:metadata:local_debt_fee:timemodified'] = 'زمان آخرین تغییر شهریه.';
$string['privacy:metadata:local_debt_fee:usermodified'] = 'کاربری که آخرین بار شهریه را تغییر داد.';
$string['privacy:metadata:local_debt_item'] = 'بدهی‌های هر کاربر، به تفکیک مورد.';
$string['privacy:metadata:local_debt_item:amount'] = 'مبلغ بدهی.';
$string['privacy:metadata:local_debt_item:currency'] = 'واحد پول بدهی.';
$string['privacy:metadata:local_debt_item:discount'] = 'تخفیفی که روی آن داده شده است.';
$string['privacy:metadata:local_debt_item:duedate'] = 'تاریخ سررسید بدهی.';
$string['privacy:metadata:local_debt_item:paid'] = 'مقداری از آن که پرداخت شده.';
$string['privacy:metadata:local_debt_item:status'] = 'اینکه باز، پرداخت‌شده، بخشوده یا لغوشده است.';
$string['privacy:metadata:local_debt_item:timecreated'] = 'زمان ثبت بدهی برای کاربر.';
$string['privacy:metadata:local_debt_item:timemodified'] = 'زمان آخرین تغییر بدهی.';
$string['privacy:metadata:local_debt_item:title'] = 'اینکه بدهی بابت چیست.';
$string['privacy:metadata:local_debt_item:userid'] = 'کاربری که این بدهی را دارد.';
$string['privacy:metadata:local_debt_item:usermodified'] = 'کاربری که آخرین بار بدهی را تغییر داد.';
$string['privacy:metadata:local_debt_pass'] = 'اجازه‌های دسترسی تا یک تاریخ، با وجود پرداخت سررسیدگذشته.';
$string['privacy:metadata:local_debt_pass:note'] = 'دلیل دادن اجازه.';
$string['privacy:metadata:local_debt_pass:timecreated'] = 'زمان دادن اجازه.';
$string['privacy:metadata:local_debt_pass:timeuntil'] = 'تاریخ پایان اجازه.';
$string['privacy:metadata:local_debt_pass:userid'] = 'کاربری که اجازهٔ دسترسی دارد.';
$string['privacy:metadata:local_debt_pass:usermodified'] = 'کاربری که اجازه را داده است.';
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
$string['privacy:metadata:local_debt_txn:itemid'] = 'بدهی‌ای که تغییر به آن مربوط است.';
$string['privacy:metadata:local_debt_txn:note'] = 'دلیلی که برای تغییر ثبت شده.';
$string['privacy:metadata:local_debt_txn:paymentid'] = 'پرداخت آنلاین مربوط به این تغییر.';
$string['privacy:metadata:local_debt_txn:timecreated'] = 'زمان تغییر.';
$string['privacy:metadata:local_debt_txn:type'] = 'نوع تغییر: ثبت بدهی، پرداخت، بخشودگی یا لغو.';
$string['privacy:metadata:local_debt_txn:userid'] = 'کاربری که بدهی‌اش تغییر کرد.';
$string['privacy:metadata:local_debt_txn:usermodified'] = 'کاربری که تغییر را انجام داد.';
$string['reason'] = 'دلیل';
$string['reasonis'] = 'دلیل: {$a}';
$string['recordpayment'] = 'ثبت پرداخت';
$string['recordpayment_help'] = 'ثبت پولی که خارج از سایت دریافت شده، مثلاً نقدی یا با واریز بانکی.';
$string['recordpaymentfor'] = 'ثبت پرداخت {$a}';
$string['remaining'] = 'باقی‌مانده';
$string['reminddays'] = 'یادآوری پیش از سررسید';
$string['reminddays_desc'] = 'این تعداد روز پیش از سررسید یک پرداخت، به کاربر یادآوری ارسال شود.';
$string['reminderheading'] = 'اعلان‌ها';
$string['reminderline'] = '- {$a->title}: {$a->amount}، سررسید {$a->date}';
$string['reminderoverduebody'] = 'سررسید این پرداخت‌ها در {$a->site} گذشته است:

{$a->items}

لطفاً برای حفظ دسترسی به درس‌هایتان آن‌ها را پرداخت کنید.';
$string['reminderoverduesubject'] = 'شما در {$a->site} پرداخت سررسیدگذشته دارید';
$string['reminderupcomingbody'] = 'سررسید این پرداخت‌ها در {$a->site} نزدیک است:

{$a->items}';
$string['reminderupcomingsubject'] = 'سررسید یک پرداخت در {$a->site} نزدیک است';
$string['remindnever'] = 'یادآوری نشود';
$string['removepass'] = 'پایان دادن';
$string['selectedusers'] = 'کاربران انتخاب‌شده';
$string['settings'] = 'تنظیمات';
$string['showall'] = 'همهٔ کسانی که بدهی دارند';
$string['showclosed'] = 'نمایش موارد پرداخت‌شده، بخشوده و لغوشده';
$string['showoverdue'] = 'فقط سررسیدگذشته‌ها';
$string['status_cancelled'] = 'لغوشده';
$string['status_open'] = 'باز';
$string['status_paid'] = 'پرداخت‌شده';
$string['status_waived'] = 'بخشوده';
$string['statusblocked'] = 'سررسید یک پرداخت گذشته است، پس درس‌های شما تا پرداخت مبلغ سررسیدشده مسدود هستند.';
$string['statusnotblocked'] = 'هیچ پرداختی سررسیدگذشته نیست، پس درس‌های شما باز هستند. اگر پرداخت بعدی انجام نشود، در {$a} مسدود می‌شوند.';
$string['statuspass'] = 'سررسید یک پرداخت گذشته است، اما تا {$a} می‌توانید از درس‌های خود استفاده کنید. لطفاً پیش از آن پرداخت کنید.';
$string['supportmessage'] = 'پیام صفحهٔ پرداخت';
$string['supportmessage_desc'] = 'در صفحهٔ پرداخت به کاربران نشان داده می‌شود، مثلاً راه تماس با امور مالی یا پرداخت از طریق واریز بانکی.';
$string['system'] = 'سیستم';
$string['target_cohort'] = 'اعضای یک گروه سراسری (cohort)';
$string['target_course'] = 'کاربرانی که در یک درس نقش مشخصی دارند';
$string['target_none'] = 'هیچ‌کس به‌طور خودکار: خودم دستی ثبت می‌کنم';
$string['targetcohortof'] = 'اعضای گروه سراسری {$a}';
$string['targetcourseof'] = '{$a->role} در {$a->course}';
$string['targetmissing'] = 'گروه سراسری یا درس دیگر وجود ندارد';
$string['targetnone'] = 'ثبت دستی';
$string['targettype'] = 'ثبت خودکار برای';
$string['targettype_help'] = 'با ذخیره، برای همهٔ کسانی که شرایط را دارند فوراً ثبت می‌شود و برای کسانی که بعداً بپیوندند، هنگام پیوستن. یک شهریه هرگز دو بار برای یک نفر ثبت نمی‌شود.';
$string['taskapplylatefees'] = 'ثبت جریمه‌های دیرکرد';
$string['taskcleanuprequests'] = 'حذف درخواست‌های پرداخت پرداخت‌نشده';
$string['tasksendreminders'] = 'ارسال یادآوری پرداخت';
$string['tasksyncfees'] = 'ثبت شهریه برای اعضای جدید گروه‌های سراسری و کاربران درس‌ها';
$string['txn_cancel'] = 'لغو شد';
$string['txn_charge'] = 'ثبت بدهی';
$string['txn_discount'] = 'تخفیف';
$string['txn_edit'] = 'تغییر مبلغ';
$string['txn_manualpayment'] = 'ثبت پرداخت';
$string['txn_payment'] = 'پرداخت آنلاین';
$string['txn_set'] = 'تعیین بدهی';
$string['txn_waive'] = 'بخشیده شد';
$string['type'] = 'نوع';
$string['userbalancetitle'] = '{$a->user}: {$a->plugin}';
$string['userhasbalance'] = 'بدهی پرداخت‌نشده: {$a}';
$string['userisblocked'] = 'سررسید یک پرداخت گذشته است، پس این کاربر مسدود است.';
$string['userisexempt'] = 'این کاربر معاف است و مسدود نمی‌شود.';
$string['userscharged'] = 'کاربران';
$string['userschargedsummary'] = '{$a->users} (تسویه کامل: {$a->paidusers})';
$string['viewbalance'] = 'مشاهدهٔ بدهی';
$string['viewdetails'] = 'جزئیات';
$string['viewusers'] = 'کاربران';
$string['whopays'] = 'چه کسانی می‌پردازند';
