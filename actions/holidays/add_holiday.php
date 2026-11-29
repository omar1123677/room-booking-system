<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('admin.php'));

$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';
$reason = trim($_POST['reason'] ?? '');

if ($startDate === '' || $endDate === '' || $startDate > $endDate) {
    set_flash('error', 'Please enter valid holiday dates.');
    redirect(app_url('admin.php'));
}

db_prepare(
    'INSERT INTO holidays (start_date, end_date, reason) VALUES (?, ?, ?)',
    'sss',
    [$startDate, $endDate, $reason]
);

set_flash('success', 'Holiday added successfully.');
redirect(app_url('admin.php'));

