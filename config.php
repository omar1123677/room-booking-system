<?php
// 1. إظهار الأخطاء
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. الاتصال بالقاعدة
require_once __DIR__ . '/includes/db.php';

// 3. مسح الحجوزات المنتهية (التي لمرة واحدة فقط)
if (isset($conn)) {
    mysqli_query($conn, "DELETE FROM room_schedule WHERE booking_type = 'once' AND specific_date < CURDATE()");
}