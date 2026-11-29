<form method="POST" action="actions/bookings/create_booking.php" class="booking-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="room_id" value="<?= e($room_id) ?>">

<div class="booking-fields-grid">
<div class="booking-field">
<label for="department"><?= $lang=='ar'?'القسم':'Department' ?> <span>*</span></label>
<select id="department" name="department" required>
<option value="computers"><?= $lang=='ar'?'حاسبات':'Computers' ?></option>
<option value="electronics"><?= $lang=='ar'?'إلكترونيات':'Electronics' ?></option>
<option value="communications"><?= $lang=='ar'?'اتصالات':'Communications' ?></option>
<option value="civil"><?= $lang=='ar'?'مدني':'Civil' ?></option>
<option value="architecture"><?= $lang=='ar'?'عمارة':'Architecture' ?></option>
</select>
</div>

<div class="booking-field">
<label for="level"><?= $lang=='ar'?'الفرقة':'Level' ?> <span>*</span></label>
<select id="level" name="level" required>
<option value="1">1</option>
<option value="2">2</option>
<option value="3">3</option>
<option value="4">4</option>
</select>
</div>
</div>

<div class="booking-field">
<label><?= $lang=='ar'?'نوع الحجز':'Booking Type' ?></label>
<div class="booking-type-grid">
<label class="booking-type-card">
<input type="radio" name="booking_type" value="once" checked>
<span><?= $lang=='ar'?'مرة واحدة':'One Time' ?></span>
<small><?= $lang=='ar'?'حجز لتاريخ واحد فقط':'Single date reservation' ?></small>
</label>
<label class="booking-type-card">
<input type="radio" name="booking_type" value="weekly">
<span><?= $lang=='ar'?'أسبوعي':'Weekly' ?></span>
<small><?= $lang=='ar'?'لمدة 4 أسابيع':'For 4 weeks' ?></small>
</label>
</div>
</div>

<div class="booking-field">
<label for="date"><?= $lang=='ar'?'التاريخ':'Date' ?> <span>*</span></label>
<input id="date" type="date" name="date" required>
</div>

<div class="booking-field">
<label><?= $lang=='ar'?'اختر الفترة':'Select Period' ?> <span>*</span></label>
<div class="period-grid booking-period-grid">
<?php foreach($slots as $key=>$slot){ ?>
<?php
$start = $slot["start"];
$end = $slot["end"];
$is_booked = (int)db_value(
    "SELECT COUNT(*) FROM bookings
     WHERE room_id = ?
     AND date = ?
     AND status IN ('pending', 'approved')
     AND (start_time < ? AND end_time > ?)",
    'isss',
    [$room_id, $selected_date, $end, $start]
) > 0;
?>
<label class="period-card booking-period-card <?= $is_booked ? 'booked':'' ?>">
<input type="radio" name="period" value="<?= e($key) ?>" <?= $is_booked ? 'disabled' : '' ?> required>
<div>
<h3><?= e(date("g:i A", strtotime($start))) ?> - <?= e(date("g:i A", strtotime($end))) ?></h3>
<div class="period-status <?= $is_booked ? 'booked-text':'available' ?>">
<?= $is_booked ? ($lang=='ar'?'محجوز':'Booked') : ($lang=='ar'?'متاح':'Available') ?>
</div>
</div>
</label>
<?php } ?>
</div>
</div>

<button type="submit" class="btn booking-submit">
<?= $lang=='ar'?'حجز':'Reserve' ?>
</button>
</form>
