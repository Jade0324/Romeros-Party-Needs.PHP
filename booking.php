<?php
require_once 'includes/db.php';
require_once 'includes/booking-functions.php';

require_login();

$ref = strtoupper(trim($_GET['ref'] ?? ''));
$row = db_one($conn, "SELECT id, user_id FROM bookings WHERE reference = ?", "s", [$ref]);

// Customers only see their own bookings (admins can see all).
if (!$row || ((int) $row['user_id'] !== current_user_id() && !is_admin())) {
    render_error_page(404, 'Booking not found', 'Check the booking reference, or find it under My bookings.');
}

$booking = get_booking_details($conn, (int) $row['id']);
$isOwner = (int) $booking['user_id'] === current_user_id();
$back = 'booking.php?ref=' . urlencode($booking['reference']);
$proofError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'cancel') {
    require_csrf();
    $cancelled = false;
    $hadPendingProofs = false;
    mysqli_begin_transaction($conn);
    try {
        $live = db_one($conn, "SELECT id, user_id, status, event_date FROM bookings WHERE id = ? FOR UPDATE", "i", [$booking['id']]);
        if ($live && (int) $live['user_id'] === current_user_id() && customer_can_cancel($live)) {
            db_exec($conn, "UPDATE bookings SET status = 'cancelled' WHERE id = ?", "i", [$booking['id']]);
            add_booking_log($conn, (int) $booking['id'], 'cancelled', 'Cancelled by customer', current_user_id());
            // Appointments for a cancelled event aren't needed any more.
            db_exec($conn, "UPDATE appointments SET status = 'cancelled' WHERE booking_id = ? AND status = 'scheduled'", "i", [$booking['id']]);
            $hadPendingProofs = (int) db_value($conn, "SELECT COUNT(*) FROM payment_proofs WHERE booking_id = ? AND status = 'pending'", "i", [$booking['id']]) > 0;
            mysqli_commit($conn);
            $cancelled = true;
        } else {
            mysqli_rollback($conn);
        }
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        error_log('Customer cancel failed: ' . $ex->getMessage());
    }

    if ($cancelled) {
        notify_booking_customer($conn, (int) $booking['id'], 'Booking cancelled', 'Your booking has been cancelled and its reserved items have been released.');
        flash('success', "Booking {$booking['reference']} was cancelled. The items have been released."
            . ($hadPendingProofs ? ' Your pending payment proof remains visible to our team if a refund is needed.' : ''));
    } else {
        flash('error', 'This booking can no longer be cancelled online. Please contact us.');
    }
    redirect($back);
}

// ---- Customer sends a payment screenshot (GCash / bank transfer) --------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'proof') {
    require_csrf();
    $amount = round((float) ($_POST['amount'] ?? 0), 2);
    $method = post_str('method');
    $refNo = mb_substr(post_str('reference_no'), 0, 100);
    $paidOn = clean_date(post_str('paid_on'));
    $note = mb_substr(post_str('proof_note'), 0, 255);
    $waiting = count(array_filter($booking['proofs'], fn ($p) => $p['status'] === 'pending'));

    if (!$isOwner || !customer_can_send_proof($booking)) {
        $proofError = 'This booking has nothing left to pay online.';
    } elseif ($waiting >= MAX_PENDING_PROOFS) {
        $proofError = "You already have $waiting proofs waiting for review. We'll check them soon.";
    } elseif ($amount <= 0 || $amount > $booking['balance'] + 0.001) {
        $proofError = 'Enter the amount you paid (up to your balance of ' . peso($booking['balance']) . ').';
    } elseif (!in_array($method, PROOF_METHODS, true)) {
        $proofError = 'Choose how you paid: GCash or bank transfer.';
    } elseif (!$paidOn || $paidOn > today() || $paidOn < date('Y-m-d', strtotime('-90 days'))) {
        $proofError = 'Enter the date you sent the payment (today or earlier).';
    } else {
        $upload = save_uploaded_image('screenshot', PROOF_DIR);
        if (isset($upload['error'])) {
            $proofError = str_replace('photo', 'screenshot', $upload['error']);
        } elseif ($upload['path'] === null) {
            $proofError = 'Attach a screenshot or photo of your receipt.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $live = db_one($conn, "SELECT id, status, total_amount FROM bookings WHERE id = ? FOR UPDATE", "i", [$booking['id']]);
                $liveWaiting = (int) db_value($conn, "SELECT COUNT(*) FROM payment_proofs WHERE booking_id = ? AND status = 'pending'", "i", [$booking['id']]);
                $liveBalance = $live ? max(0, (float) $live['total_amount'] - booking_amount_paid($conn, (int) $booking['id'])) : 0;

                if (!$live || $live['status'] === 'cancelled' || $liveBalance <= 0) {
                    mysqli_rollback($conn);
                    delete_uploaded_image($upload['path'], PROOF_DIR);
                    $proofError = 'This booking has nothing left to pay online.';
                } elseif ($liveWaiting >= MAX_PENDING_PROOFS) {
                    mysqli_rollback($conn);
                    delete_uploaded_image($upload['path'], PROOF_DIR);
                    $proofError = "You already have $liveWaiting proofs waiting for review. We'll check them soon.";
                } elseif ($amount > $liveBalance + 0.001) {
                    mysqli_rollback($conn);
                    delete_uploaded_image($upload['path'], PROOF_DIR);
                    $proofError = 'Enter the amount you paid (up to your balance of ' . peso($liveBalance) . ').';
                } else {
                    db_exec(
                        $conn,
                        "INSERT INTO payment_proofs (booking_id, uploaded_by, amount, method, reference_no, paid_on, image, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        "iidsssss",
                        [$booking['id'], current_user_id(), $amount, $method, $refNo ?: null, $paidOn, $upload['path'], $note ?: null]
                    );
                    add_booking_log($conn, (int) $booking['id'], 'proof', 'Proof of payment sent: ' . peso($amount) . ' by ' . PAYMENT_METHODS[$method] . ($refNo ? " (ref $refNo)" : '') . ' — waiting for review', current_user_id());
                    mysqli_commit($conn);
                    flash('success', "Thanks! We got your proof of payment for " . peso($amount) . ". We'll check it and update your balance.");
                    redirect($back);
                }
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                delete_uploaded_image($upload['path'], PROOF_DIR);
                error_log('Proof upload save failed: ' . $ex->getMessage());
                $proofError = 'Could not save your proof of payment. Please try again.';
            }
        }
    }
}

// ---- Customer takes back a proof that hasn't been reviewed yet -----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'withdraw_proof') {
    require_csrf();
    $proofId = (int) ($_POST['proof_id'] ?? 0);
    $removed = null;

    if ($isOwner && $proofId > 0) {
        mysqli_begin_transaction($conn);
        try {
            $proof = db_one($conn, "SELECT * FROM payment_proofs WHERE id = ? AND booking_id = ? AND status = 'pending' FOR UPDATE", "ii", [$proofId, $booking['id']]);
            if ($proof && db_affected($conn, "DELETE FROM payment_proofs WHERE id = ? AND booking_id = ? AND status = 'pending'", "ii", [$proofId, $booking['id']]) === 1) {
                add_booking_log($conn, (int) $booking['id'], 'proof_withdrawn', 'Proof of payment for ' . peso($proof['amount']) . ' withdrawn by customer', current_user_id());
                mysqli_commit($conn);
                $removed = $proof;
            } else {
                mysqli_rollback($conn);
            }
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            error_log('Proof withdraw failed: ' . $ex->getMessage());
        }
    }

    if ($removed) {
        delete_uploaded_image($removed['image'], PROOF_DIR);
        flash('success', 'Your proof of payment was removed.');
    } else {
        flash('error', 'That proof was already reviewed, so it can no longer be removed.');
    }
    redirect($back);
}

$isActive = in_array($booking['status'], ['pending', 'confirmed'], true);
$downPayment = round($booking['total_amount'] * DOWN_PAYMENT_RATE, 2);

$pageTitle = "Booking {$booking['reference']} | Romero's Party Needs";
$activePage = "account";
require_once 'includes/header.php';
?>

<header class="page-header page-header--plain">
  <div class="container page-header-content">
    <p class="page-eyebrow"><a href="account.php">&larr; My bookings</a></p>
    <h1 class="page-title">Booking <?php echo e($booking['reference']); ?></h1>
    <p class="page-sub"><?php echo e($booking['event_type']); ?> on <?php echo fmt_date($booking['event_date'], 'l, F j, Y'); ?></p>
  </div>
</header>

<section class="container detail-page">
  <div class="detail-status-bar">
    <div>
      <?php echo status_badge($booking['status']); ?>
      <?php echo status_badge($booking['payment_status']); ?>
    </div>
    <div class="detail-actions no-print">
      <button type="button" class="btn-ghost" onclick="window.print()">Print booking slip</button>
      <?php if ((int) $booking['user_id'] === current_user_id() && $booking['status'] === 'pending' && $booking['event_date'] >= today()): ?>
        <a class="btn-ghost" href="book.php?edit=<?php echo urlencode($booking['reference']); ?>">Edit booking</a>
      <?php endif; ?>
      <?php if ($isActive): ?>
        <a class="btn-ghost" href="appointment.php?booking=<?php echo urlencode($booking['reference']); ?>">Schedule a visit</a>
      <?php endif; ?>
      <?php if ((int) $booking['user_id'] === current_user_id() && customer_can_cancel($booking)): ?>
        <form method="POST" class="inline-form" data-confirm="Cancel booking <?php echo e($booking['reference']); ?>? This releases all reserved items.">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="cancel" />
          <button type="submit" class="btn-danger-link">Cancel booking</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($booking['status'] === 'pending'): ?>
    <p class="notice">We're reviewing your booking and will confirm it soon. Your items are held for this date in the meantime.<?php if ($isOwner && $booking['event_date'] >= today()): ?> You can still <a href="book.php?edit=<?php echo urlencode($booking['reference']); ?>">edit it</a> until it's confirmed.<?php endif; ?></p>
  <?php elseif ($booking['status'] === 'confirmed' && $booking['payment_status'] === 'unpaid'): ?>
    <p class="notice">Confirmed! A down payment of <strong><?php echo peso($downPayment); ?></strong> secures your booking.<?php if (PAYMENT_DETAILS === ''): ?> Our team will message you the payment details.<?php endif; ?> Paid by GCash or bank transfer? <a href="#send-proof">Send us the screenshot</a>.</p>
  <?php endif; ?>

  <div class="detail-grid">
    <div class="panel">
      <h2 class="panel-title">Event &amp; setup schedule</h2>
      <dl class="detail-list">
        <div><dt>Date</dt><dd><?php echo fmt_date($booking['event_date'], 'l, F j, Y'); ?></dd></div>
        <div><dt>Crew arrives for setup</dt><dd><?php echo fmt_time($booking['setup_time']); ?></dd></div>
        <div><dt>Event time</dt><dd><?php echo fmt_time($booking['event_start']); ?> – <?php echo fmt_time($booking['event_end']); ?></dd></div>
        <div><dt>Pickup</dt><dd>After <?php echo fmt_time($booking['event_end']); ?></dd></div>
        <div><dt>Venue</dt><dd><?php echo e($booking['venue_address']); ?></dd></div>
        <div><dt>Guests</dt><dd><?php echo (int) $booking['guest_count']; ?></dd></div>
        <?php if ($booking['notes']): ?><div><dt>Your notes</dt><dd><?php echo nl2br(e($booking['notes'])); ?></dd></div><?php endif; ?>
      </dl>
    </div>

    <div class="panel">
      <h2 class="panel-title">Payment</h2>
      <dl class="detail-list">
        <div><dt>Total</dt><dd><strong><?php echo peso($booking['total_amount']); ?></strong></dd></div>
        <div><dt>Paid so far</dt><dd><?php echo peso($booking['amount_paid']); ?></dd></div>
        <div><dt>Balance</dt><dd><?php echo peso($booking['balance']); ?></dd></div>
        <div><dt>Suggested down payment</dt><dd><?php echo peso($downPayment); ?></dd></div>
      </dl>
      <?php if ($booking['active_payments']): ?>
        <table class="data-table data-table--compact">
          <thead><tr><th>Date</th><th>Method</th><th class="num">Amount</th></tr></thead>
          <tbody>
            <?php foreach ($booking['active_payments'] as $p): ?>
              <tr>
                <td><?php echo fmt_date($p['paid_at'], 'M j, Y'); ?></td>
                <td><?php echo e(PAYMENT_METHODS[$p['method']] ?? $p['method']); ?></td>
                <td class="num"><?php echo peso($p['amount']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <?php if ($booking['proofs']): ?>
        <h3 class="panel-subtitle">Proofs you sent</h3>
        <ul class="proof-list">
          <?php foreach ($booking['proofs'] as $pr): ?>
            <li class="proof-item">
              <a class="proof-thumb" href="<?php echo url('proof.php?id=' . (int) $pr['id']); ?>" target="_blank" rel="noopener" title="Open the screenshot">
                <img src="<?php echo url('proof.php?id=' . (int) $pr['id']); ?>" alt="Payment screenshot" loading="lazy" />
              </a>
              <div class="proof-info">
                <strong><?php echo peso($pr['amount']); ?></strong> · <?php echo e(PAYMENT_METHODS[$pr['method']] ?? $pr['method']); ?>
                <?php if ($pr['reference_no']): ?><span class="muted small">ref <?php echo e($pr['reference_no']); ?></span><?php endif; ?>
                <br /><span class="muted small">Paid <?php echo fmt_date($pr['paid_on'], 'M j, Y'); ?> · sent <?php echo fmt_date($pr['created_at'], 'M j, g:i A'); ?></span>
                <br /><?php echo proof_badge($pr['status']); ?>
                <?php if ($pr['status'] === 'rejected' && $pr['review_note']): ?><span class="small proof-reason"><?php echo e($pr['review_note']); ?></span><?php endif; ?>
              </div>
              <?php if ($isOwner && $pr['status'] === 'pending'): ?>
                <form method="POST" class="inline-form no-print" data-confirm="Remove this proof of payment?">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="withdraw_proof" />
                  <input type="hidden" name="proof_id" value="<?php echo (int) $pr['id']; ?>" />
                  <button type="submit" class="btn-danger-link">Remove</button>
                </form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($isOwner && customer_can_send_proof($booking)): ?>
        <details class="proof-send no-print" id="send-proof" <?php echo $proofError !== '' ? 'open' : ''; ?>>
          <summary>Paid by GCash or bank transfer? Send us the screenshot</summary>
          <?php if (PAYMENT_DETAILS !== ''): ?>
            <p class="proof-where"><span class="contact-label">Send payments to</span> <?php echo e(PAYMENT_DETAILS); ?></p>
          <?php endif; ?>
          <?php if ($proofError !== ''): ?>
            <p class="form-alert form-alert--error"><?php echo e($proofError); ?></p>
          <?php endif; ?>
          <form method="POST" action="<?php echo e($back); ?>#send-proof" enctype="multipart/form-data" class="compact-form proof-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="proof" />
            <div class="time-row">
              <div class="form-row">
                <label for="proofAmount">Amount paid</label>
                <input type="number" id="proofAmount" name="amount" step="0.01" min="0.01" max="<?php echo e($booking['balance']); ?>" required
                       value="<?php echo old('amount', number_format($booking['amount_paid'] > 0 ? $booking['balance'] : min($booking['balance'], $downPayment), 2, '.', '')); ?>" />
              </div>
              <div class="form-row">
                <label for="proofMethod">Paid by</label>
                <select id="proofMethod" name="method">
                  <?php foreach (PROOF_METHODS as $m): ?>
                    <option value="<?php echo e($m); ?>" <?php echo ($_POST['method'] ?? '') === $m ? 'selected' : ''; ?>><?php echo e(PAYMENT_METHODS[$m]); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-row">
                <label for="proofDate">Date paid</label>
                <input type="date" id="proofDate" name="paid_on" max="<?php echo today(); ?>" required value="<?php echo old('paid_on', today()); ?>" />
              </div>
            </div>
            <div class="time-row">
              <div class="form-row">
                <label for="proofRef">Reference no.</label>
                <input type="text" id="proofRef" name="reference_no" maxlength="100" placeholder="From the receipt" value="<?php echo old('reference_no'); ?>" />
              </div>
              <div class="form-row">
                <label for="proofNote">Note (optional)</label>
                <input type="text" id="proofNote" name="proof_note" maxlength="255" placeholder="e.g. Down payment" value="<?php echo old('proof_note'); ?>" />
              </div>
            </div>
            <div class="form-row">
              <label for="proofFile">Screenshot or photo of the receipt</label>
              <input type="file" id="proofFile" name="screenshot" accept="image/jpeg,image/png,image/webp" required />
              <span class="label-hint">JPG, PNG or WebP, up to <?php echo UPLOAD_MAX_BYTES / 1024 / 1024; ?> MB. Only you and our staff can see it.</span>
            </div>
            <button type="submit" class="btn-primary">Send proof of payment</button>
          </form>
        </details>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <h2 class="panel-title">What's included</h2>
    <table class="data-table items-table">
      <thead><tr><th>Item / service</th><th class="num">Qty</th><th class="num col-price">Price</th><th class="num">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($booking['items'] as $it): ?>
          <tr>
            <td><?php echo e($it['name']); ?> <span class="muted">· <?php echo e($it['category_name']); ?></span></td>
            <td class="num"><?php echo (int) $it['quantity']; ?></td>
            <td class="num col-price"><?php echo peso($it['unit_price']); ?></td>
            <td class="num"><?php echo peso($it['subtotal']); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php foreach ($booking['services'] as $sv): ?>
          <tr>
            <td><?php echo e($sv['name']); ?> <span class="muted">· <?php echo e($sv['provider']); ?></span></td>
            <td class="num">1</td>
            <td class="num col-price"><?php echo peso($sv['price']); ?></td>
            <td class="num"><?php echo peso($sv['price']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <?php if ($booking['delivery_fee'] > 0): ?>
          <tr><td colspan="2">Delivery, setup &amp; pickup</td><td class="col-price"></td><td class="num"><?php echo peso($booking['delivery_fee']); ?></td></tr>
        <?php endif; ?>
        <tr class="total-row"><td colspan="2">Total</td><td class="col-price"></td><td class="num"><?php echo peso($booking['total_amount']); ?></td></tr>
      </tfoot>
    </table>
  </div>

  <div class="detail-grid">
    <div class="panel">
      <h2 class="panel-title">Appointments for this event</h2>
      <?php if ($booking['appointments']): ?>
        <ul class="plain-list">
          <?php foreach ($booking['appointments'] as $a): ?>
            <li>
              <strong><?php echo e($a['purpose']); ?></strong><br />
              <?php echo fmt_date($a['appointment_date']); ?> at <?php echo fmt_time($a['appointment_time']); ?>
              <?php echo status_badge($a['status']); ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">None yet.<?php if ($isActive): ?> <a href="appointment.php?booking=<?php echo urlencode($booking['reference']); ?>">Book an ocular visit or planning consultation</a>.<?php endif; ?></p>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2 class="panel-title">Timeline</h2>
      <ol class="timeline">
        <?php foreach ($booking['logs'] as $log): ?>
          <li>
            <span class="timeline-when"><?php echo fmt_date($log['created_at'], 'M j, Y g:i A'); ?></span>
            <span class="timeline-what"><?php echo e($log['note'] ?: ucfirst($log['action'])); ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
