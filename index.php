<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/functions.php';

// Members get their own landing page instead of the admin dashboard.
if (current_user() !== null && current_user()['role'] !== 'admin') {
    redirect('/transactions/my.php');
}

require_once __DIR__ . '/includes/header.php';

$pdo = db();

$stats = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM books)                                        AS total_books,
        (SELECT COALESCE(SUM(available_copies), 0) FROM books)              AS available_copies,
        (SELECT COUNT(*) FROM users WHERE role = \'member\')                AS active_members,
        (SELECT COUNT(*) FROM transactions WHERE status = \'issued\')       AS issued_books,
        (SELECT COUNT(*) FROM transactions
          WHERE status = \'issued\' AND due_date < CURRENT_DATE)            AS overdue_books'
)->fetch();

$overdueStmt = $pdo->query(
    "SELECT t.id, b.title, b.author, u.name AS member_name, t.due_date,
            (CURRENT_DATE - t.due_date) AS days_overdue
       FROM transactions t
       JOIN books b ON b.id = t.book_id
       JOIN users u ON u.id = t.user_id
      WHERE t.status = 'issued' AND t.due_date < CURRENT_DATE
      ORDER BY t.due_date
      LIMIT 5"
);
$overdue = $overdueStmt->fetchAll();

$recentStmt = $pdo->query(
    "SELECT t.id, b.title, u.name AS member_name, t.issue_date, t.due_date,
            t.return_date, t.fine_amount, t.status
       FROM transactions t
       JOIN books b ON b.id = t.book_id
       JOIN users u ON u.id = t.user_id
      ORDER BY t.issue_date DESC, t.id DESC
      LIMIT 6"
);
$recent = $recentStmt->fetchAll();

$cards = [
    ['Total Books',        $stats['total_books'],        'primary', '/books/index.php'],
    ['Available Copies',   $stats['available_copies'],   'success', '/books/index.php'],
    ['Active Members',     $stats['active_members'],     'info',    '/members/index.php'],
    ['Currently Issued',   $stats['issued_books'],       'warning', '/transactions/index.php'],
    ['Overdue Books',      $stats['overdue_books'],      'danger',  '/transactions/index.php?filter=overdue'],
];
?>

<h1 class="h3 mb-4">Dashboard</h1>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $value, $color, $href]): ?>
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= e($href) ?>" class="text-decoration-none">
                <div class="card stat-card border-<?= e($color) ?> h-100">
                    <div class="card-body">
                        <div class="stat-value text-<?= e($color) ?>"><?= (int) $value ?></div>
                        <div class="stat-label"><?= e($label) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-danger text-white">Overdue Loans</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Book</th><th>Member</th><th>Due</th><th>Late</th></tr></thead>
                    <tbody>
                        <?php if (!$overdue): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No overdue loans. 🎉</td></tr>
                        <?php else: foreach ($overdue as $row): ?>
                            <tr>
                                <td><?= e($row['title']) ?><div class="small text-muted"><?= e($row['author']) ?></div></td>
                                <td><?= e($row['member_name']) ?></td>
                                <td><?= e($row['due_date']) ?></td>
                                <td><span class="badge bg-danger"><?= (int) $row['days_overdue'] ?> day<?= ((int) $row['days_overdue']) === 1 ? '' : 's' ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">Recent Activity</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Book</th><th>Member</th><th>Issued</th><th>Status</th><th>Fine</th></tr></thead>
                    <tbody>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td><?= e($row['title']) ?></td>
                                <td><?= e($row['member_name']) ?></td>
                                <td><?= e($row['issue_date']) ?></td>
                                <td>
                                    <?php if ($row['status'] === 'returned'): ?>
                                        <span class="badge bg-secondary">Returned <?= e($row['return_date']) ?></span>
                                    <?php elseif ($row['due_date'] < date('Y-m-d')): ?>
                                        <span class="badge bg-danger">Overdue (due <?= e($row['due_date']) ?>)</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Issued · due <?= e($row['due_date']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= money((float) $row['fine_amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
