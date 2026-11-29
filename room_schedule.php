<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';

// 1. إدارة الفلاتر (القسم والفرقة)
$allowedDepartments = ['civil', 'architecture', 'electronics', 'communications', 'computers', 'basic_science'];
$selected_dep = $_GET['department'] ?? 'basic_science';
$selected_lvl = $_GET['level'] ?? ($selected_dep === 'basic_science' ? '0' : '1');

// 2. جلب البيانات المسجلة للجدول الحالي
$saved_data = [];
$safe_dep = mysqli_real_escape_string($conn, $selected_dep);
$safe_lvl = mysqli_real_escape_string($conn, $selected_lvl);


// إعدادات أعداد الطلاب وسعات القاعات
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS batch_students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        department VARCHAR(80) NOT NULL,
        level VARCHAR(20) NOT NULL,
        total_students INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_batch (department, level)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
$rooms_capacity_col = mysqli_query($conn, "SHOW COLUMNS FROM rooms LIKE 'capacity'");
if ($rooms_capacity_col && mysqli_num_rows($rooms_capacity_col) == 0) {
    mysqli_query($conn, "ALTER TABLE rooms ADD COLUMN capacity INT NOT NULL DEFAULT 0");
}

$current_batch_students = 0;
$batch_q = mysqli_query($conn, "
    SELECT total_students
    FROM batch_students
    WHERE TRIM(department)=TRIM('$safe_dep')
      AND CAST(level AS CHAR)=CAST('$safe_lvl' AS CHAR)
    LIMIT 1
");
if ($batch_q && mysqli_num_rows($batch_q) > 0) {
    $batch_row = mysqli_fetch_assoc($batch_q);
    $current_batch_students = (int)($batch_row['total_students'] ?? 0);
}


// المتغير الخاص بالتحكم في عدد السكاشن (الصفوف العرضية)
// 1) نقرأ العدد المحفوظ من إعداد الفرقة.
// 2) لو المستخدم غيّره من صفحة الجدول، نحفظه في قاعدة البيانات عشان يفضل ثابت.
$sections_from_db = 0;
$sec_count_res = mysqli_query($conn, "
    SELECT COUNT(*) AS total_sections
    FROM academic_sections
    WHERE department = '$safe_dep'
      AND level = '$safe_lvl'
");
if ($sec_count_res) {
    $sec_count_row = mysqli_fetch_assoc($sec_count_res);
    $sections_from_db = (int)($sec_count_row['total_sections'] ?? 0);
}

if (isset($_GET['num_sections'])) {
    $requested_sections = max(0, min(6, (int)$_GET['num_sections']));

    if ($requested_sections !== $sections_from_db) {
        mysqli_query($conn, "DELETE FROM academic_sections WHERE department = '$safe_dep' AND level = '$safe_lvl'");

        if ($requested_sections > 0) {
            for ($i = 1; $i <= $requested_sections; $i++) {
                $sectionName = 'Sec' . $i;
                $safeSectionName = mysqli_real_escape_string($conn, $sectionName);
                mysqli_query($conn, "
                    INSERT INTO academic_sections (department, level, section_no, section_name)
                    VALUES ('$safe_dep', '$safe_lvl', $i, '$safeSectionName')
                ");
            }
        }
    }

    $num_sections = $requested_sections;
} else {
    $num_sections = $sections_from_db;
}

$render_sections = max(1, $num_sections); // 0 يعني بدون تقسيم سكاشن، لكن بنرسم صف واحد قابل للحجز


$res = mysqli_query($conn, "
    SELECT
        t.*,
        COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name,
        u1.name AS doc_name,
        u2.name AS ast_name,
        GROUP_CONCAT(DISTINCT CONCAT(tg.dept, ' L', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ' + ') AS shared_groups,
        COUNT(DISTINCT tg.id) AS shared_count
    FROM timetable t
    LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
    LEFT JOIN subjects s ON t.subject_id = s.id
    LEFT JOIN users u1 ON t.doctor_id = u1.id
    LEFT JOIN users u2 ON t.assistant_id = u2.id
    WHERE (t.dept = '$safe_dep' AND t.lvl = '$safe_lvl')
       OR EXISTS (
            SELECT 1 FROM timetable_groups tg2
            WHERE tg2.timetable_id = t.id
              AND tg2.dept = '$safe_dep'
              AND tg2.lvl = '$safe_lvl'
       )
    GROUP BY t.id
");

while ($row = mysqli_fetch_assoc($res)) {
    // قيم قاعدة البيانات المحددة:
    // full = محاضرة عامة / دمج
    // left = Sec 1
    // right = Sec 2
    // sec3/sec4/sec5/sec6 = باقي السكاشن
    $rawPartition = trim((string)($row['cell_partition'] ?? 'full'));

    if ($rawPartition === '' || strtolower($rawPartition) === 'null') {
        $rawPartition = 'full';
    }

    if ($rawPartition === '1') $rawPartition = 'left';
    if ($rawPartition === '2') $rawPartition = 'right';
    if (in_array($rawPartition, ['3','4','5','6'], true)) {
        $rawPartition = 'sec' . $rawPartition;
    }

    if ($rawPartition === 'left') {
        $displayPartition = '1';
    } elseif ($rawPartition === 'right') {
        $displayPartition = '2';
    } elseif (preg_match('/^sec([3-6])$/', $rawPartition, $m)) {
        $displayPartition = $m[1];
    } else {
        $displayPartition = 'full';
    }

    $row['cell_partition'] = $rawPartition;
    $saved_data[$row['day']][$row['slot']][$displayPartition][] = $row;
}

// 3. فحص جميع الحجوزات لمنع تصادم القاعات
$all_bookings = [];
$book_res = mysqli_query($conn, "
    SELECT
        t.day,
        t.slot,
        t.room,
        t.dept,
        t.lvl,
        t.cell_partition,
        COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name,
        GROUP_CONCAT(DISTINCT CONCAT(tg.dept, ' L', tg.lvl) ORDER BY tg.dept, tg.lvl SEPARATOR ' + ') AS shared_groups
    FROM timetable t
    LEFT JOIN timetable_groups tg ON tg.timetable_id = t.id
    LEFT JOIN subjects s ON t.subject_id = s.id
    GROUP BY t.id
");
while ($b = mysqli_fetch_assoc($book_res)) {
    $all_bookings[$b['day']][$b['slot']][$b['room']] = [
        'dept' => $b['dept'],
        'lvl' => $b['lvl'],
        'partition' => $b['cell_partition'] ?? 'full',
        'subject_name' => $b['subject_name'] ?? '',
        'shared_groups' => $b['shared_groups'] ?? ''
    ];
}

// خيارات المحاضرة المشتركة بين أكثر من قسم/فرقة
$target_options = [];
$target_options[] = ['dept' => 'basic_science', 'lvl' => '0', 'label' => 'إعدادي - الفرقة الإعدادية'];
foreach (['civil' => 'مدني', 'architecture' => 'عمارة'] as $depKey => $depLabel) {
    for ($l = 1; $l <= 4; $l++) {
        $target_options[] = ['dept' => $depKey, 'lvl' => (string)$l, 'label' => $depLabel . ' - الفرقة ' . $l];
    }
}
foreach (['communications' => 'اتصالات', 'computers' => 'حاسبات'] as $depKey => $depLabel) {
    for ($l = 3; $l <= 4; $l++) {
        $target_options[] = ['dept' => $depKey, 'lvl' => (string)$l, 'label' => $depLabel . ' - الفرقة ' . $l];
    }
}
foreach ([1, 2] as $l) {
    $target_options[] = ['dept' => 'electronics', 'lvl' => (string)$l, 'label' => 'إلكترونيات - الفرقة ' . $l];
}
// 4. الإعدادات (الأيام بدون الخميس)
$days_en = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday"];
$days_ar = ["السبت", "الأحد", "الاثنين", "الثلاثاء", "الأربعاء"];
$days = $lang == 'ar' ? $days_ar : $days_en;
// المواعيد الجديدة حسب طلبك
$display_times = [
    "09:00 - 10:30",
    "10:45 - 12:15",
    "12:30 - 01:45",
    "01:45 - 03:00"
];
// رابط الطباعة
$printUrl = 'print_schedule.php?' . http_build_query(['department' => $selected_dep, 'level' => $selected_lvl, 'num_sections' => $num_sections]);
?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">

<head>
    <meta charset="UTF-8">
    <title>إدارة الجدول الدراسي - HIE</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/schedules.css">
    <style>
        /* التقسيم العرضي - صفوف فوق بعض */
        .slot-cell {
            padding: 0 !important;
            height: 140px;
            vertical-align: top !important;
            border: 1px solid #ddd;
        }

        .cell-flex {
            display: flex;
            flex-direction: column;
            /* ترتيب رأسي للحصول على تقسيم بالعرض */
            width: 100%;
            height: 100%;
        }

        .sub-column {
            flex: 1;
            border-bottom: 1px dashed #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer;
            flex-direction: column;
            /* عشان الحاجات تترص تحت بعض */
            overflow-y: auto;
            /* عشان لو الحاجات كترت تظهر سكرول */
        }

        .sub-column:last-child {
            border-bottom: none;
        }

        .sub-column:hover {
            background: rgba(45, 106, 79, 0.05);
        }

        .lecture-full-box {
            width: 100%;
            height: 100%;
            background: #e9f5ef;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .lecture-full-overlay {
            position: absolute;
            inset: 0;
            z-index: 5;
            background: #e9f5ef;
            border: 1px solid #d6e7df;
        }

        .cell-flex {
            position: relative;
        }

        .data-box {
            text-align: center;
            font-size: 11px;
        }

        .sec-tag {
            position: absolute;
            top: 2px;
            right: 5px;
            font-size: 8px;
            color: #aaa;
        }

        /* ستايلاتك الأصلية */
        .modal-field {
            margin-bottom: 15px;
            text-align: right;
        }

        .modal-field label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }

        .modal-field select,
        .modal-field input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .shared-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            max-height: 160px;
            overflow: auto;
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 10px;
            background: #fafafa;
        }

        .shared-check {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: bold;
            color: #333;
        }

        .shared-check input {
            width: auto;
        }

        .shared-badge {
            margin-top: 3px;
            display: inline-block;
            background: #fff4e6;
            color: #7a4b00;
            border: 1px solid #ffd8a8;
            padding: 2px 5px;
            border-radius: 5px;
            font-size: 8px;
        }

        .locked-room {
            color: red !important;
            font-weight: bold;
            background-color: #fff1f1;
        }
    
        .nav-admin-capacity,
        .nav-admin-cleanup {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            color: #fff !important;
            background: rgba(255,255,255,0.14) !important;
            padding: 12px 16px !important;
            border-radius: 12px !important;
            text-decoration: none !important;
            font-weight: 800 !important;
            white-space: nowrap !important;
            margin-inline: 4px !important;
        }
        .nav-admin-capacity:hover,
        .nav-admin-cleanup:hover {
            background: rgba(255,255,255,0.25) !important;
        }
        .nav-admin-cleanup {
            background: rgba(124,45,18,0.95) !important;
        }

    </style>
</head>

<body class="schedule-page">

    <?php include "views/layouts/navbar.php"; ?>

    <main class="container schedule-shell">
        <section class="schedule-hero fade-up">
            <div>
                <span class="schedule-eyebrow"><?= $lang == 'ar' ? 'لوحة التسكين الذكية' : 'Smart Scheduling' ?></span>
                <h1><?= $lang == 'ar' ? 'توزيع المحاضرات والسكاشن' : 'Lecture Management' ?></h1>
            </div>
        </section>

        <form method="GET" class="filter-card">
            <div class="filter-field">
                <label>القسم</label>
                <select name="department" id="deptSelect" onchange="updateLevels()">
                    <option value="basic_science" <?= $selected_dep == 'basic_science' ? 'selected' : '' ?>>إعدادي (Basic Science)</option>
                    <option value="civil" <?= $selected_dep == 'civil' ? 'selected' : '' ?>>مدني (Civil)</option>
                    <option value="architecture" <?= $selected_dep == 'architecture' ? 'selected' : '' ?>>عمارة (Architecture)</option>
                    <option value="communications" <?= $selected_dep == 'communications' ? 'selected' : '' ?>>اتصالات (Communications)</option>
                    <option value="computers" <?= $selected_dep == 'computers' ? 'selected' : '' ?>>حاسبات (Computers)</option>
                    <option value="electronics" <?= $selected_dep == 'electronics' ? 'selected' : '' ?>>إلكترونيات (Electronics)</option>
                </select>
            </div>

            <div class="filter-field">
                <label>الفرقة</label>
                <select name="level" id="levelSelect"></select>
            </div>

            <div class="filter-field">
                <label>عدد السكاشن (الصفوف)</label>
                <input type="number" name="num_sections" min="0" max="6" value="<?= (int)$num_sections ?>" onchange="this.form.submit()">
                <small style="color:#666;">أقصى عدد سكاشن 6، والقيم ثابتة في قاعدة البيانات.</small>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn">عرض الجدول</button>
            </div>
        </form>

        <div class="filter-actions">
            <button type="submit" class="btn"><?= $lang == 'ar' ? 'تحديث الجدول' : 'Update' ?></button>
            <a class="btn btn-secondary" href="<?= e($printUrl) ?>"><?= $lang == 'ar' ? 'طباعة' : 'Print' ?></a>
        </div>

        <section class="schedule-table-card fade-up">
            <div class="schedule-table-wrapper">
                <table class="schedule-table timetable">
                    <thead>
                        <tr>
                            <th><?= $lang == 'ar' ? 'اليوم / الوقت' : 'Day / Time' ?></th>
                            <?php foreach ($display_times as $time) echo "<th>" . e($time) . "</th>"; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($days_en as $idx => $day_en): ?>
                            <tr>
                                <th class="day-label"><?= e($days[$idx]) ?></th>
                                <?php foreach ($display_times as $slot_time): ?>
                                    <td class="slot-cell">
                                        <div class="cell-flex">
                                            <?php
                                            // لو فيه أي سيكشن محفوظ في نفس الخانة، لا نعرض الـ full overlay
                                            // لأن وجود full قديم كان بيغطي Sec 1 و Sec 2 ويمنع ظهور Sec 2.
                                            $has_section_items = false;
                                            for ($chkSec = 1; $chkSec <= $render_sections; $chkSec++) {
                                                if (!empty($saved_data[$day_en][$slot_time][$chkSec]) || !empty($saved_data[$day_en][$slot_time][(string)$chkSec])) {
                                                    $has_section_items = true;
                                                    break;
                                                }
                                            }

                                            if (!$has_section_items && !empty($saved_data[$day_en][$slot_time]['full'])):
                                                $d = $saved_data[$day_en][$slot_time]['full'][0]; ?>
                                                <div class="lecture-full-box <?= $render_sections > 1 ? 'lecture-full-overlay' : '' ?>" onclick="openEditor('<?= $day_en ?>', '<?= $slot_time ?>', 'full', '<?= (int)($d['id'] ?? 0) ?>')">
                                                    <div class="data-box">
                                                        <strong><?= e($d['subject_name'] ?? '') ?></strong><br>
                                                        <small style="color:red;"><?= e($d['room'] ?? '') ?></small>
                                                        <div style="font-size:9px;">(محاضرة عامة)</div>
                                                        <?php if (!empty($d['shared_groups']) && (int)($d['shared_count'] ?? 0) > 1): ?>
                                                            <div class="shared-badge">مشتركة: <?= e($d['shared_groups']) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <?php
                                            for ($s = 1; $s <= $render_sections; $s++):
                                                $d = $saved_data[$day_en][$slot_time][$s] ?? null; ?>
                                                    <div class="sub-column" onclick="openEditor('<?= $day_en ?>', '<?= $slot_time ?>', '<?= $render_sections <= 1 ? 'full' : $s ?>')">
                                                        <?php
                                                        // هنجلب كل العناصر اللي في السيكشن ده
                                                        $items = $saved_data[$day_en][$slot_time][$s] ?? [];

                                                        if (!empty($items)):
                                                            // هنعمل لوب (دوران) عشان نعرض كل مادة لوحدها تحت بعض
                                                            foreach ($items as $item): ?>
                                                                <div class="data-box" onclick="event.stopPropagation(); openEditor('<?= $day_en ?>', '<?= $slot_time ?>', '<?= $render_sections <= 1 ? 'full' : $s ?>', '<?= (int)($item['id'] ?? 0) ?>')" style="border-bottom: 1px solid #eee; width: 100%; padding: 2px;">
                                                                    <div class="data-title"><?= e($item['subject_name'] ?? '') ?></div>
                                                                    <div class="data-room"><?= e($item['room'] ?? '') ?></div>
                                                                    <?php if (!empty($item['shared_groups']) && (int)($item['shared_count'] ?? 0) > 1): ?>
                                                                        <div class="shared-badge">مشتركة</div>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endforeach; ?>
                                                            <span class="sec-tag">Sec <?= $s ?></span>
                                                        <?php else: ?>
                                                            <div style="color:#eee; font-size:16px;">+</div>
                                                            <?php if ($num_sections > 1): ?><span class="sec-tag">Sec <?= $s ?></span><?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div id="editorModal" class="modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:10000; overflow-y:auto;">
        <div class="modal-box" style="background:white; width:500px; margin:40px auto; border-radius:15px; overflow:hidden; direction:rtl; box-shadow:0 15px 50px rgba(0,0,0,0.4);">
            <div style="background:#2d6a4f; color:white; padding:20px; text-align:center;">
                <h3 style="margin:0; font-size:1.2rem;"><?= $lang == 'ar' ? 'تعديل الفترة الدراسية' : 'Edit Slot' ?></h3>
                <span id="slot_info" style="font-size:0.9rem; opacity:0.8;"></span>
            </div>

            <form id="editForm" style="padding:25px;">
                <input type="hidden" id="ins_day">
                <input type="hidden" id="ins_slot">
                <input type="hidden" id="ins_partition">
                <input type="hidden" id="ins_timetable_id">

                <?php if ($render_sections > 1): ?>
                    <div class="modal-field">
                        <label>نوع الحجز:</label>
                        <select id="ins_booking_mode" onchange="updateCapacityPreview()" onchange="toggleBookingModeBox()">
                            <option value="section">سيكشن فقط</option>
                            <option value="lecture">محاضرة عامة / دمج كل السكاشن</option>
                        </select>
                    </div>

                    <div class="modal-field" id="section_number_box">
                        <label>رقم السيكشن:</label>
                        <select id="ins_section_no" onchange="updateCapacityPreview()">
                            <?php for ($sx = 1; $sx <= $render_sections; $sx++): ?>
                                <option value="<?= $sx ?>">Sec <?= $sx ?></option>
                            <?php endfor; ?>
                        </select>
                        <small style="color:#666;">اختيار Sec 2 هنا يحفظ في صف Sec 2 فعليًا. لو كانت الخانة مدموجة قديمًا، اختيار سيكشن سيحوّلها لتقسيم.</small>
                    </div>
                <?php endif; ?>


                <div class="modal-field" style="background:#fff8e1; border:1px solid #ffdf7e; padding:10px; border-radius:10px;">
                    <label>عدد الطلاب وسعة القاعة:</label>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; font-size:13px; text-align:center;">
                        <div>
                            <b>عدد الدفعة</b><br>
                            <span id="batch_total_view"><?= (int)$current_batch_students ?></span>
                        </div>
                        <div>
                            <b>المطلوب للحجز</b><br>
                            <span id="required_students_view">-</span>
                        </div>
                        <div>
                            <b>سعة القاعة</b><br>
                            <span id="room_capacity_view">-</span>
                        </div>
                    </div>
                    <small style="display:block; margin-top:7px; color:#555;">
                        لو العدد أكبر من سعة القاعة، النظام هيرفض الحفظ ويقترح قاعة مناسبة.
                        <a href="manage_capacity_settings.php" target="_blank">تعديل الأعداد والسعات</a>
                    </small>
                    <div id="capacity_warning" style="display:none; margin-top:8px; color:#b42318; font-weight:bold;"></div>
                </div>

                <div class="modal-field">
                    <label>المادة الدراسية:</label>
                    <select id="ins_sub" onchange="updateStaff()" required>
                        <option value="">-- اختر المادة --</option>
                        <?php
                        $subs = mysqli_query($conn, "SELECT id, subject_name FROM subjects WHERE department='$safe_dep' AND level='$safe_lvl'");
                        while ($s = mysqli_fetch_assoc($subs)) echo "<option value='{$s['id']}'>{$s['subject_name']}</option>";
                        ?>
                    </select>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:15px;">
                    <div class="modal-field">
                        <label>الدكتور:</label>
                        <select id="ins_doc">
                            <option value="">لا يوجد</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>المعيد:</label>
                        <select id="ins_ast">
                            <option value="">لا يوجد</option>
                        </select>
                    </div>
                </div>

                <div class="modal-field">
                    <label>القاعة / المدرج:</label>
                    <select id="ins_room" onchange="validateRoom(); updateCapacityPreview();">
                        <?php
                        $rooms = mysqli_query($conn, "SELECT room_name, capacity FROM rooms ORDER BY room_name");
                        while ($r = mysqli_fetch_assoc($rooms)) {
                            $rn = e($r['room_name']);
                            $cap = (int)($r['capacity'] ?? 0);
                            $label = $rn . ($cap > 0 ? " - سعة $cap" : " - السعة غير محددة");
                            echo "<option value='{$rn}' data-capacity='{$cap}'>{$label}</option>";
                        }
                        ?>
                    </select>
                    <p id="room_error" style="color:red; display:none; font-size:0.8rem; margin-top:5px; font-weight:bold;">⚠️ القاعة محجوزة بالفعل!</p>
                </div>

                <div class="modal-field" id="sharedLectureBox">
                    <label>المحاضرة مشتركة مع:</label>
                    <div class="hint">اختار أكتر من قسم/فرقة لو نفس المحاضرة يحضرها أكثر من دفعة. القسم الحالي بيتحدد تلقائيًا.</div>
                    <div class="shared-grid">
                        <?php foreach ($target_options as $opt):
                            $isCurrentTarget = ($opt['dept'] === $selected_dep && (string)$opt['lvl'] === (string)$selected_lvl);
                            $value = e($opt['dept'] . '|' . $opt['lvl']);
                        ?>
                            <label class="shared-check">
                                <input type="checkbox" class="target-group-check" value="<?= $value ?>" <?= $isCurrentTarget ? 'checked disabled' : '' ?>>
                                <span><?= e($opt['label']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="display:flex; gap:12px; margin-top:20px;">
                    <button type="button" onclick="save()" id="saveBtn" class="btn" style="flex:2; height:45px;">حفظ وتحديث</button>
                    <button type="button" onclick="deleteCurrentBooking()" id="deleteBookingBtn" class="btn" style="flex:1; height:45px; background:#b42318; display:none;">حذف</button>
                    <button type="button" onclick="closeModal()" class="btn btn-secondary" style="flex:1; height:45px;">إلغاء</button>
                </div>

                <button type="button" id="convertLectureBtn" onclick="setAsLecture()" class="btn" style="width:100%; margin-top:10px; background:#1b4332; display:none;">تحويل الفترة لمحاضرة (دمج)</button>
            </form>
        </div>
    </div>

    <script>
        // الدوال كما كانت تماماً في الكود الأصلي
        const assignments = <?php
                            $as = mysqli_query($conn, "SELECT sa.subject_id, u.id, u.name, u.title FROM subject_assignments sa JOIN users u ON sa.user_id = u.id");
                            $all = [];
                            while ($r = mysqli_fetch_assoc($as)) $all[] = $r;
                            echo json_encode($all);
                            ?>;
        const bookings = <?php echo json_encode($all_bookings); ?>;
        const currentRenderSections = <?= (int)$render_sections ?>;
        const currentBatchStudents = <?= (int)$current_batch_students ?>;
        let forceLectureMode = false;

        function toggleBookingModeBox() {
            const mode = document.getElementById('ins_booking_mode');
            const box = document.getElementById('section_number_box');
            if (!mode || !box) return;
            box.style.display = mode.value === 'section' ? 'block' : 'none';
        }

        function openEditor(day, slot, part, timetableId = 0) {
            forceLectureMode = false;
            document.getElementById('ins_day').value = day;
            document.getElementById('ins_slot').value = slot;
            document.getElementById('ins_partition').value = part;
            document.getElementById('ins_timetable_id').value = timetableId || 0;

            const deleteBtn = document.getElementById('deleteBookingBtn');
            if (deleteBtn) {
                deleteBtn.style.display = (parseInt(timetableId || 0) > 0) ? 'block' : 'none';
            }
            const modeSelect = document.getElementById('ins_booking_mode');
            const sectionSelect = document.getElementById('ins_section_no');

            if (modeSelect && sectionSelect) {
                if (part === 'full') {
                    modeSelect.value = 'lecture';
                    sectionSelect.value = '1';
                } else {
                    modeSelect.value = 'section';
                    sectionSelect.value = part;
                }
                toggleBookingModeBox();
            }
            document.getElementById('slot_info').innerText = day + " | " + slot;

            const lectureBtn = document.getElementById('convertLectureBtn');
            lectureBtn.style.display = (currentRenderSections > 1) ? 'block' : ((part !== 'full') ? 'block' : 'none');

            const roomSelect = document.getElementById('ins_room');
            const busyData = bookings[day]?.[slot] || {};

            Array.from(roomSelect.options).forEach(opt => {
                if (busyData[opt.value]) {
                    opt.classList.add('locked-room');
                    opt.dataset.locked = "true";
                    const sharedText = busyData[opt.value].shared_groups ? busyData[opt.value].shared_groups : `${busyData[opt.value].dept} L${busyData[opt.value].lvl}`;
                    opt.text = `${opt.value} (❌ ${sharedText} - ${busyData[opt.value].subject_name})`;
                    opt.style.color = 'red';
                } else {
                    opt.classList.remove('locked-room');
                    opt.dataset.locked = "false";
                    opt.text = opt.value;
                    opt.style.color = 'black';
                }
            });

            validateRoom();
            document.getElementById('editorModal').style.display = 'block';
        }

        function setAsLecture() {
            if (confirm("سيتم دمج الصفوف وتحويل الفترة لمحاضرة عامة. هل أنت متأكد؟")) {
                forceLectureMode = true;
                document.getElementById('ins_partition').value = 'full';

                const modeSelect = document.getElementById('ins_booking_mode');
                const sectionSelect = document.getElementById('ins_section_no');

                if (modeSelect) modeSelect.value = 'lecture';
                if (sectionSelect) sectionSelect.value = '1';

                toggleBookingModeBox();
                save();
            }
        }

        function validateRoom() {
            const roomSelect = document.getElementById('ins_room');
            const selectedOpt = roomSelect.options[roomSelect.selectedIndex];
            document.getElementById('room_error').style.display = (selectedOpt.dataset.locked === "true") ? "block" : "none";
        }

        function updateStaff() {
            const sid = document.getElementById('ins_sub').value;
            const dSel = document.getElementById('ins_doc');
            const aSel = document.getElementById('ins_ast');
            dSel.innerHTML = '<option value="">لا يوجد</option>';
            aSel.innerHTML = '<option value="">لا يوجد</option>';
            assignments.filter(x => x.subject_id == sid).forEach(x => {
                const op = `<option value="${x.id}">${x.name}</option>`;
                if (x.title == 'دكتور') dSel.innerHTML += op;
                else aSel.innerHTML += op;
            });
        }


        function getSelectedRoomCapacity() {
            const roomSelect = document.getElementById('ins_room');
            if (!roomSelect || !roomSelect.options.length) return 0;
            const opt = roomSelect.options[roomSelect.selectedIndex];
            return parseInt(opt.getAttribute('data-capacity') || '0') || 0;
        }

        function getCurrentRequiredStudents() {
            const modeSelect = document.getElementById('ins_booking_mode');
            let mode = modeSelect ? modeSelect.value : 'lecture';

            if (currentRenderSections > 1 && mode === 'section') {
                return Math.ceil((currentBatchStudents || 0) / currentRenderSections);
            }

            return currentBatchStudents || 0;
        }

        function updateCapacityPreview() {
            const required = getCurrentRequiredStudents();
            const capacity = getSelectedRoomCapacity();

            const requiredView = document.getElementById('required_students_view');
            const capacityView = document.getElementById('room_capacity_view');
            const warning = document.getElementById('capacity_warning');

            if (requiredView) requiredView.textContent = required > 0 ? required : 'غير محدد';
            if (capacityView) capacityView.textContent = capacity > 0 ? capacity : 'غير محددة';

            if (warning) {
                if (required > 0 && capacity > 0 && required > capacity) {
                    warning.style.display = 'block';
                    warning.innerHTML = '⚠️ العدد المطلوب أكبر من سعة القاعة. الحفظ هيترفض وهيظهرلك مقترحات.';
                } else if (capacity <= 0) {
                    warning.style.display = 'block';
                    warning.innerHTML = '⚠️ سعة القاعة غير محددة. ظبطها من صفحة الأعداد والسعات.';
                } else if (required <= 0) {
                    warning.style.display = 'block';
                    warning.innerHTML = '⚠️ عدد الدفعة غير محدد. ظبطه من صفحة الأعداد والسعات.';
                } else {
                    warning.style.display = 'none';
                    warning.innerHTML = '';
                }
            }
        }

        function collectTargetGroups() {
            const groups = [];
            document.querySelectorAll('.target-group-check').forEach(ch => {
                if (ch.checked || ch.disabled) {
                    const parts = ch.value.split('|');
                    if (parts.length === 2) groups.push({ dept: parts[0], lvl: parts[1] });
                }
            });
            return groups;
        }

        function save(forceReplace = false, forceStaffReplace = false) {
            let bookingMode = 'lecture';
            let sectionNo = '';
            let selectedPartition = 'full';

            const modeSelect = document.getElementById('ins_booking_mode');
            const sectionSelect = document.getElementById('ins_section_no');

            if (currentRenderSections > 1 && modeSelect) {
                bookingMode = modeSelect.value;

                if (bookingMode === 'section') {
                    sectionNo = sectionSelect ? sectionSelect.value : '1';
                    selectedPartition = sectionNo;
                } else {
                    sectionNo = '';
                    selectedPartition = 'full';
                }
            } else {
                bookingMode = 'lecture';
                selectedPartition = 'full';
            }

            document.getElementById('ins_partition').value = selectedPartition;

            const payload = {
                day: document.getElementById('ins_day').value,
                slot: document.getElementById('ins_slot').value,
                partition: selectedPartition,
                booking_mode: bookingMode,
                section_no: sectionNo,
                subject_id: document.getElementById('ins_sub').value,
                doctor_id: document.getElementById('ins_doc').value,
                assistant_id: document.getElementById('ins_ast').value,
                room: document.getElementById('ins_room').value,
                dept: '<?= $selected_dep ?>',
                lvl: '<?= $selected_lvl ?>',
                force_replace: forceReplace,
                force_staff_replace: forceStaffReplace,
                target_groups: collectTargetGroups()
            };

            if (!payload.subject_id) {
                alert("اختر المادة أولاً");
                return;
            }

            fetch('save_timetable.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(async response => {
                    const text = await response.text();
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error(text || "Invalid JSON response");
                    }
                })
                .then(res => {
                    if (res.capacity_error) {
                        alert(res.error || "عدد الطلاب أكبر من سعة القاعة");
                        return;
                    }

                    if (res.room_exists) {
                        if (confirm(res.message || "⚠️ هذه القاعة محجوزة بالفعل.\n\nهل تريد استبدال الحجز القديم؟")) {
                            save(true, forceStaffReplace);
                        }
                        return;
                    }

                    if (res.staff_exists) {
                        if (confirm(res.message || "⚠️ الدكتور أو المعيد لديه حجز بالفعل في نفس الموعد.\n\nهل تريد استبدال التكليف القديم؟")) {
                            save(forceReplace, true);
                        }
                        return;
                    }

                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.error || "حدث خطأ أثناء الحفظ");
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("حدث خطأ أثناء الحفظ:\n" + (err.message || err));
                });
        }


        function deleteCurrentBooking() {
            const timetableId = parseInt(document.getElementById('ins_timetable_id').value || '0');

            if (!timetableId) {
                alert("لا يوجد حجز محدد للحذف");
                return;
            }

            if (!confirm("هل أنت متأكد أنك تريد حذف هذا الحجز؟")) {
                return;
            }

            fetch('delete_timetable_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ timetable_id: timetableId })
                })
                .then(async response => {
                    const text = await response.text();
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error(text || "Invalid JSON response");
                    }
                })
                .then(res => {
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.error || "حدث خطأ أثناء الحذف");
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("حدث خطأ أثناء الحذف:\n" + (err.message || err));
                });
        }

        function closeModal() {
            document.getElementById('editorModal').style.display = 'none';
        }
        window.onclick = function(event) {
            if (event.target == document.getElementById('editorModal')) closeModal();
        }

        function updateLevels() {
            const dept = document.getElementById('deptSelect').value;
            const levelSelect = document.getElementById('levelSelect');
            const currentLevel = "<?= $selected_lvl ?>";
            levelSelect.innerHTML = '';
            let levels = [];
            if (dept === 'basic_science') levels = [{
                val: '0',
                text: 'الفرقة الإعدادية'
            }];
            else if (dept === 'communications' || dept === 'computers') levels = [{
                val: '3',
                text: 'الفرقة الثالثة'
            }, {
                val: '4',
                text: 'الفرقة الرابعة'
            }];
            else if (dept === 'electronics') levels = [{
                val: '1',
                text: 'الفرقة الأولى'
            }, {
                val: '2',
                text: 'الفرقة الثانية'
            }];
            else levels = [{
                val: '1',
                text: 'الفرقة الأولى'
            }, {
                val: '2',
                text: 'الفرقة الثانية'
            }, {
                val: '3',
                text: 'الفرقة الثالثة'
            }, {
                val: '4',
                text: 'الفرقة الرابعة'
            }];

            levels.forEach(l => {
                let option = new Option(l.text, l.val);
                if (l.val === currentLevel) option.selected = true;
                levelSelect.appendChild(option);
            });
        }
        window.onload = updateLevels;
    </script>


</body>

</html>
