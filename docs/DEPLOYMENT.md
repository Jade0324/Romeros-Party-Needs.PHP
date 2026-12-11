# Deployment Guide — Putting the Site Online

**WBS 1.5.1 Live Server Database Setup & Migration · 1.5.2 Website Deployment & Final Testing**

This guide moves the system from XAMPP on your computer to a real web host, so anyone can open it with a normal link. Any host with **PHP 8.0+** and **MySQL 5.7+ / MariaDB 10.2+** works: free ones like InfinityFree, or paid shared hosting with cPanel. The screens differ a little between hosts, but the steps are the same.

> ⏱ About 30–45 minutes the first time.

> 🌐 **Live site (class project):** https://romerospartyneeds.infinityfreeapp.com · deployed Dec 6, 2026 on **InfinityFree** (free plan) with **FileZilla**, following this guide. Notes marked **InfinityFree** below are what that host needed.

---

## Before you start (on your computer)

1. **Run the automated tests** and make sure everything passes:
   ```
   C:\xampp\php\php.exe tests\run-tests.php --reset
   ```
2. If anyone changed `db_setup/db.sql`, regenerate the hosting version:
   ```
   C:\xampp\php\php.exe db_setup\make-live-sql.php
   ```
3. Decide which data goes live:
   * **Demo data** (for a class demo): use `db_setup/db-live.sql`.
   * **Your own local data** (bookings you entered in XAMPP): export it, see Step 3B.

---

## Step 1: Create the hosting account and website

Sign up with your host and create a website/domain (e.g. `romerospartyneeds.free.nf`). Wait until the host says the site is active.

**InfinityFree:** Client Area → **Create Account** → pick a free subdomain. The account page shows your **username** (`if0_…`) and, under *Show*, your **vPanel password**: the same password is used for FTP and for MySQL.

## Step 2: Create the MySQL database

In the hosting control panel, open **MySQL Databases** and create one. Write down these five values, because you'll need them in Step 5:

| Value | Example |
|---|---|
| MySQL host name | `sql123.infinityfree.com` (often just `localhost` on cPanel) |
| Database name | `if0_12345678_romeros` |
| Username | `if0_12345678` |
| Password | (your hosting/database password) |
| Port | `3306` |

> The host decides the database name. That's why there's a separate `db-live.sql`: it doesn't try to create its own `romeros_party_db`, which hosts don't allow.

**InfinityFree:** Control Panel → **MySQL Databases** (not your local `localhost/phpmyadmin`). The host name looks like `sql303.infinityfree.com`, never `localhost`; the password is your vPanel password. The **Admin** button next to the database opens the host's phpMyAdmin.

## Step 3: Import the database

Open **phpMyAdmin** from the hosting panel.

**A) Demo data (recommended for presentations)**
1. Click **your database** in the left sidebar. This matters.
2. **Import** tab → choose `db_setup/db-live.sql` → **Import** (button at the bottom).
3. You should see 20 tables.

**B) Migrating your own local data**
1. On your computer, open `http://localhost/phpmyadmin` → click `romeros_party_db` → **Export** → *Quick*, format *SQL* → **Export**. You get a `.sql` file.
2. On the host's phpMyAdmin, click **your database** → **Import** → choose that file.

**Upgrading a database that's already live** (after pulling new code): don't re-import (that would erase it). Instead, import each new file in `db_setup/migrations/` in number order. Each file says at the top what it changes. A "Duplicate column", "Duplicate key name" or "Table already exists" error means that migration was already applied.

| Migration | Adds |
|---|---|
| `001_user_status_and_login_attempts.sql` | Account active/inactive, last login, login throttling table |
| `002_inventory_item_photos.sql` | Photos for rental items |
| `003_report_indexes.sql` | Indexes that keep the dashboard and Reports fast (data unchanged) |
| `004_payment_proofs.sql` | Customers' payment screenshots waiting for review (new table, data unchanged) |
| `005_v14_operations_and_settings.sql` | Admin Settings (`settings`), return/damage log (`booking_returns`), password resets (`password_resets`), payment void columns, `users.session_version`, junction unique keys |
| `006_event_packages.sql` | Reusable event packages (`packages`, `package_items`, `package_services`) for quick-start booking presets |
| `007_inquiry_replies.sql` | Replies to inquiries (`inquiries.reply`, `replied_at`, `replied_by`): written on Admin → Inquiries, shown under My account |

## Step 4: Upload the files

Use the host's **File Manager** or an FTP program like **FileZilla** (the host shows your FTP host, user and password). Upload into the web folder, usually `htdocs/` or `public_html/`.

**Upload:**
```
index.php  about.php  services.php  contact.php  book.php  booking.php
account.php  appointment.php  login.php  signup.php  logout.php  404.php  proof.php
forgot-password.php  reset-password.php
.htaccess              ← important (it's a hidden file; enable "show hidden files")
admin/   api/   assets/   includes/   private-uploads/
db_setup/.htaccess     ← only this file (in a db_setup/ folder); Admin → System checks it
```

**Don't upload:** `.git/`, `.vscode/`, `tests/`, `docs/`, the SQL files in `db_setup/` (you imported them in Step 3), `private-uploads/mail.log` (your local email log), `includes/db.local.php` from your computer (you'll make a server version next).

**FileZilla + InfinityFree:**
1. Quickconnect: host `ftpupload.net`, your `if0_…` username, vPanel password, port `21`.
2. **Server → Force showing hidden files**, so the `.htaccess` files upload.
3. Left: open the project folder. Right: double-click **`htdocs`** (the path must read `/htdocs`, not `/`). Delete the host's placeholder files (`index2.html`, *files for your website…*).
4. **Edit → Settings → Transfers → Maximum simultaneous transfers: 2.** Free FTP drops connections when too many open at once; *GnuTLS error -110* / *421 Timeout* / "Disconnected" just mean "reconnect" (Ctrl+R). After the upload, check **Failed transfers** → *Reset and requeue all*.
5. Download FileZilla **Client** from `filezilla-project.org/download.php?show_all=1` (the plain installer). The default "sponsored" installer bundles extra software, and Windows Defender blocks it.

> Upload the files directly into `htdocs/` for a link like `https://yoursite.free.nf/`. A subfolder also works (`htdocs/romeros/` → `https://yoursite.free.nf/romeros/`), because the site works out its own address.

## Step 5: Connect the site to the database

In the File Manager, go into `includes/`, copy `db.local.example.php` to a new file called **`db.local.php`**, and fill in the Step 2 values. (With FileZilla: write the file in a folder **outside** your project's `includes/`, so your local XAMPP keeps its own settings, then upload it into the server's `htdocs/includes/`. Never commit it.)

```php
<?php
$db_host = "sql123.infinityfree.com";
$db_user = "if0_12345678";
$db_pass = "your-database-password";
$db_name = "if0_12345678_romeros";
$db_port = 3306;
$app_env = "production";   // hides PHP errors from visitors
```

## Step 6: Folder permissions

Make sure `assets/uploads/` and `private-uploads/proofs/` are writable (permissions **755**). Admin photos are saved in the first, customers' payment screenshots in the second. Most hosts already set this.

Check that `private-uploads/.htaccess` arrived (hidden file): it stops anyone from opening a payment screenshot by its address. Admin → System lists it under *Protection files*.

## Step 6b: Your contact and payment details

Log in as admin and open **Admin → Settings** to fill in your phone, email, address, Facebook link, GCash/bank payment details, and booking rules (or set defaults in `includes/config.php`). Leaving any contact field empty hides it cleanly.

To send real emails (password resets, booking/payment updates) on a live host, add `$mail_enabled = true;` and `$mail_from = "bookings@your-domain.com";` to `includes/db.local.php`.

> **InfinityFree:** leave email off. Free plans heavily restrict PHP `mail()` (most messages are dropped), so *Forgot password* links and booking emails won't arrive; Admin → System shows "Outgoing email: local log mode" as a warning, which is expected. Everything else works without email (inquiry replies also appear under My account). Real email there needs an external SMTP service (e.g. Gmail SMTP with PHPMailer), which this project doesn't include.

```php
define('BUSINESS_PHONE', '0917 123 4567');
define('BUSINESS_EMAIL', 'hello@your-domain.com');
define('BUSINESS_ADDRESS', 'Street, Barangay, City');
define('BUSINESS_FACEBOOK', 'https://www.facebook.com/yourpage');
define('PAYMENT_DETAILS', 'GCash 0917 123 4567 (Name) · BDO 0012 3456 7890');
```

The first four appear in the footer of every page and on the Contact page; `PAYMENT_DETAILS` appears next to the "send proof of payment" form on each booking. Admin → System shows a warning until at least one contact detail is set.

## Step 7: Turn on HTTPS

In the hosting panel, find **SSL/TLS** and install the free certificate. HTTPS encrypts passwords on the way to the server. After it's active, always use the `https://` link.

## Step 8: First login and System check

1. Open your site. The home page should load.
2. Log in as `admin@romerospartyneeds.com` / `admin123`.
3. Go to **Admin → System**. It checks PHP, the database, tables, uploads, protection files, HTTPS and passwords.
4. Fix anything red, then refresh until **0 problems** shows. Two yellow warnings are worth fixing but not required:
   * **Indexes missing:** import `db_setup/migrations/003_report_indexes.sql` (only if the database came from an older `db.sql`).
   * **Contact details:** none set yet; see Step 6b.
   * **gd (optional) not enabled:** uploaded photos are kept at full size. Most hosts have GD on. Where it's a choice, enable it (cPanel → *Select PHP Version* → tick `gd`) so big phone photos are shrunk automatically.

   Compression and browser caching in `.htaccess` switch on by themselves when the host supports them; nothing to configure.
5. **Change the admin password immediately:** Admin → Accounts → Edit → *Reset password*. Better still, create a personal admin account for each family member, then deactivate the demo admin.
   * **Class submission:** the guideline asks for demo accounts with their passwords so the instructor can test, and no personal accounts. So keep the demo accounts, but give the demo admin a new password (System flags `admin123` as a problem) and write that password in the submission document, not in the repository. The customer demo accounts can keep `customer123`.

## Step 9: Going live with real customers (optional)

When the class demo is over and real customers will use it (**not before grading**: the instructor needs the demo accounts and data):
1. Back up first: phpMyAdmin → Export.
2. Import `db_setup/clear-demo-data.sql` into your database. It removes the demo bookings, customers, appointments, payments and inquiries, but keeps your admin accounts, categories, items and services.
3. Update prices and quantities in **Admin → Inventory** and **Admin → Services**.

## Step 10: Final testing on the live site

⚠️ **Never run `tests/run-tests.php` against the live site.** It swaps the database for demo data while it runs (it restores the original afterwards, but real customers would see the demo data in the meantime).

Instead, go through the checklist in [GETTING-STARTED.md](../GETTING-STARTED.md#full-test-checklist) on the live link, on both a computer and a phone. At minimum:

- [ ] Home, Services, About, Contact load over `https://`
- [ ] `https://yoursite/includes/db.local.php` and `https://yoursite/private-uploads/proofs/demo-receipt.png` show **403 Forbidden** (files are protected)
- [ ] `https://yoursite/nopage.php` shows the site's own *Page not found*
- [ ] Sign up as a new customer, book an event, see it in My bookings
- [ ] As admin: confirm it, record a payment, see it on the dashboard and calendar
- [ ] Upload a photo for an item; it appears on the Services page
- [ ] Book an appointment; it shows in Admin → Appointments
- [ ] Contact form message appears in Admin → Inquiries
- [ ] Admin → System shows 0 problems

Record the results (date, tester, pass/fail, screenshot) for the final report.

---

## Troubleshooting on the host

| Symptom | Fix |
|---|---|
| **500 Internal Server Error** right after uploading | Some hosts don't allow `Options` in `.htaccess`. Delete the `Options -Indexes` line in `.htaccess` (and `Options -Indexes -ExecCGI` in `assets/uploads/.htaccess` and `private-uploads/.htaccess`), then reload. |
| **InfinityFree:** uploaded photos, or `private-uploads/…` addresses, show *"Something Went Wrong … .htaccess"* | InfinityFree allows `Options -Indexes` but not `-ExecCGI`. On the server, change `Options -Indexes -ExecCGI` to `Options -Indexes` in `assets/uploads/.htaccess` and `private-uploads/.htaccess`. Script files there stay blocked by the `FilesMatch` / deny rules. Check: `…/private-uploads/proofs/demo-receipt.png` shows **403 Forbidden**. |
| "Database connection failed" | Re-check the 5 values in `includes/db.local.php`. The host name is usually **not** `localhost` on free hosts. |
| "Table … doesn't exist" | The import went into the wrong database, or didn't finish. Click your database first, then import again. |
| Blank white page | Temporarily set `$app_env = "development";` in `db.local.php` to see the error, fix it, then set it back to `"production"`. |
| Photo upload fails | `assets/uploads/` missing or not writable. Create it and set permissions to 755. |
| Customers can't send a payment screenshot | `private-uploads/proofs/` missing or not writable. Create it and set permissions to 755. |
| Mistyped addresses show the host's own error page | The host has `mod_rewrite` off, so the rewrite rule at the end of `.htaccess` is skipped. Everything else still works. |
| Times/dates look off by hours | The app uses Philippine time (`Asia/Manila`). Admin → System shows if the database clock differs. The demo data's dates are based on the database clock. |
| CSS/JS missing, page unstyled | The `assets/` folder didn't upload completely. Re-upload it. |
| Logged out every few minutes | Some free hosts clear sessions aggressively. Keep the tab active, or try another host. |
