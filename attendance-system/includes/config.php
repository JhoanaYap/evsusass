<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'student_attendance_system');
define('DB_USER', 'root');
define('DB_PASS', '');

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$scriptDirectory = preg_replace('#/pages$#', '', $scriptDirectory);
define('BASE_URL', rtrim($scriptDirectory, '/'));

define('APP_NAME', 'Student Attendance System');
define('STUDENT_ID_PATTERN', '/^\d{4}-\d{5}$/');

define('PROGRAMS', ['BSIT', 'BSCS', 'BSEd', 'BSBA', 'BSA']);
define('YEAR_LEVELS', ['1st Year', '2nd Year', '3rd Year', '4th Year']);
define('GENDERS', ['Male', 'Female']);
define('STUDENT_STATUSES', ['Active', 'Inactive']);
define('ATTENDANCE_STATUSES', ['Present', 'Absent', 'Late', 'Excused']);
define('SCHEDULE_DAYS', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']);

define('YEAR_SECTION_MAP', [
    '1st Year' => ['1A', '1B', '1C', '1D'],
    '2nd Year' => ['2A', '2B', '2C', '2D'],
    '3rd Year' => ['3A', '3B', '3C', '3D'],
    '4th Year' => ['4A', '4B', '4C', '4D'],
]);
