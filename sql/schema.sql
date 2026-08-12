CREATE DATABASE IF NOT EXISTS campus_enroll CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_enroll;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(254) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(100) NOT NULL,
  bio VARCHAR(300) DEFAULT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  mfa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE enrollments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enrol (user_id, course_id),
  CONSTRAINT fk_en_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_en_course FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(254) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ip_time (ip_address, attempted_at),
  KEY idx_email_time (email, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE security_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_type VARCHAR(50) NOT NULL,
  actor VARCHAR(254) NOT NULL,
  details VARCHAR(400) NOT NULL DEFAULT '',
  ip_address VARCHAR(45) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_event_time (event_type, created_at)
) ENGINE=InnoDB;

INSERT INTO courses (code, title) VALUES
  ('CS101', 'Introduction to Secure Coding'),
  ('CS204', 'Web Application Defences'),
  ('CS310', 'Incident Response Practice');