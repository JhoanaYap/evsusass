<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

require_login();

$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$user = current_user();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle); ?> | <?php echo h(APP_NAME); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo h(BASE_URL); ?>/assets/css/style.css">
</head>
<body>
<div class="app-shell d-flex">
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <aside id="sidebar" class="sidebar p-3">
        <div class="brand-wrap mb-4 text-center">
            <img src="<?php echo h(BASE_URL); ?>/assets/images/evsu-logo-ormoc.png" alt="EVSU Ormoc Logo" class="sidebar-logo img-fluid" loading="lazy">
            <div class="brand-title mt-3">EVSU Attendance System</div>
            <div class="brand-subtitle"><?php echo h($user['role'] ?? 'User'); ?>: <?php echo h($user['username'] ?? ''); ?></div>
        </div>
        <nav class="nav flex-column gap-1">
            <a class="nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="<?php echo h(BASE_URL); ?>/pages/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <a class="nav-link <?php echo $activePage === 'students' ? 'active' : ''; ?>" href="<?php echo h(BASE_URL); ?>/pages/students.php"><i class="bi bi-people me-2"></i>Students</a>
            <a class="nav-link <?php echo $activePage === 'subjects' ? 'active' : ''; ?>" href="<?php echo h(BASE_URL); ?>/pages/subjects.php"><i class="bi bi-journal-text me-2"></i>Subjects</a>
            <a class="nav-link <?php echo $activePage === 'attendance' ? 'active' : ''; ?>" href="<?php echo h(BASE_URL); ?>/pages/attendance.php"><i class="bi bi-calendar-check me-2"></i>Attendance</a>
            <a class="nav-link <?php echo $activePage === 'reports' ? 'active' : ''; ?>" href="<?php echo h(BASE_URL); ?>/pages/reports.php"><i class="bi bi-bar-chart-line me-2"></i>Reports</a>
            <a class="nav-link <?php echo $activePage === 'history' ? 'active' : ''; ?>" href="<?php echo h(BASE_URL); ?>/pages/history.php"><i class="bi bi-clock-history me-2"></i>History</a>
            <a class="nav-link" href="<?php echo h(BASE_URL); ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
        </nav>
    </aside>

    <main class="content-area flex-grow-1 p-3 p-md-4">
        <header class="top-header card mb-3 p-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button id="sidebarToggle" class="btn btn-outline-secondary d-lg-none" type="button" aria-label="Toggle menu">
                        <i class="bi bi-list"></i>
                    </button>
                    <img src="<?php echo h(BASE_URL); ?>/assets/images/evsu-logo-ormoc.png" alt="EVSU" class="header-logo" loading="lazy">
                    <div>
                        <div class="top-title"><?php echo h($pageTitle); ?></div>
                        <div class="top-subtitle"><?php echo h(date('l, F j, Y')); ?></div>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn btn-light border user-dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1"></i>
                        <?php echo h($user['username'] ?? 'User'); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <h6 class="dropdown-header"><?php echo h($user['role'] ?? 'User'); ?> Account</h6>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo h(BASE_URL); ?>/pages/history.php">
                                <i class="bi bi-person-vcard me-2"></i>Profile
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?php echo h(BASE_URL); ?>/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo h($flash['type']); ?> alert-dismissible fade show" role="alert">
                <?php echo h($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
