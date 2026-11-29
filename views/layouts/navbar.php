<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$isLoggedIn = function_exists('is_logged_in') ? is_logged_in() : isset($_SESSION['user_id']);
$isAdminUser = function_exists('is_admin') ? is_admin() : (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$displayName = $_SESSION['user_name'] ?? '';

$navQuery = $_GET;
$navQuery['lang'] = 'en';
$englishUrl = '?' . http_build_query($navQuery);
$navQuery['lang'] = 'ar';
$arabicUrl = '?' . http_build_query($navQuery);

$navQuery = $_GET;
$navQuery['mode'] = 'light';
$lightUrl = '?' . http_build_query($navQuery);
$navQuery['mode'] = 'dark';
$darkUrl = '?' . http_build_query($navQuery);

$labels = [
    'brand' => $lang === 'ar' ? 'نظام حجز القاعات' : 'Room Booking',
    'welcome' => $lang === 'ar' ? 'مرحبا' : 'Welcome',
    'dashboard' => $lang === 'ar' ? 'الرئيسية' : 'Dashboard',
    'my_bookings' => $lang === 'ar' ? 'حجوزاتي' : 'My Bookings',
    'admin' => $lang === 'ar' ? 'الإدارة' : 'Admin',
    'room_schedule' => $lang === 'ar' ? 'جدول القاعات' : 'Room Schedule',
    'all_rooms' => $lang === 'ar' ? 'كل الجداول' : 'All Rooms',
    'doctors' => $lang === 'ar' ? 'الدكاترة' : 'Doctors',
    'assistants' => $lang === 'ar' ? 'المعيدين' : 'Assistants',
    'statistics' => $lang === 'ar' ? 'الإحصائيات' : 'Statistics',
    'manage_assignments' => $lang === 'ar' ? 'إدارة التكليفات' : 'Manage Assignments', // السطر الجديد هنا
    'capacity_settings' => $lang === 'ar' ? 'أعداد وسعات' : 'Capacity',
    'cleanup_timetable' => $lang === 'ar' ? 'تنظيف التكرارات' : 'Cleanup',
    'logout' => $lang === 'ar' ? 'خروج' : 'Logout',
    'login' => $lang === 'ar' ? 'دخول' : 'Login',
    'register' => $lang === 'ar' ? 'تسجيل' : 'Register',
];

$links = [];

if ($isLoggedIn) {
    $links[] = ['file' => 'dashboard.php', 'href' => 'dashboard.php', 'label' => $labels['dashboard']];
    $links[] = ['file' => 'my_bookings.php', 'href' => 'my_bookings.php', 'label' => $labels['my_bookings']];

    if ($isAdminUser) {
        $links[] = ['file' => 'admin.php', 'href' => 'admin.php', 'label' => $labels['admin']];
        $links[] = ['file' => 'statistics.php', 'href' => 'statistics.php', 'label' => $labels['statistics']];
        // إضافة رابط إدارة التكليفات للأدمن فقط
        $links[] = ['file' => 'manage_assignments.php', 'href' => 'manage_assignments.php', 'label' => $labels['manage_assignments']];

        // إعدادات أعداد الدفعات وسعات القاعات + تنظيف التكرارات
        $links[] = ['file' => 'manage_capacity_settings.php', 'href' => 'manage_capacity_settings.php', 'label' => $labels['capacity_settings']];
        $links[] = ['file' => 'cleanup_timetable.php', 'href' => 'cleanup_timetable.php', 'label' => $labels['cleanup_timetable']];
    }

    $links[] = ['file' => 'room_schedule.php', 'href' => 'room_schedule.php', 'label' => $labels['room_schedule']];
    $links[] = ['file' => 'all_rooms_schedule.php', 'href' => 'all_rooms_schedule.php', 'label' => $labels['all_rooms']];
    $links[] = ['file' => 'doctors_schedule.php', 'href' => 'doctors_schedule.php', 'label' => $labels['doctors']];
    $links[] = ['file' => 'assistants_schedule.php', 'href' => 'assistants_schedule.php', 'label' => $labels['assistants']];
} else {
    $links[] = ['file' => 'login.php', 'href' => 'login.php', 'label' => $labels['login']];
    $links[] = ['file' => 'register.php', 'href' => 'register.php', 'label' => $labels['register']];
}
?>

<nav class="app-navbar">
<div class="app-navbar__brand">
<a href="<?= $isLoggedIn ? 'dashboard.php' : 'login.php' ?>"><?= e($labels['brand']) ?></a>
<?php if ($isLoggedIn && $displayName !== '') { ?>
<span><?= e($labels['welcome']) ?>, <?= e($displayName) ?><?= $isAdminUser ? ' (Admin)' : '' ?></span>
<?php } ?>
</div>

<div class="app-navbar__links">
<?php foreach ($links as $link) { ?>
<a class="<?= $currentPage === $link['file'] ? 'active' : '' ?>" href="<?= e($link['href']) ?>">
<?= e($link['label']) ?>
</a>
<?php } ?>
</div>

<div class="app-navbar__tools">
<a class="<?= ($lang ?? 'en') === 'en' ? 'active' : '' ?>" href="<?= e($englishUrl) ?>">EN</a>
<a class="<?= ($lang ?? 'en') === 'ar' ? 'active' : '' ?>" href="<?= e($arabicUrl) ?>">AR</a>
<a class="<?= ($mode ?? 'light') === 'light' ? 'active' : '' ?>" href="<?= e($lightUrl) ?>">☀</a>
<a class="<?= ($mode ?? 'light') === 'dark' ? 'active' : '' ?>" href="<?= e($darkUrl) ?>">☾</a>
<?php if ($isLoggedIn) { ?>
<a href="logout.php"><?= e($labels['logout']) ?></a>
<?php } ?>
</div>
</nav>