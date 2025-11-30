<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $post_id = intval($_POST['post_id'] ?? 0);

    if ($post_id === 0) {
        $response['message'] = 'Invalid post ID';
        echo json_encode($response);
        exit();
    }

    switch ($action) {
        case 'like':
            // Toggle like
            $check = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
            $check->bind_param("ii", $user_id, $post_id);
            $check->execute();
            $result = $check->get_result();

            if ($result->num_rows > 0) {
                // Unlike
                $stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?");
                $stmt->bind_param("ii", $user_id, $post_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['action'] = 'unliked';
                }
            } else {
                // Like
                $stmt = $conn->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $user_id, $post_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['action'] = 'liked';
                }
            }

            // Get updated like count
            $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM likes WHERE post_id = ?");
            $count_stmt->bind_param("i", $post_id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result->fetch_assoc();
            $response['like_count'] = $count_row['count'];
            break;

        case 'comment':
            $comment = trim($_POST['comment'] ?? '');

            if (empty($comment)) {
                $response['message'] = 'Comment cannot be empty';
            } elseif (strlen($comment) > 500) {
                $response['message'] = 'Comment must be less than 500 characters';
            } else {
                $stmt = $conn->prepare("INSERT INTO comments (user_id, post_id, comment) VALUES (?, ?, ?)");
                $stmt->bind_param("iis", $user_id, $post_id, $comment);

                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Comment added successfully';

                    // Get the new comment with user info
                    $comment_id = $conn->insert_id;
                    $get_comment = $conn->prepare("SELECT comments.*, users.username FROM comments JOIN users ON comments.user_id = users.id WHERE comments.id = ?");
                    $get_comment->bind_param("i", $comment_id);
                    $get_comment->execute();
                    $comment_result = $get_comment->get_result();
                    $new_comment = $comment_result->fetch_assoc();

                    $response['comment'] = [
                        'id' => $new_comment['id'],
                        'username' => $new_comment['username'],
                        'comment' => $new_comment['comment'],
                        'created_at' => $new_comment['created_at'],
                        'is_own' => true
                    ];
                } else {
                    $response['message'] = 'Failed to add comment';
                }
            }
            break;

        case 'delete_comment':
            $comment_id = intval($_POST['comment_id'] ?? 0);

            if ($comment_id === 0) {
                $response['message'] = 'Invalid comment ID';
            } else {
                // Verify ownership
                $stmt = $conn->prepare("DELETE FROM comments WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $comment_id, $user_id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'Comment deleted successfully';
                } else {
                    $response['message'] = 'Failed to delete comment or you do not own this comment';
                }
            }
            break;

        default:
            $response['message'] = 'Invalid action';
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>
