<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'vendor/autoload.php';

use Morilog\Jalali\Jalalian;

// انتقال اعضا به داشبورد مخصوص خودشان
if (isset($_SESSION['Role']) && strtolower($_SESSION['Role']) === 'member') {
    header("Location: member-dashboard.php");
    exit();
}

// تبدیل تاریخ میلادی به شمسی
function jalaliDate($date)
{
    if (empty($date)) {
        return '-';
    }

    try {
        $dateObject = new DateTime($date);

        return Jalalian::fromDateTime($dateObject)->format('Y/m/d');
    } catch (Throwable $e) {
        return '-';
    }
}

// جلوگیری از نمایش کدهای HTML ناخواسته
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// دریافت بخش‌های اصلی قالب
include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';

// آمار اصلی
function getCount($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);

    return (int)($row['total'] ?? 0);
}

$totalMembers = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM members"
);

$totalTrainers = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM trainers"
);

$totalEmployees = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM employees"
);

$totalClasses = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM classes"
);

// تاریخ میلادی امروز برای محاسبات دیتابیس
$today = date('Y-m-d');

// ورودهای امروز
$todayEntries = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM attendance
     WHERE AttendanceDate = '$today'
     AND ActionType = 'ورود'"
);

// پرداخت‌های امروز
$todayIncome = 0;

$incomeQuery = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(Amount), 0) AS total
     FROM payments
     WHERE DATE(PaymentDate) = '$today'"
);

if ($incomeQuery) {
    $incomeRow = mysqli_fetch_assoc($incomeQuery);
    $todayIncome = (float)$incomeRow['total'];
}

// مجموع درآمد
$totalIncome = 0;

$totalIncomeQuery = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(Amount), 0) AS total
     FROM payments"
);

if ($totalIncomeQuery) {
    $totalIncome = (float)mysqli_fetch_assoc($totalIncomeQuery)['total'];
}

// آخرین پرداخت‌ها
$paymentsQuery = mysqli_query(
    $conn,
    "SELECT payments.*, members.FirstName
     FROM payments
     INNER JOIN members
     ON payments.Member_ID = members.Member_ID
     ORDER BY payments.PaymentDate DESC
     LIMIT 5"
);

// آخرین ورودها
$attendanceQuery = mysqli_query(
    $conn,
    "SELECT attendance.*, members.FirstName
     FROM attendance
     INNER JOIN members
     ON attendance.Member_ID = members.Member_ID
     ORDER BY attendance.Attendance_ID DESC
     LIMIT 5"
);

// اعضای نزدیک به انقضا
$expiryQuery = false;

$expiryColumns = mysqli_query(
    $conn,
    "SHOW COLUMNS FROM members"
);

$expiryColumnNames = [];

if ($expiryColumns) {
    while ($column = mysqli_fetch_assoc($expiryColumns)) {
        $expiryColumnNames[] = $column['Field'];
    }
}

$possibleExpiryColumns = [
    'EndDate',
    'ExpireDate',
    'ExpiryDate',
    'MembershipEndDate'
];

$expiryColumn = null;

foreach ($possibleExpiryColumns as $columnName) {
    if (in_array($columnName, $expiryColumnNames, true)) {
        $expiryColumn = $columnName;
        break;
    }
}

if ($expiryColumn !== null) {
    $expiryQuery = mysqli_query(
        $conn,
        "SELECT Member_ID, FirstName,
                `$expiryColumn` AS ExpiryDate
         FROM members
         WHERE `$expiryColumn` BETWEEN CURDATE()
         AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
         ORDER BY `$expiryColumn` ASC
         LIMIT 5"
    );
}
?>

<div class="content">

    <!-- عنوان داشبورد و تاریخ امروز -->

    <div class="dashboard-heading">

        <div>
            <h2>داشبورد مدیریتی</h2>
            <p>نمای کلی عملکرد باشگاه ورزشی شما</p>
        </div>

        <div class="dashboard-today">
            <i class="bi bi-calendar3"></i>

            <span>
                <?= e(jalaliDate(date('Y-m-d'))) ?>
            </span>
        </div>

    </div>


    <!-- کارت‌های آماری -->

    <div class="dashboard-stats">

        <div class="stat-card">

            <div class="stat-icon blue">
                <i class="bi bi-people-fill"></i>
            </div>

            <div>
                <span>کل اعضای باشگاه</span>
                <h3><?= number_format($totalMembers) ?></h3>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon purple">
                <i class="bi bi-person-workspace"></i>
            </div>

            <div>
                <span>مربیان</span>
                <h3><?= number_format($totalTrainers) ?></h3>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon orange">
                <i class="bi bi-person-badge-fill"></i>
            </div>

            <div>
                <span>کارمندان</span>
                <h3><?= number_format($totalEmployees) ?></h3>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon green">
                <i class="bi bi-calendar-week"></i>
            </div>

            <div>
                <span>کلاس‌ها</span>
                <h3><?= number_format($totalClasses) ?></h3>
            </div>

        </div>

    </div>


    <!-- آمار مالی و حضور -->

    <div class="dashboard-stats secondary-stats">

        <div class="stat-card">

            <div class="stat-icon green">
                <i class="bi bi-wallet2"></i>
            </div>

            <div>
                <span>کل درآمد باشگاه</span>
                <h3><?= number_format($totalIncome) ?></h3>
                <small>تومان</small>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                <i class="bi bi-cash-stack"></i>
            </div>

            <div>
                <span>درآمد امروز</span>
                <h3><?= number_format($todayIncome) ?></h3>
                <small>تومان</small>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon purple">
                <i class="bi bi-box-arrow-in-right"></i>
            </div>

            <div>
                <span>ورودهای امروز</span>
                <h3><?= number_format($todayEntries) ?></h3>
            </div>

        </div>

    </div>


    <!-- آخرین پرداخت‌ها -->

    <div class="dashboard-panel">

        <div class="panel-heading">

            <h4>
                <i class="bi bi-receipt"></i>
                آخرین پرداخت‌ها
            </h4>

            <a href="pages/report-payments.php">
                مشاهده همه
            </a>

        </div>


        <div class="table-responsive">

            <table class="table dashboard-table">

                <thead>
                    <tr>
                        <th>کد پرداخت</th>
                        <th>نام عضو</th>
                        <th>مبلغ</th>
                        <th>تاریخ</th>
                        <th>روش پرداخت</th>
                    </tr>
                </thead>


                <tbody>

                <?php if ($paymentsQuery && mysqli_num_rows($paymentsQuery) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($paymentsQuery)): ?>

                        <tr>

                            <td>
                                <?= e($row['Payment_ID']) ?>
                            </td>

                            <td>
                                <?= e($row['FirstName']) ?>
                            </td>

                            <td class="amount-cell">
                                <?= number_format((float)$row['Amount']) ?>
                                تومان
                            </td>

                            <td>
                                <?= e(jalaliDate($row['PaymentDate'])) ?>
                            </td>

                            <td>
                                <?= e($row['PaymentMethod']) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-data">
                            هنوز پرداختی ثبت نشده است.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- آخرین حضورها -->

    <div class="dashboard-panel">

        <div class="panel-heading">

            <h4>
                <i class="bi bi-calendar-check"></i>
                آخرین ورود و خروج اعضا
            </h4>

            <a href="pages/attendance.php">
                مشاهده همه
            </a>

        </div>


        <div class="table-responsive">

            <table class="table dashboard-table">

                <thead>
                    <tr>
                        <th>نام عضو</th>
                        <th>تاریخ</th>
                        <th>ساعت</th>
                        <th>عملیات</th>
                        <th>دستگاه</th>
                    </tr>
                </thead>


                <tbody>

                <?php if ($attendanceQuery && mysqli_num_rows($attendanceQuery) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($attendanceQuery)): ?>

                        <tr>

                            <td>
                                <?= e($row['FirstName']) ?>
                            </td>

                            <td>
                                <?= e(jalaliDate($row['AttendanceDate'])) ?>
                            </td>

                            <td>
                                <?= e($row['AttendanceTime']) ?>
                            </td>

                            <td>
                                <span class="attendance-badge">
                                    <?= e($row['ActionType']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($row['DeviceType']) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-data">
                            هنوز اطلاعات حضور و غیاب ثبت نشده است.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- عضویت‌های نزدیک به انقضا -->

    <div class="dashboard-panel">

        <div class="panel-heading">

            <h4>
                <i class="bi bi-exclamation-circle"></i>
                عضویت‌های نزدیک به انقضا
            </h4>

            <a href="pages/membership-expiry.php">
                مشاهده همه
            </a>

        </div>


        <div class="table-responsive">

            <table class="table dashboard-table">

                <thead>
                    <tr>
                        <th>کد عضو</th>
                        <th>نام عضو</th>
                        <th>تاریخ انقضا</th>
                    </tr>
                </thead>


                <tbody>

                <?php if ($expiryQuery === false): ?>

                    <tr>
                        <td colspan="3" class="empty-data">
                            برای نمایش این بخش، نام ستون تاریخ پایان عضویت
                            در جدول اعضا باید مشخص شود.
                        </td>
                    </tr>

                <?php elseif (mysqli_num_rows($expiryQuery) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($expiryQuery)): ?>

                        <tr>

                            <td>
                                <?= e($row['Member_ID']) ?>
                            </td>

                            <td>
                                <?= e($row['FirstName']) ?>
                            </td>

                            <td>
                                <span class="expiry-badge">
                                    <?= e(jalaliDate($row['ExpiryDate'])) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3" class="empty-data">
                            عضویت در حال انقضایی در هفت روز آینده وجود ندارد.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>