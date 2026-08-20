<?php
// like_action.php - Toggle like / unlike

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$blog_id = isset($_POST['blog_id'])
    ? (int)$_POST['blog_id']
    : 0;
$user_id = (int)$_SESSION['user_id'];

if ($blog_id <= 0) {
    set_flash_message('error', 'Invalid blog post ID.');
    header('Location: index.php');
    exit();
}

$blog_stmt = $pdo->prepare(
    "SELECT id FROM blog_posts WHERE id = ?"
);
$blog_stmt->execute([$blog_id]);

if (!$blog_stmt->fetch()) {
    set_flash_message('error', 'Blog post not found.');
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare(
    "SELECT id FROM likes WHERE blog_id = ? AND user_id = ?"
);
$stmt->execute([$blog_id, $user_id]);
$like = $stmt->fetch();

if ($like) {
    $delete_stmt = $pdo->prepare(
        "DELETE FROM likes WHERE id = ?"
    );
    $delete_stmt->execute([(int)$like['id']]);

    set_flash_message('info', 'Post unliked.');
} else {
    $insert_stmt = $pdo->prepare(
        "INSERT INTO likes (blog_id, user_id) VALUES (?, ?)"
    );
    $insert_stmt->execute([$blog_id, $user_id]);

    set_flash_message('success', 'Post liked!');
}

header('Location: view.php?id=' . $blog_id);
exit();
?>
