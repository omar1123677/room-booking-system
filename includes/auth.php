<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/helpers.php';

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login($redirectTo = 'login.php')
{
    if (!is_logged_in()) {
        redirect($redirectTo);
    }
}

function require_admin($redirectTo = 'dashboard.php')
{
    if (!is_admin()) {
        redirect($redirectTo);
    }
}

