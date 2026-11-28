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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function redirectService($message, $type = 'success') {
    $_SESSION['service_message'] = $message;
    $_SESSION['service_message_type'] = $type;
    header("Location: additional-services.php");
    exit;
}

$message = $_SESSION['service_message'] ?? '';
$messageType = $_SESSION['service_message_type'] ?? 'success';

unset($_SESSION['service_message'], $_SESSION['service_message_type']);

// عملیات فرم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        redirectService('درخواست نامعتبر است.', 'danger');
    }

    $action = $_POST['action'] ?? '';

    // فعال یا غیرفعال کردن خدمت
    if ($action === 'toggle') {

        $serviceId = (int)($_POST['service_id'] ?? 0);

        if ($serviceId <= 0) {
            redirectService('شناسه خدمت معتبر نیست.', 'danger');
        }

        $stmt = $conn->prepare("
            UPDATE additional_services
            SET IsActive = IF(IsActive = 1, 0, 1)
            WHERE Service_ID = ?
        ");

        $stmt->bind_param("i", $serviceId);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            redirectService('وضعیت خدمت تغییر کرد.');
        }

        redirectService('خدمت پیدا نشد یا تغییری انجام نشد.', 'danger');
    }

    // ثبت یا ویرایش خدمت
    if ($action === 'save') {

        $serviceId = (int)($_POST['service_id'] ?? 0);
        $serviceName = trim($_POST['service_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priceInput = trim($_POST['price'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($serviceName === '') {
            redirectService('نام خدمت را وارد کنید.', 'danger');
        }

        if (
            $priceInput === '' ||
            !is_numeric($priceInput) ||
            (float)$priceInput < 0
        ) {
            redirectService('قیمت واردشده معتبر نیست.', 'danger');
        }

        $price = (float)$priceInput;

        if ($serviceId > 0) {

            $stmt = $conn->prepare("
                UPDATE additional_services
                SET ServiceName = ?,
                    Description = ?,
                    Price = ?,
                    IsActive = ?
                WHERE Service_ID = ?
            ");

            $stmt->bind_param(
                "ssdii",
                $serviceName,
                $description,
                $price,
                $isActive,
                $serviceId
            );

            if ($stmt->execute()) {
                redirectService('خدمت با موفقیت ویرایش شد.');
            }

            redirectService('خطا در ویرایش خدمت.', 'danger');

        } else {

            $stmt = $conn->prepare("
                INSERT INTO additional_services
                (ServiceName, Description, Price, IsActive)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssdi",
                $serviceName,
                $description,
                $price,
                $isActive
            );

            if ($stmt->execute()) {
                redirectService('خدمت جدید با موفقیت ثبت شد.');
            }

            redirectService('خطا در ثبت خدمت.', 'danger');
        }
    }
}

// دریافت اطلاعات خدمت برای ویرایش
$editService = null;
$editId = (int)($_GET['edit'] ?? 0);

if ($editId > 0) {

    $stmt = $conn->prepare("
        SELECT *
        FROM additional_services
        WHERE Service_ID = ?
    ");

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editService = $stmt->get_result()->fetch_assoc();

    if (!$editService) {
        $message = 'خدمت موردنظر پیدا نشد.';
        $messageType = 'danger';
    }
}

// دریافت خدمات
$services = $conn->query("
    SELECT *
    FROM additional_services
    ORDER BY CreatedAt DESC, Service_ID DESC
");

// آمار خدمات
$statsResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(IsActive = 1), 0) AS active,
        COALESCE(SUM(IsActive = 0), 0) AS inactive
    FROM additional_services
");

$stats = $statsResult->fetch_assoc();

include '../includes/header.php';
?>

<div class="main-wrapper">

    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">

        <?php include '../includes/navbar.php'; ?>

        <div class="container-fluid py-4">

            <div class="mb-4">
                <h3 class="fw-bold mb-2">مدیریت خدمات جانبی</h3>
                <p class="text-muted mb-0">
                    تعریف خدمات قابل خرید و تعیین قیمت آن‌ها
                </p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= e($messageType) ?> alert-dismissible fade show">
                    <?= e($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- آمار خدمات -->
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div class="text-muted mb-2">کل خدمات</div>
                            <h3 class="fw-bold mb-0">
                                <?= (int)$stats['total'] ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div class="text-muted mb-2">خدمات فعال</div>
                            <h3 class="fw-bold text-success mb-0">
                                <?= (int)$stats['active'] ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div class="text-muted mb-2">خدمات غیرفعال</div>
                            <h3 class="fw-bold text-danger mb-0">
                                <?= (int)$stats['inactive'] ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <div class="row g-4">

                <!-- فرم ثبت خدمت -->
                <div class="col-lg-4">

                    <div class="card shadow-sm border-0">

                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold">
                                <?= $editService ? 'ویرایش خدمت' : 'تعریف خدمت جدید' ?>
                            </h5>
                        </div>

                        <div class="card-body">

                            <form method="POST" action="additional-services.php">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="action" value="save">

                                <input type="hidden" name="service_id"
                                       value="<?= (int)($editService['Service_ID'] ?? 0) ?>">

                                <div class="mb-3">
                                    <label class="form-label">نام خدمت</label>

                                    <input
                                        type="text"
                                        name="service_name"
                                        class="form-control"
                                        placeholder="مثلاً برنامه تمرینی"
                                        value="<?= e($editService['ServiceName'] ?? '') ?>"
                                        required
                                    >
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">قیمت خدمت (تومان)</label>

                                    <input
                                        type="number"
                                        name="price"
                                        class="form-control"
                                        min="0"
                                        step="1000"
                                        placeholder="قیمت را وارد کنید"
                                        value="<?= e($editService['Price'] ?? '') ?>"
                                        required
                                    >
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">توضیحات</label>

                                    <textarea
                                        name="description"
                                        class="form-control"
                                        rows="4"
                                        placeholder="توضیحات مربوط به خدمت..."
                                    ><?= e($editService['Description'] ?? '') ?></textarea>
                                </div>

                                <div class="form-check form-switch mb-4">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="is_active"
                                        id="is_active"
                                        value="1"
                                        <?= !isset($editService['IsActive']) ||
                                            (int)$editService['IsActive'] === 1 ? 'checked' : '' ?>
                                    >

                                    <label class="form-check-label" for="is_active">
                                        خدمت فعال باشد
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check-circle"></i>
                                    <?= $editService ? 'ذخیره تغییرات' : 'ثبت خدمت' ?>
                                </button>

                                <?php if ($editService): ?>
                                    <a href="additional-services.php"
                                       class="btn btn-light w-100 mt-2">
                                        انصراف از ویرایش
                                    </a>
                                <?php endif; ?>

                            </form>

                        </div>
                    </div>

                </div>

                <!-- فهرست خدمات -->
                <div class="col-lg-8">

                    <div class="card shadow-sm border-0">

                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold">فهرست خدمات باشگاه</h5>
                        </div>

                        <div class="card-body">

                            <div class="table-responsive">

                                <table class="table table-hover align-middle text-center">

                                    <thead class="table-light">
                                        <tr>
                                            <th>نام خدمت</th>
                                            <th>قیمت</th>
                                            <th>توضیحات</th>
                                            <th>وضعیت</th>
                                            <th>عملیات</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php if ($services && $services->num_rows > 0): ?>

                                            <?php while ($service = $services->fetch_assoc()): ?>

                                                <tr>

                                                    <td class="fw-bold">
                                                        <?= e($service['ServiceName']) ?>
                                                    </td>

                                                    <td class="text-nowrap">
                                                        <?= number_format((float)$service['Price']) ?>
                                                        <small>تومان</small>
                                                    </td>

                                                    <td>
                                                        <?= e($service['Description'] ?: '---') ?>
                                                    </td>

                                                    <td>
                                                        <?php if ((int)$service['IsActive'] === 1): ?>
                                                            <span class="badge bg-success">فعال</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">غیرفعال</span>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <div class="d-flex justify-content-center gap-1">

                                                            <a
                                                                href="additional-services.php?edit=<?= (int)$service['Service_ID'] ?>"
                                                                class="btn btn-sm btn-outline-primary"
                                                                title="ویرایش"
                                                            >
                                                                <i class="bi bi-pencil"></i>
                                                            </a>

                                                            <form
                                                                method="POST"
                                                                action="additional-services.php"
                                                                onsubmit="return confirm('وضعیت این خدمت تغییر کند؟');"
                                                            >

                                                                <input type="hidden" name="csrf_token"
                                                                       value="<?= e($_SESSION['csrf_token']) ?>">

                                                                <input type="hidden" name="action"
                                                                       value="toggle">

                                                                <input type="hidden" name="service_id"
                                                                       value="<?= (int)$service['Service_ID'] ?>">

                                                                <button
                                                                    type="submit"
                                                                    class="btn btn-sm btn-outline-secondary"
                                                                    title="تغییر وضعیت"
                                                                >
                                                                    <i class="bi bi-power"></i>
                                                                </button>

                                                            </form>

                                                        </div>
                                                    </td>

                                                </tr>

                                            <?php endwhile; ?>

                                        <?php else: ?>

                                            <tr>
                                                <td colspan="5" class="text-muted py-4">
                                                    هنوز خدمتی ثبت نشده است.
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