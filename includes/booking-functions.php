<?php
// ==========================================================================
// The booking engine. Everything that answers "can this be booked on this
// date?" lives here, so the booking form, the JSON API, the services page
// and the admin pages all use the exact same rules.
//
// Key idea: availability is never stored. For any date it's calculated as
//   total we own  -  what pending + confirmed bookings on that date hold
// So cancelling a booking instantly frees its items; no stock to "return".
// ==========================================================================

// Statuses that hold inventory / a crew slot on their event date.
const ACTIVE_STATUSES_SQL = "('pending','confirmed')";

function get_blocked_reason(mysqli $conn, string $date): ?string
{
    $row = db_one($conn, "SELECT reason FROM blocked_dates WHERE blocked_date = ?", "s", [$date]);
    return $row ? ($row['reason'] ?: 'Closed on this date') : null;
}

function count_active_bookings(mysqli $conn, string $date, int $excludeBookingId = 0): int
{
    return (int) db_value(
        $conn,
        "SELECT COUNT(*) FROM bookings
         WHERE event_date = ? AND status IN " . ACTIVE_STATUSES_SQL . " AND id <> ?",
        "si",
        [$date, $excludeBookingId]
    );
}

/**
 * The notice-period and one-year-ahead rules for an event date, shared by the
 * booking form and the admin reschedule action. Returns an error or null.
 */
function notice_period_error(string $date): ?string
{
    $earliest = date('Y-m-d', strtotime('+' . MIN_LEAD_DAYS . ' days'));
    if ($date < $earliest) {
        return 'Bookings need at least ' . MIN_LEAD_DAYS . ' days\' notice. The earliest date you can book is ' . fmt_date($earliest) . '.';
    }
    if ($date > date('Y-m-d', strtotime('+' . MAX_ADVANCE_DAYS . ' days'))) {
        return 'We only take bookings up to one year ahead.';
    }
    return null;
}

/**
 * Checks the date-level rules (lead time, blocked dates, crew capacity).
 * Returns an error message, or null if the date can take a new booking.
 * $includeReason: show the admin's internal block reason (admins only).
 */
function event_date_error(mysqli $conn, ?string $date, int $excludeBookingId = 0, bool $includeReason = false): ?string
{
    if (!$date) {
        return 'Please choose a valid event date.';
    }
    if ($error = notice_period_error($date)) {
        return $error;
    }
    if ($reason = get_blocked_reason($conn, $date)) {
        return 'Sorry, we\'re not taking bookings on ' . fmt_date($date) . ($includeReason ? ' (' . $reason . ').' : ' (closed).');
    }
    if (count_active_bookings($conn, $date, $excludeBookingId) >= MAX_BOOKINGS_PER_DAY) {
        return 'Our crew is fully booked on ' . fmt_date($date) . '. Please pick another date.';
    }
    return null;
}

/** The most of this item held by bookings on any single upcoming date. */
function max_future_reserved(mysqli $conn, int $itemId): int
{
    return (int) db_value(
        $conn,
        "SELECT COALESCE(MAX(t.reserved), 0) FROM (
            SELECT SUM(bi.quantity) AS reserved
            FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
            WHERE bi.item_id = ? AND b.status IN " . ACTIVE_STATUSES_SQL . " AND b.event_date >= ?
            GROUP BY b.event_date
         ) t",
        "is",
        [$itemId, today()]
    );
}

/**
 * Lock existing catalog rows (sorted by id) before checking availability in
 * a transaction. Locking real rows avoids InnoDB's empty-range gap-lock
 * deadlock when two customers book the same last item on an empty date.
 */
function lock_booking_resources(mysqli $conn, array $itemIds, array $serviceIds): void
{
    $itemIds = array_values(array_unique(array_filter(array_map('intval', $itemIds))));
    sort($itemIds);
    if ($itemIds) {
        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
        db_all($conn, "SELECT id FROM inventory_items WHERE id IN ($placeholders) ORDER BY id FOR UPDATE", str_repeat('i', count($itemIds)), $itemIds);
    }

    $serviceIds = array_values(array_unique(array_filter(array_map('intval', $serviceIds))));
    sort($serviceIds);
    if ($serviceIds) {
        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
        db_all($conn, "SELECT id FROM services WHERE id IN ($placeholders) ORDER BY id FOR UPDATE", str_repeat('i', count($serviceIds)), $serviceIds);
    }
}

/** Scheduled appointments on $bookingId that would fall AFTER $newEventDate. */
function count_later_appointments(mysqli $conn, int $bookingId, string $newEventDate): int
{
    return (int) db_value(
        $conn,
        "SELECT COUNT(*) FROM appointments WHERE booking_id = ? AND status = 'scheduled' AND appointment_date > ?",
        "is",
        [$bookingId, $newEventDate]
    );
}

/**
 * Every rental item with how many are free on $date.
 * Returns [item_id => row] where row has: total_quantity, reserved, available.
 */
function get_item_availability(mysqli $conn, ?string $date, int $excludeBookingId = 0, bool $activeOnly = true): array
{
    // The date's active bookings are found once (via the event_date index)
    // and summed per item, then joined to the item list. Faster than running
    // a separate subquery for every item.
    $sql = "SELECT i.*, c.name AS category_name, c.slug AS category_slug,
                   COALESCE(r.reserved, 0) AS reserved
            FROM inventory_items i
            JOIN categories c ON c.id = i.category_id
            LEFT JOIN (
                SELECT bi.item_id, SUM(bi.quantity) AS reserved
                FROM bookings b
                JOIN booking_items bi ON bi.booking_id = b.id
                WHERE b.event_date = ?
                  AND b.status IN " . ACTIVE_STATUSES_SQL . "
                  AND b.id <> ?
                GROUP BY bi.item_id
            ) r ON r.item_id = i.id
            " . ($activeOnly ? "WHERE i.is_active = 1" : "") . "
            ORDER BY c.sort_order, i.id";

    $items = [];
    foreach (db_all($conn, $sql, "si", [$date ?? '0000-00-00', $excludeBookingId]) as $row) {
        $row['reserved'] = (int) $row['reserved'];
        $row['available'] = max(0, (int) $row['total_quantity'] - $row['reserved']);
        $items[(int) $row['id']] = $row;
    }
    return $items;
}

/**
 * Every service with how many of its daily slots are used on $date.
 * Returns [service_id => row] with: daily_capacity, used, remaining.
 */
function get_service_availability(mysqli $conn, ?string $date, int $excludeBookingId = 0, bool $activeOnly = true): array
{
    $sql = "SELECT s.*, COALESCE(u.used, 0) AS used
            FROM services s
            LEFT JOIN (
                SELECT bs.service_id, COUNT(*) AS used
                FROM bookings b
                JOIN booking_services bs ON bs.booking_id = b.id
                WHERE b.event_date = ?
                  AND b.status IN " . ACTIVE_STATUSES_SQL . "
                  AND b.id <> ?
                GROUP BY bs.service_id
            ) u ON u.service_id = s.id
            " . ($activeOnly ? "WHERE s.is_active = 1" : "") . "
            ORDER BY s.price";

    $services = [];
    foreach (db_all($conn, $sql, "si", [$date ?? '0000-00-00', $excludeBookingId]) as $row) {
        $row['used'] = (int) $row['used'];
        $row['remaining'] = max(0, (int) $row['daily_capacity'] - $row['used']);
        $services[(int) $row['id']] = $row;
    }
    return $services;
}

/** Status of each day in a month, for the availability calendars. */
function get_month_overview(mysqli $conn, int $year, int $month): array
{
    $first = sprintf('%04d-%02d-01', $year, $month);
    $last = date('Y-m-t', strtotime($first));

    $counts = [];
    foreach (db_all(
        $conn,
        "SELECT event_date, COUNT(*) AS n FROM bookings
         WHERE event_date BETWEEN ? AND ? AND status IN " . ACTIVE_STATUSES_SQL . "
         GROUP BY event_date",
        "ss",
        [$first, $last]
    ) as $r) {
        $counts[$r['event_date']] = (int) $r['n'];
    }

    $blocked = [];
    foreach (db_all($conn, "SELECT blocked_date, reason FROM blocked_dates WHERE blocked_date BETWEEN ? AND ?", "ss", [$first, $last]) as $r) {
        $blocked[$r['blocked_date']] = $r['reason'];
    }

    $earliest = date('Y-m-d', strtotime('+' . MIN_LEAD_DAYS . ' days'));
    $days = [];
    for ($d = $first; $d <= $last; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        $n = $counts[$d] ?? 0;
        if ($d < $earliest) {
            $state = 'unavailable';
        } elseif (isset($blocked[$d])) {
            $state = 'blocked';
        } elseif ($n >= MAX_BOOKINGS_PER_DAY) {
            $state = 'full';
        } elseif ($n >= MAX_BOOKINGS_PER_DAY - 1) {
            $state = 'limited';
        } else {
            $state = 'open';
        }
        $days[$d] = ['state' => $state, 'bookings' => $n, 'reason' => $blocked[$d] ?? null];
    }
    return $days;
}

// --------------------------------------------------------------------------
// Booking records
// --------------------------------------------------------------------------

function generate_booking_reference(mysqli $conn): string
{
    // No 0/O/1/I so references are easy to read over the phone.
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = 'RPN-';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
    } while (db_value($conn, "SELECT COUNT(*) FROM bookings WHERE reference = ?", "s", [$code]) > 0);
    return $code;
}

function add_booking_log(mysqli $conn, int $bookingId, string $action, string $note, ?int $userId): void
{
    db_exec(
        $conn,
        "INSERT INTO booking_logs (booking_id, action, note, created_by) VALUES (?, ?, ?, ?)",
        "issi",
        // note is VARCHAR(255): a longer note would fail the whole transaction.
        [$bookingId, $action, mb_strimwidth($note, 0, 255, '…'), $userId]
    );
}

/**
 * Returns " AND voided_at IS NULL" once migration 005 has been applied, or ""
 * on older databases so pages stay readable before running migration 005.
 */
function payments_active_sql(mysqli $conn, string $alias = ''): string
{
    static $has = null;
    if ($has === null) {
        $has = (int) db_value(
            $conn,
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'voided_at'"
        ) > 0;
    }
    if (!$has) {
        return '';
    }
    $col = $alias !== '' ? $alias . '.voided_at' : 'voided_at';
    return " AND $col IS NULL";
}

function booking_amount_paid(mysqli $conn, int $bookingId): float
{
    return (float) db_value(
        $conn,
        "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = ?" . payments_active_sql($conn),
        "i",
        [$bookingId]
    );
}

function payment_status(float $total, float $paid): string
{
    if ($paid <= 0) {
        return 'unpaid';
    }
    return $paid + 0.009 >= $total ? 'paid' : 'partial';
}

/** Email the booking's customer about an update (non-blocking; never throws). */
function notify_booking_customer(mysqli $conn, int $bookingId, string $subject, string $message): void
{
    if (!function_exists('send_app_mail')) {
        return;
    }
    try {
        $row = db_one(
            $conn,
            "SELECT b.reference, b.event_type, b.event_date, u.full_name, u.email
             FROM bookings b JOIN users u ON u.id = b.user_id WHERE b.id = ?",
            "i",
            [$bookingId]
        );
        if (!$row || empty($row['email'])) {
            return;
        }
        $body = "Hi {$row['full_name']},\n\n"
            . trim($message) . "\n\n"
            . "Booking: {$row['reference']} ({$row['event_type']} on " . fmt_date($row['event_date']) . ")\n"
            . "View booking: " . absolute_url('booking.php?ref=' . urlencode($row['reference'])) . "\n\n"
            . "— " . BUSINESS_NAME . "\n";
        send_app_mail($row['email'], "[{$row['reference']}] $subject", $body);
    } catch (Throwable $ex) {
        error_log('Booking email failed: ' . $ex->getMessage());
    }
}

/** A booking plus everything attached to it, for the detail pages. */
function get_booking_details(mysqli $conn, int $bookingId): ?array
{
    $booking = db_one(
        $conn,
        "SELECT b.*, u.full_name, u.email, u.phone
         FROM bookings b JOIN users u ON u.id = b.user_id
         WHERE b.id = ?",
        "i",
        [$bookingId]
    );
    if (!$booking) {
        return null;
    }

    $booking['items'] = db_all(
        $conn,
        "SELECT bi.*, i.name, i.unit, c.name AS category_name
         FROM booking_items bi
         JOIN inventory_items i ON i.id = bi.item_id
         JOIN categories c ON c.id = i.category_id
         WHERE bi.booking_id = ? ORDER BY c.sort_order, i.name",
        "i",
        [$bookingId]
    );
    $booking['services'] = db_all(
        $conn,
        "SELECT bs.*, s.name, s.provider FROM booking_services bs
         JOIN services s ON s.id = bs.service_id WHERE bs.booking_id = ?",
        "i",
        [$bookingId]
    );
    try {
        $booking['payments'] = db_all(
            $conn,
            "SELECT p.*, r.full_name AS recorded_by_name, v.full_name AS voided_by_name
             FROM payments p
             LEFT JOIN users r ON r.id = p.recorded_by
             LEFT JOIN users v ON v.id = p.voided_by
             WHERE p.booking_id = ? ORDER BY p.paid_at, p.id",
            "i",
            [$bookingId]
        );
    } catch (mysqli_sql_exception $ex) {
        $booking['payments'] = db_all(
            $conn,
            "SELECT * FROM payments WHERE booking_id = ? ORDER BY paid_at, id",
            "i",
            [$bookingId]
        );
    }
    $booking['logs'] = db_all(
        $conn,
        "SELECT l.*, u.full_name AS by_name FROM booking_logs l
         LEFT JOIN users u ON u.id = l.created_by
         WHERE l.booking_id = ? ORDER BY l.created_at, l.id",
        "i",
        [$bookingId]
    );
    $booking['appointments'] = db_all(
        $conn,
        "SELECT * FROM appointments WHERE booking_id = ? ORDER BY appointment_date, appointment_time",
        "i",
        [$bookingId]
    );
    $booking['proofs'] = db_all(
        $conn,
        "SELECT * FROM payment_proofs WHERE booking_id = ? ORDER BY created_at DESC, id DESC",
        "i",
        [$bookingId]
    );
    try {
        $booking['returns'] = db_all(
            $conn,
            "SELECT r.*, i.name, i.unit, u.full_name AS recorded_by_name
             FROM booking_returns r
             JOIN inventory_items i ON i.id = r.item_id
             LEFT JOIN users u ON u.id = r.recorded_by
             WHERE r.booking_id = ? ORDER BY r.id",
            "i",
            [$bookingId]
        );
    } catch (mysqli_sql_exception $ex) {
        $booking['returns'] = [];
    }

    $activePayments = array_filter($booking['payments'], fn ($p) => empty($p['voided_at']));
    $booking['active_payments'] = array_values($activePayments);
    $booking['amount_paid'] = array_sum(array_column($booking['active_payments'], 'amount'));
    $booking['balance'] = max(0, (float) $booking['total_amount'] - $booking['amount_paid']);
    $booking['payment_status'] = payment_status((float) $booking['total_amount'], $booking['amount_paid']);
    $booking['damage_total'] = array_sum(array_column($booking['returns'], 'damage_fee'));
    return $booking;
}

/**
 * Would this existing booking (all its items + services) fit on $date?
 * Used when an admin reschedules a booking or restores a cancelled one.
 * The booking's own reservation is excluded so it doesn't block itself.
 * Admins skip the customer lead-time rule but not stock/crew limits.
 */
function booking_fit_errors(mysqli $conn, array $booking, string $date): array
{
    $errors = [];
    $id = (int) $booking['id'];

    if ($date < today()) {
        $errors[] = 'That date is in the past.';
    }
    if ($reason = get_blocked_reason($conn, $date)) {
        $errors[] = fmt_date($date) . " is blocked ($reason). Unblock it in the calendar first.";
    }
    if (count_active_bookings($conn, $date, $id) >= MAX_BOOKINGS_PER_DAY) {
        $errors[] = 'The crew already has ' . MAX_BOOKINGS_PER_DAY . ' bookings on ' . fmt_date($date) . '.';
    }

    $items = get_item_availability($conn, $date, $id, false);
    foreach ($booking['items'] as $it) {
        $free = $items[(int) $it['item_id']]['available'] ?? 0;
        if ((int) $it['quantity'] > $free) {
            $errors[] = "Only $free × {$it['name']} free on " . fmt_date($date) . " (booking needs {$it['quantity']}).";
        }
    }

    $services = get_service_availability($conn, $date, $id, false);
    foreach ($booking['services'] as $sv) {
        if (($services[(int) $sv['service_id']]['remaining'] ?? 0) < 1) {
            $errors[] = "{$sv['name']} is fully booked on " . fmt_date($date) . '.';
        }
    }
    return $errors;
}

/** Customers may cancel pending/confirmed bookings until the cutoff. */
function customer_can_cancel(array $booking): bool
{
    $cutoff = date('Y-m-d', strtotime('+' . CANCEL_CUTOFF_DAYS . ' days'));
    return in_array($booking['status'], ['pending', 'confirmed'], true) && $booking['event_date'] >= $cutoff;
}

// --------------------------------------------------------------------------
// Payment proofs (customers send a GCash / bank screenshot, admin reviews)
// --------------------------------------------------------------------------

/** Can the customer send a payment screenshot for this booking? */
function customer_can_send_proof(array $booking): bool
{
    return $booking['status'] !== 'cancelled' && $booking['balance'] > 0;
}

/** Status pill for a proof, in the customer's words. */
function proof_badge(string $status): string
{
    $map = [
        'pending'  => ['pending', 'Waiting for review'],
        'accepted' => ['paid', 'Accepted'],
        'rejected' => ['unpaid', 'Not accepted'],
    ];
    [$class, $label] = $map[$status] ?? ['pending', ucfirst($status)];
    return '<span class="status-badge status-' . e($class) . '">' . e($label) . '</span>';
}

/**
 * Record a manual payment inside a transaction locking the booking row,
 * so concurrent submissions can never overpay a booking.
 * Returns an error message, or null on success.
 */
function record_booking_payment(mysqli $conn, int $bookingId, float $amount, string $method, string $refNo, string $paidOn, string $note, int $adminId): ?string
{
    $amount = round($amount, 2);
    if (!isset(PAYMENT_METHODS[$method])) {
        return 'Choose a payment method.';
    }

    mysqli_begin_transaction($conn);
    try {
        $booking = db_one($conn, "SELECT id, status, total_amount, created_at FROM bookings WHERE id = ? FOR UPDATE", "i", [$bookingId]);
        if (!$booking) {
            mysqli_rollback($conn);
            return 'Booking not found.';
        }
        // A payment can't be dated in the future or before the booking existed.
        $bookedOn = substr((string) $booking['created_at'], 0, 10);
        if ($paidOn > today() || $paidOn < $bookedOn) {
            mysqli_rollback($conn);
            return 'The payment date must be between ' . fmt_date($bookedOn) . ' (when the booking was made) and today.';
        }
        if ($booking['status'] === 'cancelled') {
            mysqli_rollback($conn);
            return "Cancelled bookings can't take payments.";
        }
        $balance = max(0, (float) $booking['total_amount'] - booking_amount_paid($conn, $bookingId));
        if ($amount <= 0 || $amount > $balance + 0.001) {
            mysqli_rollback($conn);
            return 'Enter an amount between ' . peso(0.01) . ' and the balance of ' . peso($balance) . '.';
        }
        $paidAt = $paidOn . ' ' . date('H:i:s');
        db_exec(
            $conn,
            "INSERT INTO payments (booking_id, amount, method, reference_no, notes, paid_at, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
            "idssssi",
            [$bookingId, $amount, $method, $refNo !== '' ? $refNo : null, $note !== '' ? $note : null, $paidAt, $adminId]
        );
        add_booking_log($conn, $bookingId, 'payment', 'Payment of ' . number_format($amount, 2) . ' received (' . PAYMENT_METHODS[$method] . ')', $adminId);
        mysqli_commit($conn);
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        error_log('record_booking_payment failed: ' . $ex->getMessage());
        return 'Could not record payment. Please try again.';
    }

    $newBalance = max(0, (float) $booking['total_amount'] - booking_amount_paid($conn, $bookingId));
    notify_booking_customer(
        $conn,
        $bookingId,
        'Payment received',
        'We recorded your payment of ' . peso($amount) . ' (' . PAYMENT_METHODS[$method] . '). Remaining balance: ' . peso($newBalance) . '.'
    );
    return null;
}

/**
 * Void/refund a previously recorded payment (audit-safe: never hard-deleted).
 * Returns an error message, or null on success.
 */
function void_booking_payment(mysqli $conn, int $bookingId, int $paymentId, string $reason, int $adminId): ?string
{
    $reason = mb_substr(trim($reason), 0, 255);
    if ($reason === '') {
        return 'Please enter a reason for voiding or refunding this payment.';
    }

    mysqli_begin_transaction($conn);
    try {
        $booking = db_one($conn, "SELECT id FROM bookings WHERE id = ? FOR UPDATE", "i", [$bookingId]);
        $pay = db_one($conn, "SELECT * FROM payments WHERE id = ? AND booking_id = ? FOR UPDATE", "ii", [$paymentId, $bookingId]);
        if (!$booking || !$pay) {
            mysqli_rollback($conn);
            return 'That payment was not found.';
        }
        if (!empty($pay['voided_at'])) {
            mysqli_rollback($conn);
            return 'That payment was already voided.';
        }
        db_exec(
            $conn,
            "UPDATE payments SET voided_at = ?, voided_by = ?, void_reason = ? WHERE id = ?",
            "sisi",
            [date('Y-m-d H:i:s'), $adminId, $reason, $paymentId]
        );
        $method = PAYMENT_METHODS[$pay['method']] ?? $pay['method'];
        add_booking_log(
            $conn,
            $bookingId,
            'payment_voided',
            'Payment of ' . number_format((float) $pay['amount'], 2) . " ($method) voided — " . mb_substr($reason, 0, 180),
            $adminId
        );
        mysqli_commit($conn);
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        error_log('void_booking_payment failed: ' . $ex->getMessage());
        return 'Could not void that payment. Please try again.';
    }

    return null;
}

/**
 * Save post-event equipment return & damage/missing check for a booking.
 * $entries: [item_id => ['returned' => int, 'damaged' => int, 'missing' => int, 'fee' => float, 'note' => string, 'deduct' => bool]]
 * Returns an error message, or null on success.
 */
function save_booking_returns(mysqli $conn, int $bookingId, array $entries, int $adminId): ?string
{
    mysqli_begin_transaction($conn);
    try {
        $booking = db_one($conn, "SELECT id, status, event_date FROM bookings WHERE id = ? FOR UPDATE", "i", [$bookingId]);
        if (!$booking) {
            mysqli_rollback($conn);
            return 'Booking not found.';
        }
        if (!in_array($booking['status'], ['confirmed', 'completed'], true)) {
            mysqli_rollback($conn);
            return 'Equipment returns can only be logged for confirmed or completed bookings.';
        }
        if ($booking['status'] === 'confirmed' && $booking['event_date'] > today()) {
            mysqli_rollback($conn);
            return 'Equipment returns can be recorded on or after the event date.';
        }

        $items = db_all(
            $conn,
            "SELECT bi.item_id, bi.quantity, i.name, i.total_quantity
             FROM booking_items bi JOIN inventory_items i ON i.id = bi.item_id
             WHERE bi.booking_id = ? ORDER BY bi.item_id",
            "i",
            [$bookingId]
        );
        if (!$items) {
            mysqli_rollback($conn);
            return 'This booking has no rental items to inspect.';
        }

        lock_booking_resources($conn, array_column($items, 'item_id'), []);
        $existing = [];
        foreach (db_all($conn, "SELECT * FROM booking_returns WHERE booking_id = ? FOR UPDATE", "i", [$bookingId]) as $exRow) {
            $existing[(int) $exRow['item_id']] = $exRow;
        }

        $now = date('Y-m-d H:i:s');
        $issues = [];
        $totalFee = 0.0;
        $toSave = [];

        foreach ($items as $it) {
            $iid = (int) $it['item_id'];
            $rented = (int) $it['quantity'];
            $in = $entries[$iid] ?? [];
            $damaged = max(0, (int) ($in['damaged'] ?? 0));
            $missing = max(0, (int) ($in['missing'] ?? 0));
            $returned = isset($in['returned']) && $in['returned'] !== ''
                ? max(0, (int) $in['returned'])
                : max(0, $rented - $damaged - $missing);
            $fee = round(max(0, (float) ($in['fee'] ?? 0)), 2);
            $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 255);
            $wantDeduct = !empty($in['deduct']) && ($damaged + $missing) > 0;

            if ($returned + $damaged + $missing !== $rented) {
                mysqli_rollback($conn);
                return "{$it['name']}: returned ($returned) + damaged ($damaged) + missing ($missing) must equal rented ($rented).";
            }

            // Calculate inventory deduction delta if admin wants lost/damaged items removed from stock.
            $prevDeducted = (int) ($existing[$iid]['stock_deducted'] ?? 0);
            $newDeducted = $wantDeduct ? ($damaged + $missing) : 0;
            $delta = $newDeducted - $prevDeducted;
            if ($delta > 0) {
                $currentOwned = (int) db_value($conn, "SELECT total_quantity FROM inventory_items WHERE id = ?", "i", [$iid]);
                $held = max_future_reserved($conn, $iid);
                if ($currentOwned - $delta < $held) {
                    mysqli_rollback($conn);
                    return "{$it['name']}: cannot deduct $delta from inventory (owned $currentOwned, upcoming bookings need $held). Uncheck stock deduction or adjust inventory later.";
                }
            }

            $toSave[] = [$iid, $rented, $returned, $damaged, $missing, $fee, $newDeducted, $delta, $note, $it['name']];
            $totalFee += $fee;
            if ($damaged > 0 || $missing > 0) {
                $parts = [];
                if ($damaged > 0) $parts[] = "$damaged damaged";
                if ($missing > 0) $parts[] = "$missing missing";
                $issues[] = "{$it['name']} (" . implode(', ', $parts) . ')';
            }
        }

        foreach ($toSave as [$iid, $rented, $returned, $damaged, $missing, $fee, $newDeducted, $delta, $note]) {
            db_exec(
                $conn,
                "INSERT INTO booking_returns (booking_id, item_id, rented_qty, returned_qty, damaged_qty, missing_qty, damage_fee, stock_deducted, notes, recorded_by, recorded_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   rented_qty = VALUES(rented_qty), returned_qty = VALUES(returned_qty),
                   damaged_qty = VALUES(damaged_qty), missing_qty = VALUES(missing_qty),
                   damage_fee = VALUES(damage_fee), stock_deducted = VALUES(stock_deducted),
                   notes = VALUES(notes), recorded_by = VALUES(recorded_by), recorded_at = VALUES(recorded_at)",
                "iiiiiidisis",
                [$bookingId, $iid, $rented, $returned, $damaged, $missing, $fee, $newDeducted, $note !== '' ? $note : null, $adminId, $now]
            );
            if ($delta !== 0) {
                db_exec($conn, "UPDATE inventory_items SET total_quantity = GREATEST(0, CAST(total_quantity AS SIGNED) - ?) WHERE id = ?", "ii", [$delta, $iid]);
            }
        }

        $logNote = $issues
            ? 'Return check: ' . implode('; ', $issues) . ($totalFee > 0 ? ' — damage fee ' . peso($totalFee) : '')
            : 'Return check: all items returned in good condition';
        add_booking_log($conn, $bookingId, 'return_check', mb_substr($logNote, 0, 255), $adminId);
        mysqli_commit($conn);
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        error_log('save_booking_returns failed: ' . $ex->getMessage());
        return 'Could not save the return check. Please try again.';
    }

    return null;
}

/**
 * Admin decision on a proof: 'accept' records it as a payment (for $amount,
 * which the admin may correct), 'reject' sends it back with $note as the
 * reason. Returns an error message, or null when it worked.
 */
function review_payment_proof(mysqli $conn, int $bookingId, int $proofId, string $decision, float $amount, string $note, int $adminId): ?string
{
    if (!in_array($decision, ['accept', 'reject'], true)) {
        return 'Unknown action.';
    }
    $note = mb_substr($note, 0, 180);   // fits the payment note and timeline columns
    if ($decision === 'reject' && $note === '') {
        return 'Tell the customer why the proof is not accepted (they see the reason).';
    }

    $now = date('Y-m-d H:i:s');
    $method = '';
    $proofAmount = 0.0;

    mysqli_begin_transaction($conn);
    try {
        // Lock the booking so two admins can't record the same money twice.
        $booking = db_one($conn, "SELECT id, status, total_amount FROM bookings WHERE id = ? FOR UPDATE", "i", [$bookingId]);
        $proof = db_one($conn, "SELECT * FROM payment_proofs WHERE id = ? AND booking_id = ? FOR UPDATE", "ii", [$proofId, $bookingId]);
        if (!$booking || !$proof) {
            mysqli_rollback($conn);
            return 'That proof of payment was not found.';
        }
        if ($proof['status'] !== 'pending') {
            mysqli_rollback($conn);
            return 'That proof of payment was already reviewed.';
        }
        $method = PAYMENT_METHODS[$proof['method']] ?? $proof['method'];
        $proofAmount = (float) $proof['amount'];

        if ($decision === 'reject') {
            db_exec(
                $conn,
                "UPDATE payment_proofs SET status = 'rejected', review_note = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?",
                "sisi",
                [$note, $adminId, $now, $proofId]
            );
            add_booking_log($conn, $bookingId, 'proof_rejected', 'Proof of payment (' . peso($proofAmount) . ", $method) not accepted — $note", $adminId);
            mysqli_commit($conn);
        } else {
            $balance = max(0, (float) $booking['total_amount'] - booking_amount_paid($conn, $bookingId));
            if ($booking['status'] === 'cancelled') {
                mysqli_rollback($conn);
                return "Cancelled bookings can't take payments. Reject the proof instead.";
            }
            $amount = round($amount, 2);
            if ($amount <= 0 || $amount > $balance + 0.001) {
                mysqli_rollback($conn);
                return 'Enter an amount between ' . peso(0.01) . ' and the balance of ' . peso($balance) . '.';
            }
            $paymentId = db_exec(
                $conn,
                "INSERT INTO payments (booking_id, amount, method, reference_no, notes, paid_at, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
                "idssssi",
                [$bookingId, $amount, $proof['method'], $proof['reference_no'], "From the customer's proof of payment" . ($note !== '' ? " — $note" : ''), $proof['paid_on'] . ' ' . date('H:i:s'), $adminId]
            );
            db_exec(
                $conn,
                "UPDATE payment_proofs SET status = 'accepted', review_note = ?, payment_id = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?",
                "siisi",
                [$note !== '' ? $note : null, $paymentId, $adminId, $now, $proofId]
            );
            add_booking_log($conn, $bookingId, 'payment', 'Payment of ' . number_format($amount, 2) . " received ($method) — proof of payment checked", $adminId);
            mysqli_commit($conn);
        }
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        error_log('review_payment_proof failed: ' . $ex->getMessage());
        return 'Could not save the proof review. Please try again.';
    }

    if ($decision === 'reject') {
        notify_booking_customer(
            $conn,
            $bookingId,
            'Proof of payment not accepted',
            'Your proof of payment for ' . peso($proofAmount) . " ($method) was not accepted. Reason: $note"
        );
    } else {
        $newBalance = max(0, (float) $booking['total_amount'] - booking_amount_paid($conn, $bookingId));
        notify_booking_customer(
            $conn,
            $bookingId,
            'Payment proof accepted',
            'Your ' . $method . ' payment of ' . peso($amount) . ' has been verified and recorded. Remaining balance: ' . peso($newBalance) . '.'
        );
    }
    return null;
}

// --------------------------------------------------------------------------
// Appointments
// --------------------------------------------------------------------------

/** [ '09:00' => true/false (free?) ] for a date. */
function get_appointment_slots(mysqli $conn, string $date): array
{
    $taken = array_map(
        fn($r) => substr($r['appointment_time'], 0, 5),
        db_all($conn, "SELECT appointment_time FROM appointments WHERE appointment_date = ? AND status = 'scheduled'", "s", [$date])
    );
    $slots = [];
    foreach (APPOINTMENT_SLOTS as $slot) {
        // Same-day slots that already passed aren't bookable.
        $past = $date === today() && $slot <= date('H:i');
        $slots[$slot] = !$past && !in_array($slot, $taken, true);
    }
    return $slots;
}

function appointment_date_error(mysqli $conn, ?string $date, bool $includeReason = false): ?string
{
    if (!$date) {
        return 'Please choose a valid date.';
    }
    if ($date <= today()) {
        return 'Appointments can be booked from tomorrow onwards.';
    }
    if ($date > date('Y-m-d', strtotime('+' . MAX_ADVANCE_DAYS . ' days'))) {
        return 'Please choose a date within the next year.';
    }
    if (date('w', strtotime($date)) === '0') {
        return 'We\'re closed for appointments on Sundays.';
    }
    if ($reason = get_blocked_reason($conn, $date)) {
        return 'We\'re closed on ' . fmt_date($date) . ($includeReason ? ' (' . $reason . ').' : '.');
    }
    return null;
}

// --------------------------------------------------------------------------
// Event packages (reusable booking presets)
// --------------------------------------------------------------------------

/** Whether migration 006 (packages tables) has been applied to this database. */
function event_packages_ready(mysqli $conn): bool
{
    try {
        $n = (int) db_value(
            $conn,
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('packages', 'package_items', 'package_services')"
        );
        return $n === 3;
    } catch (Throwable $ex) {
        return false;
    }
}

/**
 * Load event packages with their items, services and live estimated total.
 * Returns [] cleanly when the packages tables haven't been migrated yet.
 */
function get_event_packages(mysqli $conn, bool $activeOnly = true): array
{
    try {
        $rows = db_all(
            $conn,
            "SELECT * FROM packages" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY sort_order, name, id"
        );
        if (!$rows) {
            return [];
        }
        $packages = [];
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $r['id'] = $id;
            $r['guest_count'] = (int) $r['guest_count'];
            $r['sort_order'] = (int) $r['sort_order'];
            $r['is_active'] = (int) $r['is_active'];
            $r['items'] = [];
            $r['services'] = [];
            $r['items_total'] = 0.0;
            $r['services_total'] = 0.0;
            $r['delivery_fee'] = 0.0;
            $r['estimated_total'] = 0.0;
            $packages[$id] = $r;
        }

        $itemSql = "SELECT pi.package_id, pi.item_id, pi.quantity, i.name, i.unit, i.price, i.is_active, i.total_quantity
                    FROM package_items pi
                    JOIN inventory_items i ON i.id = pi.item_id"
            . ($activeOnly ? " WHERE i.is_active = 1" : "")
            . " ORDER BY i.category_id, i.name";
        foreach (db_all($conn, $itemSql) as $row) {
            $pid = (int) $row['package_id'];
            if (!isset($packages[$pid])) {
                continue;
            }
            $row['item_id'] = (int) $row['item_id'];
            $row['quantity'] = (int) $row['quantity'];
            $row['price'] = (float) $row['price'];
            $row['is_active'] = (int) $row['is_active'];
            $packages[$pid]['items'][] = $row;
            $packages[$pid]['items_total'] += $row['quantity'] * $row['price'];
        }

        $svcSql = "SELECT ps.package_id, ps.service_id, s.name, s.price, s.is_active
                   FROM package_services ps
                   JOIN services s ON s.id = ps.service_id"
            . ($activeOnly ? " WHERE s.is_active = 1" : "")
            . " ORDER BY s.name";
        foreach (db_all($conn, $svcSql) as $row) {
            $pid = (int) $row['package_id'];
            if (!isset($packages[$pid])) {
                continue;
            }
            $row['service_id'] = (int) $row['service_id'];
            $row['price'] = (float) $row['price'];
            $row['is_active'] = (int) $row['is_active'];
            $packages[$pid]['services'][] = $row;
            $packages[$pid]['services_total'] += $row['price'];
        }

        foreach ($packages as $pid => &$pkg) {
            $pkg['delivery_fee'] = $pkg['items'] ? (float) DELIVERY_FEE : 0.0;
            $pkg['estimated_total'] = $pkg['items_total'] + $pkg['services_total'] + $pkg['delivery_fee'];
            if ($activeOnly && !$pkg['items'] && !$pkg['services']) {
                unset($packages[$pid]);
            }
        }
        unset($pkg);

        return $packages;
    } catch (Throwable $ex) {
        return [];
    }
}

/**
 * Admin "Booking for" box on book.php: find a customer account from what
 * was typed or picked from the suggestions: "Juan Dela Cruz <juan@example.com>",
 * just the email, or a full name that only one customer has.
 * Returns ['id' => int] or ['error' => message].
 */
function find_customer_account(mysqli $conn, string $lookup): array
{
    $lookup = trim($lookup);
    $email = preg_match('/<([^<>\s]+@[^<>\s]+)>\s*$/', $lookup, $m) ? $m[1] : $lookup;
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $id = (int) db_value($conn, "SELECT id FROM users WHERE email = ? AND role = 'customer' AND is_active = 1", "s", [$email]);
        return $id ? ['id' => $id] : ['error' => "No active customer account uses $email. Pick a name from the list, or create the account first (Admin → Accounts)."];
    }
    $matches = db_all($conn, "SELECT id FROM users WHERE full_name = ? AND role = 'customer' AND is_active = 1", "s", [$lookup]);
    if (count($matches) === 1) {
        return ['id' => (int) $matches[0]['id']];
    }
    return ['error' => $matches
        ? "More than one customer is called “{$lookup}”. Pick the one with the right email from the list."
        : "No customer account matches “{$lookup}”. Pick a name from the list, or create the account first (Admin → Accounts)."];
}

/**
 * True once migration 007 (inquiry replies) is in the database. Before that,
 * Inquiries and My account still work; only writing a reply is unavailable.
 */
function inquiry_replies_ready(mysqli $conn): bool
{
    static $ready = null;
    if ($ready === null) {
        $ready = (int) db_value(
            $conn,
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'reply'"
        ) > 0;
    }
    return $ready;
}
