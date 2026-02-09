<?php
if (!isset($user)) {
    $user = getCurrentUser();
}
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Dashboard' ?> - Library Management System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <nav class="navbar">
        <div class="container-fluid">
            <div class="navbar-container">
                <a href="/admin/dashboard.php" class="navbar-brand">
                    <span>📚</span>
                    <span>Library MS - Admin</span>
                </a>
                <ul class="navbar-nav">
                    <li><a href="/admin/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="/admin/books.php" class="nav-link <?= $currentPage === 'books' ? 'active' : '' ?>">Books</a></li>
                    <li><a href="/admin/users.php" class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>">Users</a></li>
                    <li><a href="/admin/borrows.php" class="nav-link <?= $currentPage === 'borrows' ? 'active' : '' ?>">Borrows</a></li>
                    <li class="user-menu">
                        <div class="user-info">
                            <img src="<?= getProfilePhotoUrl($user['id']) ?>" alt="Profile" class="avatar">
                            <span><?= htmlspecialchars($user['name']) ?></span>
                        </div>
                        <div class="dropdown-menu">
                            <a href="/admin/profile.php">My Profile</a>
                            <a href="/logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <?php 
    $flashMessage = getFlashMessage();
    if ($flashMessage): 
    ?>
        <div class="container mt-3">
            <div class="alert alert-<?= $flashMessage['type'] ?>">
                <?= htmlspecialchars($flashMessage['message']) ?>
            </div>
        </div>
    <?php endif; ?>

    <main class="main-content">

