<?php
// ==========================================================================
// Business rules in one place. Change a number here and every page that
// books, prices, or schedules something picks it up.
// ==========================================================================

date_default_timezone_set('Asia/Manila');

define('BUSINESS_NAME', "Romero's Party Needs");
define('CURRENCY', '₱');

// How customers can reach the business. Each one that is filled in shows in
// the footer of every page and on the Contact page; leave a value as '' to
// hide it. (Left empty on purpose: put in the real details, not made-up ones.)
define('BUSINESS_PHONE', '');      // e.g. '0917 123 4567'
define('BUSINESS_EMAIL', '');      // e.g. 'hello@your-domain.com'
define('BUSINESS_ADDRESS', '');    // e.g. 'Street, Barangay, City'
define('BUSINESS_FACEBOOK', '');   // full link, e.g. 'https://www.facebook.com/yourpage'

// Where customers send GCash / bank payments. Shown next to the "send proof
// of payment" form on the booking page; when empty, customers are told that
// the team will message them the details.
define('PAYMENT_DETAILS', '');     // e.g. 'GCash 0917 123 4567 (J. Romero) · BDO 0012 3456 7890'

// Flat fee added to any booking that includes rental items
// (truck + crew to deliver, set up, and pick up).
define('DELIVERY_FEE', 1000.00);

// Share of the total we ask for to lock in a booking. Display only —
// admins record actual payments on the booking page.
define('DOWN_PAYMENT_RATE', 0.30);

// Our crew can only handle so many setups in a day. Once a date has this
// many pending/confirmed bookings, it's shown as fully booked.
define('MAX_BOOKINGS_PER_DAY', 4);

// Customers can't book an event sooner than this many days from today
// (we need time to prepare items and schedule the crew).
define('MIN_LEAD_DAYS', 3);
define('MAX_ADVANCE_DAYS', 365);

// Logged-in users are signed out after this long without any activity.
define('SESSION_IDLE_MINUTES', 120);

// Login throttling: after this many wrong passwords for the same email (or
// from the same IP) within the window, further attempts are refused.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);

// Uploaded photos (categories, items, services).
define('UPLOAD_DIR', 'assets/uploads/');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);
// Bigger photos are scaled down to this many pixels on the longest side
// (only when the server has PHP's GD image extension).
define('UPLOAD_MAX_SIDE', 1600);

// Payment screenshots customers send (GCash / bank receipts). They hold
// personal details, so they are NOT kept in the public uploads folder:
// this folder's .htaccess blocks direct links, and proof.php only shows a
// screenshot to the booking's owner and to admins.
define('PROOF_DIR', 'private-uploads/proofs/');
define('PROOF_METHODS', ['gcash', 'bank_transfer']);
// Most "waiting for review" proofs one booking can have at the same time.
define('MAX_PENDING_PROOFS', 3);

// Customers can cancel online up to this many days before the event.
define('CANCEL_CUTOFF_DAYS', 3);

define('EVENT_TYPES', [
    'Birthday', 'Wedding', 'Debut', 'Christening', 'Anniversary',
    'Reunion', 'Corporate event', 'Christmas party', 'Other',
]);

// Appointment slots (one customer per slot). Closed on Sundays.
define('APPOINTMENT_SLOTS', ['09:00', '10:30', '13:00', '14:30', '16:00']);
define('APPOINTMENT_PURPOSES', [
    'Ocular / venue inspection',
    'Planning consultation',
    'Showroom / item viewing',
]);

define('BOOKING_STATUSES', ['pending', 'confirmed', 'completed', 'cancelled']);
define('PAYMENT_METHODS', ['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank transfer']);

// --------------------------------------------------------------------------
// BASE_URL — the web path to the project folder, worked out automatically so
// links keep working whatever the folder in htdocs is called, and from pages
// inside /admin or /api.
//   http://localhost/WebDevActivity/admin/index.php  ->  /WebDevActivity/
// --------------------------------------------------------------------------
$__scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$__scriptDir = preg_replace('#/(admin|api)$#', '', $__scriptDir);
define('BASE_URL', $__scriptDir . '/');
unset($__scriptDir);
