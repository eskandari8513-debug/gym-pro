
<?php
require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();
$conn->set_charset("utf8mb4");

$search = trim($_GET['search'] ?? '');
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$method = $_GET['method'] ?? '';
$type = $_GET['type'] ?? '';

$allowedMethods = ['cash', 'card', 'online'];
$allowedTypes = ['subscription', 'service'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function jalaliDate($date) {
    if (!$date || $date === '0000-00-00') return '-';

    try {
        return Jalalian::fromDateTime(new DateTime($date))->format('Y/m/d');
    } catch (Throwable $e) {
        return '-';
    }
}

// تبدیل تاریخ شمسی به میلادی برای جستجو در دیتابیس
function jalaliToGregorian($date) {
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

$fromGregorian = '';
$toGregorian = '';

if ($from !== '') {
    $converted = jalaliToGregorian($from);
    if ($converted !== false) {
        $fromGregorian = $converted;
    } else {
        $from = '';
    }
}

if ($to !== '') {
    $converted = jalaliToGregorian($to);
    if ($converted !== false) {
        $toGregorian = $converted;
    } else {
        $to = '';
    }
}

if ($fromGregorian && $toGregorian && $fromGregorian > $toGregorian) {
    $from = $to = $fromGregorian = $toGregorian = '';
}

$where = [];
$params = [];
$bindTypes = '';

if ($search !== '') {
    $where[] = "members.FirstName LIKE ?";
    $params[] = "%$search%";
    $bindTypes .= 's';
}

if ($fromGregorian !== '') {
    $where[] = "payments.PaymentDate >= ?";
    $params[] = $fromGregorian;
    $bindTypes .= 's';
}

if ($toGregorian !== '') {
    $where[] = "payments.PaymentDate < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $toGregorian;
    $bindTypes .= 's';
}

if (in_array($method, $allowedMethods, true)) {
    $where[] = "payments.PaymentMethod = ?";
    $params[] = $method;
    $bindTypes .= 's';
} else {
    $method = '';
}

if (in_array($type, $allowedTypes, true)) {
    $where[] = "payments.PaymentType = ?";
    $params[] = $type;
    $bindTypes .= 's';
} else {
    $type = '';
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT payments.*, members.FirstName
    FROM payments
    INNER JOIN members ON payments.Member_ID = members.Member_ID
    $whereSQL
    ORDER BY payments.PaymentDate DESC, payments.Payment_ID DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) die("خطا در اجرای گزارش: " . $conn->error);

if ($params) {
    $stmt->bind_param($bindTypes, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$statsSQL = "
    SELECT
        COUNT(*) AS TotalPayments,
        COALESCE(SUM(payments.Amount), 0) AS TotalIncome,
        COALESCE(AVG(payments.Amount), 0) AS AveragePayment
    FROM payments
    INNER JOIN members ON payments.Member_ID = members.Member_ID
    $whereSQL
";

$statsStmt = $conn->prepare($statsSQL);
if (!$statsStmt) die("خطا در محاسبه آمار: " . $conn->error);

if ($params) {
    $statsStmt->bind_param($bindTypes, ...$params);
}

$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();

function paymentMethodFa($method) {
    return [
        'cash' => 'نقدی',
        'card' => 'کارت‌خوان',
        'online' => 'آنلاین'
    ][$method] ?? $method;
}

function paymentTypeFa($type) {
    return [
        'subscription' => 'عضویت',
        'service' => 'خدمات جانبی'
    ][$type] ?? $type;
}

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
            <h2>گزارش پرداخت‌ها</h2>
            <p>مدیریت و بررسی تراکنش‌های مالی باشگاه</p>
        </div>

        <a href="export-payments-excel.php" class="btn btn-success">
            <i class="bi bi-file-earmark-excel"></i>
            دانلود گزارش Excel
        </a>
    </div>

    <div class="admin-box report-filter">
        <form method="GET">
            <div class="row g-3">

                <div class="col-md-3">
                    <label class="form-label">نام عضو</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="جستجوی نام عضو"
                           value="<?= e($search) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">از تاریخ</label>
                    <input type="text" id="from_date" name="from"
                           class="form-control jalali-date"
                           placeholder="انتخاب تاریخ شمسی"
                           value="<?= e($from) ?>" autocomplete="off">
                </div>

                <div class="col-md-3">
                    <label class="form-label">تا تاریخ</label>
                    <input type="text" id="to_date" name="to"
                           class="form-control jalali-date"
                           placeholder="انتخاب تاریخ شمسی"
                           value="<?= e($to) ?>" autocomplete="off">
                </div>

                <div class="col-md-3">
                    <label class="form-label">روش پرداخت</label>
                    <select name="method" class="form-select">
                        <option value="">همه روش‌ها</option>
                        <option value="cash" <?= $method === 'cash' ? 'selected' : '' ?>>نقدی</option>
                        <option value="card" <?= $method === 'card' ? 'selected' : '' ?>>کارت‌خوان</option>
                        <option value="online" <?= $method === 'online' ? 'selected' : '' ?>>آنلاین</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">نوع تراکنش</label>
                    <select name="type" class="form-select">
                        <option value="">همه تراکنش‌ها</option>
                        <option value="subscription" <?= $type === 'subscription' ? 'selected' : '' ?>>عضویت</option>
                        <option value="service" <?= $type === 'service' ? 'selected' : '' ?>>خدمات جانبی</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i>
                        جستجو
                    </button>

                    <a href="report-payments.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>

            </div>
        </form>
    </div>

    <div class="row g-3 my-3">

        <div class="col-md-4">
            <div class="card report-card">
                <div class="report-icon"><i class="bi bi-wallet2"></i></div>
                <div>
                    <span>مجموع درآمد</span>
                    <h3><?= number_format((float)$stats['TotalIncome']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card report-card">
                <div class="report-icon"><i class="bi bi-receipt"></i></div>
                <div>
                    <span>تعداد تراکنش‌ها</span>
                    <h3><?= number_format((int)$stats['TotalPayments']) ?></h3>
                    <small>تراکنش</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card report-card">
                <div class="report-icon"><i class="bi bi-cash"></i></div>
                <div>
                    <span>میانگین پرداخت</span>
                    <h3><?= number_format((float)$stats['AveragePayment']) ?></h3>
                    <small>تومان</small>
                </div>
            </div>
        </div>

    </div>

    <div class="card report-table-card">
        <div class="card-header">
            <h5>فهرست تراکنش‌ها</h5>
            <span><?= number_format((int)$stats['TotalPayments']) ?> مورد</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>کد پرداخت</th>
                        <th>نام عضو</th>
                        <th>مبلغ</th>
                        <th>تاریخ پرداخت</th>
                        <th>روش پرداخت</th>
                        <th>نوع تراکنش</th>
                        <th>توضیحات</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($row['Payment_ID']) ?></td>
                            <td><?= e($row['FirstName']) ?></td>
                            <td class="payment-amount">
                                <?= number_format((float)$row['Amount']) ?>
                                <small>تومان</small>
                            </td>
                            <td><?= e(jalaliDate($row['PaymentDate'])) ?></td>
                            <td>
                                <span class="payment-method">
                                    <?= e(paymentMethodFa($row['PaymentMethod'])) ?>
                                </span>
                            </td>
                            <td><?= e(paymentTypeFa($row['PaymentType'])) ?></td>
                            <td><?= e($row['Description'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            پرداختی با مشخصات موردنظر پیدا نشد.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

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
$stmt->close();
$statsStmt->close();
include '../includes/footer.php';
?>
