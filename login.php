<?php
// login.php - User login

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit();
}

$error = '';
$login_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login_input === '' || $password === '') {
        $error = 'Please enter both your email/username and password.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE email = ? OR username = ?"
        );
        $stmt->execute([$login_input, $login_input]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            set_flash_message(
                'success',
                'Welcome back, ' . $user['username'] . '!'
            );

            header('Location: index.php');
            exit();
        }

        $error = 'Invalid credentials. Please check your username/email and password.';
    }
}

$page_title = 'Login - BlogHub';
include 'includes/header.php';
?>

<div class="auth-wrapper">
  <div class="auth-header">
    <h2>Welcome Back</h2>
    <p style="color: var(--text-muted);">
      Enter your credentials to access your BlogHub account.
    </p>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span><?= escape($error) ?></span>
    </div>
  <?php endif; ?>

  <form action="login.php" method="POST" class="auth-form">
    <div class="form-group">
      <label for="login_input" class="form-label">Email or Username</label>
      <input type="text"
             id="login_input"
             name="login_input"
             class="form-control"
             value="<?= escape($login_input) ?>"
             required
             placeholder="Enter email or username">
    </div>

    <div class="form-group">
      <label for="password" class="form-label">Password</label>
      <input type="password"
             id="password"
             name="password"
             class="form-control"
             required
             placeholder="Enter password">
    </div>

    <button type="submit"
            class="btn btn-primary btn-block"
            style="margin-top: 1.5rem;">
      <i class="fa-solid fa-right-to-bracket"></i> Log In
    </button>
  </form>

  <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-muted);">
    Don't have an account yet?
    <a href="register.php" style="font-weight: 600;">Register here</a>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
