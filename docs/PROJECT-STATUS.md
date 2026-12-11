# Project Status: WBS Traceability

This page maps every work package on the project's WBS / Kanban board to **what was built**, **where it lives**, and **how it was verified**. Use it to move cards and to back up the final report.

**Verification key**
* **Auto:** covered by `tests/run-tests.php` (257 automated checks, all passing as of Dec 11, 2026; 259 with PHP's GD extension on). What changed in each version: [CHANGELOG.md](CHANGELOG.md).
* **Shot:** screenshot in [`docs/screenshots/`](screenshots/) (see [SCREENSHOTS.md](SCREENSHOTS.md)).
* **Manual:** item in the checklist in [GETTING-STARTED.md](../GETTING-STARTED.md#full-test-checklist).

| | |
|---|---|
| Work packages | 17 |
| Implemented | 17 |
| Waiting on the team | Final presentation (1.7) |

The numbering matches the GitHub Projects board (*Kanban Progress*): board section **[n]** is **1.n** here, and card **[n.m]** is **1.n.m**. Issue numbers are shown as #.

---

## 1.1 Database Architecture & Schema (Kanban #3)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.1.1** Relational Schema Design (#4) | 20 normalized InnoDB tables with foreign keys, unique keys and indexes; junction tables for booking↔items and booking↔services; prices copied into bookings; **v1.3:** `payment_proofs`; **v1.4:** settings, password resets, return log, event packages; inquiry replies (migration 007) | `db_setup/db.sql` · ERD + data dictionary in [SYSTEM-OVERVIEW.md](SYSTEM-OVERVIEW.md) | Auto (System check: "20 of 20 tables", "Schema up to date") |
| **1.1.2** Sample Data & SQL Export File (#5) | Demo accounts, catalog, 4 bookings (two share a date to show shared stock), payments, a payment screenshot waiting for review (labelled sample), appointments, inquiries, blocked date, all dated relative to the import day. Hosting version, migrations, clear-demo script | `db_setup/db.sql`, `db-live.sql`, `make-live-sql.php`, `migrations/`, `clear-demo-data.sql` | Auto (every run imports `db.sql`); `db-live.sql` and `clear-demo-data.sql` tested on scratch databases |

## 1.2 Authentication & Role-Based Access Control (Kanban #6)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.2.1** Role-Based Login & Navigation (#7) | Sign up / log in / log out; customer vs admin roles; menu changes by role (account dropdown, admin tabs); login returns you to the page you were on; admins land on the dashboard | `login.php`, `signup.php`, `includes/header.php`, `includes/admin-nav.php` | Auto: "customer login goes to My bookings", "admin login goes to the dashboard", "booking requires login (redirects…?next=)" · Shot 03, 04 |
| **1.2.2** Protected Page Access Guards (#8) | `require_login()` / `require_admin()` on every protected page; friendly 403/404 pages (**v1.3:** also for mistyped addresses); payment screenshots private to their owner and admins; owners-only booking access; CSRF tokens; login throttling; deactivated accounts; idle logout; `.htaccess` blocking `includes/`, `db_setup/`, `tests/`, `.sql`/`.md` files and folder listings | `includes/functions.php`, `includes/login-form.php`, `.htaccess` files | Auto: 5 "direct web access blocked" checks, CSRF rejection, 403/404 checks, lock-out after 5 wrong passwords, deactivated user signed out; v1.3: styled 404 for mistyped URLs, screenshot files blocked (403), `proof.php` guest/other-customer/admin checks |

## 1.3 Customer Catalog & Booking Portal (Kanban #9)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.3.1** Database-Driven Services & Rentals Catalog (#10) | Categories, items (with photos), prices and services all loaded from the database; "check availability for a date" | `services.php`, `assets/js/services.js`, `api/availability.php` | Auto ("new item shows on the public Services page") · Shot 02 |
| **1.3.2** Event Booking Submission Form (#11) | Availability calendar, live stock per date, fully-booked services disabled, running total + 30% down payment, client + server validation, transaction locking against double-booking; admins can book for walk-in customers; **v1.4:** quick-start event packages, customer search for admins, missing fields shown in red (Dec 8) | `book.php`, `assets/js/booking.js`, `includes/booking-functions.php`, `api/calendar.php` | Auto: section "Customer: catalog & booking" (21 checks: over-booking, full service, blocked date, notice period, times, empty, totals, stock decrement…) · Shot 05, 06, 07 |
| **1.3.3** Customer Booking Management Page (#12) | My bookings dashboard; booking details with timeline, payments and appointments; **edit pending bookings**; cancel (≥3 days before); print slip; appointments; profile and password; **v1.3: send a GCash / bank payment screenshot** and see if it was accepted; **v1.4:** forgot/reset password, replies to inquiries under *Your messages*, show/hide password (Dec 8) | `account.php`, `booking.php`, `book.php?edit=`, `appointment.php` | Auto: section "Customer: managing a booking" (20 checks) + "Payment proofs" (29 checks) · Shot 08, 09, 10, 11, 12, 13 |

## 1.4 Administrator Control Panel (Kanban #13)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.4.1** Admin Overview Dashboard (#14) | Bookings to confirm, **payment proofs to check (v1.3)**, events in 30 days, money collected this month, outstanding balance, new inquiries, 7-day setup schedule, appointments this week, low-stock watch. **v1.1:** Reports page (monthly booked vs. collected, top items, services, event types, CSV downloads) | `admin/index.php`, `admin/reports.php` | Auto (page loads; report totals match the database; both CSVs) · Shot 14, 22 |
| **1.4.2** Services & Rentals Management (#15) | Inventory CRUD with photo upload and reserved-vs-free per date (can't go below what's booked); categories CRUD; services CRUD with daily team capacity; hide/show without breaking old bookings; **v1.4:** event packages | `admin/inventory.php`, `admin/categories.php`, `admin/services.php`, `admin/packages.php`, `includes/photo-field.php` | Auto: inventory guard, item + photo, category + photo, fake-image rejection, uploads can't run scripts · Shot 20 |
| **1.4.3** Bookings & Inquiries Management (#16) | Search/filter bookings (paged, **CSV export**); confirm / complete / cancel / restore; record payments (no overpaying); **accept / reject payment screenshots (v1.3)**; reschedule with stock re-check; edit items; internal notes; month calendar with day plan + truck load list; block dates; appointments; inquiries with reply/close; **v1.4:** void/refund payments with a reason, return & damage check, *Next step* bar, written inquiry replies, blocked-date warning, Admin → Settings | `admin/bookings.php`, `admin/booking.php`, `admin/calendar.php`, `admin/appointments.php`, `admin/inquiries.php`, `admin/customers.php`, `admin/settings.php` | Auto: CSV export + filter, pagination, confirm, overpay refused, payment → partial, reschedule refused/allowed, restore, day-plan totals, block/unblock; proof accept/reject, no double recording · Shot 15, 16, 17, 18, 19, 23 |
| **1.4.4** User Account & Role Management (#17) | Create accounts, change roles, reset passwords, deactivate/reactivate, delete accounts with no history; can't demote/deactivate yourself or remove the last admin; changes apply immediately | `admin/users.php` | Auto: section "Accounts & roles" (11 checks) · Shot 21 |

## 1.5 Live Hosting Deployment & Quality Assurance (Kanban #18)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.5.1** Live Server Database Setup & Migration (#19) | Hosting-safe SQL file, numbered migrations (001–007) for upgrading a live database without losing data, per-server settings file (`db.local.php`), production mode that hides errors, step-by-step guide | `db_setup/db-live.sql`, `db_setup/migrations/`, `includes/db.local.example.php`, [DEPLOYMENT.md](DEPLOYMENT.md) | `db-live.sql` imported into a differently-named database (14 tables, Dec 3, 2026); live database imported on InfinityFree from `db-live.sql` (20 tables, Dec 6, 2026) |
| **1.5.2** Website Deployment & Final Testing (#20) | Automated end-to-end test suite; Admin → System health check for the live server; live testing checklist; QA workbook (test cases, bug log, regression, sign-off) | `tests/run-tests.php`, `admin/system.php`, [DEPLOYMENT.md §10](DEPLOYMENT.md#step-10-final-testing-on-the-live-site), `docs/qa/QA-Workbook-v4.xlsx` | Auto: 259/259 passing locally · Shot 24. **Live on https://romerospartyneeds.infinityfreeapp.com since Dec 6, 2026** (Admin → System: 0 problems). **Manual QA complete Dec 11, 2026:** every Must-run row passes (regression on the live site), 11 bugs found and closed, QA sign-off 12 of 12. |

## 1.6 Frontend & UI/UX Refinement (Kanban #24)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.6.1** Existing Pages Layout & Responsive Polish (#25) | Tomas's black-and-gold design applied to every page (v1.2); layouts that adjust from 4K monitors down to 320px phones (the top menu folds into a menu button below 1200px); wide admin tables turn into one card per row on phones; print layout for the admin day plan and truck load list | `assets/css/style.css`, `assets/js/script.js`, `includes/header.php`, `includes/footer.php` | Shot 07, 25–33 (homepage at 7 screen sizes, Dec 10, 2026) · Manual: checked in the browser's device toolbar |
| **1.6.2** Customer & Admin Interface Styling (#26) | Shared components for customer and admin screens (panels, data tables, status badges, stat cards, forms); admin bar with 12 tabs on one row; v1.4 design pass; show/hide password button and missing fields in red (Dec 8) | `assets/css/style.css`, `includes/admin-nav.php`, `assets/js/booking.js` | Auto (the design's hooks) · Shot 03–24 |

## 1.7 Project Documentation & Final Presentation (Kanban #21)

| WBS | Deliverable | Where | Verified |
|---|---|---|---|
| **1.7.1** System Overview, ERD & Data Dictionary (#22) | Purpose, roles, architecture diagram, ERD, full data dictionary, status flows, business rules, page/API map, security measures | [SYSTEM-OVERVIEW.md](SYSTEM-OVERVIEW.md) | Data dictionary generated from the live schema |
| **1.7.2** UI Screenshots, Setup Guide & Verification Checklist (#23) | 33 screenshots in the v1.2 design (v1.4 shots added Dec 8; login, sign-up and 9 responsive-design shots of the homepage from 2560px down to 320px added Dec 10, and all renumbered in page order), install guide, 5-minute demo, full test checklist, deployment guide | [SCREENSHOTS.md](SCREENSHOTS.md), [GETTING-STARTED.md](../GETTING-STARTED.md), [README.md](../README.md), [DEPLOYMENT.md](DEPLOYMENT.md) | Screenshots captured from the running system (retaken Dec 3, 2026 after merging Tomas's frontend design, and again for v1.3; v1.4 shots Dec 8, 2026; responsive shots Dec 10, 2026) |

---

## Re-running the verification

```
C:\xampp\php\php.exe tests\run-tests.php --reset
```

The suite opens the real site over HTTP as a guest, two customers and an admin. It backs up the database, runs on a fresh copy of the demo data, then restores the backed-up data exactly as it was. It prints one PASS/FAIL line per rule, grouped by WBS package.
