<?php
if (!defined('ABSPATH')) {
    exit;
}

// Source (English) pattern => Persian pattern. Used by goldash_localize_description() to show stored transaction
// descriptions in the current language, whichever of the two languages they were stored in.
return [
    'The order was refunded.' => ['سفارش بازگشت وجه داده شد.', 'refunded'],
    'A high-amount transaction was detected:

User: %1$s (ID %2$d)
Amount: %3$s
Type: %4$s
Transaction ID: %5$d

Please review it from the admin panel.' => 'یک تراکنش با مبلغ بالا شناسایی شد:

کاربر: %1$s (شناسه %2$d)
مبلغ: %3$s
نوع: %4$s
شناسه تراکنش: %5$d

لطفاً از پنل مدیریت بررسی کنید.',
    'After the refund, the wallet balance became negative (%s): the user had already spent or withdrawn part of the amount.' => 'پس از برگشت مبلغ، موجودی کیف پول منفی شد (%s): کاربر پیش‌تر بخشی از مبلغ را مصرف یا برداشت کرده است.',
    'Approved withdrawal of %1$s (fee: %2$s - deposited amount: %3$s) - Tracking code: %4$s' => 'برداشت تایید شده به مبلغ %1$s (کارمزد: %2$s - مبلغ واریزی: %3$s) - کد پیگیری: %4$s',
    'Awaiting payment' => 'در انتظار پرداخت',
    'Awaiting review' => 'در انتظار بررسی',
    'Cashback %1$s%% for %2$s (ref #%3$d) - Tracking code: %4$s' => 'کش‌بک %1$s٪ بابت %2$s (مرجع #%3$d) - کد پیگیری: %4$s',
    'Cashback of %1$s Toman was deducted from the user\'s wallet because order #%2$d was cancelled.' => 'کش‌بک %1$s تومان به دلیل لغو سفارش شماره %2$d از کیف پول کاربر برداشت شد.',
    'Cashback reversed due to cancellation/failure of order #%1$d - Tracking code: %2$s' => 'برداشت کش‌بک به دلیل لغو/ناموفق شدن سفارش شماره %1$d - کد پیگیری: %2$s',
    'Creating the wallet top-up order failed: %s' => 'ایجاد سفارش شارژ کیف پول ناموفق بود: %s',
    'Current balance: %s' => 'موجودی فعلی: %s',
    'Current display equivalent: %s' => 'معادل نمایشی فعلی: %s',
    'Deducting from the wallet for order #%1$d failed: %2$s' => 'برداشت از کیف پول برای سفارش شماره %1$d ناموفق بود: %2$s',
    'Deposit date: %s' => 'تاریخ واریز: %s',
    'Direct wallet withdrawal of %s' => 'برداشت مستقیم از کیف پول به مبلغ %s',
    'Error completing the gold purchase: %s' => 'خطا در تکمیل خرید طلا: %s',
    'Error deducting from the wallet: %s' => 'خطا در برداشت از کیف پول: %s',
    'Error topping up the wallet: %s' => 'خطا در شارژ کیف پول: %s',
    'Fee-bearing transactions summary for %s' => 'خلاصه‌ی تراکنش‌های کارمزددارِ %s',
    'Fee: %1$s (%2$.2f%%)' => 'کارمزد: %1$s (%2$.2f%%)',
    'Fee: %1$s - Payable amount: %2$s' => 'کارمزد: %1$s - مبلغ قابل واریز: %2$s',
    'From wallet: %1$s — From gateway: %2$s' => 'از کیف پول: %1$s — از درگاه پرداخت: %2$s',
    'Gold purchase order #%1$d %2$s - Tracking code: %3$s' => 'سفارش خرید طلا شماره %1$d %2$s - کد پیگیری: %3$s',
    'History summary for %s' => 'خلاصه‌ی تاریخچه‌ی %s',
    'IP address %s was blocked by an admin.' => 'IP آدرس %s توسط مدیر مسدود شد.',
    'IP address %s was unblocked.' => 'IP آدرس %s رفع مسدودی شد.',
    'Manual top-up by admin' => 'شارژ دستی توسط مدیر',
    'Manual transaction #%1$d deleted (amount: %2$s, user: %3$d) by admin' => 'حذف تراکنش دستیِ شماره %1$d (مبلغ: %2$s، کاربر: %3$d) توسط مدیر',
    'Manual withdrawal by admin' => 'برداشت دستی توسط مدیر',
    'New withdrawal request #%s' => 'درخواست برداشت جدید #%s',
    'Partial deduction for purchase of %1$s %2$s of gold (%3$s) from wallet - order #%4$d - split payment: %5$s from wallet + %6$s from gateway' => 'کسر بخشی از مبلغ خرید %1$s %2$s طلا (%3$s) از کیف پول - سفارش شماره %4$d - پرداخت ترکیبی: %5$s از کیف پول + %6$s از درگاه پرداخت',
    'Payment completed and the order is under review.' => 'پرداخت انجام شده و سفارش در حال بررسی است.',
    'Payment of %1$s via gateway for the purchase of %2$s %3$s of gold (%4$s) - order #%5$d - Tracking code: %6$s' => 'پرداخت %1$s از طریق درگاه پرداخت برای خرید %2$s %3$s طلا (%4$s) - سفارش شماره %5$d - کد پیگیری: %6$s',
    'Purchase of %1$s %2$s of gold (%3$s) - order #%4$d - split payment: %5$s from wallet + %6$s from gateway - Tracking code: %7$s' => 'خرید %1$s %2$s طلا (%3$s) - سفارش شماره %4$d - پرداخت ترکیبی: %5$s از کیف پول + %6$s از درگاه پرداخت - کد پیگیری: %7$s',
    'Purchase of %1$s %2$s of gold (%3$s) from wallet balance - Tracking code: %4$s' => 'خرید %1$s %2$s طلا (%3$s) از موجودی کیف پول - کد پیگیری: %4$s',
    'Purchase of %1$s %2$s of gold (%3$s) via payment gateway - order #%4$d - Tracking code: %5$s' => 'خرید %1$s %2$s طلا (%3$s) از طریق درگاه پرداخت - سفارش شماره %4$d - کد پیگیری: %5$s',
    'Refund due to rejected withdrawal request - Tracking code: %s' => 'بازگشت وجه به دلیل رد درخواست برداشت - کد پیگیری: %s',
    'Refund of %1$s %2$s of gold due to cancellation of order #%3$d' => 'برگشت %1$s %2$s طلا به دلیل لغو سفارش شماره %3$d',
    'Refund of %1$s %2$s of gold due to cancellation/failure of order #%3$d' => 'برگشت %1$s %2$s طلا به دلیل لغو/ناموفق شدن سفارش شماره %3$d',
    'Refund of %1$s Toman deducted from the wallet due to cancellation of order #%2$d' => 'بازگشت %1$s تومان کسرشده از کیف پول به دلیل لغو سفارش شماره %2$d',
    'Refund of %1$s Toman paid via the gateway to the wallet, due to cancellation of order #%2$d' => 'بازگشت %1$s تومانِ پرداخت‌شده از درگاه به کیف پول، به دلیل لغو سفارش شماره %2$d',
    'Refund of the amount deducted from the wallet due to cancellation/failure of order #%1$d - Tracking code: %2$s' => 'بازگشت مبلغ کسرشده از کیف پول به دلیل لغو/ناموفق شدن سفارش شماره %1$d - کد پیگیری: %2$s',
    'Refund of the amount paid via gateway to the wallet, due to cancellation/return of gold purchase order #%1$d - Tracking code: %2$s' => 'بازگشت مبلغ پرداخت‌شده از طریق درگاه پرداخت به کیف پول، به دلیل لغو/بازگشت سفارش خرید طلا شماره %1$d - کد پیگیری: %2$s',
    'Reverted to pending' => 'به حالت در انتظار برگشت',
    'Set to awaiting review' => 'در انتظار بررسی قرار گرفت',
    'The maximum allowed quantity is %s.' => 'حداکثر مقدار مجاز %s است.',
    'The maximum purchase amount is %1$s %2$s.' => 'حداکثر مقدار خرید %1$s %2$s است.',
    'The maximum top-up amount is %s.' => 'حداکثر مبلغ شارژ %s است.',
    'The maximum withdrawal amount is %s.' => 'حداکثر مبلغ برداشت %s است.',
    'The minimum allowed quantity is %s.' => 'حداقل مقدار مجاز %s است.',
    'The minimum purchase amount is %1$s %2$s.' => 'حداقل مقدار خرید %1$s %2$s است.',
    'The minimum top-up amount is %s.' => 'حداقل مبلغ شارژ %s است.',
    'The minimum withdrawal amount is %s.' => 'حداقل مبلغ برداشت %s است.',
    'The order was cancelled.' => 'سفارش لغو شد.',
    'The payment failed.' => 'پرداخت ناموفق بود.',
    'The status of wallet top-up order #%1$d changed to "%2$s"; since this is only a status change (not a formal WooCommerce refund), the wallet balance remained unchanged - Tracking code: %3$s' => 'وضعیتِ سفارشِ شارژِ کیف پول شماره %1$d به «%2$s» تغییر کرد؛ چون این صرفاً تغییرِ وضعیت است (نه استردادِ رسمی از طریق ووکامرس)، موجودیِ کیف پول دست‌نخورده باقی ماند - کد پیگیری: %3$s',
    'The transaction amount exceeds the maximum allowed (%s).' => 'مبلغ تراکنش بیشتر از حداکثر مجاز (%s) است.',
    'The user\'s gold wallet was credited with %1$s %2$s. Tracking code: %3$s' => 'کیف پول طلای کاربر به میزان %1$s %2$s شارژ شد. کد پیگیری: %3$s',
    'The user\'s wallet was credited with %1$s. Tracking code: %2$s' => 'کیف پول کاربر به مبلغ %1$s شارژ شد. کد پیگیری: %2$s',
    'Tracking code: %1$s - Amount: %2$s' => 'کد پیگیری: %1$s - مبلغ: %2$s',
    'Tracking code: %s' => 'کد پیگیری: %s',
    'Transaction #%1$d (%2$s) was flagged as suspicious because of its high amount (%3$s).' => 'تراکنش شماره %1$d (%2$s) به دلیل مبلغ بالا (%3$s) به‌عنوان مشکوک علامت‌گذاری شد.',
    'Transaction #%d details' => 'جزئیات تراکنش #%d',
    'Transaction number: %s' => 'شماره تراکنش: %s',
    'Transactions for user: %s' => 'تراکنش‌های کاربر: %s',
    'Updated: transaction number=%1$s, deposit date=%2$s, note=%3$s' => 'به‌روزرسانی: شماره تراکنش=%1$s، تاریخ واریز=%2$s، یادداشت=%3$s',
    'User #%d (deleted)' => 'کاربر #%d (حذف‌شده)',
    'User %1$s submitted a withdrawal request for %2$s. Tracking code: %3$s
Please visit the admin dashboard to review and manage it.' => 'کاربر %1$s درخواست برداشت به مبلغ %2$s ثبت کرد. کد پیگیری: %3$s
برای بررسی و مدیریت، به پیشخوان مدیریت مراجعه کنید.',
    'Wallet debit due to cancellation/refund of order #%1$d - Tracking code: %2$s' => 'برداشت کیف پول به دلیل لغو/استرداد سفارش شماره %1$d - کد پیگیری: %2$s',
    'Wallet debit due to cancellation/refund of order #%d' => 'برداشت کیف پول به دلیل لغو/استرداد سفارش %d',
    'Wallet top-up for order #%1$d failed: %2$s' => 'شارژ کیف پول برای سفارش شماره %1$d ناموفق بود: %2$s',
    'Wallet top-up from order #%1$d - Tracking code: %2$s' => 'شارژ کیف پول از سفارش %1$d - کد پیگیری: %2$s',
    'Wallet top-up from order #%1$d - Tracking code: %2$s (approved)' => 'شارژ کیف پول از سفارش شماره %1$d - کد پیگیری: %2$s (تایید شده)',
    'Wallet top-up order #%1$d - Tracking code: %2$s (awaiting payment)' => 'سفارش شارژ کیف پول شماره %1$d - کد پیگیری: %2$s (در انتظار پرداخت)',
    'Wallet withdrawal error (user %1$d): %2$s' => 'خطا در برداشت کیف پول (کاربر %1$d): %2$s',
    'Withdrawal request for %1$s (fee: %2$s - payable amount: %3$s) - Tracking code: %4$s' => 'درخواست برداشت به مبلغ %1$s (کارمزد: %2$s - مبلغ قابل واریز: %3$s) - کد پیگیری: %4$s',
    'Withdrawal request for %1$s was rejected and returned to the wallet - Tracking code: %2$s' => 'درخواست برداشت به مبلغ %1$s رد شد و به کیف پول بازگردانده شد - کد پیگیری: %2$s',
    'You exceeded the allowed number of attempts. Please try again in %d seconds.' => 'تعداد تلاش‌های شما بیش از حد مجاز بود. لطفاً %d ثانیه دیگر دوباره تلاش کنید.',
    'You have exceeded the allowed number of attempts. Please try again in %d seconds.' => 'تعداد تلاش‌های شما بیش از حد مجاز بوده است. لطفاً %d ثانیه دیگر دوباره تلاش کنید.',
    'You have reached the allowed daily transaction limit (%d transactions). Please try again tomorrow.' => 'شما به سقف مجاز تعداد تراکنش روزانه (%d مورد) رسیده‌اید. لطفاً فردا دوباره تلاش کنید.',
    'Your wallet balance is insufficient. Required amount: %1$s, current balance: %2$s. Please top up your wallet first.' => 'موجودی کیف پول شما کافی نیست. مبلغ لازم: %1$s، موجودی فعلی: %2$s. لطفاً ابتدا کیف پول خود را شارژ کنید.',
    'Your withdrawal request was rejected. Reason: %s' => 'درخواست برداشت شما رد شد. دلیل: %s',
    'failed' => 'ناموفق بود',
    'was cancelled' => 'لغو شد',
    'was refunded' => 'بازگشت داده شد',
];
