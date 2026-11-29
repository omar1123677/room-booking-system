<?php

require_once __DIR__ . '/../../settings.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_post();
require_valid_csrf();

$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    set_flash('error', $lang === 'ar' ? 'من فضلك املأ كل الحقول' : 'Please fill all fields');
    redirect(app_url('login.php'));
}

$result = db_result('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1', 's', [$email]);
$user = mysqli_fetch_assoc($result);

$validPassword = false;
if ($user) {
    $storedPassword = (string)$user['password'];
    $validPassword = password_verify($password, $storedPassword) || hash_equals($storedPassword, $password);
}

if (!$user || !$validPassword) {
    set_flash('error', $lang === 'ar' ? 'بيانات الدخول غير صحيحة' : 'Invalid email or password');
    redirect(app_url('login.php'));
}

session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['role'] = $user['role'];

redirect(app_url('dashboard.php'));

