
<?php

function isAdmin()
{
    return isset($_SESSION['Role']) && $_SESSION['Role'] === 'admin';
}

function isEmployee()
{
    return isset($_SESSION['Role']) && $_SESSION['Role'] === 'employee';
}

function isTrainer()
{
    return isset($_SESSION['Role']) && $_SESSION['Role'] === 'trainer';
}

// فقط مدیر
function adminOnly()
{
    if (!isAdmin()) {
        header("Location: /gym2/dashboard.php");
        exit();
    }
}

// مدیر یا کارمند
function adminEmployee()
{
    if (!(isAdmin() || isEmployee())) {
        header("Location: /gym2/dashboard.php");
        exit();
    }
}

// مدیر یا مربی
function adminTrainer()
{
    if (!(isAdmin() || isTrainer())) {
        header("Location: /gym2/dashboard.php");
        exit();
    }
}

?>
