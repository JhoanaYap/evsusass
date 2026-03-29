<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$pdo = get_db();
$user = current_user();
$userId = (int) ($user['id'] ?? 0);
$isAdminUser = is_admin();
$search = clean_string($_GET['search'] ?? '');
$selectedStudentId = clean_string($_GET['student_id'] ?? '');

$students = [];
if ($search !== '') {
    $sql = 'SELECT student_id, first_name, middle_name, last_name, program, year_level, section, status FROM students WHERE (student_id LIKE ? OR first_name LIKE ? OR middle_name LIKE ? OR last_name LIKE ?)';
    $params = [];
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);

    if (!$isAdminUser) {
        $sql .= ' AND EXISTS (SELECT 1 FROM subjects sub WHERE sub.teacher_id = ? AND sub.year_level = students.year_level AND sub.section = students.section)';
        $params[] = $userId;
    }

    $sql .= ' ORDER BY student_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
}

$student = null;
$history = [];
$totals = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0];
$attendancePercent = 0.0;
$subjectSummary = [];

if ($selectedStudentId !== '') {
    $studentSql = 'SELECT student_id, first_name, middle_name, last_name, program, year_level, section, status FROM students WHERE student_id = ?';
    $studentParams = [$selectedStudentId];
    if (!$isAdminUser) {
        $studentSql .= ' AND EXISTS (SELECT 1 FROM subjects sub WHERE sub.teacher_id = ? AND sub.year_level = students.year_level AND sub.section = students.section)';
        $studentParams[] = $userId;
    }
    $studentSql .= ' LIMIT 1';
    $studentStmt = $pdo->prepare($studentSql);
    $studentStmt->execute($studentParams);
    $student = $studentStmt->fetch();

    if ($student) {
        $historySql = '
            SELECT a.date, a.status, sub.subject_code, sub.subject_name, sch.day_of_week, sch.start_time, sch.end_time
            FROM attendance a
            JOIN subjects sub ON sub.id = a.subject_id
            JOIN schedules sch ON sch.id = a.schedule_id
            WHERE a.student_id = ?
        ';
        $historyParams = [$selectedStudentId];
        if (!$isAdminUser) {
            $historySql .= ' AND sub.teacher_id = ?';
            $historyParams[] = $userId;
        }
        $historySql .= ' ORDER BY a.date DESC, sub.subject_code, sch.start_time';
        $historyStmt = $pdo->prepare($historySql);
        $historyStmt->execute($historyParams);
        $history = $historyStmt->fetchAll();

        foreach ($history as $item) {
            $totals[$item['status']]++;

            $subjectKey = $item['subject_code'] . ' - ' . $item['subject_name'];
            if (!isset($subjectSummary[$subjectKey])) {
                $subjectSummary[$subjectKey] = ['total' => 0, 'present' => 0];
            }
            $subjectSummary[$subjectKey]['total']++;
            if ($item['status'] === 'Present') {
                $subjectSummary[$subjectKey]['present']++;
            }
        }

        $totalRecords = count($history);
        $attendancePercent = $totalRecords > 0 ? ($totals['Present'] / $totalRecords) * 100 : 0.0;
    }
}

$pageTitle = 'Student History';
$activePage = 'history';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card p-3 mb-3">
    <form class="row g-2" method="get">
        <div class="col-md-5">
            <input class="form-control" type="text" name="search" placeholder="Search by student ID or name" value="<?php echo h($search); ?>">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-maroon" type="submit">Search</button>
        </div>
    </form>

    <?php if ($students): ?>
        <div class="table-responsive mt-3">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Program</th>
                        <th>Year</th>
                        <th>Section</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $row): ?>
                        <tr>
                            <td><?php echo h($row['student_id']); ?></td>
                            <td><?php echo h(full_name($row)); ?></td>
                            <td><?php echo h($row['program']); ?></td>
                            <td><?php echo h($row['year_level']); ?></td>
                            <td><?php echo h($row['section']); ?></td>
                            <td><?php echo h($row['status']); ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?php echo h(BASE_URL); ?>/pages/history.php?<?php echo h(http_build_query(['search' => $search, 'student_id' => $row['student_id']])); ?>">View History</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($student): ?>
    <div class="row g-2 mb-3">
        <div class="col-md-2"><div class="card p-2 text-center">Present: <strong><?php echo $totals['Present']; ?></strong></div></div>
        <div class="col-md-2"><div class="card p-2 text-center">Absent: <strong><?php echo $totals['Absent']; ?></strong></div></div>
        <div class="col-md-2"><div class="card p-2 text-center">Late: <strong><?php echo $totals['Late']; ?></strong></div></div>
        <div class="col-md-2"><div class="card p-2 text-center">Excused: <strong><?php echo $totals['Excused']; ?></strong></div></div>
        <div class="col-md-4"><div class="card p-2 text-center">Attendance %: <strong><?php echo number_format($attendancePercent, 2); ?>%</strong></div></div>
    </div>

    <div class="card p-3">
        <h5 class="mb-2"><?php echo h($student['student_id']); ?> - <?php echo h(full_name($student)); ?></h5>
        <?php if ($subjectSummary): ?>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Present</th>
                            <th>Total</th>
                            <th>Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjectSummary as $subjectName => $stats): ?>
                            <tr>
                                <td><?php echo h($subjectName); ?></td>
                                <td><?php echo h((string) $stats['present']); ?></td>
                                <td><?php echo h((string) $stats['total']); ?></td>
                                <td><?php echo h(number_format(($stats['present'] / max(1, $stats['total'])) * 100, 2)); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <tr>
                            <td><?php echo h($item['subject_code'] . ' - ' . $item['subject_name']); ?></td>
                            <td><?php echo h($item['date']); ?></td>
                            <td><?php echo h($item['day_of_week'] . ' ' . format_time_range($item['start_time'], $item['end_time'])); ?></td>
                            <td><span class="badge <?php echo h(status_badge_class($item['status'])); ?>"><?php echo h($item['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
