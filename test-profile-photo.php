<?php
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'includes/helpers.php';

requireLogin();

$user = getCurrentUser();
$db = getDB();

echo "<h1>Profile Photo Debug</h1>";

echo "<h2>1. User Data from getCurrentUser()</h2>";
echo "<pre>";
print_r($user);
echo "</pre>";

echo "<h2>2. Database Check</h2>";
$stmt = $db->prepare("SELECT id, name, email, LENGTH(profile_photo) as photo_size, profile_photo_type FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$dbUser = $stmt->fetch();
echo "<pre>";
print_r($dbUser);
echo "</pre>";

echo "<h2>3. Profile Photo URL</h2>";
$photoUrl = getProfilePhotoUrl($user['id']);
echo "URL: <code>" . htmlspecialchars($photoUrl) . "</code><br>";

echo "<h2>4. Display Test</h2>";
echo '<img src="' . $photoUrl . '" alt="Profile Photo" style="max-width: 200px; border: 2px solid #ccc;">';

echo "<h2>5. Direct get-image.php Test</h2>";
echo '<a href="' . $photoUrl . '" target="_blank">Open image in new tab</a>';

echo "<h2>6. Upload Test Form</h2>";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_photo'])) {
    echo "<h3>Upload Result:</h3>";
    
    if ($_FILES['test_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile(
            $_FILES['test_photo'],
            ['jpg', 'jpeg', 'png', 'gif'],
            2097152
        );
        
        echo "<pre>";
        print_r($uploadResult);
        echo "</pre>";
        
        if ($uploadResult['success']) {
            $stmt = $db->prepare("UPDATE users SET profile_photo = ?, profile_photo_type = ? WHERE id = ?");
            $result = $stmt->execute([$uploadResult['data'], $uploadResult['mime_type'], $user['id']]);
            
            if ($result) {
                echo "<div style='color: green; font-weight: bold;'>✅ Photo updated in database!</div>";
                echo "<p>Refresh this page to see the new photo.</p>";
            } else {
                echo "<div style='color: red; font-weight: bold;'>❌ Failed to update database</div>";
            }
        }
    } else {
        echo "<div style='color: red;'>Upload error: " . $_FILES['test_photo']['error'] . "</div>";
    }
}
?>

<form method="POST" enctype="multipart/form-data" style="margin-top: 20px; padding: 20px; border: 1px solid #ccc;">
    <h3>Test Photo Upload</h3>
    <input type="file" name="test_photo" accept="image/*" required>
    <button type="submit">Upload Test Photo</button>
</form>

<hr>
<a href="/user/profile.php">← Back to Profile</a>

