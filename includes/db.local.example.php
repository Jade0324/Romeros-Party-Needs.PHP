<?php
// ==========================================================================
// Copy this file to db.local.php (same folder) and change only what's
// different on YOUR computer or server. db.local.php is git-ignored, so it
// never overwrites a groupmate's settings or ends up on GitHub.
// ==========================================================================

// ---- Example 1: your XAMPP MySQL runs on the default port -----------------
$db_port = 3306;

// ---- Example 2: live hosting ------------------------------------------------
// Your hosting control panel shows these under "MySQL Databases".
// Uncomment and fill in:
//
// $db_host = "sql123.yourhost.com";
// $db_user = "if0_12345678";
// $db_pass = "your-database-password";
// $db_name = "if0_12345678_romeros";
// $db_port = 3306;
// $app_env = "production";   // hide PHP errors from visitors

// ---- Optional: outgoing emails on a live server -----------------------------
// When false (default), emails are written to private-uploads/mail.log in
// development so you can test password resets and alerts locally.
// $mail_enabled = true;
// $mail_from = "bookings@your-domain.com";
