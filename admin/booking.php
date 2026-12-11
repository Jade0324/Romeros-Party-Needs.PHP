<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking-functions.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$booking = get_booking_details($conn, $id);
if (!$booking) {
    flash('error', 'Booking not found.');
    redirect('admin/bookings.php');
}
$adminId = current_user_id();
$back = "admin/booking.php?id=$id";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');

    // ---- Status changes -------------------------------------------------
    if ($action === 'status') {
        $to = post_str('to');
        $note = post_str('note');
        $allowed = [
            'confirmed' => ['pending'],
            'completed' => ['confirmed'],
            'cancelled' => ['pending', 'confirmed'],
            'pending'   => ['cancelled'], // "restore"
        ];
        $labels = ['confirmed' => 'Confirmed', 'completed' => 'Marked as completed', 'cancelled' => 'Cancelled', 'pending' => 'Restored to pending'];
        $changed = false;

        mysqli_begin_transaction($conn);
        try {
            $live = db_one($conn, "SELECT status, event_date FROM bookings WHERE id = ? FOR UPDATE", "i", [$id]);
            $from = $live['status'] ?? $booking['status'];
            $liveDate = $live['event_date'] ?? $booking['event_date'];

            if (!isset($allowed[$to]) || !in_array($from, $allowed[$to], true)) {
                mysqli_rollback($conn);
                flash('error', "Can't change a $from booking to $to.");
            } elseif ($to === 'completed' && $liveDate > today()) {
                mysqli_rollback($conn);
                flash('error', "You can only mark it completed on or after the event date.");
            } else {
                $errors = [];
                if ($to === 'pending') {
                    // Restoring puts its items back on hold, so lock catalog + date first.
                    lock_booking_resources($conn, array_column($booking['items'], 'item_id'), array_column($booking['services'], 'service_id'));
                    db_all($conn, "SELECT id FROM bookings WHERE event_date = ? FOR UPDATE", "s", [$liveDate]);
                    $errors = booking_fit_errors($conn, $booking, $liveDate);
                }
                if ($errors) {
                    mysqli_rollback($conn);
                    flash('error', 'Cannot restore: ' . implode(' ', $errors));
                } else {
                    db_exec($conn, "UPDATE bookings SET status = ? WHERE id = ?", "si", [$to, $id]);
                    if ($to === 'cancelled') {
                        db_exec($conn, "UPDATE appointments SET status = 'cancelled' WHERE booking_id = ? AND status = 'scheduled'", "i", [$id]);
                    }
                    add_booking_log($conn, $id, $to, $labels[$to] . ' by admin' . ($note ? " — $note" : ''), $adminId);
                    mysqli_commit($conn);
                    $changed = true;
                    flash('success', "Booking {$booking['reference']}: {$labels[$to]}.");
                }
            }
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            error_log('Admin status change failed: ' . $ex->getMessage());
            flash('error', 'Could not update the booking status. Please try again.');
        }

        if ($changed) {
            $emailMap = [
                'confirmed' => ['Booking confirmed', 'Your booking has been confirmed! Please settle the down payment to secure your setup.' . ($note ? "\n\nNote from our team: $note" : '')],
                'cancelled' => ['Booking cancelled', 'Your booking has been cancelled and its reserved items were released.' . ($note ? "\n\nNote from our team: $note" : '')],
                'completed' => ['Thank you for celebrating with us', 'Your booking has been marked as completed. Thank you for choosing ' . BUSINESS_NAME . '!'],
                'pending'   => ['Booking restored', 'Your booking has been restored to pending status.'],
            ];
            if (isset($emailMap[$to])) {
                notify_booking_customer($conn, $id, $emailMap[$to][0], $emailMap[$to][1]);
            }
        }
        redirect($back);
    }

    // ---- Record a payment -----------------------------------------------
    if ($action === 'payment') {
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $method = post_str('method');
        $refNo = mb_substr(post_str('reference_no'), 0, 100);
        $paidOn = clean_date(post_str('paid_at')) ?: today();
        $pnote = mb_substr(post_str('payment_note'), 0, 255);

        $error = record_booking_payment($conn, $id, $amount, $method, $refNo, $paidOn, $pnote, $adminId);
        if ($error) {
            flash('error', $error);
        } else {
            flash('success', 'Payment of ' . peso($amount) . ' recorded.');
        }
        redirect($back);
    }

    // ---- Void / refund a recorded payment -------------------------------
    if ($action === 'void_payment') {
        $paymentId = (int) ($_POST['payment_id'] ?? 0);
        $reason = post_str('void_reason');
        $error = void_booking_payment($conn, $id, $paymentId, $reason, $adminId);
        if ($error) {
            flash('error', $error);
        } else {
            flash('success', 'Payment voided. The booking balance and reports have been updated.');
        }
        redirect($back);
    }

    // ---- Review a customer's payment screenshot ------------------------
    if ($action === 'proof_accept' || $action === 'proof_reject') {
        $proofId = (int) ($_POST['proof_id'] ?? 0);
        $decision = $action === 'proof_accept' ? 'accept' : 'reject';
        $error = review_payment_proof($conn, $id, $proofId, $decision, (float) ($_POST['amount'] ?? 0), post_str('review_note'), $adminId);
        if ($error) {
            flash('error', $error);
        } else {
            flash('success', $decision === 'accept'
                ? 'Payment of ' . peso(round((float) $_POST['amount'], 2)) . ' recorded from the proof.'
                : 'Proof of payment rejected. The customer sees your reason on their booking page.');
        }
        redirect($back);
    }

    // ---- Post-event equipment return & damage check ---------------------
    if ($action === 'save_returns') {
        $raw = is_array($_POST['ret'] ?? null) ? $_POST['ret'] : [];
        $entries = [];
        foreach ($raw as $itemId => $vals) {
            if (!is_array($vals)) continue;
            $entries[(int) $itemId] = [
                'returned' => $vals['returned'] ?? '',
                'damaged'  => $vals['damaged'] ?? 0,
                'missing'  => $vals['missing'] ?? 0,
                'fee'      => $vals['fee'] ?? 0,
                'note'     => is_string($vals['note'] ?? null) ? $vals['note'] : '',
                'deduct'   => !empty($vals['deduct']),
            ];
        }
        $error = save_booking_returns($conn, $id, $entries, $adminId);
        if ($error) {
            flash('error', $error);
        } else {
            flash('success', 'Equipment return check saved.');
        }
        redirect($back . '#returns');
    }

    // ---- Reschedule / edit event details ---------------------------------
    if ($action === 'schedule') {
        $newDate = clean_date(post_str('event_date'));
        $setup = clean_time(post_str('setup_time'));
        $start = clean_time(post_str('event_start'));
        $end = clean_time(post_str('event_end'));
        $venue = post_str('venue_address');
        $guestRaw = post_str('guest_count');
        $guests = ctype_digit($guestRaw) ? (int) $guestRaw : 0; // "100abc" is refused, not read as 100

        if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
            flash('error', 'Only pending or confirmed bookings can be rescheduled.');
        } elseif (!$newDate || !$setup || !$start || !$end || $venue === '' || mb_strlen($venue) > 255 || $guests < 1 || $guests > 2000) {
            flash('error', 'Please fill in every schedule field (1–2000 guests).');
        } elseif (!($setup < $start && $start < $end)) {
            flash('error', 'Setup must be before the start, and the start before the end.');
        } else {
            mysqli_begin_transaction($conn);
            try {
                lock_booking_resources($conn, array_column($booking['items'], 'item_id'), array_column($booking['services'], 'service_id'));
                $live = db_one($conn, "SELECT status, event_date FROM bookings WHERE id = ? FOR UPDATE", "i", [$id]);
                $errors = [];
                if (!$live || !in_array($live['status'], ['pending', 'confirmed'], true)) {
                    $errors[] = 'Only pending or confirmed bookings can be rescheduled.';
                } elseif ($newDate !== $live['event_date']) {
                    db_all($conn, "SELECT id FROM bookings WHERE event_date IN (?, ?) FOR UPDATE", "ss", [$newDate, $live['event_date']]);
                    $errors = booking_fit_errors($conn, $booking, $newDate);
                    // Same notice period as the booking form (past dates are already refused above).
                    if ($newDate >= today() && ($noticeError = notice_period_error($newDate))) {
                        $errors[] = $noticeError;
                    }
                    if ($newDate < $live['event_date'] && count_later_appointments($conn, $id, $newDate) > 0) {
                        $errors[] = 'A scheduled appointment is dated after ' . fmt_date($newDate) . '. Cancel or update the appointment first.';
                    }
                }
                if ($errors) {
                    mysqli_rollback($conn);
                    flash('error', 'Cannot move to ' . fmt_date($newDate) . ': ' . implode(' ', $errors));
                } else {
                    db_exec(
                        $conn,
                        "UPDATE bookings SET event_date = ?, setup_time = ?, event_start = ?, event_end = ?, venue_address = ?, guest_count = ? WHERE id = ?",
                        "sssssii",
                        [$newDate, $setup, $start, $end, $venue, $guests, $id]
                    );
                    $msg = $newDate !== $live['event_date']
                        ? 'Rescheduled from ' . fmt_date($live['event_date']) . ' to ' . fmt_date($newDate)
                        : 'Event schedule/venue updated';
                    if ($guests !== (int) $booking['guest_count']) {
                        $msg .= '; guests ' . (int) $booking['guest_count'] . ' → ' . $guests;
                    }
                    add_booking_log($conn, $id, 'updated', $msg, $adminId);
                    mysqli_commit($conn);
                    flash('success', $msg . '.');
                }
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                error_log('Admin reschedule failed: ' . $ex->getMessage());
                flash('error', 'Could not update the schedule. Please try again.');
            }
        }
        redirect($back);
    }

    // ---- Internal notes -------------------------------------------------
    if ($action === 'admin_notes') {
        db_exec($conn, "UPDATE bookings SET admin_notes = ? WHERE id = ?", "si", [post_str('admin_notes') ?: null, $id]);
        flash('success', 'Notes saved.');
        redirect($back);
    }
}

$isActive = in_array($booking['status'], ['pending', 'confirmed'], true);
$otherBookingsThatDay = db_all(
    $conn,
    "SELECT id, reference, setup_time, status FROM bookings
     WHERE event_date = ? AND id <> ? AND status IN ('pending','confirmed') ORDER BY setup_time",
    "si",
    [$booking['event_date'], $id]
);

$pageTitle = "{$booking['reference']} | Admin";
$activePage = "admin";
$adminPage = "bookings";
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<section class="container admin-page detail-page">
  <p class="small"><a href="bookings.php">&larr; All bookings</a></p>
  <div class="admin-head">
    <div>
      <h1 class="admin-title"><?php echo e($booking['reference']); ?> <?php echo status_badge($booking['status']); ?> <?php echo status_badge($booking['payment_status']); ?></h1>
      <p class="muted"><?php echo e($booking['event_type']); ?> · <?php echo fmt_date($booking['event_date'], 'l, F j, Y'); ?> · booked <?php echo fmt_date($booking['created_at'], 'M j, Y'); ?></p>
    </div>
    <div class="detail-actions">
      <a class="btn-ghost" href="<?php echo url('booking.php?ref=' . urlencode($booking['reference'])); ?>">Customer view</a>
      <a class="btn-ghost" href="calendar.php?day=<?php echo e($booking['event_date']); ?>">Day plan</a>
      <?php if (in_array($booking['status'], ['pending', 'confirmed'], true) && $booking['event_date'] >= today()): ?>
        <a class="btn-ghost" href="<?php echo url('book.php?edit=' . urlencode($booking['reference'])); ?>">Edit items &amp; services</a>
      <?php endif; ?>
    </div>
  </div>

  <?php
  // "Next step": say in plain words what this booking is waiting for, so the
  // Confirm / Mark completed buttons are easy to find and their timing is clear.
  $eventReached = $booking['event_date'] <= today();
  $nextStep = match ($booking['status']) {
      'pending'   => 'This booking is waiting for you. Check the items, date and venue below, then confirm it (the customer is told) or cancel it.',
      'confirmed' => $eventReached
          ? 'The event date has come. Once everything is back from the venue, mark the booking completed.'
          : 'Confirmed. You can mark it completed on or after the event date, ' . fmt_date($booking['event_date'], 'F j, Y') . '.',
      'completed' => 'Completed. Nothing more to do here.',
      'cancelled' => 'Cancelled. Restore it if this was a mistake (only if the items and crew are still free that day).',
      default     => '',
  };
  ?>
  <!-- Status buttons — only the moves that make sense from the current status -->
  <form method="POST" class="status-actions panel" id="status">
    <div class="status-next">
      <h2 class="panel-subtitle panel-subtitle--flush">Next step</h2>
      <p class="small"><?php echo e($nextStep); ?></p>
    </div>
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="status" />
    <?php if ($booking['status'] !== 'completed'): ?>
      <input type="text" name="note" placeholder="Optional note (shown in the customer's timeline)" maxlength="200" />
    <?php endif; ?>
    <?php if ($booking['status'] === 'pending'): ?>
      <button name="to" value="confirmed" class="btn-primary">Confirm booking</button>
    <?php endif; ?>
    <?php if ($booking['status'] === 'confirmed'): ?>
      <button name="to" value="completed" class="btn-primary" <?php echo $eventReached ? '' : 'disabled aria-describedby="status-wait"'; ?>>Mark completed</button>
      <?php if (!$eventReached): ?><span class="small muted" id="status-wait">from <?php echo fmt_date($booking['event_date'], 'M j'); ?></span><?php endif; ?>
    <?php endif; ?>
    <?php if ($isActive): ?>
      <button name="to" value="cancelled" class="btn-danger-link" data-confirm="Cancel this booking? Its items and service slots will be released.">Cancel booking</button>
    <?php endif; ?>
    <?php if ($booking['status'] === 'cancelled'): ?>
      <button name="to" value="pending" class="btn-ghost">Restore booking</button>
    <?php endif; ?>
  </form>

  <?php
  // The event date was blocked after this booking was made (e.g. an
  // emergency): the booking is still on, so say what to do about it.
  $blockedReason = $isActive ? db_value($conn, "SELECT reason FROM blocked_dates WHERE blocked_date = ?", "s", [$booking['event_date']]) : null;
  ?>
  <?php if ($blockedReason !== null && $blockedReason !== false): ?>
    <p class="notice notice--warn"><strong><?php echo fmt_date($booking['event_date'], 'F j'); ?> is blocked</strong> (<?php echo e($blockedReason); ?>), but this booking is still scheduled.
      Contact the customer, then move it to another date under <em>Schedule &amp; venue</em> below, or cancel it.</p>
  <?php endif; ?>

  <div class="detail-grid">
    <div class="panel">
      <h2 class="panel-title">Customer</h2>
      <dl class="detail-list">
        <div><dt>Name</dt><dd><a href="bookings.php?user=<?php echo (int) $booking['user_id']; ?>"><?php echo e($booking['full_name']); ?></a></dd></div>
        <div><dt>Email</dt><dd><a href="mailto:<?php echo e($booking['email']); ?>"><?php echo e($booking['email']); ?></a></dd></div>
        <div><dt>Phone</dt><dd><a href="tel:<?php echo e($booking['phone']); ?>"><?php echo e($booking['phone']); ?></a></dd></div>
        <?php if ($booking['notes']): ?><div><dt>Customer notes</dt><dd><?php echo nl2br(e($booking['notes'])); ?></dd></div><?php endif; ?>
      </dl>
    </div>

    <div class="panel">
      <h2 class="panel-title">Schedule &amp; venue</h2>
      <form method="POST" class="compact-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="schedule" />
        <div class="time-row">
          <div class="form-row"><label>Event date</label><input type="date" name="event_date" value="<?php echo e($booking['event_date']); ?>" min="<?php echo e(min($booking['event_date'], today())); ?>" <?php echo $isActive ? '' : 'disabled'; ?> /></div>
          <div class="form-row"><label>Guests</label><input type="text" name="guest_count" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" value="<?php echo (int) $booking['guest_count']; ?>" <?php echo $isActive ? '' : 'disabled'; ?> /></div>
        </div>
        <div class="time-row">
          <div class="form-row"><label>Setup</label><input type="time" name="setup_time" value="<?php echo e(substr($booking['setup_time'], 0, 5)); ?>" <?php echo $isActive ? '' : 'disabled'; ?> /></div>
          <div class="form-row"><label>Start</label><input type="time" name="event_start" value="<?php echo e(substr($booking['event_start'], 0, 5)); ?>" <?php echo $isActive ? '' : 'disabled'; ?> /></div>
          <div class="form-row"><label>End</label><input type="time" name="event_end" value="<?php echo e(substr($booking['event_end'], 0, 5)); ?>" <?php echo $isActive ? '' : 'disabled'; ?> /></div>
        </div>
        <div class="form-row"><label>Venue</label><input type="text" name="venue_address" value="<?php echo e($booking['venue_address']); ?>" <?php echo $isActive ? '' : 'disabled'; ?> /></div>
        <?php if ($isActive): ?>
          <button type="submit" class="btn-ghost">Save schedule</button>
          <p class="label-hint">Changing the date re-checks stock and crew capacity on the new date.</p>
        <?php endif; ?>
      </form>
      <?php if ($otherBookingsThatDay): ?>
        <p class="small muted">Also on this date:
          <?php foreach ($otherBookingsThatDay as $o): ?>
            <a href="booking.php?id=<?php echo (int) $o['id']; ?>"><?php echo e($o['reference']); ?></a> (setup <?php echo fmt_time($o['setup_time']); ?>)
          <?php endforeach; ?>
        </p>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <h2 class="panel-title">Items &amp; services</h2>
    <table class="data-table">
      <thead><tr><th>Item / service</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($booking['items'] as $it): ?>
          <tr><td><?php echo e($it['name']); ?> <span class="muted">· <?php echo e($it['category_name']); ?></span></td><td class="num"><?php echo (int) $it['quantity']; ?></td><td class="num"><?php echo peso($it['unit_price']); ?></td><td class="num"><?php echo peso($it['subtotal']); ?></td></tr>
        <?php endforeach; ?>
        <?php foreach ($booking['services'] as $sv): ?>
          <tr><td><?php echo e($sv['name']); ?> <span class="muted">· <?php echo e($sv['provider']); ?></span></td><td class="num">1</td><td class="num"><?php echo peso($sv['price']); ?></td><td class="num"><?php echo peso($sv['price']); ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="3">Rentals</td><td class="num"><?php echo peso($booking['items_total']); ?></td></tr>
        <tr><td colspan="3">Services</td><td class="num"><?php echo peso($booking['services_total']); ?></td></tr>
        <tr><td colspan="3">Delivery, setup &amp; pickup</td><td class="num"><?php echo peso($booking['delivery_fee']); ?></td></tr>
        <tr class="total-row"><td colspan="3">Total</td><td class="num"><?php echo peso($booking['total_amount']); ?></td></tr>
      </tfoot>
    </table>
  </div>

  <div class="detail-grid">
    <div class="panel">
      <h2 class="panel-title">Payments <span class="muted small">paid <?php echo peso($booking['amount_paid']); ?> · balance <?php echo peso($booking['balance']); ?></span></h2>
      <?php if ($booking['payments']): ?>
        <table class="data-table data-table--compact">
          <thead><tr><th>Date</th><th>Method</th><th>Ref #</th><th class="num">Amount</th><th class="no-print"></th></tr></thead>
          <tbody>
            <?php foreach ($booking['payments'] as $p): $isVoid = !empty($p['voided_at']); ?>
              <tr class="<?php echo $isVoid ? 'row-muted row-void' : ''; ?>">
                <td><?php echo fmt_date($p['paid_at'], 'M j, Y'); ?></td>
                <td>
                  <?php echo e(PAYMENT_METHODS[$p['method']] ?? $p['method']); ?>
                  <?php if ($isVoid): ?>
                    <br /><span class="status-badge status-cancelled">Voided</span>
                    <span class="small muted"><?php echo e($p['void_reason']); ?></span>
                  <?php endif; ?>
                </td>
                <td><?php echo e($p['reference_no']); ?></td>
                <td class="num"><?php echo $isVoid ? '<s>' . peso($p['amount']) . '</s>' : peso($p['amount']); ?></td>
                <td class="row-actions no-print">
                  <?php if (!$isVoid): ?>
                    <details class="void-toggle">
                      <summary class="link-btn link-danger">Void</summary>
                      <form method="POST" class="void-form" data-confirm="Void this payment of <?php echo e(peso($p['amount'])); ?>?">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="void_payment" />
                        <input type="hidden" name="payment_id" value="<?php echo (int) $p['id']; ?>" />
                        <input type="text" name="void_reason" required maxlength="255" placeholder="Reason (e.g. typo, refunded)" />
                        <button type="submit" class="btn-danger-link">Confirm void</button>
                      </form>
                    </details>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <?php if ($booking['proofs']): $waitingProofs = array_filter($booking['proofs'], fn ($p) => $p['status'] === 'pending'); ?>
        <h3 class="panel-subtitle" id="proofs">Payment proofs from the customer
          <?php if ($waitingProofs): ?><span class="count-pill"><?php echo count($waitingProofs); ?> to check</span><?php endif; ?>
        </h3>
        <?php if (count($waitingProofs) > 1): ?><p class="muted small">Each proof has its own Accept and Reject buttons: check them in any order.</p><?php endif; ?>
        <ul class="proof-list">
          <?php foreach ($booking['proofs'] as $pr): ?>
            <li class="proof-item<?php echo $pr['status'] === 'pending' ? ' is-waiting' : ''; ?>" id="proof-<?php echo (int) $pr['id']; ?>">
              <a class="proof-thumb" href="<?php echo url('proof.php?id=' . (int) $pr['id']); ?>" target="_blank" rel="noopener" title="Open full size">
                <img src="<?php echo url('proof.php?id=' . (int) $pr['id']); ?>" alt="Payment screenshot from the customer" loading="lazy" />
              </a>
              <div class="proof-info">
                <strong><?php echo peso($pr['amount']); ?></strong> · <?php echo e(PAYMENT_METHODS[$pr['method']] ?? $pr['method']); ?>
                <?php if ($pr['reference_no']): ?><span class="muted small">ref <?php echo e($pr['reference_no']); ?></span><?php endif; ?>
                <br /><span class="muted small">Paid <?php echo fmt_date($pr['paid_on'], 'M j, Y'); ?> · sent <?php echo fmt_date($pr['created_at'], 'M j, g:i A'); ?></span>
                <?php if ($pr['note']): ?><br /><span class="small">&ldquo;<?php echo e($pr['note']); ?>&rdquo;</span><?php endif; ?>
                <br /><?php echo proof_badge($pr['status']); ?>
                <?php if ($pr['review_note']): ?><span class="small proof-reason"><?php echo e($pr['review_note']); ?></span><?php endif; ?>

                <?php if ($pr['status'] === 'pending'): ?>
                  <form method="POST" class="proof-review">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="proof_id" value="<?php echo (int) $pr['id']; ?>" />
                    <div class="time-row">
                      <div class="form-row"><label>Amount received</label><input type="number" name="amount" step="0.01" min="0.01" value="<?php echo e(number_format($booking['balance'] > 0 ? min((float) $pr['amount'], $booking['balance']) : (float) $pr['amount'], 2, '.', '')); ?>" /></div>
                      <div class="form-row"><label>Note / reason</label><input type="text" name="review_note" maxlength="180" placeholder="Required when rejecting" /></div>
                    </div>
                    <button type="submit" name="action" value="proof_accept" class="btn-primary" <?php echo $booking['status'] === 'cancelled' || $booking['balance'] <= 0 ? 'disabled' : ''; ?>>Accept &amp; record payment</button>
                    <button type="submit" name="action" value="proof_reject" class="btn-danger-link" formnovalidate>Reject</button>
                  </form>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($booking['status'] !== 'cancelled' && $booking['balance'] > 0): ?>
        <form method="POST" class="compact-form payment-form">
          <?php if ($booking['proofs']): ?><h3 class="panel-subtitle panel-subtitle--flush">Record a payment by hand</h3><?php endif; ?>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="payment" />
          <div class="time-row">
            <div class="form-row"><label>Amount</label><input type="number" name="amount" step="0.01" min="0.01" max="<?php echo e($booking['balance']); ?>" value="<?php echo e(number_format($booking['amount_paid'] > 0 ? $booking['balance'] : min($booking['balance'], round($booking['total_amount'] * DOWN_PAYMENT_RATE, 2)), 2, '.', '')); ?>" required /></div>
            <div class="form-row"><label>Method</label>
              <select name="method"><?php foreach (PAYMENT_METHODS as $k => $label): ?><option value="<?php echo e($k); ?>"><?php echo e($label); ?></option><?php endforeach; ?></select>
            </div>
            <div class="form-row"><label>Date</label><input type="date" name="paid_at" value="<?php echo today(); ?>" min="<?php echo e(substr((string) $booking['created_at'], 0, 10)); ?>" max="<?php echo today(); ?>" /></div>
          </div>
          <div class="time-row">
            <div class="form-row"><label>Reference #</label><input type="text" name="reference_no" maxlength="100" /></div>
            <div class="form-row"><label>Note</label><input type="text" name="payment_note" maxlength="255" placeholder="e.g. Down payment" /></div>
          </div>
          <button type="submit" class="btn-primary">Record payment</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2 class="panel-title">Internal notes <span class="muted small">(admins only)</span></h2>
      <form method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="admin_notes" />
        <div class="form-row"><textarea name="admin_notes" rows="4"><?php echo e($booking['admin_notes']); ?></textarea></div>
        <button type="submit" class="btn-ghost">Save notes</button>
      </form>

      <h2 class="panel-title" style="margin-top:1.5rem">Appointments</h2>
      <?php if ($booking['appointments']): ?>
        <ul class="plain-list">
          <?php foreach ($booking['appointments'] as $a): ?>
            <li><?php echo e($a['purpose']); ?> — <?php echo fmt_date($a['appointment_date'], 'M j'); ?>, <?php echo fmt_time($a['appointment_time']); ?> <?php echo status_badge($a['status']); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted small">None linked to this booking.</p>
      <?php endif; ?>
    </div>
  </div>

  <?php
    $canLogReturns = $booking['items'] && (
        $booking['status'] === 'completed' ||
        ($booking['status'] === 'confirmed' && $booking['event_date'] <= today())
    );
    $returnsByItem = array_column($booking['returns'], null, 'item_id');
  ?>
  <?php if ($canLogReturns): ?>
    <div class="panel" id="returns">
      <h2 class="panel-title">Equipment return &amp; condition check
        <?php if ($booking['damage_total'] > 0): ?><span class="muted small">· damage/loss fees <?php echo peso($booking['damage_total']); ?></span><?php endif; ?>
      </h2>
      <p class="panel-note">Log returned, damaged, or missing items after pickup. Optionally deduct broken/lost units from inventory stock (guarded against upcoming bookings).</p>
      <form method="POST" class="return-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_returns" />
        <div class="rpt-scroll">
          <table class="data-table data-table--compact return-table">
            <thead>
              <tr><th>Item</th><th class="num">Rented</th><th class="num">Returned</th><th class="num">Damaged</th><th class="num">Missing</th><th class="num">Fee (<?php echo CURRENCY; ?>)</th><th>Note</th><th>Stock</th></tr>
            </thead>
            <tbody>
              <?php foreach ($booking['items'] as $it):
                  $iid = (int) $it['item_id'];
                  $rented = (int) $it['quantity'];
                  $rec = $returnsByItem[$iid] ?? null;
                  $returnedVal = $rec ? (int) $rec['returned_qty'] : $rented;
                  $damagedVal = $rec ? (int) $rec['damaged_qty'] : 0;
                  $missingVal = $rec ? (int) $rec['missing_qty'] : 0;
                  $feeVal = $rec ? number_format((float) $rec['damage_fee'], 2, '.', '') : '0.00';
                  $noteVal = $rec['notes'] ?? '';
                  $deductChecked = $rec && (int) $rec['stock_deducted'] > 0;
              ?>
                <tr>
                  <td><strong><?php echo e($it['name']); ?></strong></td>
                  <td class="num"><?php echo $rented; ?></td>
                  <td class="num"><input type="number" name="ret[<?php echo $iid; ?>][returned]" min="0" max="<?php echo $rented; ?>" value="<?php echo $returnedVal; ?>" class="ret-num" aria-label="Returned <?php echo e($it['name']); ?>" /></td>
                  <td class="num"><input type="number" name="ret[<?php echo $iid; ?>][damaged]" min="0" max="<?php echo $rented; ?>" value="<?php echo $damagedVal; ?>" class="ret-num" aria-label="Damaged <?php echo e($it['name']); ?>" /></td>
                  <td class="num"><input type="number" name="ret[<?php echo $iid; ?>][missing]" min="0" max="<?php echo $rented; ?>" value="<?php echo $missingVal; ?>" class="ret-num" aria-label="Missing <?php echo e($it['name']); ?>" /></td>
                  <td class="num"><input type="number" name="ret[<?php echo $iid; ?>][fee]" min="0" step="0.01" value="<?php echo e($feeVal); ?>" class="ret-fee" aria-label="Damage fee for <?php echo e($it['name']); ?>" /></td>
                  <td><input type="text" name="ret[<?php echo $iid; ?>][note]" maxlength="255" value="<?php echo e($noteVal); ?>" placeholder="Condition / details" class="ret-note" /></td>
                  <td>
                    <label class="ret-deduct" title="Subtract damaged + missing units from total inventory">
                      <input type="checkbox" name="ret[<?php echo $iid; ?>][deduct]" value="1" <?php echo $deductChecked ? 'checked' : ''; ?> />
                      <span class="small">Deduct</span>
                    </label>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="submit" class="btn-ghost" style="margin-top:1rem">Save return check</button>
      </form>
    </div>
  <?php endif; ?>

  <div class="panel">
    <h2 class="panel-title">Timeline</h2>
    <ol class="timeline">
      <?php foreach ($booking['logs'] as $log): ?>
        <li>
          <span class="timeline-when"><?php echo fmt_date($log['created_at'], 'M j, Y g:i A'); ?></span>
          <span class="timeline-what"><?php echo e($log['note'] ?: ucfirst($log['action'])); ?> <?php if ($log['by_name']): ?><span class="muted small">· <?php echo e($log['by_name']); ?></span><?php endif; ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
