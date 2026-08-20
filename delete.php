<?php
// delete.php - Delete a blog post with server-side authorization

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_blogs.php');
    exit();
}

$blog_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($blog_id <= 0) {
    set_flash_message('error', 'Invalid blog post ID.');
    header('Location: my_blogs.php');
    exit();
}

$stmt = $pdo->prepare(
    "SELECT * FROM blog_posts WHERE id = ?"
);
$stmt->execute([$blog_id]);
$blog = $stmt->fetch();

if (!$blog) {
    set_flash_message('error', 'Blog post not found.');
    header('Location: my_blogs.php');
    exit();
}

require_blog_ownership($blog['user_id']);

$delete_stmt = $pdo->prepare(
    "DELETE FROM blog_posts WHERE id = ? AND user_id = ?"
);

if (
    $delete_stmt->execute([
        $blog_id,
        (int)$_SESSION['user_id']
    ])
) {
    if (!empty($blog['cover_image'])) {
        $file_path =
            __DIR__ . '/uploads/' . $blog['cover_image'];

        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    set_flash_message(
        'success',
        'Blog post deleted successfully.'
    );
} else {
    set_flash_message(
        'error',
        'Database error. Failed to delete blog post.'
    );
}

header('Location: my_blogs.php');
exit();
?>
