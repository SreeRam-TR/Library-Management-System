<?php
/**
 * Image/File Retrieval Script
 * Serves images and PDFs stored as BLOB in database
 */

require_once __DIR__ . '/config/database.php';

// Get parameters
$type = $_GET['type'] ?? ''; // profile, cover, pdf
$id = intval($_GET['id'] ?? 0);

if (empty($type) || $id <= 0) {
    header('HTTP/1.0 404 Not Found');
    exit('Invalid request');
}

$db = getDB();

try {
    switch ($type) {
        case 'profile':
            // Get user profile photo
            $stmt = $db->prepare("SELECT profile_photo, profile_photo_type FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result && $result['profile_photo']) {
                header('Content-Type: ' . ($result['profile_photo_type'] ?: 'image/jpeg'));
                header('Content-Length: ' . strlen($result['profile_photo']));
                header('Cache-Control: public, max-age=86400'); // Cache for 1 day
                echo $result['profile_photo'];
            } else {
                // Serve default avatar
                serveDefaultImage('avatar');
            }
            break;
            
        case 'cover':
            // Get book cover image
            $stmt = $db->prepare("SELECT cover_image, cover_image_type FROM books WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result && $result['cover_image']) {
                header('Content-Type: ' . ($result['cover_image_type'] ?: 'image/jpeg'));
                header('Content-Length: ' . strlen($result['cover_image']));
                header('Cache-Control: public, max-age=86400'); // Cache for 1 day
                echo $result['cover_image'];
            } else {
                // Serve default book cover
                serveDefaultImage('book');
            }
            break;
            
        case 'pdf':
            // Get book PDF
            $stmt = $db->prepare("SELECT pdf_file, pdf_file_type, title FROM books WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result && $result['pdf_file']) {
                header('Content-Type: ' . ($result['pdf_file_type'] ?: 'application/pdf'));
                header('Content-Length: ' . strlen($result['pdf_file']));
                header('Content-Disposition: inline; filename="' . sanitizeFilename($result['title']) . '.pdf"');
                header('Cache-Control: public, max-age=3600'); // Cache for 1 hour
                echo $result['pdf_file'];
            } else {
                header('HTTP/1.0 404 Not Found');
                exit('PDF not found');
            }
            break;
            
        default:
            header('HTTP/1.0 404 Not Found');
            exit('Invalid type');
    }
} catch (PDOException $e) {
    header('HTTP/1.0 500 Internal Server Error');
    exit('Database error');
}

/**
 * Serve default placeholder image
 */
function serveDefaultImage($imageType) {
    // Create a simple SVG placeholder
    if ($imageType === 'avatar') {
        $svg = '<svg width="200" height="200" xmlns="http://www.w3.org/2000/svg">
            <rect width="200" height="200" fill="#e0e0e0"/>
            <circle cx="100" cy="80" r="40" fill="#9e9e9e"/>
            <circle cx="100" cy="180" r="60" fill="#9e9e9e"/>
            <text x="100" y="210" font-family="Arial" font-size="14" fill="#666" text-anchor="middle">No Photo</text>
        </svg>';
    } else {
        $svg = '<svg width="200" height="300" xmlns="http://www.w3.org/2000/svg">
            <rect width="200" height="300" fill="#f5f5f5"/>
            <rect x="40" y="60" width="120" height="140" fill="#e0e0e0" rx="5"/>
            <text x="100" y="230" font-family="Arial" font-size="14" fill="#999" text-anchor="middle">No Cover</text>
        </svg>';
    }
    
    header('Content-Type: image/svg+xml');
    header('Cache-Control: public, max-age=86400');
    echo $svg;
}

/**
 * Sanitize filename for download
 */
function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
    return substr($filename, 0, 100);
}

