<?php
include "settings.php";
include "config.php";
if (!isset($conn) || !$conn) require_once __DIR__ . '/db.php';

$selected_doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$days_en = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday"];
$days_ar = ["السبت", "الأحد", "الاثنين", "الثلاثاء", "الأربعاء"];
$days = ($lang == 'ar') ? $days_ar : $days_en;
$display_times = ["09:00 - 10:30", "10:45 - 12:15", "12:30 - 01:45", "01:45 - 03:00"];

$doctor = null;
if ($selected_doctor_id > 0) {
    $q = mysqli_query($conn, "SELECT id, name FROM users WHERE id = $selected_doctor_id LIMIT 1");
    if ($q) $doctor = mysqli_fetch_assoc($q);
}

$saved_data = [];
if ($selected_doctor_id > 0) {
    $sql = "
        SELECT t.*, COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name,
               u2.name AS assistant_name,
               GROUP_CONCAT(DISTINCT CONCAT(tg.dept, ' L', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ' + ') AS shared_groups,
               COUNT(DISTINCT tg.id) AS shared_count
        FROM timetable t
        LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
        LEFT JOIN subjects s ON t.subject_id = s.id
        LEFT JOIN users u2 ON t.assistant_id = u2.id
        WHERE t.doctor_id = $selected_doctor_id
        GROUP BY t.id
        ORDER BY FIELD(t.day, 'Saturday','Sunday','Monday','Tuesday','Wednesday'),
                 FIELD(t.slot, '09:00 - 10:30','10:45 - 12:15','12:30 - 01:45','01:45 - 03:00')
    ";
    $res = mysqli_query($conn, $sql);
    if (!$res) die("SQL Error: " . mysqli_error($conn));
    while ($row = mysqli_fetch_assoc($res)) {
        $saved_data[$row['day']][$row['slot']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<title><?= $lang == 'ar' ? 'طباعة جدول الدكتور' : 'Print Doctor Schedule' ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/schedules.css">
<style>
    body { background:#fff; }
    .print-head { max-width:1200px; margin:20px auto; display:flex; justify-content:space-between; align-items:center; gap:12px; }
    .print-title h2 { margin:0; color:#1b4332; }
    .print-title p { margin:5px 0 0; color:#6b7280; font-weight:700; }
    .slot-cell { padding:0!important; height:125px; vertical-align:top!important; border:1px solid #ddd; }
    .cell-flex { display:flex; flex-direction:column; width:100%; height:100%; position:relative; }
    .sub-column { flex:1; border-bottom:1px dashed #eee; display:flex; align-items:center; justify-content:center; flex-direction:column; overflow-y:auto; }
    .sub-column:last-child{border-bottom:none;}
    .data-box { text-align:center; font-size:11px; width:100%; padding:3px 5px; }
    .data-title{color:#2d6a4f;font-weight:900;margin-bottom:3px;}
    .data-room{color:#b42318;font-weight:800;font-size:10px;}
    .data-meta{color:#6b7280;font-size:9px;font-weight:700;margin-top:3px;}
    .empty-slot{color:#ddd;font-size:16px;font-weight:900;}
    .shared-badge{margin-top:3px;display:inline-block;background:#fff4e6;color:#7a4b00;border:1px solid #ffd8a8;padding:2px 5px;border-radius:5px;font-size:8px;font-weight:800;}
    @media print {
        .print-actions { display:none!important; }
        .print-head { margin:0 0 10px; max-width:none; }
        .container { max-width:none!important; width:100%!important; margin:0!important; padding:0!important; }
        .schedule-table-card { box-shadow:none!important; border:none!important; }
        .schedule-table-wrapper { overflow:visible!important; }
        @page { size: landscape; margin: 8mm; }
    }
</style>
</head>
<body>
<div class="print-head">
    <div class="print-title">
        <h2><?= $lang == 'ar' ? 'جدول الدكتور الأسبوعي' : 'Doctor Weekly Schedule' ?></h2>
        <p><?= e($doctor['name'] ?? '') ?></p>
    </div>
    <div class="print-actions">
        <button class="btn" onclick="window.print()"><?= $lang == 'ar' ? 'اطبع الآن' : 'Print Now' ?></button>
        <a class="btn btn-secondary" href="doctors_schedule.php?doctor_id=<?= (int)$selected_doctor_id ?>"><?= $lang == 'ar' ? 'رجوع' : 'Back' ?></a>
    </div>
</div>
<main class="container schedule-shell">
<section class="schedule-table-card">
<div class="schedule-table-wrapper">
<table class="schedule-table timetable">
<thead><tr><th><?= $lang == 'ar' ? 'اليوم / الوقت' : 'Day / Time' ?></th><?php foreach ($display_times as $time) echo '<th>'.e($time).'</th>'; ?></tr></thead>
<tbody>
<?php foreach ($days_en as $idx => $day_en): ?>
<tr>
<th class="day-label"><?= e($days[$idx]) ?></th>
<?php foreach ($display_times as $slot_time): $items = $saved_data[$day_en][$slot_time] ?? []; ?>
<td class="slot-cell"><div class="cell-flex"><div class="sub-column">
<?php if ($items): foreach ($items as $item): ?>
<div class="data-box" style="border-bottom:1px solid #eee;">
    <div class="data-title"><?= e($item['subject_name'] ?? '') ?></div>
    <div class="data-room"><?= e($item['room'] ?? '') ?></div>
    <div class="data-meta"><?= e(($item['dept'] ?? '') . ' L' . ($item['lvl'] ?? '')) ?><?php if (!empty($item['assistant_name'])): ?><br><?= $lang == 'ar' ? 'معيد: ' : 'Assistant: ' ?><?= e($item['assistant_name']) ?><?php endif; ?></div>
    <?php if (!empty($item['shared_groups']) && (int)($item['shared_count'] ?? 0) > 1): ?><div class="shared-badge"><?= $lang == 'ar' ? 'مشتركة' : 'Shared' ?></div><?php endif; ?>
</div>
<?php endforeach; else: ?><div class="empty-slot">+</div><?php endif; ?>
</div></div></td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
</main>
</body>
</html>
