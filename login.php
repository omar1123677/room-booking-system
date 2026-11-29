<?php
include "settings.php";
require_once __DIR__ . '/includes/csrf.php';
?>

<!DOCTYPE html>

<html lang="<?= e($lang) ?>" dir="<?= e($lang == 'ar' ? 'rtl' : 'ltr') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HIE Room Booking System</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/auth.css">
</head>

<body class="<?= e(trim('auth-page auth-login ' . ($mode == 'dark' ? 'dark' : ''))) ?>">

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

    <div class="auth-brand-content">
        <span class="auth-eyebrow">
            <?= $lang == 'ar' ? 'نظام المعهد' : 'HIE System' ?>
        </span>

        <h1>
            <?= $lang == 'ar' ? 'نظام حجز القاعات الذكي' : 'Smart Classroom Booking' ?>
        </h1>

        <p>
            <?= $lang == 'ar'
                ? 'احجز القاعات، تابع الموافقات، وأدر الجداول بسهولة.'
                : 'Reserve rooms, track approvals, and manage schedules in one simple system.'
            ?>
        </p>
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
        <span class="auth-eyebrow"><?= $lang == 'ar' ? 'تسجيل الدخول' : 'Sign in' ?></span>
        <h2><?= $lang == 'ar' ? 'مرحبا بعودتك' : 'Welcome Back' ?></h2>
        <p><?= $lang == 'ar' ? 'ادخل بياناتك للوصول إلى نظام حجز القاعات.' : 'Enter your credentials to access the room booking system.' ?></p>
    </div>

    <?php include __DIR__ . '/views/layouts/alerts.php'; ?>

    <form method="POST" action="actions/auth/login_action.php" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="auth-field">
            <label for="email"><?= $lang == 'ar' ? 'البريد الإلكتروني' : 'Email' ?></label>
            <input id="email" type="text" name="email" placeholder="faculty.member@university.edu" required>
        </div>

        <div class="auth-field">
            <label for="password"><?= $lang == 'ar' ? 'كلمة المرور' : 'Password' ?></label>
            <input id="password" type="password" name="password" required>
        </div>

        <button type="submit" name="login" class="btn auth-submit">
            <?= $lang == 'ar' ? 'تسجيل الدخول' : 'Login' ?>
        </button>
    </form>

    <div class="auth-switch">
        <?= $lang == 'ar' ? 'ليس لديك حساب؟' : "Don't have an account?" ?>
        <a href="register.php"><?= $lang == 'ar' ? 'إنشاء حساب' : 'Create Account' ?></a>
    </div>

</section>

</main>

</body>
</html>