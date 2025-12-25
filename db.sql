/* ==== Tables =========================================================== */

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100)        NOT NULL,
  email       VARCHAR(100) UNIQUE NOT NULL,
  password    VARCHAR(255)        NOT NULL,
  role        ENUM('customer','manager','admin') NOT NULL DEFAULT 'customer',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) UNIQUE NOT NULL,
  type        VARCHAR(50) NOT NULL,
  price       DECIMAL(10,2) NOT NULL,
  status      ENUM('available','booked','maintenance') NOT NULL DEFAULT 'available',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL,
  room_id   INT NOT NULL,
  check_in  DATE NOT NULL,
  check_out DATE NOT NULL,
  guests    INT  NOT NULL DEFAULT 1,
  status    ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_book_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_book_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
  INDEX idx_book_user (user_id),
  INDEX idx_book_room (room_id),
  INDEX idx_book_dates (check_in, check_out)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  method     ENUM('cash','card','mobile') NOT NULL DEFAULT 'cash',
  status     ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  paid_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  INDEX idx_pay_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL,
  subject   VARCHAR(150) NOT NULL,
  message   TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fb_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_fb_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* ==== Seed (idempotent) =============================================== */

/* Admin user (MD5 for now to match your login.php) */
INSERT INTO users (name,email,password,role)
VALUES ('Admin','admin@hotel.com',MD5('admin123'),'admin')
ON DUPLICATE KEY UPDATE email=email;

/* Example customers */
INSERT IGNORE INTO users (id,name,email,password,role) VALUES
  (1001,'Alice','alice@example.com',MD5('alice123'),'customer'),
  (1002,'Bob','bob@example.com',MD5('bob123'),'customer');

/* Rooms */
INSERT INTO rooms (room_number,type,price,status) VALUES
  ('101','Single',1000,'available'),
  ('102','Double',1800,'available'),
  ('201','Deluxe',2500,'available'),
  ('202','Suite',  4200,'maintenance')
ON DUPLICATE KEY UPDATE room_number=room_number;

/* Optional demo bookings (only if none exist) */
INSERT INTO bookings (user_id,room_id,check_in,check_out,guests,status,created_at)
SELECT u.id, r.id, '2025-12-01', '2025-12-03', 2, 'confirmed', NOW()
FROM users u JOIN rooms r
WHERE u.email='alice@example.com' AND r.room_number='101'
  AND NOT EXISTS (SELECT 1 FROM bookings);

/* Optional demo payment for that booking (if none exist) */
INSERT INTO payments (booking_id, amount, method, status, paid_at)
SELECT b.id, 2000, 'cash', 'paid', NOW()
FROM bookings b
WHERE NOT EXISTS (SELECT 1 FROM payments WHERE payments.booking_id=b.id)
LIMIT 1;





