-- ============================================================================
-- GoTogether — Ride Booking & Local Mobility Platform
-- Database schema (SW302 Web Engineering project)          v2.1 — P1 delivery
-- ============================================================================
-- Target: MySQL 5.7+ / MariaDB 10.4+  (InnoDB, utf8mb4)
--         Verified against MariaDB 10.4.34 in the P1 verification run and to be
--         imported via phpMyAdmin on XAMPP (steps in README, Phase D).
--
-- DESIGN CONVENTIONS
--   * snake_case, singular table names, *_id primary keys, *_at timestamps
--   * money DECIMAL(10,2) — never FLOAT; percentages DECIMAL(5,2)
--   * coordinates DECIMAL(9,6) — PLACEHOLDER simulation values only (see seed)
--   * all FK actions RESTRICT: history is never destroyed by cascades
--   * ENUM statuses are ALSO validated in PHP (defence in depth)
--
-- THE 14 TABLES (summary — full explanation in Phase A planning doc)
--   1.  users                 single identity table for all 4 roles
--   2.  drivers               1:1 driver profile (UNIQUE user_id)
--   3.  vehicles              driver vehicles (owner FK, unique plate)
--   4.  payment_methods       seed-managed (cash | simulated_card)
--   5.  fare_settings         versioned tariff; max ONE active row
--   6.  landmarks             demo reference points for distance simulation
--   7.  rides                 core transactional table
--   8.  ride_status_history   append-only workflow audit trail
--   9.  ride_declines         per-driver rejections (not cancellation)
--  10.  payments              1:1 settlement per ride (unique ride_id)
--  11.  ratings               bidirectional, UNIQUE(ride_id, rater_role)
--  12.  complaints            lifecycle + resolution notes + is_archived
--  13.  alternative_transport admin-managed sample mobility options
--  14.  settings              platform config incl. demonstration city
--
-- v2.1 AMENDMENTS APPLIED HERE
--   * payments.status = pending | simulated_paid | cancelled  (only reachable
--     states: settlement happens ONLY at completion, and completed rides are
--     never cancellable → refunded/failed were unreachable)
--   * fare_settings.cancellation_fee REMOVED — no cancellation fees are charged
--   * complaints.is_archived added (R52: admin-only soft archive)
--   * settings seeded with Badr City / Cairo, Egypt / EGP
--   * rides: stored generated columns give DB-LEVEL enforcement of
--     "one active ride per passenger/driver" (MariaDB ≥10.2 / MySQL ≥5.7)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `alternative_transport`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `ratings`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `ride_declines`;
DROP TABLE IF EXISTS `ride_status_history`;
DROP TABLE IF EXISTS `rides`;
DROP TABLE IF EXISTS `landmarks`;
DROP TABLE IF EXISTS `fare_settings`;
DROP TABLE IF EXISTS `payment_methods`;
DROP TABLE IF EXISTS `vehicles`;
DROP TABLE IF EXISTS `drivers`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. users — single identity table for all four roles.
--    PK user_id; UNIQUE email (stored lowercase), phone; INDEX role/status.
--    No hard delete: account_status = 'suspended'.
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `user_id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(120) NOT NULL,
    `email`         VARCHAR(190) NOT NULL,
    `phone`         VARCHAR(20)  NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('passenger','driver','operations','admin') NOT NULL DEFAULT 'passenger',
    `account_status` ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_status` (`account_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. drivers — 1:1 profile for users whose role is 'driver'.
--    availability is the single matching source of truth.
-- ----------------------------------------------------------------------------
CREATE TABLE `drivers` (
    `driver_id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED NOT NULL,
    `license_number`  VARCHAR(40)  NOT NULL,
    `approval_status` ENUM('pending','approved','suspended') NOT NULL DEFAULT 'pending',
    `availability`    ENUM('offline','available','on_trip') NOT NULL DEFAULT 'offline',
    `photo_path`      VARCHAR(255) NULL DEFAULT NULL,
    `rating_avg`      DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    `rating_count`    INT UNSIGNED NOT NULL DEFAULT 0,
    `total_trips`     INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`driver_id`),
    UNIQUE KEY `uq_drivers_user` (`user_id`),
    UNIQUE KEY `uq_drivers_license` (`license_number`),
    KEY `idx_drivers_matching` (`approval_status`, `availability`),
    CONSTRAINT `fk_drivers_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. vehicles — driver-owned; soft delete via status while referenced by rides.
-- ----------------------------------------------------------------------------
CREATE TABLE `vehicles` (
    `vehicle_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `driver_id`    INT UNSIGNED NOT NULL,
    `make`         VARCHAR(60) NOT NULL,
    `model`        VARCHAR(60) NOT NULL,
    `year`         SMALLINT UNSIGNED NOT NULL,
    `color`        VARCHAR(40) NOT NULL,
    `plate_number` VARCHAR(20) NOT NULL,
    `capacity`     TINYINT UNSIGNED NOT NULL DEFAULT 4,
    `category`     ENUM('economy','comfort','van') NOT NULL DEFAULT 'economy',
    `image_path`   VARCHAR(255) NULL DEFAULT NULL,
    `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`vehicle_id`),
    UNIQUE KEY `uq_vehicles_plate` (`plate_number`),
    KEY `idx_vehicles_driver` (`driver_id`),
    KEY `idx_vehicles_status` (`status`),
    CONSTRAINT `fk_vehicles_driver` FOREIGN KEY (`driver_id`)
        REFERENCES `drivers` (`driver_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. payment_methods — seed-managed reference data (no admin CRUD in scope).
--    kind carries the simulation semantics; there is NO card data anywhere.
-- ----------------------------------------------------------------------------
CREATE TABLE `payment_methods` (
    `method_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`       VARCHAR(40) NOT NULL,
    `name`       VARCHAR(80) NOT NULL,
    `kind`       ENUM('cash','simulated_card') NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` SMALLINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`method_id`),
    UNIQUE KEY `uq_payment_methods_code` (`code`),
    KEY `idx_payment_methods_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. fare_settings — versioned tariff. Exactly ONE active row is enforced by a
--    stored generated column + unique key. Never hard deleted (rides reference it).
-- ----------------------------------------------------------------------------
CREATE TABLE `fare_settings` (
    `fare_setting_id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `currency`             VARCHAR(3) NOT NULL DEFAULT 'EGP',
    `base_fare`            DECIMAL(10,2) NOT NULL,
    `price_per_km`         DECIMAL(10,2) NOT NULL,
    `price_per_minute`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `booking_fee`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `service_fee_percent`  DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `min_fare`             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `avg_speed_kmh`        DECIMAL(5,2)  NOT NULL DEFAULT 30.00,
    `pickup_buffer_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 4,
    `default_distance_km`  DECIMAL(6,2)  NOT NULL DEFAULT 7.50,
    `is_active`            TINYINT(1) NOT NULL DEFAULT 1,
    `effective_from`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_by`           INT UNSIGNED NOT NULL,
    `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `active_marker`        TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `is_active` = 1 THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (`fare_setting_id`),
    UNIQUE KEY `uq_fare_settings_one_active` (`active_marker`),
    KEY `idx_fare_settings_active` (`is_active`),
    CONSTRAINT `fk_fare_settings_user` FOREIGN KEY (`updated_by`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. landmarks — demonstration reference points used ONLY by the distance
--    simulation. Every seeded row is fictional demo data (is_demo = 1).
-- ----------------------------------------------------------------------------
CREATE TABLE `landmarks` (
    `landmark_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120) NOT NULL,
    `area`        VARCHAR(120) NOT NULL,
    `latitude`    DECIMAL(9,6) NOT NULL,
    `longitude`   DECIMAL(9,6) NOT NULL,
    `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
    `is_demo`     TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`landmark_id`),
    KEY `idx_landmarks_area` (`area`),
    KEY `idx_landmarks_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. rides — core transactional table.
--    Generated stored columns enforce, at DATABASE level, at most one
--    non-terminal ride per passenger and one active ride per driver.
--    Terminal statuses (completed/cancelled) → NULL → slots freed.
-- ----------------------------------------------------------------------------
CREATE TABLE `rides` (
    `ride_id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `passenger_id`         INT UNSIGNED NOT NULL,
    `driver_id`            INT UNSIGNED NULL DEFAULT NULL,
    `vehicle_id`           INT UNSIGNED NULL DEFAULT NULL,
    `pickup_location`      VARCHAR(190) NOT NULL,
    `pickup_landmark_id`   INT UNSIGNED NULL DEFAULT NULL,
    `destination_location` VARCHAR(190) NOT NULL,
    `destination_landmark_id` INT UNSIGNED NULL DEFAULT NULL,
    `estimated_distance_km` DECIMAL(6,2) NOT NULL,
    `estimated_duration_min` SMALLINT UNSIGNED NOT NULL,
    `fare_setting_id`      INT UNSIGNED NOT NULL,
    `base_fare_snapshot`   DECIMAL(10,2) NOT NULL,
    `distance_fare_snapshot` DECIMAL(10,2) NOT NULL,
    `duration_fare_snapshot` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `fees_snapshot`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_fare`           DECIMAL(10,2) NOT NULL,
    `currency`             VARCHAR(3) NOT NULL DEFAULT 'EGP',
    `status`               ENUM('pending','accepted','driver_arriving','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
    `cancellation_reason`  VARCHAR(255) NULL DEFAULT NULL,
    `cancelled_by`         INT UNSIGNED NULL DEFAULT NULL,
    `requested_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `accepted_at`          DATETIME NULL DEFAULT NULL,
    `started_at`           DATETIME NULL DEFAULT NULL,
    `completed_at`         DATETIME NULL DEFAULT NULL,
    `cancelled_at`         DATETIME NULL DEFAULT NULL,
    `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `active_passenger_id`  INT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN `status` IN ('pending','accepted','driver_arriving','in_progress')
             THEN `passenger_id` ELSE NULL END) STORED,
    `active_driver_id`     INT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN `status` IN ('accepted','driver_arriving','in_progress')
             THEN `driver_id` ELSE NULL END) STORED,
    PRIMARY KEY (`ride_id`),
    UNIQUE KEY `uq_rides_active_passenger` (`active_passenger_id`),
    UNIQUE KEY `uq_rides_active_driver` (`active_driver_id`),
    KEY `idx_rides_passenger_status` (`passenger_id`, `status`),
    KEY `idx_rides_driver_status` (`driver_id`, `status`),
    KEY `idx_rides_status_requested` (`status`, `requested_at`),
    KEY `idx_rides_requested` (`requested_at`),
    CONSTRAINT `fk_rides_passenger` FOREIGN KEY (`passenger_id`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_rides_driver` FOREIGN KEY (`driver_id`)
        REFERENCES `drivers` (`driver_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_rides_vehicle` FOREIGN KEY (`vehicle_id`)
        REFERENCES `vehicles` (`vehicle_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_rides_pickup_landmark` FOREIGN KEY (`pickup_landmark_id`)
        REFERENCES `landmarks` (`landmark_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_rides_destination_landmark` FOREIGN KEY (`destination_landmark_id`)
        REFERENCES `landmarks` (`landmark_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_rides_fare_setting` FOREIGN KEY (`fare_setting_id`)
        REFERENCES `fare_settings` (`fare_setting_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_rides_cancelled_by` FOREIGN KEY (`cancelled_by`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. ride_status_history — append-only audit trail of every transition,
--    including every cancellation (actor + reason in note). Never updated/deleted.
-- ----------------------------------------------------------------------------
CREATE TABLE `ride_status_history` (
    `history_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ride_id`     INT UNSIGNED NOT NULL,
    `from_status` ENUM('pending','accepted','driver_arriving','in_progress','completed','cancelled') NULL DEFAULT NULL,
    `to_status`   ENUM('pending','accepted','driver_arriving','in_progress','completed','cancelled') NOT NULL,
    `changed_by`  INT UNSIGNED NULL DEFAULT NULL,
    `note`        VARCHAR(255) NULL DEFAULT NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_history_ride_time` (`ride_id`, `created_at`),
    CONSTRAINT `fk_history_ride` FOREIGN KEY (`ride_id`)
        REFERENCES `rides` (`ride_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. ride_declines — a driver rejecting a pending ride (decline ≠ cancellation).
-- ----------------------------------------------------------------------------
CREATE TABLE `ride_declines` (
    `decline_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ride_id`    INT UNSIGNED NOT NULL,
    `driver_id`  INT UNSIGNED NOT NULL,
    `reason`     VARCHAR(190) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`decline_id`),
    UNIQUE KEY `uq_declines_ride_driver` (`ride_id`, `driver_id`),
    KEY `idx_declines_driver` (`driver_id`),
    CONSTRAINT `fk_declines_ride` FOREIGN KEY (`ride_id`)
        REFERENCES `rides` (`ride_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_declines_driver` FOREIGN KEY (`driver_id`)
        REFERENCES `drivers` (`driver_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. payments — exactly one settlement record per ride (unique ride_id).
--     Status reaches only: pending → simulated_paid (completion) or
--     pending → cancelled (any cancellation). No card fields exist.
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
    `payment_id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ride_id`               INT UNSIGNED NOT NULL,
    `payment_method_id`     INT UNSIGNED NOT NULL,
    `amount`                DECIMAL(10,2) NOT NULL,
    `status`                ENUM('pending','simulated_paid','cancelled') NOT NULL DEFAULT 'pending',
    `transaction_reference` VARCHAR(40) NOT NULL,
    `paid_at`               DATETIME NULL DEFAULT NULL,
    `notes`                 VARCHAR(255) NULL DEFAULT NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`payment_id`),
    UNIQUE KEY `uq_payments_ride` (`ride_id`),
    UNIQUE KEY `uq_payments_reference` (`transaction_reference`),
    KEY `idx_payments_status` (`status`),
    KEY `idx_payments_method` (`payment_method_id`),
    CONSTRAINT `fk_payments_ride` FOREIGN KEY (`ride_id`)
        REFERENCES `rides` (`ride_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_payments_method` FOREIGN KEY (`payment_method_id`)
        REFERENCES `payment_methods` (`method_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. ratings — bidirectional; one rating per direction per ride (DB-enforced).
-- ----------------------------------------------------------------------------
CREATE TABLE `ratings` (
    `rating_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ride_id`    INT UNSIGNED NOT NULL,
    `rater_id`   INT UNSIGNED NOT NULL,
    `ratee_id`   INT UNSIGNED NOT NULL,
    `rater_role` ENUM('passenger','driver') NOT NULL,
    `stars`      TINYINT UNSIGNED NOT NULL,
    `comment`    VARCHAR(500) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`rating_id`),
    UNIQUE KEY `uq_ratings_ride_role` (`ride_id`, `rater_role`),
    KEY `idx_ratings_ratee` (`ratee_id`),
    KEY `idx_ratings_stars` (`stars`),
    CONSTRAINT `chk_ratings_stars` CHECK (`stars` BETWEEN 1 AND 5),
    CONSTRAINT `fk_ratings_ride` FOREIGN KEY (`ride_id`)
        REFERENCES `rides` (`ride_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_ratings_rater` FOREIGN KEY (`rater_id`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_ratings_ratee` FOREIGN KEY (`ratee_id`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. complaints — lifecycle open→under_review→resolved|rejected→closed with
--     mandatory resolution notes; is_archived (R52) hides from lists, keeps data.
-- ----------------------------------------------------------------------------
CREATE TABLE `complaints` (
    `complaint_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `complainant_id`   INT UNSIGNED NOT NULL,
    `against_user_id`  INT UNSIGNED NULL DEFAULT NULL,
    `ride_id`          INT UNSIGNED NULL DEFAULT NULL,
    `category`         VARCHAR(60) NOT NULL,
    `subject`          VARCHAR(150) NOT NULL,
    `description`      TEXT NOT NULL,
    `priority`         ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
    `status`           ENUM('open','under_review','resolved','rejected','closed') NOT NULL DEFAULT 'open',
    `resolution_notes` TEXT NULL DEFAULT NULL,
    `handled_by`       INT UNSIGNED NULL DEFAULT NULL,
    `resolved_at`      DATETIME NULL DEFAULT NULL,
    `is_archived`      TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`complaint_id`),
    KEY `idx_complaints_status_time` (`status`, `created_at`),
    KEY `idx_complaints_complainant` (`complainant_id`),
    KEY `idx_complaints_priority` (`priority`),
    KEY `idx_complaints_archived` (`is_archived`, `status`),
    CONSTRAINT `fk_complaints_complainant` FOREIGN KEY (`complainant_id`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_complaints_against` FOREIGN KEY (`against_user_id`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_complaints_ride` FOREIGN KEY (`ride_id`)
        REFERENCES `rides` (`ride_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_complaints_handler` FOREIGN KEY (`handled_by`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. alternative_transport — admin-managed; every SEEDED row is sample data
--     (data_source='sample') and is badged "Sample data — not live" in the UI.
-- ----------------------------------------------------------------------------
CREATE TABLE `alternative_transport` (
    `alt_id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type`                 ENUM('bus','metro','microbus','shared_van','other') NOT NULL,
    `provider_name`        VARCHAR(120) NOT NULL,
    `start_location`       VARCHAR(120) NOT NULL,
    `end_location`         VARCHAR(120) NOT NULL,
    `route_description`    VARCHAR(255) NULL DEFAULT NULL,
    `estimated_duration_min` SMALLINT UNSIGNED NOT NULL,
    `estimated_cost`       DECIMAL(8,2) NOT NULL,
    `currency`             VARCHAR(3) NOT NULL DEFAULT 'EGP',
    `frequency_note`       VARCHAR(120) NULL DEFAULT NULL,
    `operating_hours`      VARCHAR(80) NULL DEFAULT NULL,
    `notes`                VARCHAR(255) NULL DEFAULT NULL,
    `data_source`          ENUM('sample','manual') NOT NULL DEFAULT 'sample',
    `is_active`            TINYINT(1) NOT NULL DEFAULT 1,
    `created_by`           INT UNSIGNED NOT NULL,
    `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`alt_id`),
    KEY `idx_alt_type` (`type`),
    KEY `idx_alt_active` (`is_active`),
    KEY `idx_alt_route` (`start_location`, `end_location`),
    CONSTRAINT `fk_alt_creator` FOREIGN KEY (`created_by`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. settings — platform configuration. city_name is the single source of the
--     demonstration city label; NO city string is hardcoded in any view.
-- ----------------------------------------------------------------------------
CREATE TABLE `settings` (
    `setting_key`   VARCHAR(64) NOT NULL,
    `setting_value` TEXT NOT NULL,
    `description`   VARCHAR(255) NULL DEFAULT NULL,
    `updated_by`    INT UNSIGNED NULL DEFAULT NULL,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`),
    CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`)
        REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- End of schema. Import order: schema.sql then seed.sql.
