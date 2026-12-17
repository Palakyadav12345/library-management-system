<?php
$pageTitle = 'Edit Member';
require_once __DIR__ . '/../includes/header.php';
require_admin();

$errors = [];

$stmt = db()->prepare(
    'SELECT id, name, email, role FROM users WHERE id = ?'
);
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$member = $stmt->fetch();

if ($member === false) {
    flash_set('danger', 'Member not found.');
    redirect('/members/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $member['name']  = trim($_POST['name'] ?? '');
    $member['email'] = trim($_POST['email'] ?? '');
    $member['role']  = ($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';
    $password        = $_POST['password'] ?? '';

    if ($member['name'] === '') $errors[] = 'Name is required.';
    if (!filter_var($member['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($password !== '' && strlen($password) < 6) $errors[] = 'New password must be at least 6 characters.';

    if (!$errors) {
        try {
            if ($password !== '') {
                $update = db()->prepare(
                    'UPDATE users SET name = ?, email = ?, role = ?, password_hash = ? WHERE id = ?'
                );
                $update->execute([
                    $member['name'],
                    strtolower($member['email']),
                    $member['role'],
                    password_hash($password, PASSWORD_DEFAULT),
                    (int) $member['id'],
                ]);
            } else {
                $update = db()->prepare(
                    'UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?'
                );
                $update->execute([
                    $member['name'],
                    strtolower($member['email']),
                    $member['role'],
                    (int) $member['id'],
                ]);
            }
            flash_set('success', 'Member "' . $member['name'] . '" updated.');
            redirect('/members/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                $errors[] = 'That email address belongs to another account.';
            } else {
                throw $e;
            }
        }
    }
}
?>
<h1 class="h3 mb-4">Edit Member</h1>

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
                    <label class="form-label" for="password">New password</label>
                    <input class="form-control" type="password" id="password" name="password" minlength="6"
                           autocomplete="new-password">
                    <div class="form-text">Leave blank to keep the current password.</div>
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
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="/members/index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
