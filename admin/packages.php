<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/booking-functions.php';
require_admin();

function make_package_slug(string $name): string
{
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    return $slug !== '' ? mb_substr($slug, 0, 100) : 'package';
}

$ready = event_packages_ready($conn);
$formErrors = [];

$catalogItems = db_all(
    $conn,
    "SELECT i.id, i.name, i.unit, i.price, i.total_quantity, i.is_active, c.name AS category_name
     FROM inventory_items i JOIN categories c ON c.id = i.category_id
     ORDER BY c.sort_order, i.name"
);
$itemsById = [];
foreach ($catalogItems as $it) {
    $itemsById[(int) $it['id']] = $it;
}

$catalogServices = db_all($conn, "SELECT id, name, price, is_active FROM services ORDER BY name");
$servicesById = [];
foreach ($catalogServices as $svc) {
    $servicesById[(int) $svc['id']] = $svc;
}

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');
    $pid = (int) ($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name = post_str('name');
        $eventType = post_str('event_type');
        $guestCount = (int) ($_POST['guest_count'] ?? 0);
        $description = post_str('description');
        $sort = (int) ($_POST['sort_order'] ?? 0);

        $existing = $pid ? db_one($conn, "SELECT * FROM packages WHERE id = ?", "i", [$pid]) : null;
        if ($pid && !$existing) $formErrors[] = 'That package no longer exists.';
        if ($name === '' || mb_strlen($name) > 100) $formErrors[] = 'Package name is required (up to 100 characters).';
        if ($eventType !== '' && !in_array($eventType, EVENT_TYPES, true)) $formErrors[] = 'Please choose a valid event type or leave it blank.';
        if ($guestCount < 1 || $guestCount > 2000) $formErrors[] = 'Suggested guest count must be between 1 and 2000.';
        if (mb_strlen($description) > 255) $formErrors[] = 'Description must be 255 characters or less.';

        $pkgItems = [];
        foreach ((array) ($_POST['items'] ?? []) as $itemId => $qty) {
            $itemId = (int) $itemId;
            $qty = (int) $qty;
            if ($qty > 0 && isset($itemsById[$itemId])) {
                if ($qty > 2000) {
                    $formErrors[] = $itemsById[$itemId]['name'] . ': quantity cannot exceed 2000.';
                } else {
                    $pkgItems[$itemId] = $qty;
                }
            }
        }
        $pkgServices = [];
        foreach (array_unique(array_map('intval', (array) ($_POST['services'] ?? []))) as $sid) {
            if (isset($servicesById[$sid])) {
                $pkgServices[] = $sid;
            }
        }

        if (!$pkgItems && !$pkgServices) {
            $formErrors[] = 'Include at least one rental item or service in the package.';
        }

        if (!$formErrors) {
            $slug = $base = make_package_slug($name);
            for ($n = 2; db_value($conn, "SELECT COUNT(*) FROM packages WHERE slug = ? AND id <> ?", "si", [$slug, $pid]) > 0; $n++) {
                $slug = "$base-$n";
            }

            mysqli_begin_transaction($conn);
            try {
                if ($pid) {
                    db_exec(
                        $conn,
                        "UPDATE packages SET name = ?, slug = ?, event_type = ?, guest_count = ?, description = ?, sort_order = ? WHERE id = ?",
                        "sssisii",
                        [$name, $slug, $eventType !== '' ? $eventType : null, $guestCount, $description !== '' ? $description : null, $sort, $pid]
                    );
                    db_exec($conn, "DELETE FROM package_items WHERE package_id = ?", "i", [$pid]);
                    db_exec($conn, "DELETE FROM package_services WHERE package_id = ?", "i", [$pid]);
                } else {
                    $pid = db_exec(
                        $conn,
                        "INSERT INTO packages (name, slug, event_type, guest_count, description, sort_order) VALUES (?, ?, ?, ?, ?, ?)",
                        "sssisi",
                        [$name, $slug, $eventType !== '' ? $eventType : null, $guestCount, $description !== '' ? $description : null, $sort]
                    );
                }

                foreach ($pkgItems as $itemId => $qty) {
                    db_exec(
                        $conn,
                        "INSERT INTO package_items (package_id, item_id, quantity) VALUES (?, ?, ?)",
                        "iii",
                        [$pid, $itemId, $qty]
                    );
                }
                foreach ($pkgServices as $sid) {
                    db_exec(
                        $conn,
                        "INSERT INTO package_services (package_id, service_id) VALUES (?, ?)",
                        "ii",
                        [$pid, $sid]
                    );
                }

                mysqli_commit($conn);
                flash('success', $existing ? "Package \"$name\" updated." : "Package \"$name\" added.");
                redirect('admin/packages.php');
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                error_log('admin/packages save failed: ' . $ex->getMessage());
                $formErrors[] = 'Could not save the package. Please try again.';
            }
        }
    }

    if ($action === 'toggle' && $pid) {
        if (db_value($conn, "SELECT COUNT(*) FROM packages WHERE id = ?", "i", [$pid])) {
            db_exec($conn, "UPDATE packages SET is_active = 1 - is_active WHERE id = ?", "i", [$pid]);
            flash('success', 'Package visibility updated.');
        }
        redirect('admin/packages.php');
    }

    if ($action === 'delete' && $pid) {
        db_exec($conn, "DELETE FROM packages WHERE id = ?", "i", [$pid]);
        flash('success', 'Package deleted.');
        redirect('admin/packages.php');
    }
}

$packages = $ready ? get_event_packages($conn, false) : [];
$editId = (int) ($_GET['edit'] ?? 0);
$editing = ($editId && isset($packages[$editId])) ? $packages[$editId] : null;

$blank = [
    'id' => 0,
    'name' => '',
    'event_type' => '',
    'guest_count' => 50,
    'description' => '',
    'sort_order' => count($packages) + 1,
];
$form = $editing ? array_merge($blank, $editing) : $blank;
if ($formErrors) {
    $form = [
        'id' => (int) ($_POST['id'] ?? 0),
        'name' => post_str('name'),
        'event_type' => post_str('event_type'),
        'guest_count' => (int) ($_POST['guest_count'] ?? 50),
        'description' => post_str('description'),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
    ];
}

$selectedItems = [];
$selectedServices = [];
if ($formErrors) {
    foreach ((array) ($_POST['items'] ?? []) as $iid => $q) {
        $q = (int) $q;
        if ($q > 0) $selectedItems[(int) $iid] = $q;
    }
    $selectedServices = array_map('intval', (array) ($_POST['services'] ?? []));
} elseif ($editing) {
    foreach ($editing['items'] as $it) {
        $selectedItems[(int) $it['item_id']] = (int) $it['quantity'];
    }
    foreach ($editing['services'] as $svc) {
        $selectedServices[] = (int) $svc['service_id'];
    }
}

$pageTitle = "Event Packages | Admin";
$activePage = "admin";
$adminPage = "inventory";
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<section class="container admin-page">
  <p class="small"><a href="inventory.php">&larr; Inventory</a></p>
  <div class="admin-head">
    <div>
      <h1 class="admin-title">Event packages</h1>
      <p class="muted">Reusable quick-start presets shown on the booking page. Prices always follow your live catalog rates.</p>
    </div>
  </div>

  <?php if (!$ready): ?>
    <div class="notice">
      <p><strong>Database update needed:</strong> apply <code>db_setup/migrations/006_event_packages.sql</code> first to enable Event Packages.</p>
    </div>
  <?php else: ?>
    <div class="admin-grid admin-grid--wide-left">
      <div class="panel panel--flush">
        <?php if (!$packages): ?>
          <div class="empty-state">
            <p>No event packages yet. Create one on the right so customers can fill common setups in one click.</p>
          </div>
        <?php else: ?>
          <table class="data-table">
            <thead>
              <tr>
                <th>Package</th>
                <th class="num">Guests</th>
                <th>Includes</th>
                <th class="num">Est. total</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($packages as $pkg): ?>
                <?php
                  $summaryParts = [];
                  foreach ($pkg['items'] as $it) {
                      $summaryParts[] = $it['quantity'] . ' × ' . $it['name'] . (!$it['is_active'] ? ' (hidden)' : '');
                  }
                  foreach ($pkg['services'] as $svc) {
                      $summaryParts[] = $svc['name'] . (!$svc['is_active'] ? ' (hidden)' : '');
                  }
                ?>
                <tr class="<?php echo $pkg['is_active'] ? '' : 'row-muted'; ?>">
                  <td>
                    <strong><?php echo e($pkg['name']); ?></strong>
                    <?php if (!$pkg['is_active']): ?> <span class="status-badge status-cancelled">Hidden</span><?php endif; ?>
                    <?php if (!empty($pkg['event_type'])): ?><br /><span class="small muted"><?php echo e($pkg['event_type']); ?></span><?php endif; ?>
                    <?php if (!empty($pkg['description'])): ?><br /><span class="muted small"><?php echo e($pkg['description']); ?></span><?php endif; ?>
                  </td>
                  <td class="num"><?php echo (int) $pkg['guest_count']; ?></td>
                  <td class="small"><?php echo e(implode(', ', $summaryParts) ?: '—'); ?></td>
                  <td class="num">
                    <strong><?php echo peso($pkg['estimated_total']); ?></strong>
                    <?php if ($pkg['delivery_fee'] > 0): ?><br /><span class="muted small">incl. delivery</span><?php endif; ?>
                  </td>
                  <td class="row-actions">
                    <a href="?edit=<?php echo (int) $pkg['id']; ?>">Edit</a>
                    <?php if ($pkg['is_active']): ?>
                      <a href="<?php echo e(url('book.php?package=' . urlencode($pkg['slug']))); ?>">Preview</a>
                    <?php endif; ?>
                    <form method="POST" class="inline-form">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="toggle" />
                      <input type="hidden" name="id" value="<?php echo (int) $pkg['id']; ?>" />
                      <button class="link-btn"><?php echo $pkg['is_active'] ? 'Hide' : 'Show'; ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

      <div class="panel">
        <h2 class="panel-title"><?php echo !empty($form['id']) ? 'Edit package' : 'Add a package'; ?></h2>
        <?php if ($formErrors): ?>
          <div class="form-errors"><ul><?php foreach ($formErrors as $er): ?><li><?php echo e($er); ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="POST" class="compact-form">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>" />

          <div class="form-row">
            <label for="pkg_name">Package name</label>
            <input type="text" id="pkg_name" name="name" required maxlength="100" value="<?php echo e((string) $form['name']); ?>" placeholder="e.g. Birthday Essentials" />
          </div>

          <div class="time-row">
            <div class="form-row">
              <label for="pkg_type">Event type <span class="label-hint">(optional)</span></label>
              <select id="pkg_type" name="event_type">
                <option value="">Any event</option>
                <?php foreach (EVENT_TYPES as $t): ?>
                  <option value="<?php echo e($t); ?>" <?php echo ($form['event_type'] ?? '') === $t ? 'selected' : ''; ?>><?php echo e($t); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-row">
              <label for="pkg_guests">Suggested guests</label>
              <input type="number" id="pkg_guests" name="guest_count" required min="1" max="2000" value="<?php echo (int) $form['guest_count']; ?>" />
            </div>
            <div class="form-row">
              <label for="pkg_sort">Display order</label>
              <input type="number" id="pkg_sort" name="sort_order" value="<?php echo (int) $form['sort_order']; ?>" />
            </div>
          </div>

          <div class="form-row">
            <label for="pkg_desc">Short description</label>
            <input type="text" id="pkg_desc" name="description" maxlength="255" value="<?php echo e((string) ($form['description'] ?? '')); ?>" placeholder="One-line summary shown on the booking page" />
          </div>

          <div class="form-row">
            <label>Included rentals <span class="label-hint">(leave at 0 to omit)</span></label>
            <table class="data-table data-table--compact">
              <thead><tr><th>Item</th><th class="num">Qty</th></tr></thead>
              <tbody>
                <?php $lastCat = null; foreach ($catalogItems as $it):
                    $iid = (int) $it['id'];
                    $qtyVal = $selectedItems[$iid] ?? 0;
                    if (!$it['is_active'] && $qtyVal === 0) continue;
                    if ($lastCat !== $it['category_name']): $lastCat = $it['category_name']; ?>
                      <tr class="group-row"><td colspan="2"><?php echo e($lastCat); ?></td></tr>
                    <?php endif; ?>
                  <tr class="<?php echo $it['is_active'] ? '' : 'row-muted'; ?>">
                    <td class="small">
                      <?php echo e($it['name']); ?>
                      <?php if (!$it['is_active']): ?> <span class="muted">(hidden)</span><?php endif; ?>
                      <br /><span class="muted"><?php echo peso($it['price']); ?> · <?php echo (int) $it['total_quantity']; ?> owned</span>
                    </td>
                    <td class="num">
                      <input type="number" name="items[<?php echo $iid; ?>]" min="0" max="2000" value="<?php echo $qtyVal; ?>"
                             aria-label="Quantity of <?php echo e($it['name']); ?>" style="width:4.5rem" />
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="form-row">
            <label>Included services <span class="label-hint">(optional)</span></label>
            <ul class="plain-list">
              <?php foreach ($catalogServices as $svc):
                  $sid = (int) $svc['id'];
                  $checked = in_array($sid, $selectedServices, true);
                  if (!$svc['is_active'] && !$checked) continue; ?>
                <li>
                  <label style="display:flex;gap:.5rem;align-items:baseline;font-weight:400;text-transform:none;letter-spacing:0">
                    <input type="checkbox" name="services[]" value="<?php echo $sid; ?>" <?php echo $checked ? 'checked' : ''; ?> />
                    <span>
                      <?php echo e($svc['name']); ?>
                      <span class="muted small">(<?php echo peso($svc['price']); ?><?php echo $svc['is_active'] ? '' : ', hidden'; ?>)</span>
                    </span>
                  </label>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <button type="submit" class="btn-primary"><?php echo !empty($form['id']) ? 'Save changes' : 'Add package'; ?></button>
          <?php if (!empty($form['id'])): ?><a href="packages.php" class="small" style="margin-left:.75rem">Cancel</a><?php endif; ?>
        </form>

        <?php if (!empty($form['id'])): ?>
          <form method="POST" class="delete-form" data-confirm="Delete this event package? Existing bookings won't be affected.">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="delete" />
            <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>" />
            <button class="btn-danger-link">Delete package</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
