-- Course Enrollment System
-- Database schema for the existing PHP application.
-- Import this file in phpMyAdmin or run: mysql -u root -p < database/database.sql

CREATE DATABASE IF NOT EXISTS course_enrollment_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE course_enrollment_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(20) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_course_price CHECK (price >= 0),
  INDEX idx_courses_status (status)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  status ENUM('pending','active','cancelled') NOT NULL DEFAULT 'pending',
  enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_student_course UNIQUE (student_id, course_id),
  CONSTRAINT fk_enrollment_student FOREIGN KEY (student_id)
    REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_enrollment_course FOREIGN KEY (course_id)
    REFERENCES courses(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_enrollments_status (status),
  INDEX idx_enrollments_course (course_id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enrollment_id INT UNSIGNED NOT NULL,
  provider ENUM('paystack','mpesa') NOT NULL,
  reference VARCHAR(100) NOT NULL UNIQUE,
  amount DECIMAL(10,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'KES',
  status ENUM('pending','successful','failed') NOT NULL DEFAULT 'pending',
  transaction_id VARCHAR(120) DEFAULT NULL,
  payment_response LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_payment_amount CHECK (amount > 0),
  CONSTRAINT fk_payment_enrollment FOREIGN KEY (enrollment_id)
    REFERENCES enrollments(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_payments_enrollment (enrollment_id),
  INDEX idx_payments_status (status),
  INDEX idx_payments_transaction (transaction_id),
  INDEX idx_payments_provider_status (provider, status)
) ENGINE=InnoDB;

-- Sample courses. The application charges KSh 1.00 per enrollment.
INSERT INTO courses (title, description, price, status) VALUES
('Computer Applications', 'Introduction to computer fundamentals and office productivity tools.', 1.00, 'available'),
('Web Development', 'Learn the foundations of HTML, CSS, JavaScript and PHP.', 1.00, 'available'),
('Database Management', 'Introduction to relational databases, SQL and MySQL.', 1.00, 'available');

-- Create the first administrator securely:
-- 1. Generate a password hash using PHP:
--    php -r "echo password_hash('ChooseYourOwnPassword', PASSWORD_DEFAULT), PHP_EOL;"
-- 2. Replace the placeholder below with the generated hash, then run:
-- INSERT INTO users (full_name,email,phone,password,role)
-- VALUES ('System Administrator','admin@example.com','0712345678','PASTE_HASH_HERE','admin');

-- Useful administration queries:
-- Registered students:
-- SELECT id, full_name, email, phone, created_at FROM users WHERE role='student' ORDER BY created_at DESC;
-- Enrollment and payment report:
-- SELECT e.id, u.full_name, c.title, e.status AS enrollment_status,
--        p.provider, p.reference, p.amount, p.currency, p.status AS payment_status
-- FROM enrollments e
-- JOIN users u ON u.id=e.student_id
-- JOIN courses c ON c.id=e.course_id
-- LEFT JOIN payments p ON p.enrollment_id=e.id
-- ORDER BY e.enrolled_at DESC;
-- Payment totals:
-- SELECT provider, status, COUNT(*) AS transactions, SUM(amount) AS total_amount
-- FROM payments GROUP BY provider, status;
