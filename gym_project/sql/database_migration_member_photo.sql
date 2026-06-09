-- Run once if your DB was created before member photo_url existed:
USE multi_vendor_gym;
ALTER TABLE members ADD COLUMN photo_url VARCHAR(500) NULL AFTER phone;
