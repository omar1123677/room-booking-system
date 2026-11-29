<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($name === '' || $email === '' || $password === '') {
    set_flash('error', $lang === 'ar' ? 'من فضلك املأ كل الحقول' : 'Please fill all fields');
    redirect(app_url('register.php'));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', $lang === 'ar' ? 'البريد الإلكتروني غير صحيح' : 'Invalid email address');
    redirect(app_url('register.php'));
}

$exists = db_value('SELECT COUNT(*) FROM users WHERE email = ?', 's', [$email]);
if ((int)$exists > 0) {
    set_flash('error', $lang === 'ar' ? 'البريد الإلكتروني مستخدم بالفعل' : 'Email is already registered');
    redirect(app_url('register.php'));
}

$hash = password_hash($password, PASSWORD_DEFAULT);
db_prepare(
    'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
    'ssss',
    [$name, $email, $hash, 'user']
);

set_flash('success', $lang === 'ar' ? 'تم إنشاء الحساب' : 'Account created successfully');
redirect(app_url('login.php'));

