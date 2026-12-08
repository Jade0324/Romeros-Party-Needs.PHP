**Party Needs Rental Management System**  
Development and Deployment of a Functional PHP-Based Website  
Web Development

**Group 4 | BSIT 3-2**

**Aranguste, Jerome A.**  
**Casilan, Mark Timothy C.**  
**Flordeliza, Tomas Josh B.**  
**Manzon, Mark Anthony D.**  
**Quintab, Rainne T.**  
**Romero, John David G.**

**December 2026**

*Polytechnic University of the Philippines - San Pedro Campus*

# I. PROJECT OVERVIEW AND SPECIFICATIONS

## I.1 Project Identification and Objectives

### A. Project Details

#### 1. Name of the Website

**Romero's Party Needs**

Live website: **https://romerospartyneeds.infinityfreeapp.com**

#### 2. Problem Statement and Identified Need

Romero's Party Needs is a family-owned business that rents out party equipment: tables, chairs, tents, signage and catering setups. It works together with South Flaneur Events, a partner team that provides event hosts and coordinators.

Before this website, everything was handled by hand through chat messages and phone calls. This caused three main problems:

* **Double bookings and running out of stock.** Nobody could easily see how many chairs, tables or tents were already promised to other events on the same day. On busy dates, the business could accept more bookings than it had equipment or crew for.
* **Scattered records.** Booking details, down payments, remaining balances and schedule changes were spread across many conversations. This made it easy to miss a setup or forget to record a payment.
* **Customers had to wait for answers.** Customers could not check by themselves which items were free on their event date, see the prices, book a visit, or follow the progress of their booking. They had to message and wait for a reply.

### B. Target Audience and Goals

#### 1. Purpose and Target Users

**Purpose:** The website puts the whole booking process in one place. Customers can see what is available on their date and book online. The owners get the tools to confirm bookings, record payments, plan each day's deliveries and see how the business is doing.

The website also follows the business's own rules automatically, for example:

* bookings need at least 3 days' notice;
* the crew can handle at most 4 setups per day;
* a flat ₱1,000 delivery, setup and pickup fee is added when equipment is rented;
* a 30% down payment is suggested.

The owners can change these rules themselves in **Admin → Settings**, without editing any code.

**Target users:**

* **Customers and visitors:** individuals, families and organizations planning birthdays, weddings, debuts, christenings, anniversaries, reunions or company events. They browse the items and packages, check availability on their date, book online, schedule a visit or consultation, send proof of payment and follow their booking.
* **Owners and staff (administrators):** the Romero's Party Needs team. They confirm bookings, record and check payments, manage the equipment and services, close dates, plan each day's setups and truck loads, answer messages and view reports.

#### 2. Project Classification

**Website category:** Event rental and booking website.

It combines three of the suggested categories: an **appointment booking system** (event dates and visit appointments), an **inventory management system** (equipment stock per date) and an **e-commerce style catalog** (items, prices and a running total), with an admin panel to manage all of them.

## I.2 Technical Stack and Architecture

### A. Technology Specifications

* **Frontend (what the user sees):** HTML5, CSS3 and JavaScript. The design uses our own stylesheet (`assets/css/style.css`) in a black-and-gold theme with the fonts Cormorant Garamond and Jost, together with **Bootstrap 5.3** for the layout on phones and computers, and **jQuery 3.7** for the interactive parts: the availability calendar, live stock checks, running totals and form checks.
* **Backend (what runs on the server):** **PHP 8**. PHP handles every form, checks the input, applies the business rules and talks to the database. The booking and availability rules are kept in one file (`includes/booking-functions.php`) so every page follows the same rules.
* **Database:** **MySQL / MariaDB**, database name `romeros_party_db`, with 20 related tables.
* **Hosting:** The website is live on **InfinityFree** (free PHP and MySQL hosting) at https://romerospartyneeds.infinityfreeapp.com since December 6, 2026. Files were uploaded with **FileZilla**. During development it ran locally on **XAMPP** (Apache + MySQL).

### B. System Scope and Limitations

**What the system does:**

* Shows the rental catalog (equipment by category, prices and partner services) and lets anyone check what is still available on a chosen date.
* Lets customers create an account, book an event, edit a booking while it is still pending, cancel it (up to 3 days before the event), print a booking slip, book a visit or consultation, send a screenshot of their GCash or bank payment, and read the team's replies to their messages.
* Offers ready-made **event packages** (for example *Birthday Essentials*) that fill in the booking form in one click.
* Gives the owners an admin panel to manage bookings, payments, the calendar, equipment, services, packages, appointments, messages, customers, accounts, reports and business settings, and to check the system's health.
* Records the condition of returned equipment after each event (returned, damaged or missing).

**Limitations:**

* **No online payment gateway.** Customers pay by cash, GCash or bank transfer outside the website. They can send a screenshot of the payment, which the admin checks and records.
* **Email does not work on the free hosting.** InfinityFree blocks most outgoing email. Because of this:
  * password-reset links are not emailed on the live site, so an admin resets the password in **Admin → Accounts** instead;
  * replies to messages are not emailed, but customers with an account can read them under **My account → Your messages**.
* **No SMS notifications.**

**Future improvements:**

* Real email sending (for example through Gmail SMTP) for confirmations, replies and password resets.
* Online payments (for example a GCash or card payment service).
* A rating and feedback section where customers can review past events.

# II. SYSTEM FUNCTIONALITY AND ARCHITECTURE

## II.1 User Features and Interactions

### A. Public Visitor Capabilities

Visitors do not need an account to:

* **Home** (`index.php`): see what the business offers, photos of past events and a 3-step guide to booking.
* **Services & Rentals** (`services.php`): browse equipment by category (Tables & chairs, Tents, Signage, Catering setups) with prices, and the partner's hosting and coordination services. Picking a date shows how many of each item are still free that day, without reloading the page.
* **About Us** (`about.php`): read about the business and its partner.
* **Contact** (`contact.php`): send a message with their name, email, phone and event date.

The menu at the top works on every page and folds into a compact menu on phones.

### B. Registered User Functions

**Creating an account, logging in and logging out**

* **Sign up:** the customer enters their name, email, phone number and a password (at least 6 characters). The email must not be used already. The password is stored in a scrambled (hashed) form, never as plain text. The customer is logged in right away.
* **Log in:** the customer enters their email and password. After 5 wrong attempts in 15 minutes, logging in is blocked for 15 minutes to stop password guessing. Customers go to *My bookings*; admins go to the admin dashboard.
* **Show/hide password:** every password box has an eye button to show or hide what was typed.
* **Forgot password:** the customer can ask for a one-time reset link that expires after 60 minutes. (On the free hosting the email is not sent; see the limitations above.)
* **Log out:** ends the session completely. Using the browser's Back button afterwards does not show the private page again.

**What customers can do**

* **Book an event** (`book.php`):
  * pick a date on a color-coded calendar (green = open, yellow = almost full, red = full or closed);
  * enter the event type, number of guests, venue and setup/start/end times;
  * choose equipment and services, or start from a **quick-start package**.
  
  The page shows how many of each item are left on that date, disables services that are fully booked, and updates the total and the 30% down payment as the customer changes things. If something is missing when they submit, a list of problems appears at the top and each missing field turns red.
* **Edit a pending booking:** change the date, items or services while the booking is still waiting for confirmation. Stock is checked again.
* **Cancel a booking:** allowed up to 3 days before the event.
* **Book an appointment** (`appointment.php`): an ocular (venue) visit, a planning consultation or a showroom visit, Monday to Saturday, in one of five time slots (9:00, 10:30, 1:00, 2:30 or 4:00). Slots that are taken are crossed out.
* **Send proof of payment:** upload a screenshot of a GCash or bank payment, with the amount and reference number. The booking shows *Waiting for review* until the admin accepts or rejects it, with a reason if rejected.
* **Manage the account** (`account.php`): update their name and phone number, and change their password.

**Following bookings and messages**

* **My bookings** (`account.php`): upcoming and past bookings with their dates, reference codes, status (pending, confirmed, completed or cancelled), totals and payment status (unpaid, partial or paid), plus appointments and messages.
* **Your messages:** every message the customer sent, with the team's written reply when there is one.
* **Booking details** (`booking.php`): the full list of items and services, the payments made, linked appointments, a timeline of everything that happened to the booking, and a printable booking slip.

## II.2 Administrator Control Panel

### A. Administrative Authentication and Security

**Admin login:** Administrators log in on the same login page as customers. Their account has the *admin* role, so they are taken straight to the admin dashboard (`/admin`).

**Keeping the admin area private:**

* Every admin page first checks that the visitor is logged in **and** is an admin. Anyone else sees an "Admins only" page (HTTP 403). Visitors who are not logged in are sent to the login page.
* The user's role and account status are checked again on every page, so if an admin removes someone's admin role or deactivates an account, it takes effect on that person's next click.
* Every form that changes something includes a hidden security token, which blocks fake requests sent from other websites (CSRF protection).
* Server rules (`.htaccess` files) block direct access to the folders that hold settings, database files and tests.

### B. Administrative Management Modules

The admin panel has its own menu with 12 tabs (Dashboard, Bookings, Calendar, Inventory, Services, Appointments, Inquiries, Customers, Reports, Accounts, Settings, System) and 15 pages in total.

**Dashboard** (`admin/index.php`): the day's overview:

* bookings waiting for confirmation;
* payment screenshots waiting to be checked;
* events in the next 30 days;
* money collected this month and the balance still owed;
* new messages;
* the setup schedule for the next 7 days and this week's appointments;
* items that are almost fully booked.

**Managing the catalog and accounts (add, view, edit, delete):**

* **Inventory and categories** (`admin/inventory.php`, `admin/categories.php`): add, edit, hide or delete equipment and categories, with photos (JPG, PNG or WebP, up to 2 MB). Stock cannot be lowered below what is already booked.
* **Event packages** (`admin/packages.php`): create ready-made setups (items, quantities and services) that customers can apply on the booking form, and hide or show them.
* **Services** (`admin/services.php`): manage the partner's hosting and coordination services, prices, photos and how many events each team can cover per day.
* **Accounts** (`admin/users.php`): create customer or admin accounts, change roles, reset passwords, deactivate or reactivate accounts, and delete accounts that have no bookings. An admin cannot remove their own admin role or remove the last admin.
* **Settings** (`admin/settings.php`): change the contact details, the GCash and bank payment instructions, the delivery fee, the down payment percentage, the crew limit per day, the minimum notice and the cancellation cut-off.

**Managing bookings, payments and daily work:**

* **Bookings** (`admin/bookings.php`, `admin/booking.php`): search and filter all bookings (50 per page) and export them to a spreadsheet (CSV). For each booking the admin can:
  * confirm, complete, cancel or restore it;
  * record cash, GCash or bank payments (never more than the balance);
  * accept or reject the customer's payment screenshots;
  * **void** a payment by mistake or a refund, with a reason;
  * move the booking to another date (stock is checked again);
  * keep private notes.
  
  A **Next step** bar says in plain words what the booking is waiting for.
* **Return and condition check:** after an event, the admin records how many of each item came back fine, damaged or missing, with an optional fee and note. Broken or lost units can be removed from stock.
* **Calendar and day plan** (`admin/calendar.php`): a monthly calendar of bookings, appointments and closed dates. Clicking a day shows that day's setup schedule and a **truck load list**, the total of every item to load for all events that day. Admins can close a date; if it already has bookings, the system warns them first.
* **Appointments, messages and customers** (`admin/appointments.php`, `admin/inquiries.php`, `admin/customers.php`): mark appointments as done or cancelled; read and **reply** to messages (the customer sees the reply in *My account*); see each customer's bookings and total paid.
* **Reports** (`admin/reports.php`): booked value vs. money collected per month, top rented items, services and event types, with spreadsheet (CSV) downloads.
* **System check** (`admin/system.php`): a health check used when going live. It checks the PHP version, the database tables, folder permissions, HTTPS and the admin password, and shows *0 problems* when everything is ready.

## II.3 Server-Side PHP Implementation

### 1. Dynamic Request Processing and Form Handling

**How forms are processed:** Every form is sent to a PHP page that checks the data before saving anything. This includes the contact, login and sign-up forms (`includes/contact-form.php`, `includes/login-form.php`, `includes/signup-form.php`), the booking, account and appointment pages, and every admin page. Nothing is saved until all checks pass.

**How input is checked:**

* Text is trimmed and stripped of HTML tags (`post_str()`).
* Emails must be valid email addresses, and phone numbers must have 7 to 15 digits.
* Dates and times must be real dates and times in the right format (`clean_date()`, `clean_time()`).
* Booking rules are checked on the server: notice period, stock, crew limit, closed dates, and that setup comes before the start and the start before the end.
* Uploaded images are checked by their actual content, not just their file name, so a renamed text file is refused.
* Everything shown back on a page is escaped (`e()`), so text typed by a user cannot run as code in someone else's browser.

**Messages to the user:**

* After an action, a green (success) or red (error) message appears at the top of the next page, for example "Payment recorded."
* Form mistakes are shown next to the field, and on the booking form the missing fields turn red.
* The same checks also run in the browser (JavaScript) for quicker feedback, but the server always checks again.

### 2. Database Record Operations (CRUD)

**Create (add records):** new accounts; bookings with their items, services and timeline entries, saved together as one transaction so they are never half-saved; payments; payment screenshots; appointments; messages and replies; equipment, categories, services and packages; closed dates; return checks.

**Read (show records):** the catalog; availability per date, calculated from what is already booked; the booking lists, filtered and split into pages; the monthly calendar; the dashboard figures; the yearly reports.

**Update (change records):** booking status, date, venue, items and notes; user names, phone numbers, roles, passwords and account status; appointment and message status; hiding or showing items, services and packages; voiding a payment; business settings.

**Delete (remove records):** closed dates; old failed-login records; equipment, categories and packages that are not used by any booking; accounts with no history; a customer's own payment screenshot while it is still waiting for review. When a record with a photo is deleted, the photo file is deleted too.

### 3. Application Security and Session Controls

**Password hashing:** Passwords are stored only as secure hashes made with PHP's `password_hash()` (bcrypt), never as plain text. At login they are compared with `password_verify()`. When a password is changed or reset, the user is signed out on their other devices.

**Protection against SQL injection:** Every database query uses **prepared statements** (`mysqli_prepare()` with bound parameters). The user's input is sent separately from the SQL command, so it can never change what the command does.

**Sessions and access:**

* The login cookie cannot be read by JavaScript (`httponly`), is only sent from our own site (`SameSite=Lax`), and is only sent over HTTPS on the live site (`secure`).
* A new session ID is created at login, to prevent session hijacking.
* Users are logged out automatically after 120 minutes of inactivity.
* Logging in is blocked for 15 minutes after 5 wrong passwords.
* The server sends security headers that stop other sites from framing our pages.
* Logging out deletes all session data.

# III. DATABASE STRUCTURE AND DATA DESIGN

## III.1 Database Modeling and Specifications

### A. Database Overview

* **Database name:** `romeros_party_db`
* **Number of tables:** 20
* **Storage:** InnoDB tables with foreign keys (links between tables) and utf8mb4 text encoding, which supports all characters including the peso sign (₱).

### B. Entity Relationship Diagram (ERD)

(DIAGRAM HERE: ERD)

***Figure 1.** Romero's Party Needs Entity-Relationship Diagram*

**Figure 1** shows the 20 tables of `romeros_party_db`, their main columns, and how they are linked. For example, one customer can have many bookings, one booking can have many items, services and payments, and one package can contain many items.

## III.2 Data Dictionary and Table Schemas

The tables are grouped by what they are used for. "PK" is the primary key (the unique ID of each row). "FK" is a foreign key, a link to a row in another table.

### 1. Accounts

**Table: users**

* **Purpose:** Stores every customer and administrator account.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Account ID |
| full_name | VARCHAR(100) | NOT NULL | - | User's full name |
| email | VARCHAR(150) | NOT NULL, UNIQUE | - | Login email (saved in lowercase) |
| phone | VARCHAR(30) | NULL | NULL | Mobile number |
| password | VARCHAR(255) | NOT NULL | - | Hashed password (never plain text) |
| role | ENUM('customer','admin') | NOT NULL | 'customer' | What the user is allowed to do |
| is_active | TINYINT(1) | NOT NULL | 1 | 1 = active, 0 = deactivated (cannot log in) |
| session_version | INT UNSIGNED | NOT NULL | 1 | Goes up when the password changes, which signs out old sessions |
| last_login_at | DATETIME | NULL | NULL | Last successful login |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When the account was created |

**Links:** Referenced by bookings, appointments, inquiries, payments, payment_proofs, booking_logs, blocked_dates, password_resets and booking_returns (who made, recorded or reviewed something).

**Table: password_resets**

* **Purpose:** Holds the one-time "forgot password" links.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Reset request ID |
| user_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | Account asking for the reset (users.id, deleted with the account) |
| token_hash | CHAR(64) | NOT NULL, UNIQUE | - | Scrambled copy of the link's secret code (the real code is never saved) |
| expires_at | DATETIME | NOT NULL | - | The link stops working after 60 minutes |
| used_at | DATETIME | NULL | NULL | Set once the link is used, so it cannot be used twice |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When the reset was requested |

**Links:** user_id → users.id.

**Table: login_attempts**

* **Purpose:** Records failed logins so that password guessing can be blocked.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Attempt ID |
| email | VARCHAR(150) | NOT NULL, INDEX | - | Email that was tried |
| ip_address | VARCHAR(45) | NOT NULL, INDEX | - | Address of the computer that tried |
| attempted_at | DATETIME | NOT NULL, INDEX | - | When it was tried |

**Links:** None. After 5 failures in 15 minutes, logins are refused. Records are cleared after a successful login and removed after a day.

### 2. Catalog (what the business offers)

**Table: categories**

* **Purpose:** Groups the equipment (Tables & chairs, Tents, Signage, Catering setups).

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Category ID |
| name | VARCHAR(60) | NOT NULL | - | Category name |
| slug | VARCHAR(60) | NOT NULL, UNIQUE | - | Short name used in links |
| description | VARCHAR(255) | NULL | NULL | Short description |
| image | VARCHAR(255) | NULL | NULL | Category photo |
| sort_order | INT | NOT NULL | 0 | Display order |

**Links:** Referenced by inventory_items.category_id.

**Table: inventory_items**

* **Purpose:** The equipment the business owns and rents out, with prices and total stock.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Item ID |
| category_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | Its category (categories.id) |
| name | VARCHAR(100) | NOT NULL | - | Item name |
| description | VARCHAR(255) | NULL | NULL | Details |
| unit | VARCHAR(20) | NOT NULL | 'piece' | How it is counted (piece, set, letter) |
| price | DECIMAL(10,2) | NOT NULL | - | Rental price per unit per event (₱) |
| total_quantity | INT UNSIGNED | NOT NULL | 0 | How many the business owns |
| image | VARCHAR(255) | NULL | NULL | Item photo |
| is_active | TINYINT(1) | NOT NULL | 1 | 1 = shown, 0 = hidden |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was added |
| updated_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was last changed |

**Links:** category_id → categories.id. Referenced by booking_items, package_items and booking_returns.

**Table: services**

* **Purpose:** Hosting and coordination services from the partner, South Flaneur Events, with how many events each team can cover per day.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Service ID |
| name | VARCHAR(100) | NOT NULL | - | Service name |
| description | VARCHAR(255) | NULL | NULL | What is included |
| price | DECIMAL(10,2) | NOT NULL | - | Price per event (₱) |
| daily_capacity | INT UNSIGNED | NOT NULL | 1 | Most events the team can cover in one day |
| provider | VARCHAR(100) | NOT NULL | 'South Flaneur Events' | Who provides it |
| image | VARCHAR(255) | NULL | NULL | Service photo |
| is_active | TINYINT(1) | NOT NULL | 1 | 1 = shown, 0 = hidden |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was added |

**Links:** Referenced by booking_services and package_services.

**Table: packages**

* **Purpose:** Ready-made event setups (for example *Birthday Essentials*) that customers can apply on the booking form.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Package ID |
| name | VARCHAR(100) | NOT NULL | - | Package name |
| slug | VARCHAR(120) | NOT NULL, UNIQUE | - | Short name used in links |
| event_type | VARCHAR(60) | NULL | NULL | Event type it fills in (Birthday, Debut…) |
| guest_count | INT UNSIGNED | NOT NULL | 50 | Number of guests it is made for |
| description | VARCHAR(255) | NULL | NULL | Short description |
| sort_order | INT | NOT NULL | 0 | Display order |
| is_active | TINYINT(1) | NOT NULL | 1 | 1 = shown, 0 = hidden |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was added |

**Links:** Referenced by package_items and package_services.

**Table: package_items**

* **Purpose:** The equipment and quantities included in each package.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Row ID |
| package_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The package (packages.id) |
| item_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The item (inventory_items.id) |
| quantity | INT UNSIGNED | NOT NULL | - | How many are included |

**Links:** package_id → packages.id; item_id → inventory_items.id. Each item appears only once per package.

**Table: package_services**

* **Purpose:** The services included in each package.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Row ID |
| package_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The package (packages.id) |
| service_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The service (services.id) |

**Links:** package_id → packages.id; service_id → services.id.

### 3. Bookings and payments

**Table: bookings**

* **Purpose:** One row per event booking: the date, times, venue, totals and status.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Booking ID |
| reference | VARCHAR(20) | NOT NULL, UNIQUE | - | Booking code the customer sees (e.g. RPN-7K2M9Q) |
| user_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | Customer (users.id) |
| event_type | VARCHAR(50) | NOT NULL | - | Birthday, Wedding, Debut, etc. |
| event_date | DATE | NOT NULL, INDEX | - | Date of the event |
| setup_time | TIME | NOT NULL | - | When the crew arrives to set up |
| event_start | TIME | NOT NULL | - | When the event starts |
| event_end | TIME | NOT NULL | - | When it ends (pickup starts after) |
| venue_address | VARCHAR(255) | NOT NULL | - | Where to deliver and set up |
| guest_count | INT UNSIGNED | NOT NULL | 0 | Expected number of guests |
| notes | TEXT | NULL | NULL | Customer's instructions (motif, colors…) |
| status | ENUM('pending','confirmed','completed','cancelled') | NOT NULL, INDEX | 'pending' | Where the booking is in the process |
| items_total | DECIMAL(10,2) | NOT NULL | 0.00 | Total for equipment (₱) |
| services_total | DECIMAL(10,2) | NOT NULL | 0.00 | Total for services (₱) |
| delivery_fee | DECIMAL(10,2) | NOT NULL | 0.00 | Delivery, setup and pickup fee (₱1,000 when equipment is rented) |
| total_amount | DECIMAL(10,2) | NOT NULL | 0.00 | Grand total (₱) |
| admin_notes | TEXT | NULL | NULL | Private staff notes (customers do not see them) |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was booked |
| updated_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP (on update) | When it was last changed |

**Links:** user_id → users.id. Referenced by booking_items, booking_services, payments, payment_proofs, booking_logs, appointments and booking_returns.

**Table: booking_items**

* **Purpose:** The equipment in each booking. The price is copied at booking time, so later price changes do not change old bookings.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Row ID |
| booking_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The booking (bookings.id, deleted with the booking) |
| item_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The item (inventory_items.id) |
| quantity | INT UNSIGNED | NOT NULL | - | How many are rented |
| unit_price | DECIMAL(10,2) | NOT NULL | - | Price per unit at booking time |
| subtotal | DECIMAL(10,2) | NOT NULL | - | quantity × unit_price |

**Links:** booking_id → bookings.id; item_id → inventory_items.id. Each item appears only once per booking.

**Table: booking_services**

* **Purpose:** The services in each booking, with the price at booking time.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Row ID |
| booking_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The booking (bookings.id, deleted with the booking) |
| service_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The service (services.id) |
| price | DECIMAL(10,2) | NOT NULL | - | Price at booking time |

**Links:** booking_id → bookings.id; service_id → services.id. Each service appears only once per booking.

**Table: payments**

* **Purpose:** Payments recorded by the admin (down payments and balances), including payments that were later voided or refunded.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Payment ID |
| booking_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The booking (bookings.id) |
| amount | DECIMAL(10,2) | NOT NULL | - | Amount received (₱) |
| method | ENUM('cash','gcash','bank_transfer') | NOT NULL | 'cash' | How it was paid |
| reference_no | VARCHAR(100) | NULL | NULL | Receipt or transaction number |
| notes | VARCHAR(255) | NULL | NULL | Note (e.g. "Down payment") |
| paid_at | DATETIME | NOT NULL, INDEX | - | When it was paid |
| recorded_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Admin who recorded it (users.id) |
| voided_at | DATETIME | NULL | NULL | When it was voided or refunded |
| voided_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Admin who voided it (users.id) |
| void_reason | VARCHAR(255) | NULL | NULL | Why it was voided (required when voiding) |

**Links:** booking_id → bookings.id; recorded_by and voided_by → users.id. Whether a booking is unpaid, partly paid or paid is calculated from the payments that are not voided.

**Table: payment_proofs**

* **Purpose:** Screenshots of GCash or bank payments sent by customers, waiting for the admin to check them.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Proof ID |
| booking_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The booking (bookings.id) |
| uploaded_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Customer who sent it (users.id) |
| amount | DECIMAL(10,2) | NOT NULL | - | Amount the customer says they paid (not more than the balance) |
| method | ENUM('gcash','bank_transfer') | NOT NULL | - | GCash or bank transfer |
| reference_no | VARCHAR(100) | NULL | NULL | Reference number from the receipt |
| paid_on | DATE | NOT NULL | - | Date of payment (today or up to 90 days back) |
| image | VARCHAR(255) | NOT NULL | - | The screenshot (kept in a private folder) |
| note | VARCHAR(255) | NULL | NULL | Customer's note |
| status | ENUM('pending','accepted','rejected') | NOT NULL, INDEX | 'pending' | Waiting, accepted or rejected |
| review_note | VARCHAR(255) | NULL | NULL | Reason shown to the customer if rejected |
| payment_id | INT UNSIGNED | NULL, FOREIGN KEY | NULL | The payment created when accepted (payments.id) |
| reviewed_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Admin who checked it (users.id) |
| reviewed_at | DATETIME | NULL | NULL | When it was checked |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was sent |

**Links:** booking_id → bookings.id; uploaded_by and reviewed_by → users.id; payment_id → payments.id. At most 3 proofs can wait for review per booking.

**Table: booking_returns**

* **Purpose:** The condition check after an event: how many of each rented item came back fine, damaged or missing.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Row ID |
| booking_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The booking (bookings.id) |
| item_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The item checked (inventory_items.id) |
| rented_qty | INT UNSIGNED | NOT NULL | - | How many were rented |
| returned_qty | INT UNSIGNED | NOT NULL | - | Came back in good condition |
| damaged_qty | INT UNSIGNED | NOT NULL | 0 | Came back damaged |
| missing_qty | INT UNSIGNED | NOT NULL | 0 | Did not come back |
| damage_fee | DECIMAL(10,2) | NOT NULL | 0.00 | Optional fee for damage or loss (₱) |
| stock_deducted | INT UNSIGNED | NOT NULL | 0 | Units removed from stock because they are broken or lost |
| notes | VARCHAR(255) | NULL | NULL | Condition notes |
| recorded_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Admin who did the check (users.id) |
| recorded_at | DATETIME | NOT NULL | - | When it was recorded |

**Links:** booking_id → bookings.id; item_id → inventory_items.id; recorded_by → users.id. Returned + damaged + missing must equal the number rented.

### 4. Schedule, messages and history

**Table: appointments**

* **Purpose:** Venue visits, planning consultations and showroom visits booked by customers.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Appointment ID |
| user_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | Customer (users.id) |
| booking_id | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Linked booking, if any (bookings.id) |
| purpose | VARCHAR(60) | NOT NULL | - | Type of visit |
| appointment_date | DATE | NOT NULL, INDEX | - | Date (Monday to Saturday) |
| appointment_time | TIME | NOT NULL, INDEX | - | One of the five time slots |
| notes | VARCHAR(255) | NULL | NULL | Customer's notes |
| status | ENUM('scheduled','completed','cancelled') | NOT NULL, INDEX | 'scheduled' | Appointment status |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was booked |

**Links:** user_id → users.id; booking_id → bookings.id. Only one appointment can be booked per time slot.

**Table: blocked_dates**

* **Purpose:** Days when the business does not accept bookings or appointments (holidays, family events).

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Row ID |
| blocked_date | DATE | NOT NULL, UNIQUE | - | The closed date |
| reason | VARCHAR(255) | NULL | NULL | Reason (seen by admins only) |
| created_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Admin who closed it (users.id) |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was closed |

**Links:** created_by → users.id.

**Table: inquiries**

* **Purpose:** Messages sent through the Contact form, and the team's replies.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Message ID |
| user_id | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Sender's account, if logged in (users.id) |
| name | VARCHAR(100) | NOT NULL | - | Sender's name |
| email | VARCHAR(150) | NOT NULL | - | Sender's email |
| phone | VARCHAR(30) | NULL | NULL | Sender's phone |
| event_date | DATE | NULL | NULL | Planned event date (required on the form) |
| inquiry | TEXT | NOT NULL | - | The message |
| reply | TEXT | NULL | NULL | The team's written reply |
| replied_at | DATETIME | NULL | NULL | When it was answered |
| replied_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Admin who answered (users.id) |
| status | ENUM('new','replied','closed') | NOT NULL, INDEX | 'new' | Follow-up status |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it was sent |

**Links:** user_id and replied_by → users.id.

**Table: booking_logs**

* **Purpose:** The timeline of each booking: everything that happened to it, when, and by whom.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | - | Entry ID |
| booking_id | INT UNSIGNED | NOT NULL, FOREIGN KEY | - | The booking (bookings.id) |
| action | VARCHAR(50) | NOT NULL | - | What happened (created, confirmed, payment, updated…) |
| note | VARCHAR(255) | NULL | NULL | Readable description shown in the timeline |
| created_by | INT UNSIGNED | NULL, FOREIGN KEY | NULL | Who did it (users.id) |
| created_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | When it happened |

**Links:** booking_id → bookings.id; created_by → users.id.

**Table: settings**

* **Purpose:** Business settings the owners can change in Admin → Settings: contact details, payment instructions, fees and booking rules.

| Column Name | Data Type | Constraints | Default Value | Description |
| :---- | :---- | :---- | :---- | :---- |
| setting_key | VARCHAR(60) | PRIMARY KEY | - | Name of the setting (e.g. delivery_fee) |
| setting_value | TEXT | NOT NULL | - | Its saved value |
| updated_at | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP (on update) | When it was last changed |

**Links:** None. If a setting has not been saved yet, the default from `includes/config.php` is used.

# IV. USER INTERFACE DESIGN AND SCREEN LAYOUTS

All pages share the same black-and-gold design, the same menu and the same footer, and they adjust to phone screens.

## IV.1 Public and User Interface Screens

### A. Public Navigation and Landing

#### 1. Homepage Interface

The homepage opens with a full-width photo slideshow and the **Book now** button, followed by the services, photos of past events and a 3-step guide to booking.

(SCREENSHOT HERE: 01-home.jpg)

#### 2. Site Navigation Structure

The menu at the top links to Home, Services & Rentals, About Us, Contact and Book now. When logged in, the customer's name opens a menu with My bookings, Book an appointment and Log out; admins also get Admin dashboard. On phones the menu folds into a single button.

**Sitemap:**

* Public: Home · Services & Rentals · About Us · Contact · Log in · Sign up · Forgot password
* Customer: Book now · My bookings · Booking details · Book an appointment
* Admin: Dashboard · Bookings · Calendar · Inventory (Categories, Event packages) · Services · Appointments · Inquiries · Customers · Reports · Accounts · Settings · System

(SCREENSHOT HERE: 02-services-availability.jpg, the Services page checking availability for a date)

### B. Account and User Transaction Pages

#### 1. Authentication Screens

The login and sign-up pages each have a simple form with an eye button on the password boxes. The login page links to *Forgot your password?*.

(SCREENSHOT HERE: login page, not captured yet)

(SCREENSHOT HERE: sign-up page, not captured yet)

#### 2. Core Functional User Screens

* **Booking form:** calendar, live stock per item, services and a running total.

  (SCREENSHOT HERE: 03-booking-form.jpg)

* **Quick-start packages** at the top of the booking form.

  (SCREENSHOT HERE: 19-booking-packages.jpg)

* **Booking form on a phone.**

  (SCREENSHOT HERE: 14-mobile-booking.jpg)

* **Booking details:** status, schedule, items, payments and timeline.

  (SCREENSHOT HERE: 04-booking-details.jpg)

* **Editing a pending booking.**

  (SCREENSHOT HERE: 05-edit-pending-booking.jpg)

* **My bookings.**

  (SCREENSHOT HERE: 06-my-account.jpg)

* **Booking an appointment.**

  (SCREENSHOT HERE: 07-appointment.jpg)

* **Sending a payment screenshot.**

  (SCREENSHOT HERE: 17-customer-payment-proof.jpg)

* **Replies to messages** (My account → Your messages).

  (SCREENSHOT HERE: 22-customer-inquiry-reply.jpg)

## IV.2 Administrator Interface Screens

### A. Administrative Access and Overview

#### 1. Admin Login Interface

Admins use the same login page as customers. After logging in they are taken straight to the dashboard, and the admin menu appears below the main menu.

(SCREENSHOT HERE: login page, the same screenshot as IV.1 B.1)

#### 2. Admin Dashboard

Summary cards (bookings to confirm, payment proofs to check, events in 30 days, money collected this month, balance owed, new messages), followed by the week's setup schedule, appointments and items running low.

(SCREENSHOT HERE: 08-admin-dashboard.jpg)

### B. System Management Modules

#### 1. Record Management Interfaces

* **Bookings list** with filters, search, pages and CSV export.

  (SCREENSHOT HERE: 16-admin-bookings-export.jpg)

* **Calendar and day plan** with the truck load list.

  (SCREENSHOT HERE: 10-admin-calendar-day-plan.jpg)

* **Inventory** with reserved vs. free stock per date.

  (SCREENSHOT HERE: 11-admin-inventory.jpg)

* **Accounts and roles.**

  (SCREENSHOT HERE: 12-admin-accounts.jpg)

* **Reports.**

  (SCREENSHOT HERE: 15-admin-reports.jpg)

* **System check** (used when going live).

  (SCREENSHOT HERE: 13-admin-system-check.jpg)

#### 2. Administrative Action Forms

* **Managing one booking:** confirm, record a payment, change the date, add notes.

  (SCREENSHOT HERE: 09-admin-booking.jpg)

* **Checking a payment screenshot:** accept and record, or reject with a reason.

  (SCREENSHOT HERE: 18-admin-payment-proof-review.jpg)

* **Equipment return and condition check.**

  (SCREENSHOT HERE: 21-admin-return-check.jpg)

* **Settings.**

  (SCREENSHOT HERE: 20-admin-settings.jpg)

# V. DEPLOYMENT, SETUP, AND TESTING DEMONSTRATION

## V.1 Online Deployment Details

### A. Production Environment

* **Live website URL:** https://romerospartyneeds.infinityfreeapp.com
* **Hosting platform:** InfinityFree (free plan) with PHP 8 and MySQL, HTTPS enabled. The database is on InfinityFree's MySQL server, and the files were uploaded with FileZilla (FTP). Live since December 6, 2026.
* **Database connection:** The live database name, username and password are stored only on the server, in `includes/db.local.php`. This file is not in the source code, and the server blocks it from being opened in a browser.

### B. Deployed Functionality Verification

The following were checked on the live website (December 6–8, 2026):

* **Admin → System** shows **0 problems**. The only 2 notes are expected: contact details not entered yet, and email turned off on the free hosting.
* Pages, forms, logins, bookings, payments and admin functions work on the live URL, not only on localhost.
* Protected files and folders (settings, database files, private payment screenshots) show **403 Forbidden**, and mistyped addresses show the site's own **Page not found** page.
* Images, stylesheets and scripts load correctly.
* The demo admin password was changed on the live site.

## V.2 Source Code and Installation Guide

### 1. Source Code Deliverable

The complete PHP and MySQL source code is in the folder **Romeros-Party-Needs.PHP**:

* **Main pages:** index.php, services.php, about.php, contact.php, book.php, booking.php, account.php, appointment.php, login.php, signup.php, logout.php, forgot-password.php, reset-password.php, proof.php (shows payment screenshots to their owner and admins only) and 404.php.
* **Admin panel (/admin):** index.php, bookings.php, booking.php, calendar.php, inventory.php, categories.php, packages.php, services.php, appointments.php, inquiries.php, customers.php, reports.php, users.php, settings.php and system.php.
* **Live data for the pages (/api):** availability.php, calendar.php and slots.php. These return availability as JSON for the calendar and stock counts.
* **Shared code (/includes):** config.php (business rules), db.php (database connection), db.local.example.php (template for server settings), functions.php, booking-functions.php (booking rules), mailer.php, header.php, footer.php, admin-nav.php, photo-field.php, contact-form.php, login-form.php and signup-form.php.
* **Database (/db_setup):** db.sql, db-live.sql, clear-demo-data.sql and migrations/ (upgrades for older databases).
* **Assets (/assets):** css/, js/, img/ and uploads/.
* **Tests (/tests):** run-tests.php, the automated test suite.
* **Documentation (/docs):** SYSTEM-OVERVIEW.md, PROJECT-STATUS.md, SCREENSHOTS.md, DEPLOYMENT.md, CHANGELOG.md, screenshots/ and qa/ (the QA workbook).

### 2. Database Export Setup

* **db_setup/db.sql:** the full database export for a local computer. It creates `romeros_party_db` with all 20 tables and the demo data.
* **db_setup/db-live.sql:** the same, for web hosting (it does not try to create the database, which free hosts do not allow).

**How to import on a local computer (XAMPP):**

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open http://localhost/phpmyadmin and click the **Import** tab.
3. Choose `db_setup/db.sql` and click **Import**. This creates `romeros_party_db` with 20 tables and the demo data. The demo dates are set relative to the day of import.

**How to import on the hosting:** create a database in the hosting control panel, open its phpMyAdmin, and import `db_setup/db-live.sql` into it.

### 3. Local and Server Configuration Instructions

**Local computer:** The default connection settings are in `includes/db.php`:

* host: `localhost`
* user: `root`
* password: (empty)
* database: `romeros_party_db`
* port: `3307`

If your XAMPP MySQL uses port 3306, copy `includes/db.local.example.php` to `includes/db.local.php` and set `$db_port = 3306;`.

**Live server:** Create `includes/db.local.php` on the server only, with the host, username, password and database name from the hosting control panel, and set `$app_env = "production";` so error details are hidden from visitors. Upload all files except the SQL files, tests and documentation. The full step-by-step guide is in `docs/DEPLOYMENT.md`.

## V.3 Demonstration Testing Accounts

These are demo accounts made for testing only. They are not anyone's personal accounts.

### 1. Administrator Test Account

* **Email:** admin@romerospartyneeds.com
* **Password:** (ADMIN PASSWORD HERE)
* **Can do:** everything in the admin panel: confirm, move and cancel bookings, record and check payments, manage equipment, services and packages, close dates, view day plans and truck load lists, manage accounts, change settings, download reports and run the system check.

### 2. Standard User Test Account

* **Email:** juan@example.com
* **Password:** customer123
* **Can do:** everything a customer can: check availability, book an event, edit or cancel a booking, view and print booking details, send payment screenshots, book an appointment, send messages and read replies, and update the profile and password.

### 3. Secondary Customer Test Account

* **Email:** maria@example.com
* **Password:** customer123
* **Can do:** the same as Juan. Maria's demo bookings include a debut on the **same date** as one of Juan's bookings, to show that both customers draw from the same stock and that a service can become fully booked for that day.

# VI. MINIMUM FUNCTIONALITY AND VERIFICATION CHECKLIST

**How it was verified:**

* An automated test suite (`tests/run-tests.php`) opens the real website as a visitor, two customers and an admin, and checks every rule: **242 checks, all passing** (244 with the image extension turned on).
* The group's QA testers recorded their test cases, bugs and results in the QA workbook (`docs/qa/QA-Workbook-v3.xlsx`). All reported bugs were fixed and retested.
* The live website was checked by hand on December 6–8, 2026.

## VI.1 Core Functional Operations

### A. Navigation and User-Side Processing

* **Homepage and navigation:** The homepage and all public pages load without errors, and every menu link goes to the right page on computers and phones.
* **Forms accept valid information:** Contact, sign-up, login, booking and appointment forms save correct information and show a success message.
* **Forms reject wrong or missing information:** Each form explains what to fix. Examples: a date less than 3 days away, more items than are available, a taken appointment slot, an invalid email or phone number, a setup time after the event start, or an empty required field (shown in red on the booking form).
* **Live availability:** Picking a date on the Services or Book now page shows the remaining stock and greys out services that are fully booked.

### B. Database Integration and CRUD Handling

* **Database connection:** The website connects to `romeros_party_db` both locally and on the live hosting. Admin → System confirms all 20 tables are present (0 problems).
* **Create and read:** New accounts, bookings, payments, payment screenshots, appointments, messages and catalog items are saved and appear right away on the customer and admin pages.
* **Update and delete:** Editing a pending booking updates its totals without creating duplicates. Admins can confirm and move bookings, hide items, change roles and settings, void payments, and delete records that are not in use (with their photos).

## VI.2 Security and Access Control

### A. Authentication and Restricted Areas

* **Login and logout:** Customers land on My bookings and admins on the dashboard. Logout ends the session, and the browser's Back button does not show the private page again. Inactive users are logged out after 120 minutes.
* **Restricted pages:**
  * Visitors who are not logged in are sent to the login page when they open Book now, My account or any admin page.
  * Customers who open an admin page get "Admins only" (403).
  * A customer who opens someone else's booking link gets "Booking not found".
  * Deactivated accounts are signed out on their next click.
* **Protected files:** Opening the settings, database or test folders directly in a browser gives 403 Forbidden. Payment screenshots can only be seen by their owner and admins. Forms sent without the security token are refused.

### B. Data Protection

* **Passwords are hashed:** Passwords are stored only as bcrypt hashes. After 5 wrong attempts, logging in is blocked for 15 minutes.
* **SQL injection protection and safe output:** All database queries use prepared statements. Everything shown on a page is escaped. Spreadsheet (CSV) exports are protected against formulas hidden in text.

## VI.3 Live Deployment Stability

### A. Hosting Infrastructure

The website is reachable at https://romerospartyneeds.infinityfreeapp.com and runs fully from the hosting server, without depending on any local computer. The live database is on InfinityFree's MySQL server, HTTPS is on, and Admin → System shows 0 problems.

### B. Asset Integrity

All stylesheets, JavaScript files, fonts and images load on the live site, with no missing files. The main functions (browsing, booking, payments, admin management) were tested on the live version.
