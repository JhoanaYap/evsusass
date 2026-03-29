<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/../includes/header.php';

$pdo = get_db();
$user = current_user();
$userId = (int) ($user['id'] ?? 0);
$isAdminUser = is_admin();
$today = date('Y-m-d');

$totalStudentsStmt = $isAdminUser
    ? $pdo->query('SELECT COUNT(*) FROM students')
    : $pdo->prepare('SELECT COUNT(*) FROM students s WHERE EXISTS (SELECT 1 FROM subjects sub WHERE sub.teacher_id = ? AND sub.year_level = s.year_level AND sub.section = s.section)');
if (!$isAdminUser) {
    $totalStudentsStmt->execute([$userId]);
}
$totalStudents = (int) $totalStudentsStmt->fetchColumn();

$activeStudentsStmt = $isAdminUser
    ? $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")
    : $pdo->prepare("SELECT COUNT(*) FROM students s WHERE s.status = 'Active' AND EXISTS (SELECT 1 FROM subjects sub WHERE sub.teacher_id = ? AND sub.year_level = s.year_level AND sub.section = s.section)");
if (!$isAdminUser) {
    $activeStudentsStmt->execute([$userId]);
}
$activeStudents = (int) $activeStudentsStmt->fetchColumn();
$totalSubjectsStmt = $isAdminUser
    ? $pdo->query('SELECT COUNT(*) FROM subjects')
    : $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE teacher_id = ?');
if (!$isAdminUser) {
    $totalSubjectsStmt->execute([$userId]);
}
$totalSubjects = (int) $totalSubjectsStmt->fetchColumn();

$totalTeachers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Teacher'")->fetchColumn();

$attendanceSummarySql = '
    SELECT a.status, COUNT(*) AS total
    FROM attendance a
    JOIN subjects sub ON sub.id = a.subject_id
    WHERE a.date = ?
';
$attendanceParams = [$today];
if (!$isAdminUser) {
    $attendanceSummarySql .= ' AND sub.teacher_id = ?';
    $attendanceParams[] = $userId;
}
$attendanceSummarySql .= ' GROUP BY a.status';
$attendanceStmt = $pdo->prepare($attendanceSummarySql);
$attendanceStmt->execute($attendanceParams);

$todaySummary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0];
foreach ($attendanceStmt->fetchAll() as $row) {
    $todaySummary[$row['status']] = (int) $row['total'];
}

?>
<div class="row g-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0">Total Students</h6>
                <span class="stat-icon"><i class="bi bi-people"></i></span>
            </div>
            <h3><?php echo $totalStudents; ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0">Active Students</h6>
                <span class="stat-icon"><i class="bi bi-person-check"></i></span>
            </div>
            <h3><?php echo $activeStudents; ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0">Total Subjects</h6>
                <span class="stat-icon"><i class="bi bi-journal-bookmark"></i></span>
            </div>
            <h3><?php echo $totalSubjects; ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0">Total Teachers</h6>
                <span class="stat-icon"><i class="bi bi-person-video3"></i></span>
            </div>
            <h3><?php echo $totalTeachers; ?></h3>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <?php foreach ($todaySummary as $status => $count): ?>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0"><?php echo h($status); ?> Today</h6>
                    <span class="badge <?php echo h(status_badge_class($status)); ?>"><?php echo h($status); ?></span>
                </div>
                <h3 class="mb-0"><?php echo h((string) $count); ?></h3>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card mt-4 p-4">
    <h5 class="mb-2">Daily Workflow</h5>
    <p class="text-muted mb-0">Manage subjects and schedules first, then record attendance per subject and class schedule. Teachers can only manage classes assigned to them.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
