<?php
$pageTitle = 'My Books';
require_once __DIR__ . '/../includes/header.php';
require_login();

$user = current_user();

$stmt = db()->prepare(
    'SELECT t.issue_date, t.due_date, t.return_date, t.fine_amount, t.status,
            b.title, b.author
       FROM transactions t
       JOIN books b ON b.id = t.book_id
      WHERE t.user_id = ?
      ORDER BY t.status, t.issue_date DESC, t.id DESC'
);
$stmt->execute([(int) $user['id']]);
$loans = $stmt->fetchAll();

$active = array_values(array_filter(
    $loans,
    fn ($row) => $row['status'] === 'issued'
));
$totalFines = array_sum(array_map(
    fn ($row) => (float) $row['fine_amount'],
    array_filter($loans, fn ($row) => $row['status'] === 'returned')
));
?>
<h1 class="h3 mb-4">My Books</h1>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-value text-warning"><?= count($active) ?></div>
            <div class="stat-label">Books Out</div>
        </div></div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-value text-success"><?= money($totalFines) ?></div>
            <div class="stat-label">Fines Charged</div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white">Loan History</div>
    <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Issued</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th class="text-end">Fine</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$loans): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">
                        You have not borrowed any books yet.
                    </td></tr>
                <?php else: foreach ($loans as $loan): ?>
                    <?php $overdue = $loan['status'] === 'issued' && $loan['due_date'] < date('Y-m-d'); ?>
                    <tr class="<?= $overdue ? 'table-danger' : '' ?>">
                        <td class="fw-semibold"><?= e($loan['title']) ?>
                            <div class="small text-muted"><?= e($loan['author']) ?></div>
                        </td>
                        <td><?= e($loan['issue_date']) ?></td>
                        <td><?= e($loan['due_date']) ?></td>
                        <td>
                            <?php if ($loan['status'] === 'returned'): ?>
                                <span class="badge bg-secondary">Returned <?= e($loan['return_date']) ?></span>
                            <?php elseif ($overdue): ?>
                                <span class="badge bg-danger">Overdue · return ASAP</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">On loan</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= money((float) $loan['fine_amount']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
