<?php
include "settings.php";
include "config.php";

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/print_settings.php';

// تأمين الصفحة
require_login(app_url('login.php'));

/*
|--------------------------------------------------------------------------
| استقبال الفلاتر (القسم والفرقة) من الرابط
|--------------------------------------------------------------------------
*/
$department = trim((string) ($_GET['department'] ?? ''));
$level = trim((string) ($_GET['level'] ?? ''));

// إذا كانت الفلاتر فارغة، نضع قيم افتراضية
if ($department === '') $department = 'basic_science';
if ($level === '') $level = ($department === 'basic_science') ? '0' : '1';

$safe_department = mysqli_real_escape_string($conn, $department);
$safe_level = mysqli_real_escape_string($conn, $level);


$missingPrintFilters = empty($_GET['department']) || empty($_GET['level']);

/*
|--------------------------------------------------------------------------
| Helpers 
|--------------------------------------------------------------------------
*/
function print_text_param($value, $fallback, $maxLength = 80) {
    $value = trim((string) $value);
    if ($value === '') return $fallback;
    return mb_substr($value, 0, $maxLength, 'UTF-8');
}

function print_color_class($seed) {
    return 'cell-color-' . ((abs(crc32((string) $seed)) % 8) + 1);
}

function print_department_label($dept) {
    $labels = [
        'civil' => 'الهندسة المدنية',
        'architecture' => 'الهندسة المعمارية',
        'electronics' => 'الهندسة الإلكترونية',
        'communications' => 'هندسة الاتصالات',
        'computers' => 'هندسة الحاسبات',
        'basic_science' => 'العلوم الأساسية',
    ];
    return $labels[$dept] ?? 'كل الأقسام';
}

function print_level_label($lvl, $dept) {
    if ($dept === 'basic_science') return 'الإعدادية';
    $labels = ['1' => 'الأولى', '2' => 'الثانية', '3' => 'الثالثة', '4' => 'الرابعة'];
    return $labels[(string) $lvl] ?? (string) $lvl;
}

/*
|--------------------------------------------------------------------------
| الإعدادات الرسمية (الأيام والمواعيد الجديدة 90 دقيقة)
|--------------------------------------------------------------------------
*/
$academicYear = print_text_param($_GET['academic_year'] ?? '', $print_settings['academic_year'] ?? '2025-2026');
$semesterName = print_text_param($_GET['semester'] ?? '', $print_settings['semester_name_ar'] ?? 'الفصل الدراسي الثاني');

$days = [
    'Saturday' => 'السبت',
    'Sunday' => 'الأحد',
    'Monday' => 'الإثنين',
    'Tuesday' => 'الثلاثاء',
    'Wednesday' => 'الأربعاء',
];

// المواعيد المحدثة (90 دقيقة للفترة)
$periods = [
    ['start' => '09:00', 'end' => '10:30'],
    ['start' => '10:45', 'end' => '12:15'],
    ['start' => '12:30', 'end' => '01:45'],
    ['start' => '01:45', 'end' => '03:00'],
];


// عدد السكاشن المحفوظ للفرقة عشان الطباعة تظهر نفس التقسيمة
$printSectionsCount = 0;
$secCountRes = mysqli_query($conn, "
    SELECT COUNT(*) AS total_sections
    FROM academic_sections
    WHERE department = '$safe_department'
      AND level = '$safe_level'
");
if ($secCountRes) {
    $secCountRow = mysqli_fetch_assoc($secCountRes);
    $printSectionsCount = (int)($secCountRow['total_sections'] ?? 0);
}
$printRenderSections = max(1, $printSectionsCount);

/*
|--------------------------------------------------------------------------
| جلب البيانات من جدول الـ timetable مع دعم المحاضرات المشتركة
|--------------------------------------------------------------------------
*/
$safe_department = mysqli_real_escape_string($conn, $department);
$safe_level = mysqli_real_escape_string($conn, $level);

$query = "
    SELECT
        t.*,
        s.subject_name,
        u1.name AS doc_name,
        u2.name AS ast_name,
        GROUP_CONCAT(DISTINCT CONCAT(tg.dept, ' L', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ' + ') AS shared_groups,
        COUNT(DISTINCT tg.id) AS shared_count
    FROM timetable t
    LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
    LEFT JOIN subjects s ON t.subject_id = s.id
    LEFT JOIN users u1 ON t.doctor_id = u1.id
    LEFT JOIN users u2 ON t.assistant_id = u2.id
    WHERE (t.dept = '$safe_department' AND t.lvl = '$safe_level')
       OR EXISTS (
            SELECT 1
            FROM timetable_groups tg2
            WHERE tg2.timetable_id = t.id
              AND tg2.dept = '$safe_department'
              AND tg2.lvl = '$safe_level'
       )
    GROUP BY t.id
";

$result = mysqli_query($conn, $query);

$matrix = [];
while ($row = mysqli_fetch_assoc($result)) {
    // قيم قاعدة البيانات:
    // full = محاضرة عامة / دمج
    // left = Sec 1
    // right = Sec 2
    // sec3/sec4/sec5/sec6 = باقي السكاشن
    $rawPartition = trim((string)($row['cell_partition'] ?? 'full'));

    if ($rawPartition === '' || strtolower($rawPartition) === 'null') {
        $partition = 'full';
    } elseif ($rawPartition === 'left' || $rawPartition === '1') {
        $partition = '1';
    } elseif ($rawPartition === 'right' || $rawPartition === '2') {
        $partition = '2';
    } elseif (preg_match('/^sec([3-6])$/', $rawPartition, $m)) {
        $partition = $m[1];
    } elseif (in_array($rawPartition, ['3','4','5','6'], true)) {
        $partition = $rawPartition;
    } else {
        $partition = 'full';
    }

    $matrix[$row['day']][$row['slot']][$partition][] = [
        'title' => $row['subject_name'],
        'doctor' => $row['doc_name'],
        'assistant' => $row['ast_name'],
        'room' => $row['room'],
        'shared_groups' => $row['shared_groups'] ?? '',
        'shared_count' => (int)($row['shared_count'] ?? 0),
        'color' => print_color_class($row['subject_name'] . $row['room']),
    ];
}


// عدد السكاشن المحفوظ للفرقة عشان الطباعة تظهر نفس التقسيمة
$printSectionsCount = 0;
$secCountRes = mysqli_query($conn, "
    SELECT COUNT(*) AS total_sections
    FROM academic_sections
    WHERE department = '$safe_department'
      AND level = '$safe_level'
");
if ($secCountRes) {
    $secCountRow = mysqli_fetch_assoc($secCountRes);
    $printSectionsCount = (int)($secCountRow['total_sections'] ?? 0);
}
$printRenderSections = max(1, $printSectionsCount);

$hasTimetableData = !empty($matrix);
$logoPath = $print_settings['logo_path'] ?? '';
$hasLogo = $logoPath !== '' && is_file(__DIR__ . '/' . $logoPath);

$details = ['القسم: ' . print_department_label($department), 'الفرقة: ' . print_level_label($level, $department)];
$editUrl = 'room_schedule.php?' . http_build_query([
    'department' => $department,
    'level' => $level
]);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طباعة الجدول الدراسي</title>
    <link rel="stylesheet" href="assets/css/print.css">
    <style>
    /* تنسيق محتوى الخلية ليكون صغيراً ومنظماً */
    .print-cell-content {
        padding: 2px;
        line-height: 1.1; 
    }

    .print-cell-content b {
        font-size: 11px; 
        display: block;
        margin-bottom: 2px;
        font-weight: bold;
    }

    .print-cell-content span {
        font-size: 9px; 
        display: block;
        color: #000;
    }

    .room-label {
        font-size: 10px;
        font-weight: bold;
        display: block;
        margin-top: 3px;
    }

    .shared-label {
        font-size: 8px;
        display: block;
        margin-top: 2px;
        color: #555;
    }

    .section-print-row .slot-cell {
        height: 82px;
        vertical-align: middle;
    }

    .period-head span {
        font-size: 9px !important;
    }

    /* ===== Balanced A3 landscape with page border and readable font ===== */
    @page {
        size: A3 landscape;
        margin: 7mm;
    }

    body {
        background: #e5e5e5;
        text-align: center;
    }

    .print-sheet {
        width: 398mm;
        max-width: 398mm;
        min-height: 276mm;
        margin: 0 auto;
        padding: 4mm;
        background: #fff;
        box-sizing: border-box;
        border: 2px solid #000;
    }

    .print-header {
        margin: 0 0 4px !important;
        padding: 0 0 3px !important;
        border-bottom: 2px solid #000 !important;
        min-height: 24mm;
        text-align: center !important;
        align-items: center !important;
    }

    .print-logo {
        max-height: 62px !important;
        width: auto !important;
    }

    .print-title,
    .print-header-text {
        text-align: center !important;
    }

    .print-title h1 {
        font-size: 25px !important;
        margin: 0 !important;
        line-height: 1.1 !important;
    }

    .print-title p {
        margin: 0 !important;
        font-size: 15px !important;
        line-height: 1.15 !important;
        font-weight: 700;
    }

    .print-header-text p {
        margin: 0 !important;
        font-size: 13.5px !important;
        line-height: 1.15 !important;
        font-weight: 700;
    }

    .print-table-wrap {
        width: 100%;
        margin: 0 auto !important;
        overflow: visible !important;
        text-align: center !important;
    }

    .print-table {
        width: 100% !important;
        height: 198mm !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        border: 2px solid #000 !important;
        margin: 0 auto !important;
        text-align: center !important;
    }

    .print-table th,
    .print-table td {
        border: 1.25px solid #000 !important;
        padding: 0 !important;
        box-sizing: border-box;
        text-align: center !important;
        vertical-align: middle !important;
    }

    .day-group {
        height: 8mm !important;
        font-size: 13.5px !important;
        line-height: 1.08 !important;
        background: #d9edf3 !important;
    }

    .period-head {
        height: 9mm !important;
        background: #d9edf3 !important;
        line-height: 1.05 !important;
    }

    .period-head span {
        font-size: 9.5px !important;
        line-height: 1.05 !important;
        font-weight: 700;
        display: block;
    }

    .section-print-row .slot-cell {
        height: 58mm !important;
        min-height: 58mm !important;
        vertical-align: middle !important;
        overflow: hidden !important;
        text-align: center !important;
    }

    .print-cell {
        width: 100% !important;
        height: 100% !important;
        min-height: 56mm !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        align-items: stretch !important;
        justify-content: center !important;
        overflow: hidden !important;
        box-sizing: border-box;
        text-align: center !important;
        border: 0 !important;
    }

    .print-cell + .print-cell {
        margin-top: 0 !important;
    }

    .slot-cell > .print-cell {
        margin: 0 !important;
    }

    .print-cell-content {
        width: 100%;
        height: 100%;
        padding: 3px 2px !important;
        line-height: 1.12 !important;
        word-break: break-word;
        overflow: hidden !important;
        display: flex;
        flex-direction: column;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        box-sizing: border-box;
    }

    .print-cell-content b {
        font-size: 11.2px !important;
        line-height: 1.12 !important;
        margin: 0 !important;
        font-weight: 800;
        text-align: center !important;
        display: block;
    }

    .print-cell-content span {
        font-size: 8.8px !important;
        line-height: 1.12 !important;
        font-weight: 700;
        text-align: center !important;
        display: block;
    }

    .room-label {
        font-size: 9.4px !important;
        margin-top: 1px !important;
        font-weight: 800 !important;
        text-align: center !important;
    }

    .slot-cell .print-cell:nth-child(2) {
        border-top: 1px solid #000 !important;
    }

    .slot-cell[rowspan] {
        vertical-align: middle !important;
    }

    .slot-cell[rowspan] .print-cell {
        height: 100% !important;
        min-height: calc(58mm * var(--print-sections, 2)) !important;
    }

    .slot-cell[rowspan] .print-cell-content {
        justify-content: center !important;
        align-items: center !important;
        text-align: center !important;
        padding: 5px 3px !important;
    }

    .slot-cell[rowspan] .print-cell-content b {
        font-size: 11.5px !important;
    }

    .side-cell {
        background: #d9edf3 !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    .side-cell span,
    .section-cell span {
        font-size: 12.5px !important;
        font-weight: 800;
        text-align: center !important;
    }

    .print-signatures {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 105px;
        margin: 13px 75px 0;
        text-align: center;
        font-size: 14px;
        color: #000;
    }

    .signature-title {
        font-weight: 800;
        margin-bottom: 18px;
        text-align: center;
    }

    .signature-line {
        width: 72%;
        border-top: 1px solid #000;
        margin: 0 auto 5px;
    }

    @media screen {
        .print-sheet {
            width: min(97vw, 398mm);
            max-width: 97vw;
        }
    }

    @media print {
        html, body {
            width: 420mm !important;
            height: 297mm !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        .no-print,
        .print-toolbar {
            display: none !important;
        }

        .print-sheet {
            width: 398mm !important;
            max-width: 398mm !important;
            min-height: 276mm !important;
            margin: 0 auto !important;
            box-shadow: none !important;
            border: 2px solid #000 !important;
            transform: none !important;
        }
    }

    </style>
</head>
<body>

<div class="print-toolbar no-print">
    <div>
        <strong>معاينة الطباعة الرسمية</strong>
        <span>القسم: <?= print_department_label($department) ?></span>
        <?php if (!empty($missingPrintFilters)) { ?>
            <span style="color:#ffcc00; margin-right:10px;">تنبيه: رابط الطباعة لم يستقبل القسم والفرقة، لذلك ظهرت القيم الافتراضية.</span>
        <?php } ?>
    </div>
    <div class="print-toolbar__actions">
        <button type="button" onclick="window.location.href='<?= e($editUrl) ?>'">رجوع للتعديل</button>
        <button type="button" class="primary" onclick="window.print()">تنفيذ الطباعة</button>
    </div>
</div>

<main class="print-sheet" style="--print-sections: <?= (int)$printRenderSections ?>;">
    <header class="print-header">
        <div class="print-logo-box">
            <?php if ($hasLogo) { ?>
                <img class="print-logo" src="<?= e($logoPath) ?>" alt="Logo">
            <?php } else { ?>
                <div class="print-logo-placeholder">HIE</div>
            <?php } ?>
        </div>

        <div class="print-title">
            <h1>جدول <?= e($semesterName) ?></h1>
            <p>للعام الدراسي <?= e($academicYear) ?></p>
            <p class="print-title-details"><?= e(implode(' - ', $details)) ?></p>
        </div>

        <div class="print-header-text">
            <p><?= e($print_settings['ministry_name_ar'] ?? '') ?></p>
            <p><?= e($print_settings['institute_name_ar'] ?? '') ?></p>
            <p><?= e($print_settings['established_by_ar'] ?? '') ?></p>
        </div>
    </header>

    <section class="print-table-wrap">
        <table class="print-table reference-table">
            <thead>
                <tr>
                    <th class="side-head vertical-head" rowspan="2">القسم</th>
                    <th class="side-head vertical-head" rowspan="2">الفرقة</th>
                    <th class="side-head vertical-head section-head" rowspan="2">السكشن</th>

                    <?php foreach ($days as $dayLabel) { ?>
                        <th class="day-group" colspan="4"><?= e($dayLabel) ?></th>
                    <?php } ?>
                </tr>
                <tr>
                    <?php foreach ($days as $dayLabel) { ?>
                        <?php foreach ($periods as $p) { ?>
                            <th class="period-head">
                                <span style="display:block;"><?= e($p['start']) ?></span>
                                <span style="display:block; border-top: 1px solid #ddd; margin-top:2px;"><?= e($p['end']) ?></span>
                            </th>
                        <?php } ?>
                    <?php } ?>
                </tr>
            </thead>

            <tbody>
                <?php if (!$hasTimetableData) { ?>
                    <tr>
                        <td colspan="23" class="print-empty">لا توجد بيانات مسجلة لهذا القسم والفرقة في هذه المواعيد.</td>
                    </tr>
                <?php } else { ?>
                    <?php for ($secNo = 1; $secNo <= $printRenderSections; $secNo++) { ?>
                        <tr class="section-print-row">
                            <?php if ($secNo === 1) { ?>
                                <th class="side-cell department-cell" rowspan="<?= (int)$printRenderSections ?>">
                                    <span><?= e(print_department_label($department)) ?></span>
                                </th>
                                <th class="side-cell level-cell" rowspan="<?= (int)$printRenderSections ?>">
                                    <span><?= e(print_level_label($level, $department)) ?></span>
                                </th>
                            <?php } ?>

                            <th class="side-cell section-cell">
                                <span>Sec.<br>(<?= (int)$secNo ?>)</span>
                            </th>

                            <?php foreach ($days as $dayKey => $dayLabel) { ?>
                                <?php foreach ($periods as $p) {
                                    $slotKey = $p['start'] . " - " . $p['end'];
                                    $fullEntries = $matrix[$dayKey][$slotKey]['full'] ?? [];

                                    // لو فيه أي سيكشن محفوظ، لا نستخدم full كـ rowspan
                                    // لأن البيانات القديمة full كانت بتغطي صف Sec.(2).
                                    $hasSectionEntries = false;
                                    for ($checkSec = 1; $checkSec <= $printRenderSections; $checkSec++) {
                                        if (!empty($matrix[$dayKey][$slotKey][(string)$checkSec]) || !empty($matrix[$dayKey][$slotKey][$checkSec])) {
                                            $hasSectionEntries = true;
                                            break;
                                        }
                                    }

                                    $useFullRowspan = (!$hasSectionEntries && !empty($fullEntries));

                                    if ($useFullRowspan && $secNo > 1) {
                                        continue;
                                    }

                                    $entries = [];
                                    $rowspanAttr = '';

                                    if ($useFullRowspan && $secNo === 1) {
                                        $entries = $fullEntries;
                                        $rowspanAttr = ' rowspan="' . (int)$printRenderSections . '"';
                                    } elseif (!empty($matrix[$dayKey][$slotKey][(string)$secNo])) {
                                        $entries = $matrix[$dayKey][$slotKey][(string)$secNo];
                                    } elseif (!empty($matrix[$dayKey][$slotKey][$secNo])) {
                                        $entries = $matrix[$dayKey][$slotKey][$secNo];
                                    }
                                ?>
                                    <td class="slot-cell"<?= $rowspanAttr ?>>
                                        <?php foreach ($entries as $entry) { ?>
                                            <div class="print-cell <?= e($entry['color']) ?>" >
                                                <div class="print-cell-content">
                                                    <b><?= e($entry['title']) ?></b>
                                                    <?php if ($entry['doctor']) echo "<span>د/ ".e($entry['doctor'])."</span>"; ?>
                                                    <?php if ($entry['assistant']) echo "<span>م/ ".e($entry['assistant'])."</span>"; ?>
                                                    <span class="room-label"><?= e($entry['room']) ?></span>
                                                    <?php if (!empty($entry['shared_groups']) && (int)$entry['shared_count'] > 1) { ?>
                                                        <span class="shared-label">مشتركة: <?= e($entry['shared_groups']) ?></span>
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        <?php } ?>
                                    </td>
                                <?php } ?>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </section>

    <section class="print-signatures">
        <div class="signature-box">
            <div class="signature-title">وكيل المعهد لشئون التعليم والطلاب</div>
            <div class="signature-line"></div>
            <div>التوقيع</div>
        </div>

        <div class="signature-box">
            <div class="signature-title">عميد المعهد</div>
            <div class="signature-line"></div>
            <div>التوقيع</div>
        </div>
    </section>

</main>

</body>
</html>