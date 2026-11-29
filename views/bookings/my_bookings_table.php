<section class="my-bookings-list fade-up">
<?php if(mysqli_num_rows($result) == 0){ ?>
<div class="bookings-empty">
<div class="bookings-empty__icon">HIE</div>
<h2><?= $lang == 'ar' ? 'لا توجد حجوزات بعد' : 'No bookings yet' ?></h2>
<p><?= $lang == 'ar' ? 'ابدأ بحجز قاعة من الصفحة الرئيسية.' : 'Start by reserving a classroom from the dashboard.' ?></p>
<a class="btn" href="dashboard.php"><?= $lang == 'ar' ? 'الذهاب للصفحة الرئيسية' : 'Go to Dashboard' ?></a>
</div>
<?php } else { ?>
<div class="bookings-table-card">
<div class="bookings-table-wrap">
<table class="bookings-table">
<tr>
<th>ID</th>
<th><?= $lang=='ar' ? 'القاعة' : 'Classroom' ?></th>
<th><?= $lang=='ar' ? 'التاريخ' : 'Date' ?></th>
<th><?= $lang=='ar' ? 'الوقت' : 'Time' ?></th>
<th><?= $lang=='ar' ? 'القسم / الفرقة' : 'Department / Level' ?></th>
<th><?= $lang=='ar' ? 'نوع الحجز' : 'Type' ?></th>
<th><?= $lang=='ar' ? 'الحالة' : 'Status' ?></th>
<th><?= $lang=='ar' ? 'الإجراء' : 'Action' ?></th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)) { ?>
<?php
$status = strtolower((string)($row['status'] ?? 'pending'));
$statusClass = in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true) ? $status : 'pending';
$statusLabels = [
    'pending' => $lang == 'ar' ? 'قيد الانتظار' : 'Pending',
    'approved' => $lang == 'ar' ? 'مقبول' : 'Approved',
    'rejected' => $lang == 'ar' ? 'مرفوض' : 'Rejected',
    'cancelled' => $lang == 'ar' ? 'ملغي' : 'Cancelled',
];
$bookingType = $row['booking_type'] ?? 'once';
$bookingTypeLabel = $bookingType === 'weekly'
    ? ($lang == 'ar' ? 'أسبوعي' : 'Weekly')
    : ($lang == 'ar' ? 'مرة واحدة' : 'One Time');
$hasNewUpdate = (int)$row['is_seen'] === 0 && $status !== 'pending';
?>
<tr class="<?= $hasNewUpdate ? 'booking-row-new' : '' ?>" data-booking-status="<?= e($statusClass) ?>">
<td><?= e($row['id']) ?></td>
<td>
<strong><?= e($row['room_name']) ?></strong>
<?php if($hasNewUpdate){ ?>
<span class="new-badge"><?= $lang == 'ar' ? 'جديد' : 'New' ?></span>
<?php } ?>
</td>
<td><?= e($row['date']) ?></td>
<td><?= e(date("h:i A", strtotime($row['start_time']))) ?> - <?= e(date("h:i A", strtotime($row['end_time']))) ?></td>
<td><?= e($row['department'] ?? '-') ?> / <?= e($row['level'] ?? '-') ?></td>
<td><?= e($bookingTypeLabel) ?></td>
<td><span class="status-badge status-<?= e($statusClass) ?>"><?= e($statusLabels[$statusClass]) ?></span></td>
<td>
<?php if($row['status'] == 'pending'){ ?>
<form method="POST" action="actions/bookings/cancel_booking.php" class="inline-form" onsubmit="return confirm('<?= $lang=='ar'?'هل تريد إلغاء الحجز؟':'Cancel this booking?' ?>')">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="booking_id" value="<?= e($row['id']) ?>">
<button type="submit" class="btn btn-danger btn-sm">
<?= $lang=='ar' ? 'إلغاء' : 'Cancel' ?>
</button>
</form>
<?php } else { ?>
<span class="no-action">---</span>
<?php } ?>
</td>
</tr>
<?php } ?>
</table>
</div>
</div>
<?php } ?>
</section>
