<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

if(!isset($_GET['room_id'])){
    redirect("dashboard.php");
}

$room_id = (int)$_GET['room_id'];

$room = db_one("SELECT room_name, type, capacity FROM rooms WHERE id = ?", 'i', [$room_id]);
if (!$room) {
    set_flash('error', 'Selected room was not found.');
    redirect('dashboard.php');
}

$room_name = $room['room_name'];
$room_type = $room['type'] ?? '-';
$room_capacity = $room['capacity'] ?? '-';

$slots = [
1 => ["start"=>"09:00","end"=>"10:30"],
2 => ["start"=>"10:45","end"=>"12:15"],
3 => ["start"=>"12:30","end"=>"13:45"],
4 => ["start"=>"13:45","end"=>"15:00"]
];

$selected_date = date("Y-m-d");
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Classroom</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/booking.css">
</head>

<body class="<?= e(trim('booking-page ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

<?php include "views/layouts/navbar.php"; ?>

<main class="container booking-shell">
<?php include __DIR__ . '/views/layouts/alerts.php'; ?>

<section class="booking-hero fade-up">
<div>
<span class="booking-eyebrow"><?= $lang == 'ar' ? 'نظام حجز القاعات' : 'Classroom Booking' ?></span>
<h1><?= $lang == 'ar' ? 'حجز قاعة' : 'Reserve a Classroom' ?></h1>
<p><?= $lang == 'ar' ? 'اختر التاريخ والفترة وبيانات الحجز المطلوبة.' : 'Choose the date, period, and booking details for your classroom reservation.' ?></p>
</div>
</section>

<section class="booking-layout">
<div class="booking-form-card fade-up">
<div class="booking-card-head">
<h2><?= $lang == 'ar' ? 'بيانات الحجز' : 'Booking Details' ?></h2>
<p><?= $lang == 'ar' ? 'سيتم إرسال الطلب للمراجعة قبل تأكيده.' : 'Your request will be sent for review before confirmation.' ?></p>
</div>

<?php include __DIR__ . '/views/bookings/booking_form.php'; ?>
</div>

<aside class="booking-side">
<div class="room-info-card fade-up">
<div class="room-visual">HIE</div>
<div>
<span class="booking-eyebrow"><?= $lang == 'ar' ? 'القاعة المختارة' : 'Selected Room' ?></span>
<h2><?= e($room_name) ?></h2>
<div class="room-meta">
<span><?= $lang == 'ar' ? 'النوع' : 'Type' ?>: <?= e($room_type) ?></span>
<span><?= $lang == 'ar' ? 'السعة' : 'Capacity' ?>: <?= e($room_capacity) ?></span>
</div>
</div>
</div>

<div class="booking-summary-card fade-up">
<h3><?= $lang == 'ar' ? 'ملاحظات الحجز' : 'Booking Notes' ?></h3>
<ul>
<li><?= $lang == 'ar' ? 'يتم إرسال الحجز كطلب قيد الانتظار حتى موافقة الإدارة.' : 'Bookings are submitted as pending until approved by the admin.' ?></li>
<li><?= $lang == 'ar' ? 'الحجوزات المرفوضة أو الملغية لا تمنع الحجز لاحقا.' : 'Rejected or cancelled bookings do not block future reservations.' ?></li>
<li><?= $lang == 'ar' ? 'الحجز الأسبوعي قد ينشئ أكثر من حجز.' : 'Weekly bookings may create multiple reservations.' ?></li>
</ul>
</div>
</aside>
</section>
</main>

</body>
</html>
