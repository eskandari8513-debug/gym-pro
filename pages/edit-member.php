
<?php
require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;

adminEmployee();

$conn->set_charset("utf8mb4");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// تبدیل تاریخ میلادی دیتابیس به شمسی
function jalaliDate($date) {
    if (empty($date) || $date === '0000-00-00') {
        return '';
    }

    try {
        return Jalalian::fromDateTime(new DateTime($date))->format('Y/m/d');
    } catch (Throwable $e) {
        return '';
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

        if ($jalali->format('Y/m/d') !== $date) {
            return false;
        }

        return $jalali->toCarbon()->format('Y-m-d');

    } catch (Throwable $e) {
        return false;
    }
}

$message = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: members.php");
    exit;
}

// دریافت اطلاعات عضو
$stmt = $conn->prepare(
    "SELECT * FROM members WHERE Member_ID = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    header("Location: members.php?edit_error=notfound");
    exit;
}

// تبدیل تاریخ‌های ذخیره‌شده به شمسی برای نمایش در فرم
$displayDOB = jalaliDate($row['DateOfBirth']);
$displayRegDate = jalaliDate($row['RegistrationDate']);

// توکن امنیتی
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ذخیره تغییرات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $firstName = trim($_POST['first-name'] ?? '');
    $nationalID = trim($_POST['national_ID'] ?? '');
    $phone = trim($_POST['phone-number'] ?? '');
    $gender = $_POST['gender'] ?? '';

    // تاریخ‌های دریافتی از فرم شمسی هستند
    $jalaliDOB = normalizeDigits(trim($_POST['date-of-birth'] ?? ''));
    $jalaliRegDate = normalizeDigits(trim($_POST['registration-date'] ?? ''));

    // حفظ تاریخ‌های واردشده برای نمایش مجدد در فرم
    $displayDOB = $jalaliDOB;
    $displayRegDate = $jalaliRegDate;

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';

    } elseif (
        $firstName === '' ||
        $nationalID === '' ||
        $phone === '' ||
        !in_array($gender, ['male', 'female'], true) ||
        $jalaliDOB === '' ||
        $jalaliRegDate === ''
    ) {

        $message = 'لطفاً تمام فیلدها را تکمیل کنید.';

    } else {

        // تبدیل تاریخ‌ها به میلادی
        $dateOfBirth = jalaliToGregorian($jalaliDOB);
        $regDate = jalaliToGregorian($jalaliRegDate);

        if (!$dateOfBirth || !$regDate) {

            $message = 'تاریخ واردشده معتبر نیست.';

        } elseif ($dateOfBirth > date('Y-m-d')) {

            $message = 'تاریخ تولد نمی‌تواند در آینده باشد.';

        } elseif ($regDate > date('Y-m-d')) {

            $message = 'تاریخ ثبت‌نام نمی‌تواند در آینده باشد.';

        } else {

            // بررسی تکراری نبودن کد ملی و شماره تماس
            $duplicateStmt = $conn->prepare(
                "SELECT Member_ID
                 FROM members
                 WHERE (National_ID = ? OR PhoneNumber = ?)
                 AND Member_ID != ?
                 LIMIT 1"
            );

            $duplicateStmt->bind_param(
                "ssi",
                $nationalID,
                $phone,
                $id
            );

            $duplicateStmt->execute();

            $duplicate = $duplicateStmt->get_result()->fetch_assoc();
            $duplicateStmt->close();

            if ($duplicate) {

                $message = 'کد ملی یا شماره تماس واردشده متعلق به عضو دیگری است.';

            } else {

                $updateStmt = $conn->prepare(
                    "UPDATE members SET
                        FirstName = ?,
                        National_ID = ?,
                        PhoneNumber = ?,
                        Gender = ?,
                        DateOfBirth = ?,
                        RegistrationDate = ?
                     WHERE Member_ID = ?"
                );

                if ($updateStmt) {

                    $updateStmt->bind_param(
                        "ssssssi",
                        $firstName,
                        $nationalID,
                        $phone,
                        $gender,
                        $dateOfBirth,
                        $regDate,
                        $id
                    );

                    if ($updateStmt->execute()) {

                        $updateStmt->close();

                        header("Location: members.php?edit_success=1");
                        exit;

                    } else {

                        $message = 'خطا در ذخیره اطلاعات: ' . $updateStmt->error;
                        $updateStmt->close();
                    }

                } else {

                    $message = 'خطا در آماده‌سازی اطلاعات: ' . $conn->error;
                }
            }
        }
    }

    // حفظ اطلاعات واردشده در صورت بروز خطا
    $row['FirstName'] = $firstName;
    $row['National_ID'] = $nationalID;
    $row['PhoneNumber'] = $phone;
    $row['Gender'] = $gender;
}

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';
?>

<!-- استایل تقویم شمسی -->
<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css"
>

<div class="content">

    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">
                <i class="bi bi-pencil-square"></i>
                ویرایش اطلاعات عضو
            </h5>
        </div>

        <div class="card-body">

            <div class="alert alert-info">
                در این صفحه فقط اطلاعات شخصی عضو ویرایش می‌شود.
                برای تغییر یا تمدید اشتراک، از بخش ثبت عضویت جدید استفاده کنید.
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-danger">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">نام و نام خانوادگی</label>
                        <input
                            type="text"
                            name="first-name"
                            class="form-control"
                            value="<?= e($row['FirstName']) ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">کد ملی</label>
                        <input
                            type="text"
                            name="national_ID"
                            class="form-control"
                            value="<?= e($row['National_ID']) ?>"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">شماره تماس</label>
                        <input
                            type="tel"
                            name="phone-number"
                            class="form-control"
                            value="<?= e($row['PhoneNumber']) ?>"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">جنسیت</label>

                        <select name="gender" class="form-select" required>

                            <option value="male"
                                <?= $row['Gender'] === 'male' ? 'selected' : '' ?>>
                                مرد
                            </option>

                            <option value="female"
                                <?= $row['Gender'] === 'female' ? 'selected' : '' ?>>
                                زن
                            </option>

                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">تاریخ تولد</label>

                        <input
                            type="text"
                            name="date-of-birth"
                            class="form-control jalali-datepicker"
                            placeholder="مثلاً ۱۳۸۳/۰۵/۲۰"
                            value="<?= e($displayDOB) ?>"
                            autocomplete="off"
                            required
                        >
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">تاریخ ثبت‌نام</label>

                        <input
                            type="text"
                            name="registration-date"
                            class="form-control jalali-datepicker"
                            value="<?= e($displayRegDate) ?>"
                            autocomplete="off"
                            required
                        >
                    </div>

                </div>

                <button
                    type="submit"
                    name="update"
                    class="btn btn-primary"
                >
                    <i class="bi bi-check-circle"></i>
                    ذخیره تغییرات
                </button>

                <a href="members.php" class="btn btn-secondary">
                    بازگشت
                </a>

            </form>

        </div>
    </div>

</div>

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
