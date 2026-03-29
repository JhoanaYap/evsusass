<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function schema_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
    $stmt->execute([DB_NAME, $table]);
    return (int) $stmt->fetchColumn() > 0;
}

function schema_column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?');
    $stmt->execute([DB_NAME, $table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function ensure_schema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL DEFAULT '',
            email VARCHAR(120) UNIQUE,
            username VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('Admin', 'Teacher') NOT NULL DEFAULT 'Teacher',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    );

    if (!schema_column_exists($pdo, 'users', 'full_name')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN full_name VARCHAR(120) NOT NULL DEFAULT '' AFTER id");
    }
    if (!schema_column_exists($pdo, 'users', 'email')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email VARCHAR(120) NULL AFTER full_name');
        $pdo->exec('UPDATE users SET email = CONCAT(username, "@local.attendance") WHERE email IS NULL OR email = ""');
        $pdo->exec('ALTER TABLE users ADD UNIQUE KEY uniq_users_email (email)');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS students (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(10) UNIQUE NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            middle_name VARCHAR(100) DEFAULT NULL,
            last_name VARCHAR(100) NOT NULL,
            program ENUM('BSIT', 'BSCS', 'BSEd', 'BSBA', 'BSA') NOT NULL,
            year_level ENUM('1st Year', '2nd Year', '3rd Year', '4th Year') NOT NULL,
            section VARCHAR(20) NOT NULL,
            gender ENUM('Male', 'Female') NOT NULL,
            status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_students_name (last_name, first_name),
            INDEX idx_students_year_section (year_level, section)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject_code VARCHAR(30) NOT NULL,
            subject_name VARCHAR(150) NOT NULL,
            teacher_id INT NOT NULL,
            year_level ENUM('1st Year', '2nd Year', '3rd Year', '4th Year') NOT NULL,
            section VARCHAR(20) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_subject_code_teacher (subject_code, teacher_id),
            CONSTRAINT fk_subject_teacher FOREIGN KEY (teacher_id)
                REFERENCES users(id)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            INDEX idx_subject_teacher (teacher_id),
            INDEX idx_subject_year_section (year_level, section)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS schedules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject_id INT NOT NULL,
            day_of_week ENUM('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat') NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_subject_schedule (subject_id, day_of_week, start_time, end_time),
            CONSTRAINT fk_schedule_subject FOREIGN KEY (subject_id)
                REFERENCES subjects(id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            INDEX idx_schedule_subject (subject_id)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS student_subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(10) NOT NULL,
            subject_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_student_subject (student_id, subject_id),
            CONSTRAINT fk_student_subject_student FOREIGN KEY (student_id)
                REFERENCES students(student_id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            CONSTRAINT fk_student_subject_subject FOREIGN KEY (subject_id)
                REFERENCES subjects(id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            INDEX idx_student_subject_student (student_id),
            INDEX idx_student_subject_subject (subject_id)
        )"
    );

    $shouldRebuildAttendance = false;
    if (schema_table_exists($pdo, 'attendance')) {
        $requiredColumns = ['subject_id', 'schedule_id'];
        foreach ($requiredColumns as $col) {
            if (!schema_column_exists($pdo, 'attendance', $col)) {
                $shouldRebuildAttendance = true;
                break;
            }
        }
    }

    if ($shouldRebuildAttendance) {
        $pdo->exec('DROP TABLE attendance');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(10) NOT NULL,
            subject_id INT NOT NULL,
            schedule_id INT NOT NULL,
            date DATE NOT NULL,
            status ENUM('Present', 'Absent', 'Late', 'Excused') NOT NULL,
            UNIQUE KEY uniq_student_subject_schedule_date (student_id, subject_id, schedule_id, date),
            CONSTRAINT fk_attendance_student FOREIGN KEY (student_id)
                REFERENCES students(student_id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            CONSTRAINT fk_attendance_subject FOREIGN KEY (subject_id)
                REFERENCES subjects(id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            CONSTRAINT fk_attendance_schedule FOREIGN KEY (schedule_id)
                REFERENCES schedules(id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            INDEX idx_attendance_date (date),
            INDEX idx_attendance_student_date (student_id, date),
            INDEX idx_attendance_subject_date (subject_id, date)
        )"
    );

    $initialized = true;
}

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    ensure_schema($pdo);
    return $pdo;
}
