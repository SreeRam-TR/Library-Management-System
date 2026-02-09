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
    <title><?= $pageTitle ?? 'User Dashboard' ?> - Library Management System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="container-fluid">
            <div class="navbar-container">
                <a href="/user/dashboard.php" class="navbar-brand">
                    <span>📚</span>
                    <span>Library MS</span>
                </a>
                <ul class="navbar-nav">
                    <li><a href="/user/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="/user/books.php" class="nav-link <?= $currentPage === 'books' ? 'active' : '' ?>">Books</a></li>
                    <li><a href="/user/my-books.php" class="nav-link <?= $currentPage === 'my-books' ? 'active' : '' ?>">My Books</a></li>
                    <li><a href="/user/profile.php" class="nav-link <?= $currentPage === 'profile' ? 'active' : '' ?>">Profile</a></li>
                    <li class="user-menu">
                        <div class="user-info">
                            <img src="<?= getProfilePhotoUrl($user['id']) ?>" alt="Profile" class="avatar">
                            <span><?= htmlspecialchars($user['name']) ?></span>
                        </div>
                        <div class="dropdown-menu">
                            <a href="/user/profile.php">My Profile</a>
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

