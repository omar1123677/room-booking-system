CREATE TABLE IF NOT EXISTS bookings (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) DEFAULT NULL,
  room_id INT(11) DEFAULT NULL,
  date DATE DEFAULT NULL,
  start_time TIME DEFAULT NULL,
  end_time TIME DEFAULT NULL,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  department VARCHAR(50) DEFAULT NULL,
  level INT(11) DEFAULT NULL,
  booking_type ENUM('once','weekly') DEFAULT 'once',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS holidays (
  id INT(11) NOT NULL AUTO_INCREMENT,
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  reason VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

