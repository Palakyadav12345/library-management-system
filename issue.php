<?php
$pageTitle = 'Issue a Book';
require_once __DIR__ . '/../includes/header.php';
require_admin();

$pdo = db();

$books = $pdo->query(
    'SELECT id, title, author, available_copies
       FROM books
      WHERE available_copies > 0
      ORDER BY title'
)->fetchAll();

$members = $pdo->query(
    "SELECT id, name, email FROM users WHERE role = 'member' ORDER BY name"
)->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $bookId   = (int) ($_POST['book_id'] ?? 0);
    $memberId = (int) ($_POST['user_id'] ?? 0);

    if ($bookId < 1)   $errors[] = 'Please pick a book.';
    if ($memberId < 1) $errors[] = 'Please pick a member.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Lock the book row so two admins cannot hand out the same
            // last copy at the same moment.
            $bookStmt = $pdo->prepare(
                'SELECT title, available_copies FROM books WHERE id = ? FOR UPDATE'
            );
            $bookStmt->execute([$bookId]);
            $book = $bookStmt->fetch();

            if ($book === false) {
                throw new RuntimeException('Selected book no longer exists.');
            }
            if ((int) $book['available_copies'] < 1) {
                throw new RuntimeException('"' . $book['title'] . '" has no copies available right now.');
            }

            $memberStmt = $pdo->prepare(
                "SELECT name FROM users WHERE id = ? AND role = 'member'"
            );
            $memberStmt->execute([$memberId]);
            $memberName = $memberStmt->fetchColumn();
            if ($memberName === false) {
                throw new RuntimeException('Selected member no longer exists.');
            }

            $pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ?')
                ->execute([$bookId]);

            $pdo->prepare(
                "INSERT INTO transactions (book_id, user_id, issue_date, due_date, status)
                 VALUES (?, ?, CURRENT_DATE, CURRENT_DATE + INTERVAL '" . LOAN_DAYS . " days', 'issued')"
            )->execute([$bookId, $memberId]);

            $pdo->commit();

            flash_set(
                'success',
                '"' . $book['title'] . '" issued to ' . $memberName
                . '. Due back in ' . LOAN_DAYS . ' days.'
            );
            redirect('/transactions/index.php?filter=issued');
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
?>
<h1 class="h3 mb-4">Issue a Book</h1>

<div class="card shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        <p class="text-muted">Loans run for <?= LOAN_DAYS ?> days; late returns are fined
            <?= money(FINE_PER_DAY) ?> per day past the due date.</p>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endforeach; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="book_id">Book (only copies on the shelf are listed) *</label>
                <select class="form-select" id="book_id" name="book_id" required>
                    <option value="">— select a book —</option>
                    <?php foreach ($books as $book): ?>
                        <option value="<?= (int) $book['id'] ?>">
                            <?= e($book['title']) ?> · <?= e($book['author']) ?>
                            (<?= (int) $book['available_copies'] ?> available)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$books): ?>
                    <div class="alert alert-warning mt-2 mb-0">
                        No copies of any book are currently available to issue.
                    </div>
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="user_id">Member *</label>
                <select class="form-select" id="user_id" name="user_id" required>
                    <option value="">— select a member —</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?= (int) $member['id'] ?>">
                            <?= e($member['name']) ?> &lt;<?= e($member['email']) ?>&gt;
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Issue Book</button>
                <a href="/transactions/index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
