<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

// ثبت پرداخت
if(isset($_POST['save_payment']))
{
    $memberID = $_POST['member-id'];
    $paymentDate = $_POST['payment-date'];
    $amount = $_POST['amount'];

    $sql = "INSERT INTO payments
            (Amount, PaymentDate, Member_ID)
            VALUES
            ('$amount',
             '$paymentDate',
             '$memberID')";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('پرداخت با موفقیت ثبت شد');</script>";
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

// نمایش پرداخت ها
$sql="SELECT
payments.Payment_ID,
payments.Amount,
payments.PaymentDate,
members.FirstName
FROM payments
INNER JOIN members
ON payments.Member_ID=members.Member_ID";

$result=mysqli_query($conn,$sql);

?>

<div class="container">

<h1>مدیریت پرداخت‌ها</h1>

<form method="POST">

<div class="form-group">

<label>عضو</label>

<select name="member-id" required>

<option value="">انتخاب عضو</option>

<?php

$members=mysqli_query($conn,"SELECT Member_ID,FirstName FROM members");

while($member=mysqli_fetch_assoc($members))
{
?>

<option value="<?php echo $member['Member_ID'];?>">

<?php echo $member['Member_ID']." - ".$member['FirstName'];?>

</option>

<?php
}
?>

</select>

</div>

<div class="form-group">

<label>تاریخ پرداخت</label>

<input
type="date"
name="payment-date"
required>

</div>

<div class="form-group">

<label>مبلغ</label>

<input
type="number"
name="amount"
required>

</div>

<button
type="submit"
name="save_payment">

ثبت پرداخت

</button>

</form>

<hr>

<h2>لیست پرداخت‌ها</h2>

<table class="table table-bordered table-hover">
<tr>

<th>کد پرداخت</th>

<th>نام عضو</th>

<th>تاریخ پرداخت</th>

<th>مبلغ</th>

<th>عملیات</th>

</tr>

<?php

while($row=mysqli_fetch_assoc($result))
{
?>

<tr>

<td><?php echo $row['Payment_ID']; ?></td>

<td><?php echo $row['FirstName']; ?></td>

<td><?php echo $row['PaymentDate']; ?></td>

<td><?php echo $row['Amount']; ?></td>

<td>

<a class="action-btn edit"
href="edit-payment.php?id=<?php echo $row['Payment_ID']; ?>">
ویرایش

</a>

|

<a class="action-btn delete"
onclick="return confirm('از حذف این پرداخت مطمئن هستید؟')"
href="delete-payment.php?id=<?php echo $row['Payment_ID']; ?>">
حذف

</a>

</td>

</tr>

<?php
}
?>

</table>

<br>

<a href="../dashboard.php">
بازگشت به صفحه اصلی

</a>

</div>

<?php include '../includes/footer.php'; ?>