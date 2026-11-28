<?php

require_once '../db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

$id = (int)$_GET['id'];

if(isset($_POST['update']))
{
    $discount = $_POST['discount'];
    $level = $_POST['level'];

    $sql = "UPDATE specialmembers
            SET
            DiscountPercent='$discount',
            SpecialLevel='$level'
            WHERE Member_ID='$id'";

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('اطلاعات با موفقیت ویرایش شد');</script>";
        echo "<script>window.location='special-members.php';</script>";
        exit;
    }
    else
    {
        echo "<script>alert('خطا: ".mysqli_error($conn)."');</script>";
    }
}

$sql = "SELECT
        specialmembers.*,
        members.FirstName
        FROM specialmembers
        INNER JOIN members
        ON specialmembers.Member_ID = members.Member_ID
        WHERE specialmembers.Member_ID='$id'";

$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);

?>

<div class="container">

    <h1>ویرایش عضو ویژه</h1>

    <form method="POST">

        <div class="form-group">

            <label>نام عضو</label>

            <input
                type="text"
                value="<?php echo $row['FirstName'];?>"
                readonly>

        </div>

        <div class="form-group">

            <label>درصد تخفیف</label>

            <input
                type="number"
                name="discount"
                value="<?php echo $row['DiscountPercent'];?>"
                required>

        </div>

        <div class="form-group">

            <label>سطح ویژه</label>

            <input
                type="text"
                name="level"
                value="<?php echo $row['SpecialLevel'];?>"
                required>

        </div>

        <button type="submit" name="update" class="btn btn-primary">

            <i class="bi bi-check-circle"></i>

            ذخیره تغییرات

        </button>

        <a href="special-members.php" class="btn btn-success">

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