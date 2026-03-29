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

$fExact = clean_string($_GET['exact_date'] ?? '');
$fFrom = clean_string($_GET['from_date'] ?? '');
$fTo = clean_string($_GET['to_date'] ?? '');
$fStudentId = clean_string($_GET['student_id'] ?? '');
$fName = clean_string($_GET['name'] ?? '');
$fSubjectId = (int) ($_GET['subject_id'] ?? 0);
$fTeacherId = (int) ($_GET['teacher_id'] ?? 0);
$fProgram = clean_string($_GET['program'] ?? 'All');
$fYear = clean_string($_GET['year_level'] ?? 'All');
$fSection = clean_string($_GET['section'] ?? 'All');
$fStatus = clean_string($_GET['status'] ?? 'All');

$where = ['1=1'];
$params = [];

if (!$isAdminUser) {
    $where[] = 'sub.teacher_id = ?';
    $params[] = $userId;
}

if ($fExact !== '' && valid_date($fExact)) {
    $where[] = 'a.date = ?';
    $params[] = $fExact;
}
if ($fFrom !== '' && valid_date($fFrom)) {
    $where[] = 'a.date >= ?';
    $params[] = $fFrom;
}
if ($fTo !== '' && valid_date($fTo)) {
    $where[] = 'a.date <= ?';
    $params[] = $fTo;
}
if ($fStudentId !== '') {
    $where[] = 's.student_id LIKE ?';
    $params[] = '%' . $fStudentId . '%';
}
if ($fName !== '') {
    $where[] = '(s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ?)';
    $like = '%' . $fName . '%';
    array_push($params, $like, $like, $like);
}
if ($fSubjectId > 0) {
    $where[] = 'sub.id = ?';
    $params[] = $fSubjectId;
}
if ($isAdminUser && $fTeacherId > 0) {
    $where[] = 'sub.teacher_id = ?';
    $params[] = $fTeacherId;
}
if (in_array($fProgram, PROGRAMS, true)) {
    $where[] = 's.program = ?';
    $params[] = $fProgram;
}
if (in_array($fYear, YEAR_LEVELS, true)) {
    $where[] = 's.year_level = ?';
    $params[] = $fYear;
}
if ($fSection !== 'All' && $fSection !== '') {
    $where[] = 's.section = ?';
    $params[] = $fSection;
}
if (in_array($fStatus, ATTENDANCE_STATUSES, true)) {
    $where[] = 'a.status = ?';
    $params[] = $fStatus;
}

$sql = '
    SELECT a.date, s.student_id, s.first_name, s.middle_name, s.last_name,
           s.program, s.year_level, s.section, a.status,
           sub.subject_code, sub.subject_name, u.full_name AS teacher_name,
           sch.day_of_week, sch.start_time, sch.end_time
    FROM attendance a
    JOIN students s ON s.student_id = a.student_id
    JOIN subjects sub ON sub.id = a.subject_id
    JOIN schedules sch ON sch.id = a.schedule_id
    JOIN users u ON u.id = sub.teacher_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY a.date DESC, sub.subject_code, sch.start_time, s.student_id
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$summary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0];
foreach ($rows as $row) {
    $summary[$row['status']]++;
}

if (isset($_GET['export']) && $_GET['export'] === '1') {
    $csvRows = [];
    foreach ($rows as $row) {
        $csvRows[] = [
            $row['date'],
            $row['subject_code'],
            $row['subject_name'],
            format_time_range($row['start_time'], $row['end_time']),
            $row['teacher_name'],
            $row['student_id'],
            full_name($row),
            $row['program'],
            $row['year_level'],
            $row['section'],
            $row['status'],
        ];
    }

    csv_download('attendance_report_' . date('Ymd_His') . '.csv', ['Date', 'Subject Code', 'Subject Name', 'Time', 'Teacher', 'Student ID', 'Student Name', 'Program', 'Year', 'Section', 'Status'], $csvRows);
}

$subjectsSql = 'SELECT id, subject_code, subject_name FROM subjects';
$subjectsParams = [];
if (!$isAdminUser) {
    $subjectsSql .= ' WHERE teacher_id = ?';
    $subjectsParams[] = $userId;
}
$subjectsSql .= ' ORDER BY subject_code';
$subjectsStmt = $pdo->prepare($subjectsSql);
$subjectsStmt->execute($subjectsParams);
$subjects = $subjectsStmt->fetchAll();

$teachers = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('Admin', 'Teacher') ORDER BY full_name")->fetchAll();

$sectionOptions = ['All'];
$sectionStmt = $pdo->query('SELECT DISTINCT section FROM students ORDER BY section');
foreach ($sectionStmt->fetchAll() as $row) {
    $sectionOptions[] = $row['section'];
}

$pageTitle = 'Reports';
$activePage = 'reports';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card p-3 mb-3">
    <form class="row g-2" method="get">
        <div class="col-md-2"><input class="form-control" type="date" name="exact_date" value="<?php echo h($fExact); ?>"></div>
        <div class="col-md-2"><input class="form-control" type="date" name="from_date" value="<?php echo h($fFrom); ?>"></div>
        <div class="col-md-2"><input class="form-control" type="date" name="to_date" value="<?php echo h($fTo); ?>"></div>
        <div class="col-md-2"><input class="form-control" type="text" name="student_id" placeholder="Student ID" value="<?php echo h($fStudentId); ?>"></div>
        <div class="col-md-2"><input class="form-control" type="text" name="name" placeholder="Name" value="<?php echo h($fName); ?>"></div>
        <div class="col-md-2">
            <select class="form-select" name="subject_id">
                <option value="0">All Subjects</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?php echo h((string) $subject['id']); ?>" <?php echo $fSubjectId === (int) $subject['id'] ? 'selected' : ''; ?>>
                        <?php echo h($subject['subject_code'] . ' - ' . $subject['subject_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($isAdminUser): ?>
            <div class="col-md-2">
                <select class="form-select" name="teacher_id">
                    <option value="0">All Teachers</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo h((string) $teacher['id']); ?>" <?php echo $fTeacherId === (int) $teacher['id'] ? 'selected' : ''; ?>><?php echo h($teacher['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-md-2">
            <select class="form-select" name="program">
                <option value="All">All Programs</option>
                <?php foreach (PROGRAMS as $program): ?>
                    <option value="<?php echo h($program); ?>" <?php echo $fProgram === $program ? 'selected' : ''; ?>><?php echo h($program); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="year_level">
                <option value="All">All Year</option>
                <?php foreach (YEAR_LEVELS as $year): ?>
                    <option value="<?php echo h($year); ?>" <?php echo $fYear === $year ? 'selected' : ''; ?>><?php echo h($year); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="section">
                <?php foreach ($sectionOptions as $section): ?>
                    <option value="<?php echo h($section); ?>" <?php echo $fSection === $section ? 'selected' : ''; ?>><?php echo h($section); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="status">
                <option value="All">All Status</option>
                <?php foreach (ATTENDANCE_STATUSES as $status): ?>
                    <option value="<?php echo h($status); ?>" <?php echo $fStatus === $status ? 'selected' : ''; ?>><?php echo h($status); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-maroon" type="submit">Apply Filters</button></div>
        <div class="col-md-2 d-grid"><a class="btn btn-outline-secondary" href="<?php echo h(BASE_URL); ?>/pages/reports.php">Show All</a></div>
        <div class="col-md-2 d-grid"><a class="btn btn-outline-success" href="<?php echo h(BASE_URL); ?>/pages/reports.php?<?php echo h(http_build_query(array_merge($_GET, ['export' => 1]))); ?>">Export CSV</a></div>
    </form>
</div>

<div class="row g-2 mb-3">
    <div class="col-md-3"><div class="card p-2 text-center">Present: <strong><?php echo $summary['Present']; ?></strong></div></div>
    <div class="col-md-3"><div class="card p-2 text-center">Absent: <strong><?php echo $summary['Absent']; ?></strong></div></div>
    <div class="col-md-3"><div class="card p-2 text-center">Late: <strong><?php echo $summary['Late']; ?></strong></div></div>
    <div class="col-md-3"><div class="card p-2 text-center">Excused: <strong><?php echo $summary['Excused']; ?></strong></div></div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Subject</th>
                    <th>Time</th>
                    <th>Teacher</th>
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
                        <td><?php echo h($row['date']); ?></td>
                        <td><?php echo h($row['subject_code'] . ' - ' . $row['subject_name']); ?></td>
                        <td><?php echo h($row['day_of_week'] . ' ' . format_time_range($row['start_time'], $row['end_time'])); ?></td>
                        <td><?php echo h($row['teacher_name']); ?></td>
                        <td><?php echo h($row['student_id']); ?></td>
                        <td><?php echo h(full_name($row)); ?></td>
                        <td><?php echo h($row['program']); ?></td>
                        <td><?php echo h($row['year_level']); ?></td>
                        <td><?php echo h($row['section']); ?></td>
                        <td><span class="badge <?php echo h(status_badge_class($row['status'])); ?>"><?php echo h($row['status']); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
