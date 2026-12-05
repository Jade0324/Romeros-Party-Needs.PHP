-- ==========================================================================
-- Migration 005 — v1.4 operations, settings, payment voids & password reset.
-- Only needed for databases created from an older db.sql. Safe for data:
-- it adds new tables, nullable columns, and unique keys without deleting rows.
-- ==========================================================================

CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(60)  NOT NULL PRIMARY KEY,
  setting_value TEXT         NOT NULL,
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
  ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER is_active;

CREATE TABLE IF NOT EXISTS password_resets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reset_user (user_id, expires_at),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE payments
  ADD COLUMN voided_at   DATETIME NULL AFTER recorded_by,
  ADD COLUMN voided_by   INT UNSIGNED NULL AFTER voided_at,
  ADD COLUMN void_reason VARCHAR(255) NULL AFTER voided_by,
  ADD CONSTRAINT fk_pay_voider FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS booking_returns (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id     INT UNSIGNED NOT NULL,
  item_id        INT UNSIGNED NOT NULL,
  rented_qty     INT UNSIGNED NOT NULL,
  returned_qty   INT UNSIGNED NOT NULL,
  damaged_qty    INT UNSIGNED NOT NULL DEFAULT 0,
  missing_qty    INT UNSIGNED NOT NULL DEFAULT 0,
  damage_fee     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  stock_deducted INT UNSIGNED NOT NULL DEFAULT 0,
  notes          VARCHAR(255) NULL,
  recorded_by    INT UNSIGNED NULL,
  recorded_at    DATETIME NOT NULL,
  UNIQUE KEY uk_return_booking_item (booking_id, item_id),
  CONSTRAINT fk_ret_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_ret_item    FOREIGN KEY (item_id)    REFERENCES inventory_items(id),
  CONSTRAINT fk_ret_user    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE booking_items    ADD UNIQUE KEY uk_bi_booking_item (booking_id, item_id);
ALTER TABLE booking_services ADD UNIQUE KEY uk_bs_booking_service (booking_id, service_id);
