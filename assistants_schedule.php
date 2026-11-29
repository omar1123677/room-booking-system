<?php
include "settings.php";
include "config.php";
if (!isset($conn) && file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
}
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

$days_en = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday"];
$days_ar = ["السبت", "الأحد", "الاثنين", "الثلاثاء", "الأربعاء"];
$days = (($lang ?? 'en') == 'ar') ? $days_ar : $days_en;
$display_times = [
    "09:00 - 10:30",
    "10:45 - 12:15",
    "12:30 - 01:45",
    "01:45 - 03:00"
];

$assistantSql = "
    SELECT DISTINCT u.id, u.name
    FROM users u
    LEFT JOIN timetable t ON t.assistant_id = u.id
    WHERE t.assistant_id IS NOT NULL
       OR LOWER(COALESCE(u.title,'')) LIKE '%assistant%'
       OR LOWER(COALESCE(u.title,'')) LIKE '%ta%'
       OR COALESCE(u.title,'') LIKE '%معيد%'
    ORDER BY u.name
";
$assistantRes = mysqli_query($conn, $assistantSql);
if (!$assistantRes) die("Assistants SQL Error: " . mysqli_error($conn));

$assistants = [];
while ($d = mysqli_fetch_assoc($assistantRes)) {
    $assistants[] = $d;
}

$selectedAssistantId = isset($_GET['assistant_id']) ? (int)$_GET['assistant_id'] : 0;
if ($selectedAssistantId <= 0 && !empty($assistants)) {
    $selectedAssistantId = (int)$assistants[0]['id'];
}

$selectedAssistantName = '';
foreach ($assistants as $d) {
    if ((int)$d['id'] === $selectedAssistantId) {
        $selectedAssistantName = $d['name'];
        break;
    }
}

$schedule = [];
$busyDays = [];
$totalBusySlots = 0;

if ($selectedAssistantId > 0) {
    $sid = (int)$selectedAssistantId;
    $q = mysqli_query($conn, "
        SELECT
            t.*,
            COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name,
            u2.name AS doctor_name,
            GROUP_CONCAT(DISTINCT CONCAT(tg.dept, ' L', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ' + ') AS shared_groups,
            COUNT(DISTINCT tg.id) AS shared_count
        FROM timetable t
        LEFT JOIN subjects s ON s.id = t.subject_id
        LEFT JOIN users u2 ON u2.id = t.doctor_id
        LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
        WHERE t.assistant_id = $sid
        GROUP BY t.id
        ORDER BY FIELD(t.day, 'Saturday','Sunday','Monday','Tuesday','Wednesday'), FIELD(t.slot, '09:00 - 10:30','10:45 - 12:15','12:30 - 01:45','01:45 - 03:00')
    ");
    if (!$q) die("Schedule SQL Error: " . mysqli_error($conn));

    while ($row = mysqli_fetch_assoc($q)) {
        $day = $row['day'] ?? '';
        $slot = $row['slot'] ?? '';
        if ($day === '' || $slot === '') continue;
        $schedule[$day][$slot][] = $row;
        $busyDays[$day] = true;
        $totalBusySlots++;
    }
}

$freeDays = [];
foreach ($days_en as $idx => $dayEn) {
    if (empty($busyDays[$dayEn])) $freeDays[] = $days[$idx];
}

$printUrl = 'print_assistant_schedule_official.php?' . http_build_query(['assistant_id' => $selectedAssistantId]);
?>
<!DOCTYPE html>
<html lang="<?= e($lang ?? 'en') ?>" dir="<?= e(($lang ?? 'en') == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assistants Schedule</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/schedules.css">
    <style>
        .assistant-filter-card{background:#fff;border:1px solid #dfe7e3;border-radius:18px;padding:22px;margin:22px 0;box-shadow:0 12px 30px rgba(0,0,0,.05);display:grid;grid-template-columns:1fr auto auto;gap:16px;align-items:end}
        .assistant-filter-card label{display:block;font-weight:800;color:#2d6a4f;margin-bottom:8px}
        .assistant-filter-card select{width:100%;padding:13px 15px;border:1px solid #cfdcd6;border-radius:12px;font-weight:800;background:#fff;color:#1f2937}
        .mini-stat{background:#eef7f2;border:1px solid #d8eadf;border-radius:14px;padding:12px 16px;color:#2d6a4f;font-weight:900;white-space:nowrap}
        .weekly-assistant-table{width:100%;border-collapse:collapse;table-layout:fixed;background:#fff}
        .weekly-assistant-table th{background:#2d6a4f;color:#fff;padding:15px 10px;font-weight:900;border:1px solid #2d6a4f}
        .weekly-assistant-table td{height:132px;border:1px solid #dfe5e1;vertical-align:top;padding:0;background:#fff}
        .weekly-assistant-table .day-label{width:150px;background:#f1f7f4!important;color:#2d6a4f!important;font-size:17px}
        .assistant-slot{height:100%;display:flex;align-items:center;justify-content:center;padding:8px;gap:6px;flex-direction:column}
        .assistant-free{color:#a4b1aa;font-weight:900;font-size:13px}
        .assistant-block{width:100%;min-height:94px;border-right:6px solid #2d6a4f;background:#eaf6f0;border-radius:10px;display:flex;align-items:center;justify-content:center;text-align:center;padding:8px;box-shadow:0 6px 16px rgba(45,106,79,.08)}
        html[dir="ltr"] .assistant-block{border-right:0;border-left:6px solid #2d6a4f}
        .assistant-block-title{font-weight:900;color:#2d6a4f;font-size:13px;line-height:1.45}
        .assistant-room{display:inline-block;margin-top:5px;color:#b42318;font-weight:900;font-size:13px}
        .assistant-meta{margin-top:4px;color:#475467;font-size:11px;font-weight:800}
        .shared-chip{display:inline-block;margin-top:4px;background:#fff4e6;color:#7a4b00;border:1px solid #ffd8a8;border-radius:8px;padding:2px 6px;font-size:10px;font-weight:900}
        .no-data-box{padding:45px;text-align:center;color:#667085;font-weight:900}
        @media(max-width:900px){.assistant-filter-card{grid-template-columns:1fr}.weekly-assistant-table{min-width:950px}}
    </style>
</head>
<body class="<?= e(trim('schedule-page ' . (($mode ?? '') == 'dark' ? 'dark' : ''))) ?>">
<?php include "views/layouts/navbar.php"; ?>

<main class="container schedule-shell">
    <section class="schedule-hero fade-up">
        <div>
            <span class="schedule-eyebrow"><?= ($lang ?? 'en') == 'ar' ? 'الجداول التعليمية' : 'Teaching Timetable' ?></span>
            <h1><?= ($lang ?? 'en') == 'ar' ? 'جدول المعيدين' : 'Assistants Schedule' ?></h1>
            <p><?= ($lang ?? 'en') == 'ar' ? 'اختار المعيد واعرض جدول انشغاله الأسبوعي مع توضيح الفترات الفاضية.' : 'Choose an assistant and view busy/free weekly slots.' ?></p>
        </div>
    </section>

    <form method="GET" class="assistant-filter-card fade-up">
        <div>
            <label><?= ($lang ?? 'en') == 'ar' ? 'اختر المعيد' : 'Choose Assistant' ?></label>
            <select name="assistant_id" onchange="this.form.submit()">
                <?php foreach ($assistants as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= ((int)$d['id'] === $selectedAssistantId) ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn"><?= ($lang ?? 'en') == 'ar' ? 'عرض الجدول' : 'Show Schedule' ?></button>
        <?php if ($selectedAssistantId > 0): ?>
            <a class="btn btn-secondary" href="<?= e($printUrl) ?>"><?= ($lang ?? 'en') == 'ar' ? 'صفحة الطباعة' : 'Print Page' ?></a>
        <?php endif; ?>
    </form>

    <section class="schedule-toolbar fade-up">
        <div class="schedule-legend">
            <span><i class="legend-dot legend-doctor"></i><?= ($lang ?? 'en') == 'ar' ? 'المعيد' : 'Assistant' ?>: <?= e($selectedAssistantName ?: '-') ?></span>
            <span><i class="legend-dot legend-lecture"></i><?= ($lang ?? 'en') == 'ar' ? 'مشغول' : 'Busy' ?>: <?= (int)$totalBusySlots ?></span>
            <span><i class="legend-dot legend-assistant"></i><?= ($lang ?? 'en') == 'ar' ? 'الأيام الفاضية بالكامل' : 'Fully free days' ?>: <?= e(empty($freeDays) ? '-' : implode('، ', $freeDays)) ?></span>
        </div>
    </section>

    <section class="schedule-table-card fade-up">
        <div class="schedule-table-wrapper">
            <?php if (empty($assistants)): ?>
                <div class="no-data-box">لا يوجد معيدين مسجلين.</div>
            <?php else: ?>
            <table class="weekly-assistant-table">
                <thead>
                    <tr>
                        <th><?= ($lang ?? 'en') == 'ar' ? 'اليوم / الوقت' : 'Day / Time' ?></th>
                        <?php foreach ($display_times as $time): ?>
                            <th><?= e($time) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($days_en as $idx => $dayEn): ?>
                        <tr>
                            <th class="day-label"><?= e($days[$idx]) ?></th>
                            <?php foreach ($display_times as $slot): ?>
                                <td>
                                    <div class="assistant-slot">
                                        <?php $items = $schedule[$dayEn][$slot] ?? []; ?>
                                        <?php if (empty($items)): ?>
                                            <div class="assistant-free"><?= ($lang ?? 'en') == 'ar' ? 'فاضي' : 'Free' ?></div>
                                        <?php else: ?>
                                            <?php foreach ($items as $it): ?>
                                                <div class="assistant-block">
                                                    <div>
                                                        <div class="assistant-block-title"><?= e($it['subject_name'] ?? '') ?></div>
                                                        <div class="assistant-room"><?= e($it['room'] ?? '') ?></div>
                                                        <div class="assistant-meta"><?= e(($it['dept'] ?? '') . ' L' . ($it['lvl'] ?? '')) ?></div>
                                                        <?php if (!empty($it['doctor_name'])): ?><div class="assistant-meta">د/ <?= e($it['doctor_name']) ?></div><?php endif; ?>
                                                        <?php if (!empty($it['shared_groups']) && (int)($it['shared_count'] ?? 0) > 1): ?>
                                                            <span class="shared-chip">مشتركة: <?= e($it['shared_groups']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
