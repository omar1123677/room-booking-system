<section class="admin-section fade-up">
<div class="admin-section-head">
<div>
<h2><?= $lang == 'ar' ? 'طلبات الحجز' : 'Booking Requests' ?></h2>
<p><?= $lang == 'ar' ? 'مراجعة وتحديث حالة طلبات الحجز.' : 'Review and update booking request statuses.' ?></p>
</div>
</div>

<div class="admin-table-card">
<div class="admin-table-wrap">
<table class="admin-table">
<tr>
<th>ID</th>
<th><?= $lang == 'ar' ? 'القاعة' : 'Room' ?></th>
<th><?= $lang == 'ar' ? 'المستخدم' : 'User' ?></th>
<th><?= $lang == 'ar' ? 'القسم' : 'Department' ?></th>
<th><?= $lang == 'ar' ? 'المستوى' : 'Level' ?></th>
<th><?= $lang == 'ar' ? 'التاريخ' : 'Date' ?></th>
<th><?= $lang == 'ar' ? 'الحالة' : 'Status' ?></th>
<th><?= $lang == 'ar' ? 'الإجراء' : 'Action' ?></th>
</tr>

<?php if(mysqli_num_rows($result) === 0){ ?>
<tr>
<td colspan="8" class="admin-empty"><?= $lang == 'ar' ? 'لا توجد طلبات حجز حتى الآن.' : 'No booking requests yet.' ?></td>
</tr>
<?php } ?>

<?php while($row = mysqli_fetch_assoc($result)){ ?>
<?php
$status = strtolower((string)($row['status'] ?? 'pending'));
$statusClass = in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true) ? $status : 'pending';
$statusLabels = [
    'pending' => $lang == 'ar' ? 'قيد الانتظار' : 'Pending',
    'approved' => $lang == 'ar' ? 'مقبول' : 'Approved',
    'rejected' => $lang == 'ar' ? 'مرفوض' : 'Rejected',
    'cancelled' => $lang == 'ar' ? 'ملغي' : 'Cancelled',
];
?>
<tr>
<td><?= e($row['id']) ?></td>
<td><?= e($row['room_name']) ?></td>
<td><?= e($row['user_name']) ?></td>
<td><?= e($row['department'] ?? '-') ?></td>
<td><?= e($row['level'] ?? '-') ?></td>
<td><?= e($row['date']) ?></td>
<td><span class="status-badge status-<?= e($statusClass) ?>"><?= e($statusLabels[$statusClass]) ?></span></td>
<td>
<div class="admin-actions">
<?php if($row['status']=='pending'){ ?>
<form method="POST" action="actions/bookings/update_status.php" class="inline-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="booking_id" value="<?= e($row['id']) ?>">
<input type="hidden" name="action" value="approve">
<button type="submit" class="btn btn-success btn-sm"><?= $lang == 'ar' ? 'قبول' : 'Approve' ?></button>
</form>
<form method="POST" action="actions/bookings/update_status.php" class="inline-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="booking_id" value="<?= e($row['id']) ?>">
<input type="hidden" name="action" value="reject">
<button type="submit" class="btn btn-danger btn-sm"><?= $lang == 'ar' ? 'رفض' : 'Reject' ?></button>
</form>
<?php } else { ?>
<form method="POST" action="actions/bookings/update_status.php" class="inline-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="booking_id" value="<?= e($row['id']) ?>">
<input type="hidden" name="action" value="undo">
<button type="submit" class="btn btn-warning btn-sm"><?= $lang == 'ar' ? 'تراجع' : 'Undo' ?></button>
</form>
<?php } ?>
</div>
</td>
</tr>
<?php } ?>
</table>
</div>
</div>
</section>
