<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = clean_string($_POST['full_name'] ?? '');
    $email = clean_string($_POST['email'] ?? '');
    $username = clean_string($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $role = clean_string($_POST['role'] ?? 'Teacher');

    $result = register_user($fullName, $email, $username, $password, $role);
    if ($result['ok']) {
        flash('success', 'Account created. You can now sign in.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    flash('danger', implode(' ', $result['errors']));
    header('Location: ' . BASE_URL . '/register.php');
    exit;
}

$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | <?php echo h(APP_NAME); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 20% 10%, #862239 0%, #2a070f 80%);
            padding: 1rem;
        }
        .register-card {
            width: 100%;
            max-width: 520px;
            border-radius: 14px;
            border: 0;
            box-shadow: 0 24px 50px rgba(0, 0, 0, 0.35);
        }
        .btn-maroon {
            background: #7a1026;
            border-color: #7a1026;
            color: #fff;
        }
        .btn-maroon:hover {
            background: #610d1f;
            border-color: #610d1f;
            color: #fff;
        }
    </style>
</head>
<body>
<div class="card register-card p-4">
    <h4 class="mb-1">Create Account</h4>
    <p class="text-muted mb-4">Student Attendance System Registration</p>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo h($flash['type']); ?>"><?php echo h($flash['message']); ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="full_name" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="register_password" name="password" required>
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="register_password" aria-label="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Role</label>
                <select class="form-select" name="role">
                    <option value="Teacher">Teacher</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-maroon" type="submit">Register</button>
            </div>
        </div>
    </form>

    <div class="text-center mt-3">
        <a class="small text-decoration-none" href="<?php echo h(BASE_URL); ?>/login.php">Already have an account? Sign in</a>
    </div>
</div>
<script>
document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.getAttribute('data-toggle-password'));
        const icon = btn.querySelector('i');
        if (!input) {
            return;
        }
        input.type = input.type === 'password' ? 'text' : 'password';
        if (icon) {
            icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }
    });
});
</script>
</body>
</html>
