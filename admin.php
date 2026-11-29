<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

require_admin();

$total = db_value("SELECT COUNT(*) FROM bookings");
$pending = db_value("SELECT COUNT(*) FROM bookings WHERE status='pending'");
$approved = db_value("SELECT COUNT(*) FROM bookings WHERE status='approved'");
$rejected = db_value("SELECT COUNT(*) FROM bookings WHERE status='rejected'");
$cancelled = db_value("SELECT COUNT(*) FROM bookings WHERE status='cancelled'");

$result = mysqli_query($conn,"
SELECT bookings.id, rooms.room_name, users.name AS user_name,
bookings.date, bookings.start_time, bookings.end_time, bookings.status,
bookings.department, bookings.level
FROM bookings
JOIN rooms ON bookings.room_id = rooms.id
JOIN users ON bookings.user_id = users.id
ORDER BY bookings.id DESC
");

$holidays = mysqli_query($conn,"SELECT * FROM holidays ORDER BY start_date ASC");
$rlist = mysqli_query($conn,"SELECT * FROM rooms ORDER BY room_name ASC");
$blocks = mysqli_query($conn,"
SELECT room_unavailable.*, rooms.room_name
FROM room_unavailable
JOIN rooms ON room_unavailable.room_id = rooms.id
ORDER BY room_unavailable.start_date ASC
");
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/admin.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="<?= e(trim('admin-page ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

<?php include "views/layouts/navbar.php"; ?>

<main class="container admin-shell">
<?php include __DIR__ . '/views/layouts/alerts.php'; ?>

<section class="admin-hero fade-up">
<div>
<span class="admin-eyebrow"><?= $lang == 'ar' ? 'إدارة النظام' : 'System Management' ?></span>
<h1><?= $lang == 'ar' ? 'لوحة الإدارة' : 'Admin Panel' ?></h1>
<p><?= $lang == 'ar' ? 'إدارة الحجوزات والقاعات والإجازات وتوفر القاعات.' : 'Manage bookings, rooms, holidays, and room availability.' ?></p>
</div>
<div class="admin-hero__meta">
<span class="admin-hero__badge"><?= e(date('Y-m-d')) ?></span>
<span class="admin-hero__badge"><?= $lang == 'ar' ? 'مدير' : 'Admin' ?></span>
</div>
</section>

<section class="admin-stats fade-up">
<div class="stat-box stat-total"><h4><?= $lang == 'ar' ? 'كل الحجوزات' : 'Total Bookings' ?></h4><p><?= e($total) ?></p></div>
<div class="stat-box stat-pending"><h4><?= $lang == 'ar' ? 'قيد الانتظار' : 'Pending' ?></h4><p><?= e($pending) ?></p></div>
<div class="stat-box stat-approved"><h4><?= $lang == 'ar' ? 'مقبولة' : 'Approved' ?></h4><p><?= e($approved) ?></p></div>
<div class="stat-box stat-rejected"><h4><?= $lang == 'ar' ? 'مرفوضة' : 'Rejected' ?></h4><p><?= e($rejected) ?></p></div>
<div class="stat-box stat-cancelled"><h4><?= $lang == 'ar' ? 'ملغاة' : 'Cancelled' ?></h4><p><?= e($cancelled) ?></p></div>
</section>

<section class="admin-chart-card fade-up">
<div class="admin-section-head">
<div>
<h2><?= $lang == 'ar' ? 'ملخص الحالات' : 'Status Overview' ?></h2>
<p><?= $lang == 'ar' ? 'نظرة سريعة على حالة طلبات الحجز.' : 'A quick view of booking request status.' ?></p>
</div>
</div>
<div class="admin-chart-wrap">
<canvas id="chart"></canvas>
</div>
</section>

<script>
new Chart(document.getElementById('chart'),{
type:'bar',
data:{
labels:[
'<?= $lang == 'ar' ? 'قيد الانتظار' : 'Pending' ?>',
'<?= $lang == 'ar' ? 'مقبولة' : 'Approved' ?>',
'<?= $lang == 'ar' ? 'مرفوضة' : 'Rejected' ?>',
'<?= $lang == 'ar' ? 'ملغاة' : 'Cancelled' ?>'
],
datasets:[{
data:[<?= (int)$pending ?>,<?= (int)$approved ?>,<?= (int)$rejected ?>,<?= (int)$cancelled ?>],
backgroundColor:['#f59e0b','#2d6a4f','#dc2626','#64748b'],
borderRadius:8
}]
},
options:{
responsive:true,
maintainAspectRatio:false,
plugins:{legend:{display:false}},
scales:{y:{beginAtZero:true,ticks:{precision:0}}}
}
});
</script>

<?php include __DIR__ . '/views/admin/bookings_table.php'; ?>
<?php include __DIR__ . '/views/admin/holidays_box.php'; ?>
<?php include __DIR__ . '/views/admin/room_blocks_box.php'; ?>
</main>

</body>
</html>


