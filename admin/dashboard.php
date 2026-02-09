<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdmin();

$user = getCurrentUser();
$db = getDB();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$totalUsers = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM books");
$totalBooks = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM borrow_records WHERE status = 'borrowed'");
$activeBorrows = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM borrow_records WHERE status = 'overdue'");
$overdueBooks = $stmt->fetch()['count'];

$stmt = $db->query("SELECT SUM(available_copies) as count FROM books");
$availableBooks = $stmt->fetch()['count'] ?? 0;

// Get recent borrows
$stmt = $db->query("
    SELECT br.*, u.name as user_name, u.email as user_email, b.title as book_title, b.author as book_author
    FROM borrow_records br
    JOIN users u ON br.user_id = u.id
    JOIN books b ON br.book_id = b.id
    WHERE br.status IN ('borrowed', 'overdue')
    ORDER BY br.borrow_date DESC
    LIMIT 10
");
$recentBorrows = $stmt->fetchAll();

// Get overdue books
$stmt = $db->query("
    SELECT br.*, u.name as user_name, u.email as user_email, b.title as book_title
    FROM borrow_records br
    JOIN users u ON br.user_id = u.id
    JOIN books b ON br.book_id = b.id
    WHERE br.status = 'overdue'
    ORDER BY br.due_date ASC
");
$overdueList = $stmt->fetchAll();

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="dashboard-header">
            <h1>Admin Dashboard 👨‍💼</h1>
            <p class="text-muted">Library Management Overview</p>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-3">
                <div class="stat-card stat-card-primary">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3><?= $totalUsers ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="stat-card stat-card-success">
                    <div class="stat-icon">📚</div>
                    <div class="stat-content">
                        <h3><?= $totalBooks ?></h3>
                        <p>Total Books</p>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="stat-card stat-card-warning">
                    <div class="stat-icon">📖</div>
                    <div class="stat-content">
                        <h3><?= $activeBorrows ?></h3>
                        <p>Active Borrows</p>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="stat-card stat-card-danger">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-content">
                        <h3><?= $overdueBooks ?></h3>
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
                    <a href="/admin/books.php?action=add" class="action-btn">
                        <span class="action-icon">➕</span>
                        <span>Add New Book</span>
                    </a>
                    <a href="/admin/books.php" class="action-btn">
                        <span class="action-icon">📚</span>
                        <span>Manage Books</span>
                    </a>
                    <a href="/admin/users.php" class="action-btn">
                        <span class="action-icon">👥</span>
                        <span>Manage Users</span>
                    </a>
                    <a href="/admin/borrows.php" class="action-btn">
                        <span class="action-icon">📋</span>
                        <span>View Borrows</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Overdue Books Alert -->
        <?php if (!empty($overdueList)): ?>
        <div class="card mb-4">
            <div class="card-header bg-danger text-white">
                <h3>⚠️ Overdue Books (<?= count($overdueList) ?>)</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Book</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Fine</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($overdueList as $overdue): ?>
                            <?php
                                $daysOverdue = daysBetween($overdue['due_date'], date('Y-m-d'));
                                $fine = calculateFine($overdue['due_date']);
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($overdue['user_name']) ?></td>
                                <td><?= htmlspecialchars($overdue['book_title']) ?></td>
                                <td><?= formatDate($overdue['due_date']) ?></td>
                                <td><span class="badge badge-danger"><?= $daysOverdue ?> days</span></td>
                                <td class="text-danger">$<?= number_format($fine, 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Borrows -->
        <div class="card">
            <div class="card-header">
                <h3>Recent Borrows</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($recentBorrows)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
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
                                <td><?= htmlspecialchars($borrow['user_name']) ?></td>
                                <td><?= htmlspecialchars($borrow['book_title']) ?></td>
                                <td><?= htmlspecialchars($borrow['book_author']) ?></td>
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
                <?php else: ?>
                <p class="text-center text-muted">No active borrows</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

