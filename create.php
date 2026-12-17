<?php
$pageTitle = 'Add Member';
require_once __DIR__ . '/../includes/header.php';
require_admin();

$errors = [];
$member = ['name' => '', 'email' => '', 'role' => 'member'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $member['name']  = trim($_POST['name'] ?? '');
    $member['email'] = trim($_POST['email'] ?? '');
    $member['role']  = ($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';
    $password        = $_POST['password'] ?? '';

    if ($member['name'] === '')  $errors[] = 'Name is required.';
    if (!filter_var($member['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $member['name'],
                strtolower($member['email']),
                password_hash($password, PASSWORD_DEFAULT),
                $member['role'],
            ]);
            flash_set('success', 'Member "' . $member['name'] . '" added.');
            redirect('/members/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                $errors[] = 'That email address is already registered.';
            } else {
                throw $e;
            }
        }
    }
}
?>
<h1 class="h3 mb-4">Add Member</h1>

<div class="card shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endforeach; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Full name *</label>
                    <input class="form-control" id="name" name="name" value="<?= e($member['name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email *</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e($member['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Password *</label>
                    <input class="form-control" type="password" id="password" name="password" minlength="6" required>
                    <div class="form-text">Minimum 6 characters.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="member" <?= $member['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                        <option value="admin"  <?= $member['role'] === 'admin'  ? 'selected' : '' ?>>Administrator</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save Member</button>
                <a href="/members/index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
