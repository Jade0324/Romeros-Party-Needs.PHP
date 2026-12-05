<?php
// ==========================================================================
// Complete a password reset from a one-time emailed link (?token=...).
// Marks the token used, updates the password hash, bumps session_version
// (signing out any old sessions), and clears login throttling for the email.
// ==========================================================================
require_once 'includes/db.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'account.php');
}

$rawToken = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('token') : trim($_GET['token'] ?? '');
$tokenHash = preg_match('/^[a-f0-9]{64}$/', $rawToken) ? hash('sha256', $rawToken) : '';

$reset = $tokenHash !== ''
    ? db_one(
        $conn,
        "SELECT r.id, r.user_id, r.expires_at, r.used_at, u.email, u.full_name, u.is_active
         FROM password_resets r JOIN users u ON u.id = r.user_id
         WHERE r.token_hash = ?",
        "s",
        [$tokenHash]
    )
    : null;

$validToken = $reset
    && (int) $reset['is_active'] === 1
    && $reset['used_at'] === null
    && $reset['expires_at'] >= date('Y-m-d H:i:s');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $new = post_raw('new_password');
    $confirm = post_raw('confirm_password');

    if (!$validToken) {
        $error = 'This reset link is invalid or has expired. Please request a new one.';
    } elseif (strlen($new) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = "Passwords don't match.";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $locked = db_one(
                $conn,
                "SELECT id, user_id, expires_at, used_at FROM password_resets WHERE id = ? FOR UPDATE",
                "i",
                [(int) $reset['id']]
            );
            $now = date('Y-m-d H:i:s');
            if (!$locked || $locked['used_at'] !== null || $locked['expires_at'] < $now) {
                mysqli_rollback($conn);
                $validToken = false;
                $error = 'This reset link is invalid or has already been used.';
            } else {
                db_exec($conn, "UPDATE password_resets SET used_at = ? WHERE id = ?", "si", [$now, (int) $locked['id']]);
                db_exec($conn, "DELETE FROM password_resets WHERE user_id = ? AND id <> ? AND used_at IS NULL", "ii", [(int) $locked['user_id'], (int) $locked['id']]);
                db_exec(
                    $conn,
                    "UPDATE users SET password = ?, session_version = session_version + 1 WHERE id = ?",
                    "si",
                    [password_hash($new, PASSWORD_DEFAULT), (int) $locked['user_id']]
                );
                db_exec($conn, "DELETE FROM login_attempts WHERE email = ?", "s", [$reset['email']]);
                mysqli_commit($conn);

                flash('success', 'Your password has been reset. You can now log in with your new password.');
                redirect('login.php');
            }
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            error_log('Password reset failed: ' . $ex->getMessage());
            $error = 'Could not reset your password. Please try again.';
        }
    }
}

$pageTitle = "Choose a New Password | " . BUSINESS_NAME;
$activePage = "login";
require_once 'includes/header.php';
?>

<header class="page-header page-header--plain">
  <div class="container page-header-content">
    <h1 class="page-title">Choose a new password</h1>
    <p class="page-sub">Set a new password for your <?php echo e(BUSINESS_NAME); ?> account.</p>
  </div>
</header>

<section class="contact-section container">
  <?php if (!$validToken): ?>
    <p class="form-alert form-alert--error">
      <?php echo e($error ?: 'This password reset link is invalid or has expired.'); ?>
    </p>
    <p class="form-note"><a href="forgot-password.php">Request a new reset link</a> or <a href="login.php">log in</a>.</p>
  <?php else: ?>
    <?php if ($error !== ''): ?>
      <p class="form-alert form-alert--error"><?php echo e($error); ?></p>
    <?php endif; ?>

    <form id="resetForm" class="js-validate" method="POST" action="reset-password.php" novalidate>
      <?php echo csrf_field(); ?>
      <input type="hidden" name="token" value="<?php echo e($rawToken); ?>" />

      <div class="form-row">
        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="new_password" required minlength="6" autocomplete="new-password" />
        <span class="field-error" data-for="new_password">Password must be at least 6 characters.</span>
      </div>

      <div class="form-row">
        <label for="confirm_password">Confirm new password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="6" data-match="#new_password" autocomplete="new-password" />
        <span class="field-error" data-for="confirm_password">Passwords must match.</span>
      </div>

      <button type="submit" class="btn-primary">Update password</button>
    </form>
  <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
