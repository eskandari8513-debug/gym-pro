<?php

require_once '../db.php';

if(isset($_GET['id']))
{
    $id = (int)$_GET['id'];

    $sql = "DELETE FROM classes
            WHERE Class_ID = $id";

    if(mysqli_query($conn, $sql))
    {
        header("Location: classes.php");
        exit;
    }
    else
    {
        echo "<script>alert('خطا در حذف کلاس');</script>";
        echo "<script>window.location='classes.php';</script>";
        exit;
    }
}
else
{
    header("Location: classes.php");
    exit;
}

?>