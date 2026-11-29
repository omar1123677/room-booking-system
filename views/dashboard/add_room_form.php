<?php if($user_role == 'admin'){ ?>
<div class="admin-box dashboard-add-room fade-up">
<h3><?= $lang=='ar' ? 'إضافة قاعة' : 'Add New Classroom' ?></h3>

<form method="POST" action="actions/rooms/add_room.php">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="text" name="room_name" placeholder="<?= $lang=='ar' ? 'اسم القاعة' : 'Classroom Name' ?>" required>
<input type="text" name="type" placeholder="<?= $lang=='ar' ? 'النوع' : 'Type' ?>" required>
<input type="number" name="capacity" placeholder="<?= $lang=='ar' ? 'السعة' : 'Capacity' ?>" required>
<button type="submit" name="add_room">
<?= $lang=='ar' ? 'إضافة' : 'Add' ?>
</button>
</form>
</div>
<?php } ?>
