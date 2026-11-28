
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$fullName = $_SESSION['FullName'] ?? 'کاربر';
?>

<div class="topbar">

    <div class="topbar-title">
        <button type="button" class="mobile-menu-toggle"
                id="mobileMenuToggle"
                aria-label="باز کردن منو"
                aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>

        <div>
            <span>Gym Management Pro</span>
            <small>پنل مدیریت باشگاه</small>
        </div>
    </div>

    <div class="topbar-right">

        <div class="topbar-date">
            <i class="bi bi-calendar3"></i>
            <span id="current-date"></span>
        </div>

        <div class="topbar-clock">
            <i class="bi bi-clock"></i>
            <span id="clock"></span>
        </div>

        <div class="admin-box">
            <i class="bi bi-person-circle"></i>
            <span><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <a href="/gym2/logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <span>خروج</span>
        </a>

    </div>
</div>
