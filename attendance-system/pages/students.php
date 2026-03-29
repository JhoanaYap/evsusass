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

$teacherClassPairs = [];
if (!$isAdminUser) {
    $classStmt = $pdo->prepare('SELECT DISTINCT year_level, section FROM subjects WHERE teacher_id = ?');
    $classStmt->execute([$userId]);
    $teacherClassPairs = $classStmt->fetchAll();
}

$search = clean_string($_GET['search'] ?? '');
$fProgram = clean_string($_GET['program'] ?? 'All');
$fYear = clean_string($_GET['year_level'] ?? 'All');
$fSection = clean_string($_GET['section'] ?? 'All');
$fStatus = clean_string($_GET['status'] ?? 'All');
$sort = clean_string($_GET['sort'] ?? 'student_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_string($_POST['action'] ?? '');

    if ($action === 'delete') {
        $deleteId = clean_string($_POST['student_id'] ?? '');
        if (!preg_match(STUDENT_ID_PATTERN, $deleteId)) {
            flash('danger', 'Invalid student ID.');
            header('Location: ' . BASE_URL . '/pages/students.php');
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM students WHERE student_id = ?');
        $stmt->execute([$deleteId]);
        flash('success', 'Student deleted successfully.');
        header('Location: ' . BASE_URL . '/pages/students.php');
        exit;
    }

    $data = [
        'student_id' => clean_string($_POST['student_id'] ?? ''),
        'first_name' => clean_string($_POST['first_name'] ?? ''),
        'middle_name' => clean_string($_POST['middle_name'] ?? ''),
        'last_name' => clean_string($_POST['last_name'] ?? ''),
        'program' => clean_string($_POST['program'] ?? ''),
        'year_level' => clean_string($_POST['year_level'] ?? ''),
        'section' => clean_string($_POST['section'] ?? ''),
        'gender' => clean_string($_POST['gender'] ?? ''),
        'status' => clean_string($_POST['status'] ?? ''),
    ];

    $errors = [];
    if (!preg_match(STUDENT_ID_PATTERN, $data['student_id'])) {
        $errors[] = 'Student ID must follow YYYY-XXXXX format.';
    }
    if ($data['first_name'] === '' || $data['last_name'] === '') {
        $errors[] = 'First name and last name are required.';
    }
    if (!in_array($data['program'], PROGRAMS, true)) {
        $errors[] = 'Invalid program selected.';
    }
    if (!in_array($data['year_level'], YEAR_LEVELS, true)) {
        $errors[] = 'Invalid year level selected.';
    }
    if (!in_array($data['gender'], GENDERS, true)) {
        $errors[] = 'Invalid gender selected.';
    }
    if (!in_array($data['status'], STUDENT_STATUSES, true)) {
        $errors[] = 'Invalid status selected.';
    }
    if (!in_array($data['section'], sections_by_year($data['year_level']), true)) {
        $errors[] = 'Invalid section for selected year level.';
    }
    if (!$isAdminUser) {
        $allowedClass = false;
        foreach ($teacherClassPairs as $pair) {
            if ($pair['year_level'] === $data['year_level'] && $pair['section'] === $data['section']) {
                $allowedClass = true;
                break;
            }
        }
        if (!$allowedClass) {
            $errors[] = 'Teacher accounts can only manage students in assigned class sections.';
        }
    }

    if ($errors) {
        flash('danger', implode(' ', $errors));
        header('Location: ' . BASE_URL . '/pages/students.php');
        exit;
    }

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO students (student_id, first_name, middle_name, last_name, program, year_level, section, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $data['student_id'],
                $data['first_name'],
                $data['middle_name'] ?: null,
                $data['last_name'],
                $data['program'],
                $data['year_level'],
                $data['section'],
                $data['gender'],
                $data['status'],
            ]);

            $enrollStmt = $pdo->prepare('
                INSERT IGNORE INTO student_subjects (student_id, subject_id)
                SELECT ?, id FROM subjects WHERE year_level = ? AND section = ?
            ');
            $enrollStmt->execute([$data['student_id'], $data['year_level'], $data['section']]);

            flash('success', 'Student added successfully.');
        }

        if ($action === 'update') {
            $originalId = clean_string($_POST['original_student_id'] ?? '');
            $stmt = $pdo->prepare('UPDATE students SET student_id = ?, first_name = ?, middle_name = ?, last_name = ?, program = ?, year_level = ?, section = ?, gender = ?, status = ? WHERE student_id = ?');
            $stmt->execute([
                $data['student_id'],
                $data['first_name'],
                $data['middle_name'] ?: null,
                $data['last_name'],
                $data['program'],
                $data['year_level'],
                $data['section'],
                $data['gender'],
                $data['status'],
                $originalId,
            ]);

            $cleanupStmt = $pdo->prepare('DELETE FROM student_subjects WHERE student_id = ?');
            $cleanupStmt->execute([$data['student_id']]);

            $enrollStmt = $pdo->prepare('
                INSERT IGNORE INTO student_subjects (student_id, subject_id)
                SELECT ?, id FROM subjects WHERE year_level = ? AND section = ?
            ');
            $enrollStmt->execute([$data['student_id'], $data['year_level'], $data['section']]);

            flash('success', 'Student updated successfully.');
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            flash('danger', 'Student ID already exists.');
        } else {
            flash('danger', 'Database error while saving student.');
        }
    }

    header('Location: ' . BASE_URL . '/pages/students.php');
    exit;
}

$where = ['1=1'];
$params = [];

if (!$isAdminUser) {
    if (!$teacherClassPairs) {
        $where[] = '1 = 0';
    } else {
        $pairConditions = [];
        foreach ($teacherClassPairs as $pair) {
            $pairConditions[] = '(year_level = ? AND section = ?)';
            $params[] = $pair['year_level'];
            $params[] = $pair['section'];
        }
        $where[] = '(' . implode(' OR ', $pairConditions) . ')';
    }
}

if ($search !== '') {
    $where[] = '(student_id LIKE ? OR first_name LIKE ? OR middle_name LIKE ? OR last_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($fProgram, PROGRAMS, true)) {
    $where[] = 'program = ?';
    $params[] = $fProgram;
}
if (in_array($fYear, YEAR_LEVELS, true)) {
    $where[] = 'year_level = ?';
    $params[] = $fYear;
}
if ($fSection !== 'All' && $fSection !== '') {
    $where[] = 'section = ?';
    $params[] = $fSection;
}
if (in_array($fStatus, STUDENT_STATUSES, true)) {
    $where[] = 'status = ?';
    $params[] = $fStatus;
}

$orderBy = $sort === 'name' ? 'last_name, first_name, middle_name' : 'student_id';
$sql = 'SELECT * FROM students WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === '1') {
    $csvRows = [];
    foreach ($rows as $row) {
        $csvRows[] = [
            $row['student_id'],
            full_name($row),
            $row['program'],
            $row['year_level'],
            $row['section'],
            $row['gender'],
            $row['status'],
            $row['created_at'],
        ];
    }

    csv_download('students_export_' . date('Ymd_His') . '.csv', ['Student ID', 'Full Name', 'Program', 'Year Level', 'Section', 'Gender', 'Status', 'Created At'], $csvRows);
}

$editId = clean_string($_GET['edit'] ?? '');
$editRow = null;
if ($editId !== '') {
    $editStmt = $pdo->prepare('SELECT * FROM students WHERE student_id = ? LIMIT 1');
    $editStmt->execute([$editId]);
    $editRow = $editStmt->fetch();
}

$pageTitle = 'Students';
$activePage = 'students';
require_once __DIR__ . '/../includes/header.php';

$sectionFilterOptions = ['All'];
if (in_array($fYear, YEAR_LEVELS, true)) {
    $sectionFilterOptions = array_merge($sectionFilterOptions, sections_by_year($fYear));
} else {
    $sectionStmt = $pdo->query('SELECT DISTINCT section FROM students ORDER BY section');
    foreach ($sectionStmt->fetchAll() as $sectionRow) {
        $sectionFilterOptions[] = $sectionRow['section'];
    }
}
?>
<div class="card p-3 mb-3">
    <form class="row g-2" method="get">
        <div class="col-12 col-md-3">
            <input class="form-control" type="text" name="search" placeholder="Search ID or name" value="<?php echo h($search); ?>">
        </div>
        <div class="col-6 col-md-2">
            <select class="form-select" name="program">
                <option value="All">All Programs</option>
                <?php foreach (PROGRAMS as $program): ?>
                    <option value="<?php echo h($program); ?>" <?php echo $fProgram === $program ? 'selected' : ''; ?>><?php echo h($program); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select class="form-select" name="year_level" id="filter_year_level">
                <option value="All">All Year</option>
                <?php foreach (YEAR_LEVELS as $year): ?>
                    <option value="<?php echo h($year); ?>" <?php echo $fYear === $year ? 'selected' : ''; ?>><?php echo h($year); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select class="form-select" name="section" id="filter_section">
                <?php foreach ($sectionFilterOptions as $section): ?>
                    <option value="<?php echo h($section); ?>" <?php echo $fSection === $section ? 'selected' : ''; ?>><?php echo h($section); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-1">
            <select class="form-select" name="status">
                <option value="All">All</option>
                <?php foreach (STUDENT_STATUSES as $status): ?>
                    <option value="<?php echo h($status); ?>" <?php echo $fStatus === $status ? 'selected' : ''; ?>><?php echo h($status); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-1">
            <select class="form-select" name="sort">
                <option value="student_id" <?php echo $sort === 'student_id' ? 'selected' : ''; ?>>ID</option>
                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name</option>
            </select>
        </div>
        <div class="col-6 col-md-1 d-grid">
            <button class="btn btn-maroon" type="submit">Apply</button>
        </div>
        <div class="col-12 col-md-auto">
            <a class="btn btn-outline-secondary" href="<?php echo h(BASE_URL); ?>/pages/students.php">Clear</a>
            <a class="btn btn-outline-success" href="<?php echo h(BASE_URL); ?>/pages/students.php?<?php echo h(http_build_query(array_merge($_GET, ['export' => 1]))); ?>">Export CSV</a>
        </div>
    </form>
</div>

<div class="card p-3 mb-3">
    <h5 class="mb-3"><?php echo $editRow ? 'Edit Student' : 'Add Student'; ?></h5>
    <form class="row g-2" method="post" id="student_form">
        <input type="hidden" name="action" value="<?php echo $editRow ? 'update' : 'add'; ?>">
        <input type="hidden" name="original_student_id" value="<?php echo h($editRow['student_id'] ?? ''); ?>">

        <div class="col-md-2">
            <label class="form-label">Student ID</label>
            <input
                class="form-control"
                id="student_id_input"
                name="student_id"
                required
                value="<?php echo h($editRow['student_id'] ?? ''); ?>"
                placeholder="YYYY-XXXXX"
                pattern="\d{4}-\d{5}"
                maxlength="10"
                inputmode="numeric"
                autocomplete="off"
            >
        </div>
        <div class="col-md-2">
            <label class="form-label">Last Name</label>
            <input class="form-control" name="last_name" required value="<?php echo h($editRow['last_name'] ?? ''); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">First Name</label>
            <input class="form-control" name="first_name" required value="<?php echo h($editRow['first_name'] ?? ''); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Middle Name</label>
            <input class="form-control" name="middle_name" value="<?php echo h($editRow['middle_name'] ?? ''); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Program</label>
            <select class="form-select" name="program" required>
                <?php foreach (PROGRAMS as $program): ?>
                    <option value="<?php echo h($program); ?>" <?php echo (($editRow['program'] ?? '') === $program) ? 'selected' : ''; ?>><?php echo h($program); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Year Level</label>
            <select class="form-select" id="year_level" name="year_level" data-section-year-target="section" required>
                <option value="">Select year</option>
                <?php foreach (YEAR_LEVELS as $year): ?>
                    <option value="<?php echo h($year); ?>" <?php echo (($editRow['year_level'] ?? '') === $year) ? 'selected' : ''; ?>><?php echo h($year); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Section</label>
            <select class="form-select" id="section" name="section" data-current="<?php echo h($editRow['section'] ?? ''); ?>" required>
                <option value="">Select section</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Gender</label>
            <select class="form-select" name="gender" required>
                <?php foreach (GENDERS as $gender): ?>
                    <option value="<?php echo h($gender); ?>" <?php echo (($editRow['gender'] ?? '') === $gender) ? 'selected' : ''; ?>><?php echo h($gender); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" required>
                <?php foreach (STUDENT_STATUSES as $status): ?>
                    <option value="<?php echo h($status); ?>" <?php echo (($editRow['status'] ?? 'Active') === $status) ? 'selected' : ''; ?>><?php echo h($status); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 d-flex gap-2 mt-3">
            <button class="btn btn-maroon" type="submit"><?php echo $editRow ? 'Update Student' : 'Add Student'; ?></button>
            <?php if ($editRow): ?>
                <a class="btn btn-outline-secondary" href="<?php echo h(BASE_URL); ?>/pages/students.php">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Program</th>
                    <th>Year</th>
                    <th>Section</th>
                    <th>Gender</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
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
                        <td><?php echo h($row['gender']); ?></td>
                        <td><span class="badge text-bg-<?php echo $row['status'] === 'Active' ? 'success' : 'secondary'; ?>"><?php echo h($row['status']); ?></span></td>
                        <td><?php echo h($row['created_at']); ?></td>
                        <td class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-primary" href="<?php echo h(BASE_URL); ?>/pages/students.php?<?php echo h(http_build_query(array_merge($_GET, ['edit' => $row['student_id']]))); ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this student? Attendance records will also be deleted.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="student_id" value="<?php echo h($row['student_id']); ?>">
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
