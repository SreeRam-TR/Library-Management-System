<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$bookId = intval($_GET['id'] ?? 0);

if ($bookId <= 0) {
    die('Invalid book ID');
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book || !$book['pdf_file']) {
    die('PDF not available for this book');
}

$pdfUrl = getBookPdfUrl($book['id']);

if (!$pdfUrl) {
    die('PDF file not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['title']) ?> - Read Online</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #2c3e50;
        }
        
        .header {
            background-color: #34495e;
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 1.25rem;
        }
        
        .btn {
            background-color: #3498db;
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.875rem;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .pdf-container {
            width: 100%;
            height: calc(100vh - 60px);
        }
        
        iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📖 <?= htmlspecialchars($book['title']) ?> - <?= htmlspecialchars($book['author']) ?></h1>
        <a href="/user/books.php" class="btn">Close</a>
    </div>
    <div class="pdf-container">
        <iframe src="<?= $pdfUrl ?>" type="application/pdf"></iframe>
    </div>
</body>
</html>

