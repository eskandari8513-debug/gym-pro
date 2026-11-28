<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';

adminOnly();

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

// ثبت مربی
if(isset($_POST['save_trainer']))
{
    $trainerName = $_POST['trainer-name'];
    $phoneNumber = $_POST['phone-number'];
    $specialty = $_POST['specialty'];
    $salary = $_POST['salary'];
    $trainerType = $_POST['trainer-type'];

    $sql = "INSERT INTO trainers
            (TrainerName, PhoneNumber, Specialty, Salary, TrainerType)
            VALUES
            ('$trainerName',
             '$phoneNumber',
             '$specialty',
             '$salary',
             '$trainerType')";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('مربی با موفقیت ثبت شد');</script>";
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

// نمایش مربیان
$sql="SELECT * FROM trainers";
$result=mysqli_query($conn,$sql);
?>



<div class="container">

<h1>اطلاعات مربیان</h1>

<form method="POST">

<div class="form-group">
<label>نام مربی</label>
<input type="text" name="trainer-name" required>
</div>

<div class="form-group">
<label>شماره تماس</label>
<input type="text" name="phone-number" required>
</div>

<div class="form-group">
<label>تخصص</label>
<input type="text" name="specialty" required>
</div>

<div class="form-group">
<label>حقوق</label>
<input type="number" name="salary" required>
</div>

<div class="form-group">

<label>نوع مربی</label>

<select name="trainer-type" required>

<option value="">انتخاب کنید</option>

<option value="خصوصی">خصوصی</option>

<option value="عادی">عادی</option>

</select>

</div>

<button type="submit" name="save_trainer">

ثبت مربی

</button>

</form>

<hr>

<h2>لیست مربیان</h2>

<table class="table table-bordered table-hover">

<tr>

<th>کد مربی</th>

<th>نام</th>

<th>شماره تماس</th>

<th>تخصص</th>

<th>حقوق</th>

<th>نوع مربی</th>

<th>عملیات</th>

</tr>

<?php
while($row=mysqli_fetch_assoc($result))
{
?>

<tr>

<td><?php echo $row['Trainer_ID']; ?></td>

<td><?php echo $row['TrainerName']; ?></td>

<td><?php echo $row['PhoneNumber']; ?></td>

<td><?php echo $row['Specialty']; ?></td>

<td><?php echo $row['Salary']; ?></td>

<td><?php echo $row['TrainerType']; ?></td>

<td>

<a class="action-btn edit"
href="edit-trainer.php?id=<?php echo $row['Trainer_ID']; ?>">
ویرایش

</a>

|

<a class="action-btn delete"
onclick="return confirm('از حذف این مربی مطمئن هستید؟')"
href="delete-trainer.php?id=<?php echo $row['Trainer_ID']; ?>">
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