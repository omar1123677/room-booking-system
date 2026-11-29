<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('dashboard.php'));

$roomId = (int)($_POST['room_id'] ?? 0);
$roomName = trim($_POST['room_name'] ?? '');
$type = trim($_POST['type'] ?? '');
$capacity = (int)($_POST['capacity'] ?? 0);

if ($roomId <= 0 || $roomName === '' || $type === '' || $capacity <= 0) {
    set_flash('error', 'Please enter valid room data.');
    redirect(app_url('dashboard.php'));
}

db_prepare(
    'UPDATE rooms SET room_name = ?, type = ?, capacity = ? WHERE id = ?',
    'ssii',
    [$roomName, $type, $capacity, $roomId]
);

set_flash('success', 'Room updated successfully.');
redirect(app_url('dashboard.php'));

