<?php
include "settings.php";
require_once __DIR__ . '/includes/csrf.php';
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/auth.css">
</head>

<body class="<?= e(trim('auth-page auth-register ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

<main class="auth-shell">
<section class="auth-brand-panel fade-up">
<div class="auth-tools">
<a class="<?= $mode == 'light' ? 'active' : '' ?>" href="?mode=light">Light</a>
<a class="<?= $mode == 'dark' ? 'active' : '' ?>" href="?mode=dark">Dark</a>
<a class="<?= $lang == 'en' ? 'active' : '' ?>" href="?lang=en">EN</a>
<a class="<?= $lang == 'ar' ? 'active' : '' ?>" href="?lang=ar">AR</a>
</div>

 <div class="auth-logo auth-logo-image">
     <img src="assets/images/logo.png" alt="HIE Logo">
</div>
<div>
<span class="auth-eyebrow"><?= $lang == 'ar' ? 'جامعة / معهد' : 'University System' ?></span>
<h1><?= $lang == 'ar' ? 'ابدأ حجز القاعات بسهولة' : 'Start Booking Classrooms Easily' ?></h1>
<p><?= $lang == 'ar' ? 'أنشئ حسابك لمتابعة الحجوزات والجداول من مكان واحد.' : 'Create your account to manage reservations and schedules from one place.' ?></p>
</div>

    <div class="auth-feature-list">
        <span><?= $lang == 'ar' ? 'Eng.KAREEM SAYED' : 'Eng.KAREEM SAYED' ?></span>
        <span><?= $lang == 'ar' ? 'Eng.NOURAN MAGDY' : 'Eng.NOURAN MAGDY' ?></span>
        <span><?= $lang == 'ar' ? 'Eng.OMAR SALAH' : 'Eng.OMAR SALAH' ?></span>
        <span><?= $lang == 'ar' ? 'Eng.SAAD EMMAD' : 'Eng.SAAD EMMAD' ?></span>
        <span><?= $lang == 'ar' ? 'Eng.MAZEN MOHAMED' : 'Eng.MAZEN MOHAMED' ?></span>
    </div>
</section>

<section class="auth-card fade-up">
<div class="auth-card-head">
<span class="auth-eyebrow"><?= $lang == 'ar' ? 'حساب جديد' : 'New Account' ?></span>
<h2><?= $lang == 'ar' ? 'إنشاء حساب' : 'Create Account' ?></h2>
<p><?= $lang == 'ar' ? 'املأ البيانات التالية للدخول إلى نظام حجز القاعات.' : 'Fill in your details to access the room booking system.' ?></p>
</div>

<?php include __DIR__ . '/views/layouts/alerts.php'; ?>

<form method="POST" action="actions/auth/register_action.php" class="auth-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

<div class="auth-field">
<label for="name"><?= $lang=='ar'?'الاسم':'Name' ?></label>
<input id="name" type="text" name="name" required>
</div>

<div class="auth-field">
<label for="email"><?= $lang=='ar'?'البريد الإلكتروني':'Email' ?></label>
<input id="email" type="email" name="email" required>
</div>

<div class="auth-field">
<label for="password"><?= $lang=='ar'?'كلمة المرور':'Password' ?></label>
<input id="password" type="password" name="password" required>
</div>

<button type="submit" class="btn auth-submit"><?= $lang=='ar'?'تسجيل':'Register' ?></button>
</form>

<div class="auth-switch">
<?= $lang == 'ar' ? 'لديك حساب بالفعل؟' : 'Already have an account?' ?>
<a href="login.php"><?= $lang == 'ar' ? 'تسجيل الدخول' : 'Login' ?></a>
</div>
</section>
</main>

</body>
</html>
