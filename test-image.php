<?php
/**
 * Test script to verify image serving works
 */

echo "<h1>Image Serving Test</h1>";

echo "<h2>1. Test Book Cover (Book ID: 1 - No image in DB)</h2>";
echo '<img src="/get-image.php?type=cover&id=1" alt="Book Cover" style="border: 2px solid #ccc; max-width: 200px;">';

echo "<h2>2. Test Book Cover (Book ID: 3 - Has image in DB)</h2>";
echo '<img src="/get-image.php?type=cover&id=3" alt="Book Cover" style="border: 2px solid #ccc; max-width: 200px;">';

echo "<h2>3. Test Profile Photo (User ID: 1 - Admin)</h2>";
echo '<img src="/get-image.php?type=profile&id=1" alt="Profile" style="border: 2px solid #ccc; max-width: 200px;">';

echo "<h2>4. Direct PHP Test</h2>";
require_once 'config/database.php';
$db = getDB();

$stmt = $db->prepare("SELECT id, title, cover_image IS NOT NULL as has_cover, LENGTH(cover_image) as cover_size FROM books WHERE id = 3");
$stmt->execute();
$book = $stmt->fetch();

echo "<pre>";
print_r($book);
echo "</pre>";

echo "<h2>5. Check if get-image.php exists</h2>";
echo file_exists('get-image.php') ? "✅ get-image.php exists" : "❌ get-image.php NOT found";

