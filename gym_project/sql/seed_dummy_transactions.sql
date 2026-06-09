-- =============================================================================
-- Dummy rows for `transactions` (Stripe ledger) — dev / demo only
-- Database: multi_vendor_gym (match db_connection.php DB_NAME)
--
-- Prerequisites:
--   - `transactions` table exists (see create_transactions_table.sql)
--   - At least one row in `members` (with matching gym → vendor via `gyms`)
--
-- These payment_intent ids are fake; they will NOT conflict with real Stripe IDs
-- if you use the pi_dummy_seed_* prefix only here.
-- =============================================================================

USE multi_vendor_gym;

-- Row 1: $100.00 → 30% / 70% split
INSERT INTO transactions (
  member_id,
  vendor_id,
  membership_plan_id,
  total_amount_paid,
  admin_commission,
  vendor_earnings,
  stripe_payment_intent_id,
  payment_status
)
SELECT
  m.id,
  g.vendor_id,
  m.membership_plan_id,
  100.00,
  30.00,
  70.00,
  'pi_dummy_seed_0001',
  'succeeded'
FROM members m
INNER JOIN gyms g ON g.id = m.gym_id
ORDER BY m.id ASC
LIMIT 1;

-- Row 2: $49.99 split (same member is fine for demo)
INSERT INTO transactions (
  member_id,
  vendor_id,
  membership_plan_id,
  total_amount_paid,
  admin_commission,
  vendor_earnings,
  stripe_payment_intent_id,
  payment_status
)
SELECT
  m.id,
  g.vendor_id,
  m.membership_plan_id,
  4900.99,
  1500.00,
  3400.99,
  'pi_dummy_seed_0002',
  'succeeded'
FROM members m
INNER JOIN gyms g ON g.id = m.gym_id
ORDER BY m.id ASC
LIMIT 1;

-- Row 3: $250.00 split
INSERT INTO transactions (
  member_id,
  vendor_id,
  membership_plan_id,
  total_amount_paid,
  admin_commission,
  vendor_earnings,
  stripe_payment_intent_id,
  payment_status
)
SELECT
  m.id,
  g.vendor_id,
  m.membership_plan_id,
  25000.00,
  7500.00,
  17500.00,
  'pi_dummy_seed_0003',
  'succeeded'
FROM members m
INNER JOIN gyms g ON g.id = m.gym_id
ORDER BY m.id ASC
LIMIT 1;

-- Optional: second member if you have at least two (different vendor/member story)
INSERT INTO transactions (
  member_id,
  vendor_id,
  membership_plan_id,
  total_amount_paid,
  admin_commission,
  vendor_earnings,
  stripe_payment_intent_id,
  payment_status
)
SELECT
  m.id,
  g.vendor_id,
  m.membership_plan_id,
  19900.00,
  5970.00,
  13930.00,
  'pi_dummy_seed_0004',
  'succeeded'
FROM members m
INNER JOIN gyms g ON g.id = m.gym_id
ORDER BY m.id ASC
LIMIT 1 OFFSET 1;

-- If you added selected_trainer_id / booked_time_slot on transactions, you can update later:
-- UPDATE transactions SET selected_trainer_id = 1, booked_time_slot = 'Monday 09:00-10:00'
-- WHERE stripe_payment_intent_id = 'pi_dummy_seed_0001';
