<?php
include "settings.php";
include "config.php";
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['role'] ?? 'user';

$total_rooms = db_value("SELECT COUNT(*) FROM rooms");
$total_bookings = db_value("SELECT COUNT(*) FROM bookings");
$result = mysqli_query($conn, "SELECT * FROM rooms ORDER BY id ASC");
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body class="<?= e(trim('dashboard-page ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

<?php include "views/layouts/navbar.php"; ?>

<main class="container dashboard-shell">
<?php include __DIR__ . '/views/layouts/alerts.php'; ?>

<section class="dashboard-hero fade-up">
<div>
<h1><?= $lang == 'ar' ? 'مرحبا، ' : 'Welcome, ' ?><?= e($user_name) ?></h1>
<p><?= $lang == 'ar' ? 'إدارة القاعات والحجوزات من لوحة واحدة واضحة وسريعة.' : 'Manage classrooms and booking requests from one clear, fast workspace.' ?></p>
</div>
<div class="dashboard-hero__meta">
<span class="dashboard-hero__badge"><?= e(ucfirst($user_role)) ?></span>
<span class="dashboard-hero__badge"><?= e(date('Y-m-d')) ?></span>
</div>
</section>

<section class="dashboard-grid">
<?php include __DIR__ . '/views/dashboard/stats.php'; ?>
<?php include __DIR__ . '/views/dashboard/add_room_form.php'; ?>
<?php include __DIR__ . '/views/dashboard/rooms_table.php'; ?>
</section>
</main>

</body>
</html>


