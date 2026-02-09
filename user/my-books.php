<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$user = getCurrentUser();
$db = getDB();

// Get borrowed books
$stmt = $db->prepare("
    SELECT br.*, b.title, b.author, b.publisher, b.cover_image 
    FROM borrow_records br
    JOIN books b ON br.book_id = b.id
    WHERE br.user_id = ?
    ORDER BY br.borrow_date DESC
");
$stmt->execute([$user['id']]);
$borrowedBooks = $stmt->fetchAll();

// Separate by status
$activeBorrows = array_filter($borrowedBooks, fn($b) => in_array($b['status'], ['borrowed', 'overdue']));
$returnedBooks = array_filter($borrowedBooks, fn($b) => $b['status'] === 'returned');

$pageTitle = 'My Borrowed Books';
include __DIR__ . '/../includes/user_header.php';
?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4">My Borrowed Books</h1>
    
    <!-- Active Borrows -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Currently Borrowed (<?= count($activeBorrows) ?>)</h3>
        </div>
        <div class="card-body">
            <?php if (!empty($activeBorrows)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Author</th>
                                <th>Borrowed Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Fine</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeBorrows as $borrow): ?>
                            <?php
                                $isOverdue = strtotime($borrow['due_date']) < strtotime(date('Y-m-d'));
                                $daysLeft = daysBetween(date('Y-m-d'), $borrow['due_date']);
                                $fine = $isOverdue ? calculateFine($borrow['due_date']) : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($borrow['title']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($borrow['author']) ?></td>
                                <td><?= formatDate($borrow['borrow_date']) ?></td>
                                <td><?= formatDate($borrow['due_date']) ?></td>
                                <td>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge badge-danger">Overdue</span>
                                    <?php elseif ($daysLeft <= 3): ?>
                                        <span class="badge badge-warning">Due Soon</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($fine > 0): ?>
                                        <span class="text-danger">$<?= number_format($fine, 2) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">$0.00</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="/user/book-details.php?id=<?= $borrow['book_id'] ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center p-4">
                    <p class="text-muted">You don't have any active borrowed books</p>
                    <a href="/user/books.php" class="btn btn-primary mt-2">Browse Books</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Returned Books -->
    <div class="card">
        <div class="card-header">
            <h3>Borrowing History (<?= count($returnedBooks) ?>)</h3>
        </div>
        <div class="card-body">
            <?php if (!empty($returnedBooks)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Author</th>
                                <th>Borrowed Date</th>
                                <th>Returned Date</th>
                                <th>Fine Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($returnedBooks as $borrow): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($borrow['title']) ?></strong></td>
                                <td><?= htmlspecialchars($borrow['author']) ?></td>
                                <td><?= formatDate($borrow['borrow_date']) ?></td>
                                <td><?= formatDate($borrow['return_date']) ?></td>
                                <td>
                                    <?php if ($borrow['fine_amount'] > 0): ?>
                                        <span class="text-danger">$<?= number_format($borrow['fine_amount'], 2) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">$0.00</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center p-4">
                    <p class="text-muted">No borrowing history yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/user_footer.php'; ?>

