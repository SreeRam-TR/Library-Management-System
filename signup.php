<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/dashboard.php' : '/user/dashboard.php');
}

$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => sanitize($_POST['name'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
    ];

    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Name is required';
    }

    if (empty($formData['email']) || !isValidEmail($formData['email'])) {
        $errors[] = 'Valid email is required';
    }

    if (empty($formData['phone']) || !isValidPhone($formData['phone'])) {
        $errors[] = 'Valid phone number is required (10-15 digits)';
    }

    if (empty($formData['password']) || strlen($formData['password']) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }

    if ($formData['password'] !== $formData['confirm_password']) {
        $errors[] = 'Passwords do not match';
    }

    // Check if email already exists
    if (empty($errors)) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$formData['email']]);
            if ($stmt->fetch()) {
                $errors[] = 'Email already registered';
            }
        } catch (PDOException $e) {
            $errors[] = 'An error occurred. Please try again.';
        }
    }

    // Handle profile photo upload
    $profilePhotoData = null;
    $profilePhotoType = null;
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile(
            $_FILES['profile_photo'],
            ['jpg', 'jpeg', 'png', 'gif'],
            2097152 // 2MB
        );

        if ($uploadResult['success']) {
            $profilePhotoData = $uploadResult['data'];
            $profilePhotoType = $uploadResult['mime_type'];
        } else {
            $errors[] = $uploadResult['message'];
        }
    }

    // Insert user if no errors
    if (empty($errors)) {
        try {
            $hashedPassword = hashPassword($formData['password']);
            $stmt = $db->prepare("INSERT INTO users (name, email, phone, password, profile_photo, profile_photo_type, role) VALUES (?, ?, ?, ?, ?, ?, 'user')");
            $stmt->execute([
                $formData['name'],
                $formData['email'],
                $formData['phone'],
                $hashedPassword,
                $profilePhotoData,
                $profilePhotoType
            ]);

            setFlashMessage('success', 'Registration successful! Please login.');
            redirect('/login.php');
        } catch (PDOException $e) {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Library Management System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>📚 Library MS</h1>
                <h2>Create Account</h2>
                <p>Join our library community</p>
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

            <form method="POST" action="" enctype="multipart/form-data" class="auth-form">
                <div class="form-group">
                    <label for="name" class="form-label">Full Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($formData['name'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($formData['email'] ?? '') ?>"
                        required
                    >
                </div>


                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        class="form-control"
                        placeholder="Enter your phone number"
                        value="<?= htmlspecialchars($formData['phone'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter password (min 6 characters)"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="form-control"
                        placeholder="Confirm your password"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="profile_photo" class="form-label">Profile Photo (Optional)</label>
                    <input
                        type="file"
                        id="profile_photo"
                        name="profile_photo"
                        class="form-control"
                        accept="image/*"
                    >
                    <small class="form-text">Max size: 2MB. Formats: JPG, PNG, GIF</small>
                </div>

                <button type="submit" class="btn btn-primary w-100">Create Account</button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="/login.php">Login here</a></p>
                <p><a href="/index.php">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>
