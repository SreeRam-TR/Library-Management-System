<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$user = getCurrentUser();
$db = getDB();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND status = 'borrowed'");
$stmt->execute([$user['id']]);
$borrowedCount = $stmt->fetch()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND status = 'returned'");
$stmt->execute([$user['id']]);
$returnedCount = $stmt->fetch()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND status = 'overdue'");
$stmt->execute([$user['id']]);
$overdueCount = $stmt->fetch()['count'];

// Get recent borrowed books
$stmt = $db->prepare("
    SELECT br.*, b.title, b.author, b.cover_image 
    FROM borrow_records br
    JOIN books b ON br.book_id = b.id
    WHERE br.user_id = ? AND br.status IN ('borrowed', 'overdue')
    ORDER BY br.borrow_date DESC
    LIMIT 5
");
$stmt->execute([$user['id']]);
$recentBorrows = $stmt->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/user_header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="dashboard-header">
            <h1>Welcome back, <?= htmlspecialchars($user['name']) ?>! 👋</h1>
            <p class="text-muted">Here's what's happening with your library account</p>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-4">
                <div class="stat-card stat-card-primary">
                    <div class="stat-icon">📚</div>
                    <div class="stat-content">
                        <h3><?= $borrowedCount ?></h3>
                        <p>Currently Borrowed</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card stat-card-success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3><?= $returnedCount ?></h3>
                        <p>Books Returned</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card stat-card-danger">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-content">
                        <h3><?= $overdueCount ?></h3>
                        <p>Overdue Books</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="quick-actions">
                    <a href="/user/books.php" class="action-btn">
                        <span class="action-icon">🔍</span>
                        <span>Browse Books</span>
                    </a>
                    <a href="/user/my-books.php" class="action-btn">
                        <span class="action-icon">📖</span>
                        <span>My Borrowed Books</span>
                    </a>
                    <a href="/user/profile.php" class="action-btn">
                        <span class="action-icon">👤</span>
                        <span>My Profile</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Borrowed Books -->
        <?php if (!empty($recentBorrows)): ?>
        <div class="card">
            <div class="card-header">
                <h3>Currently Borrowed Books</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Author</th>
                                <th>Borrowed Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBorrows as $borrow): ?>
                            <tr>
                                <td><?= htmlspecialchars($borrow['title']) ?></td>
                                <td><?= htmlspecialchars($borrow['author']) ?></td>
                                <td><?= formatDate($borrow['borrow_date']) ?></td>
                                <td><?= formatDate($borrow['due_date']) ?></td>
                                <td>
                                    <?php if ($borrow['status'] === 'overdue'): ?>
                                        <span class="badge badge-danger">Overdue</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center mt-3">
                    <a href="/user/my-books.php" class="btn btn-primary">View All Borrowed Books</a>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="card-body text-center p-5">
                <div style="font-size: 4rem; margin-bottom: 1rem;">📚</div>
                <h3>No Borrowed Books</h3>
                <p class="text-muted">You haven't borrowed any books yet. Start exploring our collection!</p>
                <a href="/user/books.php" class="btn btn-primary mt-3">Browse Books</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/user_footer.php'; ?>

