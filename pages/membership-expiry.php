
<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();

$conn->set_charset("utf8mb4");

// تاریخ امروز
$today = new DateTimeImmutable('today');
$todayString = $today->format('Y-m-d');

// تاریخ ۷ روز آینده
$nextWeek = $today->modify('+7 days')->format('Y-m-d');

// تبدیل تاریخ میلادی به شمسی
function jalaliDate($date)
{
    if (empty($date)) {
        return '-';
    }

    try {
        $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

        if (!$dateObject) {
            return '-';
        }

        return Jalalian::fromDateTime($dateObject)->format('Y/m/d');

    } catch (Throwable $e) {
        return '-';
    }
}

// دریافت اشتراک‌ها
$sql = "
    SELECT
        ms.Subscription_ID,
        ms.Member_ID,
        ms.StartDate,
        ms.EndDate,
        ms.Price,
        ms.Status,
        m.FirstName,
        m.PhoneNumber,
        mp.PlanName

    FROM member_subscriptions ms

    INNER JOIN members m
        ON ms.Member_ID = m.Member_ID

    LEFT JOIN membership_plans mp
        ON ms.Plan_ID = mp.Plan_ID

    ORDER BY ms.EndDate ASC
";

$result = $conn->query($sql);

$expiredSubscriptions = [];
$expiringSubscriptions = [];
$activeSubscriptions = [];

if ($result) {

    while ($row = $result->fetch_assoc()) {

        if (empty($row['StartDate']) || empty($row['EndDate'])) {
            continue;
        }

        try {

            $startDate = new DateTimeImmutable($row['StartDate']);
            $endDate = new DateTimeImmutable($row['EndDate']);

            $status = strtolower(trim($row['Status'] ?? ''));

            // اشتراک لغوشده در دسته‌بندی عادی قرار نمی‌گیرد
            if ($status === 'cancelled' || $status === 'canceled') {
                continue;
            }

            // محاسبه روزهای باقی‌مانده
            $daysRemaining = (int)$today->diff($endDate)->format('%r%a');

            // اشتراک منقضی‌شده
            if ($endDate < $today || $status === 'expired') {

                $expiredSubscriptions[] = $row;

            }
            // اشتراک فعال در بازه ۷ روز آینده
            elseif (
                $status === 'active' &&
                $startDate <= $today &&
                $endDate >= $today &&
                $endDate <= new DateTimeImmutable($nextWeek)
            ) {

                $row['DaysRemaining'] = $daysRemaining;
                $expiringSubscriptions[] = $row;

            }
            // اشتراک فعال
            elseif (
                $status === 'active' &&
                $startDate <= $today &&
                $endDate >= $today
            ) {

                $row['DaysRemaining'] = $daysRemaining;
                $activeSubscriptions[] = $row;

            }

        } catch (Throwable $e) {
            continue;
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

?>

<div class="content">

    <div class="page-heading">
        <div>
            <h2>مدیریت انقضای عضویت</h2>
            <p>بررسی وضعیت اشتراک اعضای باشگاه</p>
        </div>
    </div>

    <!-- اشتراک‌های منقضی‌شده -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 text-danger">
                <i class="bi bi-exclamation-circle"></i>
                اشتراک‌های منقضی‌شده
                <span class="badge bg-danger">
                    <?= count($expiredSubscriptions) ?>
                </span>
            </h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover text-center align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>نام عضو</th>
                            <th>شماره تماس</th>
                            <th>نام پلن</th>
                            <th>تاریخ شروع</th>
                            <th>تاریخ پایان</th>
                            <th>مبلغ</th>
                            <th>وضعیت</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($expiredSubscriptions) > 0): ?>

                        <?php foreach ($expiredSubscriptions as $row): ?>

                            <tr>
                                <td><?= htmlspecialchars($row['FirstName']) ?></td>

                                <td><?= htmlspecialchars($row['PhoneNumber'] ?? '-') ?></td>

                                <td><?= htmlspecialchars($row['PlanName'] ?? '-') ?></td>

                                <td><?= jalaliDate($row['StartDate']) ?></td>

                                <td><?= jalaliDate($row['EndDate']) ?></td>

                                <td>
                                    <?= number_format((float)$row['Price']) ?>
                                    تومان
                                </td>

                                <td>
                                    <span class="badge bg-danger">
                                        منقضی‌شده
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-muted">
                                هیچ اشتراک منقضی‌شده‌ای وجود ندارد.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <!-- اشتراک‌های در حال انقضا -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0 text-warning">
                <i class="bi bi-clock-history"></i>
                اشتراک‌های در حال انقضا (۷ روز آینده)

                <span class="badge bg-warning text-dark">
                    <?= count($expiringSubscriptions) ?>
                </span>
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover text-center align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>نام عضو</th>
                            <th>شماره تماس</th>
                            <th>نام پلن</th>
                            <th>تاریخ پایان</th>
                            <th>روز باقی‌مانده</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($expiringSubscriptions) > 0): ?>

                        <?php foreach ($expiringSubscriptions as $row): ?>

                            <tr>

                                <td><?= htmlspecialchars($row['FirstName']) ?></td>

                                <td><?= htmlspecialchars($row['PhoneNumber'] ?? '-') ?></td>

                                <td><?= htmlspecialchars($row['PlanName'] ?? '-') ?></td>

                                <td><?= jalaliDate($row['EndDate']) ?></td>

                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <?= (int)$row['DaysRemaining'] ?> روز
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="text-muted">
                                اشتراکی در ۷ روز آینده منقضی نمی‌شود.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <!-- اشتراک‌های فعال -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0 text-success">

                <i class="bi bi-check-circle"></i>
                اشتراک‌های فعال

                <span class="badge bg-success">
                    <?= count($activeSubscriptions) ?>
                </span>

            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover text-center align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>نام عضو</th>
                            <th>شماره تماس</th>
                            <th>نام پلن</th>
                            <th>تاریخ شروع</th>
                            <th>تاریخ پایان</th>
                            <th>روز باقی‌مانده</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($activeSubscriptions) > 0): ?>

                        <?php foreach ($activeSubscriptions as $row): ?>

                            <tr>

                                <td><?= htmlspecialchars($row['FirstName']) ?></td>

                                <td><?= htmlspecialchars($row['PhoneNumber'] ?? '-') ?></td>

                                <td><?= htmlspecialchars($row['PlanName'] ?? '-') ?></td>

                                <td><?= jalaliDate($row['StartDate']) ?></td>

                                <td><?= jalaliDate($row['EndDate']) ?></td>

                                <td>
                                    <?= (int)$row['DaysRemaining'] ?> روز
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-muted">
                                اشتراک فعالی وجود ندارد.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
