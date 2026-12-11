# Progress Log / Changelog

What changed in the system, when, and why. Newest first. Each entry lists what was done, where it lives, and how it was checked, so the team can review it and move Kanban cards.

---

## v1.4.5: Manual QA complete, QA workbook v4 (Dec 11, 2026)

Branch: `manzon` (Manzon, PM). The last "Must run" rows were run by hand, the QA workbook was finalized, and the docs were brought in line.

* **Manual QA (Dec 11):**
  * On local: BR-05 (cancel cutoff), plus the screen-size and browser checks (NF-01, 02, 04, 05, 06) in Chrome and Edge at 320 to 1280 px.
  * On the live site: Regression RG-01 to RG-06 and RG-08 to RG-15, plus NF-23, 28 and 30 to 34.
  * All passed. The run found BUG-008 to BUG-011 (see v1.4.4); they were fixed, uploaded and retested the same day.
* **QA workbook v4** (`docs/qa/QA-Workbook-v4.xlsx`, replaces v3):
  * **Kept:** every "Must run" row, plus every row that had already been run. That is 90 test cases, 7 business rules, 18 regression rows, 12 non-functional checks and 12 smoke checks. All recorded results were copied over unchanged.
  * **Removed:** the 128 rows never run by hand. Automated and Developer rows are covered by the automated suite; Optional and Postponed rows are future work. The full list stays in v3 in git history.
  * **Priority sheet removed** (all 11 items were done). *Quintab Findings* became **Findings**, with one block per tester (Casilan, Quintab, Manzon), including the second tester's Dec 7 notes.
  * **Bug Log:** the example row was removed, BUG-009 to 011 filled in, and every bug is now Closed.
  * **Test Data:** demo accounts split into local and live (the live admin password is not written there), plus a block on the live test data.
  * **Summary:** rewritten as a final record.
  * **Sign-off:** 12 of 12 criteria met, each with its evidence.
  * Placeholder text and the yellow "fill me in" colour were removed.
* **Docs:**
  * Check counts changed to 257/259 in `README.md`, `GETTING-STARTED.md`, `docs/PROJECT-STATUS.md` and the Group 4 document.
  * The login lock-out is now described as per account (BUG-009 fix) in `GETTING-STARTED.md`, `docs/SYSTEM-OVERVIEW.md` and the Group 4 document.
  * `docs/PROJECT-STATUS.md`: 1.5.2 now says manual QA is complete; only the final presentation (1.7) is left.
* **Checked:** a script compared v3 and v4. Kept rows are identical apart from the 9 notes whose blanks were reworded, RG-16 and the NF-06 title. Automated suite: 259/259.

---

## v1.4.4: QA round 2, admin date checks (Dec 10, 2026)

Branch: `manzon` (Manzon, PM). Two bugs from QA, reproduced by the PM on local and on the live site, then fixed.

* **BUG-006 (Medium): admin could move a booking to today.** Customers (and admins on Book now) need 3 days' notice, but *Schedule & venue* on an admin booking page accepted today, tomorrow and today + 2. Now a new event date must meet the same notice period and one-year limit as Book now, with the same message ("The earliest date you can book is …"). Changing only the venue, times or guests still works on a booking that is already close to its date. The date picker no longer offers past days. Where: new `notice_period_error()` in `includes/booking-functions.php` (used by both the booking form and the reschedule action), `admin/booking.php`.
* **BUG-007 (Medium): admin could record a payment dated in the future** (a ₱22,250 cash payment dated Jul 1, 2027 was saved). A payment recorded by hand must now be dated between the day the booking was made and today; the date picker is limited to the same range. Recording an older cash payment (in the past) still works. Where: `record_booking_payment()` in `includes/booking-functions.php`, payment form in `admin/booking.php`.
* **Checked:**
  * 9 new automated checks (section *QA round 2*). The suite is now **253 of 253** with the GD extension (251 without).
  * By hand before the fix: both bugs reproduced. Picking a past date when rescheduling was already refused on save, so it isn't a bug.
* **QA workbook** (`docs/qa/QA-Workbook-v3.xlsx`, from the tester's Dec 9 copy):
  * BUG-006 → Fixed; new BUG-007 → Fixed.
  * New test cases TC-189 and TC-190.
  * RG-16 and Sign-off row 9 updated to 251/253.
  * All 83 "Must run" test cases pass.
* **Docs:** check counts updated in `README.md`, `GETTING-STARTED.md`, `docs/PROJECT-STATUS.md` and the Group 4 document; the two rules added to the business-rules table in `docs/SYSTEM-OVERVIEW.md`.
* **BUG-008 (Low, found Dec 11 during NF-01/NF-04): booking pages too wide at 320px.**
  * The problem: on a 320px phone, the customer booking page's *What's included* table (item, qty, price, subtotal) didn't fit. It scrolled sideways inside its panel, cutting off item names and subtotals.
  * The fix: below 576px the Price column is hidden (Subtotal still shows the money) and the cells are tighter. Totals rows still line up. The root cause was the two-column layout on both booking pages (`.detail-grid`), whose columns had a 320px minimum (more than the space inside the page margins on a 320px phone), so every panel stuck out; columns now never exceed the space available. The same recheck found the label/value lists (*Customer* on the admin booking page, the schedule on the customer booking page) overflowing: the label column was a fixed 170px, so an email ran out of the box. On phones the label column now shrinks and long values wrap.
  * Where: `booking.php` (class `items-table`, `col-price`), new block at the end of `assets/css/style.css` (also covers `.detail-list`, used on `booking.php`, `admin/booking.php` and `admin/system.php`).
  * Checked: 253/253; PM recheck at 320/375px.
* **Found during the live regression run (Dec 11):**
  * **BUG-009 (Medium): one lock-out locked every account on the same computer.** After 5 wrong passwords on one account, logging in to any other account from the same network was also refused for 15 minutes, because attempts were counted by email *or* IP address. Now the 5-try lock is per account; a much higher per-IP limit (20 tries in 15 minutes) still stops one machine from guessing across many accounts. Where: `login_is_locked()` in `includes/login-form.php`.
  * **BUG-010 (Low): the Contact form could send the same inquiry twice.** Pressing F5 on the thank-you page sent the form again, so Admin → Inquiries showed two copies. Now a successful send redirects back to the Contact page, which shows the thank-you once; reloading sends nothing. Where: `includes/contact-form.php`.
  * **BUG-011 (Low, Microsoft Edge only): two eye icons in password boxes.** Edge adds its own "reveal password" eye while typing or after pasting, next to ours. Edge's eye is now hidden on every password box; ours still works. Where: end of `assets/css/style.css`.
  * Checked: 6 new automated checks (section *QA round 3*). The suite is now **259 of 259** with GD (257 without).
* **Live site:** upload `admin/booking.php`, `includes/booking-functions.php`, `includes/login-form.php`, `includes/contact-form.php`, `booking.php` and `assets/css/style.css`. No database change.

---

## v1.4.3: Group 4 submission document, screenshots renumbered, responsive shots (Dec 8–10, 2026)

Branch: `manzon` (Manzon, PM). Docs and screenshots only; no application code changed.

### Dec 8–9: Group 4 submission document
* **New:** `docs/Group 4 Party Needs Rental Management System.md`, the class submission document, checked item by item against section V of the project guideline (name, purpose, users, problem; features; user and admin functions; screenshots; database, tables, ERD; live link; source, SQL export, setup; demo accounts; minimum functionality checklist).
* Rewritten in plain language from the group's earlier draft, with outdated facts fixed: 20 tables (was 13), 242/244 checks (was 126), 12 admin tabs / 15 pages, the real fonts (Cormorant Garamond and Jost), the live URL, and v1.4 features that the draft still listed as future work (payment screenshots, return check, password reset, packages, Settings). Full data dictionary for all 20 tables, taken from `db.sql`.
* Diagrams and screenshots are marked `(DIAGRAM HERE: …)` / `(SCREENSHOT HERE: file.jpg)` so they can be pasted into the group's formatted Google Docs copy.
* **Checked:** no template placeholders or old figures left (searched for "Placeholder", "13 tables", "126", "Fraunces", "admin123"); table columns compared with `db_setup/db.sql`.

### Dec 10: Screenshots renumbered, login/sign-up and responsive shots
* **Renumbered** `docs/screenshots/` to follow page order: public 01–04, customer 05–13, admin 14–24, responsive 25–33 (files moved with `git mv`, so their history is kept). Old → new: 03→05, 19→06, 14→07, 04→08, 05→09, 06→10, 07→11, 17→12, 22→13, 08→14, 16→15, 09→16, 18→17, 21→18, 10→19, 11→20, 12→21, 15→22, 20→23, 13→24. Older entries in this log keep the old numbers.
* **New shots:** 03 login, 04 sign-up, and 25–33: the homepage at 2560, 1440, 1024, 768, 425, 375 and 320px (browser device toolbar, full page), plus the menu button at tablet and phone size. The responsive captures were saved at 1× (about 77 MB of originals down to about 3 MB).
* `docs/SCREENSHOTS.md`: rewritten in the new order with a *Responsive design* section; `docs/PROJECT-STATUS.md`: "Shot" references updated (login/sign-up added to 1.2.1, 33 screenshots in 1.7.2).
* **Group 4 document:** screenshot markers use the new numbers; new section **IV.3 Responsive Design** (sizes table + markers); V.3 has a table showing the demo passwords for the **live site** and a **local copy** (live admin password left as a blank, filled in only in the submitted copy).
* `docs/PROJECT-STATUS.md` now follows the GitHub Projects board: new **1.6 Frontend & UI/UX Refinement** (#24, with 1.6.1 #25 and 1.6.2 #26); documentation renumbered from 1.6 to **1.7** (#21, #22, #23); every card shows its issue number; 17 work packages. `SYSTEM-OVERVIEW.md` and `SCREENSHOTS.md` point to the new numbers (1.7.1, 1.7.2).
* `README.md`, `GETTING-STARTED.md`: demo accounts now say which password works locally and which on the live site. The live admin password is kept out of the repository on purpose.

---

## v1.4.2 — Show/hide password, missing fields in red, docs sync (Dec 8, 2026)

Branch: `manzon` (Manzon, PM). Two QA suggestions from the second tester, plus the repository docs brought up to date.

### Show/hide password and red missing fields (commit `bd21c30`)
* **Show/hide password:** every password box (Login, Sign up, Change password, Reset password) gets an eye button that switches it between hidden and visible. Keyboard-accessible, labelled *Show/Hide password*; what the form sends doesn't change. Where: end of `assets/js/script.js`, CSS block at the end of `assets/css/style.css`.
* **Book now:** on Submit, each missing or invalid field (event date, type of event, guests, venue address, setup/start/end times) and its label turn red, next to the existing *Please fix the following* list. The red clears as soon as the field is changed (picking a date on the calendar clears it too). "Add at least one rental item or service" stays a message only. Where: submit check in `assets/js/booking.js`, CSS block at the end of `style.css` (2px red line, also while the box has focus).
* **Checked:** 244/244 automated checks; by hand on local and on the live site after the FileZilla upload (Dec 8).
* **Note for the team:** migration 006 creates the `packages` tables but adds no packages, so a local database upgraded with migrations shows no quick-start packages on Book now. Add them in Admin → Inventory → *Event packages*, or copy the 3 starter packages from `db.sql`'s `INSERT INTO packages / package_items / package_services` (back up first).

### Docs sync
* `docs/PROJECT-STATUS.md`: 242/244 checks; site live since Dec 6 (WBS 1.5.2 no longer "pending the hosting account"); 20 tables; migrations 001–007; v1.4 features and the QA workbook added to their work packages.
* `GETTING-STARTED.md`: 20 tables, 242 checks, correct folder name in the 404 example; 13 new checklist items for v1.4 (packages, red fields, eye icon, forgot password, inquiry replies, voids, return check, Next step bar, Settings, blocked-date warning).
* `docs/SYSTEM-OVERVIEW.md`: removed the duplicate `settings` / `password_resets` / `booking_returns` entries (details merged into one copy each); documented the inquiry reply columns (007); ERD now shows all 20 tables.
* `README.md`: GD count, 20-table list, show/hide password and red fields in the features table.
* `docs/SCREENSHOTS.md` + `docs/screenshots/`: 4 new v1.4 shots: 19 event packages, 20 Admin → Settings, 21 return & condition check, 22 inquiry replies (local demo data).

---

## v1.4.1 — Live on InfinityFree, QA workbook merge, deployment notes (Dec 6–7, 2026)

Branch: `manzon` (Manzon, PM). No application code changed.

### Dec 6: QA workbook and deployment
* **QA workbook:** merged the first tester's later results (from his own copy, Dec 5) into `docs/qa/QA-Workbook-v3.xlsx`: TC-017/018 pass; TC-019 (phone "12" and symbols) and TC-020 (101-character name gave HTTP 500 with a database error) failed on Dec 3 and pass on v1.4. His BUG-003/004 are folded into BUG-004; his BUG-005 (oversized name) added and closed after a check on local v1.4 ("One of your fields is too long", nothing saved).
* **Deployed:** https://romerospartyneeds.infinityfreeapp.com on InfinityFree's free plan. `db-live.sql` imported into the host's database; files uploaded with FileZilla; `includes/db.local.php` created on the server only. Admin → System: **0 problems**, 2 expected warnings (no contact details set yet; outgoing email in log mode). Demo admin password changed on the live site (given in the submission, not in the repo).
* **Host fixes (server copies only):** InfinityFree rejects `Options -ExecCGI`, so `assets/uploads/.htaccess` and `private-uploads/.htaccess` showed an *".htaccess error"* page; changed to `Options -Indexes` on the server. `db_setup/` on the server holds only its `.htaccess`. Checked by hand: `includes/db.local.php` and `private-uploads/…` give **403**, `nopage.php` shows the site's 404 page, HTTPS on.

### Dec 7: Docs
* `docs/DEPLOYMENT.md`: live URL; InfinityFree notes (vPanel password for FTP and MySQL, `sqlXXX.infinityfree.com` host); FileZilla steps (`ftpupload.net`, hidden files, `/htdocs`, 2 simultaneous transfers, reconnects, non-sponsored installer); upload list without SQL files or `mail.log`; email limits on InfinityFree; demo accounts for the class submission vs. real use; troubleshooting row for the `-ExecCGI` error; live checks for 403 and 404.
* `README.md`: live URL; test count corrected to 242 (244 with GD).

---

## v1.4 — Hardening, operations, settings, design pass & QA round 1 (Dec 3–5, 2026)

Branch: `romerojohndavidbranch` · Shared release developed alongside Claude (`AGENTS.md`).

### Logic, hardening & new features (Gemini)

#### 1. Hardening & data-integrity fixes (Tier 1)
* **Payment proof edge cases (`admin/booking.php`, `booking.php`, `includes/booking-functions.php`):** Added `formnovalidate` on the admin proof *Reject* button so proofs can still be rejected when balance is ₱0; made customer `withdraw_proof` atomic inside a transaction with `FOR UPDATE` + `AND status = 'pending'` so it can never delete a just-accepted proof; wrapped `proof` upload count checks and `review_payment_proof()` in transactions with `try/catch` rollback; escaped `proof_badge()`.
* **Booking edit integrity (`book.php`, `admin/booking.php`):** Editing now preserves locked-in prices (`unit_price` / `price`) and hidden (`is_active = 0`) items/services already on the booking, re-verifies live status inside the transaction (`FOR UPDATE`), locks selected catalog rows first (`lock_booking_resources()`) to prevent InnoDB empty-range gap-lock deadlocks, blocks reducing `total_amount` below `amount_paid`, and blocks rescheduling earlier than linked scheduled appointments.
* **Timezone & financial accuracy (`includes/db.php`, `admin/index.php`, `admin/calendar.php`, `admin/appointments.php`, `admin/inventory.php`, `admin/services.php`):** Syncs MySQL session timezone (`SET time_zone = '+08:00'`) with PHP's `Asia/Manila`; wraps manual payments, inventory/service capacity edits, and appointment reopens in transactions; includes unpaid `completed` bookings in Dashboard *Outstanding balance*; includes `completed` bookings in the Calendar day-plan truck load list; updates existing block reasons via `ON DUPLICATE KEY UPDATE`.
* **Input, privacy & session hardening (`includes/functions.php`, `includes/login-form.php`, `includes/signup-form.php`, `includes/contact-form.php`, `logout.php`, `api/availability.php`, `api/slots.php`):** `post_str()` / `post_raw()` / `old()` safely handle array `$_POST` payloads without PHP 8 warnings/TypeErrors and preserve `<` text without `strip_tags()`; hides internal `blocked_dates.reason` from non-admins in availability/slots APIs; expires session cookie on logout; adds hidden honeypot (`honeypot_field()`) on public contact, signup and forgot-password forms; bumps `users.session_version` on password changes/resets to invalidate old sessions immediately.

#### 2. New business features (Tier 2)
* **Audit-safe payment voiding / refunds (`admin/booking.php`, `includes/booking-functions.php`):** Admins can void a recorded payment with a required reason (`payments.voided_at`, `voided_by`, `void_reason`). Voided payments stay visible as struck-through audit records on the admin page and timeline, while excluded from balances, Dashboard totals, customer totals and Reports/CSV exports.
* **Post-event equipment return & condition check (`admin/booking.php`, `booking_returns`):** On/after the event date (for confirmed or completed bookings with rentals), admins can log returned, damaged and missing counts, optional damage/loss fees, and optionally deduct lost/broken units from `inventory_items.total_quantity` (guarded against `max_future_reserved()`).
* **Admin → Settings (`admin/settings.php`, `settings` table):** Manage `BUSINESS_PHONE`, `BUSINESS_EMAIL`, `BUSINESS_ADDRESS`, `BUSINESS_FACEBOOK`, `PAYMENT_DETAILS`, `DELIVERY_FEE`, `DOWN_PAYMENT_RATE`, `MAX_BOOKINGS_PER_DAY`, `MIN_LEAD_DAYS`, and `CANCEL_CUTOFF_DAYS` from the browser without editing `includes/config.php` (`business_contacts()` remains the single source for templates).
* **Self-service password reset & dev mailer (`forgot-password.php`, `reset-password.php`, `includes/mailer.php`, `password_resets`):** One-time SHA-256-hashed 60-minute reset tokens with neutral anti-enumeration UX, per-account rate limiting, and non-blocking booking/payment email notifications. When `$mail_enabled` is false locally, outgoing emails log to `private-uploads/mail.log` (git-ignored and `.htaccess`-blocked) for testing.
* **Event Packages (`admin/packages.php`, `book.php`, `assets/js/booking.js`, `packages` / `package_items` / `package_services`):** Reusable quick-start presets managed from `Admin → Inventory → Event packages` (keeping the 12-tab admin bar unchanged). Customers can apply a package in one click on `book.php` (or via `?package=<slug>`), automatically filling event type, guest count, rentals (clamped to live availability) and available services, with estimated totals computed live from current catalog rates.

#### 3. Logic, JS & admin ergonomics (Tier 3)
* **Services → Book date handoff (`assets/js/services.js`, `book.php`):** *"Book this date →"* passes `?date=YYYY-MM-DD` and pre-selects it on the booking form.
* **JS race & UX fixes (`assets/js/booking.js`, `services.js`, `appointment.js`, `includes/footer.php`):** Request sequence counters ignore out-of-order AJAX responses; `RPN.today` avoids UTC month drift; delivery preview matches backend for ₱0 items; submit label restores on browser Back; `.fail()` error handling added everywhere; one-click *"Fill suggested chairs & tables"* helper on `book.php`.
* **Admin efficiency (`admin/bookings.php`, `admin/appointments.php`, `admin/inquiries.php`, `admin/customers.php`, `admin/users.php`, `admin/calendar.php`):** Added *"Proofs to check"* (`?view=proofs`) filter pill, preserved `view` in the bookings filter form, added *Print day plan* button on Calendar, and rolled out 50-per-page pagination across Appointments, Inquiries, Customers and Accounts.

#### 4. Database & verification
* Migration `db_setup/migrations/005_v14_operations_and_settings.sql` adds `settings`, `booking_returns`, `password_resets`, `users.session_version`, `payments.voided_*`, and composite unique keys on `booking_items` / `booking_services`.
* Migration `db_setup/migrations/006_event_packages.sql` adds `packages`, `package_items`, and `package_services` (with 3 demo presets seeded in `db.sql` / `db-live.sql`: *Birthday Essentials*, *Debut Celebration*, *Garden Wedding*).
* `db.sql`, `db-live.sql`, `clear-demo-data.sql` and `admin/system.php` updated (20 tables, 5 performance indexes).
* Added automated test section *"Hardening, voids, returns, settings & password reset (v1.4, Gemini)"* in `tests/run-tests.php` (**207** checks total with GD; 35 new v1.4 checks).

### Design pass (Claude)

* **Phones:** admin tables with 5+ columns (Bookings, Customers, Inventory, Appointments, dashboard schedule, return check) turn into one card per row with the column names as labels (`script.js` adds `data-label`; without JS they scroll). Item lists (Qty / Price / Subtotal) hide the unit price so the subtotals and Total stay on screen. Admin filter rows stack neatly; the calendar's "1/4" count sits under the day number.
* **Print:** the admin bar never prints; with a day open on the Calendar, only the day plan, truck load list and service teams print (Gemini's *Print day plan* button).
* **Details:** square report bars; the Services rental grid handles 5+ categories; booking-form steps numbered "01–04" like Home; arrow cue on the account shortcut cards; all 12 admin tabs fit one row at 1200px+; `.time-row` fields line up when a label wraps; small notes in panel headings use the body font; dates in panel headings use lining figures.
* **Tests:** the test runner's restore now also drops tables the backup didn't have (a newer `db.sql` used to leave empty tables behind).

### QA round 1: the group's testing notes (Claude, Dec 5)

Each note from the QA document, what was wrong, and what changed. All covered by the new test section *"QA round 1"* (30 checks).

| # | QA note | Cause | Fix |
|---|---|---|---|
| 1 | Contact: a past event date and letters in the phone number were accepted | No date or phone rule on the contact form | Date picker starts at today and the server refuses past dates; the phone field drops letters as you type and the server checks it. One shared rule, `valid_phone()` / `PHONE_PATTERN` (7–15 digits, spaces, dashes, brackets, leading +), now used by Contact, Sign up, My account and Admin → Accounts |
| 2 | Inquiry marked "Replied": where does the customer see the reply? | "Replied" was only a status; there was nowhere to write the reply | Admin → Inquiries has a **Write a reply** box. The reply is saved (migration **007**), emailed to the sender, and shown under **My account → Your messages**, including messages sent from Contact before the customer logged in (same email). *Mark replied (answered elsewhere)* stays for phone / Messenger answers |
| 3 | How is a booking confirmed, or marked Completed? | The buttons were on the booking page, unlabelled; *Mark completed* was greyed out before the event date with only a hover tooltip | A **Next step** bar on each booking says what it's waiting for and when (e.g. "You can mark it completed on or after the event date, December 11"). The Bookings list has a **Next step** column (*Review & confirm*, *Check 1 payment proof*, *Mark completed*, *Complete after Dec 11*) and a one-line hint |
| 4 | Only one payment proof shows; must the first be confirmed before the next? | Not a bug: every waiting proof is listed with its own Accept / Reject. Tested with 3 waiting proofs, accepting the newest first | The booking page now says "check them in any order"; the dashboard links each proof directly and says how many more are waiting |
| 5 | Choosing the customer from a long dropdown | A plain `<select>` of every account | **Booking for** is a search box: type part of a name or email and pick from the suggestions, or type the email. Unknown names get a clear message. *Admin → Customers* has a **+ New booking** link per customer (`book.php?customer=ID`) |
| 6 | What happens to a booking on a date that gets blocked? | Blocking only stops new bookings; existing ones stay. That was said in a message that faded after 6 seconds | Blocking a day that has bookings asks first; afterwards the admin lands on that day's plan, which lists the bookings still scheduled and what to do (contact, move, or cancel). The booking page shows the same warning |
| 7 | Entered 100 guests, saved 96, then 99, then 100 | The server saves exactly what the browser sends (tested). The guests box was a number spinner: with the cursor in it, scrolling the page with the arrow keys, touchpad or wheel (in browsers that do this) nudges the number down | Guests is now a digits-only text box (`inputmode="numeric"`), which arrow keys and scrolling can't change (the GOV.UK design system's advice for counts). The booking summary shows "100 guests" before you submit; "100abc" is refused instead of read as 100; the timeline records what changed ("guests 100 → 120", times, venue). Rental quantity boxes also stop reacting to the wheel. Same changes on the admin's *Schedule & venue* form |

* **Database:** `db_setup/migrations/007_inquiry_replies.sql` adds `inquiries.reply`, `replied_at`, `replied_by` (nullable; no rows changed). `db.sql` / `db-live.sql` updated; `admin/system.php` checks the new column. Applied to the local database with `tests/apply-migration.php` (backup first), along with 005 and 006.
* **Verified:** `C:\xampp\php\php.exe -d extension=gd tests\run-tests.php --reset`: **244 of 244 passed**, data restored afterwards. Screenshots on demo data (desktop 1366px and phone 390px) of every changed screen.

### QA sync & final check (Manzon, PM, Dec 5)

Branch: `manzon` (= `romerojohndavidbranch` + 1 commit). Brought both testers' findings together and closed the ones QA round 1 didn't cover (it handled the second tester's notes only).

* **Combined QA workbook (v3):** the first tester's workbook (same sheets and results) plus the second tester's notes, a *Priority* sheet, a *Scope* column (Must run / Optional / Automated / Postpone / Developer) so testers only run what sign-off needs, test cases for payment proofs (TC-171–176) and v1.4 features (TC-181–188), and Romero's answers to the 7 notes. Saved as `docs/qa/QA-Workbook-v3.xlsx`.
* **`docs/` blocked from the browser:** new `docs/.htaccess` (same deny rule as `tests/` and `db_setup/`), so the QA workbook (demo logins, local database name), changelog and screenshots can't be downloaded from the live site. Nothing on the site links to `docs/`; the files still open normally on GitHub and in the editor.
* **Back after logout (first tester's BUG-001):** v1.4 already expires the session cookie; pages the browser restores from its back/forward cache now reload, so the server sends logged-out visitors to the login page (`assets/js/script.js`, one block appended at the end; no existing lines changed).
* **404 page shows server versions (BUG-002):** already fixed in v1.3; checked again on v1.4 (`/nopage.php` shows the site's own page, no Apache/PHP versions). Closed.
* **Final check:** all 4 bugs closed; smoke test 12 of 12; the 7 notes, payment proofs and v1.4 features passed through the automated checks above, plus a manual check of contact, guests and Back after logout. *Admin → Settings* with blank or negative values (TC-184) left as an optional live-site spot check.
* **Local database:** migrations 005–007 applied with `tests/apply-migration.php` (backup first).
* **Verified:** `C:\xampp\php\php.exe tests\run-tests.php --reset`: **242 of 242 passed** (the 2 GD photo checks need `-d extension=gd`), data restored afterwards.

---

## v1.3 — Design merge finished + customers send payment screenshots (Dec 3, 2026)

Branch: `romerojohndavidbranch` (main left as it is) · Tests: **170 of 170 passing** (172 with PHP's GD extension on; 36 new) · No new PHP warnings.

### 1. Finishing the design merge
The three "to improve next" items from v1.2, plus a few loose ends found while reviewing every page.

| What | Before | Now |
|---|---|---|
| **Sharper full-width photos** | Hero slides and page headers used the 1200 px copies from v1.1, blurry on big or high-density screens. Two header photos were portrait, scaled up to fill a wide band | Larger copies in `assets/img/hero/` made from the original uploads (1920 px for the two event photos, the full 1440 px banquet hall, landscape crops for the two poolside photos). `wide_photo('name.jpg')` prints `src` + `srcset` + `sizes`, so phones still get the small file and big screens the sharp one |
| **Contact details** | Footer had a placeholder comment | New settings in `includes/config.php`: `BUSINESS_PHONE`, `BUSINESS_EMAIL`, `BUSINESS_ADDRESS`, `BUSINESS_FACEBOOK`. Each one that's filled in shows in the footer (every page) and on the Contact page. **Left empty on purpose** (no made-up numbers); Admin → System shows a warning until one is set |
| **Mistyped addresses** | Apache's plain "Not Found" page | `404.php`, the site's own "Page not found" (solid navbar, same design as the other error pages). A rewrite rule at the end of `.htaccess` sends missing pages there; real files are untouched, and missing images/CSS still get a short plain 404. Works in any folder, unlike `ErrorDocument` |
| **Slideshow** | Moved every 6.5 s with no way to stop it | Round **pause / play** button next to the slide dots (needed for accessibility when something moves on its own). Hidden when the visitor's device asks for reduced motion (nothing moves then). The slideshow also pauses while the tab is in the background |
| **Booking slip printing** | Printed the "← My bookings" link and the title's gold rule | Hidden on paper, along with the new upload form and screenshot thumbnails |
| **Tables on phones** | The items table on a booking ran off the right edge | Wide tables scroll inside their panel |
| **Leftover CSS** | Rules for things no page uses any more | Removed `.awning`, `.nav-user` and three unused colour aliases (`--cream`, `--teal`, `--teal-dark`); checked with a script that every remaining class is used |

### 2. New feature: customers send a payment screenshot
Most customers pay the down payment by GCash or bank transfer and then send the screenshot in chat. Now it goes straight onto the booking.

**Customer** (booking page): *"Paid by GCash or bank transfer? Send us the screenshot"* opens a short form: amount (pre-filled with the down payment, or the balance after the first payment), GCash / bank transfer, date paid, reference no., note, and the screenshot (JPG/PNG/WebP, ≤ 2 MB). The proof then shows as **Waiting for review**, **Accepted** or **Not accepted** with the admin's reason. A waiting proof can be removed. If `PAYMENT_DETAILS` is set in `config.php` (GCash number, bank account), it's shown above the form.

**Admin**: the dashboard has a **Payment proofs to check** card and list. On the booking, each proof shows the screenshot (click for full size), the claimed amount, method, reference and note, with:
* **Accept & record payment**: creates the payment with the method and reference copied over (the amount can be corrected first; never more than the balance). Payment status becomes partial/paid as usual.
* **Reject**: needs a reason, which the customer sees on their booking.

Both write to the booking's timeline.

**Rules and safety**
* Only GCash / bank transfer (cash is recorded by hand as before), amount > 0 and ≤ balance, date not in the future (≤ 90 days back), at most 3 waiting per booking, no proofs for cancelled or fully paid bookings.
* Screenshots show names and account numbers, so they are **not** in the public uploads folder: they go to `private-uploads/proofs/`, which `.htaccess` blocks completely. `proof.php?id=` shows one only to the booking's owner or an admin (404 for anyone else, never cached).
* Same upload checks as admin photos (real image content, random file name, shrunk if GD is on).
* Accepting locks the booking and the proof, so two admins clicking at once can't record the money twice.
* Demo data: Maria's debut has one proof waiting (`private-uploads/proofs/demo-receipt.png`, an image clearly labelled "SAMPLE ONLY · DEMO DATA").

### Database
* New table `payment_proofs` (data dictionary in [SYSTEM-OVERVIEW.md](SYSTEM-OVERVIEW.md#payment_proofs-payment-screenshots-sent-by-customers-v13)).
* `db_setup/migrations/004_payment_proofs.sql` for existing databases (only adds the table). **Your local database already has it** (applied on Dec 3 after a backup; your bookings and accounts were not touched).
* `db.sql` / `db-live.sql` (regenerated) include the table and the demo proof; `clear-demo-data.sql` clears proofs too. `db-live.sql` and `clear-demo-data.sql` were checked on scratch databases (14 tables; nothing left but the admin and the catalog).

### Verified
* **170 / 170** tests, two new sections:
  * *Finishing the design merge* (7): 404 page and status code (also inside `/admin`), plain 404 for missing images, `srcset` on the slides and headers, pause button, footer contact block only when set.
  * *Payment proofs* (29): form shown; missing file, fake image, amount over the balance, future date and cash refused; saved as waiting in the private folder with a timeline entry; direct file link 403 and folder listing blocked; `proof.php` for guest (login), owner (image, `no-store`), another customer (404) and admin; dashboard card; reject needs a reason; accept over the balance refused; accept records the payment with method and reference; can't be recorded twice; accepted proof can't be removed; rejection reason shown to the customer; waiting proof removed with its file; limit of 3; no form on a fully paid booking; System check green.
* Every new or changed screen checked in screenshots at desktop and phone width, including the print view (print media emulated) and the contact block with sample values (put back to empty afterwards).
* `docs/screenshots/` retaken on the demo data (two new: 17, 18). The real database was backed up first and restored afterwards; checksums of all 14 tables identical.

### Files
* **New:** `404.php`, `proof.php`, `private-uploads/` (`.htaccess`, `proofs/.gitkeep`, `proofs/demo-receipt.png`), `assets/img/hero/*.jpg`, `db_setup/migrations/004_payment_proofs.sql`, `docs/screenshots/17-…`, `18-…`
* **Changed:** `booking.php`, `admin/booking.php`, `admin/index.php`, `admin/system.php`, `includes/config.php`, `includes/functions.php` (`wide_photo()`, `business_contacts()`, upload helpers take a folder), `includes/booking-functions.php` (proof helpers, `review_payment_proof()`), `includes/footer.php`, `index.php`, `about.php`, `services.php`, `contact.php`, `assets/css/style.css`, `assets/js/script.js`, `.htaccess`, `.gitignore`, `db_setup/*.sql`, `tests/run-tests.php`, docs

### Still open
* Fill in the real contact details and `PAYMENT_DETAILS` in `includes/config.php` (Admin → System reminds you).
* The About page story is still Tomas's placeholder text.
* Customers aren't notified by email or SMS when a proof is accepted or rejected; they see it the next time they open the booking.

---

## v1.2 — Tomas's frontend design, across the whole system (Dec 3, 2026)

Branch: `romerojohndavidbranch` · Merged: `FRONTEND` (Tomas, commit `1c76d95` "Frontend Initialization") · Tests: **134 of 134 passing** (8 new) · No new PHP warnings.

Tomas's redesign (black + gold, Cormorant Garamond headings, Jost body text, see-through navbar, full-bleed photo slider, editorial sections) is now the look of **every** page: public pages, the booking pages, the customer account and the admin panel. Nothing the system could do before was removed.

### Taken as-is from Tomas's design
Design tokens and fonts, navbar (see-through over photos, black once you scroll), hero slider, "Be a guest at your own party" intro, the dark "What we do" tiles, gallery, "Get in touch" marquee, page headers with photos, numbered rental grid, professional-services cards, About page (story, numbers strip, partner section), gold CTA bands, underline form fields, and the four-column footer.

### Where the design and the system didn't line up, and the workaround
| Blind spot | In the FRONTEND branch | What the system needs | What was done |
|---|---|---|---|
| Services page | Fixed text for 4 rental groups and 3 services | Prices, stock and services come from the database; customers check a date | His layout, filled from the database: the numbered rental grid lists the categories (each links to its prices); a new **price list** section in the same style (number, name and photo on the left, items with stock and price on the right) with a **"Check a date"** card; service cards show the price and "Available on this date" |
| Navbar | "Inquire Now" button, Log in / Log out | Book now, plus a menu for My bookings, appointments, the admin dashboard and Log out | His gold outline button now says **Book now** (Contact stays in the menu). Logged-in users get a black and gold **account menu** under their first name |
| Pages without a photo header | n/a (all his pages start with a dark header) | Admin and error pages start straight with content, and the see-through navbar would cover it | These pages get a **solid navbar** that takes its own space (`$solidNav` → `body.nav-solid`) |
| Messages ("Booking saved", errors) | n/a | They used to sit at the top of the page, which the floating navbar now covers | Shown as small **notes under the navbar** (at the bottom on phones). Success notes fade out; errors stay until closed |
| Footer | Used `$isLoggedIn` (never set by the system) and relative links (broken inside `/admin`) | Works on every page, for guests, customers and admins | Same footer, using the login helpers and `url()`. The Account column lists My bookings, Book an appointment, Admin dashboard (admins) and Log out |
| Form scripts | Separate validators for contact, login and signup | One validator for all forms (`.js-validate`, incl. "confirm password") | Kept the system's validator; added his navbar, slider and scroll-reveal scripts |
| Sign-up success | "Account created! You can now log in" | New customers are logged in and sent on to what they were doing (e.g. booking) | Kept the system's flow, with his alert styles |
| Home page | Buttons to Services and Our story | Online booking is the main action | Hero buttons: **Book your event** + See rentals & services. New **"How booking works"** section in his style (numbered columns like his rental grid) |
| CTA bands (Services, About) | "Get in touch" only | Booking online | **Book now** + Get in touch |
| Booking form, booking details, My bookings, appointments, admin panel, reports, error pages | Not in the branch | All of them | Restyled to his design (details below) |

### The system's own screens, restyled to match
* Square corners, hairline borders and white "paper" cards on ivory, as in his contact form; gold top edge on the key boxes (booking summary, dashboard numbers, quick actions).
* Cormorant headings for panels, page titles and prices; small tracked uppercase labels for table headers, badges and tabs.
* Underline inputs everywhere, including drop-downs (custom gold arrow). Checkboxes, radios and photo pickers keep their own look.
* Status badges retuned to the palette: **confirmed** is ink with gold (it reads as "locked in"); pending is soft gold, paid/completed muted olive, unpaid/new muted brick, cancelled grey. The booking calendar uses the same tints.
* Admin: black navbar + charcoal tab bar with gold tabs; Reports chart in deep gold.
* Ghost buttons: his ivory version stays on dark areas; on light pages they become ink outlines (and black on the gold CTA bands).
* Numbers: Cormorant's old-style figures made "1" look like "I" in data, so stats, prices, dates and references use lining figures.
* Favicon redrawn in black and gold; browser theme colour black.

### How `style.css` is organized now
1. **Part 1: Tomas's stylesheet, unchanged.** His future changes can be merged with little friction, and changing a colour token at the top changes the whole system.
2. **Part 2: "SYSTEM COMPONENTS"**: the older token names used by the booking/admin styles (`--teal`, `--marigold`, …) are mapped onto his palette, followed by every booking, account and admin component.

### Verified
* **134 / 134** automated tests (`tests/run-tests.php`), with a new section **"Design merge"**: slider hero and booking buttons on Home, guest/customer/admin menus, solid navbar on admin and error pages, and the ids `services.js` needs on every item and service. Your data is backed up and restored as usual.
* `php -l` on every PHP file; no new warnings in the Apache error log.
* Every public, customer and admin page checked in screenshots at desktop and phone width (menu open, account menu open, toasts, booking form with items picked).
* `docs/screenshots/` retaken in the new design using the demo data. The real database was backed up first and restored afterwards; checksums of all 13 tables were identical.

### Files
* **Conflicts resolved:** `index.php`, `services.php`, `about.php`, `contact.php`, `login.php`, `signup.php`, `includes/header.php`, `includes/footer.php`, `assets/css/style.css`, `assets/js/script.js`
* **Also changed:** `book.php`, `booking.php`, `account.php`, `appointment.php` (dark page header), `includes/functions.php` (error pages use the solid navbar), `assets/js/services.js`, `assets/img/favicon.svg`, `tests/run-tests.php`, `docs/screenshots/*`, docs
* **No changes to** the database, booking rules, prices or statuses.

### To improve next (with Tomas)
* Photos were resized to 1200 px in v1.1; the full-width hero could use 1920 px versions for large screens.
* The footer's address / phone / email (his placeholder) and the About story (placeholder text) need the real details.
* Mistyped URLs still show the server's plain "Not Found" page; a styled one needs an `ErrorDocument` line for the live host's folder.

---

## v1.1.1 — Tests no longer erase your data (Nov 25, 2026)

**What went wrong:** the test runner used to reset the database to the demo data before *and after* every run. On Nov 24, an account and a booking entered by hand in the browser (13:07–13:09) were erased by the test runs at 13:29 and 23:11–23:24. MySQL's change log is off in XAMPP, so they couldn't be recovered.

**Fix** (`tests/run-tests.php`):
1. Before touching anything, the whole database is saved with `mysqldump` to `tests/backups/before-tests-<date_time>.sql`. If the backup fails, the run stops and nothing is changed.
2. The tests run on a fresh copy of the demo data, as before.
3. Afterwards the backup is restored, so the database is exactly as it was. This also happens if a test crashes half-way (shutdown handler). The backup file is kept, so an interrupted run (Ctrl+C) can be undone by importing it in phpMyAdmin.
4. `tests/backups/` is git-ignored (it contains real data) and already blocked from the web by `tests/.htaccess`.

**Verified:** added a marker account, took a checksum of all 13 tables, ran the full suite (126/126 passed), and the checksums were identical afterwards with the marker account still there.

**Also seen on Nov 25:** XAMPP's MySQL stopped twice (closing the window that started it ends the process). While it's stopped, every page shows the "Database connection failed" page; that's why two logins that morning got an error. Start MySQL from the XAMPP Control Panel and keep the panel open, or leave it running in the background.

---

## v1.1 — Optimization, reports & hardening (Nov 24, 2026)

Branch: `romerojohndavidbranch` · Tests: **126 of 126 passing** (128 of 128 with PHP's GD extension on) · No new PHP warnings in the Apache log.

### At a glance

| Area | What changed | Result |
|---|---|---|
| ⚡ Speed | Availability queries rewritten; photos resized; browser caching + compression; lazy-loaded images; parallel AJAX | Site photos **2.75 MB → 1.6 MB (−42%)**; availability does one pass over the date's bookings instead of one subquery per item |
| 📊 New: Reports | **Admin → Reports**: monthly booked value vs. collected, top rental items, services, event types, CSV downloads | Answers "how did we do this year?" without a spreadsheet |
| 📄 New: Export | **Admin → Bookings → Export CSV** (respects filters) + 50-per-page pagination | No more silent 300-row cap; data opens straight in Excel / Google Sheets |
| 🛡️ Hardening | Security headers, friendly 400/500 pages, double-submit guard, safer URL handling, CSV formula protection | Fewer ways to break or misuse the site; errors look like part of the site |
| 🗄️ Database | Two new indexes (migration `003`), System check now checks indexes and GD | Dashboard + Reports stay fast as bookings pile up |
| ✅ Tests | 25 new automated checks (+2 when GD is on) | 101 → 126 |

### 1. Performance optimizations

**Availability engine** (`includes/booking-functions.php`)
* `get_item_availability()` and `get_service_availability()` used to run a separate sub-query **for every item / service**. Now the date's active bookings are found once (via the `event_date` index), summed per item, and joined to the list.
* These two functions power the booking form, the availability API, the Services page, inventory, reschedule/restore checks, so every one of those got faster.
* **Proof it's still correct:** a new test compares the optimized numbers with a plain "add up every booking" count for every item and service, plus the "exclude this booking" case used when editing.

**Images**
* The 10 photos in `assets/img/` were up to 2048 px and 580 KB each but never shown wider than ~600 px. They were resized to max 1200 px (still sharp on high-DPI phones), saved as progressive JPEG: **2,750 KB → 1,607 KB**.
* Below-the-fold images on Home, About and Services now use `loading="lazy"` + `decoding="async"`, so the first screen appears sooner.
* **Uploaded photos** are automatically scaled down to 1600 px (`UPLOAD_MAX_SIDE` in `config.php`) by the new `shrink_image()` in `includes/functions.php`, keeping PNG/WebP transparency. A 4000 px phone photo becomes a few hundred KB. This needs PHP's GD extension (on at most hosts; off by default in XAMPP, where photos are simply kept as-is). Admin → System shows whether it's on.

**Browser caching & compression** (root `.htaccess`)
* `mod_deflate` compresses HTML/CSS/JS/JSON; `mod_expires` + `Cache-Control` let browsers keep CSS/JS/images for 30 days.
* New `asset()` helper adds `?v=<last-modified time>` to `style.css` and the scripts, so a changed file is picked up immediately even with long caching.
* All rules sit inside `<IfModule>`, so they switch on where the host has the modules and are harmless where it doesn't (XAMPP ships with them off).
* `preconnect` hints to the Bootstrap / Google Fonts CDNs so CSS and fonts start downloading earlier.

**AJAX endpoints** (`api/availability.php`, `api/calendar.php`, `api/slots.php`)
* Release the PHP session lock right after reading the login, so the booking page's calendar + availability requests run **in parallel** instead of one after the other.
* `Cache-Control: no-store` so a browser or proxy never shows yesterday's stock.

**Queries**
* Dashboard "Collected this month" now filters `paid_at` by a date range (can use an index) instead of `DATE_FORMAT(paid_at)` (can't).
* New indexes: `payments(paid_at)` and `inquiries(status, created_at)`. Already in `db.sql`; existing databases get them from `db_setup/migrations/003_report_indexes.sql`.

### 2. New: Admin → Reports (`admin/reports.php`)

* **Year picker** (any year that has bookings or payments).
* **Headline numbers:** events booked, booked value, collected, average per event, cancellation rate.
* **Booked value by month** column chart: hover or tab onto a month for the exact amount, events and money collected. The busiest month is labelled, and a **"Show as a table"** view has every number (for printing and screen readers).
  * *Booked value* counts bookings in the month of the **event** (cancelled ones left out).
  * *Collected* counts payments in the month they were **received**.
* **Top rental items:** units, events and rental income with inline bars. **Hosts & organizers** and **Events by type** tables.
* **Downloads:** *Monthly summary CSV* and *Payments CSV* (every payment with booking, customer, method, reference and who recorded it), ready for the family's books.
* Works on phones (bars give way to figures on small screens).

### 3. New: bookings export & pagination (`admin/bookings.php`)

* **Export CSV** downloads every booking matching the current filters (status, search, dates, customer) with schedule, customer contact, venue, status, totals, paid, balance and payment status.
* The list now shows **50 per page** with *Showing 1–50 of N* and Previous/Next (the old page silently stopped at 300 bookings). The total count is shown next to the title.
* Shared helpers in `includes/functions.php`: `csv_download()` (UTF-8 with BOM so names like *Peñaflor* open correctly in Excel) and `pagination_links()`.

### 4. Hardening & reliability

| Change | Where | Why |
|---|---|---|
| Security headers on every page: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy` | `includes/functions.php` | Stops content-type sniffing and click-jacking in frames, and keeps booking references out of other sites' logs |
| **Friendly 500 page** for unexpected errors (logged to the server log; technical detail shown only in development) | `includes/functions.php` | A database hiccup no longer shows a raw PHP stack trace; any half-drawn page is discarded first |
| **Friendly "form expired" page** (400) instead of a bare text message on CSRF failures | `require_csrf()` | Looks like the site and offers a way back |
| **Double-submit guard**: once a form is really submitted, further clicks are ignored and buttons show as busy | `assets/js/script.js` | A double-click on a slow connection can't create two bookings or record a payment twice |
| URL parameters that are arrays (`?q[]=x`) are dropped | `includes/functions.php` | A hand-edited link can't crash `trim()` and friends |
| Admin calendar validates `?month=` (e.g. `2026-13` no longer shows January 1970) | `admin/calendar.php` | Correctness |
| CSV cells starting with `= + - @` are prefixed with `'` | `csv_safe()` | A customer typing `=HYPERLINK(...)` in a venue can't run a formula in Excel (CSV injection) |
| System check: new rows for **performance indexes** and **GD (optional)** | `admin/system.php` | Tells you after deploying whether migration 003 / GD are needed |

### 5. Small UI polish
* Site **favicon** (`assets/img/favicon.svg`: a party tent in the brand colours), browser `theme-color`, and a page `meta description` for search results.
* Admin tab bar: tighter spacing so all 11 tabs (incl. the new **Reports**) fit on a laptop; on narrower desktops they wrap to a second row instead of hiding off the edge. Phones keep the swipeable row.

### 6. Tests (`tests/run-tests.php`)
New section **"Reports, exports, speed & hardening (v1.1)"** with 24 checks (+2 with GD), plus `admin/reports.php` added to the admin "page opens without errors" list (25 new in total):
* optimized availability = plain count (items, services, excluded booking)
* security headers, versioned CSS/JS, favicon, API `no-store`
* friendly expired-form page, array-in-URL and bad calendar month don't crash
* bookings CSV: download headers, one row per booking, status filter respected, formula neutralising
* pagination: 50 per page, page 2, page number past the end
* reports: booked value and collected match the database, top items, tab in the menu, both CSVs, unknown year
* photo resizing: big photo → 1600 px keeping its shape, small photo untouched (needs GD: `php -d extension=gd tests\run-tests.php --reset`)

The test `Browser` now also records response headers.

### Files touched
* **New:** `admin/reports.php`, `db_setup/migrations/003_report_indexes.sql`, `assets/img/favicon.svg`, `docs/CHANGELOG.md`, `docs/screenshots/15-admin-reports.jpg`, `docs/screenshots/16-admin-bookings-export.jpg`
* **Changed:** `includes/functions.php`, `includes/booking-functions.php`, `includes/config.php`, `includes/header.php`, `includes/footer.php`, `includes/admin-nav.php`, `admin/bookings.php`, `admin/index.php`, `admin/calendar.php`, `admin/system.php`, `api/*.php`, `assets/js/script.js`, `assets/css/style.css`, `.htaccess`, `index.php`, `about.php`, `services.php`, `assets/img/*.jpg` (resized), `db_setup/db.sql`, `db_setup/db-live.sql`, `tests/run-tests.php`, docs
* **No changes to** the booking rules, prices, statuses or the database tables' columns, so no data is affected.

### Upgrading an existing copy
1. Pull the branch.
2. Either re-import `db_setup/db.sql` (resets to demo data) **or** keep your data and import `db_setup/migrations/003_report_indexes.sql` once.
3. Open **Admin → System**: it should show *0 problems* (GD and the demo password may show as warnings locally).

### Ideas for next (not done, to discuss with the team)
* Email notifications (booking received / confirmed / payment recorded) and a "forgot password" link. They need a mail account / SMTP on the live host.
* Upload a proof-of-payment photo (GCash screenshot) from the customer's booking page.
* Damage / missing-item notes when a booking is completed, to track losses.
* Apply the PM's formal design/output documentation once it's ready.

---

## v1.0 — Full system for the WBS / Kanban (Nov 24, 2026)

Commits `4cb81a2` + merge `3265abe` on `romerojohndavidbranch`. Built every work package on the WBS (1.1–1.6): database, login and roles, catalog and booking with live inventory, booking management, admin panel (dashboard, bookings, calendar, inventory, services, appointments, inquiries, customers, accounts, system check), deployment files, automated tests (101 checks) and documentation. Merged Mark Anthony's layout/CSS fixes from `main`. See [PROJECT-STATUS.md](PROJECT-STATUS.md) for the full traceability table.
