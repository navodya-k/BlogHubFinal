<?php
// category.php - Display blogs by category

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($cat_id <= 0) {
    header('Location: index.php');
    exit();
}

$cat_stmt = $pdo->prepare(
    "SELECT * FROM categories WHERE id = ?"
);
$cat_stmt->execute([$cat_id]);
$category = $cat_stmt->fetch();

if (!$category) {
    set_flash_message('error', 'Category not found.');
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT
        b.*,
        u.username AS author_name,
        c.name AS category_name,
        (SELECT COUNT(*) FROM comments WHERE blog_id = b.id) AS comment_count,
        (SELECT COUNT(*) FROM likes WHERE blog_id = b.id) AS like_count
    FROM blog_posts b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE b.category_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$cat_id]);
$blogs = $stmt->fetchAll();

$page_title = $category['name'] . ' Blogs - BlogHub';
include 'includes/header.php';
?>

<div style="margin-bottom: 2rem;">
  <h2>
    <i class="fa-solid fa-folder" style="color: var(--primary);"></i>
    Category: <?= escape($category['name']) ?>
  </h2>

  <p style="color: var(--text-muted);">
    Browsing all articles filed under <?= escape($category['name']) ?>.
  </p>
</div>

<?php if (empty($blogs)): ?>
  <div style="text-align: center; padding: 4rem 1rem; background: white; border-radius: var(--radius-lg); border: 1px solid var(--border-color);">
    <i class="fa-solid fa-folder-open"
       style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 1rem;"></i>

    <h3>No blogs found in this category</h3>

    <p style="color: var(--text-muted); margin-bottom: 1.5rem;">
      Be the first to write a blog in <?= escape($category['name']) ?>.
    </p>

    <?php if (is_logged_in()): ?>
      <a href="create.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Create Post
      </a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="blog-grid">
    <?php foreach ($blogs as $blog): ?>
      <article class="blog-card">
        <div class="card-img-wrap">
          <img src="<?= get_cover_image_url($blog['cover_image']) ?>"
               alt="<?= escape($blog['title']) ?>"
               class="card-img">

          <span class="category-tag">
            <?= escape($blog['category_name'] ?? 'General') ?>
          </span>
        </div>

        <div class="card-body">
          <h2 class="card-title">
            <a href="view.php?id=<?= (int)$blog['id'] ?>">
              <?= escape($blog['title']) ?>
            </a>
          </h2>

          <p class="card-excerpt">
            <?= escape(get_excerpt($blog['content'])) ?>
          </p>

          <div class="card-meta">
            <div class="author-info">
              <i class="fa-regular fa-user"
                 style="color: var(--primary);"></i>
              <strong><?= escape($blog['author_name']) ?></strong>
              <span>&bull;</span>
              <span><?= format_date($blog['created_at']) ?></span>
            </div>

            <div class="stats-info">
              <span class="stat-item">
                <i class="fa-solid fa-heart" style="color: #ef4444;"></i>
                <?= (int)$blog['like_count'] ?>
              </span>

              <span class="stat-item">
                <i class="fa-regular fa-comment"
                   style="color: var(--primary);"></i>
                <?= (int)$blog['comment_count'] ?>
              </span>
            </div>
          </div>

          <div style="margin-top: 1.25rem;">
            <a href="view.php?id=<?= (int)$blog['id'] ?>"
               class="btn btn-outline btn-sm btn-block">
              Read Article
              <i class="fa-solid fa-arrow-right"
                 style="font-size: 0.8rem;"></i>
            </a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
