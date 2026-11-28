<?php
require_once '../auth.php';
require_once '../role.php';
adminOnly();
require_once '../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn->set_charset("utf8mb4");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ایجاد توکن امنیتی فرم
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// پیام‌های سیستم
$message = $_SESSION['membership_message'] ?? '';
$messageType = $_SESSION['membership_message_type'] ?? 'success';

unset($_SESSION['membership_message'], $_SESSION['membership_message_type']);

// ذخیره پیام و انتقال به صفحه
function redirectWithMessage($message, $type = 'success') {
    $_SESSION['membership_message'] = $message;
    $_SESSION['membership_message_type'] = $type;
    header("Location: membership-plans.php");
    exit;
}

// ثبت یا ویرایش طرح
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        redirectWithMessage('درخواست نامعتبر است. لطفاً دوباره تلاش کنید.', 'danger');
    }

    $action = $_POST['action'] ?? '';

    // فعال یا غیرفعال کردن طرح
    if ($action === 'toggle') {

        $planId = (int)($_POST['plan_id'] ?? 0);

        if ($planId <= 0) {
            redirectWithMessage('شناسه طرح معتبر نیست.', 'danger');
        }

        $stmt = $conn->prepare("
            UPDATE membership_plans
            SET IsActive = IF(IsActive = 1, 0, 1)
            WHERE Plan_ID = ?
        ");

        $stmt->bind_param("i", $planId);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            redirectWithMessage('وضعیت طرح با موفقیت تغییر کرد.');
        }

        redirectWithMessage('طرح موردنظر پیدا نشد یا تغییری انجام نشد.', 'danger');
    }

    // ثبت یا ویرایش طرح
    if ($action === 'save') {

        $planId = (int)($_POST['plan_id'] ?? 0);
        $planName = trim($_POST['plan_name'] ?? '');
        $membershipType = $_POST['membership_type'] ?? '';
        $durationDays = (int)($_POST['duration_days'] ?? 0);
        $priceInput = trim($_POST['price'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $allowedTypes = ['normal', 'special'];
        $allowedDurations = [30, 90, 180, 365];

        if ($planName === '') {
            redirectWithMessage('نام طرح عضویت را وارد کنید.', 'danger');
        }

        if (!in_array($membershipType, $allowedTypes, true)) {
            redirectWithMessage('نوع عضویت معتبر نیست.', 'danger');
        }

        if (!in_array($durationDays, $allowedDurations, true)) {
            redirectWithMessage('مدت عضویت معتبر نیست.', 'danger');
        }

        if (
            $priceInput === '' ||
            !is_numeric($priceInput) ||
            (float)$priceInput < 0
        ) {
            redirectWithMessage('قیمت واردشده معتبر نیست.', 'danger');
        }

        $price = (float)$priceInput;

        if ($planId > 0) {

            $stmt = $conn->prepare("
                UPDATE membership_plans
                SET PlanName = ?,
                    MembershipType = ?,
                    DurationDays = ?,
                    Price = ?,
                    Description = ?,
                    IsActive = ?
                WHERE Plan_ID = ?
            ");

            $stmt->bind_param(
                "ssidsii",
                $planName,
                $membershipType,
                $durationDays,
                $price,
                $description,
                $isActive,
                $planId
            );

            if ($stmt->execute()) {
                redirectWithMessage('طرح عضویت با موفقیت ویرایش شد.');
            }

            redirectWithMessage('خطا در ویرایش طرح عضویت.', 'danger');

        } else {

            $stmt = $conn->prepare("
                INSERT INTO membership_plans
                (
                    PlanName,
                    MembershipType,
                    DurationDays,
                    Price,
                    Description,
                    IsActive
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssidsi",
                $planName,
                $membershipType,
                $durationDays,
                $price,
                $description,
                $isActive
            );

            if ($stmt->execute()) {
                redirectWithMessage('طرح عضویت جدید با موفقیت ثبت شد.');
            }

            redirectWithMessage('خطا در ثبت طرح عضویت.', 'danger');
        }
    }
}

// دریافت اطلاعات طرح برای ویرایش
$editPlan = null;
$editId = (int)($_GET['edit'] ?? 0);

if ($editId > 0) {

    $stmt = $conn->prepare("
        SELECT *
        FROM membership_plans
        WHERE Plan_ID = ?
    ");

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();
    $editPlan = $result->fetch_assoc();

    if (!$editPlan) {
        $message = 'طرح موردنظر پیدا نشد.';
        $messageType = 'danger';
    }
}

// دریافت تمام طرح‌ها
$plans = $conn->query("
    SELECT *
    FROM membership_plans
    ORDER BY CreatedAt DESC, Plan_ID DESC
");

// آمار طرح‌ها
$statsResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(IsActive = 1) AS active,
        SUM(IsActive = 0) AS inactive
    FROM membership_plans
");

$stats = $statsResult->fetch_assoc();

include '../includes/header.php';
?>

<div class="main-wrapper">

    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">

        <?php include '../includes/navbar.php'; ?>

        <div class="container-fluid py-4">

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                <div>
                    <h3 class="fw-bold mb-2">مدیریت طرح‌های عضویت</h3>
                    <p class="text-muted mb-0">
                        تعریف و مدیریت طرح‌های عادی و ویژه باشگاه
                    </p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= e($messageType) ?> alert-dismissible fade show">
                    <?= e($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- آمار طرح‌ها -->
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div class="text-muted mb-2">تعداد کل طرح‌ها</div>
                            <h3 class="fw-bold mb-0">
                                <?= (int)$stats['total'] ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div class="text-muted mb-2">طرح‌های فعال</div>
                            <h3 class="fw-bold text-success mb-0">
                                <?= (int)$stats['active'] ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div class="text-muted mb-2">طرح‌های غیرفعال</div>
                            <h3 class="fw-bold text-danger mb-0">
                                <?= (int)$stats['inactive'] ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <div class="row g-4">

                <!-- فرم ثبت طرح -->
                <div class="col-lg-4">

                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold">
                                <?= $editPlan ? 'ویرایش طرح عضویت' : 'تعریف طرح جدید' ?>
                            </h5>
                        </div>

                        <div class="card-body">

                            <form method="POST" action="membership-plans.php">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="action" value="save">

                                <input type="hidden" name="plan_id"
                                       value="<?= e($editPlan['Plan_ID'] ?? 0) ?>">

                                <div class="mb-3">
                                    <label class="form-label">نام طرح</label>
                                    <input
                                        type="text"
                                        name="plan_name"
                                        class="form-control"
                                        placeholder="مثلاً عضویت ویژه سه ماهه"
                                        value="<?= e($editPlan['PlanName'] ?? '') ?>"
                                        required
                                    >
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">نوع عضویت</label>

                                    <select name="membership_type" class="form-select" required>
                                        <option value="normal"
                                            <?= (($editPlan['MembershipType'] ?? '') === 'normal') ? 'selected' : '' ?>>
                                            عضویت عادی
                                        </option>

                                        <option value="special"
                                            <?= (($editPlan['MembershipType'] ?? '') === 'special') ? 'selected' : '' ?>>
                                            عضویت ویژه
                                        </option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">مدت عضویت</label>

                                    <select name="duration_days" class="form-select" required>
                                        <?php
                                        $durations = [
                                            30 => '۱ ماه',
                                            90 => '۳ ماه',
                                            180 => '۶ ماه',
                                            365 => '۱۲ ماه'
                                        ];

                                        foreach ($durations as $days => $label):
                                        ?>
                                            <option
                                                value="<?= $days ?>"
                                                <?= ((int)($editPlan['DurationDays'] ?? 30) === $days) ? 'selected' : '' ?>
                                            >
                                                <?= $label ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">قیمت عضویت (تومان)</label>

                                    <input
                                        type="number"
                                        name="price"
                                        class="form-control"
                                        min="0"
                                        step="1000"
                                        placeholder="قیمت را وارد کنید"
                                        value="<?= e($editPlan['Price'] ?? '') ?>"
                                        required
                                    >
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">توضیحات طرح</label>

                                    <textarea
                                        name="description"
                                        class="form-control"
                                        rows="3"
                                        placeholder="توضیحات اختیاری درباره طرح..."
                                    ><?= e($editPlan['Description'] ?? '') ?></textarea>
                                </div>

                                <div class="form-check form-switch mb-4">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="is_active"
                                        id="is_active"
                                        value="1"
                                        <?= !isset($editPlan['IsActive']) || (int)$editPlan['IsActive'] === 1 ? 'checked' : '' ?>
                                    >

                                    <label class="form-check-label" for="is_active">
                                        طرح فعال باشد
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check-circle"></i>
                                    <?= $editPlan ? 'ذخیره تغییرات' : 'ثبت طرح عضویت' ?>
                                </button>

                                <?php if ($editPlan): ?>
                                    <a href="membership-plans.php"
                                       class="btn btn-light w-100 mt-2">
                                        انصراف از ویرایش
                                    </a>
                                <?php endif; ?>

                            </form>

                        </div>
                    </div>

                </div>

                <!-- فهرست طرح‌ها -->
                <div class="col-lg-8">

                    <div class="card shadow-sm border-0">

                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold">فهرست طرح‌های عضویت</h5>
                        </div>

                        <div class="card-body">

                            <div class="table-responsive">

                                <table class="table table-hover align-middle text-center">

                                    <thead class="table-light">
                                        <tr>
                                            <th>نام طرح</th>
                                            <th>نوع</th>
                                            <th>مدت</th>
                                            <th>قیمت</th>
                                            <th>وضعیت</th>
                                            <th>عملیات</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php if ($plans && $plans->num_rows > 0): ?>

                                            <?php while ($plan = $plans->fetch_assoc()): ?>

                                                <tr>

                                                    <td class="fw-bold">
                                                        <?= e($plan['PlanName']) ?>
                                                    </td>

                                                    <td>
                                                        <?php if ($plan['MembershipType'] === 'special'): ?>
                                                            <span class="badge bg-warning text-dark">
                                                                ویژه
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-info">
                                                                عادی
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <?php
                                                        $months = [
                                                            30 => '۱ ماه',
                                                            90 => '۳ ماه',
                                                            180 => '۶ ماه',
                                                            365 => '۱۲ ماه'
                                                        ];
                                                        echo $months[(int)$plan['DurationDays']]
                                                            ?? ((int)$plan['DurationDays'] . ' روز');
                                                        ?>
                                                    </td>

                                                    <td>
                                                        <?= number_format((float)$plan['Price']) ?>
                                                        <small>تومان</small>
                                                    </td>

                                                    <td>
                                                        <?php if ((int)$plan['IsActive'] === 1): ?>
                                                            <span class="badge bg-success">
                                                                فعال
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">
                                                                غیرفعال
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <div class="d-flex justify-content-center gap-1">

                                                            <a
                                                                href="membership-plans.php?edit=<?= (int)$plan['Plan_ID'] ?>"
                                                                class="btn btn-sm btn-outline-primary"
                                                                title="ویرایش"
                                                            >
                                                                <i class="bi bi-pencil"></i>
                                                            </a>

                                                            <form method="POST"
                                                                  action="membership-plans.php"
                                                                  onsubmit="return confirm('آیا از تغییر وضعیت این طرح مطمئن هستید؟');">

                                                                <input type="hidden" name="csrf_token"
                                                                       value="<?= e($_SESSION['csrf_token']) ?>">

                                                                <input type="hidden" name="action"
                                                                       value="toggle">

                                                                <input type="hidden" name="plan_id"
                                                                       value="<?= (int)$plan['Plan_ID'] ?>">

                                                                <button type="submit"
                                                                        class="btn btn-sm btn-outline-secondary"
                                                                        title="تغییر وضعیت">
                                                                    <i class="bi bi-power"></i>
                                                                </button>

                                                            </form>

                                                        </div>
                                                    </td>

                                                </tr>

                                            <?php endwhile; ?>

                                        <?php else: ?>

                                            <tr>
                                                <td colspan="6" class="text-muted py-4">
                                                    هنوز هیچ طرح عضویتی ثبت نشده است.
                                                </td>
                                            </tr>

                                        <?php endif; ?>

                                    </tbody>

                                </table>

                            </div>

                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include '../includes/footer.php'; ?>