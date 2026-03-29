<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/config.php';

$pdo = get_db();

$teacherUsername = 'teacher1';
$teacherEmail = 'teacher1@evsu.local';
$teacherName = 'Teacher One';
$teacherPasswordHash = password_hash('teacher123', PASSWORD_DEFAULT);

$teacherCheck = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
$teacherCheck->execute([$teacherUsername, $teacherEmail]);
$teacherRow = $teacherCheck->fetch();

if (!$teacherRow) {
    $teacherInsert = $pdo->prepare('INSERT INTO users (full_name, email, username, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    $teacherInsert->execute([$teacherName, $teacherEmail, $teacherUsername, $teacherPasswordHash, 'Teacher']);
    $teacherId = (int) $pdo->lastInsertId();
    echo "Created teacher account: {$teacherUsername} / teacher123" . PHP_EOL;
} else {
    $teacherId = (int) $teacherRow['id'];
    echo "Using existing teacher account ID: {$teacherId}" . PHP_EOL;
}

$sampleStudents = [
    ['2026-10001', 'Santos', 'Juan', 'Reyes', 'BSIT', '1st Year', '1A', 'Male', 'Active'],
    ['2026-10002', 'Dela Cruz', 'Maria', 'Lopez', 'BSCS', '1st Year', '1A', 'Female', 'Active'],
    ['2026-10003', 'Garcia', 'Pedro', 'Lim', 'BSEd', '1st Year', '1B', 'Male', 'Active'],
    ['2026-10004', 'Mendoza', 'Ana', 'Torres', 'BSBA', '1st Year', '1B', 'Female', 'Active'],
    ['2026-10005', 'Flores', 'Mark', 'Diaz', 'BSA', '1st Year', '1C', 'Male', 'Active'],
    ['2026-10006', 'Ramos', 'Liza', 'Aquino', 'BSIT', '1st Year', '1C', 'Female', 'Active'],
    ['2026-10007', 'Navarro', 'John', 'Bautista', 'BSCS', '1st Year', '1D', 'Male', 'Active'],
    ['2026-10008', 'Castro', 'Grace', 'Villanueva', 'BSEd', '1st Year', '1D', 'Female', 'Active'],

    ['2026-10009', 'Reyes', 'Paul', 'Sarmiento', 'BSBA', '2nd Year', '2A', 'Male', 'Active'],
    ['2026-10010', 'Gonzales', 'Ivy', 'Cruz', 'BSA', '2nd Year', '2A', 'Female', 'Active'],
    ['2026-10011', 'Rivera', 'Noel', 'Tan', 'BSIT', '2nd Year', '2B', 'Male', 'Active'],
    ['2026-10012', 'Martinez', 'Kate', 'Pineda', 'BSCS', '2nd Year', '2B', 'Female', 'Active'],
    ['2026-10013', 'Perez', 'Allen', 'Uy', 'BSEd', '2nd Year', '2C', 'Male', 'Active'],
    ['2026-10014', 'Domingo', 'Nina', 'Ong', 'BSBA', '2nd Year', '2C', 'Female', 'Active'],
    ['2026-10015', 'Salazar', 'Kevin', 'Yu', 'BSA', '2nd Year', '2D', 'Male', 'Active'],
    ['2026-10016', 'Valdez', 'Mia', 'Go', 'BSIT', '2nd Year', '2D', 'Female', 'Active'],

    ['2026-10017', 'Torres', 'Leo', 'Santiago', 'BSCS', '3rd Year', '3A', 'Male', 'Active'],
    ['2026-10018', 'Morales', 'Belle', 'Padilla', 'BSEd', '3rd Year', '3A', 'Female', 'Active'],
    ['2026-10019', 'Aguilar', 'Chris', 'Magsino', 'BSBA', '3rd Year', '3B', 'Male', 'Active'],
    ['2026-10020', 'Bautista', 'Jessa', 'Luna', 'BSA', '3rd Year', '3B', 'Female', 'Active'],
    ['2026-10021', 'Fernandez', 'Carlo', 'Rosales', 'BSIT', '3rd Year', '3C', 'Male', 'Active'],
    ['2026-10022', 'Diaz', 'Sheila', 'Tiu', 'BSCS', '3rd Year', '3C', 'Female', 'Active'],
    ['2026-10023', 'Alvarez', 'Rico', 'Chua', 'BSEd', '3rd Year', '3D', 'Male', 'Active'],
    ['2026-10024', 'Sy', 'Pam', 'Tee', 'BSBA', '3rd Year', '3D', 'Female', 'Active'],

    ['2026-10025', 'Ocampo', 'Jude', 'Velasco', 'BSA', '4th Year', '4A', 'Male', 'Active'],
    ['2026-10026', 'Serrano', 'Aly', 'Hilario', 'BSIT', '4th Year', '4A', 'Female', 'Active'],
    ['2026-10027', 'Lazaro', 'Bryan', 'Atienza', 'BSCS', '4th Year', '4B', 'Male', 'Inactive'],
    ['2026-10028', 'Manalo', 'Faith', 'Rico', 'BSEd', '4th Year', '4B', 'Female', 'Active'],
    ['2026-10029', 'Fajardo', 'Ethan', 'Canlas', 'BSBA', '4th Year', '4C', 'Male', 'Inactive'],
    ['2026-10030', 'Silva', 'Donna', 'Arce', 'BSA', '4th Year', '4D', 'Female', 'Active'],
];

$studentCheckStmt = $pdo->prepare('SELECT id FROM students WHERE student_id = ? LIMIT 1');
$studentInsertStmt = $pdo->prepare('INSERT INTO students (student_id, last_name, first_name, middle_name, program, year_level, section, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

$insertedStudents = 0;
foreach ($sampleStudents as $student) {
    [$studentId, $lastName, $firstName, $middleName, $program, $yearLevel, $section, $gender, $status] = $student;
    $studentCheckStmt->execute([$studentId]);
    if ($studentCheckStmt->fetch()) {
        continue;
    }

    $studentInsertStmt->execute([
        $studentId,
        $lastName,
        $firstName,
        $middleName,
        $program,
        $yearLevel,
        $section,
        $gender,
        $status,
    ]);
    $insertedStudents++;
}

echo "Inserted students: {$insertedStudents}" . PHP_EOL;

$sampleSubjects = [
    ['IT101', 'Introduction to Computing', '1st Year', '1A'],
    ['CS201', 'Data Structures and Algorithms', '2nd Year', '2B'],
    ['ED301', 'Foundations of Education', '3rd Year', '3C'],
    ['BA401', 'Financial Management', '4th Year', '4D'],
    ['SA305', 'Auditing Principles', '3rd Year', '3A'],
];

$subjectCheckStmt = $pdo->prepare('SELECT id FROM subjects WHERE subject_code = ? AND teacher_id = ? LIMIT 1');
$subjectInsertStmt = $pdo->prepare('INSERT INTO subjects (subject_code, subject_name, teacher_id, year_level, section) VALUES (?, ?, ?, ?, ?)');

$insertedSubjects = 0;
foreach ($sampleSubjects as $subject) {
    [$code, $name, $yearLevel, $section] = $subject;
    $subjectCheckStmt->execute([$code, $teacherId]);
    if ($subjectCheckStmt->fetch()) {
        continue;
    }

    $subjectInsertStmt->execute([$code, $name, $teacherId, $yearLevel, $section]);
    $insertedSubjects++;
}

echo "Inserted subjects: {$insertedSubjects}" . PHP_EOL;

echo 'Sample data seeding complete.' . PHP_EOL;
