<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

require_admin();

function post($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

// 1) إعداد الفرقة: اختياري، لو العدد 0 أو فاضي لا يتم إنشاء سكاشن
if (isset($_POST['save_sections'])) {
    $dep = post('section_department');
    $lvl = (int)post('section_level');
    $count = (int)post('sections_count', 0);

    if ($dep && $lvl > 0) {
        db_prepare("DELETE FROM academic_sections WHERE department = ? AND level = ?", "si", [$dep, $lvl]);

        if ($count > 0) {
            for ($i = 1; $i <= $count; $i++) {
                $sectionName = "Sec" . $i;
                db_prepare(
                    "INSERT INTO academic_sections (department, level, section_no, section_name) VALUES (?, ?, ?, ?)",
                    "siis",
                    [$dep, $lvl, $i, $sectionName]
                );
            }
            set_flash('success', 'تم حفظ تقسيم السكاشن بنجاح');
        } else {
            set_flash('success', 'تم حفظ الفرقة بدون تقسيم سكاشن');
        }
    }
}

// 2) إضافة مادة جديدة
if (isset($_POST['add_subject'])) {
    $name = post('subject_name');
    $dep = post('department');
    $lvl = post('level');
    $subjectType = post('subject_type', 'lecture');
    $lectureHours = (int)post('lecture_hours', 2);
    $sectionHours = (int)post('section_hours', 2);
    $color = post('color', '#d8f3dc');

    db_prepare(
        "INSERT INTO subjects (subject_name, department, level, subject_type, lecture_hours, section_hours, color) VALUES (?, ?, ?, ?, ?, ?, ?)",
        "ssssiis",
        [$name, $dep, $lvl, $subjectType, $lectureHours, $sectionHours, $color]
    );
    set_flash('success', 'تم إضافة المادة بنجاح');
}

// 3) ربط شخص بمادة
if (isset($_POST['assign_person'])) {
    $user_id = (int)post('user_id');
    $subject_id = (int)post('subject_id');
    $title = post('user_title');
    $assignmentRole = post('assignment_role', 'doctor');
    $sectionNoRaw = post('section_no', '');
    $sectionNo = ($sectionNoRaw === '' || $assignmentRole === 'doctor') ? null : (int)$sectionNoRaw;

    db_prepare("UPDATE users SET title = ? WHERE id = ?", "si", [$title, $user_id]);

    if ($sectionNo === null) {
        db_prepare(
            "INSERT INTO subject_assignments (user_id, subject_id, assignment_role, section_no) VALUES (?, ?, ?, NULL)",
            "iis",
            [$user_id, $subject_id, $assignmentRole]
        );
    } else {
        db_prepare(
            "INSERT INTO subject_assignments (user_id, subject_id, assignment_role, section_no) VALUES (?, ?, ?, ?)",
            "iisi",
            [$user_id, $subject_id, $assignmentRole, $sectionNo]
        );
    }

    set_flash('success', 'تم تسجيل التكليف بنجاح');
}

// 4) حذف تكليف دكتور / معيد من مادة
if (isset($_POST['delete_assignment'])) {
    $assignmentId = (int)post('assignment_id');

    if ($assignmentId > 0) {
        db_prepare("DELETE FROM subject_assignments WHERE id = ?", "i", [$assignmentId]);
        set_flash('success', 'تم حذف التكليف بنجاح');
    } else {
        set_flash('error', 'لم يتم تحديد التكليف المطلوب حذفه');
    }
}

$departments = [
    'basic_science' => 'العلوم الأساسية (إعدادي)',
    'civil' => 'هندسة مدنية',
    'architecture' => 'هندسة معمارية',
    'electronics' => 'إلكترونيات',
    'communications' => 'اتصالات',
    'computers' => 'حاسبات'
];

$levels = [1 => 'الأولى / إعدادي', 2 => 'الثانية', 3 => 'الثالثة', 4 => 'الرابعة'];

$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY department, level, subject_name");
$users = mysqli_query($conn, "SELECT id, name, title FROM users WHERE role IN ('user', 'admin') ORDER BY name ASC");
$sections = mysqli_query($conn, "SELECT * FROM academic_sections ORDER BY department, level, section_no");
$assignments = mysqli_query($conn, "
    SELECT sa.id, sa.assignment_role, sa.section_no, u.name as person_name, u.title, s.subject_name, s.department, s.level, s.subject_type
    FROM subject_assignments sa
    JOIN users u ON sa.user_id = u.id
    JOIN subjects s ON sa.subject_id = s.id
    ORDER BY s.department, s.level, s.subject_name, sa.section_no, u.title DESC
");


// 4) تقرير الساعات الفعلية من الجدول الدراسي
$workload = mysqli_query($conn, "
    SELECT * FROM (
        SELECT
            u.id,
            u.name,
            COALESCE(NULLIF(u.title, ''), 'غير محدد') AS title,
            SUM(CASE WHEN t.doctor_id = u.id THEN COALESCE(s.lecture_hours, 0) ELSE 0 END) AS lecture_hours_total,
            SUM(CASE WHEN t.assistant_id = u.id THEN COALESCE(s.section_hours, 0) ELSE 0 END) AS section_hours_total,
            COUNT(CASE WHEN t.doctor_id = u.id THEN 1 END) AS lecture_count,
            COUNT(CASE WHEN t.assistant_id = u.id THEN 1 END) AS section_count
        FROM users u
        LEFT JOIN timetable t ON (t.doctor_id = u.id OR t.assistant_id = u.id)
        LEFT JOIN subjects s ON s.id = t.subject_id
        WHERE u.role IN ('user', 'admin')
        GROUP BY u.id, u.name, u.title
    ) AS workload_summary
    WHERE lecture_hours_total > 0 OR section_hours_total > 0
    ORDER BY (lecture_hours_total + section_hours_total) DESC, name ASC
");

$missingDoctors = mysqli_query($conn, "
    SELECT s.id, s.subject_name, s.department, s.level
    FROM subjects s
    WHERE NOT EXISTS (
        SELECT 1 FROM subject_assignments sa
        WHERE sa.subject_id = s.id AND sa.assignment_role = 'doctor'
    )
    ORDER BY s.department, s.level, s.subject_name
");

$missingAssistants = mysqli_query($conn, "
    SELECT s.id, s.subject_name, s.department, s.level
    FROM subjects s
    WHERE NOT EXISTS (
        SELECT 1 FROM subject_assignments sa
        WHERE sa.subject_id = s.id AND sa.assignment_role = 'assistant'
    )
    ORDER BY s.department, s.level, s.subject_name
");


// 5) إحصائيات عامة للوحة التحكم
function scalar_count($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    if (!$result) return 0;
    $row = mysqli_fetch_row($result);
    return (int)($row[0] ?? 0);
}

$totalSubjects = scalar_count($conn, "SELECT COUNT(*) FROM subjects");
$totalDoctorsAssigned = scalar_count($conn, "SELECT COUNT(DISTINCT user_id) FROM subject_assignments WHERE assignment_role = 'doctor'");
$totalAssistantsAssigned = scalar_count($conn, "SELECT COUNT(DISTINCT user_id) FROM subject_assignments WHERE assignment_role = 'assistant'");
$totalRooms = scalar_count($conn, "SELECT COUNT(*) FROM rooms");
$totalLectureBookings = scalar_count($conn, "SELECT COUNT(*) FROM timetable WHERE cell_partition = 'full'");
$totalSectionBookings = scalar_count($conn, "SELECT COUNT(*) FROM timetable WHERE cell_partition <> 'full'");
$totalMissingDoctors = scalar_count($conn, "
    SELECT COUNT(*)
    FROM subjects s
    WHERE NOT EXISTS (
        SELECT 1 FROM subject_assignments sa
        WHERE sa.subject_id = s.id AND sa.assignment_role = 'doctor'
    )
");
$totalMissingAssistants = scalar_count($conn, "
    SELECT COUNT(*)
    FROM subjects s
    WHERE NOT EXISTS (
        SELECT 1 FROM subject_assignments sa
        WHERE sa.subject_id = s.id AND sa.assignment_role = 'assistant'
    )
");
$totalMissingItems = $totalMissingDoctors + $totalMissingAssistants;
$totalBookings = $totalLectureBookings + $totalSectionBookings;

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المواد والتكليفات</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/offline-icons.css">
    <style>
        .management-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 20px; }
        .card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border: 1px solid #eee; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background: white; }
        th, td { border: 1px solid #eee; padding: 12px; text-align: right; }
        th { background-color: #2d6a4f; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; }
        select, input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-family: inherit; box-sizing: border-box; }
        .btn { background-color: #2d6a4f; color: white; border: none; cursor: pointer; padding: 12px 20px; border-radius: 6px; width: 100%; font-size: 16px; transition: 0.3s; }
                .btn:hover { background-color: #1b4332; transform: translateY(-2px); }
        .btn-small { width:auto; padding:7px 12px; font-size:13px; border-radius:6px; }
        .btn-danger { background:#dc3545; }
        .btn-danger:hover { background:#842029; }
        .actions-cell { white-space:nowrap; text-align:center; }

        .hint { color:#777; font-size:13px; margin-top:-8px; margin-bottom:12px; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; display:inline-block; }
        .badge-doc { background: #e7f5ff; color: #007bff; border: 1px solid #b3d7ff; }
        .badge-ta { background: #fff4e6; color: #fd7e14; border: 1px solid #ffe8cc; }
        .badge-sec { background: #f3f0ff; color: #6741d9; border: 1px solid #d0bfff; }
        .section-list { display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
        .section-chip { background:#edf7f1; border:1px solid #b7e4c7; color:#1b4332; padding:7px 10px; border-radius:8px; font-weight:bold; }

        .workload-high { background:#ffe3e3 !important; color:#842029; font-weight:bold; }
        .workload-medium { background:#fff4e6 !important; color:#7a4b00; font-weight:bold; }
        .workload-good { background:#eafaf1 !important; color:#155724; font-weight:bold; }
        .mini-grid { display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-top:20px; }
        .missing-list { max-height:260px; overflow:auto; border:1px solid #eee; border-radius:8px; padding:10px; background:#fafafa; }
        .missing-item { padding:8px 10px; border-bottom:1px solid #eee; font-size:14px; }
        .missing-item:last-child { border-bottom:none; }
        .stats-grid { display:grid; grid-template-columns: repeat(4, 1fr); gap:16px; margin: 20px 0 30px; }
        .stat-card { background:linear-gradient(135deg,#ffffff,#f6fbf8); border:1px solid #e6f2eb; border-radius:14px; padding:18px; box-shadow:0 4px 14px rgba(0,0,0,0.06); position:relative; overflow:hidden; }
        .stat-card::before { content:""; position:absolute; inset-inline-start:0; top:0; width:5px; height:100%; background:#2d6a4f; }
        .stat-icon { font-size:26px; margin-bottom:8px; }
        .stat-label { color:#666; font-size:14px; margin-bottom:6px; }
        .stat-value { color:#1b4332; font-size:30px; font-weight:800; line-height:1; }
        .stat-danger::before { background:#dc3545; }
        .stat-danger .stat-value { color:#842029; }
        .stat-warning::before { background:#fd7e14; }
        .stat-warning .stat-value { color:#7a4b00; }
        .stat-blue::before { background:#0d6efd; }
        .stat-blue .stat-value { color:#084298; }
        @media (max-width: 1100px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .stats-grid { grid-template-columns: 1fr; } }
        @media (max-width: 900px) { .mini-grid { grid-template-columns:1fr; } }
        @media (max-width: 1100px) { .management-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include "views/layouts/navbar.php"; ?>

<main class="container">
    <header style="margin-bottom: 30px;">
        <h1>إدارة المواد والتكليفات</h1>
        <p style="color: #666;">ابدأ بإضافة المواد والتكليفات. تقسيم الفرقة إلى سكاشن اختياري.</p>
    </header>

    <?php if (function_exists('flash')) { echo flash(); } ?>
    
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <div class="stat-label">إجمالي المواد</div>
            <div class="stat-value"><?= (int)$totalSubjects ?></div>
        </div>
        <div class="stat-card stat-blue">
            <div class="stat-icon">👨‍🏫</div>
            <div class="stat-label">دكاترة مكلفين</div>
            <div class="stat-value"><?= (int)$totalDoctorsAssigned ?></div>
        </div>
        <div class="stat-card stat-blue">
            <div class="stat-icon">👨‍💼</div>
            <div class="stat-label">معيدين مكلفين</div>
            <div class="stat-value"><?= (int)$totalAssistantsAssigned ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🏫</div>
            <div class="stat-label">عدد القاعات</div>
            <div class="stat-value"><?= (int)$totalRooms ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-label">محاضرات في الجدول</div>
            <div class="stat-value"><?= (int)$totalLectureBookings ?></div>
        </div>
        <div class="stat-card stat-warning">
            <div class="stat-icon">🧪</div>
            <div class="stat-label">سكاشن / معامل في الجدول</div>
            <div class="stat-value"><?= (int)$totalSectionBookings ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🗓️</div>
            <div class="stat-label">إجمالي الحجوزات</div>
            <div class="stat-value"><?= (int)$totalBookings ?></div>
        </div>
        <div class="stat-card stat-danger">
            <div class="stat-icon">⚠️</div>
            <div class="stat-label">نواقص دكتور / معيد</div>
            <div class="stat-value"><?= (int)$totalMissingItems ?></div>
        </div>
    </section>

    <div class="management-grid">
        <section class="card">
            <h2 style="color: #2d6a4f; margin-bottom: 20px;">1. إعداد الفرقة / السكاشن</h2>
            <form method="POST">
                <div class="form-group">
                    <label>القسم</label>
                    <select name="section_department" required>
                        <?php foreach($departments as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>الفرقة</label>
                    <select name="section_level" required>
                        <?php foreach($levels as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>عدد السكاشن</label>
                    <input type="number" name="sections_count" min="0" value="0" required>
                    <div class="hint">اكتب 0 لو الفرقة مش متقسمة سكاشن.</div>
                </div>
                <button type="submit" name="save_sections" class="btn">حفظ إعداد الفرقة</button>
            </form>
        </section>

        <section class="card">
            <h2 style="color: #2d6a4f; margin-bottom: 20px;">2. إضافة مادة جديدة</h2>
            <form method="POST">
                <div class="form-group">
                    <label>اسم المادة</label>
                    <input type="text" name="subject_name" required placeholder="مثال: فيزياء (1)">
                </div>
                <div class="form-group">
                    <label>القسم</label>
                    <select name="department" required>
                        <?php foreach($departments as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>الفرقة</label>
                    <select name="level" required>
                        <?php foreach($levels as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>نوع المادة الأساسي</label>
                    <select name="subject_type" required>
                        <option value="lecture">محاضرة</option>
                        <option value="section">سكشن</option>
                        <option value="lab">معمل</option>
                        <option value="project">مشروع</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>عدد ساعات المحاضرة</label>
                    <input type="number" name="lecture_hours" min="1" max="6" value="2">
                </div>
                <div class="form-group">
                    <label>عدد ساعات السكشن / المعمل</label>
                    <input type="number" name="section_hours" min="1" max="6" value="2">
                </div>
                <div class="form-group">
                    <label>لون المادة في الجدول</label>
                    <input type="color" name="color" value="#d8f3dc">
                </div>
                <button type="submit" name="add_subject" class="btn">حفظ المادة</button>
            </form>
        </section>

        <section class="card">
            <h2 style="color: #2d6a4f; margin-bottom: 20px;">3. تكليف دكتور / معيد</h2>
            <form method="POST">
                <div class="form-group">
                    <label>اختر الاسم</label>
                    <select name="user_id" required>
                        <?php mysqli_data_seek($users, 0); while($u = mysqli_fetch_assoc($users)): ?>
                            <option value="<?= e($u['id']) ?>"><?= e($u['name']) ?> (<?= e($u['title'] ?? '') ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>الرتبة</label>
                    <select name="user_title" required>
                        <option value="دكتور">دكتور (د/)</option>
                        <option value="معيد">معيد (م/)</option>
                        <option value="مدرس مساعد">مدرس مساعد (م.م/)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>اختر المادة</label>
                    <select name="subject_id" required>
                        <?php mysqli_data_seek($subjects, 0); while($sub = mysqli_fetch_assoc($subjects)): ?>
                            <option value="<?= e($sub['id']) ?>">
                                <?= e($sub['subject_name']) ?> - <?= e($departments[$sub['department']] ?? strtoupper($sub['department'])) ?> - <?= e($levels[(int)$sub['level']] ?? $sub['level']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>نوع التكليف</label>
                    <select name="assignment_role" id="assignment_role" required onchange="toggleSectionBox()">
                        <option value="doctor">محاضرة / دكتور</option>
                        <option value="assistant">سكشن أو معمل / معيد</option>
                    </select>
                </div>
                <div class="form-group" id="section_box" style="display:none;">
                    <label>رقم السيكشن</label>
                    <input type="number" name="section_no" min="1" placeholder="مثال: 1">
                    <div class="hint">سيبها فاضية لو التكليف للسكاشن كلها.</div>
                </div>
                <button type="submit" name="assign_person" class="btn">تسجيل التكليف</button>
            </form>
        </section>
    </div>

    <section class="card" style="margin-top: 30px;">
        <h2 style="margin-bottom: 20px;">السكاشن المسجلة</h2>
        <div class="section-list">
            <?php if (mysqli_num_rows($sections) > 0): ?>
                <?php while($sec = mysqli_fetch_assoc($sections)): ?>
                    <span class="section-chip">
                        <?= e($departments[$sec['department']] ?? $sec['department']) ?> - <?= e($levels[(int)$sec['level']] ?? $sec['level']) ?> - <?= e($sec['section_name']) ?>
                    </span>
                <?php endwhile; ?>
            <?php else: ?>
                <span style="color:#999;">لا توجد سكاشن مسجلة. هذا طبيعي لو الفرقة بدون تقسيم.</span>
            <?php endif; ?>
        </div>
    </section>

    <section class="card" style="margin-top: 30px;">
        <h2 style="margin-bottom: 20px;">قائمة التكليفات المعتمدة</h2>
        <table>
            <thead>
                <tr>
                    <th>الرتبة</th>
                    <th>الاسم</th>
                    <th>المادة</th>
                    <th>نوع التكليف</th>
                    <th>السيكشن</th>
                    <th>القسم</th>
                    <th>الفرقة</th>
                    <th>حذف</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($assignments) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($assignments)): 
                        $badgeClass = ($row['assignment_role'] == 'doctor') ? 'badge-doc' : 'badge-ta';
                        $roleText = ($row['assignment_role'] == 'doctor') ? 'محاضرة' : 'سكشن / معمل';
                    ?>
                    <tr>
                        <td><span class="badge <?= $badgeClass ?>"><?= e($row['title']) ?></span></td>
                        <td><strong><?= e($row['person_name']) ?></strong></td>
                        <td><?= e($row['subject_name']) ?></td>
                        <td><?= e($roleText) ?></td>
                        <td><?= $row['section_no'] ? '<span class="badge badge-sec">Sec'.e($row['section_no']).'</span>' : 'كل الدفعة / عام' ?></td>
                        <td><?= e($departments[$row['department']] ?? strtoupper($row['department'])) ?></td>
                        <td><?= e($levels[(int)$row['level']] ?? $row['level']) ?></td>
                        <td class="actions-cell">
                            <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا التكليف؟');" style="margin:0;">
                                <input type="hidden" name="assignment_id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" name="delete_assignment" class="btn btn-danger btn-small">حذف</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 30px; color: #999;">لم يتم إضافة أي تكليفات حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>


    <section class="card" style="margin-top: 30px;">
        <h2 style="margin-bottom: 10px;">تقرير ساعات الدكاترة والمعيدين</h2>
        <p style="color:#666; margin-top:0;">الحساب يتم تلقائيًا من الجدول الدراسي الفعلي، وليس من التكليفات فقط.</p>
        <table>
            <thead>
                <tr>
                    <th>الرتبة</th>
                    <th>الاسم</th>
                    <th>عدد المحاضرات</th>
                    <th>ساعات المحاضرات</th>
                    <th>عدد السكاشن / المعامل</th>
                    <th>ساعات السكاشن / المعامل</th>
                    <th>الإجمالي</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($workload && mysqli_num_rows($workload) > 0): ?>
                    <?php while($w = mysqli_fetch_assoc($workload)):
                        $lectureHours = (int)$w['lecture_hours_total'];
                        $sectionHours = (int)$w['section_hours_total'];
                        $totalHours = $lectureHours + $sectionHours;
                        if ($totalHours >= 12) {
                            $statusClass = 'workload-high';
                            $statusText = 'ضغط عالي';
                        } elseif ($totalHours >= 8) {
                            $statusClass = 'workload-medium';
                            $statusText = 'متوسط';
                        } else {
                            $statusClass = 'workload-good';
                            $statusText = 'مناسب';
                        }
                    ?>
                    <tr>
                        <td><?= e($w['title']) ?></td>
                        <td><strong><?= e($w['name']) ?></strong></td>
                        <td><?= (int)$w['lecture_count'] ?></td>
                        <td><?= $lectureHours ?></td>
                        <td><?= (int)$w['section_count'] ?></td>
                        <td><?= $sectionHours ?></td>
                        <td><strong><?= $totalHours ?></strong></td>
                        <td class="<?= $statusClass ?>"><?= $statusText ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:25px; color:#999;">لا توجد ساعات مسجلة في الجدول حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="mini-grid">
            <div>
                <h3 style="color:#842029;">مواد بدون دكتور</h3>
                <div class="missing-list">
                    <?php if ($missingDoctors && mysqli_num_rows($missingDoctors) > 0): ?>
                        <?php while($m = mysqli_fetch_assoc($missingDoctors)): ?>
                            <div class="missing-item">
                                <strong><?= e($m['subject_name']) ?></strong><br>
                                <small><?= e($departments[$m['department']] ?? $m['department']) ?> - <?= e($levels[(int)$m['level']] ?? $m['level']) ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="missing-item" style="color:#155724;">كل المواد لها دكتور.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h3 style="color:#7a4b00;">مواد بدون معيد</h3>
                <div class="missing-list">
                    <?php if ($missingAssistants && mysqli_num_rows($missingAssistants) > 0): ?>
                        <?php while($m = mysqli_fetch_assoc($missingAssistants)): ?>
                            <div class="missing-item">
                                <strong><?= e($m['subject_name']) ?></strong><br>
                                <small><?= e($departments[$m['department']] ?? $m['department']) ?> - <?= e($levels[(int)$m['level']] ?? $m['level']) ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="missing-item" style="color:#155724;">كل المواد لها معيد.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

</main>

<script>
function toggleSectionBox() {
    const role = document.getElementById('assignment_role').value;
    document.getElementById('section_box').style.display = role === 'assistant' ? 'block' : 'none';
}
toggleSectionBox();
</script>

</body>
</html>
