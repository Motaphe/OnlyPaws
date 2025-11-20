<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OnlyPaws - Share Your Cat's Adorable Moments</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">🐾 OnlyPaws</a>
            <ul class="nav-links">
                <?php if (isLoggedIn()): ?>
                    <li><span class="user-info">Welcome, <?php echo htmlspecialchars(getUserName()); ?>!</span></li>
                    <li><a href="pages/dashboard.php">Dashboard</a></li>
                    <li><a href="pages/browse.php">Browse Cats</a></li>
                    <li><a href="pages/logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="pages/login.php">Login</a></li>
                    <li><a href="pages/register.php">Register</a></li>
                <?php endif; ?>
                <li><button id="themeToggle" class="theme-toggle">🌙 Dark</button></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="hero">
            <h1>🐱 Welcome to OnlyPaws</h1>
            <p>The purr-fect platform to share your cat's adorable moments!</p>
            <p style="color: var(--subtext0); margin-bottom: 2rem;">
                OnlyFans for cats, but safe for work and wholesome! Create profiles for your cats, share their photos, and subscribe to other adorable felines.
            </p>
            <?php if (!isLoggedIn()): ?>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <a href="pages/register.php" class="btn btn-primary">Get Started</a>
                    <a href="pages/login.php" class="btn btn-secondary">Login</a>
                </div>
            <?php else: ?>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <a href="pages/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                    <a href="pages/browse.php" class="btn btn-secondary">Browse Cats</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="container">
            <h2 style="text-align: center; color: var(--lavender); margin-bottom: 2rem;">Why OnlyPaws?</h2>
            <div class="card-grid">
                <div class="card">
                    <div class="card-body">
                        <h3 class="card-title">📸 Share Moments</h3>
                        <p class="card-text">Create profiles for your cats and share their cutest photos with the world!</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h3 class="card-title">❤️ Subscribe to Cats</h3>
                        <p class="card-text">Follow your favorite feline friends and never miss their adorable updates!</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h3 class="card-title">🎨 Manage Content</h3>
                        <p class="card-text">Full control to create, update, and delete your cat's posts anytime!</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isLoggedIn()): ?>
        <div class="container">
            <h2 style="color: var(--pink); margin-bottom: 1rem;">Featured Cats</h2>
            <?php
            $sql = "SELECT cats.*, users.username, COUNT(posts.id) as post_count
                    FROM cats
                    JOIN users ON cats.user_id = users.id
                    LEFT JOIN posts ON cats.id = posts.cat_id
                    GROUP BY cats.id
                    ORDER BY post_count DESC, cats.created_at DESC
                    LIMIT 6";
            $result = $conn->query($sql);

            if ($result && $result->num_rows > 0):
            ?>
            <div class="card-grid">
                <?php while ($cat = $result->fetch_assoc()): ?>
                <div class="card">
                    <img src="uploads/<?php echo htmlspecialchars($cat['profile_pic']); ?>"
                         alt="<?php echo htmlspecialchars($cat['name']); ?>"
                         class="card-img"
                         onerror="this.src='https://via.placeholder.com/300x250/313244/f5c2e7?text=🐱+<?php echo urlencode($cat['name']); ?>'">
                    <div class="card-body">
                        <h3 class="card-title"><?php echo htmlspecialchars($cat['name']); ?></h3>
                        <p class="card-text">by @<?php echo htmlspecialchars($cat['username']); ?></p>
                        <p class="card-text" style="font-size: 0.9rem;">📸 <?php echo $cat['post_count']; ?> posts</p>
                        <a href="pages/cat-profile.php?id=<?php echo $cat['id']; ?>" class="btn btn-primary">View Profile</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p style="color: var(--subtext0); text-align: center;">No cats yet! Be the first to create a cat profile.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>

    <script src="public/js/script.js"></script>
</body>
</html>
