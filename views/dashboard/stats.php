<div class="cards fade-up">
<div class="card">
<h3><?= $lang=='ar' ? 'عدد القاعات' : 'Total Classrooms' ?></h3>
<p><?= e($total_rooms) ?></p>
</div>

<?php if($user_role == 'admin'){ ?>
<div class="card">
<h3><?= $lang=='ar' ? 'عدد الحجوزات' : 'Total Bookings' ?></h3>
<p><?= e($total_bookings) ?></p>
</div>
<?php } ?>
</div>
