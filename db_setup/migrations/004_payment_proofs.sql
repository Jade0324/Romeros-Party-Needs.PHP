-- ==========================================================================
-- Migration 004 — customers can send a payment screenshot (v1.3).
-- Only needed for databases created from an older db.sql. Safe for data:
-- it only adds a new table. If you get "Table 'payment_proofs' already
-- exists", it was already applied.
--
-- Also upload the private-uploads/ folder (with its .htaccess) and make
-- private-uploads/proofs/ writable, like assets/uploads/.
-- ==========================================================================

-- Payment screenshots customers send (GCash / bank transfer). An admin checks
-- each one, then records it as a payment (payment_id) or rejects it with a
-- reason the customer can see. The image itself is in private-uploads/.
CREATE TABLE payment_proofs (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id   INT UNSIGNED NOT NULL,
  uploaded_by  INT UNSIGNED NULL,
  amount       DECIMAL(10,2) NOT NULL,
  method       ENUM('gcash','bank_transfer') NOT NULL,
  reference_no VARCHAR(100) NULL,
  paid_on      DATE NOT NULL,
  image        VARCHAR(255) NOT NULL,
  note         VARCHAR(255) NULL,
  status       ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  review_note  VARCHAR(255) NULL,
  payment_id   INT UNSIGNED NULL,
  reviewed_by  INT UNSIGNED NULL,
  reviewed_at  DATETIME NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_proof_status (status, created_at),
  CONSTRAINT fk_proof_booking  FOREIGN KEY (booking_id)  REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_proof_user     FOREIGN KEY (uploaded_by) REFERENCES users(id)    ON DELETE SET NULL,
  CONSTRAINT fk_proof_payment  FOREIGN KEY (payment_id)  REFERENCES payments(id) ON DELETE SET NULL,
  CONSTRAINT fk_proof_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;
