  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col footer-col--brand">
          <a class="footer-brand" href="index.php">Romero's Party Needs</a>
          <p>Party rentals, hosting, and event organizing &mdash; one family business, everything your celebration needs.</p>
          <!-- Add your address / phone / email here when you're ready. -->
        </div>

        <div class="footer-col">
          <h4 class="footer-title">Explore</h4>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="services.php">Services &amp; Rentals</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="contact.php">Contact</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4 class="footer-title">Account</h4>
          <ul class="footer-links">
            <?php if (!empty($isLoggedIn)): ?>
              <li><a href="logout.php">Log out</a></li>
            <?php else: ?>
              <li><a href="login.php">Log in</a></li>
              <li><a href="signup.php">Sign up</a></li>
            <?php endif; ?>
          </ul>
        </div>

        <div class="footer-col">
          <h4 class="footer-title">Hosting partner</h4>
          <p>
            Hosting and event organizing by
            <a href="https://www.facebook.com/southflaneurevents" target="_blank" rel="noopener">South Flaneur Events</a>.
          </p>
        </div>
      </div>

      <div class="footer-bottom">
        <p class="mb-0">
          &copy; <?php echo date("Y"); ?> Romero's Party Needs. All Rights Reserved.
        </p>
      </div>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/script.js"></script>
  </body>

  </html>
