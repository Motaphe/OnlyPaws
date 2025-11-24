<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$cat_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($cat_id === 0) {
    header('Location: browse.php');
    exit();
}

// Handle subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'subscribe') {
        $stmt = $conn->prepare("INSERT IGNORE INTO subscriptions (user_id, cat_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $cat_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($_POST['action'] === 'unsubscribe') {
        $stmt = $conn->prepare("DELETE FROM subscriptions WHERE user_id = ? AND cat_id = ?");
        $stmt->bind_param("ii", $user_id, $cat_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: cat-profile.php?id=$cat_id");
    exit();
}

// Get cat profile
$sql = "SELECT cats.*, users.username, users.id as owner_id,
        COUNT(DISTINCT subscriptions.id) as subscriber_count,
        EXISTS(SELECT 1 FROM subscriptions WHERE subscriptions.user_id = ? AND subscriptions.cat_id = cats.id) as is_subscribed
        FROM cats
        JOIN users ON cats.user_id = users.id
        LEFT JOIN subscriptions ON cats.id = subscriptions.cat_id
        WHERE cats.id = ?
        GROUP BY cats.id, cats.user_id, cats.name, cats.bio, cats.profile_pic, cats.created_at, users.username, users.id";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $cat_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: browse.php');
    exit();
}

$cat = $result->fetch_assoc();
$is_owner = ($cat['owner_id'] == $user_id);

// Get cat's posts
$posts_sql = "SELECT * FROM posts WHERE cat_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($posts_sql);
$stmt->bind_param("i", $cat_id);
$stmt->execute();
$posts = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($cat['name']); ?> - OnlyPaws</title>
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
        <!-- Cat Profile Header -->
        <div class="container">
            <div style="display: flex; gap: 2rem; align-items: start; flex-wrap: wrap;">
                <img src="../uploads/<?php echo htmlspecialchars($cat['profile_pic']); ?>"
                     alt="<?php echo htmlspecialchars($cat['name']); ?>"
                     style="width: 200px; height: 200px; object-fit: cover; border-radius: 12px;"
                     onerror="this.src='https://via.placeholder.com/200x200/313244/f5c2e7?text=🐱+<?php echo urlencode($cat['name']); ?>'">
                <div style="flex: 1;">
                    <h1 style="color: var(--pink); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($cat['name']); ?></h1>
                    <p style="color: var(--subtext1); margin-bottom: 1rem;">by @<?php echo htmlspecialchars($cat['username']); ?></p>
                    <p style="color: var(--text); margin-bottom: 1rem;"><?php echo htmlspecialchars($cat['bio']); ?></p>
                    <p style="color: var(--subtext0); font-size: 0.9rem; margin-bottom: 1.5rem;">
                        ❤️ <?php echo $cat['subscriber_count']; ?> subscribers
                    </p>
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <?php if ($is_owner): ?>
                            <a href="manage-posts.php?cat_id=<?php echo $cat_id; ?>" class="btn btn-primary">Manage Posts</a>
                        <?php else: ?>
                            <form method="POST" style="display: inline;">
                                <?php if ($cat['is_subscribed']): ?>
                                    <input type="hidden" name="action" value="unsubscribe">
                                    <button type="submit" class="btn btn-secondary">Unsubscribe</button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="subscribe">
                                    <button type="submit" class="btn btn-primary">Subscribe</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Posts Section -->
        <div class="container">
            <h2 style="color: var(--lavender); margin-bottom: 1rem;">Posts 📸</h2>
            <?php if ($posts->num_rows > 0): ?>
                <?php while ($post = $posts->fetch_assoc()): ?>
                <div class="post">
                    <div class="post-header">
                        <span class="post-author"><?php echo htmlspecialchars($cat['name']); ?></span>
                        <span class="post-date"><?php echo date('M j, Y', strtotime($post['created_at'])); ?></span>
                    </div>
                    <img src="../uploads/<?php echo htmlspecialchars($post['image_path']); ?>"
                         alt="Post by <?php echo htmlspecialchars($cat['name']); ?>"
                         class="post-image"
                         onerror="this.src='https://via.placeholder.com/600x400/313244/f5c2e7?text=Cat+Photo'">
                    <?php if ($post['caption']): ?>
                    <p class="post-caption"><?php echo htmlspecialchars($post['caption']); ?></p>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: var(--subtext0);">No posts yet.</p>
                <?php if ($is_owner): ?>
                    <a href="manage-posts.php?cat_id=<?php echo $cat_id; ?>" class="btn btn-primary" style="margin-top: 1rem;">Create First Post</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <script src="../public/js/script.js"></script>
</body>
</html>
