<?php

require_once '../auth.php';

if(isset($_POST['restore']))
{

$dbHost="localhost";
$dbUser="root";
$dbPass="";
$dbName="gymmanagement";

$tmp=$_FILES['sqlfile']['tmp_name'];

move_uploaded_file($tmp,"../backup.sql");

exec("C:\\xampp82\\mysql\\bin\\mysql.exe --user=$dbUser --password=$dbPass $dbName < ../backup.sql");

unlink("../backup.sql");

echo "<script>alert('بازیابی با موفقیت انجام شد');</script>";

}

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';
?>

<div class="content">

<h2>بازیابی دیتابیس</h2>

<form method="post" enctype="multipart/form-data">

<input type="file" name="sqlfile" class="form-control" required>

<br>

<button class="btn btn-danger" name="restore">

بازیابی دیتابیس

</button>

</form>

</div>

<?php include '../includes/footer.php'; ?>