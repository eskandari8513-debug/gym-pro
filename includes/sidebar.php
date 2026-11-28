```php
<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$path = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? "../" : "";

$menuItems = [
    ["title"=>"داشبورد","icon"=>"bi-speedometer2","link"=>"dashboard.php","file"=>"dashboard.php"],
    ["title"=>"اعضا","icon"=>"bi-people-fill","link"=>"pages/members.php","file"=>"members.php"],
    ["title"=>"ثبت عضویت جدید","icon"=>"bi-person-plus-fill","link"=>"pages/assign-membership.php","file"=>"assign-membership.php"],
    ["title"=>"انقضای عضویت","icon"=>"bi-exclamation-triangle-fill","link"=>"pages/membership-expiry.php","file"=>"membership-expiry.php"],
    ["title"=>"تاریخچه عضویت‌ها","icon"=>"bi-clock-history","link"=>"pages/membership-history.php","file"=>"membership-history.php"],
    ["title"=>"اعضای عادی","icon"=>"bi-person","link"=>"pages/normal-members.php","file"=>"normal-members.php"],
    ["title"=>"اعضای ویژه","icon"=>"bi-star-fill","link"=>"pages/special-members.php","file"=>"special-members.php"],
    ["title"=>"مدیریت پلن‌های عضویت","icon"=>"bi-card-list","link"=>"pages/membership-plans.php","file"=>"membership-plans.php"],
    ["title"=>"خدمات جانبی","icon"=>"bi-gift-fill","link"=>"pages/additional-services.php","file"=>"additional-services.php"],
    ["title"=>"مربیان","icon"=>"bi-person-workspace","link"=>"pages/trainers.php","file"=>"trainers.php"],
    ["title"=>"کلاس‌ها","icon"=>"bi-calendar-week","link"=>"pages/classes.php","file"=>"classes.php"],
    ["title"=>"حضور و غیاب","icon"=>"bi-calendar-check-fill","link"=>"pages/attendance.php","file"=>"attendance.php"],
    ["title"=>"گزارش حضور و غیاب","icon"=>"bi-file-earmark-bar-graph-fill","link"=>"pages/report-attendance.php","file"=>"report-attendance.php"],
    ["title"=>"تنظیمات دستگاه","icon"=>"bi-hdd-network","link"=>"pages/device-settings.php","file"=>"device-settings.php"],
    ["title"=>"کارمندان","icon"=>"bi-person-badge-fill","link"=>"pages/employees.php","file"=>"employees.php"],
    ["title"=>"پرداخت‌ها","icon"=>"bi-cash-stack","link"=>"pages/payments.php","file"=>"payments.php"],
    ["title"=>"گزارش پرداخت‌ها","icon"=>"bi-file-earmark-bar-graph-fill","link"=>"pages/report-payments.php","file"=>"report-payments.php"],
    ["title"=>"گزارش مالی","icon"=>"bi-graph-up-arrow","link"=>"pages/report-finance.php","file"=>"report-finance.php"],
    ["title"=>"بکاپ دیتابیس","icon"=>"bi-download","link"=>"pages/backup.php","file"=>"backup.php"],
    ["title"=>"بازیابی دیتابیس","icon"=>"bi-upload","link"=>"pages/restore.php","file"=>"restore.php"]
];
?>

<aside class="sidebar" id="mainSidebar">

    <div class="logo">
        <div class="logo-icon">
            <i class="bi bi-heart-pulse-fill"></i>
        </div>

        <div>
            <h3>Gym Pro</h3>
            <small>سیستم مدیریت باشگاه</small>
        </div>
    </div>

    <div class="sidebar-caption">منوی اصلی</div>

    <ul>
        <?php foreach ($menuItems as $item): ?>
            <li>
                <a
                    href="<?= htmlspecialchars($path . $item['link'], ENT_QUOTES, 'UTF-8') ?>"
                    class="<?= $currentPage === $item['file'] ? 'active' : '' ?>"
                >
                    <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                    <span>
                        <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="sidebar-version">
        <span>Gym Pro</span>
        <small>Version 1.0</small>
    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const sidebar = document.getElementById('mainSidebar');
    const toggle = document.getElementById('mobileMenuToggle');
    const overlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !toggle || !overlay) {
        return;
    }

    const storageKey = 'gymProSidebarScroll';

    function openMenu() {
        sidebar.classList.add('mobile-open');
        overlay.classList.add('show');

        toggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('sidebar-open');
    }

    function closeMenu() {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('show');

        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('sidebar-open');
    }

    const savedScroll = sessionStorage.getItem(storageKey);

    if (savedScroll !== null) {
        sidebar.scrollTop = Number(savedScroll);
        sessionStorage.removeItem(storageKey);
    }

    toggle.addEventListener('click', function () {
        if (sidebar.classList.contains('mobile-open')) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    overlay.addEventListener('click', closeMenu);

    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            sessionStorage.setItem(storageKey, sidebar.scrollTop);
            closeMenu();
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

});
</script>
```