<?php
require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';
// ثبت کلاس
if(isset($_POST['save_class']))
{
    $className = $_POST['class-name'];
    $classTime = $_POST['class-time'];
    $capacity = $_POST['capacity'];
    $trainerID = $_POST['trainer-id'];

    $sql = "INSERT INTO classes
            (ClassName, ClassTime, Capacity, Trainer_ID)
            VALUES
            ('$className','$classTime','$capacity','$trainerID')";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('کلاس با موفقیت ثبت شد');</script>";
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

// نمایش کلاس ها
$sql = "SELECT classes.*,
               trainers.TrainerName
        FROM classes
        INNER JOIN trainers
        ON classes.Trainer_ID=trainers.Trainer_ID";

$result = mysqli_query($conn,$sql);

?>



<div class="container">

<h1>اطلاعات کلاس ها</h1>

<form method="POST">

<div class="form-group">

<label>نام کلاس</label>

<input
type="text"
name="class-name"
required>

</div>

<div class="form-group">

<label>زمان کلاس</label>

<input
type="time"
name="class-time"
required>

</div>

<div class="form-group">

<label>ظرفیت</label>

<input
type="number"
name="capacity"
required>

</div>

<div class="form-group">

<label>مربی</label>

<select name="trainer-id" required>

<option value="">انتخاب مربی</option>

<?php

$trainers=mysqli_query($conn,"SELECT * FROM trainers");

while($trainer=mysqli_fetch_assoc($trainers))
{
?>

<option value="<?php echo $trainer['Trainer_ID'];?>">

<?php echo $trainer['TrainerName'];?>

</option>

<?php
}
?>

</select>

</div>

<button
type="submit"
name="save_class">

ثبت کلاس

</button>

</form>

<hr>

<h2>لیست کلاس ها</h2>

<table class="table table-bordered table-hover">

<tr>

<th>کد کلاس</th>

<th>نام کلاس</th>

<th>زمان</th>

<th>ظرفیت</th>

<th>مربی</th>

<th>عملیات</th>

</tr>

<?php

while($row=mysqli_fetch_assoc($result))
{
?>

<tr>

<td><?php echo $row['Class_ID']; ?></td>

<td><?php echo $row['ClassName']; ?></td>

<td><?php echo $row['ClassTime']; ?></td>

<td><?php echo $row['Capacity']; ?></td>

<td><?php echo $row['TrainerName']; ?></td>

<td>

<a class="action-btn edit"
href="edit-class.php?id=<?php echo $row['Class_ID']; ?>">
ویرایش

</a>

|

<a href="delete-class.php?id=<?php echo $row['Class_ID']; ?>">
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