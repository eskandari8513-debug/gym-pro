<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

$id = (int)$_GET['id'];

if(isset($_POST['update']))
{
    $className = $_POST['class-name'];
    $classTime = $_POST['class-time'];
    $capacity  = $_POST['capacity'];
    $trainerID = $_POST['trainer-id'];

    $sql = "UPDATE classes SET
            ClassName='$className',
            ClassTime='$classTime',
            Capacity='$capacity',
            Trainer_ID='$trainerID'
            WHERE Class_ID='$id'";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('اطلاعات با موفقیت ویرایش شد');</script>";
        echo "<script>window.location='classes.php';</script>";
        exit;
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

$sql = "SELECT * FROM classes WHERE Class_ID='$id'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);

?>

<div class="container">

    <h1>ویرایش کلاس</h1>

    <form method="POST">

        <div class="form-group">
            <label>نام کلاس</label>

            <input
                type="text"
                name="class-name"
                value="<?php echo $row['ClassName']; ?>"
                required>
        </div>

        <div class="form-group">
            <label>زمان کلاس</label>

            <input
                type="time"
                name="class-time"
                value="<?php echo $row['ClassTime']; ?>"
                required>
        </div>

        <div class="form-group">
            <label>ظرفیت</label>

            <input
                type="number"
                name="capacity"
                value="<?php echo $row['Capacity']; ?>"
                required>
        </div>

        <div class="form-group">

            <label>مربی</label>

            <select name="trainer-id" required>

                <?php

                $trainers = mysqli_query($conn,"SELECT * FROM trainers");

                while($trainer=mysqli_fetch_assoc($trainers))
                {
                ?>

                    <option
                        value="<?php echo $trainer['Trainer_ID'];?>"

                        <?php
                        if($trainer['Trainer_ID']==$row['Trainer_ID'])
                            echo "selected";
                        ?>>

                        <?php echo $trainer['TrainerName'];?>

                    </option>

                <?php } ?>

            </select>

        </div>

        <button type="submit" name="update" class="btn btn-primary">
            <i class="bi bi-check-circle"></i>
            ذخیره تغییرات
        </button>

        <a href="classes.php" class="btn btn-success">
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