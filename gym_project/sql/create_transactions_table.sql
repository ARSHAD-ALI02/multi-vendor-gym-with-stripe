-- =============================================================================
-- Stripe payment ledger: one row per successful Checkout (test or live).
-- Run once in database `multi_vendor_gym` (see db_connection.php DB_NAME).
-- =============================================================================

CREATE TABLE IF NOT EXISTS transactions (
  transaction_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id              INT UNSIGNED NOT NULL,
  vendor_id              INT UNSIGNED NOT NULL,
  membership_plan_id     INT UNSIGNED NOT NULL,
  total_amount_paid      DECIMAL(10,2) NOT NULL COMMENT 'Amount in main currency unit (e.g. USD), not cents',
  admin_commission       DECIMAL(10,2) NOT NULL COMMENT '30% platform commission',
  vendor_earnings        DECIMAL(10,2) NOT NULL COMMENT '70% to gym owner',
  stripe_payment_intent_id VARCHAR(255) NOT NULL,
  payment_status         VARCHAR(32) NOT NULL DEFAULT 'pending',
  created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_stripe_payment_intent (stripe_payment_intent_id),
  KEY idx_transactions_member (member_id),
  KEY idx_transactions_vendor (vendor_id),
  KEY idx_transactions_plan (membership_plan_id),
  CONSTRAINT fk_transactions_member
    FOREIGN KEY (member_id) REFERENCES members(id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_transactions_vendor
    FOREIGN KEY (vendor_id) REFERENCES vendors(id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_transactions_plan
    FOREIGN KEY (membership_plan_id) REFERENCES membership_plans(id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
