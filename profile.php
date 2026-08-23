<?php
// profile.php - User account details and profile photo update

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$user_id = (int)$_SESSION['user_id'];
$errors = [];

// ------------------------------------
// Update Profile Photo
// ------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['profile_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'There was a problem uploading the profile photo.';

        } elseif ($file['size'] > 2 * 1024 * 1024) {

            $errors[] = 'Profile photo must be smaller than 2MB.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $finfo->file($file['tmp_name']);

            $allowed_types = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed_types[$mime_type])) {

                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';

            } else {

                $extension = $allowed_types[$mime_type];

                $new_profile_image =
                    'profile_' .
                    bin2hex(random_bytes(8)) .
                    '.' .
                    $extension;

                $upload_directory =
                    __DIR__ . '/uploads/profiles/';

                if (!is_dir($upload_directory)) {
                    mkdir($upload_directory, 0755, true);
                }

                $destination =
                    $upload_directory . $new_profile_image;

                if (
                    move_uploaded_file(
                        $file['tmp_name'],
                        $destination
                    )
                ) {

                    // Get old profile photo
                    $old_stmt = $pdo->prepare(
                        "SELECT profile_image
                         FROM users
                         WHERE id = ?"
                    );

                    $old_stmt->execute([$user_id]);

                    $old_profile_image =
                        $old_stmt->fetchColumn();

                    // Update database
                    $update_stmt = $pdo->prepare(
                        "UPDATE users
                         SET profile_image = ?
                         WHERE id = ?"
                    );

                    if (
                        $update_stmt->execute([
                            $new_profile_image,
                            $user_id
                        ])
                    ) {

                        // Delete old photo if it exists
                        if (!empty($old_profile_image)) {

                            $old_file =
                                $upload_directory .
                                $old_profile_image;

                            if (file_exists($old_file)) {
                                unlink($old_file);
                            }
                        }

                        set_flash_message(
                            'success',
                            'Profile photo updated successfully.'
                        );

                        header('Location: profile.php');
                        exit();

                    } else {

                        if (file_exists($destination)) {
                            unlink($destination);
                        }

                        $errors[] =
                            'Could not update your profile photo.';
                    }

                } else {

                    $errors[] =
                        'Could not save the profile photo.';
                }
            }
        }

    } else {

        $errors[] = 'Please choose a profile photo.';
    }
}


// ------------------------------------
// Get User Details
// ------------------------------------
$stmt = $pdo->prepare("
    SELECT
        id,
        username,
        email,
        role,
        profile_image,
        created_at
    FROM users
    WHERE id = ?
");

$stmt->execute([$user_id]);

$user = $stmt->fetch();

if (!$user) {

    set_flash_message(
        'error',
        'User account not found.'
    );

    header('Location: index.php');
    exit();
}


// ------------------------------------
// Count Blogs
// ------------------------------------
$blog_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM blog_posts
    WHERE user_id = ?
");

$blog_stmt->execute([$user_id]);

$total_blogs =
    (int)$blog_stmt->fetchColumn();


// ------------------------------------
// Count Comments
// ------------------------------------
$comment_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM comments
    WHERE user_id = ?
");

$comment_stmt->execute([$user_id]);

$total_comments =
    (int)$comment_stmt->fetchColumn();


$page_title = 'My Account - BlogHub';

include 'includes/header.php';
?>

<div style="max-width: 750px; margin: 2rem auto;">

    <div style="
        background: white;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: 2rem;
    ">

        <!-- Profile Header -->

        <div style="
            text-align: center;
            margin-bottom: 2rem;
        ">

            <?php if (!empty($user['profile_image'])): ?>

                <img
                    src="uploads/profiles/<?= escape($user['profile_image']) ?>"
                    alt="Profile Photo"
                    style="
                        width: 90px;
                        height: 90px;
                        border-radius: 50%;
                        object-fit: cover;
                        margin-bottom: 1rem;
                        border: 3px solid var(--primary);
                    "
                >

            <?php else: ?>

                <div
                    class="user-avatar"
                    style="
                        width: 90px;
                        height: 90px;
                        font-size: 2rem;
                        margin: 0 auto 1rem;
                    "
                >
                    <?= strtoupper(substr($user['username'], 0, 1)) ?>
                </div>

            <?php endif; ?>


            <h2>
                <?= escape($user['username']) ?>
            </h2>

            <p style="color: var(--text-muted);">
                BlogHub Account
            </p>

        </div>


        <!-- Errors -->

        <?php if (!empty($errors)): ?>

            <div
                class="alert alert-error"
                style="
                    display: block;
                    margin-bottom: 1.5rem;
                "
            >

                <strong>
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Profile Photo Error
                </strong>

                <ul style="
                    margin-top: 0.5rem;
                    margin-left: 1.25rem;
                ">

                    <?php foreach ($errors as $error): ?>

                        <li><?= escape($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <!-- Change Profile Photo -->

        <div style="
            padding: 1.25rem;
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            margin-bottom: 2rem;
        ">

            <h3 style="margin-bottom: 1rem;">
                <i class="fa-solid fa-camera"></i>

                <?= !empty($user['profile_image'])
                    ? 'Change Profile Photo'
                    : 'Add Profile Photo' ?>
            </h3>

            <form
                action="profile.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <div class="form-group">

                    <input
                        type="file"
                        name="profile_image"
                        class="form-control"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >

                    <small style="
                        display: block;
                        margin-top: 0.5rem;
                        color: var(--text-muted);
                    ">
                        JPG, PNG or WEBP. Maximum size: 2MB.
                    </small>

                </div>

                <button
                    type="submit"
                    class="btn btn-primary btn-sm"
                >

                    <i class="fa-solid fa-upload"></i>

                    <?= !empty($user['profile_image'])
                        ? 'Update Photo'
                        : 'Add Photo' ?>

                </button>

            </form>

        </div>


        <!-- Account Details -->

        <div style="display: grid; gap: 1rem;">

            <div>
                <strong>Username</strong>
                <p><?= escape($user['username']) ?></p>
            </div>

            <div>
                <strong>Email</strong>
                <p><?= escape($user['email']) ?></p>
            </div>

            <div>
                <strong>Account Type</strong>
                <p><?= escape(ucfirst($user['role'])) ?></p>
            </div>

            <div>
                <strong>Joined Date</strong>
                <p><?= format_date($user['created_at']) ?></p>
            </div>

        </div>


        <hr style="
            margin: 2rem 0;
            border: none;
            border-top: 1px solid var(--border-color);
        ">


        <!-- Statistics -->

        <div style="
            display: flex;
            justify-content: space-around;
            text-align: center;
            gap: 1rem;
            flex-wrap: wrap;
        ">

            <div>
                <h3><?= $total_blogs ?></h3>

                <p style="color: var(--text-muted);">
                    Blogs
                </p>
            </div>

            <div>
                <h3><?= $total_comments ?></h3>

                <p style="color: var(--text-muted);">
                    Comments
                </p>
            </div>

        </div>


        <div style="
            margin-top: 2rem;
            text-align: center;
        ">

            <a
                href="my_blogs.php"
                class="btn btn-primary"
            >

                <i class="fa-solid fa-folder-open"></i>
                My Blogs

            </a>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>