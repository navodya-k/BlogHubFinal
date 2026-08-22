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

    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 30) {
        $errors[] = 'Username must be between 3 and 30 characters.';
    }

    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ?"
        );
        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $errors[] = 'Username or Email is already registered.';
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO users (username, email, password, role)
             VALUES (?, ?, ?, 'user')"
        );

        if ($stmt->execute([$username, $email, $hashed_password])) {
            set_flash_message(
                'success',
                'Registration successful! You can now log in.'
            );
            header('Location: login.php');
            exit();
        }

        $errors[] = 'An error occurred during registration. Please try again.';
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

  <form action="register.php" method="POST" class="auth-form">
    <div class="form-group">
      <label for="username" class="form-label">Username</label>
      <input type="text"
             id="username"
             name="username"
             class="form-control"
             value="<?= escape($username) ?>"
             required
             minlength="3"
             maxlength="30"
             placeholder="e.g. john_doe">
    </div>

    <div class="form-group">
      <label for="email" class="form-label">Email Address</label>
      <input type="email"
             id="email"
             name="email"
             class="form-control"
             value="<?= escape($email) ?>"
             required
             placeholder="e.g. john@example.com">
    </div>

  <!-- <div class="form-group">
      <label for="password" class="form-label">Password</label>
      <input type="password"
             id="password"
             name="password"
             class="form-control"
             required
             minlength="6"
             placeholder="At least 6 characters">
        </div> -->
    <div class="form-group">
    <label for="password" class="form-label">Password</label>

    <div style="position: relative;">
        <input type="password"
               id="password"
               name="password"
               class="form-control"
               required
               minlength="6"
               placeholder="At least 6 characters"
               style="padding-right: 45px;">

        <button type="button"
                onclick="togglePassword('password', this)"
                style="
                    position: absolute;
                    right: 12px;
                    top: 50%;
                    transform: translateY(-50%);
                    border: none;
                    background: transparent;
                    cursor: pointer;
                ">
            <i class="fa-solid fa-eye"></i>
        </button>
    </div>
</div>


     <!--<div class="form-group">
      <label for="confirm_password" class="form-label">Confirm Password</label>
      <input type="password"
             id="confirm_password"
             name="confirm_password"
             class="form-control"
             required
             placeholder="Re-enter your password">
    </div>  -->
<div class="form-group">
    <label for="confirm_password" class="form-label">Confirm Password</label>

    <div style="position: relative;">
        <input type="password"
               id="confirm_password"
               name="confirm_password"
               class="form-control"
               required
               placeholder="Re-enter your password"
               style="padding-right: 45px;">

        <button type="button"
                onclick="togglePassword('confirm_password', this)"
                style="
                    position: absolute;
                    right: 12px;
                    top: 50%;
                    transform: translateY(-50%);
                    border: none;
                    background: transparent;
                    cursor: pointer;
                ">
            <i class="fa-solid fa-eye"></i>
        </button>
    </div>
</div>

    <button type="submit"
            class="btn btn-primary btn-block"
            style="margin-top: 1.5rem;">
      <i class="fa-solid fa-user-plus"></i> Register Account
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

  <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-muted);">
    Already have an account?
    <a href="login.php" style="font-weight: 600;">Log In here</a>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
