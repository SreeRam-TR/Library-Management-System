<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$user = getCurrentUser();
$db = getDB();
$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');

    if (empty($name)) {
        $errors[] = 'Name is required';
    }

    if (empty($phone) || !isValidPhone($phone)) {
        $errors[] = 'Valid phone number is required';
    }

    // Handle profile photo upload
    $updatePhoto = false;
    $profilePhotoData = null;
    $profilePhotoType = null;

    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile(
            $_FILES['profile_photo'],
            ['jpg', 'jpeg', 'png', 'gif'],
            2097152
        );

        if ($uploadResult['success']) {
            $profilePhotoData = $uploadResult['data'];
            $profilePhotoType = $uploadResult['mime_type'];
            $updatePhoto = true;
        } else {
            $errors[] = $uploadResult['message'];
        }
    }

    if (empty($errors)) {
        try {
            if ($updatePhoto) {
                $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, profile_photo = ?, profile_photo_type = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $profilePhotoData, $profilePhotoType, $user['id']]);
            } else {
                $stmt = $db->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $user['id']]);
            }

            // Update session
            $_SESSION['user_name'] = $name;

            // Update cache buster if photo was updated
            if ($updatePhoto) {
                $_SESSION['login_time'] = time();
            }

            $success = 'Profile updated successfully!';
            $user = getCurrentUser();
        } catch (PDOException $e) {
            $errors[] = 'Failed to update profile';
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $errors[] = 'All password fields are required';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match';
    } else {
        // Verify current password
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $userData = $stmt->fetch();

        if (!verifyPassword($currentPassword, $userData['password'])) {
            $errors[] = 'Current password is incorrect';
        } else {
            try {
                $hashedPassword = hashPassword($newPassword);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $user['id']]);

                $success = 'Password changed successfully!';
            } catch (PDOException $e) {
                $errors[] = 'Failed to change password';
            }
        }
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/user_header.php';
?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4">My Profile</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-left: 1.25rem;">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Information -->
        <div class="col-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h3>Profile Information</h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control"
                                value="<?= htmlspecialchars($user['name']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input
                                type="email"
                                id="email"
                                class="form-control"
                                value="<?= htmlspecialchars($user['email']) ?>"
                                disabled
                            >
                            <small class="form-text">Email cannot be changed</small>
                        </div>

                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                class="form-control"
                                value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="profile_photo" class="form-label">Profile Photo</label>
                            <input
                                type="file"
                                id="profile_photo"
                                name="profile_photo"
                                class="form-control"
                                accept="image/*"
                            >
                            <small class="form-text">Max size: 2MB. Leave empty to keep current photo.</small>
                        </div>

                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card">
                <div class="card-header">
                    <h3>Change Password</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="form-control"
                            >
                        </div>

                        <div class="form-group">
                            <label for="new_password" class="form-label">New Password</label>
                            <input
                                type="password"
                                id="new_password"
                                name="new_password"
                                class="form-control"
                            >
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control"
                            >
                        </div>

                        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Profile Sidebar -->
        <div class="col-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?= getProfilePhotoUrl($user['id']) ?>" alt="Profile Photo" class="avatar-xl mb-3">
                    <h3><?= htmlspecialchars($user['name']) ?></h3>
                    <p class="text-muted"><?= htmlspecialchars($user['email']) ?></p>
                    <?php if ($user['phone']): ?>
                        <p class="text-muted">📞 <?= htmlspecialchars($user['phone']) ?></p>
                    <?php endif; ?>
                    <span class="badge badge-primary"><?= ucfirst($user['role']) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/user_footer.php'; ?>

