<?php
require_once __DIR__ . '/../includes/functions.php';

// Already logged in? Go straight to the right home page.
if (current_user() !== null) {
    redirect(current_user()['role'] === 'admin' ? '/index.php' : '/transactions/my.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both your email address and password.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user === false) {
            $errors[] = 'Invalid email address or password.';
        } elseif ($user['password_hash'] === 'pending-setup') {
            $errors[] = 'This account has no password yet. Ask the administrator to run "php setup.php" once.';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid email address or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int) $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            flash_set('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($user['role'] === 'admin' ? '/index.php' : '/transactions/my.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="app-body">
<div class="container">
    <div class="card auth-card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-3 text-center">📚 Library Management</h1>
            <?php foreach (flash_take() as $msg): ?>
                <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show">
                    <?= e($msg['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= e($email) ?>" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Log in</button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
