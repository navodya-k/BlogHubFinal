    </div>
  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-content">
        <div class="footer-brand">
          <a href="index.php" class="logo" style="font-size: 1.4rem;">
            <i class="fa-solid fa-feather-pointed"></i> Blog<span>Hub</span>
          </a>

          <p style="margin-top: 0.5rem; font-size: 0.88rem; color: #64748b;">
            A blogging platform for sharing ideas, experiences, and knowledge.
          </p>
        </div>

        <div class="footer-links" style="text-align: center; width: 100%;">
          <a href="index.php"
             style="color: #94a3b8; margin-right: 1rem; font-size: 0.9rem;">
            Home
          </a>

          <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="login.php"
               style="color: #94a3b8; margin-right: 1rem; font-size: 0.9rem;">
              Login
            </a>
            <a href="register.php"
               style="color: #94a3b8; font-size: 0.9rem;">
              Register
            </a>
          <?php else: ?>
            <a href="create.php"
               style="color: #94a3b8; margin-right: 1rem; font-size: 0.9rem;">
              Create Blog
            </a>
            <a href="my_blogs.php"
               style="color: #94a3b8; font-size: 0.9rem;">
              My Blogs
            </a>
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
