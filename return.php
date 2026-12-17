<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/transactions/index.php');
}
csrf_verify();

$transactionId = (int) ($_POST['id'] ?? 0);
$pdo = db();

try {
    $pdo->beginTransaction();

    // Lock the loan row and its book row together.
    $stmt = $pdo->prepare(
        "SELECT t.id, t.book_id, t.status, t.due_date::text AS due_date, b.title
           FROM transactions t
           JOIN books b ON b.id = t.book_id
          WHERE t.id = ?
            FOR UPDATE OF t, b"
    );
    $stmt->execute([$transactionId]);
    $loan = $stmt->fetch();

    if ($loan === false) {
        throw new RuntimeException('Loan record not found.');
    }
    if ($loan['status'] !== 'issued') {
        throw new RuntimeException('That loan has already been returned.');
    }

    // Days between the due date and today; only positive values count.
    $daysOverdue = max(0, (int) floor(
        (time() - strtotime($loan['due_date'])) / 86400
    ));
    $fine = $daysOverdue * FINE_PER_DAY;

    $pdo->prepare(
        "UPDATE transactions
            SET return_date = CURRENT_DATE,
                fine_amount = ?,
                status = 'returned'
          WHERE id = ?"
    )->execute([$fine, $transactionId]);

    $pdo->prepare(
        'UPDATE books SET available_copies = available_copies + 1 WHERE id = ?'
    )->execute([(int) $loan['book_id']]);

    $pdo->commit();

    if ($fine > 0) {
        flash_set(
            'warning',
            '"' . $loan['title'] . '" returned ' . $daysOverdue
            . ' day(s) late. Fine charged: ' . money($fine) . '.'
        );
    } else {
        flash_set('success', '"' . $loan['title'] . '" returned on time. No fine.');
    }
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', $e->getMessage());
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

redirect('/transactions/index.php');
