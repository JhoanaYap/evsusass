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

$selectedDate = clean_string($_REQUEST['date'] ?? date('Y-m-d'));
$search = clean_string($_GET['search'] ?? '');
$selectedSubjectId = (int) ($_REQUEST['subject_id'] ?? 0);
$selectedScheduleId = (int) ($_REQUEST['schedule_id'] ?? 0);

if (!valid_date($selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$subjectSql = '
    SELECT sub.id, sub.subject_code, sub.subject_name, sub.teacher_id, sub.year_level, sub.section,
           u.full_name AS teacher_name
    FROM subjects sub
    JOIN users u ON u.id = sub.teacher_id
';
$subjectParams = [];
if (!$isAdminUser) {
    $subjectSql .= ' WHERE sub.teacher_id = ?';
    $subjectParams[] = $userId;
}
$subjectSql .= ' ORDER BY sub.subject_code';
$subjectStmt = $pdo->prepare($subjectSql);
$subjectStmt->execute($subjectParams);
$subjects = $subjectStmt->fetchAll();

$selectedSubject = null;
foreach ($subjects as $subject) {
    if ((int) $subject['id'] === $selectedSubjectId) {
        $selectedSubject = $subject;
        break;
    }
}

$scheduleOptions = [];
if ($selectedSubject) {
    $scheduleStmt = $pdo->prepare('SELECT id, day_of_week, start_time, end_time FROM schedules WHERE subject_id = ? ORDER BY FIELD(day_of_week, "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"), start_time');
    $scheduleStmt->execute([$selectedSubjectId]);
    $scheduleOptions = $scheduleStmt->fetchAll();

    if ($selectedScheduleId === 0 && !empty($scheduleOptions)) {
        $selectedScheduleId = (int) $scheduleOptions[0]['id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_string($_POST['action'] ?? '');
    $postedDate = clean_string($_POST['selected_date'] ?? '');
    $postedSubjectId = (int) ($_POST['subject_id'] ?? 0);
    $postedScheduleId = (int) ($_POST['schedule_id'] ?? 0);

    $subjectCheckStmt = $isAdminUser
        ? $pdo->prepare('SELECT id, year_level, section FROM subjects WHERE id = ? LIMIT 1')
        : $pdo->prepare('SELECT id, year_level, section FROM subjects WHERE id = ? AND teacher_id = ? LIMIT 1');
    $subjectCheckStmt->execute($isAdminUser ? [$postedSubjectId] : [$postedSubjectId, $userId]);
    $postSubject = $subjectCheckStmt->fetch();

    if (!$postSubject) {
        flash('danger', 'Invalid subject selection.');
        header('Location: ' . BASE_URL . '/pages/attendance.php');
        exit;
    }

    $scheduleCheckStmt = $pdo->prepare('SELECT id FROM schedules WHERE id = ? AND subject_id = ? LIMIT 1');
    $scheduleCheckStmt->execute([$postedScheduleId, $postedSubjectId]);
    $postSchedule = $scheduleCheckStmt->fetch();
    if (!$postSchedule) {
        flash('danger', 'Invalid schedule selection.');
        header('Location: ' . BASE_URL . '/pages/attendance.php?subject_id=' . urlencode((string) $postedSubjectId));
        exit;
    }

    if (!valid_date($postedDate)) {
        flash('danger', 'Invalid attendance date.');
        header('Location: ' . BASE_URL . '/pages/attendance.php?subject_id=' . urlencode((string) $postedSubjectId));
        exit;
    }

    if ($action === 'reset') {
        $stmt = $pdo->prepare('DELETE FROM attendance WHERE date = ? AND subject_id = ? AND schedule_id = ?');
        $stmt->execute([$postedDate, $postedSubjectId, $postedScheduleId]);
        flash('warning', 'Attendance reset for selected class schedule on ' . $postedDate . '.');
        header('Location: ' . BASE_URL . '/pages/attendance.php?subject_id=' . urlencode((string) $postedSubjectId) . '&schedule_id=' . urlencode((string) $postedScheduleId) . '&date=' . urlencode($postedDate));
        exit;
    }

    if ($action === 'save') {
        $map = $_POST['attendance'] ?? [];
        $stmt = $pdo->prepare('INSERT INTO attendance (student_id, subject_id, schedule_id, date, status) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)');

        foreach ($map as $studentId => $status) {
            $studentId = clean_string((string) $studentId);
            $status = clean_string((string) $status);
            if (!preg_match(STUDENT_ID_PATTERN, $studentId)) {
                continue;
            }
            if (!in_array($status, ATTENDANCE_STATUSES, true)) {
                continue;
            }
            $stmt->execute([$studentId, $postedSubjectId, $postedScheduleId, $postedDate, $status]);
        }

        flash('success', 'Attendance saved successfully.');
        header('Location: ' . BASE_URL . '/pages/attendance.php?subject_id=' . urlencode((string) $postedSubjectId) . '&schedule_id=' . urlencode((string) $postedScheduleId) . '&date=' . urlencode($postedDate));
        exit;
    }
}

$rows = [];
if ($selectedSubject && $selectedScheduleId > 0) {
    $where = ["s.status = 'Active'"];
    $params = [$selectedSubjectId, $selectedDate, $selectedSubjectId, $selectedScheduleId];

    if ($search !== '') {
        $where[] = '(s.student_id LIKE ? OR s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }

    $sql = "
        SELECT s.student_id, s.first_name, s.middle_name, s.last_name, s.program, s.year_level, s.section,
               COALESCE(a.status, 'Absent') AS attendance_status
        FROM students s
        JOIN student_subjects ss ON ss.student_id = s.student_id AND ss.subject_id = ?
        LEFT JOIN attendance a
            ON a.student_id = s.student_id
            AND a.date = ?
            AND a.subject_id = ?
            AND a.schedule_id = ?
        WHERE " . implode(' AND ', $where) . "
        ORDER BY s.student_id
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

$pageTitle = 'Attendance';
$activePage = 'attendance';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card p-3 mb-3">
    <form class="row g-2" method="get">
        <div class="col-md-3">
            <label class="form-label">Subject</label>
            <select class="form-select" name="subject_id" onchange="this.form.submit()" required>
                <option value="0">Select subject</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?php echo h((string) $subject['id']); ?>" <?php echo $selectedSubjectId === (int) $subject['id'] ? 'selected' : ''; ?>>
                        <?php echo h($subject['subject_code'] . ' - ' . $subject['subject_name'] . ' (' . $subject['year_level'] . ' ' . $subject['section'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Class Schedule</label>
            <select class="form-select" name="schedule_id" onchange="this.form.submit()" required>
                <option value="0">Select schedule</option>
                <?php foreach ($scheduleOptions as $schedule): ?>
                    <option value="<?php echo h((string) $schedule['id']); ?>" <?php echo $selectedScheduleId === (int) $schedule['id'] ? 'selected' : ''; ?>>
                        <?php echo h($schedule['day_of_week'] . ' - ' . format_time_range($schedule['start_time'], $schedule['end_time'])); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Date</label>
            <input class="form-control" type="date" name="date" value="<?php echo h($selectedDate); ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Search</label>
            <input class="form-control" type="text" name="search" value="<?php echo h($search); ?>" placeholder="ID or name">
        </div>
        <div class="col-md-1 d-grid align-items-end">
            <button class="btn btn-maroon" type="submit">Load</button>
        </div>
    </form>

    <?php if ($selectedSubject): ?>
        <div class="small text-muted mt-2">
            Class Scope: <?php echo h($selectedSubject['year_level'] . ' / ' . $selectedSubject['section']); ?>
            <?php if ($isAdminUser): ?>
                | Teacher: <?php echo h($selectedSubject['teacher_name']); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-sm btn-outline-success" onclick="setAllAttendance('Present')"><i class="bi bi-check2-circle me-1"></i>Mark All Present</button>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="setAllAttendance('Absent')"><i class="bi bi-x-circle me-1"></i>Mark All Absent</button>
        <button type="button" class="btn btn-sm btn-outline-warning" onclick="setAllAttendance('Late')"><i class="bi bi-clock-history me-1"></i>Mark All Late</button>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setAllAttendance('Excused')"><i class="bi bi-info-circle me-1"></i>Mark All Excused</button>
    </div>

    <form method="post">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="selected_date" value="<?php echo h($selectedDate); ?>">
        <input type="hidden" name="subject_id" value="<?php echo h((string) $selectedSubjectId); ?>">
        <input type="hidden" name="schedule_id" value="<?php echo h((string) $selectedScheduleId); ?>">

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Program</th>
                        <th>Year</th>
                        <th>Section</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?php echo h($row['student_id']); ?></td>
                            <td><?php echo h(full_name($row)); ?></td>
                            <td><?php echo h($row['program']); ?></td>
                            <td><?php echo h($row['year_level']); ?></td>
                            <td><?php echo h($row['section']); ?></td>
                            <td>
                                <select class="form-select attendance-select" name="attendance[<?php echo h($row['student_id']); ?>]">
                                    <?php foreach (ATTENDANCE_STATUSES as $status): ?>
                                        <option value="<?php echo h($status); ?>" <?php echo $row['attendance_status'] === $status ? 'selected' : ''; ?>><?php echo h($status); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-maroon" type="submit" <?php echo (!$selectedSubject || $selectedScheduleId === 0) ? 'disabled' : ''; ?>>Save Attendance</button>
        </div>
    </form>

    <form method="post" class="mt-2" onsubmit="return confirm('Reset all attendance records for this date?');">
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="selected_date" value="<?php echo h($selectedDate); ?>">
        <input type="hidden" name="subject_id" value="<?php echo h((string) $selectedSubjectId); ?>">
        <input type="hidden" name="schedule_id" value="<?php echo h((string) $selectedScheduleId); ?>">
        <button class="btn btn-outline-danger" type="submit" <?php echo (!$selectedSubject || $selectedScheduleId === 0) ? 'disabled' : ''; ?>>Reset Selected Date</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
