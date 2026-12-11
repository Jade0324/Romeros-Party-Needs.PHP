<?php
// ==========================================================================
// Romero's Party Needs — automated end-to-end tests
//
// Clicks through the real site over HTTP (like a browser would) as a guest,
// a customer and an admin, and checks that every rule holds: stock limits,
// fully-booked services, blocked dates, edits, payments, roles, uploads...
//
// HOW TO RUN (Apache + MySQL must be running in XAMPP):
//   C:\xampp\php\php.exe tests\run-tests.php --reset
//   C:\xampp\php\php.exe tests\run-tests.php --reset http://localhost/Romeros-Party-Needs.PHP/
//
// What happens to your data:
//   1. The whole database is BACKED UP to tests/backups/ (the run stops if
//      the backup fails).
//   2. The tests run on a fresh copy of the demo data (db_setup/db.sql).
//   3. Your backed-up data is RESTORED exactly as it was, even if a test
//      crashes. The backup file is kept, so it can also be imported by hand
//      in phpMyAdmin if the run is interrupted with Ctrl+C.
// --reset is still required, as a reminder that the database is replaced
// while the tests run. Never run this against a live site.
// ==========================================================================

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line, not the browser.\n");
}
if (!extension_loaded('curl')) {
    exit("The PHP curl extension is required (enable extension=curl in php.ini).\n");
}

$args = array_slice($argv, 1);
if (!in_array('--reset', $args, true)) {
    exit("While these tests run, the database is replaced by the demo data (db_setup/db.sql).\n"
        . "Your data is backed up first and put back afterwards.\n"
        . "Run again with --reset to confirm:  php tests/run-tests.php --reset\n");
}
$urlArg = array_values(array_filter($args, fn($a) => str_starts_with($a, 'http')))[0] ?? null;
$base = rtrim($urlArg ?? 'http://localhost/' . basename(dirname(__DIR__)), '/') . '/';

$_SERVER['SCRIPT_NAME'] = '/tests/run-tests.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/booking-functions.php';

// Only one run at a time. Two runs at once would each back up and restore
// the database, and the second "restore" could put the demo data over your
// real data. The lock belongs to this MySQL connection, so MySQL releases it
// by itself when the run ends or crashes. (Scripts that also swap in the
// demo data, e.g. for screenshots, must take the same lock.)
if ((int) db_value($conn, "SELECT GET_LOCK('romeros_party_db_test_run', 0)") !== 1) {
    echo "Another test run (or a screenshot script) is using the database right now.\n"
        . "Wait for it to finish, then run the tests again. Nothing was changed.\n";
    exit(2);
}

// --------------------------------------------------------------------------
// Tiny test framework
// --------------------------------------------------------------------------
$passed = 0;
$failed = [];
function test(string $name, bool $ok, string $why = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  \033[32mPASS\033[0m  $name\n";
    } else {
        $failed[] = $name;
        echo "  \033[31mFAIL\033[0m  $name" . ($why ? "  ($why)" : '') . "\n";
    }
}
function section(string $title): void
{
    echo "\n\033[1m$title\033[0m\n";
}
function day(int $n): string
{
    return date('Y-m-d', strtotime("+$n days"));
}
function first_non_sunday(int $from): string
{
    for ($n = $from; ; $n++) {
        if (date('w', strtotime(day($n))) !== '0') return day($n);
    }
}
function reset_database(mysqli $conn): void
{
    $sql = file_get_contents(__DIR__ . '/../db_setup/db.sql');
    mysqli_multi_query($conn, $sql);
    do {
        if ($r = mysqli_store_result($conn)) mysqli_free_result($r);
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));
    mysqli_select_db($conn, $GLOBALS['db_name']);
}
/**
 * Save the whole database to tests/backups/before-tests-<time>.sql using
 * mysqldump, BEFORE the tests touch anything. Returns the file path, or
 * stops the run if the backup can't be made (so nothing is ever lost).
 */
function backup_database(): string
{
    global $db_host, $db_user, $db_pass, $db_name, $db_port;
    $candidates = [dirname(PHP_BINARY) . '/../mysql/bin/mysqldump.exe', 'C:/xampp/mysql/bin/mysqldump.exe', '/opt/lampp/bin/mysqldump'];
    $dump = 'mysqldump'; // fall back to whatever is on the PATH
    foreach ($candidates as $c) {
        if (is_file($c)) { $dump = $c; break; }
    }
    $dir = __DIR__ . '/backups';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $file = $dir . '/before-tests-' . date('Y-m-d_His') . '.sql';

    $cmd = escapeshellarg($dump)
        . ' --protocol=TCP --host=' . escapeshellarg($db_host) . ' --port=' . (int) $db_port
        . ' --user=' . escapeshellarg($db_user) . ($db_pass !== '' ? ' --password=' . escapeshellarg($db_pass) : '')
        . ' --single-transaction --routines --default-character-set=utf8mb4'
        . ' --result-file=' . escapeshellarg($file) . ' ' . escapeshellarg($db_name) . ' 2>&1';
    exec($cmd, $output, $code);
    $content = is_file($file) ? file_get_contents($file) : '';
    if ($code !== 0 || !str_contains($content, 'Dump completed')) {
        @unlink($file);
        exit("Could not back up the database, so the tests were NOT run and nothing was changed.\n"
            . "mysqldump said: " . trim(implode("\n", $output)) . "\n");
    }
    return $file;
}

/**
 * Put the backed-up database back exactly as it was before the tests.
 * Tables the backup doesn't have (ones a newer db.sql created during the run,
 * e.g. before a migration was applied locally) are dropped first, so the
 * database is left with the same tables it had, not extra empty ones.
 */
function restore_database(mysqli $conn, string $file): bool
{
    mysqli_select_db($conn, $GLOBALS['db_name']);
    $dump = file_get_contents($file);
    preg_match_all('/^CREATE TABLE `([^`]+)`/m', $dump, $m);
    $keep = array_flip($m[1]);
    if ($keep) { // an unreadable backup never causes tables to be dropped
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
        foreach (mysqli_fetch_all(mysqli_query($conn, "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"), MYSQLI_NUM) as $row) {
            if (!isset($keep[$row[0]])) {
                mysqli_query($conn, "DROP TABLE `" . str_replace('`', '``', $row[0]) . "`");
            }
        }
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
    }
    $ok = mysqli_multi_query($conn, $dump);
    do {
        if ($r = mysqli_store_result($conn)) mysqli_free_result($r);
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));
    return $ok && mysqli_errno($conn) === 0;
}

function q(string $sql, string $types = '', array $params = [])
{
    return db_value($GLOBALS['conn'], $sql, $types, $params);
}

/** A browser with its own cookies (= its own login session). */
final class Browser
{
    public int $status = 0;
    public string $body = '';
    public string $location = '';
    /** Response headers of the last request, lower-cased names. */
    public array $headers = [];
    private string $jar;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'rpn');
    }

    public function __destruct()
    {
        @unlink($this->jar);
    }

    public function get(string $path): self
    {
        return $this->send('GET', $path);
    }

    /** POST a form. Adds the CSRF token automatically unless $csrf is false. */
    public function post(string $path, array $data = [], array $files = [], bool $csrf = true): self
    {
        if ($csrf && !isset($data['csrf_token'])) {
            $data['csrf_token'] = $this->token();
        }
        return $this->send('POST', $path, $data, $files);
    }

    public function follow(): self
    {
        return $this->location ? $this->send('GET', $this->location) : $this;
    }

    public function has(string $text): bool
    {
        return str_contains($this->body, $text);
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }

    public function phpErrors(): bool
    {
        return (bool) preg_match('/(Fatal error|Warning|Notice|Deprecated|Uncaught)\s*<\/b>?:/i', $this->body)
            || (bool) preg_match('/<b>(Fatal error|Warning|Notice|Deprecated)<\/b>/i', $this->body);
    }

    public function token(): string
    {
        // The token is stored in the session, so any page with a form shows it.
        $this->send('GET', 'contact.php');
        preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $this->body, $m);
        return $m[1] ?? '';
    }

    public function login(string $email, string $password): self
    {
        return $this->post('login.php', ['login_submit' => 1, 'email' => $email, 'password' => $password]);
    }

    private function send(string $method, string $path, array $data = [], array $files = []): self
    {
        $url = preg_match('#^https?://#', $path) ? $path : $this->base . ltrim($path, '/');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line): int {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $this->headers[strtolower(trim($k))] = trim($v);
                }
                return strlen($line);
            },
        ]);
        $this->headers = [];
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($files) {
                foreach ($files as $field => [$filePath, $mime, $name]) {
                    $data[$field] = new CURLFile($filePath, $mime, $name);
                }
                curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            } else {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }
        }
        $this->body = (string) curl_exec($ch);
        $this->status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $this->location = (string) (curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: '');
        curl_close($ch);
        return $this;
    }
}

// --------------------------------------------------------------------------
echo "Testing $base\n";
$probe = new Browser($base);
if ($probe->get('index.php')->status !== 200) {
    exit("Could not open {$base}index.php (HTTP {$probe->status}). Is Apache running and is the URL right?\n");
}
$backupFile = backup_database();
echo "Your database was backed up to tests/backups/" . basename($backupFile) . "\n";
$restored = false;
// Even if a test crashes half-way, put the real data back.
register_shutdown_function(function () use ($backupFile, &$restored) {
    if (!$restored) {
        $ok = restore_database($GLOBALS['conn'], $backupFile);
        echo $ok ? "\nRun stopped early; your data was restored from the backup.\n"
                 : "\nRun stopped early and the restore FAILED. Import tests/backups/" . basename($backupFile) . " in phpMyAdmin.\n";
    }
});
reset_database($conn);
echo "Tests are using a fresh copy of the demo data.\n";
// Remember which photos already exist so only the test's uploads get removed.
$uploadsBefore = glob(__DIR__ . '/../' . UPLOAD_DIR . '*') ?: [];

$D6 = day(6);          // two demo bookings share this date (stock + hosts used up)
$D15 = day(15);        // blocked in the demo data
$D30 = day(30);
$APPT = first_non_sunday(4);   // before the day-6 event it's linked to
$SUNDAY = (function () { for ($n = 2; ; $n++) if (date('w', strtotime(day($n))) === '0') return day($n); })();
$png = tempnam(sys_get_temp_dir(), 'png');
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$fake = tempnam(sys_get_temp_dir(), 'txt');
file_put_contents($fake, "<?php echo 'not an image'; ?>");

// ==========================================================================
section('Guest & access guards (WBS 1.2.2)');
$g = new Browser($base);
foreach (['index.php', 'services.php', 'about.php', 'contact.php', 'login.php', 'signup.php'] as $p) {
    $g->get($p);
    test("guest can open $p", $g->status === 200 && !$g->phpErrors());
}
$g->get('book.php');
test('booking requires login (redirects to login with ?next=)', $g->status === 302 && str_contains($g->location, 'login.php?next=book.php'));
$g->get('admin/index.php');
test('admin area requires login', $g->status === 302 && str_contains($g->location, 'login.php'));
foreach (['db_setup/db.sql', 'includes/db.php', 'includes/config.php', 'README.md', 'assets/img/'] as $p) {
    $g->get($p);
    test("direct web access blocked: $p", $g->status === 403, "HTTP {$g->status}");
}
$g->post('contact.php', ['contact_submit' => 1, 'name' => 'x', 'email' => 'x@x.com', 'message' => 'hi'], [], false);
test('form without CSRF token is rejected', $g->status === 400);

// ==========================================================================
section('Customer: catalog & booking (WBS 1.3)');
$juan = new Browser($base);
$juan->login('juan@example.com', 'customer123');
test('customer login goes to My bookings', str_contains($juan->location, 'account.php'));
foreach (['account.php', 'book.php', 'appointment.php', 'services.php', 'booking.php?ref=RPN-7K2M9Q'] as $p) {
    $juan->get($p);
    test("customer can open $p", $juan->status === 200 && !$juan->phpErrors());
}
$juan->get('booking.php?ref=RPN-4H8T2W');
test("customer can't see someone else's booking (404)", $juan->status === 404);
$juan->get('admin/index.php');
test('customer gets a friendly 403 on admin pages', $juan->status === 403 && $juan->has('Admins only'));

$avail = json_decode($g->get("api/availability.php?date=$D6")->body, true);
test('API: Tiffany chairs 20 free on shared demo date (120 − 100)', ($avail['items'][2]['available'] ?? null) === 20);
test('API: host service fully booked on shared demo date', ($avail['services'][1]['remaining'] ?? null) === 0);

$form = ['event_type' => 'Birthday', 'guest_count' => 25, 'venue_address' => 'Test Hall, Lipa',
         'setup_time' => '08:00', 'event_start' => '12:00', 'event_end' => '17:00'];
$juan->post('book.php', $form + ['event_date' => $D6, 'items' => [2 => 25]]);
test('over-booking refused (25 > 20 Tiffany chairs)', $juan->has('Only 20 × Tiffany chair left'));
$juan->post('book.php', $form + ['event_date' => $D6, 'items' => [2 => 5], 'services' => [1]]);
test('fully booked service refused', $juan->has('Event host / emcee is fully booked'));
$juan->post('book.php', $form + ['event_date' => $D15, 'items' => [1 => 10]]);
test('blocked date refused', $juan->has('not taking bookings'));
$juan->post('book.php', $form + ['event_date' => day(1), 'items' => [1 => 10]]);
test('date inside the notice period refused', $juan->has('notice'));
$juan->post('book.php', ['setup_time' => '13:00'] + $form + ['event_date' => $D6, 'items' => [1 => 10]]);
test('setup after start time refused', $juan->has('Setup must be before'));
$juan->post('book.php', $form + ['event_date' => $D6]);
test('empty booking refused', $juan->has('at least one rental item or service'));

$juan->post('book.php', $form + ['event_date' => $D6, 'items' => [2 => 20, 3 => 2], 'services' => [3]]);
preg_match('/ref=(RPN-[A-Z0-9]+)/', $juan->location, $m);
$REF = $m[1] ?? '';
test('valid booking saved, redirected to its page', $REF !== '');
$bid = (int) q("SELECT id FROM bookings WHERE reference = ?", "s", [$REF]);
test('booking total = 20×85 + 2×250 + 12,000 + 1,000 delivery = 15,200', (float) q("SELECT total_amount FROM bookings WHERE id = ?", "i", [$bid]) === 15200.0);
$avail = json_decode($g->get("api/availability.php?date=$D6")->body, true);
test('Tiffany chairs now 0 free on that date', ($avail['items'][2]['available'] ?? null) === 0);
test('party organizer now fully booked (2 of 2)', ($avail['services'][3]['remaining'] ?? null) === 0);
test('crew slots: 3 of 4 used', ($avail['bookings_on_date'] ?? null) === 3);

// ==========================================================================
section('Customer: managing a booking (WBS 1.3.3)');
$juan->get("book.php?edit=$REF");
test('edit form opens pre-filled', $juan->status === 200 && $juan->has('Edit booking ' . $REF) && $juan->has('value="Test Hall, Lipa"'));
$ex = json_decode($juan->get("api/availability.php?date=$D6&exclude=$REF")->body, true);
test("edit view doesn't count the booking's own items (20 free again)", ($ex['items'][2]['available'] ?? null) === 20);
$ex = json_decode($g->get("api/availability.php?date=$D6&exclude=$REF")->body, true);
test("a guest can't use someone else's booking to see extra stock", ($ex['items'][2]['available'] ?? null) === 0);
$juan->post("book.php?edit=$REF", $form + ['event_date' => $D6, 'items' => [2 => 21, 3 => 2], 'services' => [3]]);
test('edit still respects stock (21 > 20 refused)', $juan->has('Only 20 × Tiffany chair left'));
$juan->post("book.php?edit=$REF", $form + ['event_date' => $D6, 'items' => [2 => 10, 3 => 2], 'services' => [3]]);
test('edit saved: total now 14,350', (float) q("SELECT total_amount FROM bookings WHERE id = ?", "i", [$bid]) === 14350.0);
test('edit kept the same reference (no duplicate booking)', (int) q("SELECT COUNT(*) FROM bookings WHERE user_id = 2 AND event_date = ?", "s", [$D6]) === 2);
test('edit recorded in the timeline', (int) q("SELECT COUNT(*) FROM booking_logs WHERE booking_id = ? AND action = 'updated'", "i", [$bid]) === 1);
$juan->post("book.php?edit=$REF", $form + ['event_date' => $D15, 'items' => [2 => 10], 'services' => [3]]);
test('edit to a blocked date refused', $juan->has('not taking bookings'));
$juan->get('book.php?edit=RPN-7K2M9Q');
test("confirmed bookings can't be edited by the customer", $juan->status === 302 && str_contains($juan->location, 'booking.php?ref=RPN-7K2M9Q'));

$juan->post('appointment.php', ['purpose' => 'Ocular / venue inspection', 'appointment_date' => $APPT, 'appointment_time' => '13:00', 'booking_id' => $bid]);
test('appointment booked for a free slot', str_contains($juan->location, 'account.php'));
test('appointment is linked to the booking timeline', (int) q("SELECT COUNT(*) FROM booking_logs WHERE booking_id = ? AND action = 'appointment'", "i", [$bid]) === 1);
$juan->post('appointment.php', ['purpose' => 'Planning consultation', 'appointment_date' => $APPT, 'appointment_time' => '13:00']);
test('same slot twice refused', $juan->has('just taken') || $juan->has('available time slots'));
$juan->post('appointment.php', ['purpose' => 'Planning consultation', 'appointment_date' => first_non_sunday(7), 'appointment_time' => '14:30', 'booking_id' => 1]);
test('appointment dated after its event is refused', $juan->has('on or before the event'));
$juan->post('appointment.php', ['purpose' => 'Planning consultation', 'appointment_date' => $SUNDAY, 'appointment_time' => '10:30']);
test('Sunday appointment refused', $juan->has('closed for appointments on Sundays'));

$juan->post('account.php', ['action' => 'password', 'current_password' => 'wrong', 'new_password' => 'newpass1', 'confirm_password' => 'newpass1'])->follow();
test('change password needs the current password', $juan->has('current password is incorrect'));

$juan->post("booking.php?ref=$REF", ['action' => 'cancel']);
$avail = json_decode($g->get("api/availability.php?date=$D6")->body, true);
test('cancelling releases the items (Tiffany back to 20)', ($avail['items'][2]['available'] ?? null) === 20);
test('cancelling cancels its appointments', (int) q("SELECT COUNT(*) FROM appointments WHERE booking_id = ? AND status = 'scheduled'", "i", [$bid]) === 0);

$juan->post('contact.php', ['contact_submit' => 1, 'name' => 'Juan', 'email' => 'juan@example.com', 'message' => 'No date given']);
test('contact form requires an event date', $juan->has('event date') && !q("SELECT COUNT(*) FROM inquiries WHERE inquiry = 'No date given'"));
$juan->post('contact.php', ['contact_submit' => 1, 'name' => 'Juan', 'email' => 'juan@example.com', 'eventDate' => $D30, 'message' => 'Automated test message'])->follow();
test('contact form saves and links to the account', $juan->has('your message has been sent') && (int) q("SELECT user_id FROM inquiries WHERE inquiry = 'Automated test message'") === 2);

$new = new Browser($base);
$new->post('signup.php', ['signup_submit' => 1, 'full_name' => 'Test Person', 'email' => 'test.person@example.com', 'phone' => '0917 555 0000', 'password' => 'secret1', 'confirm_password' => 'secret1']);
test('sign up creates the account and logs in', str_contains($new->location, 'account.php'));

// ==========================================================================
section('Admin control panel (WBS 1.4)');
$admin = new Browser($base);
$admin->login('admin@romerospartyneeds.com', 'admin123');
test('admin login goes to the dashboard', str_contains($admin->location, 'admin/index.php'));
foreach (['admin/index.php', 'admin/bookings.php', 'admin/bookings.php?status=pending&q=maria', 'admin/booking.php?id=2',
          'admin/calendar.php', "admin/calendar.php?day=$D6", 'admin/inventory.php', 'admin/categories.php', 'admin/services.php',
          'admin/appointments.php?view=all', 'admin/inquiries.php', 'admin/customers.php', 'admin/users.php', 'admin/system.php', 'admin/reports.php', 'book.php'] as $p) {
    $admin->get($p);
    test("admin can open $p", $admin->status === 200 && !$admin->phpErrors());
}
$admin->get("admin/calendar.php?day=$D6");
test('day plan totals Tiffany chairs across bookings (100)', (bool) preg_match('/Tiffany chair.*?<strong>100<\/strong>/s', $admin->body));
$admin->get('admin/system.php');
test('system check reports no problems', $admin->has('>0 problems<'));

$admin->post('admin/booking.php?id=2', ['action' => 'status', 'to' => 'confirmed']);
test('admin confirms a pending booking', q("SELECT status FROM bookings WHERE id = 2") === 'confirmed');
$admin->post('admin/booking.php?id=2', ['action' => 'payment', 'amount' => 99999999, 'method' => 'cash'])->follow();
test('overpayment refused', $admin->has('Enter an amount between'));
$admin->post('admin/booking.php?id=2', ['action' => 'payment', 'amount' => 17496, 'method' => 'gcash', 'reference_no' => 'GC-1', 'paid_at' => date('Y-m-d')])->follow();
test('payment recorded → status Partial', $admin->has('status-partial'));
$sched = ['action' => 'schedule', 'setup_time' => '08:00', 'event_start' => '14:00', 'event_end' => '22:00', 'venue_address' => 'Villa', 'guest_count' => 120];
$admin->post('admin/booking.php?id=2', $sched + ['event_date' => $D6])->follow();
test('reschedule onto a date without enough stock refused', $admin->has('Cannot move to'));
$admin->post('admin/booking.php?id=2', $sched + ['event_date' => $D30]);
test('reschedule to a free date works', q("SELECT event_date FROM bookings WHERE id = 2") === $D30);
$admin->post("admin/booking.php?id=$bid", ['action' => 'status', 'to' => 'pending']);
test('restore a cancelled booking when stock is free', q("SELECT status FROM bookings WHERE id = ?", "i", [$bid]) === 'pending');

$admin->post('admin/inventory.php', ['action' => 'save', 'id' => 2, 'name' => 'Tiffany chair', 'category_id' => 1, 'unit' => 'piece', 'price' => 85, 'total_quantity' => 50]);
test("inventory can't drop below what upcoming bookings hold", $admin->has('go below 120'));
$admin->post('admin/inventory.php', ['action' => 'save', 'id' => 0, 'name' => 'Photo booth frame', 'category_id' => 3, 'unit' => 'piece', 'price' => 500, 'total_quantity' => 2], ['photo' => [$png, 'image/png', 'frame.png']]);
$img = q("SELECT image FROM inventory_items WHERE name = 'Photo booth frame'");
test('new item added with a photo', is_string($img) && str_starts_with($img, UPLOAD_DIR) && is_file(__DIR__ . '/../' . $img));
$g->get('services.php');
test('new item shows on the public Services page', $g->has('Photo booth frame'));
test('uploaded photo is served', $img && $g->get($img)->status === 200);

$admin->post('admin/categories.php', ['action' => 'save', 'id' => 0, 'name' => 'Lights & Sound', 'description' => 'Test', 'sort_order' => 5], ['photo' => [$fake, 'image/jpeg', 'evil.jpg']]);
test('a non-image disguised as .jpg is rejected', $admin->has('Please upload a JPG, PNG or WebP photo'));
$admin->post('admin/categories.php', ['action' => 'save', 'id' => 0, 'name' => 'Lights & Sound', 'description' => 'Test', 'sort_order' => 5], ['photo' => [$png, 'image/png', 'lights.png']]);
$catId = (int) q("SELECT id FROM categories WHERE slug = 'lights-sound'");
test('new category created with a slug and photo', $catId > 0 && q("SELECT image FROM categories WHERE id = ?", "i", [$catId]) !== null);
$catImg = q("SELECT image FROM categories WHERE id = ?", "i", [$catId]);
$admin->post('admin/categories.php', ['action' => 'delete', 'id' => $catId]);
test('deleting an empty category also deletes its photo', !q("SELECT COUNT(*) FROM categories WHERE id = ?", "i", [$catId]) && !is_file(__DIR__ . '/../' . $catImg));

$planted = __DIR__ . '/../' . UPLOAD_DIR . 'planted-test.php';
file_put_contents($planted, "<?php echo 'EXECUTED';");
$g->get(UPLOAD_DIR . 'planted-test.php');
test('scripts in the uploads folder never run', $g->status === 403 && !$g->has('EXECUTED'));
@unlink($planted);

$admin->post('admin/calendar.php', ['action' => 'block', 'date' => $D30, 'reason' => 'Test']);
test('blocked date shows on the public calendar', (json_decode($g->get('api/calendar.php?month=' . substr($D30, 0, 7))->body, true)['days'][$D30] ?? '') === 'blocked');
$admin->post('admin/calendar.php', ['action' => 'unblock', 'date' => $D30]);
test('unblock date', (json_decode($g->get('api/calendar.php?month=' . substr($D30, 0, 7))->body, true)['days'][$D30] ?? '') !== 'blocked');

$admin->post('book.php', array_merge($form, ['customer_id' => 3, 'event_type' => 'Reunion', 'event_date' => day(40), 'items' => [1 => 40, 7 => 2]]));
test('admin books on behalf of a customer', str_contains($admin->location, 'admin/booking.php?id=') && (int) q("SELECT user_id FROM bookings WHERE event_type = 'Reunion'") === 3);

// ==========================================================================
section('Reports, exports, speed & hardening (v1.1)');

// The faster availability query must give exactly the same numbers as the
// plain "add up every booking" way of counting, for every item and service.
$fresh = get_item_availability($conn, $D6);
$mismatch = [];
foreach ($fresh as $id => $row) {
    $plain = (int) q("SELECT COALESCE(SUM(bi.quantity), 0) FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
                      WHERE bi.item_id = ? AND b.event_date = ? AND b.status IN ('pending','confirmed')", "is", [$id, $D6]);
    if ($plain !== $row['reserved']) $mismatch[] = $row['name'];
}
test('optimized item availability matches a plain count for every item', !$mismatch && count($fresh) > 0, implode(', ', $mismatch));
$mismatch = [];
foreach (get_service_availability($conn, $D6) as $id => $row) {
    $plain = (int) q("SELECT COUNT(*) FROM booking_services bs JOIN bookings b ON b.id = bs.booking_id
                      WHERE bs.service_id = ? AND b.event_date = ? AND b.status IN ('pending','confirmed')", "is", [$id, $D6]);
    if ($plain !== $row['used']) $mismatch[] = $row['name'];
}
test('optimized service availability matches a plain count for every service', !$mismatch, implode(', ', $mismatch));
$excluded = get_item_availability($conn, $D6, 1); // booking 1 (Juan's, 40 Monobloc chairs) left out
test('excluding a booking frees exactly its items', $excluded[1]['reserved'] === $fresh[1]['reserved'] - (int) q("SELECT COALESCE(SUM(quantity), 0) FROM booking_items WHERE booking_id = 1 AND item_id = 1"));

$g->get('index.php');
test('security headers sent (nosniff, frame protection, referrer policy)',
    $g->header('X-Content-Type-Options') === 'nosniff' && $g->header('X-Frame-Options') === 'SAMEORIGIN' && $g->header('Referrer-Policy') !== '');
test('CSS/JS links carry a version so browsers can cache them safely', (bool) preg_match('/style\.css\?v=\d+/', $g->body) && (bool) preg_match('/script\.js\?v=\d+/', $g->body));
test('favicon is linked and served', $g->has('favicon.svg') && (new Browser($base))->get('assets/img/favicon.svg')->status === 200);
$g->get("api/availability.php?date=$D6");
test('availability API is never cached', str_contains($g->header('Cache-Control'), 'no-store'));
$g->post('contact.php', ['contact_submit' => 1, 'name' => 'x', 'email' => 'x@x.com', 'message' => 'hi'], [], false);
test('expired form shows a friendly page (not a bare message)', $g->status === 400 && $g->has('This form has expired') && $g->has('site-nav'));
$admin->get('admin/bookings.php?q[]=x&status[]=y');
test('hand-edited URL with array values does not crash', $admin->status === 200 && !$admin->phpErrors());
$admin->get('admin/calendar.php?month=2026-13');
test('invalid calendar month falls back to this month', $admin->status === 200 && $admin->has(date('F Y')) && !$admin->has('1970'));

// CSV export of the bookings list (respects the filters).
$admin->get('admin/bookings.php?export=csv');
$lines = array_values(array_filter(explode("\n", trim($admin->body))));
test('bookings export is a CSV download', str_starts_with($admin->header('Content-Type'), 'text/csv') && str_contains($admin->header('Content-Disposition'), 'bookings-'));
test('bookings export has a header row + one row per booking', count($lines) === 1 + (int) q("SELECT COUNT(*) FROM bookings") && str_contains($admin->body, 'RPN-7K2M9Q'));
$admin->get('admin/bookings.php?export=csv&status=pending');
test('bookings export respects the status filter', count(array_filter(explode("\n", trim($admin->body)))) === 1 + (int) q("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"));
test('CSV cells that look like formulas are neutralised', csv_safe('=HYPERLINK("x")') === "'=HYPERLINK(\"x\")" && csv_safe('-500.00') === '-500.00' && csv_safe('Maria') === 'Maria');

// Pagination: add 60 extra (completed, past) bookings, then remove them.
db_exec($conn, "INSERT INTO bookings (reference, user_id, event_type, event_date, setup_time, event_start, event_end, venue_address, guest_count, items_total, services_total, delivery_fee, total_amount, status)
                SELECT CONCAT('RPN-PG', LPAD(seq, 4, '0')), 2, 'Birthday', DATE_SUB(CURDATE(), INTERVAL seq DAY), '08:00', '12:00', '17:00', 'Paging test', 10, 0, 0, 0, 0, 'completed'
                FROM (SELECT a.n * 10 + b.n + 1 AS seq FROM
                      (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) a,
                      (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) b) s");
$totalB = (int) q("SELECT COUNT(*) FROM bookings");
$admin->get('admin/bookings.php');
// One reference cell per row (rows also have a "Next step" link, so don't count every link).
test('bookings list shows 50 per page with a pager', substr_count($admin->body, '<td><a href="booking.php?id=') === 50 && $admin->has("Showing 1–50 of $totalB"));
$admin->get('admin/bookings.php?page=2');
test('page 2 shows the rest', substr_count($admin->body, '<td><a href="booking.php?id=') === $totalB - 50 && $admin->has('Page 2 of 2'));
$admin->get('admin/bookings.php?page=99');
test('a page number past the end shows the last page', $admin->status === 200 && $admin->has('Page 2 of 2'));
db_exec($conn, "DELETE FROM bookings WHERE reference LIKE 'RPN-PG%'");

// Reports page numbers come straight from the database.
$year = (int) date('Y');
$expectValue = (float) q("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status <> 'cancelled' AND YEAR(event_date) = ?", "i", [$year]);
$expectPaid = (float) q("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE YEAR(paid_at) = ?", "i", [$year]);
$admin->get("admin/reports.php?year=$year");
test('reports: booked value for the year matches the bookings', $admin->has('>' . peso($expectValue) . '<'));
test('reports: collected for the year matches the payments', $admin->has('>' . peso($expectPaid) . '<'));
test('reports: Tiffany chair listed among top items', $admin->has('Tiffany chair'));
test('reports tab in the admin menu', $admin->has('admin/reports.php'));
$admin->get("admin/reports.php?year=$year&export=monthly");
test('monthly summary CSV: header + 12 months + total', count(array_filter(explode("\n", trim($admin->body)))) === 14);
$admin->get("admin/reports.php?year=$year&export=payments");
test('payments CSV lists every payment of the year', count(array_filter(explode("\n", trim($admin->body)))) === 1 + (int) q("SELECT COUNT(*) FROM payments WHERE YEAR(paid_at) = ?", "i", [$year]));
$admin->get('admin/reports.php?year=1999');
test('reports: unknown year falls back to this year', $admin->status === 200 && $admin->has("Reports <span class=\"muted\">$year</span>"));

// Uploaded photos are scaled down (only where PHP's GD extension is on).
if (function_exists('imagecreatetruecolor')) {
    $big = tempnam(sys_get_temp_dir(), 'big') . '.jpg';
    imagejpeg(imagecreatetruecolor(2400, 1200), $big);
    $shrunk = shrink_image($big, 'image/jpeg');
    [$bw, $bh] = getimagesize($big);
    test('large photos are scaled down to 1600px (keeping the shape)', $shrunk && $bw === 1600 && $bh === 800);
    test('small photos are left alone', !shrink_image($png, 'image/png'));
    @unlink($big);
} else {
    echo "  \033[33mSKIP\033[0m  photo resizing (PHP GD extension not enabled for the CLI; run with -d extension=gd to include it)\n";
}

// ==========================================================================
section("Design merge: Tomas's frontend + the system's hooks (v1.2)");

$v = new Browser($base); // a fresh guest
$v->get('index.php');
test('home: slider hero with "Book your event" and "How booking works"',
    $v->has('class="hero-slide') && $v->has('href="book.php" class="btn-primary"') && $v->has('How booking works'));
test('guest navbar: Log in, Sign up and the Book now button', $v->has('>Log in</a>') && $v->has('>Sign up</a>') && $v->has('class="nav-cta') && $v->has('>Book now</a>'));
test('public pages start with the see-through navbar', !$v->has('class="nav-solid"'));
$v->get('services.php');
test('services: date check + every item and service carry the ids services.js needs',
    $v->has('id="dateCheck"') && $v->has('id="checkDate"') && $v->has('id="dateCheckResult"')
    && substr_count($v->body, 'data-item-id="') === count(get_item_availability($conn, null))
    && substr_count($v->body, 'data-service-id="') === count(get_service_availability($conn, null)));
test('services: rental overview links to each category price list', $v->has('href="#tables-chairs"') && $v->has('id="tables-chairs"'));
$juan->get('index.php');
test('customer navbar: account menu with My bookings / appointment / Log out (no admin link)',
    $juan->has('>My bookings</a>') && $juan->has('>Book an appointment</a>') && $juan->has('>Log out</a>') && !$juan->has('>Admin dashboard</a>'));
$admin->get('admin/index.php');
test('admin pages: solid navbar, Admin dashboard in the menu', $admin->has('class="nav-solid"') && $admin->has('>Admin dashboard</a>'));
$v->post('contact.php', ['contact_submit' => 1, 'name' => 'x', 'email' => 'x@x.com', 'message' => 'hi'], [], false);
test('error pages: solid navbar (no dark header under it)', $v->status === 400 && $v->has('class="nav-solid"'));

// ==========================================================================
section('Finishing the design merge (v1.3)');

$v = new Browser($base);
$v->get('no-such-page.php');
test('mistyped address: styled "Page not found" page with status 404',
    $v->status === 404 && $v->has('error-code">404') && $v->has('Page not found') && $v->has('style.css'));
$v->get('admin/no-such-page');
test('mistyped address inside /admin: same 404 page, links still point at the site root',
    $v->status === 404 && $v->has('href="' . parse_url($base, PHP_URL_PATH) . 'index.php"'));
$v->get('assets/img/no-such-photo.jpg');
test('missing image: short plain 404 (not a whole page)', $v->status === 404 && !$v->has('site-nav'));
$v->get('index.php');
test('home slides: sharper 1920px photos for big screens (srcset)',
    substr_count($v->body, 'srcset="') >= 3 && $v->has('assets/img/hero/sf-org.jpg 1920w') && $v->has('sizes="100vw"'));
test('home slider: pause / play button', $v->has('class="hero-pause"') && $v->has('aria-label="Pause slideshow"'));
$v->get('services.php');
test('page headers use the sharper photos too', $v->has('class="page-header-bg" src=') && $v->has('assets/img/hero/rpn-tbch-2.jpg 1536w'));
test('footer: contact block only when details are set in config.php',
    business_contacts() ? $v->has('class="footer-contact"') : !$v->has('class="footer-contact"'));

// ==========================================================================
section('Payment proofs: customer sends a GCash / bank screenshot (v1.3)');

$proofsBefore = glob(__DIR__ . '/../' . PROOF_DIR . '*') ?: [];
$balanceOf = fn (int $bookingId) => (float) q("SELECT total_amount FROM bookings WHERE id = ?", "i", [$bookingId]) - booking_amount_paid($conn, $bookingId);
$pb = null;
foreach (db_all($conn, "SELECT id, reference FROM bookings WHERE user_id = 2 AND status IN ('pending','confirmed') ORDER BY id") as $row) {
    if ($balanceOf((int) $row['id']) >= 3000) { $pb = $row; break; }
}
test('setup: Juan has a booking with a balance to pay', $pb !== null);
$pid = (int) ($pb['id'] ?? 0);
$pref = $pb['reference'] ?? '';
$sendProof = function (array $over = [], ?array $files = null) use ($juan, $pref, $png) {
    return $juan->post('booking.php?ref=' . urlencode($pref), $over + [
        'action' => 'proof', 'amount' => '1500', 'method' => 'gcash', 'paid_on' => date('Y-m-d'),
        'reference_no' => 'GC-TEST-0001', 'proof_note' => 'Down payment',
    ], $files ?? ['screenshot' => [$png, 'image/png', 'gcash-receipt.png']]);
};
$proofCount = fn () => (int) q("SELECT COUNT(*) FROM payment_proofs WHERE booking_id = ?", "i", [$pid]);

$juan->get('booking.php?ref=' . urlencode($pref));
test('booking page: "send us the screenshot" form (file upload)', $juan->has('id="send-proof"') && $juan->has('name="screenshot"') && $juan->has('enctype="multipart/form-data"'));
$sendProof([], []);
test('proof without a screenshot is refused', $juan->has('Attach a screenshot') && $proofCount() === 0);
$sendProof([], ['screenshot' => [$fake, 'image/png', 'receipt.png']]);
test('a fake image is refused', $juan->has('JPG, PNG or WebP') && $proofCount() === 0);
$sendProof(['amount' => (string) ($balanceOf($pid) + 500)]);
test('amount above the balance is refused', $juan->has('up to your balance') && $proofCount() === 0);
$sendProof(['paid_on' => day(2)]);
test('a payment date in the future is refused', $juan->has('today or earlier') && $proofCount() === 0);
$sendProof(['method' => 'cash']);
test('only GCash / bank transfer proofs are accepted', $juan->has('GCash or bank transfer') && $proofCount() === 0);

$sendProof();
$proof1 = db_one($conn, "SELECT * FROM payment_proofs WHERE booking_id = ? ORDER BY id DESC LIMIT 1", "i", [$pid]);
test('valid proof saved as "waiting for review"', $juan->status === 302 && $proof1 && $proof1['status'] === 'pending' && (float) $proof1['amount'] === 1500.0 && (int) $proof1['uploaded_by'] === 2);
test('screenshot stored in the private folder, not the public uploads',
    $proof1 && str_starts_with($proof1['image'], PROOF_DIR) && is_file(__DIR__ . '/../' . $proof1['image']));
test('customer timeline: "Proof of payment sent"', (int) q("SELECT COUNT(*) FROM booking_logs WHERE booking_id = ? AND action = 'proof'", "i", [$pid]) === 1);
$juan->get('booking.php?ref=' . urlencode($pref));
test('customer sees the proof as "Waiting for review"', $juan->has('Proofs you sent') && $juan->has('Waiting for review'));

$guest = new Browser($base);
$guest->get($proof1['image'] ?? 'x');
test('direct link to a screenshot file is blocked (403)', $guest->status === 403);
$guest->get('private-uploads/proofs/');
test('private folder listing is blocked', $guest->status === 403);
$guest->get('proof.php?id=' . (int) ($proof1['id'] ?? 0));
test('proof.php: guests are sent to log in', $guest->status === 302 && str_contains($guest->location, 'login.php'));
$juan->get('proof.php?id=' . (int) ($proof1['id'] ?? 0));
test('proof.php: the owner sees the image (private, not cached)',
    $juan->status === 200 && $juan->header('content-type') === 'image/png' && str_contains($juan->header('cache-control'), 'no-store'));
$mar = new Browser($base);
$mar->login('maria@example.com', 'customer123');
$mar->get('proof.php?id=' . (int) ($proof1['id'] ?? 0));
test("proof.php: another customer can't open it (404)", $mar->status === 404);
$admin->get('proof.php?id=' . (int) ($proof1['id'] ?? 0));
test('proof.php: admins can open it', $admin->status === 200 && $admin->header('content-type') === 'image/png');

$admin->get('admin/index.php');
test('dashboard: "Payment proofs to check" card and list', $admin->has('Payment proofs to check') && $admin->has('booking.php?id=' . $pid . '#proof') /* #proofs or #proof-<id> */ && !$admin->phpErrors());
$admin->get('admin/booking.php?id=' . $pid);
test('admin booking page: proof with Accept / Reject', $admin->has('Accept &amp; record payment') && $admin->has('value="proof_reject"') && !$admin->phpErrors());

$admin->post('admin/booking.php?id=' . $pid, ['action' => 'proof_reject', 'proof_id' => $proof1['id'] ?? 0, 'amount' => 1500, 'review_note' => '']);
test('rejecting needs a reason for the customer', q("SELECT status FROM payment_proofs WHERE id = ?", "i", [$proof1['id'] ?? 0]) === 'pending');
$admin->post('admin/booking.php?id=' . $pid, ['action' => 'proof_accept', 'proof_id' => $proof1['id'] ?? 0, 'amount' => $balanceOf($pid) + 1, 'review_note' => '']);
test('accepting more than the balance is refused', q("SELECT status FROM payment_proofs WHERE id = ?", "i", [$proof1['id'] ?? 0]) === 'pending');

$paidBefore = booking_amount_paid($conn, $pid);
$admin->post('admin/booking.php?id=' . $pid, ['action' => 'proof_accept', 'proof_id' => $proof1['id'] ?? 0, 'amount' => 1500, 'review_note' => '']);
$proof1 = db_one($conn, "SELECT * FROM payment_proofs WHERE id = ?", "i", [$proof1['id'] ?? 0]);
$pay = $proof1 && $proof1['payment_id'] ? db_one($conn, "SELECT * FROM payments WHERE id = ?", "i", [$proof1['payment_id']]) : null;
test('accept: payment recorded from the proof (amount, GCash, reference)',
    $proof1['status'] === 'accepted' && $pay && (float) $pay['amount'] === 1500.0 && $pay['method'] === 'gcash' && $pay['reference_no'] === 'GC-TEST-0001'
    && abs(booking_amount_paid($conn, $pid) - $paidBefore - 1500) < 0.01);
$admin->post('admin/booking.php?id=' . $pid, ['action' => 'proof_accept', 'proof_id' => $proof1['id'], 'amount' => 1500, 'review_note' => '']);
test('the same proof cannot be recorded twice', abs(booking_amount_paid($conn, $pid) - $paidBefore - 1500) < 0.01 && $admin->follow()->has('already reviewed'));
$juan->post('booking.php?ref=' . urlencode($pref), ['action' => 'withdraw_proof', 'proof_id' => $proof1['id']]);
test("customer can't remove a proof that was accepted", (int) q("SELECT COUNT(*) FROM payment_proofs WHERE id = ?", "i", [$proof1['id']]) === 1);

$sendProof(['amount' => '800', 'reference_no' => 'BDO-TEST-2', 'method' => 'bank_transfer']);
$proof2 = (int) q("SELECT MAX(id) FROM payment_proofs WHERE booking_id = ?", "i", [$pid]);
$admin->post('admin/booking.php?id=' . $pid, ['action' => 'proof_reject', 'proof_id' => $proof2, 'amount' => 800, 'review_note' => 'Amount not in our BDO account yet']);
$juan->get('booking.php?ref=' . urlencode($pref));
test('reject: customer sees "Not accepted" with the reason, no payment added',
    q("SELECT status FROM payment_proofs WHERE id = ?", "i", [$proof2]) === 'rejected' && $juan->has('Not accepted') && $juan->has('Amount not in our BDO account yet')
    && abs(booking_amount_paid($conn, $pid) - $paidBefore - 1500) < 0.01);

$sendProof(['amount' => '500']);
$proof3 = db_one($conn, "SELECT * FROM payment_proofs WHERE booking_id = ? ORDER BY id DESC LIMIT 1", "i", [$pid]);
$juan->post('booking.php?ref=' . urlencode($pref), ['action' => 'withdraw_proof', 'proof_id' => $proof3['id']]);
test('customer can remove a proof still waiting for review (file deleted too)',
    (int) q("SELECT COUNT(*) FROM payment_proofs WHERE id = ?", "i", [$proof3['id']]) === 0 && !is_file(__DIR__ . '/../' . $proof3['image']));
for ($i = 0; $i < MAX_PENDING_PROOFS; $i++) {
    $sendProof(['amount' => '100']);
}
$sendProof(['amount' => '100']);
test('at most ' . MAX_PENDING_PROOFS . ' proofs can wait for review at once', $juan->has('You already have') && (int) q("SELECT COUNT(*) FROM payment_proofs WHERE booking_id = ? AND status = 'pending'", "i", [$pid]) === MAX_PENDING_PROOFS);

$paidUp = null;
foreach (db_all($conn, "SELECT id, reference FROM bookings WHERE user_id = 2 ORDER BY id") as $row) {
    if ($balanceOf((int) $row['id']) <= 0) { $paidUp = $row; break; }
}
if ($paidUp) {
    $juan->get('booking.php?ref=' . urlencode($paidUp['reference']));
    test('fully paid booking: no upload form', $juan->status === 200 && !$juan->has('id="send-proof"'));
}
$admin->get('admin/system.php');
test('system check: payment_proofs table and private folder are OK', $admin->has('Payment proofs folder') && $admin->has('>0 problems<'));

// ==========================================================================
section('Accounts & roles (WBS 1.4.4 / 1.2.1)');
$admin->post('admin/users.php', ['action' => 'save', 'id' => 0, 'full_name' => 'QA Tester', 'email' => 'qa@example.com', 'phone' => '0917 000 1111', 'role' => 'customer', 'password' => 'qa1234', 'is_active' => 1]);
$qaId = (int) q("SELECT id FROM users WHERE email = 'qa@example.com'");
test('admin creates an account', $qaId > 0);
$qa = new Browser($base);
$qa->login('qa@example.com', 'qa1234');
test('new account can log in', str_contains($qa->location, 'account.php'));
$admin->post('admin/users.php', ['action' => 'toggle', 'id' => $qaId]);
test('admin deactivates the account', (int) q("SELECT is_active FROM users WHERE id = ?", "i", [$qaId]) === 0);
$qa->get('account.php');
test('deactivated user is signed out immediately', $qa->status === 302 && str_contains($qa->location, 'login.php'));
$qa2 = new Browser($base);
$qa2->login('qa@example.com', 'qa1234');
test('deactivated user cannot log in', $qa2->has('deactivated'));

$admin->post('admin/users.php', ['action' => 'save', 'id' => 1, 'full_name' => 'Romero Admin', 'email' => 'admin@romerospartyneeds.com', 'role' => 'customer', 'is_active' => 1]);
test("admin can't remove their own admin role", $admin->has('remove your own admin access') && q("SELECT role FROM users WHERE id = 1") === 'admin');
$admin->post('admin/users.php', ['action' => 'toggle', 'id' => 1]);
test("admin can't deactivate themselves", (int) q("SELECT is_active FROM users WHERE id = 1") === 1);

$admin->post('admin/users.php', ['action' => 'save', 'id' => 2, 'full_name' => 'Juan Dela Cruz', 'email' => 'juan@example.com', 'phone' => '0917 123 4567', 'role' => 'admin', 'is_active' => 1]);
$juan->get('admin/index.php');
test('promoting a user takes effect without logging out', $juan->status === 200);
$admin->post('admin/users.php', ['action' => 'save', 'id' => 2, 'full_name' => 'Juan Dela Cruz', 'email' => 'juan@example.com', 'phone' => '0917 123 4567', 'role' => 'customer', 'is_active' => 1]);
$juan->get('admin/index.php');
test('demoting a user removes admin access immediately', $juan->status === 403);

$admin->post('admin/users.php', ['action' => 'save', 'id' => 3, 'full_name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '0918 765 4321', 'role' => 'customer', 'is_active' => 1, 'password' => 'reset99']);
$maria = new Browser($base);
$maria->login('maria@example.com', 'reset99');
test('admin password reset works', str_contains($maria->location, 'account.php'));

$thief = new Browser($base);
for ($i = 0; $i < LOGIN_MAX_ATTEMPTS; $i++) {
    $thief->login('maria@example.com', 'guess' . $i);
}
$thief->login('maria@example.com', 'reset99');
test('login locked after ' . LOGIN_MAX_ATTEMPTS . ' wrong passwords (even with the right one)', $thief->has('Too many failed attempts'));
db_exec($conn, "DELETE FROM login_attempts");

// ==========================================================================
section('Hardening, voids, returns, settings & password reset (v1.4, Gemini)');

$mailLogPath = __DIR__ . '/../' . MAIL_LOG_FILE;
$mailLogExisted = is_file($mailLogPath);
$mailLogBefore = $mailLogExisted ? (string) file_get_contents($mailLogPath) : null;

// 1. Blocked date internal reason is hidden from guests, visible to admins.
$gAvail = json_decode($g->get("api/availability.php?date=$D15")->body, true);
test('API availability: guest sees "closed", not internal block reason',
    !($gAvail['ok'] ?? true) && str_contains((string) ($gAvail['error'] ?? ''), '(closed)') && !str_contains((string) ($gAvail['error'] ?? ''), 'Family event'));
$aAvail = json_decode($admin->get("api/availability.php?date=$D15")->body, true);
test('API availability: admin sees internal block reason',
    !($aAvail['ok'] ?? true) && str_contains((string) ($aAvail['error'] ?? ''), 'Family event'));
$gSlots = json_decode($g->get("api/slots.php?date=$D15")->body, true);
test('API slots: guest does not see internal block reason',
    !($gSlots['ok'] ?? true) && !str_contains((string) ($gSlots['error'] ?? ''), 'Family event'));

// 2. Services -> Book date handoff (?date=YYYY-MM-DD).
$juan->get("book.php?date=$D30");
test('book.php?date= pre-fills the event date', $juan->status === 200 && $juan->has('value="' . $D30 . '"') && !$juan->phpErrors());

// 3. Array POST values don't crash login / post_str(), and honeypot drops bot spam.
$mal = new Browser($base);
$mal->post('login.php', ['login_submit' => 1, 'email' => ['bad@example.com'], 'password' => ['abc']]);
test('malformed array POST on login does not crash with 500 or PHP errors', $mal->status === 200 && !$mal->phpErrors());
$g->post('contact.php', ['contact_submit' => 1, 'name' => 'Bot', 'email' => 'bot@example.com', 'eventDate' => $D30, 'message' => 'Spam bot payload', 'company_website' => 'https://spam.invalid']);
test('contact honeypot silently ignores bot submission', (int) q("SELECT COUNT(*) FROM inquiries WHERE inquiry = 'Spam bot payload'") === 0);

// 4. Booking edit preserves locked-in prices & hidden items, refuses total < paid,
//    and refuses moving event date earlier than a linked appointment.
$juan->post('book.php', $form + ['event_date' => day(50), 'items' => [1 => 10, 10 => 1]]);
preg_match('/ref=(RPN-[A-Z0-9]+)/', $juan->location, $m14);
$v14Ref = $m14[1] ?? '';
$v14Id = (int) q("SELECT id FROM bookings WHERE reference = ?", "s", [$v14Ref]);
$origPrice10 = (float) q("SELECT price FROM inventory_items WHERE id = 10");
// Admin raises item 10 price and hides it; customer edits booking notes only.
db_exec($conn, "UPDATE inventory_items SET price = 9999.00, is_active = 0 WHERE id = 10");
$juan->get("book.php?edit=$v14Ref");
test('edit form still shows an item that was hidden after booking', $juan->status === 200 && $juan->has('name="items[10]"'));
$juan->post("book.php?edit=$v14Ref", $form + ['event_date' => day(50), 'venue_address' => 'Updated Hall', 'items' => [1 => 10, 10 => 1]]);
$keptPrice10 = (float) q("SELECT unit_price FROM booking_items WHERE booking_id = ? AND item_id = 10", "i", [$v14Id]);
test('edit preserves hidden item and its locked-in booking price', abs($keptPrice10 - $origPrice10) < 0.01);
db_exec($conn, "UPDATE inventory_items SET price = ?, is_active = 1 WHERE id = 10", "d", [$origPrice10]);

// Schedule an appointment on day(48), then try moving the booking earlier to day(45).
$apptBefore = first_non_sunday(47);
$juan->post('appointment.php', ['purpose' => 'Ocular / venue inspection', 'appointment_date' => $apptBefore, 'appointment_time' => '09:00', 'booking_id' => $v14Id]);
$juan->post("book.php?edit=$v14Ref", $form + ['event_date' => day(45), 'items' => [1 => 10, 10 => 1]]);
test('customer edit refuses moving event earlier than a linked appointment', $juan->has('scheduled appointment after'));
$admin->post("admin/booking.php?id=$v14Id", ['action' => 'schedule', 'event_date' => day(45), 'setup_time' => '08:00', 'event_start' => '12:00', 'event_end' => '17:00', 'venue_address' => 'Hall', 'guest_count' => 25])->follow();
test('admin reschedule refuses moving event earlier than a linked appointment', $admin->has('scheduled appointment'));

// Confirm + record a payment, then try shrinking total below paid via admin edit.
$admin->post("admin/booking.php?id=$v14Id", ['action' => 'status', 'to' => 'confirmed']);
$admin->post("admin/booking.php?id=$v14Id", ['action' => 'payment', 'amount' => 1500, 'method' => 'cash', 'paid_at' => date('Y-m-d')]);
$v14PayId = (int) q("SELECT MAX(id) FROM payments WHERE booking_id = ?", "i", [$v14Id]);
$admin->post("book.php?edit=$v14Ref", $form + ['event_date' => day(50), 'items' => [1 => 2]]);
test('admin edit refuses reducing total below amount already paid', $admin->has('cannot be less than the amount already paid'));

// 5. Payment voiding (audit-safe) & report exclusion.
$admin->post("admin/booking.php?id=$v14Id", ['action' => 'void_payment', 'payment_id' => $v14PayId, 'void_reason' => ''])->follow();
test('voiding a payment requires a reason', q("SELECT voided_at FROM payments WHERE id = ?", "i", [$v14PayId]) === null);
$collectedBeforeVoid = (float) q("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE voided_at IS NULL AND YEAR(paid_at) = ?", "i", [$year]);
$admin->post("admin/booking.php?id=$v14Id", ['action' => 'void_payment', 'payment_id' => $v14PayId, 'void_reason' => 'Typo in cash entry'])->follow();
test('voiding a payment marks voided_at, reduces paid balance, and logs timeline',
    q("SELECT voided_at FROM payments WHERE id = ?", "i", [$v14PayId]) !== null
    && booking_amount_paid($conn, $v14Id) === 0.0
    && (int) q("SELECT COUNT(*) FROM booking_logs WHERE booking_id = ? AND action = 'payment_voided'", "i", [$v14Id]) === 1
    && $admin->has('Voided'));
$admin->get("admin/reports.php?year=$year");
test('reports exclude voided payments from Collected total', $admin->has('>' . peso($collectedBeforeVoid - 1500) . '<'));

// 6. Bookings proofs queue filter (?view=proofs) & completed day plan load list.
$admin->get('admin/bookings.php?view=proofs');
test('bookings ?view=proofs shows bookings with waiting payment proofs', $admin->status === 200 && !$admin->phpErrors() && $admin->has('Proofs to check'));
$completedDay = (string) q("SELECT event_date FROM bookings WHERE id = 3");
$admin->get("admin/calendar.php?day=$completedDay");
test('calendar day plan shows truck load list for completed past days', $admin->status === 200 && $admin->has('Monobloc chair') && !$admin->has('Nothing to load.'));

// 7. Post-event equipment return & damage check (on completed booking #3: 50 Monobloc chairs, 6 Rect tables, etc.).
$ownedMonoBefore = (int) q("SELECT total_quantity FROM inventory_items WHERE id = 1");
$admin->post('admin/booking.php?id=3', [
    'action' => 'save_returns',
    'ret' => [
        1  => ['returned' => 45, 'damaged' => 2, 'missing' => 1, 'fee' => 150, 'note' => 'Bad sum'],
        4  => ['returned' => 6,  'damaged' => 0, 'missing' => 0, 'fee' => 0],
        16 => ['returned' => 6,  'damaged' => 0, 'missing' => 0, 'fee' => 0],
        14 => ['returned' => 1,  'damaged' => 0, 'missing' => 0, 'fee' => 0],
    ],
])->follow();
test('return check rejects counts that do not add up to rented qty', $admin->has('must equal rented'));
$admin->post('admin/booking.php?id=3', [
    'action' => 'save_returns',
    'ret' => [
        1  => ['returned' => 47, 'damaged' => 2, 'missing' => 1, 'fee' => 150, 'note' => '2 cracked, 1 lost', 'deduct' => 1],
        4  => ['returned' => 6,  'damaged' => 0, 'missing' => 0, 'fee' => 0],
        16 => ['returned' => 6,  'damaged' => 0, 'missing' => 0, 'fee' => 0],
        14 => ['returned' => 1,  'damaged' => 0, 'missing' => 0, 'fee' => 0],
    ],
])->follow();
test('return check saves damage/missing log and deducts lost units from inventory',
    (int) q("SELECT missing_qty FROM booking_returns WHERE booking_id = 3 AND item_id = 1") === 1
    && (float) q("SELECT damage_fee FROM booking_returns WHERE booking_id = 3 AND item_id = 1") === 150.0
    && (int) q("SELECT total_quantity FROM inventory_items WHERE id = 1") === $ownedMonoBefore - 3);

// 8. Admin -> Settings persists to DB and updates public pages immediately.
$admin->get('admin/settings.php');
test('admin settings page loads cleanly', $admin->status === 200 && !$admin->phpErrors() && $admin->has('Contact &amp; payment details'));
$admin->post('admin/settings.php', [
    'business_phone' => '0917 888 9999',
    'business_email' => 'hello@romerospartyneeds.com',
    'business_address' => 'Lipa City, Batangas',
    'business_facebook' => 'https://www.facebook.com/romerospartyneeds',
    'payment_details' => 'GCash 0917 888 9999',
    'delivery_fee' => '1000.00',
    'down_payment_pct' => '30',
    'max_bookings_per_day' => '4',
    'min_lead_days' => '3',
    'cancel_cutoff_days' => '3',
]);
$g->get('index.php');
test('saved business contacts immediately appear in the public footer', $g->has('0917 888 9999') && $g->has('class="footer-contact"'));
$admin->post('admin/settings.php', [
    'business_phone' => '', 'business_email' => '', 'business_address' => '', 'business_facebook' => '', 'payment_details' => '',
    'delivery_fee' => '1000.00', 'down_payment_pct' => '30', 'max_bookings_per_day' => '4', 'min_lead_days' => '3', 'cancel_cutoff_days' => '3',
]);

// 9. Self-service password reset + session_version invalidation.
$mariaSession = new Browser($base);
$mariaSession->login('maria@example.com', 'reset99');
$mariaSession->get('account.php');
test('setup: Maria has an active session before password reset', $mariaSession->status === 200);

$fp = new Browser($base);
$fp->post('forgot-password.php', ['email' => 'maria@example.com']);
test('forgot password shows neutral confirmation and writes reset link to dev mail log',
    $fp->status === 200 && $fp->has('reset link has been sent') && is_file($mailLogPath));
$logNow = is_file($mailLogPath) ? (string) file_get_contents($mailLogPath) : '';
preg_match_all('/reset-password\.php\?token=([a-f0-9]{64})/', $logNow, $tokMatches);
$resetTok = end($tokMatches[1]) ?: '';
test('reset token extracted from mail log is 64 hex chars', strlen($resetTok) === 64);

$fp->get('reset-password.php?token=' . $resetTok);
test('valid reset link opens the new-password form', $fp->status === 200 && $fp->has('id="resetForm"'));
$fp->post('reset-password.php', ['token' => $resetTok, 'new_password' => 'brandnew99', 'confirm_password' => 'brandnew99']);
test('resetting password redirects to login', $fp->status === 302 && str_contains($fp->location, 'login.php'));
$fp->get('reset-password.php?token=' . $resetTok);
test('used reset token cannot be reused', $fp->has('invalid or has expired'));
$mariaSession->get('account.php');
test('password reset immediately signs out old active sessions', $mariaSession->status === 302 && str_contains($mariaSession->location, 'login.php'));
$mariaNew = new Browser($base);
$mariaNew->login('maria@example.com', 'brandnew99');
test('new password works on login', str_contains($mariaNew->location, 'account.php'));

// 10. Event packages: admin CRUD, live totals, booking quick-start & ?package= prefill.
$admin->get('admin/packages.php');
test('admin packages page loads demo packages cleanly',
    $admin->status === 200 && !$admin->phpErrors() && $admin->has('Birthday Essentials') && $admin->has('Garden Wedding'));
$admin->post('admin/packages.php', [
    'action' => 'save', 'id' => 0, 'name' => 'Intimate Reunion', 'event_type' => 'Reunion',
    'guest_count' => 30, 'sort_order' => 4, 'description' => 'Cozy 30-guest family gathering.',
    'items' => [1 => 30, 3 => 3], 'services' => [1],
]);
$newPkgId = (int) q("SELECT id FROM packages WHERE slug = 'intimate-reunion'");
test('admin creates an event package with items and services',
    $newPkgId > 0
    && (int) q("SELECT COUNT(*) FROM package_items WHERE package_id = ?", "i", [$newPkgId]) === 2
    && (int) q("SELECT COUNT(*) FROM package_services WHERE package_id = ?", "i", [$newPkgId]) === 1);
$juan->get('book.php');
test('book.php shows Quick-start packages including the new package',
    $juan->status === 200 && !$juan->phpErrors() && $juan->has('id="packagesPanel"') && $juan->has('Intimate Reunion'));
$juan->get('book.php?package=intimate-reunion');
test('book.php?package= pre-fills event type, guest count, items and services',
    $juan->status === 200 && $juan->has('Started with &quot;Intimate Reunion&quot;')
    && $juan->has('<option selected>Reunion</option>') && $juan->has('value="30"'));
$admin->post('admin/packages.php', ['action' => 'toggle', 'id' => $newPkgId]);
$juan->get('book.php');
test('hiding a package removes it from the customer booking page',
    (int) q("SELECT is_active FROM packages WHERE id = ?", "i", [$newPkgId]) === 0 && !$juan->has('Intimate Reunion'));
$admin->post('admin/packages.php', ['action' => 'delete', 'id' => $newPkgId]);
test('deleting a package removes it and cascades child rows',
    (int) q("SELECT COUNT(*) FROM packages WHERE id = ?", "i", [$newPkgId]) === 0
    && (int) q("SELECT COUNT(*) FROM package_items WHERE package_id = ?", "i", [$newPkgId]) === 0);

// 11. System check green with all 20 tables & 5 indexes.
$admin->get('admin/system.php');
test('system check: 20 of 20 tables and 0 problems', $admin->has('20 of 20 tables present') && $admin->has('5 of 5 performance indexes') && $admin->has('>0 problems<'));

// ==========================================================================
section('QA round 1: the group\'s testing notes (Claude)');

// QA 1. Contact page: no past event dates, no letters in the phone number.
$inquiryCount = fn () => (int) q("SELECT COUNT(*) FROM inquiries");
$contact = ['contact_submit' => 1, 'name' => 'QA Tester', 'email' => 'qa.tester@example.com', 'message' => 'QA round 1 test message'];
$before = $inquiryCount();
$g->get('contact.php');
test('contact: event date field starts at today (min) and phone has a numbers-only pattern',
    $g->has('min="' . today() . '"') && $g->has('inputmode="tel"') && $g->has('pattern="' . PHONE_PATTERN . '"'));
$g->post('contact.php', $contact + ['phone' => 'fvsefvsoeifjsvieve', 'eventDate' => day(20)]);
test('contact: a phone number with letters is refused', $g->has('numbers only') && $inquiryCount() === $before);
$g->post('contact.php', $contact + ['phone' => '0917 123 4567', 'eventDate' => date('Y-m-d', strtotime('-3 days'))]);
test('contact: an event date that has passed is refused', $g->has('already passed') && $inquiryCount() === $before);
$g->post('contact.php', $contact + ['phone' => '+63 917 123 4567', 'eventDate' => today()]);
test('contact: a real phone number and today\'s date are accepted', $inquiryCount() === $before + 1);
test('valid_phone(): accepts PH formats, refuses letters and too few digits',
    valid_phone('0917 123 4567') && valid_phone('(02) 8123-4567') && valid_phone('+63 917 123 4567')
    && !valid_phone('fvsefvsoeifjsvieve') && !valid_phone('0917abc4567') && !valid_phone('12345') && !valid_phone('++63 917 123'));

// QA 2. "Replied" inquiries: the admin writes the reply; the customer reads it.
$juanInq = (int) q("SELECT id FROM inquiries WHERE user_id = 2 ORDER BY id LIMIT 1");
$guestInq = (int) q("SELECT id FROM inquiries WHERE user_id IS NULL AND email = 'ana.reyes@example.com' LIMIT 1");
$admin->get('admin/inquiries.php');
test('inquiries: each open inquiry has a "Write a reply" form', $admin->has('name="reply"') && $admin->has('Write a reply'));
$replyBefore = q("SELECT reply FROM inquiries WHERE id = ?", "i", [$juanInq]);
$admin->post('admin/inquiries.php', ['action' => 'reply', 'id' => $juanInq, 'reply' => '   '])->follow();
test('inquiries: an empty reply is refused (nothing changes)',
    $admin->has('Write a reply first') && q("SELECT reply FROM inquiries WHERE id = ?", "i", [$juanInq]) === $replyBefore);
$replyText = 'QA reply: yes, 20 more chairs are free that day.';
$admin->post('admin/inquiries.php', ['action' => 'reply', 'id' => $juanInq, 'reply' => $replyText]);
$saved = db_one($conn, "SELECT reply, status, replied_by, replied_at FROM inquiries WHERE id = ?", "i", [$juanInq]);
test('inquiries: reply saved, marked replied, who and when recorded',
    $saved && $saved['reply'] === $replyText && $saved['status'] === 'replied' && (int) $saved['replied_by'] === 1 && $saved['replied_at']);
$juan->get('account.php');
test('customer sees the reply under My account > Your messages', $juan->has('Reply from us') && $juan->has($replyText));
test('the reply is emailed to the customer (local mail log)',
    is_file($mailLogPath) && str_contains((string) file_get_contents($mailLogPath), $replyText));
$admin->post('admin/inquiries.php', ['action' => 'reply', 'id' => $guestInq, 'reply' => 'QA reply to a guest']);
test('inquiries: a guest (no account) can be replied to by email', q("SELECT status FROM inquiries WHERE id = ?", "i", [$guestInq]) === 'replied');
$g->post('contact.php', ['email' => 'juan@example.com', 'phone' => '0917 123 4567', 'eventDate' => day(25), 'message' => 'Sent before logging in (QA)'] + $contact);
db_exec($conn, "UPDATE inquiries SET user_id = NULL WHERE inquiry = 'Sent before logging in (QA)'");
$juan->get('account.php');
test('My account also lists messages sent from Contact before logging in (same email)', $juan->has('Sent before logging in (QA)'));
$juan->post('admin/inquiries.php', ['action' => 'reply', 'id' => $juanInq, 'reply' => 'hijack']);
test('a customer cannot post replies', $juan->status === 403 && q("SELECT reply FROM inquiries WHERE id = ?", "i", [$juanInq]) === $replyText);

// QA 3. Where to confirm / complete a booking.
$pendingRow = db_one($conn, "SELECT id, reference FROM bookings WHERE status = 'pending' ORDER BY id LIMIT 1");
$futureConfirmed = db_one($conn, "SELECT id, event_date FROM bookings WHERE status = 'confirmed' AND event_date > CURDATE() ORDER BY id LIMIT 1");
$admin->get('admin/bookings.php');
test('bookings list: a "Next step" column, "Review & confirm" for pending bookings',
    $admin->has('<th>Next step</th>') && $admin->has('booking.php?id=' . (int) $pendingRow['id'] . '#status">Review &amp; confirm'));
$admin->get('admin/booking.php?id=' . (int) $pendingRow['id']);
test('booking page: "Next step" explains what to do, next to the Confirm button',
    $admin->has('Next step') && $admin->has('waiting for you') && $admin->has('value="confirmed"'));
if ($futureConfirmed) {
    $admin->get('admin/booking.php?id=' . (int) $futureConfirmed['id']);
    test('confirmed, event still ahead: says from which date it can be marked completed',
        $admin->has('on or after the event date') && $admin->has('id="status-wait"') && $admin->has('aria-describedby="status-wait"'));
}

// QA 4. Several payment proofs: all listed, each reviewed on its own, any order.
// Earlier sections change Maria's password and lock her out on purpose, so
// give her a known password and a clean slate first.
db_exec($conn, "UPDATE users SET password = ?, is_active = 1 WHERE id = 3", "s", [password_hash('qa-maria-1', PASSWORD_DEFAULT)]);
db_exec($conn, "DELETE FROM login_attempts WHERE email = 'maria@example.com'");
$mariaB = new Browser($base);
$mariaB->login('maria@example.com', 'qa-maria-1');
test('setup: Maria can log in', str_contains($mariaB->location, 'account.php'));
$mb = null;
foreach (db_all($conn, "SELECT id, reference FROM bookings WHERE user_id = 3 AND status IN ('pending','confirmed') ORDER BY id") as $row) {
    if ($balanceOf((int) $row['id']) >= 3000) { $mb = $row; break; }
}
test('setup: Maria has a booking with a balance', $mb !== null);
$waitingFor = fn (int $bid) => (int) q("SELECT COUNT(*) FROM payment_proofs WHERE booking_id = ? AND status = 'pending'", "i", [$bid]);
for ($i = $waitingFor((int) $mb['id']); $i < MAX_PENDING_PROOFS; $i++) {
    $mariaB->post('booking.php?ref=' . urlencode($mb['reference']), [
        'action' => 'proof', 'amount' => '500', 'method' => 'gcash', 'paid_on' => today(),
        'reference_no' => 'QA-' . $i, 'proof_note' => "QA proof $i",
    ], ['screenshot' => [$png, 'image/png', "qa-$i.png"]]);
}
$admin->get('admin/booking.php?id=' . (int) $mb['id']);
test('admin sees every waiting proof (' . MAX_PENDING_PROOFS . '), each with its own Accept / Reject',
    $waitingFor((int) $mb['id']) === MAX_PENDING_PROOFS
    && substr_count($admin->body, 'value="proof_accept"') === MAX_PENDING_PROOFS
    && substr_count($admin->body, 'value="proof_reject"') === MAX_PENDING_PROOFS
    && $admin->has('check them in any order'));
$newest = (int) q("SELECT MAX(id) FROM payment_proofs WHERE booking_id = ? AND status = 'pending'", "i", [(int) $mb['id']]);
$admin->post('admin/booking.php?id=' . (int) $mb['id'], ['action' => 'proof_accept', 'proof_id' => $newest, 'amount' => '500', 'review_note' => '']);
test('the newest proof can be accepted first; the others stay waiting',
    q("SELECT status FROM payment_proofs WHERE id = ?", "i", [$newest]) === 'accepted' && $waitingFor((int) $mb['id']) === MAX_PENDING_PROOFS - 1);
$admin->get('admin/index.php');
test('dashboard links each waiting proof straight to it', $admin->has('#proof-'));

// QA 5. "Booking for": type a name or email instead of scrolling a long list.
$admin->get('book.php');
test('Book (admin): searchable "Booking for" box with the customers as suggestions',
    $admin->has('list="customerList"') && $admin->has('<datalist id="customerList">') && $admin->has('Maria Santos &lt;maria@example.com&gt;'));
$adminBooking = fn (string $lookup, int $n) => $admin->post('book.php', array_merge($form, ['customer_lookup' => $lookup, 'event_type' => 'Reunion', 'event_date' => first_non_sunday($n), 'items' => [1 => 5]]));
$countFor = fn (int $uid) => (int) q("SELECT COUNT(*) FROM bookings WHERE user_id = ?", "i", [$uid]);
$m0 = $countFor(3);
$adminBooking('Maria Santos <maria@example.com>', 50);
test('picked from the suggestions ("Name <email>"): booked for that customer', $countFor(3) === $m0 + 1);
$adminBooking('maria@example.com', 52);
test('typing just the email works', $countFor(3) === $m0 + 2);
$adminBooking('Maria Santos', 54);
test('typing the full name works (when only one customer has it)', $countFor(3) === $m0 + 3);
$a0 = $countFor(1);
$adminBooking('Nobody Here', 56);
test('an unknown name is refused with a clear message, nothing booked', $admin->has('No customer account matches') && $countFor(1) === $a0 && $countFor(3) === $m0 + 3);
$admin->get('book.php?customer=3');
test('book.php?customer=ID starts with that customer filled in',
    (bool) preg_match('/id="customer_lookup"[^>]*value="Maria Santos &lt;maria@example.com&gt;"/', $admin->body));

// QA 6. Blocking a date that already has a booking.
$busy = db_one($conn, "SELECT id, reference, event_date FROM bookings WHERE status IN ('pending','confirmed') AND event_date > CURDATE() AND event_date NOT IN (SELECT blocked_date FROM blocked_dates) ORDER BY event_date LIMIT 1");
$admin->get('admin/calendar.php?day=' . $busy['event_date']);
test('day plan: "Block this date" warns first when bookings are on that day', $admin->has('data-confirm="Block ') && $admin->has('stay scheduled'));
$admin->post('admin/calendar.php', ['action' => 'block', 'date' => $busy['event_date'], 'reason' => 'QA emergency']);
test('after blocking, the admin is taken to that day\'s plan', str_contains($admin->location, 'day=' . $busy['event_date']));
$admin->follow();
test('day plan lists the bookings that are still scheduled and what to do',
    $admin->has('This date is blocked, but') && $admin->has($busy['reference']) && $admin->has('move it to another date'));
$admin->get('admin/booking.php?id=' . (int) $busy['id']);
test('the booking page warns that its date is now blocked', $admin->has('is blocked</strong> (QA emergency)'));
test('the booking itself is unchanged (still active)', in_array(q("SELECT status FROM bookings WHERE id = ?", "i", [(int) $busy['id']]), ['pending', 'confirmed'], true));
$admin->post('admin/calendar.php', ['action' => 'unblock', 'date' => $busy['event_date']]);

// QA 7. Guest count: what's typed is what's saved; edits say what changed.
$juan->get('book.php');
test('guests box is digits-only text (inputmode numeric), not a number spinner',
    (bool) preg_match('/<input type="text" id="guest_count"[^>]*inputmode="numeric"/', $juan->body) && $juan->has('id="summaryGuests"'));
$gd = first_non_sunday(60);
$juan->post('book.php', array_merge($form, ['guest_count' => '100', 'event_date' => $gd, 'items' => [1 => 10]]));
$gb = db_one($conn, "SELECT id, reference, guest_count FROM bookings WHERE user_id = 2 AND event_date = ? ORDER BY id DESC LIMIT 1", "s", [$gd]);
test('100 guests typed = 100 guests saved', $gb && (int) $gb['guest_count'] === 100);
$juan->post('book.php?edit=' . $gb['reference'], array_merge($form, ['guest_count' => '100', 'event_date' => $gd, 'items' => [1 => 10]]));
test('saving an edit without changes keeps 100, and the timeline doesn\'t claim a guest change',
    (int) q("SELECT guest_count FROM bookings WHERE id = ?", "i", [(int) $gb['id']]) === 100
    && !str_contains((string) q("SELECT note FROM booking_logs WHERE booking_id = ? ORDER BY id DESC LIMIT 1", "i", [(int) $gb['id']]), 'guests'));
$juan->post('book.php?edit=' . $gb['reference'], array_merge($form, ['guest_count' => '120', 'event_date' => $gd, 'items' => [1 => 10]]));
test('changing guests is saved and the timeline says "guests 100 → 120"',
    (int) q("SELECT guest_count FROM bookings WHERE id = ?", "i", [(int) $gb['id']]) === 120
    && str_contains((string) q("SELECT note FROM booking_logs WHERE booking_id = ? ORDER BY id DESC LIMIT 1", "i", [(int) $gb['id']]), 'guests 100 → 120'));
$juan->post('book.php?edit=' . $gb['reference'], array_merge($form, ['guest_count' => '100abc', 'event_date' => $gd, 'items' => [1 => 10]]));
test('"100abc" is refused, not quietly saved as 100',
    $juan->has('number of guests') && (int) q("SELECT guest_count FROM bookings WHERE id = ?", "i", [(int) $gb['id']]) === 120);

// ==========================================================================
section('QA round 2: admin date checks (Manzon, Dec 10)');

$qb = db_one($conn, "SELECT id, event_date FROM bookings WHERE status IN ('pending','confirmed') AND event_date >= ? ORDER BY event_date DESC LIMIT 1", "s", [date('Y-m-d', strtotime('+7 days'))]);
$qbId = (int) ($qb['id'] ?? 0);
$qbSched = ['action' => 'schedule', 'setup_time' => '08:00', 'event_start' => '14:00', 'event_end' => '22:00', 'venue_address' => 'QA Villa', 'guest_count' => 80];
foreach (['today' => 0, 'tomorrow' => 1, 'today + 2' => 2] as $label => $days) {
    $admin->post("admin/booking.php?id=$qbId", $qbSched + ['event_date' => date('Y-m-d', strtotime("+$days days"))])->follow();
    test("BUG-006: admin can't move a booking to $label (3-day notice)",
        $admin->has('days&#039; notice') || $admin->has("days' notice"));
}
test('BUG-006: the refused move leaves the event date unchanged',
    $qbId > 0 && q("SELECT event_date FROM bookings WHERE id = ?", "i", [$qbId]) === $qb['event_date']);
$admin->post("admin/booking.php?id=$qbId", $qbSched + ['event_date' => $qb['event_date']])->follow();
test('BUG-006: editing venue/times without changing the date still works',
    q("SELECT venue_address FROM bookings WHERE id = ?", "i", [$qbId]) === 'QA Villa');

$paidBefore = (int) q("SELECT COUNT(*) FROM payments WHERE booking_id = ?", "i", [$qbId]);
$admin->post("admin/booking.php?id=$qbId", ['action' => 'payment', 'amount' => 1, 'method' => 'cash', 'paid_at' => date('Y-m-d', strtotime('+200 days'))])->follow();
test('BUG-007: a payment dated in the future is refused', $admin->has('The payment date must be between'));
$admin->post("admin/booking.php?id=$qbId", ['action' => 'payment', 'amount' => 1, 'method' => 'cash', 'paid_at' => '2000-01-01'])->follow();
test('BUG-007: a payment dated before the booking was made is refused', $admin->has('The payment date must be between'));
test('BUG-007: no payment was saved by the refused attempts',
    (int) q("SELECT COUNT(*) FROM payments WHERE booking_id = ?", "i", [$qbId]) === $paidBefore);
$admin->get("admin/booking.php?id=$qbId");
test('BUG-007: the payment date picker stops at today', $admin->has('max="' . date('Y-m-d') . '"'));

section('QA round 3: live regression fixes (Manzon, Dec 11)');

// Login lock-out is per account: 5 wrong passwords on one account must not
// lock a different account used from the same computer.
$lk = new Browser($base);
for ($i = 0; $i < LOGIN_MAX_ATTEMPTS; $i++) {
    $lk->login('maria@example.com', 'wrong-password');
}
$lk->login('maria@example.com', 'customer123');
test('lock-out: 5 wrong passwords lock that account', $lk->has('Too many failed attempts'));
$lk->login('juan@example.com', 'customer123');
test('lock-out: another account on the same computer can still log in', str_contains($lk->location, 'account.php'));
db_exec($conn, "DELETE FROM login_attempts WHERE email = 'maria@example.com'");

// Contact form: Post → redirect → Get, so F5 on the thank-you page can't
// send the inquiry twice.
$cf = new Browser($base);
$cfMsg = 'QA round 3 single send';
$cf->post('contact.php', ['contact_submit' => 1, 'name' => 'QA', 'email' => 'qa3@example.com', 'eventDate' => day(30), 'message' => $cfMsg]);
test('contact: a successful send redirects (no form to resubmit)', $cf->status === 302 && str_contains($cf->location, 'contact.php'));
$cf->follow();
test('contact: thank-you message shows after the redirect', $cf->has('your message has been sent'));
$cf->get('contact.php');
test('contact: reloading the page sends nothing again and hides the thank-you',
    !$cf->has('your message has been sent') && (int) q("SELECT COUNT(*) FROM inquiries WHERE inquiry = ?", "s", [$cfMsg]) === 1);

// Edge's own password-reveal eye is hidden so only ours shows.
test('Edge built-in password eye is hidden in the stylesheet', str_contains((string) file_get_contents(__DIR__ . '/../assets/css/style.css'), 'input::-ms-reveal'));

// Restore local dev mail.log to its pre-test state.
if ($mailLogExisted) {
    file_put_contents($mailLogPath, $mailLogBefore);
} else {
    @unlink($mailLogPath);
}

// ==========================================================================
$restored = restore_database($conn, $backupFile);
@unlink($png);
@unlink($fake);
foreach (array_diff(glob(__DIR__ . '/../' . UPLOAD_DIR . '*') ?: [], $uploadsBefore) as $f) {
    @unlink($f); // photos uploaded by this test run
}
foreach (array_diff(glob(__DIR__ . '/../' . PROOF_DIR . '*') ?: [], $proofsBefore ?? []) as $f) {
    @unlink($f); // payment screenshots sent by this test run
}

$total = $passed + count($failed);
echo "\n" . ($failed ? "\033[31m" : "\033[32m") . "$passed of $total passed\033[0m\n";
if ($failed) {
    echo "Failed:\n  - " . implode("\n  - ", $failed) . "\n";
}
echo $restored
    ? "Your data was restored exactly as it was before the tests (backup kept in tests/backups/).\n"
    : "\033[31mRestoring your data FAILED.\033[0m Import tests/backups/" . basename($backupFile) . " in phpMyAdmin to get it back.\n";
exit($failed || !$restored ? 1 : 0);
