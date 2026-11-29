<?php
include "config.php";
$data = json_decode(file_get_contents('php://input'), true);

if(isset($data['id'])) {
    $id = (int)$data['id'];
    $day = $data['day'];
    $slot = $data['slot'];

    // فحص: هل القاعة محجوزة في المكان الجديد لفرقة تانية؟
    // (اختياري: لو عايز منع السحب لو المكان مشغول، بس حالياً هنخليها تحدث الموقع)
    
    $query = "UPDATE timetable SET day = ?, slot = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssi", $day, $slot, $id);
    
    if(mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}