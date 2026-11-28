<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

$id = (int)$_GET['id'];

if(isset($_POST['update']))
{
    $amount = $_POST['amount'];
    $paymentDate = $_POST['payment-date'];

    $sql = "UPDATE payments SET
            Amount='$amount',
            PaymentDate='$paymentDate'
            WHERE Payment_ID='$id'";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('اطلاعات با موفقیت ویرایش شد');</script>";
        echo "<script>window.location='payments.php';</script>";
        exit;
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

$sql = "SELECT payments.*, members.FirstName
        FROM payments
        INNER JOIN members
        ON payments.Member_ID = members.Member_ID
        WHERE Payment_ID='$id'";

$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);

?>

<div class="container">

    <h1>ویرایش پرداخت</h1>

    <form method="POST">

        <div class="form-group">

            <label>نام عضو</label>

            <input
                type="text"
                value="<?php echo $row['FirstName']; ?>"
                readonly>

        </div>

        <div class="form-group">

            <label>تاریخ پرداخت</label>

            <input
                type="date"
                name="payment-date"
                value="<?php echo $row['PaymentDate']; ?>"
                required>

        </div>

        <div class="form-group">

            <label>مبلغ</label>

            <input
                type="number"
                name="amount"
                value="<?php echo $row['Amount']; ?>"
                required>

        </div>

        <button type="submit" name="update" class="btn btn-primary">
            <i class="bi bi-check-circle"></i>
            ذخیره تغییرات
        </button>

        <a href="payments.php" class="btn btn-success">
            <i class="bi bi-arrow-right-circle"></i>
            بازگشت
        </a>

        <a href="../dashboard.php" class="btn btn-secondary">
            <i class="bi bi-house-door"></i>
            داشبورد
        </a>

    </form>

</div>

<?php include '../includes/footer.php'; ?>