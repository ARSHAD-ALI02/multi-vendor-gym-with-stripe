-- =============================================================================
-- Multi-Vendor Gym Management System — MySQL schema (multi-tenant by gym_id)
-- Import via phpMyAdmin or: mysql -u root -p < database.sql
-- Default Super Admin (demo only): admin@platform.local / Admin@123 — CHANGE AFTER INSTALL
-- =============================================================================

CREATE DATABASE IF NOT EXISTS multi_vendor_gym
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE multi_vendor_gym;

-- -----------------------------------------------------------------------------
-- Super Admin: approves vendors; separate from gym tenants
-- -----------------------------------------------------------------------------
CREATE TABLE super_admins (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email           VARCHAR(255) NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL,
  full_name       VARCHAR(150) NOT NULL,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Vendors (gym owners). approval_status gates visibility on public directory
-- -----------------------------------------------------------------------------
CREATE TABLE vendors (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email               VARCHAR(255) NOT NULL UNIQUE,
  password_hash       VARCHAR(255) NOT NULL,
  full_name           VARCHAR(150) NOT NULL,
  phone               VARCHAR(40) NULL,
  number_of_trainers  INT UNSIGNED NOT NULL DEFAULT 0,
  approval_status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- One gym listing per vendor (tenant root). All trainers/plans/members scope here
-- -----------------------------------------------------------------------------
CREATE TABLE gyms (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id     INT UNSIGNED NOT NULL UNIQUE,
  name          VARCHAR(200) NOT NULL,
  tagline       VARCHAR(255) NULL,
  description   TEXT NULL,
  address       VARCHAR(255) NULL,
  city          VARCHAR(100) NULL,
  phone         VARCHAR(40) NULL,
  image_url     VARCHAR(500) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_gyms_vendor
    FOREIGN KEY (vendor_id) REFERENCES vendors(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Trainers belong to exactly one gym
-- -----------------------------------------------------------------------------
CREATE TABLE trainers (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gym_id      INT UNSIGNED NOT NULL,
  full_name   VARCHAR(150) NOT NULL,
  specialty   VARCHAR(150) NULL,
  bio         TEXT NULL,
  photo_url   VARCHAR(500) NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_trainers_gym
    FOREIGN KEY (gym_id) REFERENCES gyms(id)
    ON DELETE CASCADE,
  INDEX idx_trainers_gym (gym_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Membership plans defined by each vendor for their gym
-- -----------------------------------------------------------------------------
CREATE TABLE membership_plans (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gym_id           INT UNSIGNED NOT NULL,
  name             VARCHAR(120) NOT NULL,
  description      TEXT NULL,
  price            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  duration_months  INT UNSIGNED NOT NULL DEFAULT 1,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_plans_gym
    FOREIGN KEY (gym_id) REFERENCES gyms(id)
    ON DELETE CASCADE,
  INDEX idx_plans_gym (gym_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Members (gym users). Email unique globally for simple single login portal
-- -----------------------------------------------------------------------------
CREATE TABLE members (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gym_id               INT UNSIGNED NOT NULL,
  membership_plan_id   INT UNSIGNED NOT NULL,
  full_name            VARCHAR(150) NOT NULL,
  email                VARCHAR(255) NOT NULL UNIQUE,
  cnic                 VARCHAR(20) NOT NULL,
  phone                VARCHAR(40) NULL,
  photo_url            VARCHAR(500) NULL,
  password_hash        VARCHAR(255) NOT NULL,
  amount_paid          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  joined_at            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  membership_start     DATE NULL,
  membership_end       DATE NULL,
  status               ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  CONSTRAINT fk_members_gym
    FOREIGN KEY (gym_id) REFERENCES gyms(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_members_plan
    FOREIGN KEY (membership_plan_id) REFERENCES membership_plans(id)
    ON DELETE RESTRICT,
  INDEX idx_members_gym (gym_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Seed: one Super Admin (password: Admin@123)
-- -----------------------------------------------------------------------------
INSERT INTO super_admins (email, password_hash, full_name) VALUES (
  'admin@platform.local',
  '$2y$10$.h9t1c.9BPp3wb3haPxC6u6lF6Ks9EypRx0Gh.dc4UgcTjX9HAGK.',
  'Platform Super Admin'
);
