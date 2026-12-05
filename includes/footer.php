  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col footer-col--brand">
          <a class="footer-brand" href="<?php echo url('index.php'); ?>"><?php echo e(BUSINESS_NAME); ?></a>
          <p>Party rentals, hosting, and event organizing &mdash; one family business, everything your celebration needs.</p>
          <?php $contacts = business_contacts(); if ($contacts): ?>
            <ul class="footer-contact">
              <?php foreach ($contacts as $row): ?>
                <li><?php echo business_contact_html($row); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <div class="footer-col">
          <h4 class="footer-title">Explore</h4>
          <ul class="footer-links">
            <li><a href="<?php echo url('index.php'); ?>">Home</a></li>
            <li><a href="<?php echo url('services.php'); ?>">Services &amp; Rentals</a></li>
            <li><a href="<?php echo url('about.php'); ?>">About Us</a></li>
            <li><a href="<?php echo url('contact.php'); ?>">Contact</a></li>
            <li><a href="<?php echo url('book.php'); ?>">Book now</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4 class="footer-title">Account</h4>
          <ul class="footer-links">
            <?php if (is_logged_in()): ?>
              <li><a href="<?php echo url('account.php'); ?>">My bookings</a></li>
              <li><a href="<?php echo url('appointment.php'); ?>">Book an appointment</a></li>
              <?php if (is_admin()): ?>
                <li><a href="<?php echo url('admin/index.php'); ?>">Admin dashboard</a></li>
              <?php endif; ?>
              <li><a href="<?php echo url('logout.php'); ?>">Log out</a></li>
            <?php else: ?>
              <li><a href="<?php echo url('login.php'); ?>">Log in</a></li>
              <li><a href="<?php echo url('signup.php'); ?>">Sign up</a></li>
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
        <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo e(BUSINESS_NAME); ?>. All Rights Reserved.</p>
      </div>
    </div>
  </footer>

  <script>
    // Values the page scripts need (API paths are built from this).
    window.RPN = {
      baseUrl: <?php echo json_encode(BASE_URL); ?>,
      currency: <?php echo json_encode(CURRENCY); ?>,
      deliveryFee: <?php echo json_encode(DELIVERY_FEE); ?>,
      downPaymentRate: <?php echo json_encode(DOWN_PAYMENT_RATE); ?>,
      today: <?php echo json_encode(today()); ?>
    };
  </script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?php echo asset('assets/js/script.js'); ?>"></script>
  <?php foreach (($pageScripts ?? []) as $script): ?>
    <script src="<?php echo asset('assets/js/' . $script); ?>"></script>
  <?php endforeach; ?>
</body>
</html>
