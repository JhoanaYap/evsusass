<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/config.php';

$pdo = get_db();

function pick(array $items, int $index): string
{
    return $items[$index % count($items)];
}

function attendance_status_from_key(string $key): string
{
    $value = crc32($key) % 100;
    if ($value < 78) {
        return 'Present';
    }
    if ($value < 90) {
        return 'Absent';
    }
    if ($value < 97) {
        return 'Late';
    }
    return 'Excused';
}

function dates_for_day(string $day, int $daysBack = 56): array
{
    $result = [];
    $today = new DateTimeImmutable('today');

    for ($i = 0; $i <= $daysBack; $i++) {
        $date = $today->sub(new DateInterval('P' . $i . 'D'));
        if ($date->format('D') === $day) {
            $result[] = $date->format('Y-m-d');
        }
    }

    return $result;
}

$users = [
    ['System Administrator', 'admin@evsu.local', 'admin', 'admin123', 'Admin'],
    ['Teacher One', 'teacher1@evsu.local', 'teacher1', 'teacher123', 'Teacher'],
    ['Teacher Two', 'teacher2@evsu.local', 'teacher2', 'teacher123', 'Teacher'],
    ['Teacher Three', 'teacher3@evsu.local', 'teacher3', 'teacher123', 'Teacher'],
    ['Teacher Four', 'teacher4@evsu.local', 'teacher4', 'teacher123', 'Teacher'],
    ['Teacher Five', 'teacher5@evsu.local', 'teacher5', 'teacher123', 'Teacher'],
    ['Teacher Six', 'teacher6@evsu.local', 'teacher6', 'teacher123', 'Teacher'],
];

$insertUserStmt = $pdo->prepare('INSERT INTO users (full_name, email, username, password_hash, role) VALUES (?, ?, ?, ?, ?)');
$findUserStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
$createdUsers = 0;

foreach ($users as [$fullName, $email, $username, $password, $role]) {
    $findUserStmt->execute([$username, $email]);
    if (!$findUserStmt->fetch()) {
        $insertUserStmt->execute([$fullName, $email, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
        $createdUsers += $insertUserStmt->rowCount();
    }
}

$teacherRows = $pdo->query("SELECT id, username FROM users WHERE role = 'Teacher' ORDER BY id")->fetchAll();
if (!$teacherRows) {
    throw new RuntimeException('No teacher accounts available for demo seeding.');
}

$firstNames = ['Juan', 'Maria', 'Jose', 'Ana', 'Mark', 'Liza', 'Carlo', 'Grace', 'Paolo', 'Ivy', 'Noel', 'Kate', 'Allen', 'Nina', 'Kevin', 'Mia', 'Leo', 'Belle', 'Chris', 'Jessa', 'Ethan', 'Donna', 'Rico', 'Faith', 'Aly', 'Bryan', 'Pam', 'Jude', 'Sheila', 'Celine'];
$middleNames = ['Reyes', 'Lopez', 'Lim', 'Torres', 'Diaz', 'Aquino', 'Bautista', 'Villanueva', 'Sarmiento', 'Cruz', 'Tan', 'Pineda', 'Uy', 'Ong', 'Yu', 'Go', 'Santiago', 'Padilla', 'Magsino', 'Luna', 'Canlas', 'Arce', 'Chua', 'Hilario', 'Atienza', 'Rico', 'Tee', 'Velasco', 'Tiu', 'Rosales'];
$lastNames = ['Santos', 'Dela Cruz', 'Garcia', 'Mendoza', 'Flores', 'Ramos', 'Navarro', 'Castro', 'Reyes', 'Gonzales', 'Rivera', 'Martinez', 'Perez', 'Domingo', 'Salazar', 'Valdez', 'Torres', 'Morales', 'Aguilar', 'Bautista', 'Fernandez', 'Diaz', 'Alvarez', 'Sy', 'Ocampo', 'Serrano', 'Lazaro', 'Manalo', 'Fajardo', 'Silva'];

$insertStudentStmt = $pdo->prepare('INSERT INTO students (student_id, last_name, first_name, middle_name, program, year_level, section, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$checkStudentStmt = $pdo->prepare('SELECT id FROM students WHERE student_id = ? LIMIT 1');

$programs = PROGRAMS;
$yearLevels = YEAR_LEVELS;
$genders = GENDERS;
$createdStudents = 0;

for ($i = 1; $i <= 150; $i++) {
    $studentId = '2026-' . str_pad((string) (20000 + $i), 5, '0', STR_PAD_LEFT);
    $year = pick($yearLevels, $i);
    $sections = YEAR_SECTION_MAP[$year];
    $section = pick($sections, $i + 1);

    $checkStudentStmt->execute([$studentId]);
    if ($checkStudentStmt->fetch()) {
        continue;
    }

    $status = ($i % 13 === 0 || $i % 17 === 0) ? 'Inactive' : 'Active';

    $insertStudentStmt->execute([
        $studentId,
        pick($lastNames, $i),
        pick($firstNames, $i + 2),
        pick($middleNames, $i + 5),
        pick($programs, $i + 3),
        $year,
        $section,
        pick($genders, $i + 4),
        $status,
    ]);
    $createdStudents += $insertStudentStmt->rowCount();
}

$subjectCatalog = [
    'Introduction to Computing',
    'Computer Programming 1',
    'Object-Oriented Programming',
    'Data Structures and Algorithms',
    'Database Management Systems',
    'Web Development',
    'Software Engineering',
    'Operating Systems',
    'Networking Fundamentals',
    'Information Assurance',
    'Principles of Management',
    'Financial Accounting',
    'Business Statistics',
    'Foundations of Education',
    'Curriculum Development',
    'Assessment of Learning',
    'Auditing Principles',
    'Research Methods',
    'Capstone Project 1',
    'Capstone Project 2',
];

$subjectEntries = [];
$subjectIndex = 0;
$subjectCodeNum = 101;

foreach ($teacherRows as $teacherIx => $teacher) {
    foreach (YEAR_LEVELS as $yearIx => $year) {
        $sections = YEAR_SECTION_MAP[$year];
        $section = $sections[($teacherIx + $yearIx) % count($sections)];
        $subjectEntries[] = [
            'SUB' . $subjectCodeNum,
            $subjectCatalog[$subjectIndex % count($subjectCatalog)],
            (int) $teacher['id'],
            $year,
            $section,
        ];
        $subjectCodeNum++;
        $subjectIndex++;
    }
}

$insertSubjectStmt = $pdo->prepare('INSERT INTO subjects (subject_code, subject_name, teacher_id, year_level, section) VALUES (?, ?, ?, ?, ?)');
$checkSubjectStmt = $pdo->prepare('SELECT id FROM subjects WHERE subject_code = ? AND teacher_id = ? LIMIT 1');
$createdSubjects = 0;

foreach ($subjectEntries as [$code, $name, $teacherId, $year, $section]) {
    $checkSubjectStmt->execute([$code, $teacherId]);
    if ($checkSubjectStmt->fetch()) {
        continue;
    }
    $insertSubjectStmt->execute([$code, $name, $teacherId, $year, $section]);
    $createdSubjects += $insertSubjectStmt->rowCount();
}

$subjects = $pdo->query('SELECT id, subject_code FROM subjects ORDER BY id')->fetchAll();

$timeSlots = [
    ['Mon', '07:30:00', '09:00:00'],
    ['Tue', '09:00:00', '10:30:00'],
    ['Wed', '10:30:00', '12:00:00'],
    ['Thu', '13:00:00', '14:30:00'],
    ['Fri', '14:30:00', '16:00:00'],
    ['Sat', '08:00:00', '09:30:00'],
];

$insertScheduleStmt = $pdo->prepare('INSERT INTO schedules (subject_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)');
$checkScheduleStmt = $pdo->prepare('SELECT id FROM schedules WHERE subject_id = ? AND day_of_week = ? AND start_time = ? AND end_time = ? LIMIT 1');
$createdSchedules = 0;

foreach ($subjects as $ix => $subject) {
    $slotA = $timeSlots[$ix % count($timeSlots)];
    $slotB = $timeSlots[($ix + 2) % count($timeSlots)];

    foreach ([$slotA, $slotB] as [$day, $start, $end]) {
        $checkScheduleStmt->execute([(int) $subject['id'], $day, $start, $end]);
        if ($checkScheduleStmt->fetch()) {
            continue;
        }
        $insertScheduleStmt->execute([(int) $subject['id'], $day, $start, $end]);
        $createdSchedules += $insertScheduleStmt->rowCount();
    }
}

$assignClassStmt = $pdo->prepare(
    "INSERT IGNORE INTO student_subjects (student_id, subject_id)
     SELECT s.student_id, ?
     FROM students s
     JOIN subjects sub ON sub.id = ?
     WHERE s.status = 'Active'
       AND s.year_level = sub.year_level
       AND s.section = sub.section"
);

$assignedMappings = 0;
foreach ($subjects as $subject) {
    $subjectId = (int) $subject['id'];
    $assignClassStmt->execute([$subjectId, $subjectId]);
    $assignedMappings += $assignClassStmt->rowCount();
}

$attendanceInsertStmt = $pdo->prepare(
    'INSERT INTO attendance (student_id, subject_id, schedule_id, date, status)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE status = VALUES(status)'
);

$subjectStudentMap = [];
$subjectStudentsRows = $pdo->query('SELECT subject_id, student_id FROM student_subjects ORDER BY subject_id')->fetchAll();
foreach ($subjectStudentsRows as $row) {
    $sid = (int) $row['subject_id'];
    if (!isset($subjectStudentMap[$sid])) {
        $subjectStudentMap[$sid] = [];
    }
    $subjectStudentMap[$sid][] = $row['student_id'];
}

$scheduleRows = $pdo->query('SELECT id, subject_id, day_of_week FROM schedules ORDER BY id')->fetchAll();
$attendanceUpserts = 0;

foreach ($scheduleRows as $schedule) {
    $scheduleId = (int) $schedule['id'];
    $subjectId = (int) $schedule['subject_id'];
    $day = $schedule['day_of_week'];

    $students = $subjectStudentMap[$subjectId] ?? [];
    if (!$students) {
        continue;
    }

    $dates = dates_for_day($day, 56);
    foreach ($dates as $date) {
        foreach ($students as $studentId) {
            $status = attendance_status_from_key($studentId . '|' . $subjectId . '|' . $scheduleId . '|' . $date);
            $attendanceInsertStmt->execute([$studentId, $subjectId, $scheduleId, $date, $status]);
            $attendanceUpserts++;
        }
    }
}

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totalSubjects = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
$totalSchedules = (int) $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();
$totalMappings = (int) $pdo->query('SELECT COUNT(*) FROM student_subjects')->fetchColumn();
$totalAttendance = (int) $pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn();

echo 'Created users: ' . $createdUsers . PHP_EOL;
echo 'Created students: ' . $createdStudents . PHP_EOL;
echo 'Created subjects: ' . $createdSubjects . PHP_EOL;
echo 'Created schedules: ' . $createdSchedules . PHP_EOL;
echo 'Created student-subject mappings: ' . $assignedMappings . PHP_EOL;
echo 'Attendance upserts executed: ' . $attendanceUpserts . PHP_EOL;

echo PHP_EOL . 'Current totals:' . PHP_EOL;
echo '- Users: ' . $totalUsers . PHP_EOL;
echo '- Students: ' . $totalStudents . PHP_EOL;
echo '- Subjects: ' . $totalSubjects . PHP_EOL;
echo '- Schedules: ' . $totalSchedules . PHP_EOL;
echo '- Student-Subject Assignments: ' . $totalMappings . PHP_EOL;
echo '- Attendance Records: ' . $totalAttendance . PHP_EOL;
