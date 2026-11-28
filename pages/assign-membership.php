
<?php
require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();

$conn->set_charset("utf8mb4");

// تابع امن برای نمایش اطلاعات
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';

$memberId = 0;
$planId = 0;
$price = '';
$paymentMethod = 'cash';

$defaultDate = date('Y-m-d');
$defaultJalaliDate = Jalalian::now()->format('Y/m/d');

$startDate = $defaultDate;
$startDateDisplay = $defaultJalaliDate;

// ثبت عضویت
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $memberId = (int)($_POST['member_id'] ?? 0);
    $planId = (int)($_POST['plan_id'] ?? 0);
    $startDate = trim($_POST['start_date'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'cash';

    // تبدیل تاریخ میلادی به شمسی برای نمایش مجدد در صورت خطا
    try {
        $tempDate = DateTime::createFromFormat('!Y-m-d', $startDate);
        $dateErrors = DateTime::getLastErrors();

        if (
            $tempDate &&
            $tempDate->format('Y-m-d') === $startDate &&
            ($dateErrors === false ||
                ($dateErrors['warning_count'] === 0 &&
                 $dateErrors['error_count'] === 0))
        ) {
            $startDateDisplay = Jalalian::fromDateTime($tempDate)->format('Y/m/d');
        }
    } catch (Throwable $e) {
        $startDateDisplay = $defaultJalaliDate;
    }

    // بررسی CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
        $messageType = 'error';

    } else {

        $allowedMethods = ['cash', 'card', 'online'];

        // اعتبارسنجی تاریخ
        $dateObject = DateTime::createFromFormat('!Y-m-d', $startDate);
        $dateErrors = DateTime::getLastErrors();

        $validDate = $dateObject &&
            $dateObject->format('Y-m-d') === $startDate &&
            ($dateErrors === false ||
                ($dateErrors['warning_count'] === 0 &&
                 $dateErrors['error_count'] === 0));

        // اعتبارسنجی مبلغ
        $validPrice = is_numeric($price) &&
            is_finite((float)$price) &&
            (float)$price >= 0;

        if (
            $memberId <= 0 ||
            $planId <= 0 ||
            !in_array($paymentMethod, $allowedMethods, true) ||
            !$validPrice ||
            !$validDate
        ) {
            $message = 'لطفاً اطلاعات را به‌درستی وارد کنید.';
            $messageType = 'error';

        } else {

            $transactionStarted = false;

            try {

                $conn->begin_transaction();
                $transactionStarted = true;

                // بررسی و قفل عضو
                $memberStmt = $conn->prepare(
                    "SELECT Member_ID
                     FROM members
                     WHERE Member_ID = ?
                     FOR UPDATE"
                );

                $memberStmt->bind_param("i", $memberId);
                $memberStmt->execute();

                $member = $memberStmt->get_result()->fetch_assoc();
                $memberStmt->close();

                if (!$member) {
                    throw new Exception('عضو انتخاب‌شده وجود ندارد.');
                }

                // بررسی و قفل پلن
                $planStmt = $conn->prepare(
                    "SELECT DurationDays, Price
                     FROM membership_plans
                     WHERE Plan_ID = ? AND IsActive = 1
                     FOR UPDATE"
                );

                $planStmt->bind_param("i", $planId);
                $planStmt->execute();

                $plan = $planStmt->get_result()->fetch_assoc();
                $planStmt->close();

                if (!$plan) {
                    throw new Exception('پلن انتخاب‌شده معتبر یا فعال نیست.');
                }

                // بررسی مدت پلن
                $duration = (int)$plan['DurationDays'];

                if ($duration <= 0) {
                    throw new Exception('مدت پلن انتخاب‌شده معتبر نیست.');
                }

                // محاسبه تاریخ پایان
                $start = new DateTimeImmutable($startDate);

                $end = $start->modify('+' . ($duration - 1) . ' days');

                $endDate = $end->format('Y-m-d');

                // اگر مبلغ صفر وارد شود، مبلغ اصلی پلن ثبت می‌شود
                $finalPrice = (float)$price;

                if ($finalPrice == 0) {
                    $finalPrice = (float)$plan['Price'];
                }

                if (!is_finite($finalPrice) || $finalPrice < 0) {
                    throw new Exception('مبلغ پرداختی معتبر نیست.');
                }

                // جلوگیری از تداخل با اشتراک فعال قبلی
                $overlapStmt = $conn->prepare(
                    "SELECT Subscription_ID
                     FROM member_subscriptions
                     WHERE Member_ID = ?
                       AND Status = 'active'
                       AND StartDate <= ?
                       AND EndDate >= ?
                     LIMIT 1
                     FOR UPDATE"
                );

                $overlapStmt->bind_param(
                    "iss",
                    $memberId,
                    $endDate,
                    $startDate
                );

                $overlapStmt->execute();

                $overlap = $overlapStmt->get_result()->fetch_assoc();
                $overlapStmt->close();

                if ($overlap) {
                    throw new Exception(
                        'این عضو در بازه انتخاب‌شده اشتراک فعال دارد. ابتدا تاریخ پایان اشتراک قبلی را بررسی کنید.'
                    );
                }

                // ثبت اشتراک
                $subscriptionStmt = $conn->prepare(
                    "INSERT INTO member_subscriptions
                     (Member_ID, Plan_ID, StartDate, EndDate, Price, Status)
                     VALUES (?, ?, ?, ?, ?, 'active')"
                );

                $subscriptionStmt->bind_param(
                    "iissd",
                    $memberId,
                    $planId,
                    $startDate,
                    $endDate,
                    $finalPrice
                );

                $subscriptionStmt->execute();

                $subscriptionId = $conn->insert_id;

                $subscriptionStmt->close();

                if ($subscriptionId <= 0) {
                    throw new Exception('ثبت اشتراک انجام نشد.');
                }

                // ثبت پرداخت با تاریخ واقعی پرداخت
                $paymentDate = date('Y-m-d');

                $paymentType = 'subscription';
                $description = 'پرداخت بابت ثبت پلن عضویت';

                $paymentStmt = $conn->prepare(
                    "INSERT INTO payments
                     (
                         Amount,
                         PaymentDate,
                         Member_ID,
                         PaymentMethod,
                         PaymentType,
                         Subscription_ID,
                         ServicePurchase_ID,
                         Description
                     )
                     VALUES (?, ?, ?, ?, ?, ?, NULL, ?)"
                );

                $paymentStmt->bind_param(
                    "dsissis",
                    $finalPrice,
                    $paymentDate,
                    $memberId,
                    $paymentMethod,
                    $paymentType,
                    $subscriptionId,
                    $description
                );

                $paymentStmt->execute();
                $paymentStmt->close();

                // تأیید نهایی تراکنش
                $conn->commit();
                $transactionStarted = false;

                $jalaliEndDate = Jalalian::fromDateTime($end)->format('Y/m/d');

                $message = 'اشتراک با موفقیت ثبت شد. تاریخ پایان: ' . $jalaliEndDate;
                $messageType = 'success';

                // پاک کردن مقادیر فرم بعد از ثبت موفق
                $memberId = 0;
                $planId = 0;
                $price = '';
                $paymentMethod = 'cash';

                $startDate = $defaultDate;
                $startDateDisplay = $defaultJalaliDate;

                // تولید توکن جدید
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (Throwable $e) {

                if ($transactionStarted) {
                    $conn->rollback();
                }

                error_log('Assign Membership Error: ' . $e->getMessage());

                // نمایش پیام مشخص برای خطای تداخل اشتراک
                if (
                    strpos($e->getMessage(), 'اشتراک فعال دارد') !== false
                ) {
                    $message = $e->getMessage();
                } else {
                    $message = 'در ثبت اشتراک یا پرداخت مشکلی رخ داد. اطلاعات را بررسی کنید و دوباره تلاش کنید.';
                }

                $messageType = 'error';
            }
        }
    }
}

// دریافت اعضا
$members = $conn->query(
    "SELECT Member_ID, FirstName, PhoneNumber
     FROM members
     ORDER BY FirstName"
);

// دریافت پلن‌های فعال
$plans = $conn->query(
    "SELECT Plan_ID, PlanName, DurationDays, Price
     FROM membership_plans
     WHERE IsActive = 1
     ORDER BY PlanName"
);

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';
?>

<!-- استایل تقویم شمسی -->
<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css"
>

<div class="content">

    <div class="page-heading">
        <div>
            <h2>ثبت عضویت جدید</h2>
            <p>ثبت پلن عضویت و پرداخت عضو در باشگاه Gym Pro</p>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">

            <?php if ($message): ?>
                <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-danger' ?>">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <div class="alert alert-info mb-4">
                در این بخش می‌توانید برای عضو انتخاب‌شده پلن عضویت ثبت کنید.
                تاریخ شروع با تقویم شمسی انتخاب می‌شود و تاریخ پایان به‌صورت خودکار محاسبه خواهد شد.
            </div>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <div class="row">

                    <!-- انتخاب عضو -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">انتخاب عضو</label>

                        <select name="member_id" class="form-select" required>
                            <option value="">یک عضو انتخاب کنید</option>

                            <?php if ($members): ?>
                                <?php while ($member = $members->fetch_assoc()): ?>
                                    <option
                                        value="<?= (int)$member['Member_ID'] ?>"
                                        <?= $memberId == $member['Member_ID'] ? 'selected' : '' ?>
                                    >
                                        <?= e($member['FirstName']) ?>
                                        -
                                        <?= e($member['PhoneNumber'] ?? '') ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>
                    </div>

                    <!-- انتخاب پلن -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">انتخاب پلن عضویت</label>

                        <select
                            name="plan_id"
                            id="plan_id"
                            class="form-select"
                            required
                        >
                            <option value="">یک پلن انتخاب کنید</option>

                            <?php if ($plans): ?>
                                <?php while ($plan = $plans->fetch_assoc()): ?>
                                    <option
                                        value="<?= (int)$plan['Plan_ID'] ?>"
                                        data-price="<?= e($plan['Price']) ?>"
                                        data-duration="<?= (int)$plan['DurationDays'] ?>"
                                        <?= $planId == $plan['Plan_ID'] ? 'selected' : '' ?>
                                    >
                                        <?= e($plan['PlanName']) ?>
                                        -
                                        <?= (int)$plan['DurationDays'] ?> روز
                                        -
                                        <?= number_format((float)$plan['Price']) ?> تومان
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>
                    </div>

                    <!-- تاریخ شروع -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">تاریخ شروع عضویت (شمسی)</label>

                        <input
                            type="text"
                            id="start_date_display"
                            class="form-control jalali-date"
                            value="<?= e($startDateDisplay) ?>"
                            placeholder="انتخاب تاریخ شمسی"
                            autocomplete="off"
                            readonly
                            required
                        >

                        <input
                            type="hidden"
                            name="start_date"
                            id="start_date"
                            value="<?= e($startDate) ?>"
                        >
                    </div>

                    <!-- تاریخ پایان -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">تاریخ پایان عضویت</label>

                        <div
                            id="end_date_preview"
                            class="form-control bg-light"
                            style="min-height:45px; padding-top:10px;"
                        >
                            ابتدا یک پلن انتخاب کنید.
                        </div>
                    </div>

                    <!-- مبلغ -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">مبلغ پرداختی (تومان)</label>

                        <input
                            type="number"
                            name="price"
                            id="price"
                            class="form-control"
                            min="0"
                            step="1000"
                            placeholder="مبلغ پلن به‌صورت خودکار وارد می‌شود"
                            value="<?= e($price) ?>"
                            required
                        >

                        <small class="text-muted">
                            در صورت وارد کردن صفر، مبلغ اصلی پلن ثبت می‌شود.
                        </small>
                    </div>

                    <!-- روش پرداخت -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">روش پرداخت</label>

                        <select name="payment_method" class="form-select" required>
                            <option
                                value="cash"
                                <?= $paymentMethod === 'cash' ? 'selected' : '' ?>
                            >
                                نقدی
                            </option>

                            <option
                                value="card"
                                <?= $paymentMethod === 'card' ? 'selected' : '' ?>
                            >
                                کارت‌خوان
                            </option>

                            <option
                                value="online"
                                <?= $paymentMethod === 'online' ? 'selected' : '' ?>
                            >
                                آنلاین
                            </option>
                        </select>
                    </div>

                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle"></i>
                        ثبت عضویت و پرداخت
                    </button>

                    <a href="../dashboard.php" class="btn btn-secondary px-4">
                        <i class="bi bi-arrow-right"></i>
                        بازگشت به داشبورد
                    </a>

                </div>

            </form>

        </div>
    </div>

</div>

<!-- کتابخانه‌های تقویم شمسی -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

<script>
const planSelect = document.getElementById('plan_id');
const priceInput = document.getElementById('price');
const startDateHidden = document.getElementById('start_date');
const startDateDisplay = document.getElementById('start_date_display');
const endDatePreview = document.getElementById('end_date_preview');

// تبدیل تاریخ انتخاب‌شده به فرمت میلادی
function formatGregorian(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

// محاسبه و نمایش تاریخ پایان
function updateEndDate() {

    const selected = planSelect.options[planSelect.selectedIndex];

    const duration = parseInt(selected.dataset.duration || 0);

    if (!duration || !startDateHidden.value) {
        endDatePreview.textContent = 'ابتدا یک پلن انتخاب کنید.';
        return;
    }

    const parts = startDateHidden.value.split('-').map(Number);

    if (parts.length !== 3 || parts.some(isNaN)) {
        endDatePreview.textContent = 'تاریخ شروع معتبر نیست.';
        return;
    }

    const start = new Date(
        parts[0],
        parts[1] - 1,
        parts[2]
    );

    const end = new Date(
        start.getFullYear(),
        start.getMonth(),
        start.getDate() + duration - 1
    );

    const jalaliEnd = new persianDate(end).format('YYYY/MM/DD');

    endDatePreview.textContent =
        jalaliEnd + ' (مدت عضویت: ' + duration + ' روز)';
}

// تغییر پلن
planSelect.addEventListener('change', function () {

    const selected = this.options[this.selectedIndex];

    if (selected.value && selected.dataset.price !== undefined) {
        priceInput.value = selected.dataset.price;
    } else {
        priceInput.value = '';
    }

    updateEndDate();
});

// راه‌اندازی تقویم شمسی
$(document).ready(function () {

    if (typeof $.fn.persianDatepicker !== 'function') {
        console.error('تقویم شمسی بارگذاری نشد.');
        return;
    }

    $('#start_date_display').persianDatepicker({

        format: 'YYYY/MM/DD',

        initialValue: false,

        autoClose: true,

        observer: true,

        calendar: {
            persian: {
                locale: 'fa',
                leapYearMode: 'astronomical'
            }
        },

        onSelect: function (unix) {

            const selectedDate = new Date(unix);

            startDateHidden.value = formatGregorian(selectedDate);

            updateEndDate();
        }
    });

    updateEndDate();
});
</script>

<?php include '../includes/footer.php'; ?>
