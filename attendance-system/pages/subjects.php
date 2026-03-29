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

$teachers = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'Teacher' OR role = 'Admin' ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_string($_POST['action'] ?? '');

    if ($action === 'subject_add' || $action === 'subject_update') {
        $subjectCode = strtoupper(clean_string($_POST['subject_code'] ?? ''));
        $subjectName = clean_string($_POST['subject_name'] ?? '');
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $yearLevel = clean_string($_POST['year_level'] ?? '');
        $section = clean_string($_POST['section'] ?? '');

        if (!$isAdminUser) {
            $teacherId = $userId;
        }

        $errors = [];
        if ($subjectCode === '' || $subjectName === '') {
            $errors[] = 'Subject code and subject name are required.';
        }
        if (!in_array($yearLevel, YEAR_LEVELS, true)) {
            $errors[] = 'Invalid year level.';
        }
        if (!in_array($section, sections_by_year($yearLevel), true)) {
            $errors[] = 'Invalid section for year level.';
        }
        if ($teacherId <= 0) {
            $errors[] = 'Assigned teacher is required.';
        }

        if ($errors) {
            flash('danger', implode(' ', $errors));
            header('Location: ' . BASE_URL . '/pages/subjects.php');
            exit;
        }

        try {
            if ($action === 'subject_add') {
                $stmt = $pdo->prepare('INSERT INTO subjects (subject_code, subject_name, teacher_id, year_level, section) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$subjectCode, $subjectName, $teacherId, $yearLevel, $section]);
                flash('success', 'Subject added successfully.');
            } else {
                $subjectId = (int) ($_POST['subject_id'] ?? 0);
                if ($isAdminUser) {
                    $stmt = $pdo->prepare('UPDATE subjects SET subject_code = ?, subject_name = ?, teacher_id = ?, year_level = ?, section = ? WHERE id = ?');
                    $stmt->execute([$subjectCode, $subjectName, $teacherId, $yearLevel, $section, $subjectId]);
                } else {
                    $stmt = $pdo->prepare('UPDATE subjects SET subject_code = ?, subject_name = ?, year_level = ?, section = ? WHERE id = ? AND teacher_id = ?');
                    $stmt->execute([$subjectCode, $subjectName, $yearLevel, $section, $subjectId, $userId]);
                }
                flash('success', 'Subject updated successfully.');
            }
        } catch (PDOException $e) {
            flash('danger', $e->getCode() === '23000' ? 'Duplicate subject code for selected teacher.' : 'Unable to save subject.');
        }

        header('Location: ' . BASE_URL . '/pages/subjects.php');
        exit;
    }

    if ($action === 'subject_delete') {
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        if ($isAdminUser) {
            $stmt = $pdo->prepare('DELETE FROM subjects WHERE id = ?');
            $stmt->execute([$subjectId]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM subjects WHERE id = ? AND teacher_id = ?');
            $stmt->execute([$subjectId, $userId]);
        }
        flash('success', 'Subject deleted successfully.');
        header('Location: ' . BASE_URL . '/pages/subjects.php');
        exit;
    }

    if ($action === 'schedule_add') {
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $day = clean_string($_POST['day_of_week'] ?? '');
        $startTime = clean_string($_POST['start_time'] ?? '');
        $endTime = clean_string($_POST['end_time'] ?? '');

        $subjectStmt = $isAdminUser
            ? $pdo->prepare('SELECT id FROM subjects WHERE id = ?')
            : $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND teacher_id = ?');
        $subjectStmt->execute($isAdminUser ? [$subjectId] : [$subjectId, $userId]);

        if (!$subjectStmt->fetch()) {
            flash('danger', 'You cannot assign schedule to this subject.');
            header('Location: ' . BASE_URL . '/pages/subjects.php');
            exit;
        }

        if (!in_array($day, SCHEDULE_DAYS, true) || $startTime === '' || $endTime === '' || $startTime >= $endTime) {
            flash('danger', 'Invalid schedule details. Ensure start time is earlier than end time.');
            header('Location: ' . BASE_URL . '/pages/subjects.php');
            exit;
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO schedules (subject_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)');
            $stmt->execute([$subjectId, $day, $startTime, $endTime]);
            flash('success', 'Schedule added successfully.');
        } catch (PDOException $e) {
            flash('danger', 'Duplicate or invalid schedule entry.');
        }

        header('Location: ' . BASE_URL . '/pages/subjects.php');
        exit;
    }

    if ($action === 'schedule_delete') {
        $scheduleId = (int) ($_POST['schedule_id'] ?? 0);
        if ($isAdminUser) {
            $stmt = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
            $stmt->execute([$scheduleId]);
        } else {
            $stmt = $pdo->prepare('DELETE s FROM schedules s JOIN subjects sub ON sub.id = s.subject_id WHERE s.id = ? AND sub.teacher_id = ?');
            $stmt->execute([$scheduleId, $userId]);
        }
        flash('success', 'Schedule deleted successfully.');
        header('Location: ' . BASE_URL . '/pages/subjects.php');
        exit;
    }

    if ($action === 'assign_subject') {
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $assignMode = clean_string($_POST['assign_mode'] ?? 'class');

        $subjectStmt = $isAdminUser
            ? $pdo->prepare('SELECT id, year_level, section FROM subjects WHERE id = ? LIMIT 1')
            : $pdo->prepare('SELECT id, year_level, section FROM subjects WHERE id = ? AND teacher_id = ? LIMIT 1');
        $subjectStmt->execute($isAdminUser ? [$subjectId] : [$subjectId, $userId]);
        $subject = $subjectStmt->fetch();

        if (!$subject) {
            flash('danger', 'Invalid subject for assignment.');
            header('Location: ' . BASE_URL . '/pages/subjects.php');
            exit;
        }

        if ($assignMode === 'all') {
            $assignStmt = $pdo->prepare("INSERT IGNORE INTO student_subjects (student_id, subject_id) SELECT student_id, ? FROM students WHERE status = 'Active'");
            $assignStmt->execute([$subjectId]);
            flash('success', 'Subject assigned to all active students.');
        } else {
            $assignStmt = $pdo->prepare("INSERT IGNORE INTO student_subjects (student_id, subject_id) SELECT student_id, ? FROM students WHERE year_level = ? AND section = ? AND status = 'Active'");
            $assignStmt->execute([$subjectId, $subject['year_level'], $subject['section']]);
            flash('success', 'Subject assigned to matching class students.');
        }

        header('Location: ' . BASE_URL . '/pages/subjects.php');
        exit;
    }
}

$editSubjectId = (int) ($_GET['edit'] ?? 0);
$subjectFilter = clean_string($_GET['subject'] ?? '');

$where = [];
$params = [];
if (!$isAdminUser) {
    $where[] = 'sub.teacher_id = ?';
    $params[] = $userId;
}
if ($subjectFilter !== '') {
    $where[] = '(sub.subject_name LIKE ? OR sub.subject_code LIKE ?)';
    $like = '%' . $subjectFilter . '%';
    array_push($params, $like, $like);
}

$sql = 'SELECT sub.*, u.full_name AS teacher_name FROM subjects sub JOIN users u ON u.id = sub.teacher_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY sub.subject_code';
$subjectsStmt = $pdo->prepare($sql);
$subjectsStmt->execute($params);
$subjects = $subjectsStmt->fetchAll();

$editableSubject = null;
if ($editSubjectId > 0) {
    $editStmt = $isAdminUser
        ? $pdo->prepare('SELECT * FROM subjects WHERE id = ? LIMIT 1')
        : $pdo->prepare('SELECT * FROM subjects WHERE id = ? AND teacher_id = ? LIMIT 1');
    $editStmt->execute($isAdminUser ? [$editSubjectId] : [$editSubjectId, $userId]);
    $editableSubject = $editStmt->fetch() ?: null;
}

$scheduleSql = '
    SELECT s.id, s.subject_id, s.day_of_week, s.start_time, s.end_time,
           sub.subject_code, sub.subject_name, sub.year_level, sub.section,
           u.full_name AS teacher_name
    FROM schedules s
    JOIN subjects sub ON sub.id = s.subject_id
    JOIN users u ON u.id = sub.teacher_id
';
$scheduleParams = [];
if (!$isAdminUser) {
    $scheduleSql .= ' WHERE sub.teacher_id = ?';
    $scheduleParams[] = $userId;
}
$scheduleSql .= ' ORDER BY sub.subject_code, FIELD(s.day_of_week, "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"), s.start_time';
$scheduleStmt = $pdo->prepare($scheduleSql);
$scheduleStmt->execute($scheduleParams);
$schedules = $scheduleStmt->fetchAll();

$pageTitle = 'Subjects';
$activePage = 'subjects';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card p-3 mb-3">
    <form class="row g-2" method="get">
        <div class="col-md-4">
            <input class="form-control" type="text" name="subject" value="<?php echo h($subjectFilter); ?>" placeholder="Search subject code or name">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-maroon" type="submit">Search</button>
        </div>
        <div class="col-md-2 d-grid">
            <a class="btn btn-outline-secondary" href="<?php echo h(BASE_URL); ?>/pages/subjects.php">Clear</a>
        </div>
    </form>
</div>

<div class="card p-3 mb-3">
    <h5 class="mb-3"><?php echo $editableSubject ? 'Edit Subject' : 'Add Subject'; ?></h5>
    <form class="row g-2" method="post">
        <input type="hidden" name="action" value="<?php echo $editableSubject ? 'subject_update' : 'subject_add'; ?>">
        <input type="hidden" name="subject_id" value="<?php echo h((string) ($editableSubject['id'] ?? '')); ?>">

        <div class="col-md-2">
            <label class="form-label">Subject Code</label>
            <input class="form-control" name="subject_code" required value="<?php echo h($editableSubject['subject_code'] ?? ''); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Subject Name</label>
            <input class="form-control" name="subject_name" required value="<?php echo h($editableSubject['subject_name'] ?? ''); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Year Level</label>
            <select class="form-select" name="year_level" id="subject_year_level" data-section-year-target="subject_section" required>
                <option value="">Select year</option>
                <?php foreach (YEAR_LEVELS as $year): ?>
                    <option value="<?php echo h($year); ?>" <?php echo (($editableSubject['year_level'] ?? '') === $year) ? 'selected' : ''; ?>><?php echo h($year); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Section</label>
            <select class="form-select" name="section" id="subject_section" data-current="<?php echo h($editableSubject['section'] ?? ''); ?>" required>
                <option value="">Select section</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Assigned Teacher</label>
            <select class="form-select" name="teacher_id" <?php echo $isAdminUser ? '' : 'disabled'; ?> required>
                <?php foreach ($teachers as $teacher): ?>
                    <?php $selectedTeacher = (int) ($editableSubject['teacher_id'] ?? $userId) === (int) $teacher['id']; ?>
                    <option value="<?php echo h((string) $teacher['id']); ?>" <?php echo $selectedTeacher ? 'selected' : ''; ?>>
                        <?php echo h($teacher['full_name'] . ' (' . $teacher['username'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!$isAdminUser): ?>
                <input type="hidden" name="teacher_id" value="<?php echo h((string) $userId); ?>">
            <?php endif; ?>
        </div>
        <div class="col-12 d-flex gap-2 mt-3">
            <button class="btn btn-maroon" type="submit"><?php echo $editableSubject ? 'Update Subject' : 'Add Subject'; ?></button>
            <?php if ($editableSubject): ?>
                <a class="btn btn-outline-secondary" href="<?php echo h(BASE_URL); ?>/pages/subjects.php">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card p-3 mb-3">
    <h5 class="mb-3">Subjects</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Year</th>
                    <th>Section</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?php echo h($subject['subject_code']); ?></td>
                        <td><?php echo h($subject['subject_name']); ?></td>
                        <td><?php echo h($subject['teacher_name']); ?></td>
                        <td><?php echo h($subject['year_level']); ?></td>
                        <td><?php echo h($subject['section']); ?></td>
                        <td class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-primary" href="<?php echo h(BASE_URL); ?>/pages/subjects.php?edit=<?php echo h((string) $subject['id']); ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Assign this subject to all active students in the matching class?');">
                                <input type="hidden" name="action" value="assign_subject">
                                <input type="hidden" name="assign_mode" value="class">
                                <input type="hidden" name="subject_id" value="<?php echo h((string) $subject['id']); ?>">
                                <button class="btn btn-sm btn-outline-success" type="submit">Apply to Class</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Assign this subject to ALL active students?');">
                                <input type="hidden" name="action" value="assign_subject">
                                <input type="hidden" name="assign_mode" value="all">
                                <input type="hidden" name="subject_id" value="<?php echo h((string) $subject['id']); ?>">
                                <button class="btn btn-sm btn-success" type="submit">Apply to All</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Delete subject and related schedules/attendance?');">
                                <input type="hidden" name="action" value="subject_delete">
                                <input type="hidden" name="subject_id" value="<?php echo h((string) $subject['id']); ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card p-3 mb-3">
    <h5 class="mb-3">Add Class Schedule</h5>
    <form class="row g-2" method="post">
        <input type="hidden" name="action" value="schedule_add">
        <div class="col-md-4">
            <label class="form-label">Subject</label>
            <select class="form-select" name="subject_id" required>
                <option value="">Select subject</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?php echo h((string) $subject['id']); ?>"><?php echo h($subject['subject_code'] . ' - ' . $subject['subject_name'] . ' (' . $subject['year_level'] . ' ' . $subject['section'] . ')'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Day</label>
            <select class="form-select" name="day_of_week" required>
                <?php foreach (SCHEDULE_DAYS as $day): ?>
                    <option value="<?php echo h($day); ?>"><?php echo h($day); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Start Time</label>
            <input class="form-control" type="time" name="start_time" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">End Time</label>
            <input class="form-control" type="time" name="end_time" required>
        </div>
        <div class="col-md-2 d-grid align-items-end">
            <button class="btn btn-maroon" type="submit">Add Schedule</button>
        </div>
    </form>
</div>

<div class="card p-3">
    <h5 class="mb-3">Class Schedules</h5>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Year/Section</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $schedule): ?>
                    <tr>
                        <td><?php echo h($schedule['subject_code'] . ' - ' . $schedule['subject_name']); ?></td>
                        <td><?php echo h($schedule['teacher_name']); ?></td>
                        <td><?php echo h($schedule['year_level'] . ' / ' . $schedule['section']); ?></td>
                        <td><?php echo h($schedule['day_of_week']); ?></td>
                        <td><?php echo h(format_time_range($schedule['start_time'], $schedule['end_time'])); ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Delete this schedule?');">
                                <input type="hidden" name="action" value="schedule_delete">
                                <input type="hidden" name="schedule_id" value="<?php echo h((string) $schedule['id']); ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
