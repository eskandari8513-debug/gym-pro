<?php

require_once '../db.php';

if(isset($_GET['id']))
{
    $id = (int)$_GET['id'];

    $sql = "DELETE FROM specialmembers
            WHERE Member_ID = $id";

    if(mysqli_query($conn, $sql))
    {
        header("Location: special-members.php");
        exit;
    }
    else
    {
        echo "<script>alert('خطا در حذف عضو ویژه');</script>";
        echo "<script>window.location='special-members.php';</script>";
        exit;
    }
}
else
{
    header("Location: special-members.php");
    exit;
}

?>