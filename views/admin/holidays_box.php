<section class="admin-section fade-up">
<div class="admin-section-head">
<div>
<h2><?= $lang == 'ar' ? 'الإجازات' : 'Holidays' ?></h2>
<p><?= $lang == 'ar' ? 'إضافة وحذف الأيام التي لا تتاح فيها الحجوزات.' : 'Add and remove dates when bookings are unavailable.' ?></p>
</div>
</div>

<div class="admin-box admin-panel-card">
<form method="POST" action="actions/holidays/add_holiday.php" class="admin-form-grid">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="date" name="start_date" required>
<input type="date" name="end_date" required>
<input type="text" name="reason" placeholder="<?= $lang == 'ar' ? 'السبب' : 'Reason' ?>">
<button name="add_holiday" class="btn btn-primary"><?= $lang == 'ar' ? 'إضافة' : 'Add' ?></button>
</form>
</div>

<div class="admin-table-card">
<div class="admin-table-wrap">
<table class="admin-table compact-table">
<tr>
<th><?= $lang == 'ar' ? 'التاريخ' : 'Date' ?></th>
<th><?= $lang == 'ar' ? 'السبب' : 'Reason' ?></th>
<th><?= $lang == 'ar' ? 'الإجراء' : 'Action' ?></th>
</tr>

<?php if(mysqli_num_rows($holidays) === 0){ ?>
<tr>
<td colspan="3" class="admin-empty"><?= $lang == 'ar' ? 'لا توجد إجازات مسجلة.' : 'No holidays added.' ?></td>
</tr>
<?php } ?>

<?php while($h = mysqli_fetch_assoc($holidays)){ ?>
<tr>
<td><?= e($h['start_date']) ?> &rarr; <?= e($h['end_date']) ?></td>
<td><?= e($h['reason']) ?></td>
<td>
<form method="POST" action="actions/holidays/delete_holiday.php" class="inline-form" onsubmit="return confirm('Delete?')">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="holiday_id" value="<?= e($h['id']) ?>">
<button type="submit" class="btn btn-danger btn-sm"><?= $lang == 'ar' ? 'حذف' : 'Delete' ?></button>
</form>
</td>
</tr>
<?php } ?>
</table>
</div>
</div>
</section>
