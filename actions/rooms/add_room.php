<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('dashboard.php'));

$roomName = trim($_POST['room_name'] ?? '');
$type = trim($_POST['type'] ?? '');
$capacity = (int)($_POST['capacity'] ?? 0);

if ($roomName === '' || $type === '' || $capacity <= 0) {
    set_flash('error', 'Please enter valid room data.');
    redirect(app_url('dashboard.php'));
}

db_prepare(
    'INSERT INTO rooms (room_name, type, capacity) VALUES (?, ?, ?)',
    'ssi',
    [$roomName, $type, $capacity]
);

set_flash('success', 'Room added successfully.');
redirect(app_url('dashboard.php'));

