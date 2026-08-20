<?php
// my_blogs.php - Personal user blog dashboard

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        b.*,
        c.name AS category_name,
        (SELECT COUNT(*) FROM comments WHERE blog_id = b.id) AS comment_count,
        (SELECT COUNT(*) FROM likes WHERE blog_id = b.id) AS like_count
    FROM blog_posts b
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$my_blogs = $stmt->fetchAll();

$total_posts = count($my_blogs);
$total_likes = array_sum(array_column($my_blogs, 'like_count'));
$total_comments = array_sum(array_column($my_blogs, 'comment_count'));

$page_title = 'My Blogs Dashboard - BlogHub';
include 'includes/header.php';
?>

<div style="margin-bottom: 2rem;">
  <h2>
    <i class="fa-solid fa-folder-open"
       style="color: var(--primary);"></i>
    My Published Blogs
  </h2>

  <p style="color: var(--text-muted);">
    Manage, edit, or remove the articles you have created on BlogHub.
  </p>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
  <div style="background: white; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
    <div style="width: 50px; height: 50px; border-radius: 12px; background: #eef2ff; color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
      <i class="fa-solid fa-file-lines"></i>
    </div>

    <div>
      <div style="font-size: 1.8rem; font-weight: 800; color: var(--dark-bg);">
        <?= $total_posts ?>
      </div>
      <div style="font-size: 0.85rem; color: var(--text-muted);">
        Total Articles
      </div>
    </div>
  </div>

  <div style="background: white; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
    <div style="width: 50px; height: 50px; border-radius: 12px; background: #fef2f2; color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
      <i class="fa-solid fa-heart"></i>
    </div>

    <div>
      <div style="font-size: 1.8rem; font-weight: 800; color: var(--dark-bg);">
        <?= $total_likes ?>
      </div>
      <div style="font-size: 0.85rem; color: var(--text-muted);">
        Total Likes Received
      </div>
    </div>
  </div>

  <div style="background: white; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem;">
    <div style="width: 50px; height: 50px; border-radius: 12px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
      <i class="fa-solid fa-comments"></i>
    </div>

    <div>
      <div style="font-size: 1.8rem; font-weight: 800; color: var(--dark-bg);">
        <?= $total_comments ?>
      </div>
      <div style="font-size: 0.85rem; color: var(--text-muted);">
        Total Comments
      </div>
    </div>
  </div>
</div>

<?php if (empty($my_blogs)): ?>
  <div style="text-align: center; padding: 4rem 1rem; background: white; border-radius: var(--radius-lg); border: 1px solid var(--border-color);">
    <i class="fa-solid fa-pen-fancy"
       style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 1rem;"></i>

    <h3>You haven't created any blogs yet</h3>

    <p style="color: var(--text-muted); margin-bottom: 1.5rem;">
      Start writing your first article and share it with your peers.
    </p>

    <a href="create.php" class="btn btn-primary">
      <i class="fa-solid fa-plus"></i> Create Blog Post
    </a>
  </div>
<?php else: ?>
  <div style="background: white; border-radius: var(--radius-lg); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
      <thead>
        <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase;">
          <th style="padding: 1rem 1.25rem;">Article</th>
          <th style="padding: 1rem 1.25rem;">Category</th>
          <th style="padding: 1rem 1.25rem;">Published</th>
          <th style="padding: 1rem 1.25rem; text-align: center;">Engagement</th>
          <th style="padding: 1rem 1.25rem; text-align: right;">Actions</th>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($my_blogs as $blog): ?>
          <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.15s ease;">
            <td style="padding: 1rem 1.25rem;">
              <div style="display: flex; align-items: center; gap: 0.85rem;">
                <img src="<?= get_cover_image_url($blog['cover_image']) ?>"
                     alt="Thumbnail"
                     style="width: 50px; height: 50px; object-fit: cover; border-radius: var(--radius-sm);">

                <div>
                  <a href="view.php?id=<?= (int)$blog['id'] ?>"
                     style="font-weight: 700; color: var(--dark-bg); font-size: 1rem;">
                    <?= escape($blog['title']) ?>
                  </a>
                </div>
              </div>
            </td>

            <td style="padding: 1rem 1.25rem;">
              <span class="pill" style="font-size: 0.78rem;">
                <?= escape($blog['category_name'] ?? 'General') ?>
              </span>
            </td>

            <td style="padding: 1rem 1.25rem; font-size: 0.88rem; color: var(--text-muted);">
              <?= format_date($blog['created_at']) ?>
            </td>

            <td style="padding: 1rem 1.25rem; text-align: center; font-size: 0.88rem; color: var(--text-muted);">
              <span style="margin-right: 0.75rem;">
                <i class="fa-solid fa-heart" style="color: #ef4444;"></i>
                <?= (int)$blog['like_count'] ?>
              </span>

              <span>
                <i class="fa-regular fa-comment"
                   style="color: var(--primary);"></i>
                <?= (int)$blog['comment_count'] ?>
              </span>
            </td>

            <td style="padding: 1rem 1.25rem; text-align: right;">
              <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                <a href="view.php?id=<?= (int)$blog['id'] ?>"
                   class="btn btn-outline btn-sm"
                   title="View Article">
                  <i class="fa-solid fa-eye"></i>
                </a>

                <a href="edit.php?id=<?= (int)$blog['id'] ?>"
                   class="btn btn-outline btn-sm"
                   title="Edit Article">
                  <i class="fa-solid fa-pen"></i>
                </a>

                <form action="delete.php"
                      method="POST"
                      style="display: inline;">
                  <input type="hidden"
                         name="id"
                         value="<?= (int)$blog['id'] ?>">

                  <button type="submit"
                          class="btn btn-danger btn-sm js-confirm-delete"
                          data-confirm="Are you sure you want to delete this blog post?"
                          title="Delete Article">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
