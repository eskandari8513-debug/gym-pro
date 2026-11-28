
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

$error = '';

// اگر کاربر قبلاً وارد شده باشد
if (isset($_SESSION['User_ID'])) {

    if (($_SESSION['Role'] ?? '') === 'member') {
        header('Location: member-dashboard.php');
    } else {
        header('Location: dashboard.php');
    }

    exit();
}

// بررسی اطلاعات ورود
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mobile = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($mobile === '' || $password === '') {

        $error = 'شماره موبایل و رمز عبور را وارد کنید.';

    } else {

        $stmt = $conn->prepare(
            "SELECT User_ID, FullName, MobileNumber,
                    Password, Role, IsActive
             FROM users
             WHERE MobileNumber = ?
             LIMIT 1"
        );

        if (!$stmt) {

            $error = 'خطا در ارتباط با پایگاه داده.';

        } else {

            $stmt->bind_param("s", $mobile);
            $stmt->execute();

            $stmt->bind_result(
                $userId,
                $fullName,
                $mobileNumber,
                $hashedPassword,
                $role,
                $isActive
            );

            $userFound = $stmt->fetch();
            $stmt->close();

            if (
                $userFound &&
                (int)$isActive === 1 &&
                password_verify($password, $hashedPassword)
            ) {

                session_regenerate_id(true);

                $_SESSION['User_ID'] = (int)$userId;
                $_SESSION['FullName'] = $fullName;
                $_SESSION['Role'] = $role;
                $_SESSION['MobileNumber'] = $mobileNumber;

                if ($role === 'member') {
                    header('Location: member-dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }

                exit();

            } else {

                $error = 'شماره موبایل یا رمز عبور اشتباه است، یا حساب غیرفعال شده است.';

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ورود به Gym Pro</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 20px;
            direction: rtl;
            font-family: Tahoma, sans-serif;
            background: linear-gradient(135deg, #2563eb, #0f172a);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-box {
            width: 100%;
            max-width: 430px;
            background: #fff;
            padding: 36px;
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(0,0,0,.25);
        }

        .logo {
            text-align: center;
            margin-bottom: 28px;
        }

        .logo h1 {
            color: #2563eb;
            font-weight: 800;
        }

        .logo p {
            color: #64748b;
            margin-top: 8px;
        }

        .form-control {
            height: 50px;
            border-radius: 10px;
        }

        .btn-login {
            width: 100%;
            height: 50px;
            border: 0;
            border-radius: 10px;
            background: #2563eb;
            color: #fff;
            font-size: 18px;
            font-weight: bold;
        }

        .btn-login:hover {
            background: #1d4ed8;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            color: #94a3b8;
            font-size: 13px;
        }

    </style>

</head>

<body>

    <div class="login-box">

        <div class="logo">
            <h1>Gym Pro</h1>
            <p>سیستم مدیریت باشگاه ورزشی</p>
        </div>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="mb-3">

                <label for="mobile" class="form-label">
                    شماره موبایل
                </label>

                <input
                    type="tel"
                    id="mobile"
                    name="mobile"
                    class="form-control"
                    inputmode="numeric"
                    autocomplete="username"
                    placeholder="مثلاً 09990000001"
                    value="<?= htmlspecialchars($_POST['mobile'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >

            </div>

            <div class="mb-4">

                <label for="password" class="form-label">
                    رمز عبور
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit" name="login" class="btn-login">
                ورود به سیستم
            </button>

        </form>

        <div class="footer">
            Gym Management Pro
        </div>

    </div>

</body>
</html>
