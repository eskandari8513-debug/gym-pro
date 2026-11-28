<?php

require_once '../db.php';

if(isset($_GET['id']))
{
    $id = (int)$_GET['id'];

    $sql = "DELETE FROM normalmembers
            WHERE Member_ID = $id";

    if(mysqli_query($conn, $sql))
    {
        header("Location: normal-members.php");
        exit;
    }
    else
    {
        echo "<script>alert('خطا در حذف عضو عادی');</script>";
        echo "<script>window.location='normal-members.php';</script>";
        exit;
    }
}
else
{
    header("Location: normal-members.php");
    exit;
}

?>