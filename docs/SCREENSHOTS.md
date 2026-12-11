# UI Screenshots

Captured from the running system with the demo data (WBS 1.7.2), in the v1.2 design (Tomas's black-and-gold frontend applied to every page). Retaken for v1.3 (Dec 3, 2026), with v1.4 shots added Dec 8, 2026, and the login, sign-up and responsive-design shots added Dec 10, 2026. On Dec 10 the files were renumbered to follow the order below (public, customer, admin, responsive); older CHANGELOG entries use the old numbers. The demo bookings are dated relative to the import day, so dates in your copy will differ.

To retake them after design changes, open the same pages while logged in as the demo accounts listed in [GETTING-STARTED.md](../GETTING-STARTED.md#demo-accounts).

## Public pages

### 1. Home

![Home page](screenshots/01-home.jpg)

### 2. Services & rentals: checking availability for a date
Prices and stock come from the database. Picking a date shows how many of each item are still free.

![Services with availability](screenshots/02-services-availability.jpg)

### 3. Log in
Email and password, with the eye button to show or hide the password, and links to *Forgot your password?* and *Sign up*.

![Login page](screenshots/03-login.jpg)

### 4. Sign up

![Sign-up page](screenshots/04-signup.jpg)

## Customer pages

### 5. Booking form
Availability calendar (green open, yellow almost full, red full/closed), live stock per item, fully booked services disabled, running total and down payment.

![Booking form](screenshots/05-booking-form.jpg)

### 6. Quick-start event packages (v1.4)
Top of the booking form: three ready-made setups with their items, services and an estimated price. **Apply package** fills in the items, services, event type and guests (here *Birthday Essentials*); everything can still be changed, and stock is checked once a date is picked.

![Booking packages](screenshots/06-booking-packages.jpg)

### 7. Booking form on a phone

![Mobile booking](screenshots/07-mobile-booking.jpg)

### 8. Booking details (customer)
Status and payment badges, setup schedule, items, payments, linked appointment and timeline.

![Booking details](screenshots/08-booking-details.jpg)

### 9. Editing a pending booking
Same form, pre-filled (shown for Maria's pending wedding booking). Availability already counts what this booking holds, so it doesn't block itself.

![Edit booking](screenshots/09-edit-pending-booking.jpg)

### 10. My bookings (customer dashboard)

![My account](screenshots/10-my-account.jpg)

### 11. Booking an appointment
Taken slots are crossed out. Appointments can be linked to a booking.

![Appointment](screenshots/11-appointment.jpg)

### 12. Sending a payment screenshot (v1.3)
On the booking page: the proof already sent (*Waiting for review*, with a **Remove** link) and the form for another one, opened. The image in the demo data is a plainly labelled sample, not a real receipt.

![Customer payment proof](screenshots/12-customer-payment-proof.jpg)

### 13. Replies to inquiries (v1.4)
My account → *Your messages*: a written reply from the team under the customer's question, and an older message answered by phone or Messenger.

![Customer inquiry reply](screenshots/13-customer-inquiry-reply.jpg)

## Admin back office

### 14. Dashboard
To-do counts on top (bookings to confirm, **payment proofs to check**, new inquiries), money below, then the week's setups, the proofs waiting, appointments, stock watch and inquiries.

![Admin dashboard](screenshots/14-admin-dashboard.jpg)

### 15. Bookings list with CSV export (v1.1)
Filters, 50 bookings per page, and **Export CSV** for whatever the filters show.

![Bookings with export](screenshots/15-admin-bookings-export.jpg)

### 16. Managing a booking
Confirm / complete / cancel, record payments, reschedule, internal notes, timeline.

![Admin booking](screenshots/16-admin-booking.jpg)

### 17. Reviewing a payment screenshot (v1.3)
The admin opens the thumbnail full size, corrects the amount if needed, then **Accept & record payment** (the payment is created with the method and reference) or **Reject** with a reason the customer sees. Cash payments still go through *Record a payment by hand*.

![Admin payment proof review](screenshots/17-admin-payment-proof-review.jpg)

### 18. Equipment return & condition check (v1.4)
On a booking after its event: returned, damaged and missing counts per item (they must add up to what was rented), an optional fee and note, and an option to deduct broken/lost units from stock. Here 2 of 50 chairs came back damaged, with a ₱200 fee.

![Admin return check](screenshots/18-admin-return-check.jpg)

### 19. Calendar and day plan
Every setup that day in time order, plus the truck load list across all bookings.

![Calendar day plan](screenshots/19-admin-calendar-day-plan.jpg)

### 20. Inventory
Owned vs booked vs free on any chosen date. Add/edit items with photos.

![Inventory](screenshots/20-admin-inventory.jpg)

### 21. Accounts & roles

![Accounts](screenshots/21-admin-accounts.jpg)

### 22. Reports (v1.1)
Headline numbers, booked value by month (hover a month for details), the same data as a table, top rental items, services and event types. Monthly summary and payments download as CSV.

![Reports](screenshots/22-admin-reports.jpg)

### 23. Settings (v1.4)
Admin → Settings: contact details and GCash/bank payment instructions (left blank here until the family gives the real ones, so they stay hidden on the site), and the booking rules (delivery fee, down payment %, crew capacity, notice period, cancel cutoff) without editing code.

![Admin settings](screenshots/23-admin-settings.jpg)

### 24. System check (for deployment)

![System check](screenshots/24-admin-system-check.jpg)

## Responsive design (homepage at common screen sizes)

Full-page captures of the homepage using the browser's device toolbar (Dec 10, 2026). The layout adjusts at each width: below 1200px (laptop size and smaller), the top menu folds into a single menu button (☰). Images were saved at normal (1×) size to keep the repository small.

| # | Screen size | Width |
|---|---|---|
| 25 | 4K | 2560px |
| 26 | Laptop L | 1440px |
| 27 | Laptop | 1024px |
| 28 | Tablet | 768px |
| 29 | Tablet, menu button | 768px |
| 30 | Mobile L | 425px |
| 31 | Mobile L, menu button | 425px |
| 32 | Mobile M | 375px |
| 33 | Mobile S | 320px |

### 25. 4K (2560px)

![Home at 2560px](screenshots/25-responsive-4k-2560px.jpg)

### 26. Laptop L (1440px)

![Home at 1440px](screenshots/26-responsive-laptop-l-1440px.jpg)

### 27. Laptop (1024px)

![Home at 1024px](screenshots/27-responsive-laptop-1024px.jpg)

### 28. Tablet (768px)

![Home at 768px](screenshots/28-responsive-tablet-768px.jpg)

### 29. Tablet: menu button

![Tablet menu button](screenshots/29-responsive-tablet-menu.jpg)

### 30. Mobile L (425px)

![Home at 425px](screenshots/30-responsive-mobile-l-425px.jpg)

### 31. Mobile L: menu button

![Mobile menu button](screenshots/31-responsive-mobile-l-menu.jpg)

### 32. Mobile M (375px)

![Home at 375px](screenshots/32-responsive-mobile-m-375px.jpg)

### 33. Mobile S (320px)

![Home at 320px](screenshots/33-responsive-mobile-s-320px.jpg)
