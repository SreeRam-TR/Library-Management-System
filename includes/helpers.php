<?php
/**
 * Helper Functions
 */

/**
 * Sanitize input data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number
 */
function isValidPhone($phone) {
    return preg_match('/^[0-9]{10,15}$/', $phone);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Upload file and return binary data
 * Returns file content as binary data for BLOB storage
 */
function uploadFile($file, $allowedTypes = [], $maxSize = 5242880) {
    // Check if file was uploaded
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed with error code: ' . $file['error']];
    }

    // Check file size
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed size'];
    }

    // Check file type
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowedTypes) && !in_array($fileExtension, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    // Get MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    // Note: finfo_close() is deprecated in PHP 8.5+ as finfo objects are freed automatically

    // Read file content as binary data
    $fileContent = file_get_contents($file['tmp_name']);

    if ($fileContent === false) {
        return ['success' => false, 'message' => 'Failed to read file content'];
    }

    return [
        'success' => true,
        'data' => $fileContent,
        'mime_type' => $mimeType,
        'extension' => $fileExtension
    ];
}

/**
 * Format date
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Calculate days between dates
 */
function daysBetween($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

/**
 * Calculate fine for overdue books
 */
function calculateFine($dueDate, $returnDate = null, $finePerDay = 5) {
    $returnDate = $returnDate ?? date('Y-m-d');
    $daysOverdue = daysBetween($dueDate, $returnDate);
    
    if ($daysOverdue > 0 && strtotime($returnDate) > strtotime($dueDate)) {
        return $daysOverdue * $finePerDay;
    }
    
    return 0;
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Get user's profile photo URL
 * Now returns URL to get-image.php script
 */
function getProfilePhotoUrl($userId) {
    if ($userId) {
        // Add a cache-busting parameter to ensure fresh images
        // Using session start time so it refreshes on each login
        $cacheBuster = isset($_SESSION['login_time']) ? $_SESSION['login_time'] : time();
        return '/get-image.php?type=profile&id=' . intval($userId) . '&v=' . $cacheBuster;
    }
    return '/get-image.php?type=profile&id=0'; // Will show default
}

/**
 * Get book cover URL
 * Now returns URL to get-image.php script
 */
function getBookCoverUrl($bookId) {
    if ($bookId) {
        return '/get-image.php?type=cover&id=' . intval($bookId);
    }
    return '/get-image.php?type=cover&id=0'; // Will show default
}

/**
 * Get book PDF URL
 * Now returns URL to get-image.php script
 */
function getBookPdfUrl($bookId) {
    if ($bookId) {
        return '/get-image.php?type=pdf&id=' . intval($bookId);
    }
    return null;
}

/**
 * Truncate text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . $suffix;
    }
    return $text;
}

