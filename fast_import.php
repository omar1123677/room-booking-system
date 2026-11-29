<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';

require_admin(); // التأكد أنك أدمن

// مصفوفة البيانات الشاملة (العلوم الأساسية + الحاسبات والإلكترونيات)
$data = [
    // --- 1. قسم العلوم الأساسية (إعدادي - الفرقة الأولى) ---
    ['dept' => 'basic_science', 'lvl' => '1', 'sub' => 'فيزياء (1)', 'doc' => 'علي سمير', 'assistants' => ['خلود عادل', 'محمود عادل']],
    ['dept' => 'basic_science', 'lvl' => '1', 'sub' => 'كيمياء', 'doc' => 'رضا سلامة', 'assistants' => ['نورا الحنفي', 'مريم سامي']],
    ['dept' => 'basic_science', 'lvl' => '1', 'sub' => 'رياضيات هندسية (1)', 'doc' => 'مجد إسماعيل', 'assistants' => ['خالد سعد', 'إبراهيم سمير']],
    ['dept' => 'basic_science', 'lvl' => '1', 'sub' => 'ميكانيكا (1)', 'doc' => 'ضياء سامي', 'assistants' => ['فاطمة المتولي', 'نورا الحنفي']],
    ['dept' => 'basic_science', 'lvl' => '1', 'sub' => 'رسم هندسي وإسقاط (1)', 'doc' => 'ياسين السيد', 'assistants' => ['محمود القزاز', 'بدر السعيد']],
    ['dept' => 'basic_science', 'lvl' => '1', 'sub' => 'هندسة الإنتاج', 'doc' => 'خلود عادل', 'assistants' => ['وائل ورش']],

    // --- 2. قسم هندسة الحاسبات (Computers) - تالتة ورابعة ---
    ['dept' => 'computers', 'lvl' => '3', 'sub' => 'ذكاء اصطناعي', 'doc' => 'إسلام جلال', 'assistants' => ['إيمان محمد']],
    ['dept' => 'computers', 'lvl' => '3', 'sub' => 'قواعد البيانات', 'doc' => 'يمن ربيع', 'assistants' => ['أسماء محمد']],
    ['dept' => 'computers', 'lvl' => '3', 'sub' => 'شبكات الحاسب', 'doc' => 'أمل ياسر', 'assistants' => ['إيمان محمد']],
    ['dept' => 'computers', 'lvl' => '4', 'sub' => 'نظم حماية الشبكات', 'doc' => 'مجدي فاضل', 'assistants' => ['أمل ياسر']],
    ['dept' => 'computers', 'lvl' => '4', 'sub' => 'مترجمات البرامج', 'doc' => 'محمد الشريف', 'assistants' => ['إيمان محمد']],
    ['dept' => 'computers', 'lvl' => '4', 'sub' => 'هندسة صناعية', 'doc' => 'هالة الحديدي', 'assistants' => ['إيمان محمد']],

    // --- 3. قسم هندسة الاتصالات (Communications) - تالتة ورابعة ---
    ['dept' => 'communications', 'lvl' => '3', 'sub' => 'إشارات ونظم', 'doc' => 'إيهاب النجار', 'assistants' => ['هاني السعيد']],
    ['dept' => 'communications', 'lvl' => '3', 'sub' => 'اتصالات تناظرية', 'doc' => 'منى سامي', 'assistants' => ['نورا الحنفي']],
    ['dept' => 'communications', 'lvl' => '3', 'sub' => 'الألياف الضوئية', 'doc' => 'السيد الرفاعي', 'assistants' => ['أسماء محمد']],
    ['dept' => 'communications', 'lvl' => '4', 'sub' => 'اتصالات رقمية', 'doc' => 'إيهاب النجار', 'assistants' => ['هاني السعيد']],
    ['dept' => 'communications', 'lvl' => '4', 'sub' => 'نظم إدارة الشبكات', 'doc' => 'آية حسان', 'assistants' => ['نورا الحنفي']],

    // --- 4. قسم هندسة الإلكترونيات (Electronics) - تانية وتالتة ---
    ['dept' => 'electronics', 'lvl' => '2', 'sub' => 'بنية حاسبات (1)', 'doc' => 'السيد الرفاعي', 'assistants' => ['أسماء محمد']],
    ['dept' => 'electronics', 'lvl' => '2', 'sub' => 'دوائر إلكترونية (1)', 'doc' => 'إيهاب النجار', 'assistants' => ['نورا الحنفي']],
    ['dept' => 'electronics', 'lvl' => '3', 'sub' => 'إلكترونيات القوى', 'doc' => 'مدحت الخولى', 'assistants' => ['سارة مجدي']],

    // --- 5. قسم هندسة مدنية (Civil) ---
    ['dept' => 'civil', 'lvl' => '1', 'sub' => 'ميكانيكا الموائع', 'doc' => 'سلام كفافي', 'assistants' => ['ندى التميمي']],
    ['dept' => 'civil', 'lvl' => '1', 'sub' => 'نظرية الإنشاءات (1)', 'doc' => 'باسم راجح', 'assistants' => ['أميرة السيد']],
    ['dept' => 'civil', 'lvl' => '3', 'sub' => 'خرسانة مسلحة (1)', 'doc' => 'أحمد بدير', 'assistants' => ['إيمان محمد']],
    ['dept' => 'civil', 'lvl' => '4', 'sub' => 'هندسة الموانئ والمطارات', 'doc' => 'مجد إسماعيل', 'assistants' => ['نورهان طارق']],

    // --- 6. قسم الهندسة المعمارية (Architecture) ---
    ['dept' => 'architecture', 'lvl' => '1', 'sub' => 'تصميم معماري (1)', 'doc' => 'إبراهيم محمد', 'assistants' => ['محمد الباز']],
    ['dept' => 'architecture', 'lvl' => '2', 'sub' => 'إنشاء معماري (2)', 'doc' => 'إبراهيم محمد', 'assistants' => ['محمد الباز']],
    ['dept' => 'architecture', 'lvl' => '3', 'sub' => 'تخطيط مدن (1)', 'doc' => 'إبراهيم محمد', 'assistants' => ['محمد الباز']],
    ['dept' => 'architecture', 'lvl' => '4', 'sub' => 'تنسيق مواقع', 'doc' => 'أحمد البيومي', 'assistants' => ['نورهان طارق']],
];

echo "<body dir='rtl' style='font-family:sans-serif; background:#f4f4f4; padding:20px;'>";
echo "<div style='background:white; padding:20px; border-radius:10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>";
echo "<h2 style='color:#2d6a4f;'>🚀 بدء عملية الإدخال الذكي ومنع التكرار</h2><hr>";

foreach ($data as $item) {
    // 1. التأكد من وجود المادة أو إضافتها
    $checkSub = db_one("SELECT id FROM subjects WHERE subject_name = ? AND level = ? AND department = ?", "sss", [$item['sub'], $item['lvl'], $item['dept']]);
    
    if (!$checkSub) {
        db_prepare("INSERT INTO subjects (subject_name, department, level) VALUES (?, ?, ?)", "sss", [$item['sub'], $item['dept'], $item['lvl']]);
        $subId = mysqli_insert_id($conn);
        echo "<span style='color:green;'>➕ مادة جديدة: {$item['sub']}</span><br>";
    } else {
        $subId = $checkSub['id'];
        echo "<span style='color:blue;'>ℹ️ المادة موجودة مسبقاً: {$item['sub']}</span><br>";
    }

    // دالة داخلية لإضافة الأشخاص (دكتور/معيد)
    $addPerson = function($name, $subjectId, $title) use ($conn) {
        // البحث عن الشخص بالاسم
        $check = db_one("SELECT id FROM users WHERE name = ?", "s", [$name]);
        if (!$check) {
            $email = str_replace(' ', '', $name) . rand(10,99) . "@hie.edu";
            db_prepare("INSERT INTO users (name, email, password, role, title) VALUES (?, ?, ?, 'user', ?)", 
                       "ssss", [$name, $email, password_hash('123456', PASSWORD_DEFAULT), $title]);
            $userId = mysqli_insert_id($conn);
        } else {
            $userId = $check['id'];
            // تحديث الرتبة العلمية لو كان الشخص موجوداً مسبقاً
            db_prepare("UPDATE users SET title = ? WHERE id = ?", "si", [$title, $userId]);
        }
        
        // منع تكرار التكليف (Check assignment)
        $checkAssign = db_one("SELECT id FROM subject_assignments WHERE user_id = ? AND subject_id = ?", "ii", [$userId, $subjectId]);
        if (!$checkAssign) {
            db_prepare("INSERT INTO subject_assignments (user_id, subject_id) VALUES (?, ?)", "ii", [$userId, $subjectId]);
        }
    };

    // ربط الدكتور
    $addPerson($item['doc'], $subId, 'دكتور');
    
    // ربط المعيدين
    foreach ($item['assistants'] as $assistant) {
        $addPerson($assistant, $subId, 'معيد');
    }
    echo "✅ تم ربط الطاقم الأكاديمي لمادة {$item['sub']}<br><hr style='border:0; border-top:1px solid #eee;'>";
}

echo "<h3 style='color:#2d6a4f;'>✅ تمت العملية بنجاح! جميع البيانات المجمعة متوفرة الآن في الداتا بيز.</h3>";
echo "<a href='manage_assignments.php' style='display:inline-block; padding:10px 20px; background:#2d6a4f; color:white; text-decoration:none; border-radius:5px;'>العودة لصفحة الإدارة</a>";
echo "</div></body>";