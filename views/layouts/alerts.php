<?php $flash = get_flash(); ?>
<?php if ($flash) { ?>
<?php
$alertClass = [
    'success' => 'success-box',
    'warning' => 'warning-box',
    'info' => 'info-box',
    'error' => 'error-box',
][$flash['type'] ?? 'error'] ?? 'error-box';
?>
<div class="<?= e($alertClass) ?>">
<?= e($flash['message']) ?>
</div>
<?php } ?>
