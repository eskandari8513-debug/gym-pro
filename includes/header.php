
<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gym Management Pro</title>

    <?php
    // تشخیص مسیر اصلی پروژه
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $currentFolder = dirname($scriptPath);

    if (basename($currentFolder) === 'pages') {
        $projectPath = dirname($currentFolder);
    } else {
        $projectPath = $currentFolder;
    }

    $projectPath = rtrim($projectPath, '/');

    if ($projectPath === '') {
        $projectPath = '';
    }

    // مسیر فایل CSS
    $cssPath = $projectPath . '/assets/css/style.css';
    ?>

    <!-- Bootstrap RTL -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.rtl.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
    >

    <!-- فونت وزیرمتن -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- استایل اختصاصی Gym Pro -->
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($cssPath, ENT_QUOTES, 'UTF-8') ?>"
    >

</head>

<body>
