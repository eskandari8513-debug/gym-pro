<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سیستم مدیریت باشگاه بدنسازی</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* استایل‌های مخصوص صفحه اصلی */
        .menu-list {
            list-style: none;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .menu-item {
            background-color: #eaf2f8;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 1px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .menu-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .menu-item a {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c3e50;
            display: block;
            margin: 0;
        }
        .menu-item p {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1> سیستم مدیریت باشگاه بدنسازی  </h1>
        <ul class="menu-list">
            <li class="menu-item"><a href="members.php">مدیریت اعضا</a><p>افزودن، مشاهده و ویرایش اطلاعات اعضا</p></li>
            <li class="menu-item"><a href="special-members.php">مدیریت اعضای ویژه</a><p>اطلاعات و وضعیت عضویت اعضای ویژه</p></li>
            <li class="menu-item"><a href="normal-members.php">مدیریت اعضای عادی</a><p>اطلاعات و وضعیت عضویت اعضای عادی</p></li>
            <li class="menu-item"><a href="plans.php">مدیریت طرح‌های عضویت</a><p>تعریف و مشاهده طرح‌های عضویت</p></li>
            <li class="menu-item"><a href="payments.php">مدیریت پرداخت‌ها</a><p>ثبت و پیگیری پرداخت‌های اعضا</p></li>
            <li class="menu-item"><a href="trainers.php">مدیریت مربیان</a><p>اطلاعات و تخصص مربیان</p></li>
            <li class="menu-item"><a href="classes.php">مدیریت کلاس‌ها</a><p>برنامه‌ریزی و مدیریت کلاس‌های باشگاه</p></li>
            <li class="menu-item"><a href="employees.php">مدیریت کارمندان</a><p>اطلاعات کارمندان</p>
        </ul>
    </div>

</body>
</html>