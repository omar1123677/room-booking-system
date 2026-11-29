<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';

mysqli_report(MYSQLI_REPORT_OFF);

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function has_column($conn, $table, $column) {
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && mysqli_num_rows($res) > 0;
}

/*
|--------------------------------------------------------------------------
| تجهيز الجداول والأعمدة المطلوبة
|--------------------------------------------------------------------------
*/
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

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_name VARCHAR(150) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

if (!has_column($conn, 'rooms', 'capacity')) {
    mysqli_query($conn, "ALTER TABLE rooms ADD COLUMN capacity INT NOT NULL DEFAULT 0");
}

if (!has_column($conn, 'rooms', 'room_type')) {
    mysqli_query($conn, "ALTER TABLE rooms ADD COLUMN room_type VARCHAR(50) NOT NULL DEFAULT 'room'");
}

if (!has_column($conn, 'rooms', 'is_active')) {
    mysqli_query($conn, "ALTER TABLE rooms ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
}

$departments = [
    'basic_science' => 'إعدادي',
    'civil' => 'مدني',
    'architecture' => 'عمارة',
    'electronics' => 'إلكترونيات',
    'communications' => 'اتصالات',
    'computers' => 'حاسبات',
];

$levelsByDept = [
    'basic_science' => ['0'],
    'civil' => ['1','2','3','4'],
    'architecture' => ['1','2','3','4'],
    'electronics' => ['1','2'],
    'communications' => ['3','4'],
    'computers' => ['3','4'],
];

$typeLabels = [
    'room' => 'قاعة',
    'hall' => 'مدرج',
    'lab' => 'معمل',
    'workshop' => 'ورشة',
    'other' => 'مكان آخر',
];

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'save_all';

    /*
    |--------------------------------------------------------------------------
    | إضافة مكان جديد
    |--------------------------------------------------------------------------
    */
    if ($formAction === 'add_room') {
        $roomName = trim((string)($_POST['new_room_name'] ?? ''));
        $roomCapacity = max(0, (int)($_POST['new_room_capacity'] ?? 0));
        $roomType = trim((string)($_POST['new_room_type'] ?? 'room'));

        if (!isset($typeLabels[$roomType])) {
            $roomType = 'room';
        }

        if ($roomName === '') {
            $error = 'اكتب اسم المكان أولاً.';
        } elseif ($roomCapacity <= 0) {
            $error = 'اكتب سعة المكان بشكل صحيح.';
        } else {
            $safeName = mysqli_real_escape_string($conn, $roomName);
            $safeType = mysqli_real_escape_string($conn, $roomType);

            $exists = mysqli_query($conn, "SELECT id FROM rooms WHERE room_name='$safeName' LIMIT 1");
            if ($exists && mysqli_num_rows($exists) > 0) {
                $error = 'المكان موجود بالفعل. عدّل سعته من الجدول بالأسفل.';
            } else {
                $ok = mysqli_query($conn, "
                    INSERT INTO rooms (room_name, capacity, room_type, is_active)
                    VALUES ('$safeName', $roomCapacity, '$safeType', 1)
                ");

                if ($ok) {
                    $message = 'تم إضافة المكان بنجاح.';
                } else {
                    $error = 'فشل إضافة المكان: ' . mysqli_error($conn);
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | حفظ أعداد الدفعات وسعات الأماكن
    |--------------------------------------------------------------------------
    */
    if ($formAction === 'save_all') {
        if (isset($_POST['batch_students']) && is_array($_POST['batch_students'])) {
            foreach ($_POST['batch_students'] as $key => $val) {
                $parts = explode('|', $key);
                if (count($parts) !== 2) continue;

                $dep = mysqli_real_escape_string($conn, $parts[0]);
                $lvl = mysqli_real_escape_string($conn, $parts[1]);
                $total = max(0, (int)$val);

                mysqli_query($conn, "
                    INSERT INTO batch_students (department, level, total_students)
                    VALUES ('$dep', '$lvl', $total)
                    ON DUPLICATE KEY UPDATE total_students = VALUES(total_students)
                ");
            }
        }

        if (isset($_POST['room_capacity']) && is_array($_POST['room_capacity'])) {
            foreach ($_POST['room_capacity'] as $roomId => $cap) {
                $id = (int)$roomId;
                $capacity = max(0, (int)$cap);
                $active = isset($_POST['room_active'][$roomId]) ? 1 : 0;
                $type = trim((string)($_POST['room_type'][$roomId] ?? 'room'));

                if (!isset($typeLabels[$type])) {
                    $type = 'room';
                }

                $safeType = mysqli_real_escape_string($conn, $type);

                mysqli_query($conn, "
                    UPDATE rooms
                    SET capacity = $capacity,
                        room_type = '$safeType',
                        is_active = $active
                    WHERE id = $id
                ");
            }
        }

        $message = 'تم حفظ الأعداد والسعات بنجاح.';
    }

    /*
    |--------------------------------------------------------------------------
    | حذف مكان
    |--------------------------------------------------------------------------
    */
    if ($formAction === 'delete_room') {
        $roomId = (int)($_POST['room_id'] ?? 0);

        $roomRow = null;
        $roomRes = mysqli_query($conn, "SELECT room_name FROM rooms WHERE id=$roomId LIMIT 1");
        if ($roomRes && mysqli_num_rows($roomRes) > 0) {
            $roomRow = mysqli_fetch_assoc($roomRes);
        }

        if (!$roomRow) {
            $error = 'المكان غير موجود.';
        } else {
            $safeRoomName = mysqli_real_escape_string($conn, $roomRow['room_name']);
            $used = mysqli_query($conn, "SELECT id FROM timetable WHERE room='$safeRoomName' LIMIT 1");

            if ($used && mysqli_num_rows($used) > 0) {
                $error = 'لا يمكن حذف المكان لأنه مستخدم في الجدول. ممكن توقفه من اختيار Active بدل الحذف.';
            } else {
                mysqli_query($conn, "DELETE FROM rooms WHERE id=$roomId");
                $message = 'تم حذف المكان بنجاح.';
            }
        }
    }
}

$batchMap = [];
$res = mysqli_query($conn, "SELECT department, level, total_students FROM batch_students");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $batchMap[$r['department'].'|'.$r['level']] = (int)$r['total_students'];
    }
}

$rooms = [];
$res2 = mysqli_query($conn, "SELECT id, room_name, capacity, room_type, is_active FROM rooms ORDER BY is_active DESC, room_type, room_name");
if ($res2) {
    while ($r = mysqli_fetch_assoc($res2)) {
        $rooms[] = $r;
    }
}

$totalRooms = count($rooms);
$activeRooms = 0;
$totalCapacity = 0;
$maxCapacity = 0;
foreach ($rooms as $r) {
    if ((int)$r['is_active'] === 1) {
        $activeRooms++;
        $totalCapacity += (int)$r['capacity'];
        $maxCapacity = max($maxCapacity, (int)$r['capacity']);
    }
}

?>
<!DOCTYPE html>
<html lang="<?= h($lang ?? 'ar') ?>" dir="<?= ($lang ?? 'ar') === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <title>أعداد الدفعات وسعات القاعات</title>
    <style>
        :root {
            --main: #2d6a4f;
            --main-dark: #1f513b;
            --soft: #eff7f2;
            --line: #d7e5dc;
            --danger: #9a3412;
            --blue: #526179;
            --text: #102018;
            --muted: #68746d;
            --card: #ffffff;
        }

        body {
            font-family: Tahoma, Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(45,106,79,.10), transparent 35%),
                #f4f7f5;
            margin: 0;
            color: var(--text);
        }

        /* ===== Navbar style fix مثل صفحة التنظيف ===== */
        .app-navbar {
            background: #2d6a4f;
            color: #fff;
            min-height: 88px;
            padding: 16px 24px;
            display: grid;
            grid-template-columns: 230px 1fr 220px;
            align-items: center;
            gap: 20px;
            box-sizing: border-box;
            box-shadow: 0 8px 24px rgba(0,0,0,.10);
            direction: ltr;
        }

        .app-navbar a {
            color: #fff;
            text-decoration: none;
            font-weight: 800;
        }

        .app-navbar__brand {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .app-navbar__brand > a {
            font-size: 24px;
            line-height: 1.25;
            max-width: 90px;
            white-space: normal;
        }

        .app-navbar__brand span {
            font-size: 15px;
            opacity: .92;
            white-space: nowrap;
        }

        .app-navbar__links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .app-navbar__links a {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 16px;
            white-space: nowrap;
            transition: .2s;
        }

        .app-navbar__links a:hover {
            background: rgba(255,255,255,.15);
        }

        .app-navbar__links a.active {
            background: #e9f5ef;
            color: #1f513b;
        }

        .app-navbar__tools {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 9px;
            flex-wrap: wrap;
        }

        .app-navbar__tools a {
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 15px;
            white-space: nowrap;
        }

        .app-navbar__tools a.active {
            background: #e9f5ef;
            color: #1f513b;
        }

        .page {
            max-width: 1220px;
            margin: 0 auto;
            padding: 28px 18px 42px;
        }

        .hero {
            background: linear-gradient(135deg, var(--main), var(--main-dark));
            color: #fff;
            border-radius: 24px;
            padding: 28px 32px;
            box-shadow: 0 20px 45px rgba(31,81,59,.18);
            margin-bottom: 20px;
        }

        .hero-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .hero h1 {
            margin: 0;
            font-size: 32px;
            line-height: 1.3;
        }

        .hero p {
            margin: 10px 0 0;
            font-size: 16px;
            line-height: 1.9;
            opacity: .92;
        }

        .grid-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 10px 24px rgba(0,0,0,.06);
        }

        .stat-card span {
            color: var(--muted);
            font-size: 14px;
            font-weight: 700;
        }

        .stat-card strong {
            display: block;
            margin-top: 7px;
            color: var(--main);
            font-size: 30px;
            line-height: 1;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 12px 28px rgba(0,0,0,.06);
        }

        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .card h2 {
            margin: 0;
            font-size: 23px;
        }

        .hint {
            background: #fff7dd;
            border: 1px solid #ffd166;
            border-radius: 14px;
            padding: 14px 16px;
            line-height: 1.9;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .msg {
            padding: 13px 15px;
            border-radius: 13px;
            font-weight: 800;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .msg.success {
            background: #e8f7ee;
            border: 1px solid #b7e4c7;
            color: #1b4332;
        }

        .msg.error {
            background: #fdecec;
            border: 1px solid #f5b5b5;
            color: #8b1a1a;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr 1fr auto;
            gap: 12px;
            align-items: end;
        }

        .field label {
            display: block;
            font-weight: 900;
            margin-bottom: 7px;
            color: #18382a;
        }

        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #d7e5dc;
            border-radius: 12px;
            font-size: 15px;
            box-sizing: border-box;
            background: #fff;
        }

        input[type="number"] {
            text-align: center;
        }

        button, .btn {
            border: 0;
            background: var(--main);
            color: #fff;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 900;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 15px;
            box-shadow: 0 8px 18px rgba(45,106,79,.18);
            white-space: nowrap;
        }

        .btn.secondary {
            background: var(--blue);
            box-shadow: 0 8px 18px rgba(82,97,121,.15);
        }

        .btn.danger,
        button.danger {
            background: var(--danger);
            box-shadow: 0 8px 18px rgba(154,52,18,.15);
        }

        .btn-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 16px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            border-radius: 14px;
            border: 1px solid var(--line);
            background: #fff;
        }

        th, td {
            padding: 12px;
            text-align: center;
            font-size: 14px;
            border-bottom: 1px solid var(--line);
        }

        th {
            background: #e9f5ef;
            color: #1b4332;
            font-size: 15px;
            font-weight: 900;
        }

        tr:last-child td {
            border-bottom: 0;
        }

        .room-name {
            font-weight: 900;
            color: #1f513b;
        }

        .pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 10px;
            border-radius: 999px;
            background: #edf3f0;
            color: #1f513b;
            font-weight: 900;
            min-width: 72px;
        }

        .active-pill {
            background: #e8f7ee;
            color: #1b4332;
        }

        .inactive-pill {
            background: #fdecec;
            color: #8b1a1a;
        }

        .inline-form {
            display: inline;
        }

        @media (max-width: 1200px) {
            .app-navbar {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .app-navbar__brand,
            .app-navbar__links,
            .app-navbar__tools {
                justify-content: center;
            }

            .app-navbar__brand > a {
                max-width: none;
            }
        }

        @media (max-width: 850px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .hero h1 {
                font-size: 25px;
            }

            .page {
                padding: 16px 10px 28px;
            }

            th, td {
                font-size: 12px;
                padding: 9px;
            }
        }
    </style>
</head>
<body>

<?php include "views/layouts/navbar.php"; ?>

<div class="page">
    <section class="hero">
        <div class="hero-top">
            <div>
                <h1>أعداد الدفعات وسعات القاعات</h1>
                <p>
                    من هنا تضيف أماكن جديدة، وتحدد سعة كل قاعة أو مدرج أو معمل،
                    وكمان تدخل عدد طلاب كل دفعة عشان النظام يرفض القاعات غير المناسبة ويقترح البدائل.
                </p>
            </div>

            <a class="btn secondary" href="room_schedule.php">الرجوع للجدول</a>
        </div>
    </section>

    <?php if ($message): ?>
        <div class="msg success"><?= h($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="msg error"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="grid-stats">
        <div class="stat-card">
            <span>إجمالي الأماكن</span>
            <strong><?= (int)$totalRooms ?></strong>
        </div>
        <div class="stat-card">
            <span>أماكن مفعلة</span>
            <strong><?= (int)$activeRooms ?></strong>
        </div>
        <div class="stat-card">
            <span>إجمالي السعات</span>
            <strong><?= (int)$totalCapacity ?></strong>
        </div>
        <div class="stat-card">
            <span>أكبر سعة</span>
            <strong><?= (int)$maxCapacity ?></strong>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>إضافة مكان جديد</h2>
        </div>

        <form method="post">
            <input type="hidden" name="form_action" value="add_room">

            <div class="form-grid">
                <div class="field">
                    <label>اسم المكان</label>
                    <input type="text" name="new_room_name" placeholder="مثال: A1 أو مدرج 1 أو Lab C3" required>
                </div>

                <div class="field">
                    <label>نوع المكان</label>
                    <select name="new_room_type">
                        <?php foreach ($typeLabels as $key => $label): ?>
                            <option value="<?= h($key) ?>"><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>السعة</label>
                    <input type="number" name="new_room_capacity" min="1" placeholder="مثال: 80" required>
                </div>

                <button type="submit">إضافة المكان</button>
            </div>
        </form>
    </section>

    <form method="post">
        <input type="hidden" name="form_action" value="save_all">

        <section class="card">
            <div class="card-head">
                <h2>أعداد الدفعات</h2>
            </div>

            <div class="hint">
                لو عدد الدفعة 120 وعدد السكاشن 3، النظام هيحسب كل سيكشن تقريبًا 40 طالب.
                المحاضرة العامة تحتاج قاعة تسع عدد الدفعة كامل.
            </div>

            <table>
                <thead>
                    <tr>
                        <th>القسم</th>
                        <th>الفرقة</th>
                        <th>عدد الطلاب</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departments as $depKey => $depName): ?>
                        <?php foreach ($levelsByDept[$depKey] as $lvl): ?>
                            <?php $k = $depKey . '|' . $lvl; ?>
                            <tr>
                                <td><?= h($depName) ?></td>
                                <td><?= $depKey === 'basic_science' ? 'إعدادي' : h($lvl) ?></td>
                                <td>
                                    <input type="number" min="0" name="batch_students[<?= h($k) ?>]" value="<?= (int)($batchMap[$k] ?? 0) ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>الأماكن وسعاتها</h2>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>المكان</th>
                        <th>النوع</th>
                        <th>السعة</th>
                        <th>الحالة</th>
                        <th>حذف</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rooms)): ?>
                        <tr>
                            <td colspan="5">لا توجد أماكن حتى الآن. أضف أول مكان من النموذج بالأعلى.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rooms as $r): ?>
                            <tr>
                                <td class="room-name"><?= h($r['room_name']) ?></td>
                                <td>
                                    <select name="room_type[<?= (int)$r['id'] ?>]">
                                        <?php foreach ($typeLabels as $key => $label): ?>
                                            <option value="<?= h($key) ?>" <?= $r['room_type'] === $key ? 'selected' : '' ?>>
                                                <?= h($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" min="0" name="room_capacity[<?= (int)$r['id'] ?>]" value="<?= (int)$r['capacity'] ?>">
                                </td>
                                <td>
                                    <label class="pill <?= (int)$r['is_active'] === 1 ? 'active-pill' : 'inactive-pill' ?>">
                                        <input type="checkbox" name="room_active[<?= (int)$r['id'] ?>]" <?= (int)$r['is_active'] === 1 ? 'checked' : '' ?>>
                                        <?= (int)$r['is_active'] === 1 ? 'Active' : 'Stopped' ?>
                                    </label>
                                </td>
                                <td>
                                    <form method="post" class="inline-form" onsubmit="return confirm('هل تريد حذف هذا المكان؟ لا يمكن حذف مكان مستخدم في الجدول.');">
                                        <input type="hidden" name="form_action" value="delete_room">
                                        <input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="danger">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="btn-row">
                <button type="submit">حفظ كل التعديلات</button>
                <a class="btn secondary" href="room_schedule.php">الرجوع للجدول</a>
                <a class="btn" href="cleanup_timetable.php">تنظيف التكرارات</a>
            </div>
        </section>
    </form>
</div>

</body>
</html>
