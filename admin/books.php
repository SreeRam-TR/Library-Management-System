<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdmin();

$user = getCurrentUser();
$db = getDB();
$errors = [];
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $bookId = intval($_GET['delete']);
    try {
        // Check if book is borrowed
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM borrow_records WHERE book_id = ? AND status IN ('borrowed', 'overdue')");
        $stmt->execute([$bookId]);
        if ($stmt->fetch()['count'] > 0) {
            setFlashMessage('danger', 'Cannot delete book that is currently borrowed');
        } else {
            $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
            $stmt->execute([$bookId]);
            setFlashMessage('success', 'Book deleted successfully');
        }
    } catch (PDOException $e) {
        setFlashMessage('danger', 'Failed to delete book');
    }
    redirect('/admin/books.php');
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId = intval($_POST['book_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $author = sanitize($_POST['author'] ?? '');
    $publisher = sanitize($_POST['publisher'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $isbn = sanitize($_POST['isbn'] ?? '');
    $totalCopies = intval($_POST['total_copies'] ?? 1);
    $description = sanitize($_POST['description'] ?? '');
    $publicationYear = intval($_POST['publication_year'] ?? 0);

    // Validation
    if (empty($title) || empty($author) || empty($publisher) || empty($category)) {
        $errors[] = 'Title, author, publisher, and category are required';
    }

    if ($totalCopies < 1) {
        $errors[] = 'Total copies must be at least 1';
    }

    // Handle file uploads
    $coverImageData = null;
    $coverImageType = null;
    $updateCover = false;

    $pdfFileData = null;
    $pdfFileType = null;
    $updatePdf = false;

    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile(
            $_FILES['cover_image'],
            ['jpg', 'jpeg', 'png'],
            2097152
        );
        if ($uploadResult['success']) {
            $coverImageData = $uploadResult['data'];
            $coverImageType = $uploadResult['mime_type'];
            $updateCover = true;
        } else {
            $errors[] = $uploadResult['message'];
        }
    }

    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile(
            $_FILES['pdf_file'],
            ['pdf'],
            10485760 // 10MB
        );
        if ($uploadResult['success']) {
            $pdfFileData = $uploadResult['data'];
            $pdfFileType = $uploadResult['mime_type'];
            $updatePdf = true;
            // Debug: Log PDF upload success
            error_log("PDF uploaded successfully. Size: " . strlen($pdfFileData) . " bytes, Type: " . $pdfFileType);
        } else {
            $errors[] = $uploadResult['message'];
            error_log("PDF upload failed: " . $uploadResult['message']);
        }
    } else if (isset($_FILES['pdf_file'])) {
        // Debug: Log upload error
        error_log("PDF file error code: " . $_FILES['pdf_file']['error']);
    }

    if (empty($errors)) {
        try {
            if ($bookId > 0) {
                // Update existing book
                $sql = "UPDATE books SET title = ?, author = ?, publisher = ?, category = ?, isbn = ?,
                        total_copies = ?, description = ?, publication_year = ?";
                $params = [$title, $author, $publisher, $category, $isbn, $totalCopies, $description, $publicationYear ?: null];

                if ($updateCover) {
                    $sql .= ", cover_image = ?, cover_image_type = ?";
                    $params[] = $coverImageData;
                    $params[] = $coverImageType;
                }

                if ($updatePdf) {
                    $sql .= ", pdf_file = ?, pdf_file_type = ?";
                    $params[] = $pdfFileData;
                    $params[] = $pdfFileType;
                    error_log("Adding PDF to UPDATE query. PDF size: " . strlen($pdfFileData) . " bytes");
                }

                $sql .= " WHERE id = ?";
                $params[] = $bookId;

                error_log("Final SQL: " . $sql);
                error_log("Params count: " . count($params));

                $stmt = $db->prepare($sql);
                $stmt->execute($params);

                setFlashMessage('success', 'Book updated successfully');
            } else {
                // Add new book
                $availableCopies = $totalCopies;
                $stmt = $db->prepare("
                    INSERT INTO books (title, author, publisher, category, isbn, total_copies, available_copies,
                                     cover_image, cover_image_type, pdf_file, pdf_file_type, description, publication_year)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title, $author, $publisher, $category, $isbn, $totalCopies, $availableCopies,
                    $coverImageData, $coverImageType, $pdfFileData, $pdfFileType, $description, $publicationYear ?: null
                ]);

                setFlashMessage('success', 'Book added successfully');
            }
            redirect('/admin/books.php');
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get book for editing
$editBook = null;
if (isset($_GET['edit'])) {
    $bookId = intval($_GET['edit']);
    $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $editBook = $stmt->fetch();
}

// Get all books
$search = sanitize($_GET['search'] ?? '');
$query = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR author LIKE ? OR publisher LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY title ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll();

$pageTitle = 'Manage Books';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Books</h1>
        <a href="?action=add" class="btn btn-primary">+ Add New Book</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-left: 1.25rem;">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Add/Edit Form -->
    <?php if (isset($_GET['action']) && $_GET['action'] === 'add' || $editBook): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h3><?= $editBook ? 'Edit Book' : 'Add New Book' ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="book_id" value="<?= $editBook['id'] ?? 0 ?>">

                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" id="title" name="title" class="form-control"
                                   value="<?= htmlspecialchars($editBook['title'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" id="author" name="author" class="form-control"
                                   value="<?= htmlspecialchars($editBook['author'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="publisher" class="form-label">Publisher *</label>
                            <input type="text" id="publisher" name="publisher" class="form-control"
                                   value="<?= htmlspecialchars($editBook['publisher'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="category" class="form-label">Category *</label>
                            <input type="text" id="category" name="category" class="form-control"
                                   value="<?= htmlspecialchars($editBook['category'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-4">
                        <div class="form-group">
                            <label for="isbn" class="form-label">ISBN</label>
                            <input type="text" id="isbn" name="isbn" class="form-control"
                                   value="<?= htmlspecialchars($editBook['isbn'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label for="total_copies" class="form-label">Total Copies *</label>
                            <input type="number" id="total_copies" name="total_copies" class="form-control"
                                   value="<?= $editBook['total_copies'] ?? 1 ?>" min="1" required>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label for="publication_year" class="form-label">Publication Year</label>
                            <input type="number" id="publication_year" name="publication_year" class="form-control"
                                   value="<?= $editBook['publication_year'] ?? '' ?>" min="1000" max="<?= date('Y') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4"><?= htmlspecialchars($editBook['description'] ?? '') ?></textarea>
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="cover_image" class="form-label">Cover Image</label>
                            <input type="file" id="cover_image" name="cover_image" class="form-control" accept="image/*">
                            <small class="form-text">Max 2MB. JPG, PNG only.</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="pdf_file" class="form-label">PDF File</label>
                            <input type="file" id="pdf_file" name="pdf_file" class="form-control" accept=".pdf">
                            <small class="form-text">Max 10MB. PDF only.</small>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $editBook ? 'Update Book' : 'Add Book' ?></button>
                    <a href="/admin/books.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Search books..."
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="/admin/books.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Books List -->
    <div class="card">
        <div class="card-header">
            <h3>All Books (<?= count($books) ?>)</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Copies</th>
                            <th>Available</th>
                            <th>PDF</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($book['title']) ?></strong></td>
                            <td><?= htmlspecialchars($book['author']) ?></td>
                            <td><span class="badge badge-primary"><?= htmlspecialchars($book['category']) ?></span></td>
                            <td><?= $book['total_copies'] ?></td>
                            <td>
                                <?php if ($book['available_copies'] > 0): ?>
                                    <span class="badge badge-success"><?= $book['available_copies'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-danger">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($book['pdf_file']): ?>
                                    <span class="badge badge-success">✓</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">✗</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?edit=<?= $book['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                <a href="?delete=<?= $book['id'] ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Are you sure you want to delete this book?')">Delete</a>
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

