<?php
require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();
$conn->set_charset("utf8mb4");

// توابع تاریخ و نمایش
function financeEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function financeNumber($value) {
    return number_format((float)$value);
}

function financeDate($date) {
    if (!$date || $date === '0000-00-00') return '-';

    try {
        return Jalalian::fromDateTime(new DateTime($date))->format('Y/m/d');
    } catch (Throwable $e) {
        return '-';
    }
}

// تبدیل تاریخ شمسی به میلادی برای دیتابیس
function financeJalaliToGregorian($date) {
    if (!preg_match('/^\d{4}\/\d{1,2}\/\d{1,2}$/', $date)) {
        return false;
    }

    try {
        $parts = explode('/', $date);

        $jalali = Jalalian::fromFormat(
            'Y/m/d',
            sprintf('%04d/%02d/%02d', $parts[0], $parts[1], $parts[2])
        );

        return $jalali->toCarbon()->format('Y-m-d');
    } catch (Throwable $e) {
        return false;
    }
}

function financeMethod($method) {
    $methods = [
        'cash' => 'نقدی',
        'card' => 'کارت‌خوان',
        'online' => 'آنلاین'
    ];

    return $methods[$method] ?? $method;
}

function financeType($type) {
    $types = [
        'subscription' => 'عضویت',
        'service' => 'خدمات جانبی'
    ];

    return $types[$type] ?? $type;
}

// دریافت فیلترهای شمسی
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

$fromGregorian = '';
$toGregorian = '';

if ($from !== '') {
    $converted = financeJalaliToGregorian($from);

    if ($converted !== false) {
        $fromGregorian = $converted;
    } else {
        $from = '';
    }
}

if ($to !== '') {
    $converted = financeJalaliToGregorian($to);

    if ($converted !== false) {
        $toGregorian = $converted;
    } else {
        $to = '';
    }
}

// بررسی ترتیب تاریخ‌ها
if ($fromGregorian && $toGregorian && $fromGregorian > $toGregorian) {
    $from = '';
    $to = '';
    $fromGregorian = '';
    $toGregorian = '';
}

// ساخت شرط فیلتر
$where = [];
$params = [];
$bindTypes = '';

if ($fromGregorian !== '') {
    $where[] = "PaymentDate >= ?";
    $params[] = $fromGregorian;
    $bindTypes .= 's';
}

if ($toGregorian !== '') {
    $where[] = "PaymentDate < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $toGregorian;
    $bindTypes .= 's';
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

// اجرای کوئری‌های دارای فیلتر
function runFinanceQuery($conn, $sql, $params = [], $types = '') {
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("خطا در اجرای گزارش مالی: " . $conn->error);
    }

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt;
}

// خلاصه درآمد
$summarySQL = "
    SELECT
        COUNT(*) AS TotalPayments,
        COALESCE(SUM(Amount), 0) AS TotalIncome,

        COALESCE(SUM(
            CASE WHEN PaymentType = 'subscription'
            THEN Amount ELSE 0 END
        ), 0) AS SubscriptionIncome,

        COALESCE(SUM(
            CASE WHEN PaymentType = 'service'
            THEN Amount ELSE 0 END
        ), 0) AS ServiceIncome

    FROM payments
    $whereSQL
";

$summaryStmt = runFinanceQuery(
    $conn,
    $summarySQL,
    $params,
    $bindTypes
);

$summary = $summaryStmt->get_result()->fetch_assoc();

// درآمد امروز، هفته و ماه جاری
$periodSQL = "
    SELECT
        COALESCE(SUM(
            CASE
                WHEN DATE(PaymentDate) = CURDATE()
                THEN Amount ELSE 0
            END
        ), 0) AS TodayIncome,

        COALESCE(SUM(
            CASE
                WHEN YEARWEEK(PaymentDate, 1) = YEARWEEK(CURDATE(), 1)
                THEN Amount ELSE 0
            END
        ), 0) AS WeekIncome,

        COALESCE(SUM(
            CASE
                WHEN YEAR(PaymentDate) = YEAR(CURDATE())
                AND MONTH(PaymentDate) = MONTH(CURDATE())
                THEN Amount ELSE 0
            END
        ), 0) AS MonthIncome

    FROM payments
";

$periodStmt = $conn->prepare($periodSQL);

if (!$periodStmt) {
    die("خطا در دریافت آمار دوره‌ای: " . $conn->error);
}

$periodStmt->execute();
$period = $periodStmt->get_result()->fetch_assoc();

// آخرین تراکنش‌ها
$transactionsSQL = "
    SELECT
        payments.Payment_ID,
        payments.Amount,
        payments.PaymentDate,
        payments.PaymentMethod,
        payments.PaymentType,
        payments.Description,
        members.FirstName

    FROM payments

    INNER JOIN members
        ON payments.Member_ID = members.Member_ID

    $whereSQL

    ORDER BY payments.PaymentDate DESC, payments.Payment_ID DESC

    LIMIT 50
";

$transactionsStmt = runFinanceQuery(
    $conn,
    $transactionsSQL,
    $params,
    $bindTypes
);

$transactions = $transactionsStmt->get_result();

$todayJalali = Jalalian::now()->format('Y/m/d');
?>

<?php
include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';
?>

<div class="content">

    <div class="page-heading">
    <div>
        <h2>گزارش مالی باشگاه</h2>
        <p>بررسی درآمدها و وضعیت مالی Gym Pro</p>
    </div>

    <a href="export-finance-excel.php?<?= htmlspecialchars(http_build_query($_GET), ENT_QUOTES, 'UTF-8') ?>"
       class="btn btn-success">

        <i class="bi bi-file-earmark-excel"></i>
        دانلود گزارش Excel

    </a>
</div>

    <!-- فیلتر تاریخ شمسی -->
    <div class="admin-box report-filter">

        <form method="GET">

            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">از تاریخ</label>

                    <input
                        type="text"
                        id="from_date"
                        name="from"
                        class="form-control jalali-date"
                        placeholder="انتخاب تاریخ شمسی"
                        value="<?= financeEscape($from) ?>"
                        autocomplete="off"
                    >
                </div>

                <div class="col-md-4">
                    <label class="form-label">تا تاریخ</label>

                    <input
                        type="text"
                        id="to_date"
                        name="to"
                        class="form-control jalali-date"
                        placeholder="انتخاب تاریخ شمسی"
                        value="<?= financeEscape($to) ?>"
                        autocomplete="off"
                    >
                </div>

                <div class="col-md-4 d-flex align-items-end gap-2">

                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i>
                        اعمال فیلتر
                    </button>

                    <a href="report-finance.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>

                </div>

            </div>

        </form>

    </div>

    <!-- خلاصه درآمد -->
    <h5 class="mt-4 mb-3">خلاصه درآمد</h5>

    <div class="row g-3">

        <div class="col-md-3">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <span>کل درآمد</span>
                    <h3><?= financeNumber($summary['TotalIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-person-check"></i>
                </div>
                <div>
                    <span>درآمد عضویت‌ها</span>
                    <h3><?= financeNumber($summary['SubscriptionIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-bag-check"></i>
                </div>
                <div>
                    <span>درآمد خدمات جانبی</span>
                    <h3><?= financeNumber($summary['ServiceIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-receipt"></i>
                </div>
                <div>
                    <span>تعداد تراکنش‌ها</span>
                    <h3><?= financeNumber($summary['TotalPayments']) ?></h3>
                    <small>تراکنش</small>
                </div>
            </div>
        </div>

    </div>

    <!-- درآمد دوره‌ای -->
    <h5 class="mt-4 mb-3">درآمد دوره‌ای</h5>

    <div class="row g-3">

        <div class="col-md-4">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-calendar-day"></i>
                </div>
                <div>
                    <span>درآمد امروز</span>
                    <h3><?= financeNumber($period['TodayIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-calendar-week"></i>
                </div>
                <div>
                    <span>درآمد این هفته</span>
                    <h3><?= financeNumber($period['WeekIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card report-card">
                <div class="report-icon">
                    <i class="bi bi-calendar-month"></i>
                </div>
                <div>
                    <span>درآمد این ماه</span>
                    <h3><?= financeNumber($period['MonthIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

    </div>

    <!-- تراکنش‌ها -->
    <div class="card report-table-card mt-4">

        <div class="card-header">
            <h5>آخرین تراکنش‌های مالی</h5>
            <span>حداکثر ۵۰ تراکنش</span>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>کد پرداخت</th>
                        <th>نام عضو</th>
                        <th>مبلغ</th>
                        <th>تاریخ</th>
                        <th>روش پرداخت</th>
                        <th>نوع تراکنش</th>
                        <th>توضیحات</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($transactions->num_rows > 0): ?>

                    <?php while ($row = $transactions->fetch_assoc()): ?>

                        <tr>
                            <td><?= financeEscape($row['Payment_ID']) ?></td>

                            <td><?= financeEscape($row['FirstName']) ?></td>

                            <td class="payment-amount">
                                <?= financeNumber($row['Amount']) ?>
                                <small>تومان</small>
                            </td>

                            <td>
                                <?= financeEscape(financeDate($row['PaymentDate'])) ?>
                            </td>

                            <td>
                                <span class="payment-method">
                                    <?= financeEscape(financeMethod($row['PaymentMethod'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= financeEscape(financeType($row['PaymentType'])) ?>
                            </td>

                            <td>
                                <?= financeEscape($row['Description'] ?: '-') ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            تراکنشی برای نمایش وجود ندارد.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

    <p class="text-muted mt-3">
        <small>
            مبالغ بر اساس تراکنش‌های ثبت‌شده در سیستم محاسبه شده‌اند.
        </small>
    </p>

</div>

<!-- تقویم شمسی -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css">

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

<?php
$summaryStmt->close();
$periodStmt->close();
$transactionsStmt->close();

include '../includes/footer.php';
?>
