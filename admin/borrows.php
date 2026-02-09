<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdmin();

$user = getCurrentUser();
$db = getDB();

// Handle return book
if (isset($_POST['return_book'])) {
    $borrowId = intval($_POST['borrow_id']);
    try {
        $db->beginTransaction();
        
        // Get borrow record
        $stmt = $db->prepare("SELECT * FROM borrow_records WHERE id = ?");
        $stmt->execute([$borrowId]);
        $borrow = $stmt->fetch();
        
        if ($borrow && in_array($borrow['status'], ['borrowed', 'overdue'])) {
            $returnDate = date('Y-m-d');
            $fine = calculateFine($borrow['due_date'], $returnDate);
            
            // Update borrow record
            $stmt = $db->prepare("UPDATE borrow_records SET status = 'returned', return_date = ?, fine_amount = ? WHERE id = ?");
            $stmt->execute([$returnDate, $fine, $borrowId]);
            
            // Update book availability
            $stmt = $db->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
            $stmt->execute([$borrow['book_id']]);
            
            $db->commit();
            setFlashMessage('success', 'Book returned successfully' . ($fine > 0 ? '. Fine: $' . number_format($fine, 2) : ''));
        }
    } catch (PDOException $e) {
        $db->rollBack();
        setFlashMessage('danger', 'Failed to process return');
    }
    redirect('/admin/borrows.php');
}

// Get filter
$filter = sanitize($_GET['filter'] ?? 'all');

// Build query
$query = "SELECT br.*, u.name as user_name, u.email as user_email, b.title as book_title, b.author as book_author
          FROM borrow_records br
          JOIN users u ON br.user_id = u.id
          JOIN books b ON br.book_id = b.id
          WHERE 1=1";
$params = [];

if ($filter === 'active') {
    $query .= " AND br.status IN ('borrowed', 'overdue')";
} elseif ($filter === 'overdue') {
    $query .= " AND br.status = 'overdue'";
} elseif ($filter === 'returned') {
    $query .= " AND br.status = 'returned'";
}

$query .= " ORDER BY br.borrow_date DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$borrows = $stmt->fetchAll();

// Update overdue status
$db->exec("UPDATE borrow_records SET status = 'overdue' WHERE status = 'borrowed' AND due_date < CURDATE()");

$pageTitle = 'Manage Borrows';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4">Manage Borrows</h1>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex gap-2">
                <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">All</a>
                <a href="?filter=active" class="btn <?= $filter === 'active' ? 'btn-primary' : 'btn-outline' ?>">Active</a>
                <a href="?filter=overdue" class="btn <?= $filter === 'overdue' ? 'btn-primary' : 'btn-outline' ?>">Overdue</a>
                <a href="?filter=returned" class="btn <?= $filter === 'returned' ? 'btn-primary' : 'btn-outline' ?>">Returned</a>
            </div>
        </div>
    </div>
    
    <!-- Borrows List -->
    <div class="card">
        <div class="card-header">
            <h3>Borrow Records (<?= count($borrows) ?>)</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Book</th>
                            <th>Author</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Fine</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($borrows as $borrow): ?>
                        <?php
                            $isOverdue = $borrow['status'] === 'overdue';
                            $fine = $borrow['status'] === 'returned' ? $borrow['fine_amount'] : 
                                   ($isOverdue ? calculateFine($borrow['due_date']) : 0);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($borrow['user_name']) ?></td>
                            <td><strong><?= htmlspecialchars($borrow['book_title']) ?></strong></td>
                            <td><?= htmlspecialchars($borrow['book_author']) ?></td>
                            <td><?= formatDate($borrow['borrow_date']) ?></td>
                            <td><?= formatDate($borrow['due_date']) ?></td>
                            <td><?= $borrow['return_date'] ? formatDate($borrow['return_date']) : '-' ?></td>
                            <td>
                                <?php if ($borrow['status'] === 'returned'): ?>
                                    <span class="badge badge-secondary">Returned</span>
                                <?php elseif ($isOverdue): ?>
                                    <span class="badge badge-danger">Overdue</span>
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
                                <?php if (in_array($borrow['status'], ['borrowed', 'overdue'])): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="borrow_id" value="<?= $borrow['id'] ?>">
                                        <button type="submit" name="return_book" class="btn btn-sm btn-success">Mark Returned</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

