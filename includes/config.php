<?php
// ==========================================================================
// Business rules in one place. Change a number here and every page that
// books, prices, or schedules something picks it up.
// ==========================================================================

date_default_timezone_set('Asia/Manila');

define('BUSINESS_NAME', "Romero's Party Needs");
define('CURRENCY', '₱');

// Default business rules & contact details. These 10 settings can also be
// edited from Admin -> Settings (stored in the `settings` table) without
// editing code; includes/db.php loads any saved values on startup.
$GLOBALS['APP_SETTING_DEFAULTS'] = [
    // How customers can reach the business (leave empty to hide).
    'business_phone'       => ['BUSINESS_PHONE',       'string', ''],
    'business_email'       => ['BUSINESS_EMAIL',       'string', ''],
    'business_address'     => ['BUSINESS_ADDRESS',     'string', ''],
    'business_facebook'    => ['BUSINESS_FACEBOOK',    'string', ''],
    // Where customers send GCash / bank payments (shown above the proof form).
    'payment_details'      => ['PAYMENT_DETAILS',      'string', ''],
    // Flat fee added to any booking that includes rental items.
    'delivery_fee'         => ['DELIVERY_FEE',         'float',  1000.00],
    // Suggested down payment share shown to customers (0.30 = 30%).
    'down_payment_rate'    => ['DOWN_PAYMENT_RATE',    'float',  0.30],
    // Max pending/confirmed crew setups per event date.
    'max_bookings_per_day' => ['MAX_BOOKINGS_PER_DAY', 'int',    4],
    // Earliest bookable date from today (days of notice).
    'min_lead_days'        => ['MIN_LEAD_DAYS',        'int',    3],
    // Customers can cancel online up to this many days before the event.
    'cancel_cutoff_days'   => ['CANCEL_CUTOFF_DAYS',   'int',    3],
];

define('MAX_ADVANCE_DAYS', 365);

// Logged-in users are signed out after this long without any activity.
define('SESSION_IDLE_MINUTES', 120);

// Login throttling: after this many wrong passwords for the same email (or
// from the same IP) within the window, further attempts are refused.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);

// Self-service password reset links expire after this many minutes.
define('RESET_TOKEN_MINUTES', 60);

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

// Local development email log (when $mail_enabled is false in db.local.php).
define('MAIL_LOG_FILE', 'private-uploads/mail.log');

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
