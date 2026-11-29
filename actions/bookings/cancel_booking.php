<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_login(app_url('login.php'));

$bookingId = (int)($_POST['booking_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if ($bookingId <= 0) {
    set_flash('error', 'Invalid booking.');
    redirect(app_url('my_bookings.php'));
}

db_prepare(
    "UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'",
    'ii',
    [$bookingId, $userId]
);

if (mysqli_affected_rows($conn) > 0) {
    set_flash('success', $lang === 'ar' ? 'تم إلغاء الحجز' : 'Booking cancelled.');
} else {
    set_flash('error', $lang === 'ar' ? 'لا يمكن إلغاء هذا الحجز' : 'This booking cannot be cancelled.');
}

redirect(app_url('my_bookings.php'));

