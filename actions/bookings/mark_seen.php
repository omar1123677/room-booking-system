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

if ($bookingId > 0) {
    db_prepare('UPDATE bookings SET is_seen = 1 WHERE id = ? AND user_id = ?', 'ii', [$bookingId, $userId]);
}

redirect(app_url('my_bookings.php'));

