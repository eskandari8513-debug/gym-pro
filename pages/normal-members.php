<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

// ثبت عضو عادی
if(isset($_POST['save_normal_member']))
{
    $memberID = $_POST['member-id'];
    $maxClasses = $_POST['max-classes'];
    $check = mysqli_query($conn,
"SELECT * FROM normalmembers
WHERE Member_ID='$memberID'");

if(mysqli_num_rows($check)>0)
{
    echo "<script>alert('این عضو قبلاً ثبت شده است');</script>";
}
else
{

    $sql = "INSERT INTO normalmembers
            (Member_ID, MaxClasses)
            VALUES
            ('$memberID', '$maxClasses')";

    if(mysqli_query($conn, $sql))
    {
        echo "<script>alert('عضو عادی با موفقیت ثبت شد.');</script>";
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}}

// نمایش اعضای عادی
$sql = "SELECT normalmembers.Member_ID,
               members.FirstName,
               normalmembers.MaxClasses
        FROM normalmembers
        INNER JOIN members
        ON normalmembers.Member_ID = members.Member_ID";

$result = mysqli_query($conn,$sql);

?>



<div class="container">

<h1>اطلاعات اعضای عادی</h1>

<form method="POST">

<div class="form-group">

<label>عضو:</label>

<select name="member-id" required>

<option value="">انتخاب عضو</option>

<?php

$members = mysqli_query($conn,"SELECT Member_ID,FirstName FROM members");

while($row=mysqli_fetch_assoc($members))
{
?>

<option value="<?php echo $row['Member_ID']; ?>">

<?php echo $row['Member_ID']." - ".$row['FirstName']; ?>

</option>

<?php
}
?>

</select>

</div>

<div class="form-group">

<label>حداکثر تعداد کلاس</label>

<input
type="number"
name="max-classes"
required>

</div>

<button
type="submit"
name="save_normal_member">

ثبت عضو عادی

</button>

</form>

<hr>

<h2>لیست اعضای عادی</h2>

<table class="table table-bordered table-hover">

<tr>

<th>کد عضو</th>

<th>نام عضو</th>

<th>حداکثر کلاس</th>

<th>عملیات</th>

</tr>

<?php

while($row=mysqli_fetch_assoc($result))
{
?>

<tr>

<td><?php echo $row['Member_ID']; ?></td>

<td><?php echo $row['FirstName']; ?></td>

<td><?php echo $row['MaxClasses']; ?></td>

<td>

<a class="action-btn edit"
href="edit-normal-member.php?id=<?php echo $row['Member_ID']; ?>">
ویرایش

</a>

|

<a class="action-btn delete"
onclick="return confirm('از حذف این عضو مطمئن هستید؟')"
href="delete-normal-member.php?id=<?php echo $row['Member_ID']; ?>">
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