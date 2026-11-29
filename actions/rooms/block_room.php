<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('admin.php'));

$roomId = (int)($_POST['room_id'] ?? 0);
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';
$reason = trim($_POST['reason'] ?? '');

if ($roomId <= 0 || $startDate === '' || $endDate === '' || $startDate > $endDate) {
    set_flash('error', 'Please enter valid room block data.');
    redirect(app_url('admin.php'));
}

db_prepare(
    'INSERT INTO room_unavailable (room_id, start_date, end_date, reason) VALUES (?, ?, ?, ?)',
    'isss',
    [$roomId, $startDate, $endDate, $reason]
);

set_flash('success', 'Room blocked successfully.');
redirect(app_url('admin.php'));

