<?php
// ==========================================================================
// Lightweight outgoing email helper.
//  - On a live server with $mail_enabled = true in db.local.php, sends via
//    PHP's mail() with UTF-8 headers.
//  - Locally (MAIL_ENABLED === false, APP_ENV !== 'production'), appends the
//    message to private-uploads/mail.log (git-ignored and blocked by .htaccess)
//    so password-reset links and notifications can be inspected and tested
//    without needing an SMTP server.
// Never throws — email delivery failures must never block a booking or payment.
// ==========================================================================

/** Build an absolute link to a page on this site (used inside emails). */
function absolute_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Strip any stray header-injection characters from Host.
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host) ?: 'localhost';
    return $scheme . '://' . $host . url($path);
}

/** Send one plain-text email. Returns true if sent or logged cleanly. */
function send_app_mail(string $to, string $subject, string $body): bool
{
    $to = trim(str_replace(["\r", "\n"], '', $to));
    $subject = trim(str_replace(["\r", "\n"], ' ', $subject));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $from = (defined('MAIL_FROM') && MAIL_FROM !== '') ? MAIL_FROM : 'no-reply@romerospartyneeds.com';
    $from = trim(str_replace(["\r", "\n"], '', $from));

    if (defined('MAIL_ENABLED') && MAIL_ENABLED) {
        $headers = "From: " . BUSINESS_NAME . " <$from>\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";
        if (defined('BUSINESS_EMAIL') && BUSINESS_EMAIL !== '' && filter_var(BUSINESS_EMAIL, FILTER_VALIDATE_EMAIL)) {
            $headers .= "Reply-To: " . BUSINESS_EMAIL . "\r\n";
        }
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $ok = @mail($to, $encodedSubject, $body, $headers);
        if (!$ok) {
            error_log("send_app_mail failed for $to ($subject)");
        }
        return $ok;
    }

    // Local development: log the message so resets & notifications are testable.
    if (defined('APP_ENV') && APP_ENV !== 'production' && defined('MAIL_LOG_FILE')) {
        $logPath = __DIR__ . '/../' . MAIL_LOG_FILE;
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $entry = str_repeat('=', 64) . "\n"
            . 'Date: ' . date('Y-m-d H:i:s') . "\n"
            . 'To: ' . $to . "\n"
            . 'From: ' . $from . "\n"
            . 'Subject: ' . $subject . "\n"
            . str_repeat('-', 64) . "\n"
            . trim($body) . "\n\n";
        return @file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    return false;
}
