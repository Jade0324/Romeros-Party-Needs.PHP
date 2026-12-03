<?php
require_once 'includes/db.php';
require_once 'includes/booking-functions.php';

// Pulled live from the database, so anything the admin adds/edits in
// Admin > Inventory or Admin > Services shows up here automatically.
$categories = db_all($conn, "SELECT * FROM categories ORDER BY sort_order");
$items = get_item_availability($conn, null);
$services = get_service_availability($conn, null);

$itemsByCategory = [];
foreach ($items as $item) {
    $itemsByCategory[$item['category_id']][] = $item;
}
// Only categories that have items are shown (and numbered).
$categories = array_values(array_filter($categories, fn($c) => !empty($itemsByCategory[$c['id']])));

$pageTitle = "Services & Rentals | Romero's Party Needs";
$activePage = "services";
$pageScripts = ['services.js'];
require_once 'includes/header.php';
?>

    <header class="page-header">
      <img class="page-header-bg" <?php echo wide_photo('rpn-tbch-2.jpg'); ?> alt="" />
      <div class="container page-header-content">
        <h1 class="page-title">Services &amp; rentals</h1>
        <p class="page-sub">
          Everything for the setup, and everyone to run the day. Mix and match,
          or book it all in one go.
        </p>
      </div>
    </header>

    <section class="section rentals" id="rentals">
      <div class="container">
        <div class="section-head reveal">
          <span class="eyebrow">Rentals</span>
          <h2 class="section-title">Party equipment rentals</h2>
        </div>
        <div class="rental-grid">
          <?php foreach ($categories as $i => $cat): ?>
            <div class="rental reveal">
              <span class="rental-num"><?php echo sprintf('%02d', $i + 1); ?></span>
              <h3><?php echo e($cat['name']); ?></h3>
              <p><?php echo e($cat['description']); ?></p>
              <a class="link-arrow" href="#<?php echo e($cat['slug']); ?>">See prices</a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Price list + availability check (fed by the database; services.js
         fills in what's free when a date is picked). -->
    <section class="section section--flush-top" id="prices">
      <div class="container">
        <div class="price-head">
          <div class="reveal">
            <span class="eyebrow">Prices &amp; availability</span>
            <h2 class="section-title">The price list</h2>
            <p class="price-head-note">
              Rental prices are per event day. Pick a date to see how many of
              each item are still free.
            </p>
          </div>
          <form class="date-check reveal" id="dateCheck" onsubmit="return false;">
            <label for="checkDate">Check a date</label>
            <input type="date" id="checkDate" min="<?php echo date('Y-m-d', strtotime('+' . MIN_LEAD_DAYS . ' days')); ?>" />
            <span class="date-check-result" id="dateCheckResult" aria-live="polite"></span>
          </form>
        </div>

        <?php foreach ($categories as $i => $cat): ?>
          <div class="price-block" id="<?php echo e($cat['slug']); ?>">
            <div class="price-block-head">
              <span class="rental-num"><?php echo sprintf('%02d', $i + 1); ?></span>
              <h3><?php echo e($cat['name']); ?></h3>
              <p><?php echo e($cat['description']); ?></p>
              <?php if ($cat['image']): ?>
                <img loading="lazy" decoding="async" src="<?php echo e($cat['image']); ?>" alt="<?php echo e($cat['name']); ?> by Romero's Party Needs" />
              <?php endif; ?>
            </div>
            <ul class="price-list">
              <?php foreach ($itemsByCategory[$cat['id']] as $item): ?>
                <li data-item-id="<?php echo (int) $item['id']; ?>">
                  <span class="price-list-name">
                    <?php if ($item['image']): ?><img class="price-list-thumb" src="<?php echo e($item['image']); ?>" alt="<?php echo e($item['name']); ?>" loading="lazy" /><?php endif; ?>
                    <?php echo e($item['name']); ?>
                    <small><?php echo e($item['description']); ?></small>
                  </span>
                  <span class="price-list-stock" data-total="<?php echo (int) $item['total_quantity']; ?>">
                    <?php echo (int) $item['total_quantity']; ?> in inventory
                  </span>
                  <span class="price-list-price"><?php echo peso($item['price']); ?> <small>/ <?php echo e($item['unit']); ?></small></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>

        <p class="fine-print">
          A flat <?php echo peso(DELIVERY_FEE); ?> delivery, setup and pickup fee is added to
          bookings with rental items.
        </p>
      </div>
    </section>

    <section class="section section--flush-top">
      <div class="container">
        <div class="gallery-grid gallery-grid--6">
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async" src="assets/img/rpn-tbch.jpg" alt="Red and green Christmas party table setup" />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async" src="assets/img/rpn-tbch-2.jpg" alt="Pink poolside reception seating" />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async" src="assets/img/rpn-tbch-3.jpg" alt="Poolside patio table and chair setup" />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async" src="assets/img/rpn-tbch-5.jpg" alt="Black and gold table setup on a patio" />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async" src="assets/img/rpn-bd.jpg" alt="Catering table with pink skirting and chafing dish" />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async" src="assets/img/rpn-bd-2.jpg" alt="70th birthday balloon backdrop" />
          </div>
        </div>
      </div>
    </section>

    <section class="section section--dark" id="professional">
      <div class="container">
        <div class="section-head reveal">
          <span class="eyebrow">Hosting &amp; organizing</span>
          <h2 class="section-title">Professional services</h2>
          <p class="partner-note">
            Hosting and event coordination is handled by
            <a href="https://www.facebook.com/southflaneurevents" target="_blank" rel="noopener">South Flaneur Events</a>,
            our partner company run by family and close friends — booked
            through us as one seamless package.
          </p>
        </div>
        <div class="service-grid">
          <?php foreach ($services as $svc): ?>
            <div class="service-card reveal" data-service-id="<?php echo (int) $svc['id']; ?>">
              <?php if ($svc['image']): ?>
                <img loading="lazy" decoding="async" src="<?php echo e($svc['image']); ?>" alt="<?php echo e($svc['name']); ?>" />
              <?php endif; ?>
              <h3><?php echo e($svc['name']); ?></h3>
              <p><?php echo e($svc['description']); ?></p>
              <p class="service-price"><?php echo peso($svc['price']); ?> <small>per event</small></p>
              <span class="service-slot" aria-live="polite"></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="cta-band">
      <div class="container cta-band-content">
        <h2>Ready to book?</h2>
        <p>
          Pick your date, choose your items and services, and see your total
          before you submit.
        </p>
        <div class="cta-actions">
          <a href="book.php" class="btn-primary">Book now</a>
          <a href="contact.php" class="btn-ghost">Get in touch</a>
        </div>
      </div>
    </section>

<?php require_once 'includes/footer.php'; ?>
