<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';

require_admin();

$total = (int)db_value("SELECT COUNT(*) FROM bookings");
$pending = (int)db_value("SELECT COUNT(*) FROM bookings WHERE status='pending'");
$approved = (int)db_value("SELECT COUNT(*) FROM bookings WHERE status='approved'");
$rejected = (int)db_value("SELECT COUNT(*) FROM bookings WHERE status='rejected'");
$cancelled = (int)db_value("SELECT COUNT(*) FROM bookings WHERE status='cancelled'");
$rooms = (int)db_value("SELECT COUNT(*) FROM rooms");
$users = (int)db_value("SELECT COUNT(*) FROM users");
$todayBookings = (int)db_value("SELECT COUNT(*) FROM bookings WHERE date = CURDATE()");

$mostBookedRoom = db_one("
SELECT rooms.room_name, COUNT(bookings.id) AS total
FROM bookings
JOIN rooms ON bookings.room_id = rooms.id
GROUP BY rooms.id, rooms.room_name
ORDER BY total DESC
LIMIT 1
");

$roomUsageResult = mysqli_query($conn, "
SELECT rooms.room_name, COUNT(bookings.id) AS total
FROM bookings
JOIN rooms ON bookings.room_id = rooms.id
GROUP BY rooms.id, rooms.room_name
ORDER BY total DESC, rooms.room_name ASC
LIMIT 6
");

$recentBookingsResult = mysqli_query($conn, "
SELECT bookings.id, rooms.room_name, users.name AS user_name, bookings.date, bookings.status
FROM bookings
JOIN rooms ON bookings.room_id = rooms.id
JOIN users ON bookings.user_id = users.id
ORDER BY bookings.id DESC
LIMIT 6
");

$dailyResult = mysqli_query($conn, "
SELECT date, COUNT(*) AS total
FROM bookings
GROUP BY date
ORDER BY date DESC
LIMIT 7
");

$roomUsage = [];
while ($row = mysqli_fetch_assoc($roomUsageResult)) {
    $roomUsage[] = $row;
}

$dailyBookings = [];
while ($row = mysqli_fetch_assoc($dailyResult)) {
    $dailyBookings[] = $row;
}
$dailyBookings = array_reverse($dailyBookings);

$statusChartLabels = [
    $lang == 'ar' ? 'قيد الانتظار' : 'Pending',
    $lang == 'ar' ? 'مقبولة' : 'Approved',
    $lang == 'ar' ? 'مرفوضة' : 'Rejected',
    $lang == 'ar' ? 'ملغاة' : 'Cancelled',
];
$statusChartData = [$pending, $approved, $rejected, $cancelled];
$roomChartLabels = array_map(fn($row) => $row['room_name'], $roomUsage);
$roomChartData = array_map(fn($row) => (int)$row['total'], $roomUsage);
$dailyChartLabels = array_map(fn($row) => $row['date'], $dailyBookings);
$dailyChartData = array_map(fn($row) => (int)$row['total'], $dailyBookings);
$hasStatisticsData = $total > 0 || $rooms > 0 || $users > 0;
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistics</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/statistics.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="<?= e(trim('statistics-page ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

<?php include "views/layouts/navbar.php"; ?>

<main class="container statistics-shell">
<section class="statistics-hero fade-up">
<div>
<span class="statistics-eyebrow"><?= $lang == 'ar' ? 'لوحة التحليلات' : 'Analytics Dashboard' ?></span>
<h1><?= $lang == 'ar' ? 'الإحصائيات' : 'Statistics' ?></h1>
<p><?= $lang == 'ar' ? 'حلّل الحجوزات واستخدام القاعات ومعدلات الموافقة ونشاط النظام.' : 'Analyze bookings, room usage, approval rates, and system activity.' ?></p>
</div>
</section>

<?php if(!$hasStatisticsData){ ?>
<section class="statistics-empty fade-up">
<div class="statistics-empty__icon">HIE</div>
<h2><?= $lang == 'ar' ? 'لا توجد إحصائيات بعد' : 'No statistics available yet' ?></h2>
<p><?= $lang == 'ar' ? 'ستظهر الإحصائيات بعد إنشاء الحجوزات.' : 'Statistics will appear once bookings are created.' ?></p>
</section>
<?php } else { ?>
<section class="statistics-cards fade-up">
<div class="statistics-card stat-total"><h3><?= $lang=='ar' ? 'إجمالي الحجوزات' : 'Total Bookings' ?></h3><p><?= e($total) ?></p></div>
<div class="statistics-card stat-pending"><h3><?= $lang=='ar' ? 'قيد الانتظار' : 'Pending' ?></h3><p><?= e($pending) ?></p></div>
<div class="statistics-card stat-approved"><h3><?= $lang=='ar' ? 'مقبولة' : 'Approved' ?></h3><p><?= e($approved) ?></p></div>
<div class="statistics-card stat-rejected"><h3><?= $lang=='ar' ? 'مرفوضة' : 'Rejected' ?></h3><p><?= e($rejected) ?></p></div>
<div class="statistics-card stat-cancelled"><h3><?= $lang=='ar' ? 'ملغاة' : 'Cancelled' ?></h3><p><?= e($cancelled) ?></p></div>
<div class="statistics-card"><h3><?= $lang=='ar' ? 'عدد القاعات' : 'Total Rooms' ?></h3><p><?= e($rooms) ?></p></div>
<div class="statistics-card"><h3><?= $lang=='ar' ? 'عدد المستخدمين' : 'Total Users' ?></h3><p><?= e($users) ?></p></div>
<div class="statistics-card"><h3><?= $lang=='ar' ? 'حجوزات اليوم' : "Today's Bookings" ?></h3><p><?= e($todayBookings) ?></p></div>
<div class="statistics-card statistics-card-wide">
<h3><?= $lang=='ar' ? 'أكثر قاعة حجزا' : 'Most Booked Room' ?></h3>
<p><?= e($mostBookedRoom['room_name'] ?? '-') ?></p>
<span><?= e($mostBookedRoom['total'] ?? 0) ?> <?= $lang == 'ar' ? 'حجز' : 'bookings' ?></span>
</div>
</section>

<section class="statistics-charts">
<div class="statistics-chart-card fade-up">
<div class="statistics-section-head">
<h2><?= $lang == 'ar' ? 'توزيع الحالات' : 'Status Distribution' ?></h2>
<p><?= $lang == 'ar' ? 'نسبة كل حالة من إجمالي الحجوزات.' : 'Each status compared across total bookings.' ?></p>
</div>
<div class="statistics-chart-wrap"><canvas id="statusChart"></canvas></div>
</div>

<div class="statistics-chart-card fade-up">
<div class="statistics-section-head">
<h2><?= $lang == 'ar' ? 'استخدام القاعات' : 'Room Usage' ?></h2>
<p><?= $lang == 'ar' ? 'أكثر القاعات استخداما في الحجوزات.' : 'Most used rooms based on bookings.' ?></p>
</div>
<div class="statistics-chart-wrap"><canvas id="roomChart"></canvas></div>
</div>

<div class="statistics-chart-card statistics-chart-wide fade-up">
<div class="statistics-section-head">
<h2><?= $lang == 'ar' ? 'الحجوزات عبر الوقت' : 'Bookings Over Time' ?></h2>
<p><?= $lang == 'ar' ? 'آخر سبعة أيام لها بيانات حجوزات.' : 'The latest seven booking dates with activity.' ?></p>
</div>
<div class="statistics-chart-wrap"><canvas id="dailyChart"></canvas></div>
</div>
</section>

<section class="statistics-insights">
<div class="statistics-table-card fade-up">
<div class="statistics-section-head">
<h2><?= $lang == 'ar' ? 'ترتيب القاعات' : 'Room Ranking' ?></h2>
<p><?= $lang == 'ar' ? 'القاعات الأكثر حجزا.' : 'Rooms with the highest booking counts.' ?></p>
</div>
<div class="statistics-table-wrap">
<table class="statistics-table">
<tr>
<th><?= $lang == 'ar' ? 'القاعة' : 'Room' ?></th>
<th><?= $lang == 'ar' ? 'الحجوزات' : 'Bookings' ?></th>
</tr>
<?php if(empty($roomUsage)){ ?>
<tr><td colspan="2" class="statistics-table-empty"><?= $lang == 'ar' ? 'لا توجد بيانات.' : 'No data available.' ?></td></tr>
<?php } ?>
<?php foreach($roomUsage as $row){ ?>
<tr>
<td><?= e($row['room_name']) ?></td>
<td><span class="statistics-chip"><?= e($row['total']) ?></span></td>
</tr>
<?php } ?>
</table>
</div>
</div>

<div class="statistics-table-card fade-up">
<div class="statistics-section-head">
<h2><?= $lang == 'ar' ? 'أحدث الحجوزات' : 'Recent Bookings' ?></h2>
<p><?= $lang == 'ar' ? 'آخر نشاط داخل النظام.' : 'Latest activity in the system.' ?></p>
</div>
<div class="statistics-table-wrap">
<table class="statistics-table">
<tr>
<th>ID</th>
<th><?= $lang == 'ar' ? 'القاعة' : 'Room' ?></th>
<th><?= $lang == 'ar' ? 'المستخدم' : 'User' ?></th>
<th><?= $lang == 'ar' ? 'التاريخ' : 'Date' ?></th>
<th><?= $lang == 'ar' ? 'الحالة' : 'Status' ?></th>
</tr>
<?php if(mysqli_num_rows($recentBookingsResult) === 0){ ?>
<tr><td colspan="5" class="statistics-table-empty"><?= $lang == 'ar' ? 'لا توجد بيانات.' : 'No data available.' ?></td></tr>
<?php } ?>
<?php while($row = mysqli_fetch_assoc($recentBookingsResult)){ ?>
<?php
$status = strtolower((string)$row['status']);
$statusClass = in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true) ? $status : 'pending';
$statusLabels = [
    'pending' => $lang == 'ar' ? 'قيد الانتظار' : 'Pending',
    'approved' => $lang == 'ar' ? 'مقبول' : 'Approved',
    'rejected' => $lang == 'ar' ? 'مرفوض' : 'Rejected',
    'cancelled' => $lang == 'ar' ? 'ملغي' : 'Cancelled',
];
?>
<tr>
<td><?= e($row['id']) ?></td>
<td><?= e($row['room_name']) ?></td>
<td><?= e($row['user_name']) ?></td>
<td><?= e($row['date']) ?></td>
<td><span class="status-badge status-<?= e($statusClass) ?>"><?= e($statusLabels[$statusClass]) ?></span></td>
</tr>
<?php } ?>
</table>
</div>
</div>
</section>
<?php } ?>
</main>

<script>
const chartTextColor = document.body.classList.contains('dark') ? '#e5e7eb' : '#1f2937';
const chartGridColor = document.body.classList.contains('dark') ? 'rgba(229,231,235,0.12)' : 'rgba(31,41,55,0.1)';
const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { labels: { color: chartTextColor } } },
  scales: {
    x: { ticks: { color: chartTextColor }, grid: { color: chartGridColor } },
    y: { beginAtZero: true, ticks: { color: chartTextColor, precision: 0 }, grid: { color: chartGridColor } }
  }
};

if (document.getElementById('statusChart')) {
  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($statusChartLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode($statusChartData) ?>,
        backgroundColor: ['#f59e0b', '#2d6a4f', '#dc2626', '#64748b'],
        borderWidth: 0
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { color: chartTextColor } } } }
  });
}

if (document.getElementById('roomChart')) {
  new Chart(document.getElementById('roomChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($roomChartLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{ data: <?= json_encode($roomChartData) ?>, backgroundColor: '#2d6a4f', borderRadius: 8 }]
    },
    options: { ...chartOptions, plugins: { legend: { display: false } } }
  });
}

if (document.getElementById('dailyChart')) {
  new Chart(document.getElementById('dailyChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($dailyChartLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode($dailyChartData) ?>,
        borderColor: '#2d6a4f',
        backgroundColor: 'rgba(45,106,79,0.14)',
        fill: true,
        tension: 0.35,
        pointBackgroundColor: '#2d6a4f'
      }]
    },
    options: { ...chartOptions, plugins: { legend: { display: false } } }
  });
}
</script>

</body>
</html>
