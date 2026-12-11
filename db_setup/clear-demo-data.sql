-- ==========================================================================
-- Removes the DEMO bookings, customers, appointments, payments, inquiries
-- and blocked dates — for when the site goes live with real customers.
--
-- KEEPS: admin accounts, categories, inventory items, services, event packages
-- and settings (edit them under Admin).
--
-- phpMyAdmin: select your database > Import > choose this file.
-- This cannot be undone. Export a backup first if you're unsure.
-- (Payment screenshots in private-uploads/proofs/ stay on disk; delete
-- those files too if you want them gone.)
-- ==========================================================================

DELETE FROM booking_returns;
DELETE FROM payment_proofs;
DELETE FROM payments;
DELETE FROM booking_logs;
DELETE FROM booking_services;
DELETE FROM booking_items;
DELETE FROM appointments;
DELETE FROM bookings;
DELETE FROM inquiries;
DELETE FROM blocked_dates;
DELETE FROM password_resets;
DELETE FROM login_attempts;
DELETE FROM users WHERE role = 'customer';
