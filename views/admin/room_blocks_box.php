<section class="admin-section fade-up">
<div class="admin-section-head">
<div>
<h2><?= $lang == 'ar' ? 'حظر القاعات' : 'Room Blocks' ?></h2>
<p><?= $lang == 'ar' ? 'تحديد فترات عدم توفر القاعات وإدارتها.' : 'Set and manage room unavailable periods.' ?></p>
</div>
</div>

<div class="admin-box admin-panel-card">
<form method="POST" action="actions/rooms/block_room.php" class="admin-form-grid room-block-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<select name="room_id">
<?php while($r = mysqli_fetch_assoc($rlist)){ ?>
<option value="<?= e($r['id']) ?>"><?= e($r['room_name']) ?></option>
<?php } ?>
</select>

<input type="date" name="start_date" required>
<input type="date" name="end_date" required>
<input type="text" name="reason" placeholder="<?= $lang == 'ar' ? 'السبب' : 'Reason' ?>">
<button name="add_unavailable" class="btn btn-primary"><?= $lang == 'ar' ? 'حظر' : 'Block' ?></button>
</form>
</div>

<div class="admin-table-card">
<div class="admin-table-wrap">
<table class="admin-table compact-table">
<tr>
<th><?= $lang == 'ar' ? 'القاعة' : 'Room' ?></th>
<th><?= $lang == 'ar' ? 'من' : 'From' ?></th>
<th><?= $lang == 'ar' ? 'إلى' : 'To' ?></th>
<th><?= $lang == 'ar' ? 'السبب' : 'Reason' ?></th>
<th><?= $lang == 'ar' ? 'الإجراء' : 'Action' ?></th>
</tr>

<?php if(mysqli_num_rows($blocks) === 0){ ?>
<tr>
<td colspan="5" class="admin-empty"><?= $lang == 'ar' ? 'لا توجد قاعات محظورة حاليا.' : 'No room blocks currently.' ?></td>
</tr>
<?php } ?>

<?php while($b = mysqli_fetch_assoc($blocks)){ ?>
<tr>
<td><?= e($b['room_name']) ?></td>
<td><?= e($b['start_date']) ?></td>
<td><?= e($b['end_date']) ?></td>
<td><?= e($b['reason']) ?></td>
<td>
<form method="POST" action="actions/rooms/unblock_room.php" class="inline-form" onsubmit="return confirm('Delete?')">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="block_id" value="<?= e($b['id']) ?>">
<button type="submit" class="btn btn-danger btn-sm"><?= $lang == 'ar' ? 'حذف' : 'Delete' ?></button>
</form>
</td>
</tr>
<?php } ?>
</table>
</div>
</div>
</section>
