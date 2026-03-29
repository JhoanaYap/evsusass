<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

function ensure_seed_user(): void
{
    $pdo = get_db();
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (full_name, email, username, password_hash, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute(['System Administrator', 'admin@evsu.local', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'Admin']);
    }
}

function register_user(string $fullName, string $email, string $username, string $password, string $role = 'Teacher'): array
{
    $errors = [];

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3-30 chars and contain letters/numbers only.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (!in_array($role, ['Admin', 'Teacher'], true)) {
        $errors[] = 'Invalid role selected.';
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('INSERT INTO users (full_name, email, username, password_hash, role) VALUES (?, ?, ?, ?, ?)');

    try {
        $stmt->execute([$fullName, $email, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['Email or username already exists.']];
        }
        return ['ok' => false, 'errors' => ['Unable to register user at this time.']];
    }

    return ['ok' => true, 'errors' => []];
}

function login_user(string $username, string $password): bool
{
    ensure_seed_user();

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, full_name, email, username, password_hash, role FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'username' => $user['username'],
        'role' => $user['role'],
    ];

    session_regenerate_id(true);
    return true;
}

function require_login(): void
{
    if (!isset($_SESSION['user'])) {
        flash('error', 'Please log in first.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_admin(): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== 'Admin') {
        flash('danger', 'Admin access required.');
        header('Location: ' . BASE_URL . '/pages/dashboard.php');
        exit;
    }
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'Admin';
}

function is_teacher(): bool
{
    return (current_user()['role'] ?? '') === 'Teacher';
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
