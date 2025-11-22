<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Get all cats except the ones owned by the current user
$sql = "SELECT cats.*, users.username,
        COUNT(DISTINCT posts.id) as post_count,
        COUNT(DISTINCT subscriptions.id) as subscriber_count,
        EXISTS(SELECT 1 FROM subscriptions WHERE subscriptions.user_id = ? AND subscriptions.cat_id = cats.id) as is_subscribed
        FROM cats
        JOIN users ON cats.user_id = users.id
        LEFT JOIN posts ON cats.id = posts.cat_id
        LEFT JOIN subscriptions ON cats.id = subscriptions.cat_id
        WHERE cats.user_id != ?
        GROUP BY cats.id, cats.user_id, cats.name, cats.bio, cats.profile_pic, cats.created_at, users.username
        ORDER BY subscriber_count DESC, cats.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$cats = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Cats - OnlyPaws</title>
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
        <h1 style="color: var(--pink); margin-bottom: 2rem;">Browse Cats 🐱</h1>

        <div class="container">
            <?php if ($cats->num_rows > 0): ?>
                <div class="card-grid">
                    <?php while ($cat = $cats->fetch_assoc()): ?>
                    <div class="card">
                        <img src="../uploads/<?php echo htmlspecialchars($cat['profile_pic']); ?>"
                             alt="<?php echo htmlspecialchars($cat['name']); ?>"
                             class="card-img"
                             onerror="this.src='https://via.placeholder.com/300x250/313244/f5c2e7?text=🐱+<?php echo urlencode($cat['name']); ?>'">
                        <div class="card-body">
                            <h3 class="card-title"><?php echo htmlspecialchars($cat['name']); ?></h3>
                            <p class="card-text">by @<?php echo htmlspecialchars($cat['username']); ?></p>
                            <p class="card-text" style="font-size: 0.9rem; color: var(--subtext0);">
                                📸 <?php echo $cat['post_count']; ?> posts • ❤️ <?php echo $cat['subscriber_count']; ?> subscribers
                            </p>
                            <?php if ($cat['bio']): ?>
                            <p class="card-text" style="font-size: 0.9rem; margin-top: 0.5rem;">
                                <?php echo htmlspecialchars(substr($cat['bio'], 0, 80)); ?><?php echo strlen($cat['bio']) > 80 ? '...' : ''; ?>
                            </p>
                            <?php endif; ?>
                            <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                                <a href="cat-profile.php?id=<?php echo $cat['id']; ?>" class="btn btn-primary" style="flex: 1; text-align: center;">View Profile</a>
                                <?php if ($cat['is_subscribed']): ?>
                                    <span class="btn btn-secondary" style="flex: 1; text-align: center; cursor: default;">✓ Subscribed</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="color: var(--subtext0); text-align: center;">No cats to browse yet. Be the first to create a cat profile!</p>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="create-cat.php" class="btn btn-primary">Create Cat Profile</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="../public/js/script.js"></script>
</body>
</html>
