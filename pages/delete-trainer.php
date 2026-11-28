<?php

require_once '../db.php';

if(isset($_GET['id']))
{
    $id = (int)$_GET['id'];

    $sql = "DELETE FROM trainers
            WHERE Trainer_ID = $id";

    if(mysqli_query($conn, $sql))
    {
        header("Location: trainers.php");
        exit;
    }
    else
    {
        echo "<script>alert('خطا در حذف مربی');</script>";
        echo "<script>window.location='trainers.php';</script>";
        exit;
    }
}
else
{
    header("Location: trainers.php");
    exit;
}

?>