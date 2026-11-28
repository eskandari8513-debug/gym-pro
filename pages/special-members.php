<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

// ثبت عضو ویژه
if(isset($_POST['save_special_member']))
{

    $memberID = $_POST['member-id'];
    $discount = $_POST['discount'];
    $level = $_POST['level'];

    // بررسی ثبت تکراری
    $check = mysqli_query($conn,"SELECT * FROM specialmembers WHERE Member_ID='$memberID'");

    if(mysqli_num_rows($check)>0)
    {
        echo "<script>alert('این عضو قبلاً به عنوان عضو ویژه ثبت شده است');</script>";
    }
    else
    {
        $sql = "INSERT INTO specialmembers
                (Member_ID, DiscountPercent, SpecialLevel)
                VALUES
                ('$memberID','$discount','$level')";

        if(mysqli_query($conn,$sql))
        {
            echo "<script>alert('عضو ویژه با موفقیت ثبت شد');</script>";
        }
        else
        {
            echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
        }
    }
}

// نمایش اطلاعات
$sql="SELECT
specialmembers.Member_ID,
members.FirstName,
specialmembers.DiscountPercent,
specialmembers.SpecialLevel
FROM specialmembers
INNER JOIN members
ON specialmembers.Member_ID=members.Member_ID";

$result=mysqli_query($conn,$sql);

?>



<div class="container">

<h1>اطلاعات اعضای ویژه</h1>

<form method="POST">

<div class="form-group">

<label>عضو</label>

<select name="member-id" required>

<option value="">انتخاب عضو</option>

<?php

$members=mysqli_query($conn,"SELECT Member_ID,FirstName FROM members");

while($m=mysqli_fetch_assoc($members))
{
?>

<option value="<?php echo $m['Member_ID'];?>">

<?php echo $m['Member_ID']." - ".$m['FirstName'];?>

</option>

<?php
}
?>

</select>

</div>

<div class="form-group">

<label>درصد تخفیف</label>

<input
type="number"
name="discount"
min="0"
max="100"
required>

</div>

<div class="form-group">

<label>سطح ویژه</label>

<input
type="text"
name="level"
required>

</div>

<button
type="submit"
name="save_special_member">

ثبت عضو ویژه

</button>

</form>

<hr>

<h2>لیست اعضای ویژه</h2>

<table class="table table-bordered table-hover">

<tr>

<th>کد عضو</th>

<th>نام</th>

<th>درصد تخفیف</th>

<th>سطح ویژه</th>

<th>عملیات</th>

</tr>

<?php

while($row=mysqli_fetch_assoc($result))
{
?>

<tr>

<td><?php echo $row['Member_ID']; ?></td>

<td><?php echo $row['FirstName']; ?></td>

<td><?php echo $row['DiscountPercent']; ?>%</td>

<td><?php echo $row['SpecialLevel']; ?></td>

<td>

<a class="action-btn edit"
href="edit-special-member.php?id=<?php echo $row['Member_ID'];?>">
ویرایش

</a>

|

<a class="action-btn delete"
onclick="return confirm('از حذف این عضو ویژه مطمئن هستید؟')"
href="delete-special-member.php?id=<?php echo $row['Member_ID'];?>">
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