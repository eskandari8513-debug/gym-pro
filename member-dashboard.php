
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';

// فقط اعضا اجازه ورود به این صفحه را دارند
if (($_SESSION['Role'] ?? '') !== 'member') {
    header('Location: dashboard.php');
    exit();
}

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>پنل اعضا | Gym Pro</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #f3f6fb;
            font-family: Tahoma, sans-serif;
            padding: 24px;
        }

        .panel {
            max-width: 760px;
            margin: 50px auto;
            background: white;
            padding: 32px;
            border-radius: 18px;
            box-shadow: 0 8px 30px rgba(0,0,0,.05);
        }

        .panel h2 {
            color: #2563eb;
            margin-bottom: 20px;
        }

        .feature-list {
            line-height: 2.5;
        }

        .welcome {
            color: #64748b;
            margin-bottom: 25px;
        }

    </style>

</head>

<body>

<div class="panel">

    <h2>
        سلام
        <?= htmlspecialchars($_SESSION['FullName'] ?? 'عضو', ENT_QUOTES, 'UTF-8') ?>
        عزیز 
    </h2>

    <p class="welcome">
        به پنل اختصاصی اعضای باشگاه Gym Pro خوش آمدید.
    </p>

    <hr>

    <h5>امکانات پنل شما</h5>

    <ul class="feature-list">

        <li>مشاهده برنامه تمرینی</li>

        <li>مشاهده برنامه غذایی</li>

        <li>ثبت وضعیت انجام تمرینات</li>

        <li>مشاهده سوابق حضور و غیاب</li>

        <li>مشاهده آنالیز ماهانه بدن</li>

        <li>ارتباط با مربی</li>

        <li>ثبت نظر و امتیاز</li>

    </ul>

    <a href="logout.php" class="btn btn-danger mt-3">
        خروج از حساب
    </a>

</div>

</body>

</html>
