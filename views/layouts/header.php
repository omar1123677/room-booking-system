<!DOCTYPE html>
<html>
<head>
<title><?= e($pageTitle ?? 'Room Booking System') ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<?php if (!empty($extraCss)) {
    foreach ($extraCss as $cssFile) { ?>
<link rel="stylesheet" href="<?= e($cssFile) ?>">
<?php }
} ?>

