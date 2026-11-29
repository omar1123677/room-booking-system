<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('admin.php'));

$blockId = (int)($_POST['block_id'] ?? 0);

if ($blockId > 0) {
    db_prepare('DELETE FROM room_unavailable WHERE id = ?', 'i', [$blockId]);
    set_flash('success', 'Room block removed.');
}

redirect(app_url('admin.php'));

