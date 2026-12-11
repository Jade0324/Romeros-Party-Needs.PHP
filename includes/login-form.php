<?php
// Expects $conn (from db.php) to already exist before this is included.
/** @var mysqli $conn  Tells the code editor where $conn comes from. */

if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$loginSubmitted = false;
$loginError = "";

/**
 * Has this email had too many wrong passwords recently? The lock is per
 * account, so 5 wrong tries on one account don't lock other accounts used
 * on the same computer (QA Dec 11). A much higher per-IP limit still stops
 * one machine from guessing across many accounts.
 */
function login_is_locked(mysqli $conn, string $email, string $ip): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60);
    $row = db_one(
        $conn,
        "SELECT SUM(email = ?) AS by_email, SUM(ip_address = ?) AS by_ip
           FROM login_attempts WHERE (email = ? OR ip_address = ?) AND attempted_at >= ?",
        "sssss",
        [$email, $ip, $email, $ip, $since]
    );
    return (int) ($row['by_email'] ?? 0) >= LOGIN_MAX_ATTEMPTS
        || (int) ($row['by_ip'] ?? 0) >= LOGIN_MAX_ATTEMPTS * 4;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    require_csrf();
    $loginSubmitted = true;

    $email = strtolower(post_str('email'));
    $password = post_raw('password');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if ($email === '' || $password === '') {
        $loginError = "Please enter both your email and password.";
    } elseif (login_is_locked($conn, $email, $ip)) {
        // Slows down anyone trying to guess passwords.
        $loginError = "Too many failed attempts. Please wait " . LOGIN_LOCK_MINUTES . " minutes and try again.";
    } else {
        try {
            $user = db_one($conn, "SELECT id, full_name, email, password, role, is_active, session_version FROM users WHERE email = ?", "s", [$email]);
        } catch (mysqli_sql_exception $ex) {
            $user = db_one($conn, "SELECT id, full_name, email, password, role, is_active FROM users WHERE email = ?", "s", [$email]);
        }

        // Deliberately vague error either way — don't reveal whether the
        // email exists or the password was wrong. That distinction is
        // useful to an attacker, not to a real user.
        if (!$user || !password_verify($password, $user['password'])) {
            db_exec($conn, "INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, ?)", "sss", [$email, $ip, date('Y-m-d H:i:s')]);
            // Housekeeping: old attempts don't matter any more.
            db_exec($conn, "DELETE FROM login_attempts WHERE attempted_at < ?", "s", [date('Y-m-d H:i:s', time() - 86400)]);
            $loginError = "Invalid email or password.";
        } elseif (!(int) $user['is_active']) {
            $loginError = "This account has been deactivated. Please contact us for help.";
        } else {
            // Successful login: clear the failed attempts for this email.
            db_exec($conn, "DELETE FROM login_attempts WHERE email = ?", "s", [$email]);
            db_exec($conn, "UPDATE users SET last_login_at = ? WHERE id = ?", "si", [date('Y-m-d H:i:s'), $user['id']]);

            login_user($user);
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');

            // Send them back to the page that asked them to log in.
            $next = safe_next(post_str('next'));
            if ($next !== '') {
                redirect($next);
            }
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'account.php');
        }
    }
}
