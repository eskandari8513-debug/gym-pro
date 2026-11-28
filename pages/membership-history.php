```php
<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();

$conn->set_charset("utf8mb4");

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// تبدیل تاریخ میلادی به شمسی
function jalaliDate($date)
{
    if (empty($date)) {
        return '-';
    }

    try {
        $dateObject = DateTime::createFromFormat('!Y-m-d', substr($date, 0, 10));

        if (!$dateObject) {
            return '-';
        }

        return Jalalian::fromDateTime($dateObject)->format('Y/m/d');

    } catch (Throwable $e) {
        return '-';
    }
}

// جستجو
$search = trim($_GET['search'] ?? '');

// فیلتر وضعیت
$statusFilter = $_GET['status'] ?? 'all';

$allowedStatuses = ['all', 'active', 'expired', 'cancelled'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$today = date('Y-m-d');

$renewed = isset($_GET['renewed']) && $_GET['renewed'] === '1';
$cancelled = isset($_GET['cancelled']) && $_GET['cancelled'] === '1';

// دریافت تاریخچه عضویت‌ها
$sql = "
    SELECT
        ms.Subscription_ID,
        ms.Member_ID,
        ms.Plan_ID,
        ms.StartDate,
        ms.EndDate,
        ms.Price,
        ms.Status,
        ms.CancelReason,
        ms.CancelDate,

        m.FirstName,
        m.PhoneNumber,

        mp.PlanName,
        mp.DurationDays,

        p.PaymentDate,
        p.PaymentMethod

    FROM member_subscriptions ms

    INNER JOIN members m
        ON ms.Member_ID = m.Member_ID

    LEFT JOIN membership_plans mp
        ON ms.Plan_ID = mp.Plan_ID

    LEFT JOIN payments p
        ON p.Subscription_ID = ms.Subscription_ID
        AND p.PaymentType = 'subscription'

    WHERE
        (
            ? = ''
            OR m.FirstName LIKE ?
            OR m.PhoneNumber LIKE ?
        )

    ORDER BY ms.StartDate DESC, ms.Subscription_ID DESC
";

$stmt = $conn->prepare($sql);

$searchPattern = '%' . $search . '%';

$stmt->bind_param(
    "sss",
    $search,
    $searchPattern,
    $searchPattern
);

$stmt->execute();

$result = $stmt->get_result();

$subscriptions = [];

$activeCount = 0;
$expiredCount = 0;
$cancelledCount = 0;
$pendingCount = 0;

while ($row = $result->fetch_assoc()) {

    $status = strtolower(trim($row['Status'] ?? ''));

    if ($status === 'cancelled' || $status === 'canceled') {

        $displayStatus = 'cancelled';
        $statusText = 'لغوشده';
        $statusClass = 'bg-secondary';

        $cancelledCount++;

    } elseif (
        $status === 'expired' ||
        (!empty($row['EndDate']) && $row['EndDate'] < $today)
    ) {

        $displayStatus = 'expired';
        $statusText = 'منقضی‌شده';
        $statusClass = 'bg-danger';

        $expiredCount++;

    } elseif (
        $status === 'active' &&
        !empty($row['StartDate']) &&
        !empty($row['EndDate']) &&
        $row['StartDate'] <= $today &&
        $row['EndDate'] >= $today
    ) {

        $displayStatus = 'active';
        $statusText = 'فعال';
        $statusClass = 'bg-success';

        $activeCount++;

    } else {

        $displayStatus = 'pending';
        $statusText = 'در انتظار شروع';
        $statusClass = 'bg-warning text-dark';

        $pendingCount++;
    }

    $row['DisplayStatus'] = $displayStatus;
    $row['StatusText'] = $statusText;
    $row['StatusClass'] = $statusClass;

    if (
        $statusFilter !== 'all' &&
        $statusFilter !== $displayStatus
    ) {
        continue;
    }

    $subscriptions[] = $row;
}

$stmt->close();

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

?>

<div class="content">

    <div class="page-heading mb-4">
        <div>
            <h2>تاریخچه عضویت‌ها</h2>
            <p>
                مشاهده سوابق عضویت، تمدیدها و پلن‌های خریداری‌شده اعضای باشگاه
            </p>
        </div>
    </div>

    <!-- پیام تمدید موفق -->
    <?php if ($renewed): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            عضویت جدید با موفقیت ثبت و پرداخت آن ذخیره شد.

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <!-- پیام لغو موفق -->
    <?php if ($cancelled): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            عضویت با موفقیت لغو شد و سوابق آن حفظ گردید.

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>


    <!-- آمار -->
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">عضویت‌های فعال</h6>
                    <h3 class="text-success"><?= $activeCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">عضویت‌های منقضی‌شده</h6>
                    <h3 class="text-danger"><?= $expiredCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">عضویت‌های لغوشده</h6>
                    <h3 class="text-secondary"><?= $cancelledCount ?></h3>
                </div>
            </div>
        </div>

    </div>


    <!-- جستجو و فیلتر -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">

            <form method="GET">

                <div class="row align-items-end">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">جستجوی عضو</label>

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="نام یا شماره تماس عضو"
                            value="<?= e($search) ?>"
                        >
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">وضعیت عضویت</label>

                        <select name="status" class="form-select">

                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                                همه عضویت‌ها
                            </option>

                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>
                                فعال
                            </option>

                            <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>
                                منقضی‌شده
                            </option>

                            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>
                                لغوشده
                            </option>

                        </select>
                    </div>

                    <div class="col-md-2 mb-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i>
                            جستجو
                        </button>
                    </div>

                </div>

                <a href="membership-history.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    پاک کردن فیلترها
                </a>

            </form>

        </div>
    </div>


    <!-- جدول تاریخچه -->
    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                <i class="bi bi-clock-history"></i>
                سوابق عضویت اعضا
            </h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover text-center align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>ردیف</th>
                            <th>نام عضو</th>
                            <th>شماره تماس</th>
                            <th>نام پلن</th>
                            <th>مدت پلن</th>
                            <th>تاریخ شروع</th>
                            <th>تاریخ پایان</th>
                            <th>مبلغ</th>
                            <th>روش پرداخت</th>
                            <th>تاریخ پرداخت</th>
                            <th>وضعیت</th>
                            <th>دلیل لغو</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($subscriptions) > 0): ?>

                        <?php foreach ($subscriptions as $index => $row): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td><?= e($row['FirstName']) ?></td>

                                <td><?= e($row['PhoneNumber'] ?? '-') ?></td>

                                <td><?= e($row['PlanName'] ?? '-') ?></td>

                                <td>
                                    <?= (int)($row['DurationDays'] ?? 0) ?>
                                    روز
                                </td>

                                <td><?= jalaliDate($row['StartDate']) ?></td>

                                <td><?= jalaliDate($row['EndDate']) ?></td>

                                <td>
                                    <?= number_format((float)$row['Price']) ?>
                                    تومان
                                </td>

                                <td>
                                    <?php
                                    $methods = [
                                        'cash' => 'نقدی',
                                        'card' => 'کارت‌خوان',
                                        'online' => 'آنلاین'
                                    ];

                                    echo e(
                                        $methods[$row['PaymentMethod'] ?? ''] ?? '-'
                                    );
                                    ?>
                                </td>

                                <td><?= jalaliDate($row['PaymentDate']) ?></td>

                                <td>
                                    <span class="badge <?= e($row['StatusClass']) ?>">
                                        <?= e($row['StatusText']) ?>
                                    </span>

                                    <?php if ($row['DisplayStatus'] === 'cancelled' && !empty($row['CancelDate'])): ?>
                                        <small class="d-block text-muted mt-1">
                                            <?= jalaliDate($row['CancelDate']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($row['DisplayStatus'] === 'cancelled'): ?>

                                        <span
                                            class="text-muted"
                                            title="<?= e($row['CancelReason'] ?? '') ?>"
                                        >
                                            <?= e(
                                                mb_strimwidth(
                                                    $row['CancelReason'] ?? '-',
                                                    0,
                                                    45,
                                                    '...',
                                                    'UTF-8'
                                                )
                                            ) ?>
                                        </span>

                                    <?php else: ?>

                                        -

                                    <?php endif; ?>
                                </td>

                                <td style="min-width: 150px;">

                                    <?php if ($row['DisplayStatus'] !== 'cancelled'): ?>

                                        <a
                                            href="renew-membership.php?id=<?= (int)$row['Subscription_ID'] ?>"
                                            class="btn btn-sm btn-outline-primary mb-1"
                                            title="تمدید عضویت"
                                        >
                                            <i class="bi bi-arrow-repeat"></i>
                                            تمدید
                                        </a>

                                        <a
                                            href="cancel-membership.php?id=<?= (int)$row['Subscription_ID'] ?>"
                                            class="btn btn-sm btn-outline-danger mb-1"
                                            title="لغو عضویت"
                                        >
                                            <i class="bi bi-x-circle"></i>
                                            لغو
                                        </a>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            عملیات انجام شده
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="13" class="text-muted py-4">
                                <i class="bi bi-info-circle"></i>
                                هیچ سابقه عضویتی پیدا نشد.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="text-muted mt-3">
                تعداد سوابق نمایش‌داده‌شده:
                <?= count($subscriptions) ?>
            </div>

        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
```