<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';

/*
|--------------------------------------------------------------------------
| cleanup_timetable.php
|--------------------------------------------------------------------------
| صفحة تنظيف وإصلاح بيانات الجدول الدراسي بشكل منظم.
|--------------------------------------------------------------------------
*/

mysqli_report(MYSQLI_REPORT_OFF);

$messages = [];
$stats = [
    'normalized' => 0,
    'duplicates_deleted' => 0,
    'invalid_fixed' => 0,
    'total_after' => 0,
    'full_count' => 0,
    'sections_count' => 0,
];

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function run_query($conn, $sql, $label, &$messages) {
    $ok = mysqli_query($conn, $sql);

    if (!$ok) {
        $messages[] = [
            'type' => 'error',
            'text' => $label . ' فشل: ' . mysqli_error($conn)
        ];
        return 0;
    }

    $affected = mysqli_affected_rows($conn);
    $messages[] = [
        'type' => 'success',
        'text' => $label,
        'affected' => $affected
    ];

    return (int)$affected;
}

function fetch_count($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    if (!$res) return 0;
    $row = mysqli_fetch_assoc($res);
    return (int)array_values($row)[0];
}

function partition_label($v) {
    $map = [
        'full' => 'محاضرة عامة',
        'left' => 'Sec 1',
        'right' => 'Sec 2',
        'sec3' => 'Sec 3',
        'sec4' => 'Sec 4',
        'sec5' => 'Sec 5',
        'sec6' => 'Sec 6',
    ];

    return $map[$v] ?? $v;
}

$action = $_POST['action'] ?? '';

if ($action === 'cleanup') {
    $stats['normalized'] += run_query(
        $conn,
        "UPDATE timetable SET cell_partition = 'left'
         WHERE TRIM(COALESCE(cell_partition,'')) IN ('1','sec1','section1','Sec1','SEC1')",
        "تحويل Sec 1 القديمة إلى left",
        $messages
    );

    $stats['normalized'] += run_query(
        $conn,
        "UPDATE timetable SET cell_partition = 'right'
         WHERE TRIM(COALESCE(cell_partition,'')) IN ('2','sec2','section2','Sec2','SEC2')",
        "تحويل Sec 2 القديمة إلى right",
        $messages
    );

    $stats['normalized'] += run_query(
        $conn,
        "UPDATE timetable SET cell_partition = 'sec3'
         WHERE TRIM(COALESCE(cell_partition,'')) IN ('3','section3','Sec3','SEC3')",
        "تحويل Sec 3 القديمة إلى sec3",
        $messages
    );

    $stats['normalized'] += run_query(
        $conn,
        "UPDATE timetable SET cell_partition = 'sec4'
         WHERE TRIM(COALESCE(cell_partition,'')) IN ('4','section4','Sec4','SEC4')",
        "تحويل Sec 4 القديمة إلى sec4",
        $messages
    );

    $stats['normalized'] += run_query(
        $conn,
        "UPDATE timetable SET cell_partition = 'sec5'
         WHERE TRIM(COALESCE(cell_partition,'')) IN ('5','section5','Sec5','SEC5')",
        "تحويل Sec 5 القديمة إلى sec5",
        $messages
    );

    $stats['normalized'] += run_query(
        $conn,
        "UPDATE timetable SET cell_partition = 'sec6'
         WHERE TRIM(COALESCE(cell_partition,'')) IN ('6','section6','Sec6','SEC6')",
        "تحويل Sec 6 القديمة إلى sec6",
        $messages
    );

    $stats['invalid_fixed'] += run_query(
        $conn,
        "UPDATE timetable
         SET cell_partition = 'full'
         WHERE cell_partition IS NULL
            OR TRIM(cell_partition) = ''
            OR TRIM(cell_partition) NOT IN ('full','left','right','sec3','sec4','sec5','sec6')",
        "تحويل القيم غير الصحيحة أو الفارغة إلى full",
        $messages
    );

    $duplicate_ids = [];
    $dup_res = mysqli_query($conn, "
        SELECT t.id
        FROM timetable t
        JOIN (
            SELECT day, slot, dept, lvl, cell_partition, MAX(id) AS keep_id
            FROM timetable
            GROUP BY day, slot, dept, lvl, cell_partition
            HAVING COUNT(*) > 1
        ) d
          ON d.day = t.day
         AND d.slot = t.slot
         AND d.dept = t.dept
         AND d.lvl = t.lvl
         AND d.cell_partition = t.cell_partition
        WHERE t.id <> d.keep_id
    ");

    if ($dup_res) {
        while ($row = mysqli_fetch_assoc($dup_res)) {
            $duplicate_ids[] = (int)$row['id'];
        }
    }

    if (!empty($duplicate_ids)) {
        $ids = implode(',', array_unique($duplicate_ids));

        run_query(
            $conn,
            "DELETE FROM timetable_groups WHERE timetable_id IN ($ids)",
            "حذف روابط الحجوزات المكررة",
            $messages
        );

        $stats['duplicates_deleted'] = run_query(
            $conn,
            "DELETE FROM timetable WHERE id IN ($ids)",
            "حذف الحجوزات المكررة وترك أحدث حجز",
            $messages
        );
    } else {
        $messages[] = [
            'type' => 'success',
            'text' => 'لا توجد حجوزات مكررة للحذف',
            'affected' => 0
        ];
    }

    run_query(
        $conn,
        "ALTER TABLE timetable
         MODIFY cell_partition ENUM('full','left','right','sec3','sec4','sec5','sec6') NOT NULL DEFAULT 'full'",
        "تثبيت قيم cell_partition المسموح بها",
        $messages
    );

    $stats['total_after'] = fetch_count($conn, "SELECT COUNT(*) FROM timetable");
    $stats['full_count'] = fetch_count($conn, "SELECT COUNT(*) FROM timetable WHERE cell_partition='full'");
    $stats['sections_count'] = fetch_count($conn, "SELECT COUNT(*) FROM timetable WHERE cell_partition IN ('left','right','sec3','sec4','sec5','sec6')");
}

$partition_rows = [];
$res = mysqli_query($conn, "
    SELECT cell_partition, COUNT(*) AS total
    FROM timetable
    GROUP BY cell_partition
    ORDER BY FIELD(cell_partition,'full','left','right','sec3','sec4','sec5','sec6'), cell_partition
");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $partition_rows[] = $row;
    }
}

$total_now = fetch_count($conn, "SELECT COUNT(*) FROM timetable");
$full_now = fetch_count($conn, "SELECT COUNT(*) FROM timetable WHERE cell_partition='full'");
$sections_now = fetch_count($conn, "SELECT COUNT(*) FROM timetable WHERE cell_partition IN ('left','right','sec3','sec4','sec5','sec6')");
$invalid_now = fetch_count($conn, "
    SELECT COUNT(*)
    FROM timetable
    WHERE cell_partition IS NULL
       OR TRIM(cell_partition) = ''
       OR TRIM(cell_partition) NOT IN ('full','left','right','sec3','sec4','sec5','sec6')
");

$duplicate_now = 0;
$dup_count_res = mysqli_query($conn, "
    SELECT SUM(c - 1) AS duplicates
    FROM (
        SELECT COUNT(*) AS c
        FROM timetable
        GROUP BY day, slot, dept, lvl, cell_partition
        HAVING COUNT(*) > 1
    ) x
");
if ($dup_count_res) {
    $dup_count_row = mysqli_fetch_assoc($dup_count_res);
    $duplicate_now = (int)($dup_count_row['duplicates'] ?? 0);
}

$recent_rows = [];
$res2 = mysqli_query($conn, "
    SELECT id, day, slot, dept, lvl, room, cell_partition, subject_id
    FROM timetable
    ORDER BY id DESC
    LIMIT 15
");
if ($res2) {
    while ($row = mysqli_fetch_assoc($res2)) {
        $recent_rows[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="<?= h($lang ?? 'ar') ?>" dir="<?= ($lang ?? 'ar') === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <title>تنظيف وإصلاح بيانات الجدول</title>
    <style>
        :root {
            --main: #2d6a4f;
            --main-dark: #1f513b;
            --soft: #eff7f2;
            --line: #d7e5dc;
            --danger: #9a3412;
            --warning-bg: #fff7dd;
            --warning-line: #ffd166;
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

        .badge-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 16px;
        }

        .badge {
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.20);
            color: #fff;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 800;
            font-size: 13px;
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
            background: var(--warning-bg);
            border: 1px solid var(--warning-line);
            border-radius: 14px;
            padding: 14px 16px;
            line-height: 1.9;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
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
            gap: 8px;
            font-size: 15px;
            box-shadow: 0 8px 18px rgba(45,106,79,.18);
        }

        .btn.secondary {
            background: #526179;
            box-shadow: 0 8px 18px rgba(82,97,121,.15);
        }

        .btn.danger {
            background: var(--danger);
            box-shadow: 0 8px 18px rgba(154,52,18,.15);
        }

        .msg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 10px;
        }

        .msg {
            padding: 13px;
            border-radius: 13px;
            font-weight: 800;
            line-height: 1.6;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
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

        .affected {
            background: rgba(255,255,255,.75);
            border-radius: 999px;
            padding: 4px 10px;
            min-width: 42px;
            text-align: center;
            font-family: Consolas, monospace;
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

        code {
            direction: ltr;
            display: inline-block;
            background: #edf3f0;
            color: #1f513b;
            padding: 5px 9px;
            border-radius: 8px;
            font-weight: 800;
        }

        .partition-table td:first-child {
            font-weight: 900;
        }

        .progress-wrap {
            width: 100%;
            min-width: 140px;
            height: 10px;
            background: #edf3f0;
            border-radius: 999px;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            background: linear-gradient(90deg, var(--main), #52b788);
            border-radius: 999px;
        }

        .empty {
            color: var(--muted);
            padding: 22px;
            text-align: center;
            font-weight: 700;
        }

        @media (max-width: 700px) {
            .hero h1 { font-size: 25px; }
            .page { padding: 16px 10px 28px; }
            th, td { font-size: 12px; padding: 9px; }
        }
    
        /* ===== Navbar style fix for cleanup page ===== */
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

    </style>
</head>
<body>

<?php include "views/layouts/navbar.php"; ?>

<div class="page">
    <section class="hero">
        <div class="hero-top">
            <div>
                <h1>تنظيف وإصلاح بيانات الجدول</h1>
                <p>
                    الصفحة دي بتصلح قيم السكاشن القديمة، وتحذف التكرارات، وتثبت القيم النهائية بشكل آمن.
                </p>
            </div>

            <a class="btn secondary" href="room_schedule.php">الرجوع للجدول</a>
        </div>

        <div class="badge-row">
            <span class="badge">full = محاضرة عامة</span>
            <span class="badge">left = Sec 1</span>
            <span class="badge">right = Sec 2</span>
            <span class="badge">sec3 إلى sec6 = باقي السكاشن</span>
        </div>
    </section>

    <section class="grid-stats">
        <div class="stat-card">
            <span>إجمالي الحجوزات الحالي</span>
            <strong><?= (int)$total_now ?></strong>
        </div>
        <div class="stat-card">
            <span>محاضرات عامة</span>
            <strong><?= (int)$full_now ?></strong>
        </div>
        <div class="stat-card">
            <span>حجوزات سكاشن</span>
            <strong><?= (int)$sections_now ?></strong>
        </div>
        <div class="stat-card">
            <span>قيم تحتاج إصلاح</span>
            <strong><?= (int)$invalid_now ?></strong>
        </div>
        <div class="stat-card">
            <span>تكرارات مكتشفة</span>
            <strong><?= (int)$duplicate_now ?></strong>
        </div>
    </section>

    <section class="card">
        <div class="hint">
            يفضّل تعمل Backup لقاعدة البيانات قبل التنظيف. استخدم الزر مرة واحدة بعد الانتهاء من تعديلات السكاشن والطباعة.
        </div>

        <form method="post" class="actions" onsubmit="return confirm('هل أنت متأكد من تشغيل التنظيف وإصلاح البيانات؟');">
            <input type="hidden" name="action" value="cleanup">
            <button type="submit">تشغيل التنظيف الآن</button>
            <a class="btn secondary" href="room_schedule.php">الرجوع للجدول</a>
            <a class="btn" href="manage_capacity_settings.php">أعداد الدفعات وسعات القاعات</a>
        </form>
    </section>

    <?php if (!empty($messages)): ?>
        <section class="card">
            <div class="card-head">
                <h2>نتيجة التنفيذ</h2>
            </div>

            <div class="msg-grid">
                <?php foreach ($messages as $m): ?>
                    <div class="msg <?= h($m['type']) ?>">
                        <span><?= h($m['text']) ?></span>
                        <span class="affected"><?= (int)($m['affected'] ?? 0) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-head">
            <h2>توزيع قيم cell_partition الحالية</h2>
        </div>

        <table class="partition-table">
            <thead>
                <tr>
                    <th>القيمة</th>
                    <th>المعنى</th>
                    <th>العدد</th>
                    <th>النسبة من الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($partition_rows)): ?>
                    <tr><td colspan="4" class="empty">لا توجد بيانات.</td></tr>
                <?php else: ?>
                    <?php foreach ($partition_rows as $row): ?>
                        <?php
                            $value = $row['cell_partition'];
                            $total = (int)$row['total'];
                            $percent = $total_now > 0 ? round(($total / $total_now) * 100) : 0;
                        ?>
                        <tr>
                            <td><code><?= h($value) ?></code></td>
                            <td><?= h(partition_label($value)) ?></td>
                            <td><?= $total ?></td>
                            <td>
                                <div class="progress-wrap">
                                    <div class="progress" style="width: <?= (int)$percent ?>%;"></div>
                                </div>
                                <small><?= (int)$percent ?>%</small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>آخر 15 حجز</h2>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>اليوم</th>
                    <th>الفترة</th>
                    <th>القسم</th>
                    <th>الفرقة</th>
                    <th>القاعة</th>
                    <th>القيمة</th>
                    <th>المادة</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_rows)): ?>
                    <tr><td colspan="8" class="empty">لا توجد بيانات.</td></tr>
                <?php else: ?>
                    <?php foreach ($recent_rows as $row): ?>
                        <tr>
                            <td><?= (int)$row['id'] ?></td>
                            <td><?= h($row['day']) ?></td>
                            <td><code><?= h($row['slot']) ?></code></td>
                            <td><?= h($row['dept']) ?></td>
                            <td><?= h($row['lvl']) ?></td>
                            <td><?= h($row['room']) ?></td>
                            <td><code><?= h($row['cell_partition']) ?></code></td>
                            <td><?= h($row['subject_id']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>

</body>
</html>
