<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/members/index.php');
}
csrf_verify();

$memberId = (int) ($_POST['id'] ?? 0);

$pdo = db();

$stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
$stmt->execute([$memberId]);
$name = $stmt->fetchColumn();

if ($name === false) {
    flash_set('danger', 'Member not found.');
    redirect('/members/index.php');
}

if ($memberId === (int) current_user()['id']) {
    flash_set('warning', 'You cannot delete your own account while logged in.');
    redirect('/members/index.php');
}

$issuedStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM transactions WHERE user_id = ? AND status = 'issued'"
);
$issuedStmt->execute([$memberId]);

if ((int) $issuedStmt->fetchColumn() > 0) {
    flash_set('warning', 'Cannot delete "' . $name . '": the member still has books on loan.');
    redirect('/members/index.php');
}

// Loan history rows cascade automatically (ON DELETE CASCADE).
$delete = $pdo->prepare('DELETE FROM users WHERE id = ?');
$delete->execute([$memberId]);

flash_set('success', 'Member "' . $name . '" deleted.');
redirect('/members/index.php');
