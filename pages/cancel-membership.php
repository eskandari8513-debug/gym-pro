```php
<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();

$conn->set_charset("utf8mb4");

// تابع امن برای نمایش اطلاعات
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// تبدیل تاریخ میلادی به شمسی
function jalaliDate($date, $withTime = false)
{
    if (empty($date)) {
        return '-';
    }

    try {
        $dateObject = new DateTime($date);

        $format = $withTime ? 'Y/m/d H:i' : 'Y/m/d';

        return Jalalian::fromDateTime($dateObject)->format($format);

    } catch (Throwable $e) {
        return '-';
    }
}

// مدیریت نشست و توکن امنیتی
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// دریافت شناسه عضویت
$subscriptionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$subscriptionId) {
    header("Location: membership-history.php");
    exit;
}

$error = '';

// دریافت اطلاعات عضویت
$stmt = $conn->prepare("
    SELECT
        ms.Subscription_ID,
        ms.Member_ID,
        ms.StartDate,
        ms.EndDate,
        ms.Price,
        ms.Status,
        ms.CancelReason,
        ms.CancelDate,
        m.FirstName,
        m.PhoneNumber,
        mp.PlanName
    FROM member_subscriptions ms
    INNER JOIN members m
        ON ms.Member_ID = m.Member_ID
    LEFT JOIN membership_plans mp
        ON ms.Plan_ID = mp.Plan_ID
    WHERE ms.Subscription_ID = ?
    LIMIT 1
");

$stmt->bind_param("i", $subscriptionId);
$stmt->execute();

$subscription = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$subscription) {
    header("Location: membership-history.php");
    exit;
}

// بررسی لغوشده بودن عضویت
$isCancelled = in_array(
    strtolower(trim($subscription['Status'] ?? '')),
    ['cancelled', 'canceled'],
    true
);

// ثبت لغو عضویت
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';

    } elseif ($isCancelled) {

        $error = 'این عضویت قبلاً لغو شده است.';

    } elseif ($reason === '') {

        $error = 'لطفاً دلیل لغو عضویت را وارد کنید.';

    } elseif (mb_strlen($reason, 'UTF-8') > 1000) {

        $error = 'دلیل لغو نباید بیشتر از ۱۰۰۰ کاراکتر باشد.';

    } else {

        try {

            $conn->begin_transaction();

            // قفل کردن رکورد عضویت
            $lockStmt = $conn->prepare("
                SELECT Status
                FROM member_subscriptions
                WHERE Subscription_ID = ?
                FOR UPDATE
            ");

            $lockStmt->bind_param("i", $subscriptionId);
            $lockStmt->execute();

            $lockedSubscription = $lockStmt->get_result()->fetch_assoc();

            $lockStmt->close();

            if (!$lockedSubscription) {
                throw new Exception('عضویت موردنظر پیدا نشد.');
            }

            $currentStatus = strtolower(
                trim($lockedSubscription['Status'] ?? '')
            );

            if (in_array($currentStatus, ['cancelled', 'canceled'], true)) {
                throw new Exception('این عضویت قبلاً لغو شده است.');
            }

            // ثبت وضعیت و دلیل و زمان لغو
            $updateStmt = $conn->prepare("
                UPDATE member_subscriptions
                SET
                    Status = 'cancelled',
                    CancelReason = ?,
                    CancelDate = NOW()
                WHERE Subscription_ID = ?
            ");

            $updateStmt->bind_param(
                "si",
                $reason,
                $subscriptionId
            );

            $updateStmt->execute();

            $updateStmt->close();

            $conn->commit();

            header("Location: membership-history.php?cancelled=1");
            exit;

        } catch (Throwable $exception) {

            $conn->rollback();

            $error = $exception->getMessage();

        }
    }
}

// اجزای ظاهری
include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

?>

<div class="content">

    <!-- عنوان صفحه -->
    <div class="page-heading mb-4">

        <h2>لغو عضویت</h2>

        <p>
            ثبت دلیل لغو و تغییر وضعیت عضویت عضو
        </p>

    </div>


    <!-- پیام خطا -->
    <?php if ($error): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle"></i>

            <?= e($error) ?>

        </div>

    <?php endif; ?>


    <!-- اطلاعات عضویت -->
    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0">
                <i class="bi bi-person-vcard"></i>
                اطلاعات عضویت
            </h5>

        </div>

        <div class="card-body">

            <div class="row mb-4">

                <div class="col-md-4 mb-3">

                    <strong>نام عضو:</strong>

                    <?= e($subscription['FirstName']) ?>

                </div>


                <div class="col-md-4 mb-3">

                    <strong>شماره تماس:</strong>

                    <?= e($subscription['PhoneNumber'] ?? '-') ?>

                </div>


                <div class="col-md-4 mb-3">

                    <strong>پلن عضویت:</strong>

                    <?= e($subscription['PlanName'] ?? '-') ?>

                </div>


                <div class="col-md-4 mb-3">

                    <strong>تاریخ شروع:</strong>

                    <?= e(jalaliDate($subscription['StartDate'])) ?>

                </div>


                <div class="col-md-4 mb-3">

                    <strong>تاریخ پایان:</strong>

                    <?= e(jalaliDate($subscription['EndDate'])) ?>

                </div>


                <div class="col-md-4 mb-3">

                    <strong>مبلغ:</strong>

                    <?= number_format((float)$subscription['Price']) ?>

                    تومان

                </div>

            </div>


            <!-- عضویت قبلاً لغو شده -->
            <?php if ($isCancelled): ?>

                <div class="alert alert-warning">

                    <h6>
                        <i class="bi bi-exclamation-triangle"></i>
                        این عضویت قبلاً لغو شده است.
                    </h6>

                    <hr>

                    <div class="mb-3">

                        <strong>دلیل لغو:</strong>

                        <p class="mt-2 mb-0">
                            <?= nl2br(e($subscription['CancelReason'] ?? '-')) ?>
                        </p>

                    </div>

                    <div>

                        <strong>تاریخ و ساعت لغو:</strong>

                        <?= e(jalaliDate($subscription['CancelDate'], true)) ?>

                    </div>

                </div>

                <a
                    href="membership-history.php"
                    class="btn btn-secondary"
                >

                    <i class="bi bi-arrow-right"></i>

                    بازگشت به تاریخچه

                </a>


            <?php else: ?>


                <!-- فرم لغو عضویت -->
                <div class="alert alert-warning">

                    <i class="bi bi-exclamation-triangle"></i>

                    با تأیید این فرم، وضعیت عضویت به «لغوشده» تغییر می‌کند.

                    سوابق عضویت و پرداخت حذف نخواهند شد.

                </div>


                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >


                    <div class="mb-3">

                        <label class="form-label">

                            دلیل لغو عضویت

                            <span class="text-danger">*</span>

                        </label>

                        <textarea
                            name="reason"
                            class="form-control"
                            rows="4"
                            maxlength="1000"
                            required
                            placeholder="دلیل لغو عضویت را وارد کنید..."
                        ></textarea>

                        <small class="text-muted">

                            ثبت دلیل لغو برای نگهداری سوابق باشگاه الزامی است.

                        </small>

                    </div>


                    <button
                        type="submit"
                        class="btn btn-danger"
                        onclick="return confirm('آیا از لغو این عضویت مطمئن هستید؟');"
                    >

                        <i class="bi bi-x-circle"></i>

                        تأیید و لغو عضویت

                    </button>


                    <a
                        href="membership-history.php"
                        class="btn btn-secondary"
                    >

                        <i class="bi bi-arrow-counterclockwise"></i>

                        انصراف

                    </a>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php include '../includes/footer.php'; ?>
```