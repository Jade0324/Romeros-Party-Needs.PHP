<?php
// ==========================================================================
// Apply one migration file to the LOCAL database, safely.
//
//   C:\xampp\php\php.exe tests\apply-migration.php db_setup\migrations\005_example.sql
//
// 1. Waits (up to 2 minutes) for the database lock that the test runner and
//    screenshot scripts use, so the migration can't land while they have the
//    demo data loaded (their restore would undo it).
// 2. Backs up the whole database to tests/backups/before-migration-<time>.sql.
// 3. Runs the migration and reports any SQL error.
// For the live site, import the migration in phpMyAdmin instead
// (docs/DEPLOYMENT.md).
// ==========================================================================

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
$migration = $argv[1] ?? '';
if ($migration === '' || !is_file($migration) || !str_ends_with(strtolower($migration), '.sql')) {
    echo "Usage: php tests/apply-migration.php db_setup/migrations/005_name.sql\n";
    exit(1);
}

$_SERVER['SCRIPT_NAME'] = '/tests/apply-migration.php';
require __DIR__ . '/../includes/db.php';

echo "Waiting for the database lock (a test run may be in progress)...\n";
if ((int) db_value($conn, "SELECT GET_LOCK('romeros_party_db_test_run', 120)") !== 1) {
    echo "The database stayed busy for 2 minutes. Nothing was changed; try again later.\n";
    exit(2);
}

// Back up first (same command as tests/run-tests.php).
$dump = 'mysqldump';
foreach ([dirname(PHP_BINARY) . '/../mysql/bin/mysqldump.exe', 'C:/xampp/mysql/bin/mysqldump.exe', '/opt/lampp/bin/mysqldump'] as $c) {
    if (is_file($c)) { $dump = $c; break; }
}
$dir = __DIR__ . '/backups';
if (!is_dir($dir)) mkdir($dir, 0755, true);
$backup = $dir . '/before-migration-' . date('Y-m-d_His') . '.sql';
$cmd = escapeshellarg($dump)
    . ' --protocol=TCP --host=' . escapeshellarg($db_host) . ' --port=' . (int) $db_port
    . ' --user=' . escapeshellarg($db_user) . ($db_pass !== '' ? ' --password=' . escapeshellarg($db_pass) : '')
    . ' --single-transaction --routines --default-character-set=utf8mb4'
    . ' --result-file=' . escapeshellarg($backup) . ' ' . escapeshellarg($db_name) . ' 2>&1';
exec($cmd, $output, $code);
if ($code !== 0 || !str_contains((string) @file_get_contents($backup), 'Dump completed')) {
    @unlink($backup);
    echo "Backup failed, so the migration was NOT applied.\n" . implode("\n", $output) . "\n";
    exit(1);
}
echo "Backed up to tests/backups/" . basename($backup) . "\n";

// Run every statement in the file.
try {
    $ok = mysqli_multi_query($conn, file_get_contents($migration));
    do {
        if ($r = mysqli_store_result($conn)) mysqli_free_result($r);
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));
    $error = $ok && mysqli_errno($conn) === 0 ? '' : mysqli_error($conn);
} catch (mysqli_sql_exception $ex) {
    $error = $ex->getMessage();
}
if ($error !== '') {
    echo "SQL error: $error\n"
        . "(\"already exists\" / \"Duplicate\" means it was applied before.) The backup above has the data from before.\n";
    exit(1);
}
echo "Applied " . basename($migration) . ".\n";
