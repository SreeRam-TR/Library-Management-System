<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$user = getCurrentUser();
$db = getDB();

// Get search and filter parameters
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$author = sanitize($_GET['author'] ?? '');

// Build query
$query = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR author LIKE ? OR publisher LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
}

if (!empty($author)) {
    $query .= " AND author LIKE ?";
    $params[] = "%$author%";
}

$query .= " ORDER BY title ASC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Get all categories for filter
$stmt = $db->query("SELECT DISTINCT category FROM books ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Browse Books';
include __DIR__ . '/../includes/user_header.php';
?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4">Browse Books</h1>
    
    <!-- Search and Filter -->
    <div class="search-filter-section">
        <form method="GET" action="">
            <div class="search-box">
                <input 
                    type="text" 
                    name="search" 
                    class="form-control" 
                    placeholder="Search by title, author, or publisher..."
                    value="<?= htmlspecialchars($search) ?>"
                >
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if (!empty($search) || !empty($category) || !empty($author)): ?>
                    <a href="/user/books.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </div>
            
            <div class="filter-options">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <input 
                    type="text" 
                    name="author" 
                    class="form-control" 
                    placeholder="Filter by author..."
                    value="<?= htmlspecialchars($author) ?>"
                >
            </div>
        </form>
    </div>
    
    <!-- Results Count -->
    <div class="mb-3">
        <p class="text-muted">Found <?= count($books) ?> book(s)</p>
    </div>
    
    <!-- Books Grid -->
    <?php if (!empty($books)): ?>
        <div class="book-grid">
            <?php foreach ($books as $book): ?>
                <div class="book-card">
                    <img 
                        src="<?= getBookCoverUrl($book['id']) ?>"
                        alt="<?= htmlspecialchars($book['title']) ?>" 
                        class="book-cover"
                    >
                    <div class="book-info">
                        <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                        <p class="book-author">by <?= htmlspecialchars($book['author']) ?></p>
                        <p class="book-meta">
                            <span class="badge badge-primary"><?= htmlspecialchars($book['category']) ?></span>
                            <?php if ($book['publication_year']): ?>
                                <span class="text-muted"> • <?= $book['publication_year'] ?></span>
                            <?php endif; ?>
                        </p>
                        <p class="book-meta">
                            Publisher: <?= htmlspecialchars($book['publisher']) ?>
                        </p>
                        <?php if ($book['description']): ?>
                            <p class="text-muted" style="font-size: 0.875rem;">
                                <?= truncateText(htmlspecialchars($book['description']), 100) ?>
                            </p>
                        <?php endif; ?>
                        <p class="book-meta">
                            <?php if ($book['available_copies'] > 0): ?>
                                <span class="badge badge-success">Available (<?= $book['available_copies'] ?>)</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Not Available</span>
                            <?php endif; ?>
                        </p>
                        <div class="book-actions">
                            <a href="/user/book-details.php?id=<?= $book['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                            <?php if ($book['pdf_file']): ?>
                                <a href="/user/read-book.php?id=<?= $book['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">Read PDF</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center p-5">
                <div style="font-size: 4rem; margin-bottom: 1rem;">📚</div>
                <h3>No Books Found</h3>
                <p class="text-muted">Try adjusting your search or filter criteria</p>
                <a href="/user/books.php" class="btn btn-primary mt-3">View All Books</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/user_footer.php'; ?>

