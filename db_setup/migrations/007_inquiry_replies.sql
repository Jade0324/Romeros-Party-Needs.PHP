-- ==========================================================================
-- Migration 007 — Replies to inquiries (QA round 1).
-- The admin writes the reply on Admin > Inquiries; the customer sees it under
-- My account > Your messages (and gets it by email when email is set up).
-- Only needed for databases created from an older db.sql. Safe for data:
-- adds three empty, nullable columns; no rows are changed or deleted.
-- ==========================================================================

ALTER TABLE inquiries
  ADD COLUMN reply      TEXT NULL AFTER inquiry,
  ADD COLUMN replied_at DATETIME NULL AFTER reply,
  ADD COLUMN replied_by INT UNSIGNED NULL AFTER replied_at,
  ADD CONSTRAINT fk_inq_replier FOREIGN KEY (replied_by) REFERENCES users(id) ON DELETE SET NULL;
