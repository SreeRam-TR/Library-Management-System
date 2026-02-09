<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdmin();

$user = getCurrentUser();
$db = getDB();

// Handle delete
if (isset($_GET['delete'])) {
    $userId = intval($_GET['delete']);
    if ($userId === $user['id']) {
        setFlashMessage('danger', 'You cannot delete your own account');
    } else {
        try {
            // Check if user has active borrows
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND status IN ('borrowed', 'overdue')");
            $stmt->execute([$userId]);
            if ($stmt->fetch()['count'] > 0) {
                setFlashMessage('danger', 'Cannot delete user with active borrows');
            } else {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                setFlashMessage('success', 'User deleted successfully');
            }
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Failed to delete user');
        }
    }
    redirect('/admin/users.php');
}

// Get all users
$search = sanitize($_GET['search'] ?? '');
$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM borrow_records WHERE user_id = u.id AND status IN ('borrowed', 'overdue')) as active_borrows
          FROM users u WHERE role = 'user'";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY u.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4">Manage Users</h1>
    
    <!-- Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Search users..." 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="/admin/users.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <!-- Users List -->
    <div class="card">
        <div class="card-header">
            <h3>All Users (<?= count($users) ?>)</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Active Borrows</th>
                            <th>Joined Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= getProfilePhotoUrl($u['id']) ?>" alt="Profile" class="avatar">
                                    <strong><?= htmlspecialchars($u['name']) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['phone']) ?></td>
                            <td>
                                <?php if ($u['active_borrows'] > 0): ?>
                                    <span class="badge badge-warning"><?= $u['active_borrows'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">0</span>
                                <?php endif; ?>
                            </td>
                            <td><?= formatDate($u['created_at']) ?></td>
                            <td>
                                <a href="/admin/user-details.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-primary">View</a>
                                <a href="?delete=<?= $u['id'] ?>" class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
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

