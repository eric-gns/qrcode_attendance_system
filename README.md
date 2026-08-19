# AttendX — QR Code-Based Event Attendance System

AttendX is a web-based management portal designed to streamline campus or organizational event tracking. By implementing client-side QR code generation alongside live web-camera scanning, the system automates tracking and recording individual timestamps for entries ("Time In") and exits ("Time Out").

## Core Features

- **Dual-Role Dashboards**: Formulated with distinct tracking layers for both Administrators and Students.
- **Dynamic Identity Tokens**: Automatically transforms unique profile metadata into standardized scannable strings via `qrcode.js`.
- **Pass Downloader Module**: Allows users to download their personal gate pass locally as a transparent PNG asset.
- **Smart Gateway Scanner**: Integrated HTML5 webcam-based QR scanner script that dynamically handles single-day tracking, preventing duplicate inputs while processing records seamlessly.
- **Live Activity Logs**: Administrative dashboard automatically updates background statistics via asynchronous AJAX queries.
- **Responsive Layout Architecture**: Elegant UI with global variables mapping seamless Light and Dark style states.

---

## Technical Stack

- **Frontend Core**: HTML5, CSS3, JavaScript (ES6+)
- **Engines & Libraries**: `qrcode.min.js` (Token Generation), `html5-qrcode.min.js` (Webcam Reader)
- **Backend Architecture**: PHP 8.x
- **Database Layer**: MySQL (Structured Relational Database Management)
- **Local Server Engine**: XAMPP (Apache web service & MariaDB compiler)

---

## Application Structure & File Tree

- `db_connect.php` — Establishes a centralized persistent connection driver using `mysqli` object parameters mapped with `utf8mb4` encoding support.
- `login.php` — Secure authentication routing gate verifying distinct database role models against dynamic password crypt hashes.
- `register.php` — Processes information to populate profile registers while dynamically link-checking department dependencies.
- `studentdash.php` — Displays identity records, controls profile variables, updates past transaction arrays, and renders the gate pass canvas.
- `admindash.php` — High-level analytics workspace allowing managers to track real-time attendance changes, monitor event entries, and review records.
- `scanner.php` — Embedded terminal reader utilizing a camera canvas to read student tokens, validate status tags, and commit precise timestamps.
- `logout.php` — Clean session execution script that purges memory traces and safely redirects traffic back to the login terminal.

---

## Database Architecture Blueprint

The application architecture relies on five inter-linked relational tables configured to protect referential integrity using structural foreign key constraints:

```sql
-- 1. Administrative Users Table
CREATE TABLE `admin` (
  `admin_id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`admin_id`)
);

-- 2. Departments Structure
CREATE TABLE `department` (
  `department_id` INT(11) NOT NULL AUTO_INCREMENT,
  `department_name` VARCHAR(255) NOT NULL,
  `parent_id` INT(11) DEFAULT NULL,
  PRIMARY KEY (`department_id`),
  FOREIGN KEY (`parent_id`) REFERENCES `department` (`department_id`) ON DELETE CASCADE
);

-- 3. Student Profile Registry
CREATE TABLE `student` (
  `student_id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_number` VARCHAR(50) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `contact_email` VARCHAR(100) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `course_id` INT(11) DEFAULT NULL,
  `section` VARCHAR(50) DEFAULT NULL,
  `year_level` INT(11) DEFAULT 1,
  `qr_code` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY (`student_number`),
  FOREIGN KEY (`course_id`) REFERENCES `department` (`department_id`) ON DELETE SET NULL
);

-- 4. Hosted Campus Events
CREATE TABLE `event` (
  `event_id` INT(11) NOT NULL AUTO_INCREMENT,
  `event_name` VARCHAR(150) NOT NULL,
  `event_date` DATE NOT NULL,
  `admin_id` INT(11) DEFAULT NULL,
  PRIMARY KEY (`event_id`),
  FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`)
);

-- 5. Transaction Log Records
CREATE TABLE `attendance` (
  `attendance_id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) NOT NULL,
  `event_id` INT(11) NOT NULL,
  `attendance_date` DATE NOT NULL,
  `time_in` TIME DEFAULT NULL,
  `time_out` TIME DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Present',
  PRIMARY KEY (`attendance_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`),
  FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`)
);                                                    