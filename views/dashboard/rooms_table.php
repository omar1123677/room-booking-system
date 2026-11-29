<div class="rooms-table-wrap fade-up">
<h2 class="dashboard-section-title"><?= $lang=='ar' ? 'القاعات المتاحة' : 'Available Classrooms' ?></h2>

<table class="rooms-table">
<tr>
<th><?= $lang=='ar' ? 'القاعة' : 'Classroom' ?></th>
<th><?= $lang=='ar' ? 'النوع' : 'Type' ?></th>
<th><?= $lang=='ar' ? 'السعة' : 'Capacity' ?></th>
<th><?= $lang=='ar' ? 'الإجراء' : 'Action' ?></th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)) { ?>
<tr>
<td><?= e($row['room_name']) ?></td>
<td><?= e($row['type']) ?></td>
<td><?= e($row['capacity']) ?></td>
<td>
<div class="room-actions">
<a class="book-btn" href="book.php?room_id=<?= e($row['id']) ?>">
<?= $lang=='ar' ? 'حجز' : 'Reserve' ?>
</a>

<?php if($user_role == 'admin'){ ?>
<form method="POST" action="actions/rooms/delete_room.php" class="inline-form" onsubmit="return confirm('Delete this classroom?')">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="room_id" value="<?= e($row['id']) ?>">
<button type="submit" class="delete-btn">
<?= $lang=='ar' ? 'حذف' : 'Delete' ?>
</button>
</form>
<?php } ?>
</div>
</td>
</tr>
<?php } ?>
</table>
</div>
