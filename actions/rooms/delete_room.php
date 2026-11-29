<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('dashboard.php'));

$roomId = (int)($_POST['room_id'] ?? 0);

if ($roomId <= 0) {
    set_flash('error', 'Invalid room.');
    redirect(app_url('dashboard.php'));
}

$bookingCount = (int)db_value('SELECT COUNT(*) FROM bookings WHERE room_id = ?', 'i', [$roomId]);
if ($bookingCount > 0) {
    set_flash('error', 'This room has bookings and cannot be deleted.');
    redirect(app_url('dashboard.php'));
}

db_prepare('DELETE FROM rooms WHERE id = ?', 'i', [$roomId]);
set_flash('success', 'Room deleted successfully.');
redirect(app_url('dashboard.php'));

