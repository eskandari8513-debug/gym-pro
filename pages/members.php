
<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

$conn->set_charset("utf8mb4");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// تبدیل تاریخ میلادی دیتابیس به شمسی برای نمایش
function jalaliDate($date) {
    if (empty($date) || $date === '0000-00-00') {
        return '—';
    }

    try {
        return Jalalian::fromDateTime(new DateTime($date))->format('Y/m/d');
    } catch (Throwable $e) {
        return '—';
    }
}

// تبدیل اعداد فارسی و عربی به انگلیسی
function normalizeDigits($value) {
    $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    $english = ['0','1','2','3','4','5','6','7','8','9'];

    $value = str_replace($persian, $english, $value);
    return str_replace($arabic, $english, $value);
}

// تبدیل تاریخ شمسی به میلادی برای ذخیره در دیتابیس
function jalaliToGregorian($date) {
    if (empty($date)) {
        return false;
    }

    try {
        $date = normalizeDigits(trim($date));

        if (!preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $date)) {
            return false;
        }

        $jalali = Jalalian::fromFormat('Y/m/d', $date);

        // جلوگیری از پذیرفتن تاریخ نامعتبر
        if ($jalali->format('Y/m/d') !== $date) {
            return false;
        }

        return $jalali->toCarbon()->format('Y-m-d');

    } catch (Throwable $e) {
        return false;
    }
}

$message = '';
$messageType = 'success';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$formData = [
    'first-name' => '',
    'national_ID' => '',
    'phone-number' => '',
    'gender' => '',
    'date-of-birth' => '',
    'registration-date' => Jalalian::now()->format('Y/m/d')
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($formData as $key => $value) {
        if (isset($_POST[$key])) {
            $formData[$key] = trim($_POST[$key]);
        }
    }

    $firstName = $formData['first-name'];
    $nationalID = $formData['national_ID'];
    $phone = $formData['phone-number'];
    $gender = $formData['gender'];

    // تاریخ‌های دریافتی از فرم شمسی هستند
    $jalaliDOB = $formData['date-of-birth'];
    $jalaliRegDate = $formData['registration-date'];

    // تبدیل تاریخ‌ها به میلادی برای دیتابیس
    $dateOfBirth = jalaliToGregorian($jalaliDOB);
    $regDate = jalaliToGregorian($jalaliRegDate);

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
        $messageType = 'danger';

    } elseif (
        $firstName === '' ||
        $nationalID === '' ||
        $phone === '' ||
        !in_array($gender, ['male', 'female'], true) ||
        $jalaliDOB === '' ||
        $jalaliRegDate === ''
    ) {

        $message = 'لطفاً تمام فیلدهای ضروری را تکمیل کنید.';
        $messageType = 'danger';

    } elseif (!$dateOfBirth || !$regDate) {

        $message = 'تاریخ واردشده معتبر نیست.';
        $messageType = 'danger';

    } elseif ($dateOfBirth > date('Y-m-d')) {

        $message = 'تاریخ تولد نمی‌تواند در آینده باشد.';
        $messageType = 'danger';

    } elseif ($regDate > date('Y-m-d')) {

        $message = 'تاریخ ثبت‌نام نمی‌تواند در آینده باشد.';
        $messageType = 'danger';

    } else {

        $duplicateStmt = $conn->prepare(
            "SELECT Member_ID
             FROM members
             WHERE National_ID = ? OR PhoneNumber = ?
             LIMIT 1"
        );

        $duplicateStmt->bind_param("ss", $nationalID, $phone);
        $duplicateStmt->execute();

        $duplicate = $duplicateStmt->get_result()->fetch_assoc();
        $duplicateStmt->close();

        if ($duplicate) {

            $message = 'عضوی با این کد ملی یا شماره تماس قبلاً ثبت شده است.';
            $messageType = 'danger';

        } else {

            $sql = "INSERT INTO members
                (
                    FirstName,
                    National_ID,
                    PhoneNumber,
                    Gender,
                    DateOfBirth,
                    RegistrationDate
                )
                VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "ssssss",
                    $firstName,
                    $nationalID,
                    $phone,
                    $gender,
                    $dateOfBirth,
                    $regDate
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    header("Location: members.php?success=1");
                    exit();

                } else {

                    $message = 'خطا در ثبت عضو: ' . $stmt->error;
                    $messageType = 'danger';
                    $stmt->close();
                }

            } else {

                $message = 'خطا در آماده‌سازی اطلاعات: ' . $conn->error;
                $messageType = 'danger';
            }
        }
    }
}

if (isset($_GET['success'])) {
    $message = 'عضو با موفقیت ثبت شد.';
    $messageType = 'success';
}

if (isset($_GET['edit_success'])) {
    $message = 'اطلاعات عضو با موفقیت ویرایش شد.';
    $messageType = 'success';
}

if (isset($_GET['delete_success'])) {
    $message = 'عضو با موفقیت حذف شد.';
    $messageType = 'success';
}

if (isset($_GET['delete_error'])) {

    $deleteErrors = [
        'invalid' => 'درخواست حذف معتبر نیست.',
        'notfound' => 'عضو موردنظر پیدا نشد.',
        'history' => 'این عضو دارای سوابق عضویت، پرداخت، خرید خدمات یا حضور و غیاب است و امکان حذف مستقیم او وجود ندارد.',
        'database' => 'هنگام حذف عضو خطایی رخ داد.'
    ];

    $errorKey = $_GET['delete_error'];

    $message = $deleteErrors[$errorKey] ?? 'خطای نامشخص در حذف عضو.';
    $messageType = 'danger';
}

if (isset($_GET['edit_error']) && $_GET['edit_error'] === 'notfound') {
    $message = 'عضو موردنظر پیدا نشد.';
    $messageType = 'danger';
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        m.*,
        s.Subscription_ID,
        s.StartDate AS SubscriptionStart,
        s.EndDate AS SubscriptionEnd,
        s.Status AS SubscriptionStatus,
        p.PlanName

    FROM members m

    LEFT JOIN member_subscriptions s
        ON s.Subscription_ID = (
            SELECT ms.Subscription_ID
            FROM member_subscriptions ms
            WHERE ms.Member_ID = m.Member_ID
            ORDER BY
                CASE
                    WHEN ms.Status = 'active'
                         AND CURDATE() BETWEEN ms.StartDate AND ms.EndDate THEN 0
                    WHEN ms.StartDate > CURDATE()
                         AND ms.Status = 'active' THEN 1
                    ELSE 2
                END,
                CASE
                    WHEN ms.StartDate > CURDATE() THEN ms.StartDate
                    ELSE NULL
                END ASC,
                ms.StartDate DESC,
                ms.Subscription_ID DESC
            LIMIT 1
        )

    LEFT JOIN membership_plans p
        ON p.Plan_ID = s.Plan_ID
";

if ($search !== '') {
    $sql .= "
        WHERE
            m.FirstName LIKE ?
            OR m.National_ID LIKE ?
            OR m.PhoneNumber LIKE ?
    ";
}

$sql .= " ORDER BY m.Member_ID DESC";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $searchValue = '%' . $search . '%';

    $stmt->bind_param(
        "sss",
        $searchValue,
        $searchValue,
        $searchValue
    );
}

$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';
?>

<!-- استایل تقویم شمسی -->
<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css"
>

<div class="content members-page">

    <div class="members-heading">

        <div>
            <h2>
                <i class="bi bi-people-fill"></i>
                مدیریت اعضا
            </h2>
            <p>مدیریت اطلاعات شخصی و سوابق اعضای باشگاه</p>
        </div>

        <span class="members-heading-badge">
            <i class="bi bi-shield-check"></i>
            پنل مدیریت اعضا
        </span>

    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?> members-alert">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <!-- فرم ثبت عضو -->

    <div class="card members-card mb-4">

        <div class="card-header members-card-header">
            <div class="members-card-title">
                <span class="members-title-icon">
                    <i class="bi bi-person-plus-fill"></i>
                </span>

                <div>
                    <h5>ثبت عضو جدید</h5>
                    <small>اطلاعات اولیه عضو را وارد کنید</small>
                </div>
            </div>
        </div>

        <div class="card-body members-card-body">

            <div class="alert alert-info members-info">
                <i class="bi bi-info-circle-fill"></i>
                در این بخش فقط اطلاعات شخصی عضو ثبت می‌شود.
                برای تعیین پلن و تاریخ عضویت، از بخش ثبت عضویت جدید استفاده کنید.
            </div>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">نام و نام خانوادگی</label>
                        <input
                            type="text"
                            name="first-name"
                            class="form-control"
                            placeholder="نام کامل عضو"
                            value="<?= e($formData['first-name']) ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">کد ملی</label>
                        <input
                            type="text"
                            name="national_ID"
                            class="form-control"
                            placeholder="کد ملی عضو"
                            value="<?= e($formData['national_ID']) ?>"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">شماره تماس</label>
                        <input
                            type="tel"
                            name="phone-number"
                            class="form-control"
                            placeholder="مثلاً 09123456789"
                            value="<?= e($formData['phone-number']) ?>"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">جنسیت</label>
                        <select name="gender" class="form-select" required>
                            <option value="">انتخاب کنید</option>
                            <option value="male" <?= $formData['gender'] === 'male' ? 'selected' : '' ?>>مرد</option>
                            <option value="female" <?= $formData['gender'] === 'female' ? 'selected' : '' ?>>زن</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">تاریخ تولد</label>
                        <input
                            type="text"
                            name="date-of-birth"
                            class="form-control jalali-datepicker"
                            placeholder="مثلاً ۱۳۸۳/۰۵/۲۰"
                            value="<?= e($formData['date-of-birth']) ?>"
                            autocomplete="off"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">تاریخ ثبت‌نام</label>
                        <input
                            type="text"
                            name="registration-date"
                            class="form-control jalali-datepicker"
                            value="<?= e($formData['registration-date']) ?>"
                            autocomplete="off"
                            required
                        >
                    </div>

                </div>

                <div class="members-form-actions">
                    <button type="submit" class="btn btn-success members-submit">
                        <i class="bi bi-person-check-fill"></i>
                        ثبت عضو
                    </button>
                </div>

            </form>

        </div>
    </div>

    <!-- جست‌وجوی اعضا -->

    <div class="card members-card mb-4">

        <div class="card-body members-search-body">

            <div class="members-search-title">
                <i class="bi bi-search"></i>
                جست‌وجوی اعضا
            </div>

            <form method="GET" class="row g-3 align-items-end">

                <div class="col-md-9">
                    <label class="form-label">عبارت جست‌وجو</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="نام، کد ملی یا شماره تماس..."
                        value="<?= e($search) ?>"
                    >
                </div>

                <div class="col-md-3 d-flex gap-2">

                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i>
                        جست‌وجو
                    </button>

                    <a href="members.php" class="btn btn-light members-clear">
                        پاک کردن
                    </a>

                </div>

            </form>

        </div>
    </div>

    <!-- جدول اعضا -->

    <div class="card members-card">

        <div class="card-header members-card-header members-list-header">

            <div class="members-card-title">
                <span class="members-title-icon">
                    <i class="bi bi-list-ul"></i>
                </span>

                <div>
                    <h5>لیست اعضای باشگاه</h5>
                    <small>اطلاعات اعضا و وضعیت اشتراک</small>
                </div>
            </div>

        </div>

        <div class="card-body members-table-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover text-center align-middle members-table">

                    <thead>
                        <tr>
                            <th>کد</th>
                            <th>نام</th>
                            <th>کد ملی</th>
                            <th>تلفن</th>
                            <th>جنسیت</th>
                            <th>تولد</th>
                            <th>تاریخ ثبت‌نام</th>
                            <th>پلن عضویت</th>
                            <th>شروع عضویت</th>
                            <th>پایان عضویت</th>
                            <th>وضعیت اشتراک</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <?php
                            $today = date('Y-m-d');

                            $start = $row['SubscriptionStart'];
                            $end = $row['SubscriptionEnd'];
                            $subscriptionStatus = $row['SubscriptionStatus'];

                            $status = 'بدون عضویت';
                            $badge = 'secondary';
                            $remaining = 'اشتراکی ثبت نشده';

                            if ($start && $end) {

                                if ($subscriptionStatus !== 'active') {
                                    $status = 'غیرفعال';
                                    $badge = 'secondary';
                                    $remaining = 'اشتراک غیرفعال است';

                                } elseif ($end < $today) {
                                    $status = 'منقضی شده';
                                    $badge = 'danger';
                                    $remaining = 'پایان یافته';

                                } elseif ($start > $today) {
                                    $status = 'شروع نشده';
                                    $badge = 'secondary';
                                    $remaining = 'هنوز شروع نشده';

                                } else {

                                    $days = (int)(
                                        (strtotime($end) - strtotime($today)) / 86400
                                    );

                                    if ($days <= 7) {
                                        $status = 'نزدیک به انقضا';
                                        $badge = 'warning';
                                    } else {
                                        $status = 'فعال';
                                        $badge = 'success';
                                    }

                                    $remaining = $days . ' روز باقی‌مانده';
                                }
                            }
                            ?>

                            <tr>

                                <td><?= e($row['Member_ID']) ?></td>
                                <td><?= e($row['FirstName']) ?></td>
                                <td><?= e($row['National_ID']) ?></td>
                                <td><?= e($row['PhoneNumber']) ?></td>

                                <td>
                                    <?= $row['Gender'] === 'male' ? 'مرد' : 'زن' ?>
                                </td>

                                <td><?= e(jalaliDate($row['DateOfBirth'])) ?></td>
                                <td><?= e(jalaliDate($row['RegistrationDate'])) ?></td>
                                <td><?= e($row['PlanName'] ?? '—') ?></td>
                                <td><?= e(jalaliDate($start)) ?></td>
                                <td><?= e(jalaliDate($end)) ?></td>

                                <td>
                                    <span class="badge bg-<?= e($badge) ?>">
                                        <?= e($status) ?>
                                    </span>

                                    <div class="small mt-1">
                                        <?= e($remaining) ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="members-actions">

                                        <a
                                            class="btn btn-success btn-sm"
                                            href="assign-membership.php?member_id=<?= (int)$row['Member_ID'] ?>"
                                        >
                                            <i class="bi bi-card-checklist"></i>
                                            ثبت عضویت
                                        </a>

                                        <a
                                            class="btn btn-warning btn-sm"
                                            href="edit-member.php?id=<?= (int)$row['Member_ID'] ?>"
                                        >
                                            <i class="bi bi-pencil"></i>
                                            ویرایش
                                        </a>

                                        <form
                                            method="POST"
                                            action="delete-member.php"
                                            onsubmit="return confirm('آیا از حذف این عضو مطمئن هستید؟')"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$row['Member_ID'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                                حذف
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="12" class="text-center text-muted p-4">
                                عضوی برای نمایش وجود ندارد.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>

<?php
$stmt->close();
?>

<!-- کتابخانه و راه‌اندازی تقویم شمسی -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

<script>
$(document).ready(function () {

    $('.jalali-datepicker').persianDatepicker({
        format: 'YYYY/MM/DD',
        autoClose: true,
        initialValue: false,
        calendar: {
            persian: {
                locale: 'fa'
            }
        }
    });

});
</script>

<?php include '../includes/footer.php'; ?>
