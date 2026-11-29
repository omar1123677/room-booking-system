<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('admin.php'));

$holidayId = (int)($_POST['holiday_id'] ?? 0);

if ($holidayId > 0) {
    db_prepare('DELETE FROM holidays WHERE id = ?', 'i', [$holidayId]);
    set_flash('success', 'Holiday deleted.');
}

redirect(app_url('admin.php'));

