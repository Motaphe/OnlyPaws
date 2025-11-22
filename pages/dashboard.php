<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Get user's cats
$cats_query = "SELECT * FROM cats WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($cats_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$my_cats = $stmt->get_result();

// Get subscribed cats
$subscriptions_query = "SELECT cats.*, users.username, COUNT(posts.id) as post_count, MAX(subscriptions.created_at) as sub_date
                        FROM subscriptions
                        JOIN cats ON subscriptions.cat_id = cats.id
                        JOIN users ON cats.user_id = users.id
                        LEFT JOIN posts ON cats.id = posts.cat_id
                        WHERE subscriptions.user_id = ?
                        GROUP BY cats.id, cats.user_id, cats.name, cats.bio, cats.profile_pic, cats.created_at, users.username
                        ORDER BY sub_date DESC";
$stmt = $conn->prepare($subscriptions_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$subscribed_cats = $stmt->get_result();

// Get recent posts from subscribed cats with like and comment counts
$feed_query = "SELECT posts.*, cats.name as cat_name, cats.profile_pic, cats.id as cat_id, users.username,
               COUNT(DISTINCT likes.id) as like_count,
               COUNT(DISTINCT comments.id) as comment_count,
               EXISTS(SELECT 1 FROM likes WHERE likes.user_id = ? AND likes.post_id = posts.id) as user_liked
               FROM posts
               JOIN cats ON posts.cat_id = cats.id
               JOIN users ON cats.user_id = users.id
               JOIN subscriptions ON cats.id = subscriptions.cat_id
               LEFT JOIN likes ON posts.id = likes.post_id
               LEFT JOIN comments ON posts.id = comments.post_id
               WHERE subscriptions.user_id = ?
               GROUP BY posts.id, posts.cat_id, posts.caption, posts.image_path, posts.created_at, cats.name, cats.profile_pic, cats.id, users.username
               ORDER BY posts.created_at DESC
               LIMIT 10";
$stmt = $conn->prepare($feed_query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$feed_posts = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - OnlyPaws</title>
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
        <h1 style="color: var(--pink); margin-bottom: 2rem;">Dashboard</h1>

        <!-- My Cats Section -->
        <div class="container">
            <h2 style="color: var(--lavender); margin-bottom: 1rem;">My Cats 🐱</h2>
            <?php if ($my_cats->num_rows > 0): ?>
                <div class="card-grid">
                    <?php while ($cat = $my_cats->fetch_assoc()): ?>
                    <div class="card">
                        <img src="../uploads/<?php echo htmlspecialchars($cat['profile_pic']); ?>"
                             alt="<?php echo htmlspecialchars($cat['name']); ?>"
                             class="card-img"
                             onerror="this.src='https://via.placeholder.com/300x250/313244/f5c2e7?text=🐱+<?php echo urlencode($cat['name']); ?>'">
                        <div class="card-body">
                            <h3 class="card-title"><?php echo htmlspecialchars($cat['name']); ?></h3>
                            <p class="card-text"><?php echo htmlspecialchars(substr($cat['bio'], 0, 100)); ?><?php echo strlen($cat['bio']) > 100 ? '...' : ''; ?></p>
                            <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                                <a href="cat-profile.php?id=<?php echo $cat['id']; ?>" class="btn btn-primary">View</a>
                                <a href="manage-posts.php?cat_id=<?php echo $cat['id']; ?>" class="btn btn-secondary">Manage Posts</a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="color: var(--subtext0);">You haven't created any cat profiles yet.</p>
                <a href="create-cat.php" class="btn btn-primary" style="margin-top: 1rem;">Create Your First Cat Profile</a>
            <?php endif; ?>
        </div>

        <!-- Subscribed Cats Section -->
        <div class="container">
            <h2 style="color: var(--lavender); margin-bottom: 1rem;">Subscribed Cats ❤️</h2>
            <?php if ($subscribed_cats->num_rows > 0): ?>
                <div class="card-grid">
                    <?php while ($cat = $subscribed_cats->fetch_assoc()): ?>
                    <div class="card">
                        <img src="../uploads/<?php echo htmlspecialchars($cat['profile_pic']); ?>"
                             alt="<?php echo htmlspecialchars($cat['name']); ?>"
                             class="card-img"
                             onerror="this.src='https://via.placeholder.com/300x250/313244/f5c2e7?text=🐱+<?php echo urlencode($cat['name']); ?>'">
                        <div class="card-body">
                            <h3 class="card-title"><?php echo htmlspecialchars($cat['name']); ?></h3>
                            <p class="card-text">by @<?php echo htmlspecialchars($cat['username']); ?></p>
                            <p class="card-text" style="font-size: 0.9rem;">📸 <?php echo $cat['post_count']; ?> posts</p>
                            <a href="cat-profile.php?id=<?php echo $cat['id']; ?>" class="btn btn-primary">View Profile</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="color: var(--subtext0);">You're not subscribed to any cats yet.</p>
                <a href="browse.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Cats</a>
            <?php endif; ?>
        </div>

        <!-- Feed Section -->
        <div class="container">
            <h2 style="color: var(--lavender); margin-bottom: 1rem;">Recent Posts 📸</h2>
            <?php if ($feed_posts->num_rows > 0): ?>
                <?php while ($post = $feed_posts->fetch_assoc()): ?>
                <div class="post">
                    <div class="post-header">
                        <div>
                            <span class="post-author"><?php echo htmlspecialchars($post['cat_name']); ?></span>
                            <span style="color: var(--subtext0);"> by @<?php echo htmlspecialchars($post['username']); ?></span>
                        </div>
                        <span class="post-date"><?php echo date('M j, Y', strtotime($post['created_at'])); ?></span>
                    </div>
                    <a href="cat-profile.php?id=<?php echo $post['cat_id']; ?>">
                        <img src="../uploads/<?php echo htmlspecialchars($post['image_path']); ?>"
                             alt="Post by <?php echo htmlspecialchars($post['cat_name']); ?>"
                             class="post-image"
                             onerror="this.src='https://via.placeholder.com/600x400/313244/f5c2e7?text=Cat+Photo'">
                    </a>
                    <?php if ($post['caption']): ?>
                    <p class="post-caption"><?php echo htmlspecialchars($post['caption']); ?></p>
                    <?php endif; ?>

                    <!-- Like and Comment Section -->
                    <div class="post-interactions">
                        <button class="like-btn <?php echo $post['user_liked'] ? 'liked' : ''; ?>"
                                data-post-id="<?php echo $post['id']; ?>"
                                onclick="toggleLike(this)">
                            <span class="like-icon"><?php echo $post['user_liked'] ? '❤️' : '🤍'; ?></span>
                            <span class="like-count"><?php echo $post['like_count']; ?></span>
                        </button>
                        <button class="comment-toggle-btn" onclick="toggleComments(<?php echo $post['id']; ?>)">
                            💬 <span><?php echo $post['comment_count']; ?></span> Comments
                        </button>
                    </div>

                    <!-- Comments Section -->
                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display: none;">
                        <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                            <?php
                            $post_id = $post['id'];
                            $comments_query = "SELECT comments.*, users.username FROM comments
                                             JOIN users ON comments.user_id = users.id
                                             WHERE post_id = ?
                                             ORDER BY created_at ASC";
                            $comment_stmt = $conn->prepare($comments_query);
                            $comment_stmt->bind_param("i", $post_id);
                            $comment_stmt->execute();
                            $comments = $comment_stmt->get_result();

                            while ($comment = $comments->fetch_assoc()):
                            ?>
                            <div class="comment" id="comment-<?php echo $comment['id']; ?>">
                                <strong>@<?php echo htmlspecialchars($comment['username']); ?></strong>
                                <p><?php echo htmlspecialchars($comment['comment']); ?></p>
                                <span class="comment-date"><?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?></span>
                                <?php if ($comment['user_id'] == $user_id): ?>
                                <button class="delete-comment-btn" onclick="deleteComment(<?php echo $comment['id']; ?>, <?php echo $post['id']; ?>)">Delete</button>
                                <?php endif; ?>
                            </div>
                            <?php endwhile; ?>
                        </div>

                        <form class="comment-form" onsubmit="return submitComment(event, <?php echo $post['id']; ?>)">
                            <textarea name="comment" placeholder="Add a comment..." maxlength="500" required></textarea>
                            <button type="submit" class="btn btn-primary">Post Comment</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: var(--subtext0);">No posts yet. Subscribe to some cats to see their posts here!</p>
            <?php endif; ?>
        </div>
    </main>

    <script src="../public/js/script.js"></script>
</body>
</html>
