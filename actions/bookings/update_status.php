<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();
require_admin(app_url('dashboard.php'));

$bookingId = (int)($_POST['booking_id'] ?? 0);
$action = $_POST['action'] ?? '';

$statuses = [
    'approve' => 'approved',
    'reject' => 'rejected',
    'undo' => 'pending',
];

if ($bookingId <= 0 || !isset($statuses[$action])) {
    set_flash('error', 'Invalid booking action.');
    redirect(app_url('admin.php'));
}

// جلب بيانات الحجز الحالي قبل التحديث
$current_booking = db_one('SELECT * FROM bookings WHERE id = ?', 'i', [$bookingId]);

if (!$current_booking) {
    redirect(app_url('admin.php'));
}

$isSeen = $statuses[$action] === 'pending' ? 1 : 0;
$newStatus = $statuses[$action];

// إذا كان الحجز أسبوعياً وقمنا بالموافقة، سنحدث جميع الحجوزات المرتبطة به معاً
if ($current_booking['booking_type'] === 'weekly' && $action === 'approve') {
    db_prepare(
        "UPDATE bookings SET status = ?, is_seen = ? 
         WHERE user_id = ? AND room_id = ? AND start_time = ? AND end_time = ? AND booking_type = 'weekly' AND status = 'pending'",
        'siisss',
        [$newStatus, $isSeen, $current_booking['user_id'], $current_booking['room_id'], $current_booking['start_time'], $current_booking['end_time']]
    );
} else {
    // تحديث السجل الحالي فقط في الحالات الأخرى
    db_prepare(
        'UPDATE bookings SET status = ?, is_seen = ? WHERE id = ?',
        'sii',
        [$newStatus, $isSeen, $bookingId]
    );
}

// الإضافة لجدول المحاضرات (مرة واحدة فقط للحجز الأسبوعي)
if ($action === 'approve') {
    $day_of_week = date('l', strtotime($current_booking['date']));
    
    // التحقق من عدم وجود نفس الحجز مسبقاً في الجدول لتجنب التكرار
    $exists = db_value("SELECT COUNT(*) FROM room_schedule WHERE day_of_week = ? AND start_time = ? AND room_id = ? AND booking_type = ?", 
                       'ssis', [$day_of_week, $current_booking['start_time'], $current_booking['room_id'], $current_booking['booking_type']]);
    
    if ($exists == 0) {
        db_prepare(
            'INSERT INTO room_schedule (subject, day_of_week, start_time, end_time, room_id, user_id, role, department, level, booking_type, specific_date) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssiississ',
            [
                'حجز إضافي',
                $day_of_week,
                $current_booking['start_time'],
                $current_booking['end_time'],
                $current_booking['room_id'],
                $current_booking['user_id'],
                'doctor',
                $current_booking['department'],
                $current_booking['level'],
                $current_booking['booking_type'],
                $current_booking['date']
            ]
        );
    }
}

set_flash('success', 'Booking status updated.');
redirect(app_url('admin.php'));