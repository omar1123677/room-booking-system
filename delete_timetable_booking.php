<?php
include "config.php";
header('Content-Type: application/json; charset=utf-8');

function send_json($arr) {
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$timetableId = (int)($data['timetable_id'] ?? 0);

if ($timetableId <= 0) {
    send_json([
        'success' => false,
        'error' => 'رقم الحجز غير صحيح'
    ]);
}

/*
|--------------------------------------------------------------------------
| حذف الحجز
|--------------------------------------------------------------------------
| نحذف أولاً من timetable_groups حتى لا تظل روابط للمحاضرات المشتركة،
| ثم نحذف الحجز نفسه من timetable.
|--------------------------------------------------------------------------
*/

mysqli_query($conn, "DELETE FROM timetable_groups WHERE timetable_id = $timetableId");
if (mysqli_error($conn)) {
    send_json([
        'success' => false,
        'error' => mysqli_error($conn)
    ]);
}

mysqli_query($conn, "DELETE FROM timetable WHERE id = $timetableId");
if (mysqli_error($conn)) {
    send_json([
        'success' => false,
        'error' => mysqli_error($conn)
    ]);
}

send_json([
    'success' => true,
    'deleted_id' => $timetableId
]);
