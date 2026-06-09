-- Run once in phpMyAdmin or: mysql -u root multi_vendor_gym < fix_super_admin_passwords.sql
-- Sets Admin@123 for: (1) seeded admin@platform.local, (2) any row with a non-bcrypt hash

USE multi_vendor_gym;

-- Default platform login
INSERT INTO super_admins (email, password_hash, full_name) VALUES (
  'admin@platform.local',
  '$2y$10$.h9t1c.9BPp3wb3haPxC6u6lF6Ks9EypRx0Gh.dc4UgcTjX9HAGK.',
  'Platform Super Admin'
) ON DUPLICATE KEY UPDATE
  password_hash = VALUES(password_hash),
  full_name = VALUES(full_name);

-- Repair rows where password was stored as plain text / wrong length (password_verify would always fail)
UPDATE super_admins SET password_hash = '$2y$10$.h9t1c.9BPp3wb3haPxC6u6lF6Ks9EypRx0Gh.dc4UgcTjX9HAGK.'
WHERE password_hash NOT LIKE '$2y$%' OR CHAR_LENGTH(password_hash) < 50;
