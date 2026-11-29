<?php

$allowedLanguages = ['en', 'ar'];
$allowedModes = ['light', 'dark'];

if (isset($_GET['lang']) && in_array($_GET['lang'], $allowedLanguages, true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

if (isset($_GET['mode']) && in_array($_GET['mode'], $allowedModes, true)) {
    $_SESSION['mode'] = $_GET['mode'];
}

$lang = $_SESSION['lang'] ?? 'en';
$mode = $_SESSION['mode'] ?? 'light';

