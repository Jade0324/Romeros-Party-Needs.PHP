# UI Screenshots

Captured from the running system with the demo data (WBS 1.6.2), in the v1.2 design (Tomas's black-and-gold frontend applied to every page). Retaken for v1.3 (Dec 3, 2026), with two new shots of payment screenshots (17, 18). Four v1.4 shots added Dec 8, 2026 (19–22): event packages, Settings, the return check and inquiry replies. The demo bookings are dated relative to the import day, so dates in your copy will differ.

To retake them after design changes, open the same pages while logged in as the demo accounts listed in [GETTING-STARTED.md](../GETTING-STARTED.md#demo-accounts).

## Public & customer pages

### 1. Home
![Home page](screenshots/01-home.jpg)

### 2. Services & rentals: checking availability for a date
Prices and stock come from the database. Picking a date shows how many of each item are still free.
![Services with availability](screenshots/02-services-availability.jpg)

### 3. Booking form
Availability calendar (green open, yellow almost full, red full/closed), live stock per item, fully booked services disabled, running total and down payment.
![Booking form](screenshots/03-booking-form.jpg)

### 4. Booking details (customer)
Status and payment badges, setup schedule, items, payments, linked appointment and timeline.
![Booking details](screenshots/04-booking-details.jpg)

### 5. Editing a pending booking
Same form, pre-filled (shown for Maria's pending wedding booking). Availability already counts what this booking holds, so it doesn't block itself.
![Edit booking](screenshots/05-edit-pending-booking.jpg)

### 6. My bookings (customer dashboard)
![My account](screenshots/06-my-account.jpg)

### 7. Booking an appointment
Taken slots are crossed out. Appointments can be linked to a booking.
![Appointment](screenshots/07-appointment.jpg)

### 14. Booking form on a phone
![Mobile booking](screenshots/14-mobile-booking.jpg)

### 17. Sending a payment screenshot (v1.3)
On the booking page: the proof already sent (*Waiting for review*, with a **Remove** link) and the form for another one, opened. The image in the demo data is a plainly labelled sample, not a real receipt.
![Customer payment proof](screenshots/17-customer-payment-proof.jpg)

### 19. Quick-start event packages (v1.4)
Top of the booking form: three ready-made setups with their items, services and an estimated price. **Apply package** fills in the items, services, event type and guests (here *Birthday Essentials*); everything can still be changed, and stock is checked once a date is picked.
![Booking packages](screenshots/19-booking-packages.jpg)

### 22. Replies to inquiries (v1.4)
My account → *Your messages*: a written reply from the team under the customer's question, and an older message answered by phone or Messenger.
![Customer inquiry reply](screenshots/22-customer-inquiry-reply.jpg)

## Admin back office

### 8. Dashboard
To-do counts on top (bookings to confirm, **payment proofs to check**, new inquiries), money below, then the week's setups, the proofs waiting, appointments, stock watch and inquiries.
![Admin dashboard](screenshots/08-admin-dashboard.jpg)

### 9. Managing a booking
Confirm / complete / cancel, record payments, reschedule, internal notes, timeline.
![Admin booking](screenshots/09-admin-booking.jpg)

### 10. Calendar and day plan
Every setup that day in time order, plus the truck load list across all bookings.
![Calendar day plan](screenshots/10-admin-calendar-day-plan.jpg)

### 11. Inventory
Owned vs booked vs free on any chosen date. Add/edit items with photos.
![Inventory](screenshots/11-admin-inventory.jpg)

### 12. Accounts & roles
![Accounts](screenshots/12-admin-accounts.jpg)

### 13. System check (for deployment)
![System check](screenshots/13-admin-system-check.jpg)

### 15. Reports (v1.1)
Headline numbers, booked value by month (hover a month for details), the same data as a table, top rental items, services and event types. Monthly summary and payments download as CSV.
![Reports](screenshots/15-admin-reports.jpg)

### 16. Bookings list with CSV export (v1.1)
Filters, 50 bookings per page, and **Export CSV** for whatever the filters show.
![Bookings with export](screenshots/16-admin-bookings-export.jpg)

### 18. Reviewing a payment screenshot (v1.3)
The admin opens the thumbnail full size, corrects the amount if needed, then **Accept & record payment** (the payment is created with the method and reference) or **Reject** with a reason the customer sees. Cash payments still go through *Record a payment by hand*.
![Admin payment proof review](screenshots/18-admin-payment-proof-review.jpg)

### 20. Settings (v1.4)
Admin → Settings: contact details and GCash/bank payment instructions (left blank here until the family gives the real ones, so they stay hidden on the site), and the booking rules (delivery fee, down payment %, crew capacity, notice period, cancel cutoff) without editing code.
![Admin settings](screenshots/20-admin-settings.jpg)

### 21. Equipment return & condition check (v1.4)
On a booking after its event: returned, damaged and missing counts per item (they must add up to what was rented), an optional fee and note, and an option to deduct broken/lost units from stock. Here 2 of 50 chairs came back damaged, with a ₱200 fee.
![Admin return check](screenshots/21-admin-return-check.jpg)
