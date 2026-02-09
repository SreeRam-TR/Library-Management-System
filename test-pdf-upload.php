<?php
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'includes/helpers.php';

requireAdmin();

$db = getDB();
$message = '';
$debug = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId = intval($_POST['book_id'] ?? 0);
    
    $debug[] = "Book ID: " . $bookId;
    $debug[] = "FILES array: " . print_r($_FILES, true);
    
    if (isset($_FILES['pdf_file'])) {
        $debug[] = "PDF file is set";
        $debug[] = "Error code: " . $_FILES['pdf_file']['error'];
        $debug[] = "File name: " . $_FILES['pdf_file']['name'];
        $debug[] = "File size: " . $_FILES['pdf_file']['size'];
        $debug[] = "File type: " . $_FILES['pdf_file']['type'];
        
        if ($_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
            $debug[] = "No upload error";
            
            $uploadResult = uploadFile(
                $_FILES['pdf_file'],
                ['pdf'],
                10485760 // 10MB
            );
            
            $debug[] = "Upload result: " . print_r($uploadResult, true);
            
            if ($uploadResult['success']) {
                $pdfFileData = $uploadResult['data'];
                $pdfFileType = $uploadResult['mime_type'];
                
                $debug[] = "PDF data length: " . strlen($pdfFileData);
                $debug[] = "PDF MIME type: " . $pdfFileType;
                
                // Try to update the book
                $stmt = $db->prepare("UPDATE books SET pdf_file = ?, pdf_file_type = ? WHERE id = ?");
                $result = $stmt->execute([$pdfFileData, $pdfFileType, $bookId]);
                
                $debug[] = "Update result: " . ($result ? 'SUCCESS' : 'FAILED');
                $debug[] = "Rows affected: " . $stmt->rowCount();
                
                if ($result) {
                    // Verify it was saved
                    $stmt = $db->prepare("SELECT id, title, LENGTH(pdf_file) as pdf_size, pdf_file_type FROM books WHERE id = ?");
                    $stmt->execute([$bookId]);
                    $book = $stmt->fetch();
                    $debug[] = "Verification: " . print_r($book, true);
                    
                    $message = "✅ PDF uploaded successfully!";
                } else {
                    $message = "❌ Failed to update database";
                }
            } else {
                $message = "❌ Upload failed: " . $uploadResult['message'];
            }
        } else {
            $message = "❌ Upload error code: " . $_FILES['pdf_file']['error'];
        }
    } else {
        $debug[] = "PDF file is NOT set";
    }
}

// Get all books for selection
$books = $db->query("SELECT id, title FROM books ORDER BY title")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test PDF Upload</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .message { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .debug { background: #f0f0f0; padding: 10px; margin: 10px 0; border: 1px solid #ccc; }
        pre { white-space: pre-wrap; }
        form { margin: 20px 0; padding: 20px; border: 1px solid #ccc; }
        .form-group { margin: 10px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { padding: 5px; width: 300px; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h1>🔍 PDF Upload Debug Tool</h1>
    
    <?php if ($message): ?>
        <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <h2>Upload PDF to Book</h2>
        
        <div class="form-group">
            <label for="book_id">Select Book:</label>
            <select name="book_id" id="book_id" required>
                <option value="">-- Choose a book --</option>
                <?php foreach ($books as $book): ?>
                    <option value="<?= $book['id'] ?>"><?= htmlspecialchars($book['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="pdf_file">PDF File (max 10MB):</label>
            <input type="file" name="pdf_file" id="pdf_file" accept=".pdf" required>
        </div>
        
        <button type="submit">Upload PDF</button>
    </form>
    
    <?php if (!empty($debug)): ?>
        <div class="debug">
            <h3>Debug Information:</h3>
            <pre><?php foreach ($debug as $line) echo $line . "\n"; ?></pre>
        </div>
    <?php endif; ?>
    
    <hr>
    <a href="/admin/books.php">← Back to Books Management</a>
</body>
</html>

