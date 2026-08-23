<?php
// index.php - Home page / read blogs

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$search = trim($_GET['search'] ?? '');
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$categories_stmt = $pdo->query(
    "SELECT * FROM categories ORDER BY name ASC"
);
$categories = $categories_stmt->fetchAll();

$sql = "
    SELECT
        b.*,
        u.username AS author_name,
        c.name AS category_name,
        (SELECT COUNT(*) FROM comments WHERE blog_id = b.id) AS comment_count,
        (SELECT COUNT(*) FROM likes WHERE blog_id = b.id) AS like_count
    FROM blog_posts b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (b.title LIKE ? OR b.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id > 0) {
    $sql .= " AND b.category_id = ?";
    $params[] = $category_id;
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$blogs = $stmt->fetchAll();

$page_title = 'BlogHub - Discover Tech & Insights';
include 'includes/header.php';
?>

<section class="hero-banner">
  <h1 class="hero-title">Welcome to Blog<span>Hub</span></h1>

  <p class="hero-subtitle">
    Share your ideas, experiences, and knowledge with the community. Discover inspiring stories, explore new perspectives, and connect through meaningful content.
  </p>

  <?php if (!is_logged_in()): ?>
    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
      <a href="register.php" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Join BlogHub
      </a>

      <a href="login.php"
         class="btn btn-outline"
         style="color: white; border-color: rgba(255,255,255,0.3);">
        <i class="fa-solid fa-right-to-bracket"></i> Login
      </a>
    </div>
  <?php else: ?>
    <a href="create.php" class="btn btn-primary">
      <i class="fa-solid fa-pen-nib"></i> Publish New Blog
    </a>
  <?php endif; ?>
</section>

<section class="filter-bar">
  <div class="category-pills">
    <a href="index.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
       class="pill <?= $category_id === 0 ? 'active' : '' ?>">
      All Categories
    </a>

    <?php foreach ($categories as $cat): ?>
      <a href="index.php?category=<?= (int)$cat['id'] ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
         class="pill <?= $category_id === (int)$cat['id'] ? 'active' : '' ?>">
        <?= escape($cat['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <form action="index.php" method="GET" class="search-box">
    <?php if ($category_id > 0): ?>
      <input type="hidden" name="category" value="<?= $category_id ?>">
    <?php endif; ?>

    <i class="fa-solid fa-magnifying-glass"
       style="color: var(--text-muted); font-size: 0.9rem;"></i>

    <input type="text"
           name="search"
           placeholder="Search blogs..."
           value="<?= escape($search) ?>">

    <?php if ($search !== ''): ?>
      <a href="index.php<?= $category_id > 0 ? '?category=' . $category_id : '' ?>"
         style="color: var(--text-muted); font-size: 0.85rem; margin-left: 0.5rem;"
         title="Clear search">
        <i class="fa-solid fa-circle-xmark"></i>
      </a>
    <?php endif; ?>
  </form>
</section>

<?php if (empty($blogs)): ?>
  <div style="text-align: center; padding: 4rem 1rem; background: white; border-radius: var(--radius-lg); border: 1px solid var(--border-color);">
    <i class="fa-solid fa-box-open"
       style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 1rem;"></i>

    <h3>No Blog Posts Found</h3>

    <p style="color: var(--text-muted); margin-bottom: 1.5rem;">
      <?= $search !== ''
          ? 'No posts matched your search.'
          : 'Be the first to publish a blog post on BlogHub!' ?>
    </p>

    <?php if (is_logged_in()): ?>
      <a href="create.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Create Post
      </a>
    <?php else: ?>
      <a href="register.php" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Register to Post
      </a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="blog-grid">
    <?php foreach ($blogs as $blog): ?>
      <article class="blog-card">
        <?php if (!empty($blog['cover_image'])): ?>
          <div class="card-img-wrap">
            <img src="<?= get_cover_image_url($blog['cover_image']) ?>"
                 alt="<?= escape($blog['title']) ?>"
                 class="card-img">

            <span class="category-tag">
              <?= escape($blog['category_name'] ?? 'General') ?>
            </span>
          </div>
        <?php else: ?>
          <div style="padding: 1rem 1.25rem 0;">
            <span class="category-tag"
                  style="position: static; <?= empty($blog['category_name']) ? 'background: #475569;' : '' ?>">
              <?= escape($blog['category_name'] ?? 'General') ?>
            </span>
          </div>
        <?php endif; ?>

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
              <span class="stat-item" title="Likes">
                <i class="fa-solid fa-heart" style="color: #ef4444;"></i>
                <?= (int)$blog['like_count'] ?>
              </span>

              <span class="stat-item" title="Comments">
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
