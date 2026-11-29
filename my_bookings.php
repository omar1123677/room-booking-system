<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$user_id = (int)$_SESSION['user_id'];

$total = db_value("SELECT COUNT(*) FROM bookings WHERE user_id = ?", 'i', [$user_id]);
$pending = db_value("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'pending'", 'i', [$user_id]);
$approved = db_value("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'approved'", 'i', [$user_id]);
$rejected = db_value("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'rejected'", 'i', [$user_id]);
$cancelled = db_value("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'cancelled'", 'i', [$user_id]);

$result = db_result(
    "SELECT bookings.id,
            rooms.room_name,
            bookings.date,
            bookings.start_time,
            bookings.end_time,
            bookings.status,
            bookings.department,
            bookings.level,
            bookings.booking_type,
            bookings.is_seen
     FROM bookings
     JOIN rooms ON bookings.room_id = rooms.id
     WHERE bookings.user_id = ?
     ORDER BY bookings.id DESC",
    'i',
    [$user_id]
);
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Bookings</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/bookings.css">
</head>

<body class="<?= e(trim('my-bookings-page ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

<?php include "views/layouts/navbar.php"; ?>

<main class="container my-bookings-shell">
<?php include __DIR__ . '/views/layouts/alerts.php'; ?>

<section class="my-bookings-hero fade-up">
<div>
<span class="my-bookings-eyebrow"><?= $lang == 'ar' ? 'حجوزات القاعات' : 'Classroom Reservations' ?></span>
<h1><?= $lang == 'ar' ? 'حجوزاتي' : 'My Bookings' ?></h1>
<p><?= $lang == 'ar' ? 'تابع حجوزات القاعات وحالة الموافقة عليها.' : 'Track your classroom reservations and their approval status.' ?></p>
</div>
<a class="btn my-bookings-hero__action" href="dashboard.php"><?= $lang == 'ar' ? 'حجز قاعة جديدة' : 'Reserve Another Room' ?></a>
</section>

<section class="my-bookings-stats fade-up">
<div class="booking-stat stat-total"><h3><?= $lang == 'ar' ? 'كل الحجوزات' : 'Total' ?></h3><p><?= e($total) ?></p></div>
<div class="booking-stat stat-pending"><h3><?= $lang == 'ar' ? 'قيد الانتظار' : 'Pending' ?></h3><p><?= e($pending) ?></p></div>
<div class="booking-stat stat-approved"><h3><?= $lang == 'ar' ? 'مقبولة' : 'Approved' ?></h3><p><?= e($approved) ?></p></div>
<div class="booking-stat stat-rejected"><h3><?= $lang == 'ar' ? 'مرفوضة' : 'Rejected' ?></h3><p><?= e($rejected) ?></p></div>
<div class="booking-stat stat-cancelled"><h3><?= $lang == 'ar' ? 'ملغاة' : 'Cancelled' ?></h3><p><?= e($cancelled) ?></p></div>
</section>

<section class="booking-filter-card fade-up" aria-label="Booking status filters">
<button type="button" class="booking-filter is-active" data-filter="all"><?= $lang == 'ar' ? 'الكل' : 'All' ?></button>
<button type="button" class="booking-filter" data-filter="pending"><?= $lang == 'ar' ? 'قيد الانتظار' : 'Pending' ?></button>
<button type="button" class="booking-filter" data-filter="approved"><?= $lang == 'ar' ? 'مقبولة' : 'Approved' ?></button>
<button type="button" class="booking-filter" data-filter="rejected"><?= $lang == 'ar' ? 'مرفوضة' : 'Rejected' ?></button>
<button type="button" class="booking-filter" data-filter="cancelled"><?= $lang == 'ar' ? 'ملغاة' : 'Cancelled' ?></button>
</section>

<?php include __DIR__ . '/views/bookings/my_bookings_table.php'; ?>
</main>

<script>
document.querySelectorAll('.booking-filter').forEach((button) => {
  button.addEventListener('click', () => {
    const filter = button.dataset.filter;
    document.querySelectorAll('.booking-filter').forEach((item) => item.classList.remove('is-active'));
    button.classList.add('is-active');
    document.querySelectorAll('[data-booking-status]').forEach((row) => {
      row.hidden = filter !== 'all' && row.dataset.bookingStatus !== filter;
    });
  });
});
</script>

</body>
</html>
