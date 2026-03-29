<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

if (isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

header('Location: ' . BASE_URL . '/login.php');
exit;
