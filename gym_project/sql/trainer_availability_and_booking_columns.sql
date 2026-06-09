-- =============================================================================
-- Dynamic trainer selection & time-slot booking — run once on multi_vendor_gym
-- (see db_connection.php DB_NAME). Adjust if your DB name differs.
-- =============================================================================

USE multi_vendor_gym;

-- -----------------------------------------------------------------------------
-- 1) trainer_availability: one row = one offerable slot for a trainer.
--    day_of_week: 1 = Monday … 7 = Sunday (ISO-style, easy for sorting).
--    is_booked: 0 = still available in the dropdown; 1 = taken (hide from list).
--    When a member completes booking, set is_booked = 1 for the chosen row
--    (your registration handler should UPDATE this table).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS trainer_availability (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trainer_id    INT UNSIGNED NOT NULL,
  day_of_week   TINYINT UNSIGNED NOT NULL COMMENT '1=Monday through 7=Sunday',
  start_time    TIME NOT NULL,
  end_time      TIME NOT NULL,
  is_booked     TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=available, 1=booked',
  CONSTRAINT fk_availability_trainer
    FOREIGN KEY (trainer_id) REFERENCES trainers(id)
    ON DELETE CASCADE,
  INDEX idx_availability_trainer_booked (trainer_id, is_booked),
  INDEX idx_availability_day (trainer_id, day_of_week, start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2) members: store which trainer and slot the member chose at registration.
--    booked_time_slot: human-readable label (e.g. "Monday 09:00-10:00") and/or
--    you can store the availability row id as text ("id:42") — pick one convention
--    in your form + process_member_register.php and stay consistent.
-- -----------------------------------------------------------------------------
ALTER TABLE members
  ADD COLUMN selected_trainer_id INT UNSIGNED NULL DEFAULT NULL
    COMMENT 'Trainer chosen at signup'
    AFTER membership_plan_id,
  ADD COLUMN booked_time_slot VARCHAR(120) NULL DEFAULT NULL
    COMMENT 'Label or id reference for the booked slot'
    AFTER selected_trainer_id;

ALTER TABLE members
  ADD CONSTRAINT fk_members_selected_trainer
    FOREIGN KEY (selected_trainer_id) REFERENCES trainers(id)
    ON DELETE SET NULL;

-- -----------------------------------------------------------------------------
-- 3) transactions: optional mirror for paid checkouts (Stripe / reporting).
--    Skip this block if you have not created the `transactions` table yet.
-- -----------------------------------------------------------------------------
ALTER TABLE transactions
  ADD COLUMN selected_trainer_id INT UNSIGNED NULL DEFAULT NULL
    AFTER membership_plan_id,
  ADD COLUMN booked_time_slot VARCHAR(120) NULL DEFAULT NULL
    AFTER selected_trainer_id;

ALTER TABLE transactions
  ADD CONSTRAINT fk_transactions_selected_trainer
    FOREIGN KEY (selected_trainer_id) REFERENCES trainers(id)
    ON DELETE SET NULL;

-- -----------------------------------------------------------------------------
-- Example seed (optional): one open slot for trainer id 1, Monday 09:00–10:00
-- -----------------------------------------------------------------------------
-- INSERT INTO trainer_availability (trainer_id, day_of_week, start_time, end_time, is_booked)
-- VALUES (5, 7, '09:00:00 AM', '10:00:00 PM', 0);
