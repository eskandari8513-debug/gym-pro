<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

$id = (int)$_GET['id'];

if(isset($_POST['update']))
{
    $trainerName = $_POST['trainer-name'];
    $phone = $_POST['phone-number'];
    $specialty = $_POST['specialty'];
    $salary = $_POST['salary'];
    $type = $_POST['trainer-type'];

    $sql = "UPDATE trainers SET
            TrainerName='$trainerName',
            PhoneNumber='$phone',
            Specialty='$specialty',
            Salary='$salary',
            TrainerType='$type'
            WHERE Trainer_ID='$id'";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('اطلاعات با موفقیت ویرایش شد');</script>";
        echo "<script>window.location='trainers.php';</script>";
        exit;
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

$sql = "SELECT * FROM trainers WHERE Trainer_ID='$id'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);

?>

<div class="container">

    <h1>ویرایش مربی</h1>

    <form method="POST">

        <div class="form-group">

            <label>نام مربی</label>

            <input
                type="text"
                name="trainer-name"
                value="<?php echo $row['TrainerName']; ?>"
                required>

        </div>

        <div class="form-group">

            <label>شماره تماس</label>

            <input
                type="text"
                name="phone-number"
                value="<?php echo $row['PhoneNumber']; ?>"
                required>

        </div>

        <div class="form-group">

            <label>تخصص</label>

            <input
                type="text"
                name="specialty"
                value="<?php echo $row['Specialty']; ?>"
                required>

        </div>

        <div class="form-group">

            <label>حقوق</label>

            <input
                type="number"
                name="salary"
                value="<?php echo $row['Salary']; ?>"
                required>

        </div>

        <div class="form-group">

            <label>نوع مربی</label>

            <select name="trainer-type" required>

                <option value="خصوصی" <?php if($row['TrainerType']=="خصوصی") echo "selected"; ?>>
                    خصوصی
                </option>

                <option value="عادی" <?php if($row['TrainerType']=="عادی") echo "selected"; ?>>
                    عادی
                </option>

            </select>

        </div>

        <button type="submit" name="update" class="btn btn-primary">
            <i class="bi bi-check-circle"></i>
            ذخیره تغییرات
        </button>

        <a href="trainers.php" class="btn btn-success">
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