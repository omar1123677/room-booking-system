<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_login(app_url('login.php'));

$slots = [
    1 => ['start' => '09:00', 'end' => '10:30'],
    2 => ['start' => '10:45', 'end' => '12:15'],
    3 => ['start' => '12:30', 'end' => '13:45'],
    4 => ['start' => '13:45', 'end' => '15:00'],
];

$allowedDepartments = ['computers', 'electronics', 'communications', 'civil', 'architecture'];
$allowedLevels = ['1', '2', '3', '4'];
$allowedBookingTypes = ['once', 'weekly'];

$roomId = (int)($_POST['room_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$date = $_POST['date'] ?? '';
$period = (int)($_POST['period'] ?? 0);
$department = $_POST['department'] ?? '';
$level = $_POST['level'] ?? '';
$bookingType = $_POST['booking_type'] ?? 'once';

$redirectUrl = app_url('book.php?room_id=' . $roomId);

if (
    $roomId <= 0
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
    || !isset($slots[$period])
    || !in_array($department, $allowedDepartments, true)
    || !in_array($level, $allowedLevels, true)
    || !in_array($bookingType, $allowedBookingTypes, true)
) {
    set_flash('error', 'Please enter valid booking data.');
    redirect($redirectUrl);
}

$roomExists = (int)db_value('SELECT COUNT(*) FROM rooms WHERE id = ?', 'i', [$roomId]);
if ($roomExists === 0) {
    set_flash('error', 'Selected room was not found.');
    redirect(app_url('dashboard.php'));
}

$startTime = $slots[$period]['start'];
$endTime = $slots[$period]['end'];
$today = date('Y-m-d');
$now = date('H:i');
$datesToBook = [];
$baseDate = strtotime($date);

if ($baseDate === false) {
    set_flash('error', 'Invalid date.');
    redirect($redirectUrl);
}

if ($bookingType === 'weekly') {
    for ($i = 0; $i < 4; $i++) {
        $datesToBook[] = date('Y-m-d', strtotime('+' . ($i * 7) . ' days', $baseDate));
    }
} else {
    $datesToBook[] = $date;
}

foreach ($datesToBook as $bookingDate) {
    if ($bookingDate < $today) {
        set_flash('error', $lang === 'ar' ? 'لا يمكن الحجز بتاريخ قديم' : 'You cannot book a past date.');
        redirect($redirectUrl);
    }

    if ($bookingDate === $today && $startTime < $now) {
        set_flash('error', $lang === 'ar' ? 'هذا الوقت انتهى' : 'This time slot has already passed.');
        redirect($redirectUrl);
    }

    $dayName = date('l', strtotime($bookingDate));
    if ($dayName === 'Thursday' || $dayName === 'Friday') {
        set_flash('error', $lang === 'ar' ? 'الحجز غير متاح الخميس والجمعة' : 'Booking is not allowed on Thursday or Friday.');
        redirect($redirectUrl);
    }

    $holidayConflict = (int)db_value(
        'SELECT COUNT(*) FROM holidays WHERE ? BETWEEN start_date AND end_date',
        's',
        [$bookingDate]
    );
    if ($holidayConflict > 0) {
        set_flash('error', $lang === 'ar' ? 'هذا يوم إجازة رسمية' : 'This is an official holiday.');
        redirect($redirectUrl);
    }

    $roomBlockConflict = (int)db_value(
        'SELECT COUNT(*) FROM room_unavailable WHERE room_id = ? AND ? BETWEEN start_date AND end_date',
        'is',
        [$roomId, $bookingDate]
    );
    if ($roomBlockConflict > 0) {
        set_flash('error', $lang === 'ar' ? 'القاعة غير متاحة' : 'This room is not available.');
        redirect($redirectUrl);
    }

    $scheduleConflict = (int)db_value(
        'SELECT COUNT(*) FROM room_schedule WHERE room_id = ? AND day_of_week = ? AND (start_time < ? AND end_time > ?)',
        'isss',
        [$roomId, $dayName, $endTime, $startTime]
    );
    if ($scheduleConflict > 0) {
        set_flash('error', $lang === 'ar' ? 'يوجد محاضرة ثابتة' : 'Fixed lecture exists.');
        redirect($redirectUrl);
    }

    $bookingConflict = (int)db_value(
        "SELECT COUNT(*) FROM bookings
         WHERE room_id = ?
         AND date = ?
         AND status IN ('pending', 'approved')
         AND (start_time < ? AND end_time > ?)",
        'isss',
        [$roomId, $bookingDate, $endTime, $startTime]
    );
    if ($bookingConflict > 0) {
        set_flash('error', $lang === 'ar' ? 'القاعة محجوزة بالفعل' : 'Already booked.');
        redirect($redirectUrl);
    }
}

mysqli_begin_transaction($conn);

try {
    foreach ($datesToBook as $bookingDate) {
        db_prepare(
            "INSERT INTO bookings
             (room_id, user_id, date, start_time, end_time, status, department, level, booking_type)
             VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?)",
            'iissssis',
            [$roomId, $userId, $bookingDate, $startTime, $endTime, $department, (int)$level, $bookingType]
        );
    }

    mysqli_commit($conn);
    set_flash('success', $lang === 'ar' ? 'تم إرسال الطلب' : 'Booking sent.');
} catch (Throwable $exception) {
    mysqli_rollback($conn);
    set_flash('error', 'Booking could not be created. Please try again.');
}

redirect($redirectUrl);

