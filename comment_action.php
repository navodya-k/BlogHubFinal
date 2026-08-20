<?php
// comment_action.php - Add and delete comments

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$action = $_POST['action'] ?? '';
$blog_id = isset($_POST['blog_id'])
    ? (int)$_POST['blog_id']
    : 0;
$user_id = (int)$_SESSION['user_id'];

if ($blog_id <= 0) {
    set_flash_message('error', 'Invalid blog post ID.');
    header('Location: index.php');
    exit();
}

if ($action === 'add') {
    $comment_text = trim($_POST['comment'] ?? '');

    if ($comment_text === '') {
        set_flash_message(
            'error',
            'Comment content cannot be empty.'
        );
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO comments (blog_id, user_id, comment)
             VALUES (?, ?, ?)"
        );

        if ($stmt->execute([$blog_id, $user_id, $comment_text])) {
            set_flash_message(
                'success',
                'Comment posted successfully!'
            );
        } else {
            set_flash_message(
                'error',
                'Failed to post comment.'
            );
        }
    }

    header('Location: view.php?id=' . $blog_id);
    exit();
}

if ($action === 'delete') {
    $comment_id = isset($_POST['comment_id'])
        ? (int)$_POST['comment_id']
        : 0;

    if ($comment_id <= 0) {
        set_flash_message('error', 'Invalid comment ID.');
        header('Location: view.php?id=' . $blog_id);
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT
            c.user_id AS comment_user_id,
            b.user_id AS blog_user_id
        FROM comments c
        JOIN blog_posts b ON c.blog_id = b.id
        WHERE c.id = ? AND c.blog_id = ?
    ");
    $stmt->execute([$comment_id, $blog_id]);
    $record = $stmt->fetch();

    if (
        $record &&
        (
            (int)$record['comment_user_id'] === $user_id ||
            (int)$record['blog_user_id'] === $user_id
        )
    ) {
        $delete_stmt = $pdo->prepare(
            "DELETE FROM comments WHERE id = ?"
        );
        $delete_stmt->execute([$comment_id]);

        set_flash_message(
            'success',
            'Comment deleted successfully.'
        );
    } else {
        set_flash_message(
            'error',
            'Unauthorized Access: You cannot delete this comment.'
        );
    }

    header('Location: view.php?id=' . $blog_id);
    exit();
}

header('Location: view.php?id=' . $blog_id);
exit();
?>
