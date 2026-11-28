<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();

$conn->set_charset("utf8mb4");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'error';

$subscriptionId = (int)($_GET['id'] ?? 0);

if ($subscriptionId <= 0) {
    die('شناسه عضویت معتبر نیست.');
}

// دریافت عضویت قبلی
$sourceStmt = $conn->prepare("
    SELECT
        ms.*,
        m.FirstName,
        m.PhoneNumber
    FROM member_subscriptions ms
    INNER JOIN members m ON m.Member_ID = ms.Member_ID
    WHERE ms.Subscription_ID = ?
");

$sourceStmt->bind_param("i", $subscriptionId);
$sourceStmt->execute();

$source = $sourceStmt->get_result()->fetch_assoc();
$sourceStmt->close();

if (!$source) {
    die('عضویت موردنظر پیدا نشد.');
}

$sourceStatus = strtolower(trim($source['Status'] ?? ''));

if (in_array($sourceStatus, ['cancelled', 'canceled'], true)) {
    die('عضویت لغوشده قابل تمدید نیست.');
}

$today = date('Y-m-d');
$sourceEndDate = $source['EndDate'];

// اگر تاریخ پایان گذشته باشد، امکان انتخاب تاریخ شروع وجود دارد.
$isExpired = $sourceEndDate < $today;

// عضویت معتبر یا آینده‌دار: شروع از روز بعد پایان قبلی
if (!$isExpired) {
    $nextStart = (new DateTimeImmutable($sourceEndDate))
        ->modify('+1 day')
        ->format('Y-m-d');
} else {
    $nextStart = $today;
}

$startDate = $nextStart;
$startDateDisplay = Jalalian::fromDateTime(
    new DateTime($startDate)
)->format('Y/m/d');

$planId = (int)$source['Plan_ID'];
$price = '';
$paymentMethod = 'cash';

// ثبت تمدید
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $planId = (int)($_POST['plan_id'] ?? 0);
    $price = trim($_POST['price'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'cash';

    if ($isExpired) {
        $startDate = trim($_POST['start_date'] ?? '');

        try {
            $tempDate = DateTime::createFromFormat('!Y-m-d', $startDate);
            $errors = DateTime::getLastErrors();

            if (
                $tempDate &&
                $tempDate->format('Y-m-d') === $startDate &&
                ($errors === false ||
                    ($errors['warning_count'] === 0 &&
                     $errors['error_count'] === 0))
            ) {
                $startDateDisplay = Jalalian::fromDateTime($tempDate)
                    ->format('Y/m/d');
            }
        } catch (Throwable $e) {
            $startDate = '';
        }
    }

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';

    } elseif (
        $planId <= 0 ||
        !in_array($paymentMethod, ['cash', 'card', 'online'], true) ||
        !is_numeric($price) ||
        !is_finite((float)$price) ||
        (float)$price < 0
    ) {
        $message = 'لطفاً اطلاعات را به‌درستی وارد کنید.';

    } else {

        $validDate = false;

        if ($isExpired) {
            $dateObject = DateTime::createFromFormat('!Y-m-d', $startDate);
            $dateErrors = DateTime::getLastErrors();

            $validDate = $dateObject &&
                $dateObject->format('Y-m-d') === $startDate &&
                ($dateErrors === false ||
                    ($dateErrors['warning_count'] === 0 &&
                     $dateErrors['error_count'] === 0));
        } else {
            // تاریخ عضویت معتبر قابل تغییر نیست.
            $startDate = $nextStart;
            $validDate = true;
        }

        if (!$validDate) {
            $message = 'تاریخ شروع عضویت معتبر نیست.';

        } else {

            $transactionStarted = false;

            try {

                $conn->begin_transaction();
                $transactionStarted = true;

                // قفل و بررسی عضو
                $memberId = (int)$source['Member_ID'];

                $memberStmt = $conn->prepare("
                    SELECT Member_ID
                    FROM members
                    WHERE Member_ID = ?
                    FOR UPDATE
                ");

                $memberStmt->bind_param("i", $memberId);
                $memberStmt->execute();

                $member = $memberStmt->get_result()->fetch_assoc();
                $memberStmt->close();

                if (!$member) {
                    throw new Exception('عضو پیدا نشد.');
                }

                // بررسی و قفل عضویت قبلی
                $lockStmt = $conn->prepare("
                    SELECT Subscription_ID, EndDate, Status
                    FROM member_subscriptions
                    WHERE Subscription_ID = ?
                      AND Member_ID = ?
                    FOR UPDATE
                ");

                $lockStmt->bind_param("ii", $subscriptionId, $memberId);
                $lockStmt->execute();

                $lockedSource = $lockStmt->get_result()->fetch_assoc();
                $lockStmt->close();

                if (!$lockedSource) {
                    throw new Exception('عضویت قبلی پیدا نشد.');
                }

                if (in_array(
                    strtolower(trim($lockedSource['Status'] ?? '')),
                    ['cancelled', 'canceled'],
                    true
                )) {
                    throw new Exception('عضویت لغوشده قابل تمدید نیست.');
                }

                // بررسی پلن جدید
                $planStmt = $conn->prepare("
                    SELECT DurationDays, Price
                    FROM membership_plans
                    WHERE Plan_ID = ?
                      AND IsActive = 1
                    FOR UPDATE
                ");

                $planStmt->bind_param("i", $planId);
                $planStmt->execute();

                $plan = $planStmt->get_result()->fetch_assoc();
                $planStmt->close();

                if (!$plan) {
                    throw new Exception('پلن انتخاب‌شده معتبر یا فعال نیست.');
                }

                $duration = (int)$plan['DurationDays'];

                if ($duration <= 0) {
                    throw new Exception('مدت پلن معتبر نیست.');
                }

                // محاسبه تاریخ پایان
                $start = new DateTimeImmutable($startDate);

                $end = $start->modify(
                    '+' . ($duration - 1) . ' days'
                );

                $endDate = $end->format('Y-m-d');

                // محاسبه مبلغ
                $finalPrice = (float)$price;

                if ($finalPrice == 0) {
                    $finalPrice = (float)$plan['Price'];
                }

                if (!is_finite($finalPrice) || $finalPrice < 0) {
                    throw new Exception('مبلغ پرداختی معتبر نیست.');
                }

                // جلوگیری از تداخل با سایر عضویت‌ها
                $overlapStmt = $conn->prepare("
                    SELECT Subscription_ID
                    FROM member_subscriptions
                    WHERE Member_ID = ?
                      AND Status NOT IN ('cancelled', 'canceled')
                      AND StartDate <= ?
                      AND EndDate >= ?
                    LIMIT 1
                    FOR UPDATE
                ");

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
                        'در بازه انتخاب‌شده، این عضو عضویت دیگری دارد.'
                    );
                }

                // ثبت عضویت جدید بدون حذف عضویت قبلی
                $insertStmt = $conn->prepare("
                    INSERT INTO member_subscriptions
                    (
                        Member_ID,
                        Plan_ID,
                        StartDate,
                        EndDate,
                        Price,
                        Status
                    )
                    VALUES (?, ?, ?, ?, ?, 'active')
                ");

                $insertStmt->bind_param(
                    "iissd",
                    $memberId,
                    $planId,
                    $startDate,
                    $endDate,
                    $finalPrice
                );

                $insertStmt->execute();

                $newSubscriptionId = $conn->insert_id;

                $insertStmt->close();

                if ($newSubscriptionId <= 0) {
                    throw new Exception('ثبت عضویت جدید انجام نشد.');
                }

                // ثبت پرداخت تمدید
                $paymentDate = date('Y-m-d');
                $paymentType = 'subscription';
                $description = 'پرداخت بابت تمدید عضویت';

                $paymentStmt = $conn->prepare("
                    INSERT INTO payments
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
                    VALUES (?, ?, ?, ?, ?, ?, NULL, ?)
                ");

                $paymentStmt->bind_param(
                    "dsissis",
                    $finalPrice,
                    $paymentDate,
                    $memberId,
                    $paymentMethod,
                    $paymentType,
                    $newSubscriptionId,
                    $description
                );

                $paymentStmt->execute();
                $paymentStmt->close();

                $conn->commit();
                $transactionStarted = false;

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: membership-history.php?renewed=1');
                exit;

            } catch (Throwable $e) {

                if ($transactionStarted) {
                    $conn->rollback();
                }

                error_log('Renew Membership Error: ' . $e->getMessage());

                if (
                    strpos($e->getMessage(), 'در بازه انتخاب‌شده') !== false ||
                    strpos($e->getMessage(), 'لغوشده') !== false
                ) {
                    $message = $e->getMessage();
                } else {
                    $message = 'در تمدید عضویت مشکلی رخ داد. اطلاعات را بررسی کنید.';
                }
            }
        }
    }
}

// دریافت پلن‌های فعال
$plans = $conn->query("
    SELECT Plan_ID, PlanName, DurationDays, Price
    FROM membership_plans
    WHERE IsActive = 1
    ORDER BY PlanName
");

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

?>

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css"
>

<div class="content">

    <div class="page-heading">
        <div>
            <h2>تمدید عضویت</h2>
            <p>ثبت پلن جدید برای عضو و نگهداری سوابق قبلی</p>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">

            <?php if ($message): ?>
                <div class="alert alert-danger">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <div class="alert alert-info">
                <strong>عضو:</strong>
                <?= e($source['FirstName']) ?>

                <br>

                <strong>شماره تماس:</strong>
                <?= e($source['PhoneNumber'] ?? '-') ?>

                <br>

                <strong>پایان عضویت قبلی:</strong>
                <?= e(Jalalian::fromDateTime(
                    new DateTime($sourceEndDate)
                )->format('Y/m/d')) ?>
            </div>

            <?php if ($isExpired): ?>
                <div class="alert alert-warning">
                    عضویت قبلی منقضی شده است.
                    تاریخ شروع عضویت جدید را انتخاب کنید.
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    تاریخ شروع عضویت جدید به‌صورت خودکار روز بعد از پایان عضویت قبلی تعیین شده است.
                </div>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">پلن جدید</label>

                        <select
                            name="plan_id"
                            id="plan_id"
                            class="form-select"
                            required
                        >
                            <option value="">انتخاب پلن</option>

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

                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">تاریخ شروع عضویت (شمسی)</label>

                        <input
                            type="text"
                            id="start_date_display"
                            class="form-control"
                            value="<?= e($startDateDisplay) ?>"
                            autocomplete="off"
                            readonly
                            <?= !$isExpired ? 'disabled' : '' ?>
                        >

                        <input
                            type="hidden"
                            name="start_date"
                            id="start_date"
                            value="<?= e($startDate) ?>"
                        >

                        <?php if (!$isExpired): ?>
                            <small class="text-muted">
                                این تاریخ براساس پایان عضویت قبلی محاسبه شده است.
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">تاریخ پایان عضویت جدید</label>

                        <div
                            id="end_date_preview"
                            class="form-control bg-light"
                            style="min-height:45px;padding-top:10px;"
                        >
                            -
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">مبلغ پرداختی (تومان)</label>

                        <input
                            type="number"
                            name="price"
                            id="price"
                            class="form-control"
                            min="0"
                            step="1000"
                            value="<?= e($price) ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">روش پرداخت</label>

                        <select name="payment_method" class="form-select" required>
                            <option value="cash" <?= $paymentMethod === 'cash' ? 'selected' : '' ?>>
                                نقدی
                            </option>

                            <option value="card" <?= $paymentMethod === 'card' ? 'selected' : '' ?>>
                                کارت‌خوان
                            </option>

                            <option value="online" <?= $paymentMethod === 'online' ? 'selected' : '' ?>>
                                آنلاین
                            </option>
                        </select>
                    </div>

                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">

                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-arrow-repeat"></i>
                        ثبت تمدید و پرداخت
                    </button>

                    <a href="membership-history.php" class="btn btn-secondary px-4">
                        بازگشت به تاریخچه
                    </a>

                </div>

            </form>

        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

<script>
const planSelect = document.getElementById('plan_id');
const priceInput = document.getElementById('price');
const startHidden = document.getElementById('start_date');
const startDisplay = document.getElementById('start_date_display');
const endPreview = document.getElementById('end_date_preview');

function updateEndDate() {

    const selected = planSelect.options[planSelect.selectedIndex];
    const duration = parseInt(selected.dataset.duration || 0);

    if (!duration || !startHidden.value) {
        endPreview.textContent = 'ابتدا پلن را انتخاب کنید.';
        return;
    }

    const parts = startHidden.value.split('-').map(Number);

    if (parts.length !== 3 || parts.some(isNaN)) {
        endPreview.textContent = 'تاریخ شروع معتبر نیست.';
        return;
    }

    const start = new Date(parts[0], parts[1] - 1, parts[2]);

    const end = new Date(
        start.getFullYear(),
        start.getMonth(),
        start.getDate() + duration - 1
    );

    endPreview.textContent =
        new persianDate(end).format('YYYY/MM/DD') +
        ' (مدت: ' + duration + ' روز)';
}

planSelect.addEventListener('change', function () {

    const selected = this.options[this.selectedIndex];

    priceInput.value = selected.value
        ? selected.dataset.price
        : '';

    updateEndDate();
});

$(document).ready(function () {

    <?php if ($isExpired): ?>

    if (typeof $.fn.persianDatepicker === 'function') {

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

                const date = new Date(unix);

                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');

                startHidden.value = `${year}-${month}-${day}`;

                updateEndDate();
            }
        });
    }

    <?php endif; ?>

    updateEndDate();
});
</script>

<?php include '../includes/footer.php'; ?>