<?php
// Shows one payment screenshot (GCash / bank receipt) to the customer who
// sent it and to admins. The files themselves sit in private-uploads/, which
// can't be opened by URL, because receipts carry names and account numbers.
require_once 'includes/db.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
$proof = db_one(
    $conn,
    "SELECT p.id, p.image, b.user_id FROM payment_proofs p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ?",
    "i",
    [$id]
);

// Same answer for "doesn't exist" and "not yours", so ids can't be probed.
if (!$proof || ((int) $proof['user_id'] !== current_user_id() && !is_admin())) {
    render_error_page(404, 'Not found', 'That payment screenshot does not exist, or it belongs to another account.');
}

$file = __DIR__ . '/' . $proof['image'];
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$ext = strtolower(pathinfo($proof['image'], PATHINFO_EXTENSION));
if (strpos($proof['image'], PROOF_DIR) !== 0 || !isset($types[$ext]) || !is_file($file)) {
    render_error_page(404, 'Not found', 'The screenshot file is missing from the server.');
}

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="payment-proof-' . $proof['id'] . '.' . $ext . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($file);
