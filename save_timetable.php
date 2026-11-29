<?php
include "config.php";
header('Content-Type: application/json; charset=utf-8');

function send_json($arr) {
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail_json($msg, $extra = []) {
    send_json(array_merge(['success' => false, 'error' => $msg], $extra));
}

function escv($conn, $v) {
    return mysqli_real_escape_string($conn, (string)$v);
}

function get_sections_count($conn, $dept, $lvl) {
    $dept = escv($conn, $dept);
    $lvl = escv($conn, $lvl);

    $q = mysqli_query($conn, "
        SELECT COUNT(*) AS total
        FROM academic_sections
        WHERE TRIM(department)=TRIM('$dept')
          AND CAST(level AS CHAR)=CAST('$lvl' AS CHAR)
    ");

    if (!$q) return 0;

    $r = mysqli_fetch_assoc($q);
    return (int)($r['total'] ?? 0);
}

/*
|--------------------------------------------------------------------------
| نظام ثابت لقيم السكاشن في قاعدة البيانات
|--------------------------------------------------------------------------
| full  = محاضرة عامة / دمج
| left  = Sec 1
| right = Sec 2
| sec3  = Sec 3
| sec4  = Sec 4
| sec5  = Sec 5
| sec6  = Sec 6
|--------------------------------------------------------------------------
*/
function section_to_partition($sectionNo) {
    $sectionNo = (int)$sectionNo;

    if ($sectionNo === 1) return 'left';
    if ($sectionNo === 2) return 'right';
    if ($sectionNo >= 3 && $sectionNo <= 6) return 'sec' . $sectionNo;

    return 'left';
}

function normalize_incoming_partition($v) {
    $v = trim((string)$v);

    if ($v === '' || strtolower($v) === 'null') return 'full';
    if ($v === '1' || $v === 'sec1') return 'left';
    if ($v === '2' || $v === 'sec2') return 'right';

    if (in_array($v, ['full','left','right','sec3','sec4','sec5','sec6'], true)) {
        return $v;
    }

    if (ctype_digit($v)) {
        $n = (int)$v;
        if ($n >= 3 && $n <= 6) return 'sec' . $n;
    }

    return 'full';
}

function partition_to_section_no($partition) {
    if ($partition === 'left') return 1;
    if ($partition === 'right') return 2;
    if (preg_match('/^sec([3-6])$/', $partition, $m)) return (int)$m[1];
    return 1;
}

function target_condition($conn, $groups, $alias = 't') {
    $parts = [];

    foreach ($groups as $g) {
        $dep = escv($conn, $g['dept'] ?? '');
        $lvl = escv($conn, $g['lvl'] ?? '');

        if ($dep === '' || $lvl === '') continue;

        $parts[] = "(TRIM($alias.dept)=TRIM('$dep') AND CAST($alias.lvl AS CHAR)=CAST('$lvl' AS CHAR))";
        $parts[] = "EXISTS (
            SELECT 1
            FROM timetable_groups tgx
            WHERE tgx.timetable_id=$alias.id
              AND TRIM(tgx.dept)=TRIM('$dep')
              AND CAST(tgx.lvl AS CHAR)=CAST('$lvl' AS CHAR)
        )";
    }

    return $parts ? '(' . implode(' OR ', $parts) . ')' : '0';
}

function ids_by_where($conn, $whereSql) {
    $ids = [];
    $res = mysqli_query($conn, "SELECT DISTINCT t.id FROM timetable t WHERE $whereSql");

    if (!$res) fail_json(mysqli_error($conn));

    while ($row = mysqli_fetch_assoc($res)) {
        $ids[] = (int)$row['id'];
    }

    return array_values(array_unique($ids));
}

function delete_ids($conn, $ids) {
    if (empty($ids)) return;

    $idList = implode(',', array_values(array_unique(array_map('intval', $ids))));

    mysqli_query($conn, "DELETE FROM timetable_groups WHERE timetable_id IN ($idList)");
    if (mysqli_error($conn)) fail_json(mysqli_error($conn));

    mysqli_query($conn, "DELETE FROM timetable WHERE id IN ($idList)");
    if (mysqli_error($conn)) fail_json(mysqli_error($conn));
}


function ensure_capacity_schema($conn) {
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

    $col = mysqli_query($conn, "SHOW COLUMNS FROM rooms LIKE 'capacity'");
    if ($col && mysqli_num_rows($col) == 0) {
        mysqli_query($conn, "ALTER TABLE rooms ADD COLUMN capacity INT NOT NULL DEFAULT 0");
    }
}

function get_batch_total($conn, $dept, $lvl) {
    $dept = escv($conn, $dept);
    $lvl = escv($conn, $lvl);

    $q = mysqli_query($conn, "
        SELECT total_students
        FROM batch_students
        WHERE TRIM(department)=TRIM('$dept')
          AND CAST(level AS CHAR)=CAST('$lvl' AS CHAR)
        LIMIT 1
    ");

    if (!$q || mysqli_num_rows($q) == 0) return 0;

    $r = mysqli_fetch_assoc($q);
    return (int)($r['total_students'] ?? 0);
}

function get_room_capacity($conn, $room) {
    $room = escv($conn, $room);

    $q = mysqli_query($conn, "
        SELECT capacity
        FROM rooms
        WHERE room_name='$room'
        LIMIT 1
    ");

    if (!$q || mysqli_num_rows($q) == 0) return 0;

    $r = mysqli_fetch_assoc($q);
    return (int)($r['capacity'] ?? 0);
}

function calc_required_students_for_group($conn, $dept, $lvl, $bookingMode) {
    $total = get_batch_total($conn, $dept, $lvl);

    if ($total <= 0) return 0;

    if ($bookingMode === 'section') {
        $sections = get_sections_count($conn, $dept, $lvl);
        $sections = max(1, min(6, (int)$sections));
        return (int)ceil($total / $sections);
    }

    return $total;
}

function suggest_available_rooms($conn, $day, $slot, $neededStudents, $selectedRoom = '') {
    $day = escv($conn, $day);
    $slot = escv($conn, $slot);
    $selectedRoom = escv($conn, $selectedRoom);
    $neededStudents = max(0, (int)$neededStudents);

    $suggestions = [];

    if ($neededStudents <= 0) return $suggestions;

    $sql = "
        SELECT r.room_name, r.capacity
        FROM rooms r
        WHERE r.capacity >= $neededStudents
          AND r.capacity > 0
          AND r.room_name <> '$selectedRoom'
          AND NOT EXISTS (
              SELECT 1
              FROM timetable t
              WHERE t.day='$day'
                AND t.slot='$slot'
                AND t.room=r.room_name
          )
        ORDER BY r.capacity ASC, r.room_name ASC
        LIMIT 5
    ";

    $res = mysqli_query($conn, $sql);
    if (!$res) return $suggestions;

    while ($row = mysqli_fetch_assoc($res)) {
        $suggestions[] = [
            'room_name' => $row['room_name'],
            'capacity' => (int)$row['capacity']
        ];
    }

    return $suggestions;
}


ensure_capacity_schema($conn);

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) fail_json('لم يتم استقبال بيانات الحفظ');

$day  = escv($conn, $data['day'] ?? '');
$slot = escv($conn, $data['slot'] ?? '');
$dept = escv($conn, $data['dept'] ?? '');
$lvl  = escv($conn, $data['lvl'] ?? '');
$room = escv($conn, $data['room'] ?? '');

$subjectId = (int)($data['subject_id'] ?? 0);
$doctorId = !empty($data['doctor_id']) ? (int)$data['doctor_id'] : 0;
$assistantId = !empty($data['assistant_id']) ? (int)$data['assistant_id'] : 0;

if ($day === '' || $slot === '' || $dept === '' || $lvl === '' || $room === '' || $subjectId <= 0) {
    fail_json('بيانات الحفظ غير مكتملة');
}

$sectionsCount = get_sections_count($conn, $dept, $lvl);
$sectionsCount = max(0, min(6, $sectionsCount));

$bookingMode = trim((string)($data['booking_mode'] ?? ''));
$sectionNo = (int)($data['section_no'] ?? 0);
$clientPartition = normalize_incoming_partition($data['partition'] ?? 'full');

/*
|--------------------------------------------------------------------------
| تحديد قيمة cell_partition النهائية
|--------------------------------------------------------------------------
*/
if ($sectionsCount > 1) {
    if ($bookingMode === 'section') {
        if ($sectionNo <= 0) {
            $sectionNo = partition_to_section_no($clientPartition);
        }

        if ($sectionNo < 1 || $sectionNo > $sectionsCount || $sectionNo > 6) {
            fail_json('رقم السيكشن غير صحيح: ' . $sectionNo . ' - أقصى عدد سكاشن مدعوم هو 6');
        }

        $partition = section_to_partition($sectionNo);
    } else {
        $partition = 'full';
    }
} else {
    $partition = 'full';
    $bookingMode = 'lecture';
}

$docSql = $doctorId > 0 ? (string)$doctorId : 'NULL';
$astSql = $assistantId > 0 ? (string)$assistantId : 'NULL';

$forceRoom = !empty($data['force_replace']);
$forceStaff = !empty($data['force_staff_replace']);

/*
|--------------------------------------------------------------------------
| الأقسام المشتركة
|--------------------------------------------------------------------------
*/
$targetMap = [];

if (!empty($data['target_groups']) && is_array($data['target_groups'])) {
    foreach ($data['target_groups'] as $g) {
        $gDep = trim((string)($g['dept'] ?? ''));
        $gLvl = trim((string)($g['lvl'] ?? ''));

        if ($gDep !== '' && $gLvl !== '') {
            $targetMap[$gDep . '|' . $gLvl] = ['dept' => $gDep, 'lvl' => $gLvl];
        }
    }
}

$targetMap[$dept . '|' . $lvl] = ['dept' => $dept, 'lvl' => $lvl];

$groups = array_values($targetMap);
$primaryDep = escv($conn, $groups[0]['dept']);
$primaryLvl = escv($conn, $groups[0]['lvl']);

$tcond = target_condition($conn, $groups, 't');

/*
|--------------------------------------------------------------------------
| الحذف قبل الإدخال
|--------------------------------------------------------------------------
*/
if ($partition === 'full') {
    // المحاضرة العامة تمسح كل السكاشن في نفس الخانة
    $sameSlot = "t.day='$day' AND t.slot='$slot' AND $tcond";
} else {
    // السيكشن يمسح نفس السيكشن فقط + أي full قديم كان مدمج الخانة
    $sameSlot = "t.day='$day' AND t.slot='$slot' AND $tcond
                 AND (
                    TRIM(COALESCE(t.cell_partition,''))='$partition'
                    OR TRIM(COALESCE(t.cell_partition,''))='full'
                    OR TRIM(COALESCE(t.cell_partition,''))=''
                    OR t.cell_partition IS NULL
                 )";
}


/*
|--------------------------------------------------------------------------
| فحص عدد الطلاب وسعة القاعة
|--------------------------------------------------------------------------
| المحاضرة العامة تحتاج إجمالي عدد الدفعة.
| السيكشن يحتاج إجمالي الدفعة ÷ عدد السكاشن بالتقريب للأعلى.
| لو المحاضرة مشتركة بين أكثر من دفعة، بنجمع العدد المطلوب لكل دفعة.
|--------------------------------------------------------------------------
*/
$requiredStudents = 0;
foreach ($groups as $g) {
    $requiredStudents += calc_required_students_for_group($conn, $g['dept'], $g['lvl'], $bookingMode);
}

$roomCapacity = get_room_capacity($conn, $room);

if ($requiredStudents > 0 && $roomCapacity > 0 && $requiredStudents > $roomCapacity) {
    $suggestions = suggest_available_rooms($conn, $day, $slot, $requiredStudents, $room);

    $suggestionText = '';
    if (!empty($suggestions)) {
        $names = [];
        foreach ($suggestions as $sg) {
            $names[] = $sg['room_name'] . ' (سعة ' . $sg['capacity'] . ')';
        }
        $suggestionText = "\n\nالمقترحات المناسبة:\n- " . implode("\n- ", $names);
    } else {
        $suggestionText = "\n\nلا توجد قاعة متاحة مناسبة في نفس الموعد حسب السعات المسجلة.";
    }

    fail_json(
        '⚠️ عدد الطلاب المطلوب: ' . $requiredStudents .
        ' طالب، وسعة القاعة المختارة: ' . $roomCapacity .
        ' فقط.' . $suggestionText,
        [
            'capacity_error' => true,
            'required_students' => $requiredStudents,
            'room_capacity' => $roomCapacity,
            'suggestions' => $suggestions
        ]
    );
}


/*
|--------------------------------------------------------------------------
| فحص تعارض القاعة
|--------------------------------------------------------------------------
*/
$roomSql = "
    SELECT t.id, t.dept, t.lvl, t.room,
           COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name
    FROM timetable t
    LEFT JOIN subjects s ON t.subject_id=s.id
    WHERE t.day='$day'
      AND t.slot='$slot'
      AND t.room='$room'
      AND NOT ($sameSlot)
    LIMIT 1
";

$roomRes = mysqli_query($conn, $roomSql);
if (!$roomRes) fail_json(mysqli_error($conn));

if (mysqli_num_rows($roomRes) > 0 && !$forceRoom) {
    $c = mysqli_fetch_assoc($roomRes);

    fail_json(
        '⚠️ القاعة ' . $room . ' محجوزة بالفعل لمادة: ' . ($c['subject_name'] ?? '') .
        '. هل تريد استبدال الحجز القديم؟',
        ['room_exists' => true]
    );
}

/*
|--------------------------------------------------------------------------
| فحص تعارض الدكتور/المعيد
|--------------------------------------------------------------------------
*/
$staffParts = [];
if ($doctorId > 0) $staffParts[] = "t.doctor_id=$doctorId";
if ($assistantId > 0) $staffParts[] = "t.assistant_id=$assistantId";

if (!empty($staffParts)) {
    $staffWhere = implode(' OR ', $staffParts);

    $staffSql = "
        SELECT t.id, t.doctor_id, t.assistant_id,
               COALESCE(s.subject_name, CONCAT('مادة #', t.subject_id)) AS subject_name,
               d.name AS doctor_name,
               a.name AS assistant_name
        FROM timetable t
        LEFT JOIN subjects s ON t.subject_id=s.id
        LEFT JOIN users d ON t.doctor_id=d.id
        LEFT JOIN users a ON t.assistant_id=a.id
        WHERE t.day='$day'
          AND t.slot='$slot'
          AND ($staffWhere)
          AND NOT ($sameSlot)
        LIMIT 1
    ";

    $staffRes = mysqli_query($conn, $staffSql);
    if (!$staffRes) fail_json(mysqli_error($conn));

    if (mysqli_num_rows($staffRes) > 0 && !$forceStaff) {
        $c = mysqli_fetch_assoc($staffRes);
        $name = 'الشخص المختار';

        if ($doctorId > 0 && (int)$c['doctor_id'] === $doctorId) {
            $name = $c['doctor_name'] ?? '';
        }

        if ($assistantId > 0 && (int)$c['assistant_id'] === $assistantId) {
            $name = $c['assistant_name'] ?? '';
        }

        fail_json(
            '⚠️ ' . $name . ' لديه حجز بالفعل في نفس الموعد لمادة: ' .
            ($c['subject_name'] ?? '') . '. هل تريد الاستبدال؟',
            ['staff_exists' => true]
        );
    }

    if (mysqli_num_rows($staffRes) > 0 && $forceStaff) {
        delete_ids($conn, ids_by_where($conn, "t.day='$day' AND t.slot='$slot' AND ($staffWhere) AND NOT ($sameSlot)"));
    }
}

if (mysqli_num_rows($roomRes) > 0 && $forceRoom) {
    delete_ids($conn, ids_by_where($conn, "t.day='$day' AND t.slot='$slot' AND t.room='$room' AND NOT ($sameSlot)"));
}

delete_ids($conn, ids_by_where($conn, $sameSlot));

$insert = "
    INSERT INTO timetable
        (day, slot, dept, lvl, subject_id, doctor_id, assistant_id, room, cell_partition)
    VALUES
        ('$day', '$slot', '$primaryDep', '$primaryLvl', $subjectId, $docSql, $astSql, '$room', '$partition')
";

if (!mysqli_query($conn, $insert)) {
    fail_json(mysqli_error($conn));
}

$timetableId = mysqli_insert_id($conn);

foreach ($groups as $g) {
    $gDep = escv($conn, $g['dept']);
    $gLvl = escv($conn, $g['lvl']);

    mysqli_query($conn, "
        INSERT INTO timetable_groups (timetable_id, dept, lvl)
        VALUES ($timetableId, '$gDep', '$gLvl')
    ");

    if (mysqli_error($conn)) fail_json(mysqli_error($conn));
}

send_json([
    'success' => true,
    'partition_saved' => $partition,
    'section_no_saved' => $sectionNo,
    'booking_mode_saved' => $bookingMode,
    'required_students' => $requiredStudents ?? 0,
    'room_capacity' => $roomCapacity ?? 0
]);
