ALTER TABLE bookings
MODIFY status ENUM('pending','approved','rejected','cancelled') DEFAULT 'pending';

UPDATE bookings
SET status = 'cancelled'
WHERE status = '' OR status IS NULL;

