<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$cat_id = isset($_GET['cat_id']) ? intval($_GET['cat_id']) : 0;

// Verify cat ownership
$stmt = $conn->prepare("SELECT name FROM cats WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $cat_id, $user_id);
$stmt->execute();
$cat_result = $stmt->get_result();

if ($cat_result->num_rows === 0) {
    header('Location: dashboard.php');
    exit();
}

$cat = $cat_result->fetch_assoc();
$cat_name = $cat['name'];

$error = '';
$success = '';

// Handle POST requests (Create and Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // CREATE new post
        if ($_POST['action'] === 'create') {
            $caption = trim($_POST['caption']);

            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Please select an image.';
            } else {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $file_type = $_FILES['image']['type'];

                if (!in_array($file_type, $allowed_types)) {
                    $error = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
                } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    $error = 'File size must be less than 5MB.';
                } else {
                    if (!file_exists('../uploads')) {
                        mkdir('../uploads', 0777, true);
                    }

                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image_path = 'post_' . uniqid() . '.' . $file_extension;
                    $upload_path = '../uploads/' . $image_path;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $stmt = $conn->prepare("INSERT INTO posts (cat_id, caption, image_path) VALUES (?, ?, ?)");
                        $stmt->bind_param("iss", $cat_id, $caption, $image_path);

                        if ($stmt->execute()) {
                            $success = 'Post created successfully!';
                        } else {
                            $error = 'Failed to create post.';
                            unlink($upload_path);
                        }
                        $stmt->close();
                    } else {
                        $error = 'Failed to upload image.';
                    }
                }
            }
        }
        // UPDATE existing post
        elseif ($_POST['action'] === 'update') {
            $post_id = intval($_POST['post_id']);
            $caption = trim($_POST['caption']);

            // Verify post ownership
            $stmt = $conn->prepare("SELECT posts.id, posts.image_path FROM posts
                                   JOIN cats ON posts.cat_id = cats.id
                                   WHERE posts.id = ? AND cats.user_id = ?");
            $stmt->bind_param("ii", $post_id, $user_id);
            $stmt->execute();
            $post_check = $stmt->get_result();

            if ($post_check->num_rows === 0) {
                $error = 'Post not found.';
            } else {
                $post_data = $post_check->fetch_assoc();
                $image_path = $post_data['image_path'];

                // Handle new image upload
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['image']['type'];

                    if (!in_array($file_type, $allowed_types)) {
                        $error = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
                    } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                        $error = 'File size must be less than 5MB.';
                    } else {
                        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $new_image_path = 'post_' . uniqid() . '.' . $file_extension;
                        $upload_path = '../uploads/' . $new_image_path;

                        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                            // Delete old image
                            if (file_exists('../uploads/' . $image_path)) {
                                unlink('../uploads/' . $image_path);
                            }
                            $image_path = $new_image_path;
                        }
                    }
                }

                if (empty($error)) {
                    $stmt = $conn->prepare("UPDATE posts SET caption = ?, image_path = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $caption, $image_path, $post_id);

                    if ($stmt->execute()) {
                        $success = 'Post updated successfully!';
                    } else {
                        $error = 'Failed to update post.';
                    }
                    $stmt->close();
                }
            }
        }
        // DELETE post
        elseif ($_POST['action'] === 'delete') {
            $post_id = intval($_POST['post_id']);

            // Verify post ownership and get image path
            $stmt = $conn->prepare("SELECT posts.image_path FROM posts
                                   JOIN cats ON posts.cat_id = cats.id
                                   WHERE posts.id = ? AND cats.user_id = ?");
            $stmt->bind_param("ii", $post_id, $user_id);
            $stmt->execute();
            $post_check = $stmt->get_result();

            if ($post_check->num_rows === 0) {
                $error = 'Post not found.';
            } else {
                $post_data = $post_check->fetch_assoc();

                $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
                $stmt->bind_param("i", $post_id);

                if ($stmt->execute()) {
                    // Delete image file
                    if (file_exists('../uploads/' . $post_data['image_path'])) {
                        unlink('../uploads/' . $post_data['image_path']);
                    }
                    $success = 'Post deleted successfully!';
                } else {
                    $error = 'Failed to delete post.';
                }
                $stmt->close();
            }
        }
    }
}

// Get all posts for this cat (READ)
$posts_sql = "SELECT * FROM posts WHERE cat_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($posts_sql);
$stmt->bind_param("i", $cat_id);
$stmt->execute();
$posts = $stmt->get_result();

// Check if editing a post
$editing_post = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM posts WHERE id = ? AND cat_id = ?");
    $stmt->bind_param("ii", $edit_id, $cat_id);
    $stmt->execute();
    $edit_result = $stmt->get_result();
    if ($edit_result->num_rows > 0) {
        $editing_post = $edit_result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Posts - <?php echo htmlspecialchars($cat_name); ?> - OnlyPaws</title>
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
        <h1 style="color: var(--pink); margin-bottom: 2rem;">Manage Posts for <?php echo htmlspecialchars($cat_name); ?> 📸</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Create/Edit Post Form -->
        <div class="container">
            <h2 style="color: var(--lavender); margin-bottom: 1rem;">
                <?php echo $editing_post ? 'Edit Post' : 'Create New Post'; ?>
            </h2>
            <form method="POST" enctype="multipart/form-data" onsubmit="return validatePostForm(event)" style="max-width: 700px;">
                <input type="hidden" name="action" value="<?php echo $editing_post ? 'update' : 'create'; ?>">
                <?php if ($editing_post): ?>
                    <input type="hidden" name="post_id" value="<?php echo $editing_post['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="caption">Caption</label>
                    <textarea id="caption" name="caption" oninput="updateCharacterCount('caption', 'caption-counter', 500)"><?php echo $editing_post ? htmlspecialchars($editing_post['caption']) : ''; ?></textarea>
                    <div id="caption-counter" style="font-size: 0.9rem; color: var(--subtext0); margin-top: 0.3rem;">500 characters remaining</div>
                    <div id="caption-error" class="error"></div>
                </div>

                <div class="form-group">
                    <label for="image">Image <?php echo $editing_post ? '(leave empty to keep current)' : '*'; ?></label>
                    <input type="file" id="image" name="image" accept="image/*" <?php echo $editing_post ? '' : 'required'; ?> onchange="previewImage(this)">
                    <p style="font-size: 0.9rem; color: var(--subtext0); margin-top: 0.5rem;">Max size: 5MB. Formats: JPG, PNG, GIF</p>
                    <div id="image-error" class="error"></div>

                    <?php if ($editing_post): ?>
                        <div style="margin-top: 1rem;">
                            <p style="font-size: 0.9rem; color: var(--subtext1); margin-bottom: 0.5rem;">Current Image:</p>
                            <img src="../uploads/<?php echo htmlspecialchars($editing_post['image_path']); ?>"
                                 alt="Current post image"
                                 style="max-width: 300px; border-radius: 8px;">
                        </div>
                    <?php endif; ?>

                    <img id="image-preview" style="max-width: 300px; margin-top: 1rem; border-radius: 8px; display: none;">
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $editing_post ? 'Update Post' : 'Create Post'; ?>
                    </button>
                    <?php if ($editing_post): ?>
                        <a href="manage-posts.php?cat_id=<?php echo $cat_id; ?>" class="btn btn-secondary">Cancel Edit</a>
                    <?php endif; ?>
                    <a href="cat-profile.php?id=<?php echo $cat_id; ?>" class="btn btn-secondary">View Profile</a>
                </div>
            </form>
        </div>

        <!-- List of Posts -->
        <div class="container">
            <h2 style="color: var(--lavender); margin-bottom: 1rem;">All Posts</h2>
            <?php if ($posts->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Caption</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($post = $posts->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <img src="../uploads/<?php echo htmlspecialchars($post['image_path']); ?>"
                                         alt="Post thumbnail"
                                         style="width: 100px; height: 75px; object-fit: cover; border-radius: 4px;"
                                         onerror="this.src='https://via.placeholder.com/100x75/313244/f5c2e7?text=Image'">
                                </td>
                                <td><?php echo htmlspecialchars(substr($post['caption'], 0, 50)); ?><?php echo strlen($post['caption']) > 50 ? '...' : ''; ?></td>
                                <td><?php echo date('M j, Y', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="manage-posts.php?cat_id=<?php echo $cat_id; ?>&edit=<?php echo $post['id']; ?>" class="btn btn-secondary" style="font-size: 0.9rem; padding: 0.5rem 1rem;">Edit</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirmDelete('this post')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="font-size: 0.9rem; padding: 0.5rem 1rem;">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color: var(--subtext0);">No posts yet. Create your first post above!</p>
            <?php endif; ?>
        </div>
    </main>

    <script src="../public/js/script.js"></script>
</body>
</html>
