<?php
// ==========================================================================
// Admin -> Settings: manage contact info, GCash/bank payment instructions,
// and core booking rules from the browser without editing includes/config.php.
// ==========================================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking-functions.php';
require_admin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $phone = mb_substr(post_str('business_phone'), 0, 60);
    $email = mb_substr(post_str('business_email'), 0, 150);
    $address = mb_substr(post_str('business_address'), 0, 255);
    $facebook = mb_substr(post_str('business_facebook'), 0, 255);
    $paymentDetails = mb_substr(post_str('payment_details'), 0, 500);

    $deliveryFee = round((float) ($_POST['delivery_fee'] ?? -1), 2);
    $downPct = round((float) ($_POST['down_payment_pct'] ?? -1), 2);
    $maxPerDay = (int) ($_POST['max_bookings_per_day'] ?? 0);
    $minLead = (int) ($_POST['min_lead_days'] ?? -1);
    $cancelCutoff = (int) ($_POST['cancel_cutoff_days'] ?? -1);

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Business email does not look valid.';
    }
    if ($facebook !== '' && (!filter_var($facebook, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $facebook))) {
        $errors[] = 'Facebook link must start with https:// or http://.';
    }
    if ($deliveryFee < 0 || $deliveryFee > 1000000) {
        $errors[] = 'Delivery fee must be 0 or more.';
    }
    if ($downPct < 0 || $downPct > 100) {
        $errors[] = 'Down payment percentage must be between 0 and 100.';
    }
    if ($maxPerDay < 1 || $maxPerDay > 50) {
        $errors[] = 'Max setups per day must be between 1 and 50.';
    }
    if ($minLead < 0 || $minLead > 60) {
        $errors[] = 'Minimum booking notice must be between 0 and 60 days.';
    }
    if ($cancelCutoff < 0 || $cancelCutoff > 60) {
        $errors[] = 'Online cancellation cutoff must be between 0 and 60 days.';
    }

    if (!$errors) {
        save_app_settings($conn, [
            'business_phone'       => $phone,
            'business_email'       => $email,
            'business_address'     => $address,
            'business_facebook'    => $facebook,
            'payment_details'      => $paymentDetails,
            'delivery_fee'         => number_format($deliveryFee, 2, '.', ''),
            'down_payment_rate'    => number_format($downPct / 100, 4, '.', ''),
            'max_bookings_per_day' => (string) $maxPerDay,
            'min_lead_days'        => (string) $minLead,
            'cancel_cutoff_days'   => (string) $cancelCutoff,
        ]);
        flash('success', 'Settings saved. The site is using your updated values right away.');
        redirect('admin/settings.php');
    }
}

$form = [
    'business_phone'       => $errors ? post_str('business_phone') : BUSINESS_PHONE,
    'business_email'       => $errors ? post_str('business_email') : BUSINESS_EMAIL,
    'business_address'     => $errors ? post_str('business_address') : BUSINESS_ADDRESS,
    'business_facebook'    => $errors ? post_str('business_facebook') : BUSINESS_FACEBOOK,
    'payment_details'      => $errors ? post_str('payment_details') : PAYMENT_DETAILS,
    'delivery_fee'         => $errors ? post_str('delivery_fee') : number_format(DELIVERY_FEE, 2, '.', ''),
    'down_payment_pct'     => $errors ? post_str('down_payment_pct') : (string) round(DOWN_PAYMENT_RATE * 100),
    'max_bookings_per_day' => $errors ? post_str('max_bookings_per_day') : (string) MAX_BOOKINGS_PER_DAY,
    'min_lead_days'        => $errors ? post_str('min_lead_days') : (string) MIN_LEAD_DAYS,
    'cancel_cutoff_days'   => $errors ? post_str('cancel_cutoff_days') : (string) CANCEL_CUTOFF_DAYS,
];

$pageTitle = "Settings | Admin";
$activePage = "admin";
$adminPage = "settings";
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<section class="container admin-page">
  <div class="admin-head">
    <div>
      <h1 class="admin-title">Settings</h1>
      <p class="muted">Update contact info, GCash/bank payment instructions, and booking rules without editing code.</p>
    </div>
  </div>

  <?php if ($errors): ?>
    <div class="form-errors" role="alert">
      <strong>Please fix the following:</strong>
      <ul><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="POST">
    <?php echo csrf_field(); ?>
    <div class="detail-grid">
      <div class="panel">
        <h2 class="panel-title">Contact &amp; payment details</h2>
        <p class="panel-note">Leave any contact field blank to hide it from the footer and Contact page.</p>

        <div class="form-row">
          <label for="business_phone">Phone / mobile</label>
          <input type="text" id="business_phone" name="business_phone" maxlength="60" placeholder="e.g. 0917 123 4567" value="<?php echo e($form['business_phone']); ?>" />
        </div>
        <div class="form-row">
          <label for="business_email">Email address</label>
          <input type="email" id="business_email" name="business_email" maxlength="150" placeholder="e.g. hello@romerospartyneeds.com" value="<?php echo e($form['business_email']); ?>" />
        </div>
        <div class="form-row">
          <label for="business_address">Address / area served</label>
          <input type="text" id="business_address" name="business_address" maxlength="255" placeholder="Street, Barangay, City" value="<?php echo e($form['business_address']); ?>" />
        </div>
        <div class="form-row">
          <label for="business_facebook">Facebook page URL</label>
          <input type="url" id="business_facebook" name="business_facebook" maxlength="255" placeholder="https://www.facebook.com/yourpage" value="<?php echo e($form['business_facebook']); ?>" />
        </div>
        <div class="form-row">
          <label for="payment_details">GCash / bank payment details <span class="label-hint">(shown on the customer's booking page)</span></label>
          <textarea id="payment_details" name="payment_details" rows="3" maxlength="500" placeholder="e.g. GCash 0917 123 4567 (J. Romero) · BDO 0012 3456 7890"><?php echo e($form['payment_details']); ?></textarea>
        </div>
      </div>

      <div class="panel">
        <h2 class="panel-title">Booking &amp; business rules</h2>
        <p class="panel-note">Applies to new bookings and availability checks; existing bookings keep their saved totals.</p>

        <div class="time-row">
          <div class="form-row">
            <label for="delivery_fee">Delivery, setup &amp; pickup fee (<?php echo CURRENCY; ?>)</label>
            <input type="number" id="delivery_fee" name="delivery_fee" min="0" step="0.01" required value="<?php echo e($form['delivery_fee']); ?>" />
          </div>
          <div class="form-row">
            <label for="down_payment_pct">Suggested down payment (%)</label>
            <input type="number" id="down_payment_pct" name="down_payment_pct" min="0" max="100" step="1" required value="<?php echo e($form['down_payment_pct']); ?>" />
          </div>
        </div>
        <div class="time-row">
          <div class="form-row">
            <label for="max_bookings_per_day">Max setups per day (crew capacity)</label>
            <input type="number" id="max_bookings_per_day" name="max_bookings_per_day" min="1" max="50" required value="<?php echo e($form['max_bookings_per_day']); ?>" />
          </div>
          <div class="form-row">
            <label for="min_lead_days">Minimum notice (days)</label>
            <input type="number" id="min_lead_days" name="min_lead_days" min="0" max="60" required value="<?php echo e($form['min_lead_days']); ?>" />
          </div>
        </div>
        <div class="form-row">
          <label for="cancel_cutoff_days">Customer online cancel cutoff (days before event)</label>
          <input type="number" id="cancel_cutoff_days" name="cancel_cutoff_days" min="0" max="60" required value="<?php echo e($form['cancel_cutoff_days']); ?>" />
        </div>

        <button type="submit" class="btn-primary">Save settings</button>
      </div>
    </div>
  </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
