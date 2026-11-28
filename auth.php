<?php

if (session_status() == PHP_SESSION_NONE)
{
    session_start();
}

if (!isset($_SESSION['User_ID']))
{
    header("Location: /gym2/login.php");
    exit();
}

?>