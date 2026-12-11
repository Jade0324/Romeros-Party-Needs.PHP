<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking-functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    // Write a reply: saved on the inquiry (the customer sees it under My
    // account > Your messages), emailed to them, and the inquiry is marked replied.
    if (post_str('action') === 'reply' && inquiry_replies_ready($conn)) {
        $inq = db_one($conn, "SELECT * FROM inquiries WHERE id = ?", "i", [(int) ($_POST['id'] ?? 0)]);
        $reply = trim(str_replace("\r\n", "\n", (string) ($_POST['reply'] ?? '')));
        if (!$inq) {
            flash('error', 'That inquiry no longer exists.');
        } elseif ($reply === '' || mb_strlen($reply) > 5000) {
            flash('error', 'Write a reply first (up to 5,000 characters).');
        } else {
            db_exec($conn, "UPDATE inquiries SET reply = ?, replied_at = NOW(), replied_by = ?, status = 'replied' WHERE id = ?",
                "sii", [$reply, current_user_id(), (int) $inq['id']]);
            $hasAccount = (int) db_value($conn, "SELECT COUNT(*) FROM users WHERE id = ? OR email = ?", "is", [(int) $inq['user_id'], $inq['email']]) > 0;
            $sent = send_app_mail(
                $inq['email'],
                'Re: your message to ' . BUSINESS_NAME,
                "Hi {$inq['name']},\n\n{$reply}\n\n"
                . ($hasAccount ? "You can also read this under My account: " . absolute_url('account.php') . "\n\n" : '')
                . "Your message:\n> " . str_replace("\n", "\n> ", $inq['inquiry']) . "\n\n" . BUSINESS_NAME
            );
            flash('success', 'Reply saved' . ($sent ? ' and emailed to ' . $inq['email'] : '')
                . ($hasAccount ? '. The customer can read it under My account.' : '.')
                . (!$sent ? ' The email could not be sent, so also reach them by phone or Messenger.' : ''));
        }
        redirect('admin/inquiries.php?' . http_build_query(['status' => $_POST['filter'] ?? '']));
    }
    $to = $_POST['to'] ?? '';
    if (in_array($to, ['new', 'replied', 'closed'], true)) {
        db_exec($conn, "UPDATE inquiries SET status = ? WHERE id = ?", "si", [$to, (int) ($_POST['id'] ?? 0)]);
        flash('success', "Inquiry marked $to.");
    }
    redirect('admin/inquiries.php?' . http_build_query(['status' => $_POST['filter'] ?? '']));
}

$status = $_GET['status'] ?? '';
$validStatus = in_array($status, ['new', 'replied', 'closed'], true);

// Match inquiries to an account by user_id, or by email for guests who
// later signed up — so the admin can jump straight to their bookings.
$perPage = 50;
$totalFound = (int) db_value(
    $conn,
    "SELECT COUNT(*) FROM inquiries q" . ($validStatus ? " WHERE q.status = ?" : ""),
    $validStatus ? "s" : "",
    $validStatus ? [$status] : []
);
$pages = max(1, (int) ceil($totalFound / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

$inquiries = db_all(
    $conn,
    "SELECT q.*, COALESCE(q.user_id, u.id) AS account_id,
            (SELECT COUNT(*) FROM bookings b WHERE b.user_id = COALESCE(q.user_id, u.id)) AS booking_count
     FROM inquiries q
     LEFT JOIN users u ON u.email = q.email
     " . ($validStatus ? "WHERE q.status = ?" : "") . "
     ORDER BY q.status = 'new' DESC, q.created_at DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage),
    $validStatus ? "s" : "",
    $validStatus ? [$status] : []
);

$repliesReady = inquiry_replies_ready($conn);

$pageTitle = "Inquiries | Admin";
$activePage = "admin";
$adminPage = "inquiries";
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<section class="container admin-page">
  <div class="admin-head"><h1 class="admin-title">Inquiries <span class="muted">(<?php echo $totalFound; ?>)</span></h1></div>
  <div class="pill-row">
    <a class="pill <?php echo !$validStatus ? 'active' : ''; ?>" href="inquiries.php">All</a>
    <?php foreach (['new', 'replied', 'closed'] as $s): ?>
      <a class="pill <?php echo $status === $s ? 'active' : ''; ?>" href="?status=<?php echo $s; ?>"><?php echo ucfirst($s); ?></a>
    <?php endforeach; ?>
  </div>

  <?php if ($inquiries): ?>
    <div class="inquiry-list">
      <?php foreach ($inquiries as $q): ?>
        <article class="panel inquiry <?php echo $q['status'] === 'new' ? 'is-new' : ''; ?>">
          <header class="row-between">
            <div>
              <strong><?php echo e($q['name']); ?></strong> <?php echo status_badge($q['status']); ?><br />
              <span class="muted small">
                <a href="mailto:<?php echo e($q['email']); ?>?subject=<?php echo rawurlencode("Re: your inquiry with Romero's Party Needs"); ?>"><?php echo e($q['email']); ?></a>
                <?php if ($q['phone']): ?> · <a href="tel:<?php echo e($q['phone']); ?>"><?php echo e($q['phone']); ?></a><?php endif; ?>
                · sent <?php echo fmt_date($q['created_at'], 'M j, Y g:i A'); ?>
                <?php if ($q['event_date']): ?> · event date <?php echo fmt_date($q['event_date'], 'M j, Y'); ?><?php endif; ?>
              </span>
            </div>
            <form method="POST" class="inline-form">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id" value="<?php echo (int) $q['id']; ?>" />
              <input type="hidden" name="filter" value="<?php echo e($status); ?>" />
              <?php if ($q['status'] !== 'replied'): ?><button name="to" value="replied" class="link-btn" title="Use this when you answered by phone or Messenger">Mark replied (answered elsewhere)</button><?php endif; ?>
              <?php if ($q['status'] !== 'closed'): ?><button name="to" value="closed" class="link-btn">Close</button><?php endif; ?>
              <?php if ($q['status'] !== 'new'): ?><button name="to" value="new" class="link-btn">Reopen</button><?php endif; ?>
            </form>
          </header>
          <p class="inquiry-body"><?php echo nl2br(e($q['inquiry'])); ?></p>
          <?php if (!empty($q['reply'])): ?>
            <div class="inquiry-reply">
              <span class="inquiry-reply-label">Your reply · <?php echo fmt_date($q['replied_at'], 'M j, Y g:i A'); ?></span>
              <p><?php echo nl2br(e($q['reply'])); ?></p>
            </div>
          <?php endif; ?>
          <?php if ($repliesReady && $q['status'] !== 'closed'): ?>
            <details class="inquiry-reply-form"<?php echo $q['status'] === 'new' ? ' open' : ''; ?>>
              <summary class="link-btn"><?php echo empty($q['reply']) ? 'Write a reply' : 'Write another reply'; ?></summary>
              <form method="POST" class="compact-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="reply" />
                <input type="hidden" name="id" value="<?php echo (int) $q['id']; ?>" />
                <input type="hidden" name="filter" value="<?php echo e($status); ?>" />
                <div class="form-row">
                  <label for="reply-<?php echo (int) $q['id']; ?>">Reply to <?php echo e($q['name']); ?></label>
                  <textarea id="reply-<?php echo (int) $q['id']; ?>" name="reply" rows="3" maxlength="5000" required></textarea>
                  <span class="label-hint"><?php echo $q['account_id'] ? "They'll see it under My account, and get it by email." : 'No account: they get it by email only.'; ?></span>
                </div>
                <button type="submit" class="btn-primary">Send reply</button>
              </form>
            </details>
          <?php endif; ?>
          <?php if ($q['account_id']): ?>
            <p class="small"><a href="bookings.php?user=<?php echo (int) $q['account_id']; ?>">Registered customer · <?php echo (int) $q['booking_count']; ?> booking(s) &rarr;</a></p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="empty-state">No inquiries here.</p>
  <?php endif; ?>
  <?php echo pagination_links($page, $perPage, $totalFound, array_filter(['status' => $validStatus ? $status : ''])); ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
