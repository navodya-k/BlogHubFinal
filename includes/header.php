<?php
// includes/header.php - Shared header and navigation

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

$page_title = $page_title ?? 'BlogHub - University Blog Application';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape($page_title) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<header class="header">
  <div class="container nav-container">
    <a href="index.php" class="logo">
      <i class="fa-solid fa-feather-pointed"></i> Blog<span>Hub</span>
    </a>

    <button class="mobile-toggle" id="mobile-toggle" aria-label="Toggle navigation">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav>
      <ul class="nav-menu" id="nav-menu">
        <li>
          <a href="index.php"
             class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-house"></i> Home
          </a>
        </li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <li>
            <a href="create.php"
               class="nav-link <?= $current_page === 'create.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-pen-to-square"></i> Create Blog
            </a>
          </li>

          <li>
            <a href="my_blogs.php"
               class="nav-link <?= $current_page === 'my_blogs.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-folder-open"></i> My Blogs
            </a>
          </li>

          <li>
            <div class="user-badge">
              <span class="user-avatar">
                <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
              </span>
              <span><?= escape($_SESSION['username'] ?? 'User') ?></span>
            </div>
          </li>

          <li>
            <a href="logout.php" class="nav-link nav-btn">
              <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
          </li>
        <?php else: ?>
          <li>
            <a href="login.php"
               class="nav-link <?= $current_page === 'login.php' ? 'active' : '' ?>">
              <i class="fa-solid fa-right-to-bracket"></i> Login
            </a>
          </li>

          <li>
            <a href="register.php" class="nav-link nav-btn">
              <i class="fa-solid fa-user-plus"></i> Register
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>

<main class="main-content">
  <div class="container">

    <?php $flash = get_flash_message(); ?>
    <?php if ($flash): ?>
      <div class="alert alert-<?= escape($flash['type']) ?>">
        <?php if ($flash['type'] === 'success'): ?>
          <i class="fa-solid fa-circle-check"></i>
        <?php elseif ($flash['type'] === 'error'): ?>
          <i class="fa-solid fa-circle-exclamation"></i>
        <?php else: ?>
          <i class="fa-solid fa-triangle-exclamation"></i>
        <?php endif; ?>

        <span><?= escape($flash['message']) ?></span>
      </div>
    <?php endif; ?>
