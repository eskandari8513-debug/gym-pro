<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';

adminOnly();

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

// ثبت کارمند
if(isset($_POST['save_employee']))
{
    $firstName  = $_POST['first-name'];
    $nationalID = $_POST['national-id'];
    $phone      = $_POST['phone-number'];
    $hireDate   = $_POST['hire-date'];
    $salary     = $_POST['salary'];

    // بررسی تکراری نبودن کد ملی
    $check = mysqli_query($conn,"SELECT * FROM employees WHERE National_ID='$nationalID'");

    if(mysqli_num_rows($check)>0)
    {
        echo "<script>alert('این کارمند قبلاً ثبت شده است');</script>";
    }
    else
    {
        $sql = "INSERT INTO employees
        (FirstName, National_ID, PhoneNumber, HireDate, Salary)
        VALUES
        ('$firstName',
         '$nationalID',
         '$phone',
         '$hireDate',
         '$salary')";

        if(mysqli_query($conn,$sql))
        {
            echo "<script>alert('کارمند با موفقیت ثبت شد');</script>";
        }
        else
        {
            echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
        }
    }
}

// نمایش کارمندان
$sql="SELECT * FROM employees";
$result=mysqli_query($conn,$sql);

?>
<div class="container">

<h1>اطلاعات کارمندان</h1>

<form method="POST">

<div class="form-group">
<label>نام</label>
<input type="text" name="first-name" required>
</div>

<div class="form-group">
<label>کد ملی</label>
<input type="text" name="national-id" required>
</div>

<div class="form-group">
<label>شماره تماس</label>
<input type="text" name="phone-number" required>
</div>

<div class="form-group">
<label>تاریخ استخدام</label>
<input type="date" name="hire-date" required>
</div>

<div class="form-group">
<label>حقوق</label>
<input type="number" name="salary" required>
</div>

<button type="submit" name="save_employee">

ثبت کارمند

</button>

</form>

<hr>

<h2>لیست کارمندان</h2>

<table class="table table-bordered table-hover">
<tr>

<th>کد</th>

<th>نام</th>

<th>کد ملی</th>

<th>شماره تماس</th>

<th>تاریخ استخدام</th>

<th>حقوق</th>

<th>عملیات</th>

</tr>

<?php

while($row=mysqli_fetch_assoc($result))
{
?>

<tr>

<td><?php echo $row['Employee_ID']; ?></td>

<td><?php echo $row['FirstName']; ?></td>

<td><?php echo $row['National_ID']; ?></td>

<td><?php echo $row['PhoneNumber']; ?></td>

<td><?php echo $row['HireDate']; ?></td>

<td><?php echo $row['Salary']; ?></td>

<td>

<a class="action-btn edit"
href="edit-employee.php?id=<?php echo $row['Employee_ID']; ?>">
ویرایش

</a>

|

<a class="action-btn delete"
onclick="return confirm('از حذف این کارمند مطمئن هستید؟')"
href="delete-employee.php?id=<?php echo $row['Employee_ID']; ?>">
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