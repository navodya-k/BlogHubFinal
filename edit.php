<?php
// edit.php - Update a blog post

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$blog_id = isset($_GET['id'])
    ? (int)$_GET['id']
    : (isset($_POST['id']) ? (int)$_POST['id'] : 0);

if ($blog_id <= 0) {
    set_flash_message('error', 'Invalid blog post ID.');
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare(
    "SELECT * FROM blog_posts WHERE id = ?"
);
$stmt->execute([$blog_id]);
$blog = $stmt->fetch();

if (!$blog) {
    set_flash_message('error', 'Blog post not found.');
    header('Location: index.php');
    exit();
}

require_blog_ownership($blog['user_id']);

$errors = [];
$title = $blog['title'];
$category_id = $blog['category_id'] !== null
    ? (int)$blog['category_id']
    : null;
$content = $blog['content'];

$categories_stmt = $pdo->query(
    "SELECT * FROM categories ORDER BY name ASC"
);
$categories = $categories_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category_id = !empty($_POST['category_id'])
        ? (int)$_POST['category_id']
        : null;
    $content = trim($_POST['content'] ?? '');
    $cover_image = $blog['cover_image'];
    $new_uploaded_file = null;

    if ($title === '') {
        $errors[] = 'Blog title is required.';
    }

    if ($content === '') {
        $errors[] = 'Blog content is required.';
    }

    if ($category_id !== null) {
        $category_check = $pdo->prepare(
            "SELECT id FROM categories WHERE id = ?"
        );
        $category_check->execute([$category_id]);

        if (!$category_check->fetch()) {
            $errors[] = 'Invalid category selected.';
        }
    }

    if (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload new cover image.';
        } else {
            $file_tmp = $_FILES['cover_image']['tmp_name'];
            $file_name = $_FILES['cover_image']['name'];
            $file_size = $_FILES['cover_image']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            $max_size = 2 * 1024 * 1024;

            if (!in_array($file_ext, $allowed_exts, true)) {
                $errors[] =
                    'Invalid image format. Allowed formats: JPG, JPEG, PNG, WEBP.';
            } elseif ($file_size > $max_size) {
                $errors[] = 'Cover image size must not exceed 2MB.';
            } else {
                $upload_dir = __DIR__ . '/uploads/';

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $new_filename =
                    'cover_' . uniqid('', true) . '.' . $file_ext;

                if (
                    move_uploaded_file(
                        $file_tmp,
                        $upload_dir . $new_filename
                    )
                ) {
                    $cover_image = $new_filename;
                    $new_uploaded_file = $upload_dir . $new_filename;
                } else {
                    $errors[] = 'Failed to upload new cover image.';
                }
            }
        }
    }

    if (empty($errors)) {
        $update_stmt = $pdo->prepare("
            UPDATE blog_posts
            SET title = ?,
                category_id = ?,
                content = ?,
                cover_image = ?,
                updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");

        if (
            $update_stmt->execute([
                $title,
                $category_id,
                $content,
                $cover_image,
                $blog_id,
                (int)$_SESSION['user_id']
            ])
        ) {
            if (
                $new_uploaded_file &&
                !empty($blog['cover_image'])
            ) {
                $old_file =
                    __DIR__ . '/uploads/' . $blog['cover_image'];

                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            set_flash_message(
                'success',
                'Blog post updated successfully!'
            );

            header('Location: view.php?id=' . $blog_id);
            exit();
        }

        if ($new_uploaded_file && file_exists($new_uploaded_file)) {
            unlink($new_uploaded_file);
        }

        $errors[] = 'Database error. Could not update blog post.';
    }
}

$page_title = 'Edit Blog Post - BlogHub';
include 'includes/header.php';
?>

<div style="max-width: 800px; margin: 0 auto;">
  <div style="margin-bottom: 2rem;">
    <h2>
      <i class="fa-solid fa-pen-to-square"
         style="color: var(--primary);"></i>
      Edit Blog Post
    </h2>

    <p style="color: var(--text-muted);">
      Update your article title, category, image, or content.
    </p>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="display: block;">
      <strong style="display: block; margin-bottom: 0.25rem;">
        <i class="fa-solid fa-triangle-exclamation"></i>
        Update Errors:
      </strong>

      <ul style="margin-left: 1.25rem; font-size: 0.9rem;">
        <?php foreach ($errors as $error): ?>
          <li><?= escape($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div style="background: white; padding: 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
    <form action="edit.php?id=<?= $blog_id ?>"
          method="POST"
          enctype="multipart/form-data">

      <input type="hidden" name="id" value="<?= $blog_id ?>">

      <div class="form-group">
        <label for="title" class="form-label">
          Blog Title <span style="color: red;">*</span>
        </label>

        <input type="text"
               id="title"
               name="title"
               class="form-control"
               value="<?= escape($title) ?>"
               required>
      </div>

      <div class="form-group">
        <label for="category_id" class="form-label">Category</label>

        <select id="category_id"
                name="category_id"
                class="form-control">
          <option value="">-- Select Category --</option>

          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>"
                    <?= $category_id === (int)$cat['id'] ? 'selected' : '' ?>>
              <?= escape($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="cover_image" class="form-label">Cover Image</label>

        <div style="margin-bottom: 0.75rem;">
          <small style="color: var(--text-muted); display: block; margin-bottom: 0.5rem;">
            Current Image:
          </small>

          <img src="<?= get_cover_image_url($blog['cover_image']) ?>"
               alt="Current Cover"
               style="max-height: 140px; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
        </div>

        <input type="file"
               id="cover_image"
               name="cover_image"
               class="form-control"
               accept="image/jpeg,image/png,image/webp">

        <small style="color: var(--text-muted); display: block; margin-top: 0.25rem;">
          Upload a new image to replace the current one. Max size: 2MB.
        </small>
      </div>

      <div class="form-group">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.4rem;">
          <label for="blog_content"
                 class="form-label"
                 style="margin-bottom: 0;">
            Blog Content <span style="color: red;">*</span>
          </label>

          <div class="md-toolbar"
               style="display: flex; gap: 0.3rem;">
            <button type="button"
                    class="btn btn-outline btn-sm md-btn"
                    data-md="bold"
                    title="Bold">
              <i class="fa-solid fa-bold"></i>
            </button>

            <button type="button"
                    class="btn btn-outline btn-sm md-btn"
                    data-md="italic"
                    title="Italic">
              <i class="fa-solid fa-italic"></i>
            </button>

            <button type="button"
                    class="btn btn-outline btn-sm md-btn"
                    data-md="heading"
                    title="Heading">
              <i class="fa-solid fa-heading"></i>
            </button>
          </div>
        </div>

        <textarea id="blog_content"
                  name="content"
                  class="form-control"
                  rows="12"
                  required><?= escape($content) ?></textarea>
      </div>

      <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
        <a href="view.php?id=<?= $blog_id ?>"
           class="btn btn-outline">
          Cancel
        </a>

        <button type="submit" class="btn btn-primary">
          <i class="fa-solid fa-floppy-disk"></i> Update Blog
        </button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
