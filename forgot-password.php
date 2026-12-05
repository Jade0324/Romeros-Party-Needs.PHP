<?php
// ==========================================================================
// Self-service password reset request.
// Always displays the same neutral confirmation so attackers can't probe
// which email addresses are registered. Only the SHA-256 hash of the token
// is stored in `password_resets` (expires after RESET_TOKEN_MINUTES).
// ==========================================================================
require_once 'includes/db.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'account.php');
}

$submitted = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(post_str('email'));

    if (honeypot_tripped()) {
        $submitted = true;
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $submitted = true;
        $user = db_one($conn, "SELECT id, full_name, email, is_active FROM users WHERE email = ?", "s", [$email]);

        if ($user && (int) $user['is_active']) {
            // Housekeeping: remove expired or old used tokens.
            db_exec($conn, "DELETE FROM password_resets WHERE expires_at < ?", "s", [date('Y-m-d H:i:s', time() - 86400)]);

            // Limit to 3 reset emails per account in 15 minutes.
            $recent = (int) db_value(
                $conn,
                "SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at >= ?",
                "is",
                [(int) $user['id'], date('Y-m-d H:i:s', time() - 900)]
            );
            if ($recent < 3) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + RESET_TOKEN_MINUTES * 60);

                db_exec(
                    $conn,
                    "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)",
                    "iss",
                    [(int) $user['id'], $tokenHash, $expiresAt]
                );

                $link = absolute_url('reset-password.php?token=' . urlencode($rawToken));
                $body = "Hi {$user['full_name']},\n\n"
                    . "We received a request to reset your password for " . BUSINESS_NAME . ".\n"
                    . "Open the link below within " . RESET_TOKEN_MINUTES . " minutes to choose a new password:\n\n"
                    . "$link\n\n"
                    . "If you didn't request this, you can safely ignore this email.\n\n"
                    . "— " . BUSINESS_NAME . "\n";
                send_app_mail($user['email'], 'Reset your password — ' . BUSINESS_NAME, $body);
            }
        }
    }
}

$pageTitle = "Forgot Password | " . BUSINESS_NAME;
$activePage = "login";
require_once 'includes/header.php';
?>

<header class="page-header page-header--plain">
  <div class="container page-header-content">
    <h1 class="page-title">Reset your password</h1>
    <p class="page-sub">Enter the email on your account and we'll send you a one-time reset link.</p>
  </div>
</header>

<section class="contact-section container">
  <?php if ($submitted): ?>
    <p class="form-success is-visible">
      If an active account exists for that email, a password reset link has been sent. Please check your inbox (and spam folder).
    </p>
  <?php elseif ($error !== ''): ?>
    <p class="form-alert form-alert--error"><?php echo e($error); ?></p>
  <?php endif; ?>

  <form id="forgotForm" class="js-validate" method="POST" action="forgot-password.php" novalidate>
    <?php echo csrf_field(); ?>
    <?php echo honeypot_field(); ?>

    <div class="form-row">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required autocomplete="email" value="<?php echo $submitted ? '' : old('email'); ?>" />
      <span class="field-error" data-for="email">Please enter a valid email address.</span>
    </div>

    <button type="submit" class="btn-primary">Send reset link</button>
  </form>

  <p class="form-note">
    Remembered it? <a href="login.php">Back to log in</a>.
  </p>
</section>

<?php require_once 'includes/footer.php'; ?>
