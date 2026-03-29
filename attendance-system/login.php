<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_string($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    try {
        if (login_user($username, $password)) {
            flash('success', 'Welcome back, ' . $username . '.');
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
            exit;
        }
        flash('danger', 'Invalid username or password.');
    } catch (Throwable $e) {
        flash('danger', 'Unable to log in. Check database connection and schema.');
    }

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?php echo h(APP_NAME); ?></title>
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
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            border-radius: 14px;
            border: 0;
            box-shadow: 0 24px 50px rgba(0, 0, 0, 0.35);
        }
        .logo-wrap {
            text-align: center;
            margin-top: 0.35rem;
            margin-bottom: 1.35rem;
        }
        .logo-wrap img {
            width: 124px;
            max-width: 35vw;
            height: auto;
            object-fit: contain;
            image-rendering: auto;
            filter: drop-shadow(0 8px 14px rgba(92, 16, 35, 0.22));
            transition: transform 0.2s ease, filter 0.2s ease;
        }
        .logo-wrap img:hover {
            transform: translateY(-1px) scale(1.02);
            filter: drop-shadow(0 10px 16px rgba(92, 16, 35, 0.26));
        }
        .login-title {
            margin-top: 0.25rem;
            margin-bottom: 0.2rem;
            text-align: center;
            font-weight: 700;
        }
        .login-subtitle {
            text-align: center;
            margin-bottom: 1.4rem;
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
        @media (max-width: 576px) {
            .logo-wrap {
                margin-top: 0.15rem;
                margin-bottom: 1rem;
            }
            .logo-wrap img {
                width: 102px;
                max-width: 42vw;
            }
            .login-subtitle {
                margin-bottom: 1.15rem;
            }
        }
    </style>
</head>
<body>
<div class="card login-card p-4">
    <div class="logo-wrap">
        <img src="<?php echo h(BASE_URL); ?>/assets/images/evsu-logo-ormoc.png" alt="EVSU Ormoc Logo">
    </div>
    <h4 class="login-title">Student Attendance System</h4>
    <p class="text-muted login-subtitle">Admin/Teacher Sign In</p>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo h($flash['type']); ?>"><?php echo h($flash['message']); ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="mb-3">
            <label class="form-label">Email or Username</label>
            <input type="text" class="form-control" name="username" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input type="password" class="form-control" id="login_password" name="password" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="login_password" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <button class="btn btn-maroon w-100" type="submit">Login</button>
    </form>

    <div class="text-center mt-3">
        <a class="small text-decoration-none" href="<?php echo h(BASE_URL); ?>/register.php">Create new account</a>
    </div>

    <div class="small text-muted mt-3">
        Default account on first run: <strong>teacher1</strong> / <strong>teacher123</strong>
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
