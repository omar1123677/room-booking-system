<?php
include "settings.php";
include "config.php";
if (!isset($conn) && file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
}
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

$assistantId = isset($_GET['assistant_id']) ? (int)$_GET['assistant_id'] : 0;
$assistant = null;
if ($assistantId > 0) {
    $drRes = mysqli_query($conn, "SELECT id, name FROM users WHERE id = $assistantId LIMIT 1");
    if ($drRes) $assistant = mysqli_fetch_assoc($drRes);
}
if (!$assistant) {
    die('Assistant not found');
}

$days = [
    'Saturday' => 'السبت',
    'Sunday' => 'الأحد',
    'Monday' => 'الإثنين',
    'Tuesday' => 'الثلاثاء',
    'Wednesday' => 'الأربعاء'
];
$times = [
    "09:00 - 10:30" => "09:00 - 10:30",
    "10:45 - 12:15" => "10:45 - 12:15",
    "12:30 - 01:45" => "12:30 - 01:45",
    "01:45 - 03:00" => "01:45 - 03:00"
];
$deptLabels = [
    'basic_science' => 'إعدادي',
    'civil' => 'مدني',
    'architecture' => 'عمارة',
    'communications' => 'اتصالات',
    'computers' => 'حاسبات',
    'electronics' => 'إلكترونيات'
];
$levelLabels = ['0' => 'إعدادي', '1' => 'الأولى', '2' => 'الثانية', '3' => 'الثالثة', '4' => 'الرابعة'];

function normalize_partition_label($value) {
    $p = trim((string)$value);
    if ($p === '' || strtolower($p) === 'null' || $p === 'full') return 'محاضرة';
    if ($p === 'left' || $p === '1') return 'Sec 1';
    if ($p === 'right' || $p === '2') return 'Sec 2';
    if (preg_match('/^sec([3-6])$/i', $p, $m)) return 'Sec ' . $m[1];
    if (in_array($p, ['3','4','5','6'], true)) return 'Sec ' . $p;
    return $p;
}
function row_key($dept, $lvl, $section) { return $dept . '|' . $lvl . '|' . $section; }

$grid = [];
$rows = [];
$q = mysqli_query($conn, "
    SELECT
        t.*,
        COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name,
        u2.name AS doctor_name,
        GROUP_CONCAT(DISTINCT CONCAT(tg.dept, '|', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ',') AS shared_keys,
        GROUP_CONCAT(DISTINCT CONCAT(tg.dept, ' L', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ' + ') AS shared_groups,
        COUNT(DISTINCT tg.id) AS shared_count
    FROM timetable t
    LEFT JOIN subjects s ON s.id = t.subject_id
    LEFT JOIN users u2 ON u2.id = t.doctor_id
    LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
    WHERE t.assistant_id = $assistantId
    GROUP BY t.id
    ORDER BY t.dept, CAST(t.lvl AS UNSIGNED), FIELD(t.cell_partition,'full','left','right','sec3','sec4','sec5','sec6'), FIELD(t.day,'Saturday','Sunday','Monday','Tuesday','Wednesday')
");
if (!$q) die('Schedule SQL Error: ' . mysqli_error($conn));

while ($it = mysqli_fetch_assoc($q)) {
    $section = normalize_partition_label($it['cell_partition'] ?? 'full');
    $targets = [];
    if (!empty($it['shared_keys'])) {
        foreach (explode(',', $it['shared_keys']) as $pair) {
            $parts = explode('|', $pair);
            if (count($parts) === 2) $targets[] = ['dept' => $parts[0], 'lvl' => $parts[1]];
        }
    }
    if (empty($targets)) $targets[] = ['dept' => $it['dept'] ?? '', 'lvl' => $it['lvl'] ?? ''];

    foreach ($targets as $tg) {
        $key = row_key($tg['dept'], $tg['lvl'], $section);
        if (!isset($rows[$key])) {
            $rows[$key] = ['dept' => $tg['dept'], 'lvl' => $tg['lvl'], 'section' => $section];
        }
        $grid[$key][$it['day']][$it['slot']][] = $it;
    }
}

uasort($rows, function($a, $b) {
    $d = strcmp($a['dept'], $b['dept']);
    if ($d !== 0) return $d;
    $l = ((int)$a['lvl']) <=> ((int)$b['lvl']);
    if ($l !== 0) return $l;
    return strcmp($a['section'], $b['section']);
});

$logoCandidates = [
    'assets/img/logo.png',
    'assets/img/logo.jpg',
    'assets/images/logo.png',
    'assets/images/logo.jpg',
    'assets/logo.png',
    'assets/logo.jpg'
];
$logoSrc = '';
foreach ($logoCandidates as $candidate) {
    if (file_exists(__DIR__ . '/' . $candidate)) {
        $logoSrc = $candidate;
        break;
    }
}

$rowCount = max(1, count($rows));
// ارتفاع الصفوف في الطباعة: مخلي الجدول يملا الورقة بدل ما يطلع صغير
if ($rowCount <= 1) $printRowHeight = '126mm';
elseif ($rowCount == 2) $printRowHeight = '62mm';
elseif ($rowCount == 3) $printRowHeight = '42mm';
elseif ($rowCount == 4) $printRowHeight = '31mm';
elseif ($rowCount == 5) $printRowHeight = '25mm';
else $printRowHeight = '20mm';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>طباعة جدول المعيد</title>
<style>
    *{box-sizing:border-box;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
    html,body{margin:0;background:#edf2f1;font-family:"Tahoma","Arial",sans-serif;color:#071b14}
    body{font-size:13px}
    :root{--print-row-h:28mm;--screen-row-h:132px;--line:#111827;--blue:#d9e9ff;--blue2:#edf5ff;--green:#dcfce7;--yellow:#fff7d6;}
    .top-actions{max-width:1500px;margin:18px auto 0;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:0 12px}
    .btn{border:0;background:#63748c;color:#fff;font-weight:900;border-radius:10px;padding:13px 24px;text-decoration:none;cursor:pointer;font-size:16px;box-shadow:0 4px 10px rgba(0,0,0,.12)}
    .btn.back{background:#2d6a4f}
    .sheet{max-width:1500px;margin:18px auto 30px;background:#fff;padding:18px 20px 28px;border:1px solid #b8c7c0;box-shadow:0 12px 35px rgba(0,0,0,.10)}
    .header{display:grid;grid-template-columns:155px 1fr 390px;align-items:start;margin-bottom:10px;gap:14px;direction:rtl}
    .logo-wrap{display:flex;justify-content:center;align-items:flex-start;padding-top:4px}
    .logo-img{width:82px;height:82px;object-fit:contain;display:block}
    .fallback-logo{width:82px;height:82px;border:2px solid #123b64;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:900;color:#123b64;font-size:20px;background:white}
    .title{text-align:center;line-height:1.45;font-weight:900;color:#001f16}
    .title h1{font-size:20px;margin:4px 0 2px;color:#00623f;letter-spacing:-.2px}
    .title p{margin:0;font-size:13px}
    .info{text-align:right;font-size:12px;line-height:1.75;font-weight:900;padding-top:8px;color:#071b14}
    .doctor-name{text-align:center;font-size:17px;font-weight:900;margin:7px 0 10px;color:#003c2c}
    .table-wrap{width:100%;overflow:visible}
    .official-table{width:100%;border-collapse:collapse;table-layout:fixed;direction:rtl;border:2px solid var(--line);background:white}
    .official-table th,.official-table td{border:1.25px solid var(--line);text-align:center;vertical-align:middle;padding:0}
    .official-table thead th{background:var(--blue);color:#000;font-weight:900}
    .day-head{font-size:18px;height:34px}
    .time-head{font-size:11px;height:31px;line-height:1.08;direction:ltr;background:var(--blue2)!important}
    .side-head{width:70px;font-size:13px;writing-mode:vertical-rl;text-orientation:mixed;letter-spacing:.5px}
    .side-cell{background:var(--blue2);font-weight:900;font-size:13px;width:70px;padding:7px 4px!important;color:#000}
    .schedule-cell{height:var(--screen-row-h);background:#fff;position:relative;overflow:hidden}
    .booking{display:inline-flex;align-items:center;justify-content:center;min-height:72px;width:82%;max-width:82px;margin:4px auto;padding:5px 4px;border-radius:7px;border:1px solid #8acfa5;background:var(--green);color:#003c2c;font-weight:900;line-height:1.28;font-size:10.5px;vertical-align:middle;box-shadow:inset 0 0 0 1px rgba(255,255,255,.45)}
    .booking.sec{background:var(--yellow);border-color:#efc146}
    .booking.lab{background:#dbeafe;border-color:#7fb0f2}
    .room{display:block;color:#b00020;font-weight:900;margin-top:3px;font-size:11px}
    .doctor-person{display:block;color:#334155;font-weight:800;font-size:9px;margin-top:2px}
    .empty{height:100%;min-height:calc(var(--screen-row-h) - 2px)}
    .signatures{display:grid;grid-template-columns:1fr 1fr 1fr;gap:36px;margin-top:42px;text-align:center;font-weight:900;font-size:13px;color:#000}
    .sig-line{height:35px;border-bottom:1.5px solid #111;margin:0 28px 8px}
    @media print{
        @page{size:A4 landscape;margin:4mm!important}
        *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;color-adjust:exact!important}
        html,body{
            background:#fff!important;
            margin:0!important;
            padding:0!important;
            width:auto!important;
            height:auto!important;
            overflow:visible!important;
        }
        .top-actions{display:none!important}
        .sheet{
            width:289mm!important;
            height:202mm!important;
            max-width:289mm!important;
            max-height:202mm!important;
            margin:0 auto!important;
            padding:5mm 5mm 7mm!important;
            border:0!important;
            box-shadow:none!important;
            position:relative!important;
            background:#fff!important;
            overflow:hidden!important;
            page-break-inside:avoid!important;
            page-break-after:avoid!important;
        }
        .header{
            display:grid!important;
            grid-template-columns:26mm 1fr 76mm!important;
            gap:5mm!important;
            align-items:start!important;
            margin-bottom:2mm!important;
        }
        .logo-img,.fallback-logo{width:20mm!important;height:20mm!important}.fallback-logo{font-size:13px!important;border-width:1.3px!important}
        .title{line-height:1.28!important;font-weight:900!important}.title h1{font-size:15px!important;margin:1mm 0 .5mm!important;color:#00623f!important}.title p{font-size:9px!important;margin:0!important}
        .info{font-size:8.7px!important;line-height:1.45!important;padding-top:1mm!important;font-weight:900!important}
        .doctor-name{font-size:13px!important;margin:1mm 0 2mm!important;color:#003c2c!important;font-weight:900!important}
        .table-wrap{width:100%!important;overflow:visible!important}
        .official-table{
            width:100%!important;
            border-collapse:collapse!important;
            table-layout:fixed!important;
            border:1.6px solid #111!important;
            page-break-inside:avoid!important;
            background:#fff!important;
        }
        .official-table th,.official-table td{
            border:1px solid #111!important;
            padding:0!important;
            text-align:center!important;
            vertical-align:middle!important;
        }
        .official-table thead th{background:#cfe3ff!important;color:#000!important;font-weight:900!important}
        .day-head{height:8.5mm!important;font-size:13px!important;line-height:1!important;background:#cfe3ff!important}
        .time-head{height:7.5mm!important;font-size:8.3px!important;line-height:1.05!important;background:#edf5ff!important;direction:ltr!important;font-weight:900!important}
        .side-head{width:12mm!important;font-size:8.7px!important;background:#cfe3ff!important;font-weight:900!important;writing-mode:vertical-rl!important;text-orientation:mixed!important}
        .side-cell{width:12mm!important;font-size:9.3px!important;background:#e5f1ff!important;padding:.8mm!important;font-weight:900!important;color:#000!important}
        .schedule-cell{height:var(--print-row-h)!important;background:#fff!important;overflow:hidden!important;position:relative!important}
        .empty{height:100%!important;min-height:calc(var(--print-row-h) - 1mm)!important}
        .booking{
            min-height:17mm!important;
            width:86%!important;
            max-width:17mm!important;
            padding:1.1mm .7mm!important;
            font-size:7.2px!important;
            border-radius:2.2mm!important;
            background:#dcfce7!important;
            border:1px solid #8acfa5!important;
            color:#002b1f!important;
            line-height:1.15!important;
            box-shadow:none!important;
            break-inside:avoid!important;
            margin:2mm auto!important;
            font-weight:900!important;
        }
        .booking.sec{background:#fff4c7!important;border-color:#efc146!important}
        .booking.lab{background:#dbeafe!important;border-color:#7fb0f2!important}
        .room{font-size:8px!important;margin-top:.7mm!important;color:#b00020!important;font-weight:900!important}
        .doctor-person{font-size:6.8px!important;margin-top:.4mm!important;color:#334155!important;font-weight:800!important}
        .signatures{
            position:absolute!important;
            left:14mm!important;
            right:14mm!important;
            bottom:7mm!important;
            display:grid!important;
            grid-template-columns:1fr 1fr 1fr!important;
            gap:30mm!important;
            font-size:9px!important;
            margin:0!important;
            text-align:center!important;
            font-weight:900!important;
            color:#000!important;
        }
        .sig-line{height:6mm!important;margin:0 9mm 1.2mm!important;border-bottom:1px solid #111!important}
    }
</style>
</head>
<body style="--print-row-h: <?= e($printRowHeight) ?>;">
<div class="top-actions">
    <a class="btn back" href="assistants_schedule.php?assistant_id=<?= (int)$assistantId ?>">رجوع لصفحة المعيد</a>
    <button class="btn" onclick="window.print()">طباعة الجدول</button>
</div>

<div class="sheet">
    <div class="header">
        <div class="logo-wrap">
            <?php if (!empty($logoSrc)): ?>
                <img class="logo-img" src="<?= e($logoSrc) ?>" alt="Logo">
            <?php else: ?>
                <div class="fallback-logo">HIE</div>
            <?php endif; ?>
        </div>
        <div class="title">
            <p>وزارة التعليم العالي والبحث العلمي</p>
            <p>المعهد العالي للهندسة والتكنولوجيا</p>
            <h1>جدول المعيد الأسبوعي</h1>
            <p>للعام الدراسي 2025-2026</p>
        </div>
        <div class="info">
            <div>الكلية / المعهد: المعهد العالي للهندسة والتكنولوجيا</div>
            <div>نوع الجدول: جدول معيد</div>
            <div>تاريخ الطباعة: <?= e(date('Y-m-d')) ?></div>
        </div>
    </div>

    <div class="doctor-name">م/ <?= e($assistant['name']) ?></div>

    <div class="table-wrap">
    <table class="official-table">
        <thead>
            <tr>
                <th class="side-head" rowspan="2">القسم</th>
                <th class="side-head" rowspan="2">الفرقة</th>
                <th class="side-head" rowspan="2">السكشن</th>
                <?php foreach ($days as $dayAr): ?>
                    <th class="day-head" colspan="4"><?= e($dayAr) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($days as $dayEn => $dayAr): ?>
                    <?php foreach ($times as $slot => $label): ?>
                        <th class="time-head"><?= e($label) ?></th>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td class="side-cell" colspan="3">لا توجد بيانات</td>
                    <td class="schedule-cell" colspan="<?= count($days) * count($times) ?>">لا توجد حجوزات لهذا المعيد</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $key => $row): ?>
                    <tr>
                        <td class="side-cell"><?= e($deptLabels[$row['dept']] ?? $row['dept']) ?></td>
                        <td class="side-cell"><?= e($levelLabels[(string)$row['lvl']] ?? $row['lvl']) ?></td>
                        <td class="side-cell"><?= e($row['section']) ?></td>
                        <?php foreach ($days as $dayEn => $dayAr): ?>
                            <?php foreach ($times as $slot => $label): ?>
                                <td class="schedule-cell">
                                    <?php $items = $grid[$key][$dayEn][$slot] ?? []; ?>
                                    <?php if (empty($items)): ?>
                                        <div class="empty"></div>
                                    <?php else: ?>
                                        <?php foreach ($items as $it):
                                            $cls = 'booking';
                                            $sub = $it['subject_name'] ?? '';
                                            if (stripos($sub, 'lab') !== false || mb_strpos($sub, 'معمل') !== false) $cls .= ' lab';
                                            if (($row['section'] ?? '') !== 'محاضرة') $cls .= ' sec';
                                        ?>
                                            <div class="<?= e($cls) ?>">
                                                <div>
                                                    <?= e($sub) ?>
                                                    <span class="room"><?= e($it['room'] ?? '') ?></span>
                                                    <?php if (!empty($it['doctor_name'])): ?><span class="doctor-person">د/ <?= e($it['doctor_name']) ?></span><?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>

    <div class="signatures">
        <div><div class="sig-line"></div>وكيل المعهد لشئون التعليم والطلاب</div>
        <div><div class="sig-line"></div>رئيس مجلس القسم</div>
        <div><div class="sig-line"></div>يعتمد / عميد المعهد</div>
    </div>
</div>
</body>
</html>
