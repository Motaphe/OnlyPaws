<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cat_name = trim($_POST['cat_name']);
    $bio = trim($_POST['bio']);
    $user_id = $_SESSION['user_id'];

    // Validate inputs
    if (empty($cat_name)) {
        $error = 'Cat name is required.';
    } elseif (strlen($cat_name) < 2) {
        $error = 'Cat name must be at least 2 characters.';
    } elseif (strlen($bio) > 500) {
        $error = 'Bio must be less than 500 characters.';
    } else {
        // Handle profile picture upload
        $profile_pic = 'default-cat.jpg';

        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $file_type = $_FILES['profile_pic']['type'];

            if (!in_array($file_type, $allowed_types)) {
                $error = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
            } elseif ($_FILES['profile_pic']['size'] > 5 * 1024 * 1024) {
                $error = 'File size must be less than 5MB.';
            } else {
                // Create uploads directory if it doesn't exist
                if (!file_exists('../uploads')) {
                    mkdir('../uploads', 0777, true);
                }

                $file_extension = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
                $profile_pic = 'cat_' . uniqid() . '.' . $file_extension;
                $upload_path = '../uploads/' . $profile_pic;

                if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                    $error = 'Failed to upload image.';
                    $profile_pic = 'default-cat.jpg';
                }
            }
        }

        if (empty($error)) {
            // Insert cat profile
            $stmt = $conn->prepare("INSERT INTO cats (user_id, name, bio, profile_pic) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user_id, $cat_name, $bio, $profile_pic);

            if ($stmt->execute()) {
                $cat_id = $conn->insert_id;
                header("Location: cat-profile.php?id=$cat_id");
                exit();
            } else {
                $error = 'Failed to create cat profile. Please try again.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Cat Profile - OnlyPaws</title>
    <link rel="stylesheet" href="../public/css/style.css">
</head>
<body>
    <header>
        <nav>
            <a href="../index.php" class="logo">🐾 OnlyPaws</a>
            <ul class="nav-links">
                <li><span class="user-info">Welcome, <?php echo htmlspecialchars(getUserName()); ?>!</span></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="browse.php">Browse Cats</a></li>
                <li><a href="create-cat.php">Create Cat Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
                <li><button id="themeToggle" class="theme-toggle">🌙 Dark</button></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="container" style="max-width: 700px; margin: 2rem auto;">
            <h1 style="text-align: center; color: var(--pink); margin-bottom: 2rem;">Create Cat Profile 🐱</h1>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" onsubmit="return validateCatForm(event)">
                <div class="form-group">
                    <label for="cat-name">Cat Name *</label>
                    <input type="text" id="cat-name" name="cat_name" value="<?php echo isset($_POST['cat_name']) ? htmlspecialchars($_POST['cat_name']) : ''; ?>" required>
                    <div id="cat-name-error" class="error"></div>
                </div>

                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" oninput="updateCharacterCount('bio', 'bio-counter', 500)"><?php echo isset($_POST['bio']) ? htmlspecialchars($_POST['bio']) : ''; ?></textarea>
                    <div id="bio-counter" style="font-size: 0.9rem; color: var(--subtext0); margin-top: 0.3rem;">500 characters remaining</div>
                    <div id="bio-error" class="error"></div>
                </div>

                <div class="form-group">
                    <label for="profile-pic">Profile Picture</label>
                    <input type="file" id="profile-pic" name="profile_pic" accept="image/*" onchange="previewImage(this)">
                    <p style="font-size: 0.9rem; color: var(--subtext0); margin-top: 0.5rem;">Max size: 5MB. Formats: JPG, PNG, GIF</p>
                    <img id="image-preview" style="max-width: 300px; margin-top: 1rem; border-radius: 8px; display: none;">
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Create Cat Profile</button>
                    <a href="dashboard.php" class="btn btn-secondary" style="flex: 1; text-align: center;">Cancel</a>
                </div>
            </form>
        </div>
    </main>

    <script src="../public/js/script.js"></script>
</body>
</html>
