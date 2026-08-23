  </div>
</main>

<footer class="footer">
  <div class="container">

    <div class="footer-content">

      <a href="index.php" class="logo footer-logo">
        <i class="fa-solid fa-feather-pointed"></i>
        Blog<span>Hub</span>
      </a>

      <p class="footer-description">
        A blogging platform for sharing ideas, experiences, and knowledge.
      </p>

      <div class="footer-links">
        <a href="index.php">Home</a>

        <?php if (!isset($_SESSION['user_id'])): ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
        <?php else: ?>
          <a href="create.php">Create Blog</a>
          <a href="my_blogs.php">My Blogs</a>
        <?php endif; ?>
      </div>

    </div>

    <div class="footer-bottom">
      &copy; <?= date('Y') ?> BlogHub Application. All Rights Reserved.
    </div>

  </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>