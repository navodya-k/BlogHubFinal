<?php
// view.php - Single blog view with comments and likes

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$blog_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($blog_id <= 0) {
    set_flash_message('error', 'Invalid blog post ID.');
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT
        b.*,
        u.username AS author_name,
        c.name AS category_name
    FROM blog_posts b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE b.id = ?
");
$stmt->execute([$blog_id]);
$blog = $stmt->fetch();

if (!$blog) {
    set_flash_message('error', 'Blog post not found.');
    header('Location: index.php');
    exit();
}

$likes_stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM likes WHERE blog_id = ?"
);
$likes_stmt->execute([$blog_id]);
$like_count = (int)$likes_stmt->fetchColumn();

$user_has_liked = false;

if (is_logged_in()) {
    $user_like_stmt = $pdo->prepare(
        "SELECT id FROM likes WHERE blog_id = ? AND user_id = ?"
    );
    $user_like_stmt->execute([
        $blog_id,
        (int)$_SESSION['user_id']
    ]);

    $user_has_liked = (bool)$user_like_stmt->fetch();
}

$comments_stmt = $pdo->prepare("
    SELECT c.*, u.username
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.blog_id = ?
    ORDER BY c.created_at ASC
");
$comments_stmt->execute([$blog_id]);
$comments = $comments_stmt->fetchAll();

$is_owner = is_blog_owner($blog['user_id']);

$page_title = $blog['title'] . ' - BlogHub';
include 'includes/header.php';
?>

<article class="single-blog">
  <div class="blog-header">
    <?php if (!empty($blog['category_name'])): ?>
      <span class="pill active"
            style="margin-bottom: 0.75rem; display: inline-block;">
        <?= escape($blog['category_name']) ?>
      </span>
    <?php endif; ?>

    <h1 class="blog-title">
      <?= escape($blog['title']) ?>
    </h1>

    <div class="blog-meta-bar">
      <div style="display: flex; align-items: center; gap: 0.75rem;">
        <div class="user-avatar"
             style="width: 38px; height: 38px; font-size: 1rem;">
          <?= strtoupper(substr($blog['author_name'], 0, 1)) ?>
        </div>

        <div>
          <div style="font-weight: 700; font-size: 0.95rem; color: var(--dark-bg);">
            <?= escape($blog['author_name']) ?>
          </div>

          <div style="font-size: 0.82rem; color: var(--text-muted);">
            Published on <?= format_date($blog['created_at']) ?>

            <?php if ($blog['updated_at'] && $blog['updated_at'] !== $blog['created_at']): ?>
              &bull;
              <em>Updated <?= format_date($blog['updated_at']) ?></em>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($is_owner): ?>
        <div style="display: flex; gap: 0.5rem;">
          <a href="edit.php?id=<?= (int)$blog['id'] ?>"
             class="btn btn-outline btn-sm">
            <i class="fa-solid fa-pen-to-square"></i> Edit
          </a>

          <form action="delete.php"
                method="POST"
                style="display: inline;">
            <input type="hidden"
                   name="id"
                   value="<?= (int)$blog['id'] ?>">

            <button type="submit"
                    class="btn btn-danger btn-sm js-confirm-delete"
                    data-confirm="Are you sure you want to delete this blog post?">
              <i class="fa-solid fa-trash"></i> Delete
            </button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($blog['cover_image'])): ?>
    <div class="single-cover-wrap">
      <img src="<?= get_cover_image_url($blog['cover_image']) ?>"
           alt="<?= escape($blog['title']) ?>"
           class="single-cover-img">
    </div>
  <?php endif; ?>

  <div class="blog-body-content">
    <?= format_blog_content($blog['content']) ?>
  </div>

  <div class="interaction-bar">
    <div>
      <?php if (is_logged_in()): ?>
        <form action="like_action.php"
              method="POST"
              style="display: inline;">
          <input type="hidden"
                 name="blog_id"
                 value="<?= (int)$blog['id'] ?>">

          <button type="submit"
                  class="like-btn <?= $user_has_liked ? 'liked' : '' ?>">
            <i class="<?= $user_has_liked ? 'fa-solid' : 'fa-regular' ?> fa-heart"
               style="color: #ef4444;"></i>

            <span><?= $user_has_liked ? 'Liked' : 'Like' ?></span>

            <span style="background: rgba(0,0,0,0.06); padding: 2px 8px; border-radius: 12px; font-size: 0.85rem;">
              <?= $like_count ?>
            </span>
          </button>
        </form>
      <?php else: ?>
        <a href="login.php"
           class="like-btn"
           title="Log in to like this blog">
          <i class="fa-regular fa-heart" style="color: #ef4444;"></i>
          <span>Likes</span>

          <span style="background: rgba(0,0,0,0.06); padding: 2px 8px; border-radius: 12px; font-size: 0.85rem;">
            <?= $like_count ?>
          </span>
        </a>
      <?php endif; ?>
    </div>

    <div style="font-size: 0.9rem; color: var(--text-muted);">
      <i class="fa-regular fa-comment"></i>
      <?= count($comments) ?> Comments
    </div>
  </div>

  <section class="comments-section">
    <h3 class="comments-title">
      <i class="fa-solid fa-comments"
         style="color: var(--primary);"></i>
      Discussion (<?= count($comments) ?>)
    </h3>

    <?php if (is_logged_in()): ?>
      <form action="comment_action.php"
            method="POST"
            style="margin-bottom: 2rem;">
        <input type="hidden" name="action" value="add">
        <input type="hidden"
               name="blog_id"
               value="<?= (int)$blog['id'] ?>">

        <div class="form-group">
          <textarea name="comment"
                    class="form-control"
                    rows="3"
                    required
                    placeholder="Write a respectful comment..."></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-paper-plane"></i> Post Comment
        </button>
      </form>
    <?php else: ?>
      <div class="alert alert-warning"
           style="margin-bottom: 2rem;">
        <i class="fa-solid fa-lock"></i>
        <span>
          Please
          <a href="login.php"
             style="font-weight: 700; text-decoration: underline;">
            log in
          </a>
          to participate in the comments discussion.
        </span>
      </div>
    <?php endif; ?>

    <?php if (empty($comments)): ?>
      <p style="color: var(--text-muted); font-style: italic;">
        No comments posted yet. Be the first to leave a comment!
      </p>
    <?php else: ?>
      <?php foreach ($comments as $comment): ?>
        <div class="comment-card">
          <div class="comment-header">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
              <span class="comment-user">
                <i class="fa-regular fa-user"></i>
                <?= escape($comment['username']) ?>
              </span>

              <span class="comment-date">
                &bull; <?= format_datetime($comment['created_at']) ?>
              </span>
            </div>

            <?php if (
                is_logged_in() &&
                (
                    (int)$_SESSION['user_id'] === (int)$comment['user_id'] ||
                    $is_owner
                )
            ): ?>
              <form action="comment_action.php"
                    method="POST"
                    style="display: inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden"
                       name="comment_id"
                       value="<?= (int)$comment['id'] ?>">
                <input type="hidden"
                       name="blog_id"
                       value="<?= (int)$blog['id'] ?>">

                <button type="submit"
                        class="btn btn-outline btn-sm js-confirm-delete"
                        data-confirm="Delete this comment?"
                        style="padding: 2px 6px; font-size: 0.75rem; color: #ef4444; border-color: #fca5a5;">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </form>
            <?php endif; ?>
          </div>

          <div class="comment-text">
            <?= nl2br(escape($comment['comment'])) ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</article>

<?php include 'includes/footer.php'; ?>
