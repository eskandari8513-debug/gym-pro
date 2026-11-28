<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

$id = $_GET['id'];

// اگر دکمه ذخیره زده شد
if(isset($_POST['update']))
{
    $maxClasses = $_POST['max-classes'];

    $sql = "UPDATE normalmembers
            SET MaxClasses='$maxClasses'
            WHERE Member_ID='$id'";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('اطلاعات با موفقیت ویرایش شد');</script>";
        echo "<script>window.location='normal-members.php';</script>";
    }
    else
    {
        echo "خطا: ".mysqli_error($conn);
    }
}

// خواندن اطلاعات عضو
$sql = "SELECT normalmembers.Member_ID,
               members.FirstName,
               normalmembers.MaxClasses
        FROM normalmembers
        INNER JOIN members
        ON normalmembers.Member_ID = members.Member_ID
        WHERE normalmembers.Member_ID='$id'";

$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);
?>

<div class="container">

<h1>ویرایش عضو عادی</h1>

<form method="POST">

<div class="form-group">

<label>نام عضو</label>

<input
type="text"
value="<?php echo $row['FirstName']; ?>"
readonly>

</div>

<div class="form-group">

<label>حداکثر تعداد کلاس</label>

<input
type="number"
name="max-classes"
value="<?php echo $row['MaxClasses']; ?>"
required>

</div>

<button type="submit" name="update" class="btn btn-primary">

<i class="bi bi-check-circle"></i>

ذخیره تغییرات

</button>

</form>

<br>
<br>

<a href="normal-members.php" class="btn btn-success">

<i class="bi bi-arrow-right-circle"></i>

بازگشت به اعضای عادی

</a>

<a href="../dashboard.php" class="btn btn-secondary">

<i class="bi bi-house-door"></i>

داشبورد

</a>

</div>

<?php include '../includes/footer.php'; ?>