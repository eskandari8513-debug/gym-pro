
<?php

require_once '../auth.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;
use Carbon\Carbon;

// تبدیل تاریخ شمسی به میلادی
function jalaliToGregorian($date)
{
    if (empty($date)) {
        return '';
    }

    try {
        return Jalalian::fromFormat('Y/m/d', $date)
            ->toCarbon()
            ->format('Y-m-d');
    } catch (Exception $e) {
        return '';
    }
}

// تبدیل تاریخ میلادی به شمسی
function gregorianToJalali($date)
{
    if (empty($date)) {
        return '-';
    }

    try {
        return Jalalian::fromCarbon(
            Carbon::parse($date)
        )->format('Y/m/d');
    } catch (Exception $e) {
        return $date;
    }
}

// دریافت فیلترها
$search = trim($_GET['search'] ?? '');
$fromInput = trim($_GET['from'] ?? '');
$toInput = trim($_GET['to'] ?? '');

$from = jalaliToGregorian($fromInput);
$to = jalaliToGregorian($toInput);

$error = '';

if ($fromInput !== '' && $from === '') {
    $error = 'تاریخ شروع معتبر نیست. لطفاً تاریخ را به‌صورت شمسی انتخاب کنید.';
}

if ($toInput !== '' && $to === '') {
    $error = 'تاریخ پایان معتبر نیست. لطفاً تاریخ را به‌صورت شمسی انتخاب کنید.';
}

if ($from !== '' && $to !== '' && $from > $to) {
    $error = 'تاریخ شروع نباید بعد از تاریخ پایان باشد.';
}

// شرایط جستجو
$where = "
WHERE (? = '' OR members.FirstName LIKE ? OR members.PhoneNumber LIKE ?)
AND (? = '' OR attendance.AttendanceDate >= ?)
AND (? = '' OR attendance.AttendanceDate <= ?)
";

$searchLike = '%' . $search . '%';

// آمار اولیه
$stats = [
    'total' => 0,
    'enter_count' => 0,
    'exit_count' => 0,
    'member_count' => 0
];

$rows = [];

$todayCount = 0;
$weekCount = 0;
$monthCount = 0;

// دریافت اطلاعات در صورت معتبر بودن فیلترها
if ($error === '') {

    // آمار کلی گزارش
    $sqlStats = "
    SELECT
        COUNT(*) AS total,

        COALESCE(SUM(
            CASE WHEN attendance.ActionType = 'ورود'
            THEN 1 ELSE 0 END
        ), 0) AS enter_count,

        COALESCE(SUM(
            CASE WHEN attendance.ActionType = 'خروج'
            THEN 1 ELSE 0 END
        ), 0) AS exit_count,

        COUNT(DISTINCT attendance.Member_ID) AS member_count

    FROM attendance

    INNER JOIN members
    ON attendance.Member_ID = members.Member_ID

    $where
    ";

    $stmt = $conn->prepare($sqlStats);

    $stmt->bind_param(
        'sssssss',
        $search,
        $searchLike,
        $searchLike,
        $from,
        $from,
        $to,
        $to
    );

    $stmt->execute();

    $statsResult = $stmt->get_result();

    if ($statsResult) {
        $stats = $statsResult->fetch_assoc();
    }

    $stmt->close();

    // آمار روزانه، هفتگی و ماهانه
    $today = date('Y-m-d');
    $weekStart = date('Y-m-d', strtotime('monday this week'));
    $monthStart = date('Y-m-01');

    function getAttendanceCount($conn, $start, $end)
    {
        $sql = "
        SELECT COUNT(*) AS total
        FROM attendance
        WHERE AttendanceDate >= ?
        AND AttendanceDate <= ?
        AND ActionType = 'ورود'
        ";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param('ss', $start, $end);

        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        $stmt->close();

        return (int)($row['total'] ?? 0);
    }

    $todayCount = getAttendanceCount($conn, $today, $today);
    $weekCount = getAttendanceCount($conn, $weekStart, $today);
    $monthCount = getAttendanceCount($conn, $monthStart, $today);

    // دریافت سوابق حضور و غیاب
    $sql = "
    SELECT
        attendance.*,
        members.FirstName,
        members.PhoneNumber

    FROM attendance

    INNER JOIN members
    ON attendance.Member_ID = members.Member_ID

    $where

    ORDER BY
        attendance.AttendanceDate DESC,
        attendance.AttendanceTime DESC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        'sssssss',
        $search,
        $searchLike,
        $searchLike,
        $from,
        $from,
        $to,
        $to
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();
}

// بارگذاری قالب پنل
include '../includes/header.php';
?>

<!-- استایل مخصوص تقویم شمسی -->
<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css"
>

<?php
include '../includes/sidebar.php';
include '../includes/navbar.php';
?>

<div class="content">

    <!-- عنوان صفحه -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

        <div>
            <h2 class="mb-1">گزارش حضور و غیاب</h2>

            <small class="text-muted">
                بررسی و مدیریت سوابق ورود و خروج اعضا
            </small>
        </div>

        <a
            href="export-attendance-excel.php?<?= htmlspecialchars(http_build_query($_GET), ENT_QUOTES, 'UTF-8') ?>"
            class="btn btn-success mt-2"
        >
            <i class="bi bi-file-earmark-excel"></i>
            دانلود گزارش Excel
        </a>

    </div>

    <!-- پیام خطا -->
    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <!-- کارت های آماری -->
    <div class="row g-3 mb-4">

        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">

                    <div class="text-muted mb-2">
                        کل رکوردهای حضور و غیاب
                    </div>

                    <h3 class="fw-bold text-primary">
                        <?= number_format((int)$stats['total']) ?>
                    </h3>

                    <i class="bi bi-list-check text-primary"></i>

                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">

                    <div class="text-muted mb-2">
                        تعداد ورودها
                    </div>

                    <h3 class="fw-bold text-success">
                        <?= number_format((int)$stats['enter_count']) ?>
                    </h3>

                    <i class="bi bi-box-arrow-in-right text-success"></i>

                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">

                    <div class="text-muted mb-2">
                        تعداد خروج‌ها
                    </div>

                    <h3 class="fw-bold text-danger">
                        <?= number_format((int)$stats['exit_count']) ?>
                    </h3>

                    <i class="bi bi-box-arrow-right text-danger"></i>

                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">

                    <div class="text-muted mb-2">
                        اعضای دارای سابقه حضور
                    </div>

                    <h3 class="fw-bold text-info">
                        <?= number_format((int)$stats['member_count']) ?>
                    </h3>

                    <i class="bi bi-people text-info"></i>

                </div>
            </div>
        </div>

    </div>

    <!-- آمار زمانی -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">

            <h5 class="mb-3">
                <i class="bi bi-calendar-check"></i>
                آمار ورود اعضا در دوره‌های زمانی
            </h5>

            <div class="row g-3">

                <div class="col-md-4">
                    <div class="p-3 rounded bg-light">
                        <small class="text-muted">امروز</small>

                        <h4 class="text-success mt-2 mb-0">
                            <?= number_format($todayCount) ?>
                            <small class="fs-6">ورود</small>
                        </h4>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-3 rounded bg-light">
                        <small class="text-muted">این هفته</small>

                        <h4 class="text-primary mt-2 mb-0">
                            <?= number_format($weekCount) ?>
                            <small class="fs-6">ورود</small>
                        </h4>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-3 rounded bg-light">
                        <small class="text-muted">این ماه</small>

                        <h4 class="text-info mt-2 mb-0">
                            <?= number_format($monthCount) ?>
                            <small class="fs-6">ورود</small>
                        </h4>
                    </div>
                </div>

            </div>

            <small class="text-muted d-block mt-3">
                این آمار مستقل از فیلترهای گزارش محاسبه می‌شود.
            </small>

        </div>
    </div>

    <!-- فیلتر گزارش -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">

            <h5 class="mb-3">
                <i class="bi bi-funnel"></i>
                فیلتر گزارش
            </h5>

            <form method="GET">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">
                            نام یا شماره موبایل عضو
                        </label>

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="نام یا شماره موبایل..."
                            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">از تاریخ</label>

                        <input
                            type="text"
                            name="from"
                            class="form-control jalali-date"
                            placeholder="1405/01/01"
                            autocomplete="off"
                            value="<?= htmlspecialchars($fromInput, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">تا تاریخ</label>

                        <input
                            type="text"
                            name="to"
                            class="form-control jalali-date"
                            placeholder="1405/12/29"
                            autocomplete="off"
                            value="<?= htmlspecialchars($toInput, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i>
                            جستجو
                        </button>
                    </div>

                </div>

                <div class="mt-3">
                    <a
                        href="report-attendance.php"
                        class="btn btn-outline-secondary btn-sm"
                    >
                        <i class="bi bi-arrow-counterclockwise"></i>
                        حذف فیلترها
                    </a>
                </div>

            </form>

        </div>
    </div>

    <!-- جدول سوابق -->
    <div class="card shadow-sm border-0">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">

                <h5 class="mb-2">
                    <i class="bi bi-table"></i>
                    سوابق حضور و غیاب
                </h5>

                <span class="badge bg-secondary">
                    <?= number_format(count($rows)) ?> رکورد
                </span>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover text-center align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>کد</th>
                            <th>نام عضو</th>
                            <th>شماره موبایل</th>
                            <th>تاریخ</th>
                            <th>ساعت</th>
                            <th>عملیات</th>
                            <th>دستگاه</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($rows) > 0): ?>

                        <?php foreach ($rows as $row): ?>

                            <tr>
                                <td>
                                    <?= (int)$row['Attendance_ID'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['FirstName'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['PhoneNumber'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gregorianToJalali($row['AttendanceDate']),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['AttendanceTime'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?php if ($row['ActionType'] === 'ورود'): ?>

                                        <span class="badge bg-success">ورود</span>

                                    <?php elseif ($row['ActionType'] === 'خروج'): ?>

                                        <span class="badge bg-danger">خروج</span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            <?= htmlspecialchars($row['ActionType'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['DeviceType'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">

                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                هیچ رکوردی برای نمایش وجود ندارد.

                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>

<!-- کتابخانه‌های تقویم شمسی -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

<script>
$(document).ready(function () {

    $('.jalali-date').persianDatepicker({

        format: 'YYYY/MM/DD',

        initialValue: false,

        autoClose: true,

        initialValueType: 'persian',

        calendar: {
            persian: {
                locale: 'fa'
            }
        }

    });

});
</script>

<?php include '../includes/footer.php'; ?>
