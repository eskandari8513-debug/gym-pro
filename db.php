<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "gymmanagement"; // نام دیتابیس شما

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("خطا در اتصال: " . $conn->connect_error);
}

?>