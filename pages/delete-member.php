
<?php
require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';

adminOnly();

$conn->set_charset("utf8mb4");

// فقط درخواست POST مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: members.php");
    exit;
}

// دریافت اطلاعات درخواست
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$csrfToken = $_POST['csrf_token'] ?? '';

// بررسی شناسه و توکن امنیتی
if (
    !$id ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    header("Location: members.php?delete_error=invalid");
    exit;
}

try {

    // شروع تراکنش
    $conn->begin_transaction();

    // بررسی وجود عضو و قفل کردن رکورد تا پایان تراکنش
    $stmt = $conn->prepare(
        "SELECT Member_ID
         FROM members
         WHERE Member_ID = ?
         FOR UPDATE"
    );

    if (!$stmt) {
        throw new Exception("Prepare failed");
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $member = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$member) {
        $conn->rollback();

        header("Location: members.php?delete_error=notfound");
        exit;
    }

    // بررسی سوابق مالی، عضویت و حضور و غیاب
    $stmt = $conn->prepare(
        "SELECT
            (SELECT COUNT(*)
             FROM member_subscriptions
             WHERE Member_ID = ?) AS subscriptions,

            (SELECT COUNT(*)
             FROM payments
             WHERE Member_ID = ?) AS payments,

            (SELECT COUNT(*)
             FROM attendance
             WHERE Member_ID = ?) AS attendance_records,

            (SELECT COUNT(*)
             FROM member_service_purchases
             WHERE Member_ID = ?) AS service_purchases"
    );

    if (!$stmt) {
        throw new Exception("Prepare failed");
    }

    $stmt->bind_param("iiii", $id, $id, $id, $id);
    $stmt->execute();

    $history = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // بررسی وجود سابقه
    $hasHistory =
        (int)$history['subscriptions'] > 0 ||
        (int)$history['payments'] > 0 ||
        (int)$history['attendance_records'] > 0 ||
        (int)$history['service_purchases'] > 0;

    if ($hasHistory) {

        $conn->rollback();

        header("Location: members.php?delete_error=history");
        exit;
    }

    // حذف عضو بدون سابقه
    $stmt = $conn->prepare(
        "DELETE FROM members
         WHERE Member_ID = ?"
    );

    if (!$stmt) {
        throw new Exception("Prepare failed");
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        $stmt->close();
        throw new Exception("Delete failed");
    }

    $stmt->close();

    // ثبت نهایی عملیات
    $conn->commit();

    header("Location: members.php?delete_success=1");
    exit;

} catch (Throwable $e) {

    // لغو عملیات در صورت بروز خطا
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // جلوگیری از نمایش خطای داخلی به کاربر
    }

    error_log("Delete member error: " . $e->getMessage());

    header("Location: members.php?delete_error=database");
    exit;
}
