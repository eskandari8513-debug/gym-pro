<?php

require_once '../db.php';

if(isset($_GET['id']))
{
    $id = (int)$_GET['id'];

    $sql = "DELETE FROM employees
            WHERE Employee_ID = $id";

    if(mysqli_query($conn, $sql))
    {
        header("Location: employees.php");
        exit;
    }
    else
    {
        echo "<script>alert('خطا در حذف کارمند');</script>";
        echo "<script>window.location='employees.php';</script>";
        exit;
    }
}
else
{
    header("Location: employees.php");
    exit;
}

?>