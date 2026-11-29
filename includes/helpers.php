<?php

require_once __DIR__ . '/session.php';

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header("Location: $url");
    exit();
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function app_url($path = '')
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($script));
    $dir = rtrim($dir, '/');

    if (basename($dir) === 'auth'
        || basename($dir) === 'bookings'
        || basename($dir) === 'rooms'
        || basename($dir) === 'holidays') {
        $dir = rtrim(str_replace('\\', '/', dirname(dirname($dir))), '/');
    } elseif (basename($dir) === 'actions') {
        $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
    }

    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }

    return $dir . '/' . ltrim($path, '/');
}
