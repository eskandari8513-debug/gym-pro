<?php

require_once '../db.php';

if (isset($_GET['id']))
{
    $id = (int)$_GET['id'];

    $sql = "DELETE FROM payments
            WHERE Payment_ID = $id";

    if (mysqli_query($conn, $sql))
    {
        header("Location: payments.php");
        exit;
    }
    else
    {
        echo "<script>alert('خطا در حذف پرداخت');</script>";
        echo "<script>window.location='payments.php';</script>";
        exit;
    }
}
else
{
    header("Location: payments.php");
    exit;
}

?>