<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$user = getCurrentUser();
$db = getDB();

$bookId = intval($_GET['id'] ?? 0);

if ($bookId <= 0) {
    redirect('/user/books.php');
}

// Get book details
$stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    setFlashMessage('danger', 'Book not found');
    redirect('/user/books.php');
}

// Check if user already borrowed this book
$stmt = $db->prepare("SELECT * FROM borrow_records WHERE user_id = ? AND book_id = ? AND status IN ('borrowed', 'overdue')");
$stmt->execute([$user['id'], $bookId]);
$existingBorrow = $stmt->fetch();

// Handle borrow request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_book'])) {
    if ($existingBorrow) {
        setFlashMessage('warning', 'You have already borrowed this book');
    } elseif ($book['available_copies'] <= 0) {
        setFlashMessage('danger', 'This book is not available');
    } else {
        try {
            $db->beginTransaction();
            
            // Create borrow record
            $borrowDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime('+14 days')); // 14 days borrowing period
            
            $stmt = $db->prepare("INSERT INTO borrow_records (user_id, book_id, borrow_date, due_date, status) VALUES (?, ?, ?, ?, 'borrowed')");
            $stmt->execute([$user['id'], $bookId, $borrowDate, $dueDate]);
            
            // Update available copies
            $stmt = $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
            $stmt->execute([$bookId]);
            
            $db->commit();
            
            setFlashMessage('success', 'Book borrowed successfully! Due date: ' . formatDate($dueDate));
            redirect('/user/my-books.php');
        } catch (PDOException $e) {
            $db->rollBack();
            setFlashMessage('danger', 'Failed to borrow book. Please try again.');
        }
    }
}

$pageTitle = $book['title'];
include __DIR__ . '/../includes/user_header.php';
?>

<div class="container mt-4 mb-5">
    <a href="/user/books.php" class="btn btn-secondary mb-3">← Back to Books</a>
    
    <div class="row">
        <div class="col-4">
            <div class="card">
                <img 
                    src="<?= getBookCoverUrl($book['id']) ?>"
                    alt="<?= htmlspecialchars($book['title']) ?>" 
                    class="book-cover"
                    style="width: 100%; height: auto;"
                >
            </div>
        </div>
        
        <div class="col-8">
            <div class="card">
                <div class="card-body">
                    <h1 class="mb-3"><?= htmlspecialchars($book['title']) ?></h1>
                    
                    <div class="mb-3">
                        <h4>Author</h4>
                        <p><?= htmlspecialchars($book['author']) ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <h4>Publisher</h4>
                        <p><?= htmlspecialchars($book['publisher']) ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <h4>Category</h4>
                        <span class="badge badge-primary"><?= htmlspecialchars($book['category']) ?></span>
                    </div>
                    
                    <?php if ($book['isbn']): ?>
                    <div class="mb-3">
                        <h4>ISBN</h4>
                        <p><?= htmlspecialchars($book['isbn']) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($book['publication_year']): ?>
                    <div class="mb-3">
                        <h4>Publication Year</h4>
                        <p><?= $book['publication_year'] ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($book['description']): ?>
                    <div class="mb-3">
                        <h4>Description</h4>
                        <p><?= nl2br(htmlspecialchars($book['description'])) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <h4>Availability</h4>
                        <?php if ($book['available_copies'] > 0): ?>
                            <span class="badge badge-success">Available (<?= $book['available_copies'] ?> of <?= $book['total_copies'] ?> copies)</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Not Available</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <?php if ($existingBorrow): ?>
                            <button class="btn btn-secondary" disabled>Already Borrowed</button>
                        <?php elseif ($book['available_copies'] > 0): ?>
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="borrow_book" class="btn btn-primary">Borrow This Book</button>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-danger" disabled>Not Available</button>
                        <?php endif; ?>
                        
                        <?php if ($book['pdf_file']): ?>
                            <a href="/user/read-book.php?id=<?= $book['id'] ?>" class="btn btn-secondary" target="_blank">Read PDF</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/user_footer.php'; ?>

