<?php
// register.php - User registration

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit();
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // -----------------------------
    // Username validation
    // -----------------------------
    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 30) {
        $errors[] = 'Username must be between 3 and 30 characters.';
    }

    // -----------------------------
    // Email validation
    // -----------------------------
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // -----------------------------
    // Password validation
    // -----------------------------
    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // -----------------------------
    // Check duplicate user
    // -----------------------------
    if (empty($errors)) {

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ?"
        );

        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $errors[] = 'Username or Email is already registered.';
        }
    }

    // -----------------------------
    // Profile photo validation
    // -----------------------------
    $profile_image = null;
    $temp_image_path = null;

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

                $errors[] = 'Only JPG, PNG and WEBP profile photos are allowed.';

            } else {

                $extension = $allowed_types[$mime_type];

                $profile_image =
                    'profile_' .
                    bin2hex(random_bytes(8)) .
                    '.' .
                    $extension;

                $temp_image_path = $file['tmp_name'];
            }
        }
    }

    // -----------------------------
    // Create account
    // -----------------------------
    if (empty($errors)) {

        $upload_directory = __DIR__ . '/uploads/profiles/';

        // Create profile image folder if it does not exist
        if ($profile_image !== null) {

            if (
                !is_dir($upload_directory) &&
                !mkdir($upload_directory, 0755, true)
            ) {
                $errors[] = 'Could not create the profile photo folder.';
            }
        }

        // Move uploaded profile photo
        if (empty($errors) && $profile_image !== null) {

            $destination = $upload_directory . $profile_image;

            if (!move_uploaded_file($temp_image_path, $destination)) {
                $errors[] = 'Could not save the profile photo.';
            }
        }

        // Insert user into database
        if (empty($errors)) {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (username, email, password, role, profile_image)
                VALUES (?, ?, ?, 'user', ?)"
            );

            if (
                $stmt->execute([
                    $username,
                    $email,
                    $hashed_password,
                    $profile_image
                ])
            ) {

                set_flash_message(
                    'success',
                    'Registration successful! You can now log in.'
                );

                header('Location: login.php');
                exit();

            } else {

                // Remove uploaded photo if database insert fails
                if (
                    $profile_image !== null &&
                    isset($destination) &&
                    file_exists($destination)
                ) {
                    unlink($destination);
                }

                $errors[] =
                    'An error occurred during registration. Please try again.';
            }
        }
    }
}

$page_title = 'Register - BlogHub';

include 'includes/header.php';
?>

<div class="auth-wrapper">

    <div class="auth-header">

        <h2>Create an Account</h2>

        <p style="color: var(--text-muted);">
            Join BlogHub to read, publish, and share your stories.
        </p>

    </div>


    <?php if (!empty($errors)): ?>

        <div class="alert alert-error" style="display: block;">

            <strong style="display: block; margin-bottom: 0.25rem;">

                <i class="fa-solid fa-triangle-exclamation"></i>
                Registration Error:

            </strong>

            <ul style="margin-left: 1.25rem; font-size: 0.9rem;">

                <?php foreach ($errors as $error): ?>

                    <li><?= escape($error) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>


    <form
        action="register.php"
        method="POST"
        enctype="multipart/form-data"
        class="auth-form"
    >

        <!-- Username -->

        <div class="form-group">

            <label for="username" class="form-label">
                Username
            </label>

            <input
                type="text"
                id="username"
                name="username"
                class="form-control"
                value="<?= escape($username) ?>"
                required
                minlength="3"
                maxlength="30"
                placeholder="e.g. john_doe"
            >

        </div>


        <!-- Email -->

        <div class="form-group">

            <label for="email" class="form-label">
                Email Address
            </label>

            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="<?= escape($email) ?>"
                required
                placeholder="e.g. john@example.com"
            >

        </div>


        <!-- Profile Photo -->

        <div class="form-group">

            <label for="profile_image" class="form-label">
                Profile Photo
                <span style="
                    color: var(--text-muted);
                    font-weight: normal;
                ">
                    (Optional)
                </span>
            </label>

            <input
                type="file"
                id="profile_image"
                name="profile_image"
                class="form-control"
                accept="image/jpeg,image/png,image/webp"
            >

            <small style="
                display: block;
                margin-top: 0.4rem;
                color: var(--text-muted);
            ">
                JPG, PNG or WEBP. Maximum size: 2MB.
            </small>

        </div>


        <!-- Password -->

        <div class="form-group">

            <label for="password" class="form-label">
                Password
            </label>

            <div style="position: relative;">

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                    minlength="6"
                    placeholder="At least 6 characters"
                    style="padding-right: 45px;"
                >

                <button
                    type="button"
                    onclick="togglePassword('password', this)"
                    style="
                        position: absolute;
                        right: 12px;
                        top: 50%;
                        transform: translateY(-50%);
                        border: none;
                        background: transparent;
                        cursor: pointer;
                    "
                >

                    <i class="fa-solid fa-eye"></i>

                </button>

            </div>

        </div>


        <!-- Confirm Password -->

        <div class="form-group">

            <label for="confirm_password" class="form-label">
                Confirm Password
            </label>

            <div style="position: relative;">

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    class="form-control"
                    required
                    minlength="6"
                    placeholder="Re-enter your password"
                    style="padding-right: 45px;"
                >

                <button
                    type="button"
                    onclick="togglePassword('confirm_password', this)"
                    style="
                        position: absolute;
                        right: 12px;
                        top: 50%;
                        transform: translateY(-50%);
                        border: none;
                        background: transparent;
                        cursor: pointer;
                    "
                >

                    <i class="fa-solid fa-eye"></i>

                </button>

            </div>

        </div>


        <button
            type="submit"
            class="btn btn-primary btn-block"
            style="margin-top: 1.5rem;"
        >

            <i class="fa-solid fa-user-plus"></i>
            Register Account

        </button>

    </form>


    <script>
        function togglePassword(fieldId, button) {

            const input = document.getElementById(fieldId);
            const icon = button.querySelector('i');

            if (input.type === 'password') {

                input.type = 'text';

                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');

            } else {

                input.type = 'password';

                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');

            }
        }
    </script>


    <div style="
        text-align: center;
        margin-top: 1.5rem;
        font-size: 0.9rem;
        color: var(--text-muted);
    ">

        Already have an account?

        <a href="login.php" style="font-weight: 600;">
            Log In here
        </a>

    </div>

</div>

<?php include 'includes/footer.php'; ?>