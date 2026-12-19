-- ============================================================================
-- GoTogether — Demonstration seed data            v2.1 — P1 delivery
-- ============================================================================
-- Import AFTER schema.sql (phpMyAdmin → Import → seed.sql).
--
-- ALL DATA IN THIS FILE IS FICTIONAL DEMONSTRATION DATA:
--   * names, phone numbers, plates and licenses are invented
--   * the six "Demo Point" landmarks use PLACEHOLDER coordinates that are only
--     inputs to the distance simulation — they are NOT surveyed positions
--   * transport providers and schedules are fictional sample entries
--     (data_source = 'sample') and are badged "Sample data — not live" in the UI
--
-- DEMONSTRATION ACCOUNTS (all share the same demo password):
--   admin@demo.local            → Administrator
--   ops@demo.local              → Operations Staff
--   driver1@demo.local          → Driver (approved, currently on a trip)
--   driver2@demo.local          → Driver (approved, available)
--   driver3@demo.local          → Driver (approved, driver_arriving on a demo trip)
--   driver4@demo.local          → Driver (pending approval — for R38 demo)
--   passenger@demo.local        → Passenger (main demo account)
--   passenger2@demo.local       → Passenger (supporting, for queue variety)
--   passenger3@demo.local       → Passenger (supporting, for queue variety)
--   suspended@demo.local        → Passenger (suspended — for login-block demo)
--   PASSWORD FOR ALL ACCOUNTS: Demo@1234   (bcrypt hash below; document only in README)
--
-- WHAT THIS SEED GUARANTEES AFTER IMPORT
--   * rides exist in all SIX statuses (pending, accepted, driver_arriving,
--     in_progress?? see note, completed, cancelled) — see notes below
--   * a cancelled ride per cancellation path C1 (passenger) and C4 (driver)
--   * payments in pending / simulated_paid / cancelled states
--   * ratings in both directions with driver aggregates matching exactly
--   * complaints: open, under_review, resolved, and one archived (R52 demo)
--   * drivers: two on_trip, one available, one offline+pending approval
-- ============================================================================
-- ============================================================================
-- RESET ALL DEMONSTRATION DATA
-- Foreign key checks remain ENABLED.
-- ============================================================================

DELETE FROM `settings`;
DELETE FROM `alternative_transport`;
DELETE FROM `complaints`;
DELETE FROM `ratings`;
DELETE FROM `payments`;
DELETE FROM `ride_declines`;
DELETE FROM `ride_status_history`;

-- Core transactional data
DELETE FROM `rides`;

-- Parent tables
DELETE FROM `vehicles`;
DELETE FROM `drivers`;
DELETE FROM `fare_settings`;
DELETE FROM `landmarks`;
DELETE FROM `payment_methods`;
DELETE FROM `users`;

-- Reset AUTO_INCREMENT
ALTER TABLE `alternative_transport` AUTO_INCREMENT = 1;
ALTER TABLE `complaints` AUTO_INCREMENT = 1;
ALTER TABLE `ratings` AUTO_INCREMENT = 1;
ALTER TABLE `payments` AUTO_INCREMENT = 1;
ALTER TABLE `ride_declines` AUTO_INCREMENT = 1;
ALTER TABLE `ride_status_history` AUTO_INCREMENT = 1;
ALTER TABLE `rides` AUTO_INCREMENT = 1;
ALTER TABLE `vehicles` AUTO_INCREMENT = 1;
ALTER TABLE `drivers` AUTO_INCREMENT = 1;
ALTER TABLE `fare_settings` AUTO_INCREMENT = 1;
ALTER TABLE `landmarks` AUTO_INCREMENT = 1;
ALTER TABLE `payment_methods` AUTO_INCREMENT = 1;
ALTER TABLE `users` AUTO_INCREMENT = 1;

-- ----------------------------------------------------------------------------
-- users — 10 demonstration accounts (hash = password_hash('Demo@1234', PASSWORD_BCRYPT))
-- ----------------------------------------------------------------------------
INSERT INTO `users`
(`user_id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `account_status`, `created_at`) VALUES
(1,  'Demo Administrator', 'admin@demo.local',      '+201000000001', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'admin',      'active',    '2026-11-20 10:00:00'),
(2,  'Demo Operations',    'ops@demo.local',        '+201000000002', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'operations', 'active',    '2026-11-20 10:05:00'),
(3,  'Demo Driver 1',      'driver1@demo.local',    '+201000000003', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'driver',     'active',    '2026-11-21 09:00:00'),
(4,  'Demo Driver 2',      'driver2@demo.local',    '+201000000004', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'driver',     'active',    '2026-11-21 09:10:00'),
(5,  'Demo Driver 3',      'driver3@demo.local',    '+201000000005', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'driver',     'active',    '2026-11-21 09:20:00'),
(6,  'Demo Driver 4',      'driver4@demo.local',    '+201000000006', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'driver',     'active',    '2026-12-01 11:00:00'),
(7,  'Demo Passenger 1',   'passenger@demo.local',  '+201000000007', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'passenger',  'active',    '2026-11-25 14:00:00'),
(8,  'Demo Passenger 2',   'passenger2@demo.local', '+201000000008', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'passenger',  'active',    '2026-11-26 15:30:00'),
(9,  'Demo Passenger 3',   'passenger3@demo.local', '+201000000009', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'passenger',  'active',    '2026-11-27 16:45:00'),
(10, 'Suspended Demo User','suspended@demo.local',  '+201000000010', '$2y$12$.YQPy5NBbHtiyEHHgNNwOuUtW.iOB1WmZuQ4tMMDQQ3D5zyPV4xTK', 'passenger',  'suspended', '2026-11-28 12:00:00');

-- ----------------------------------------------------------------------------
-- drivers — 3 approved (two currently on_trip, one available) + 1 pending
--            rating aggregates below match the ratings seed EXACTLY:
--            driver1(user3): one 5★  → 5.00 / 1 ; driver2(user4): 4★+4★ → 4.00 / 2
-- ----------------------------------------------------------------------------
INSERT INTO `drivers`
(`driver_id`, `user_id`, `license_number`, `approval_status`, `availability`, `photo_path`, `rating_avg`, `rating_count`, `total_trips`, `created_at`) VALUES
(1, 3, 'DEMO-DL-1001', 'approved', 'on_trip',  NULL, 5.00, 1, 1, '2026-11-21 09:30:00'),
(2, 4, 'DEMO-DL-1002', 'approved', 'available', NULL, 4.00, 2, 2, '2026-11-21 09:35:00'),
(3, 5, 'DEMO-DL-1003', 'approved', 'on_trip',  NULL, 0.00, 0, 0, '2026-11-21 09:40:00'),
(4, 6, 'DEMO-DL-1004', 'pending',  'offline',   NULL, 0.00, 0, 0, '2026-12-01 11:05:00');

-- ----------------------------------------------------------------------------
-- vehicles — fictional makes/plates; vehicle 4 belongs to the pending driver
-- ----------------------------------------------------------------------------
INSERT INTO `vehicles`
(`vehicle_id`, `driver_id`, `make`, `model`, `year`, `color`, `plate_number`, `capacity`, `category`, `image_path`, `status`) VALUES
(1, 1, 'Demo Brand', 'Sedan A', 2020, 'White',  'DEMO-1001', 4, 'economy', NULL, 'active'),
(2, 2, 'Demo Brand', 'Sedan B', 2021, 'Silver', 'DEMO-1002', 4, 'comfort', NULL, 'active'),
(3, 3, 'Demo Brand', 'Van C',   2019, 'Blue',   'DEMO-1003', 7, 'van',     NULL, 'active'),
(4, 4, 'Demo Brand', 'Sedan D', 2018, 'Gray',   'DEMO-1004', 4, 'economy', NULL, 'inactive');

-- ----------------------------------------------------------------------------
-- payment_methods — seed-managed; simulation semantics live in `kind`
-- ----------------------------------------------------------------------------
INSERT INTO `payment_methods`
(`method_id`, `code`, `name`, `kind`, `description`, `is_active`, `sort_order`) VALUES
(1, 'cash',     'Cash',           'cash',           'Pay the driver in cash at the end of the trip. (Demonstration)', 1, 1),
(2, 'sim_card', 'Simulated Card', 'simulated_card', 'Simulated card payment — no card details are ever collected or stored.', 1, 2);

-- ----------------------------------------------------------------------------
-- fare_settings — version 1, ACTIVE. Currency EGP (v2.1). No cancellation fee.
-- ----------------------------------------------------------------------------
INSERT INTO `fare_settings`
(`fare_setting_id`, `currency`, `base_fare`, `price_per_km`, `price_per_minute`, `booking_fee`,
 `service_fee_percent`, `min_fare`, `avg_speed_kmh`, `pickup_buffer_minutes`, `default_distance_km`,
 `is_active`, `effective_from`, `updated_by`) VALUES
(1, 'EGP', 10.00, 6.00, 0.50, 2.00, 5.00, 15.00, 30.00, 4, 7.50, 1, '2026-11-20 10:00:00', 1);

-- ----------------------------------------------------------------------------
-- landmarks — FICTIONAL demonstration points for Badr City context.
-- PLACEHOLDER COORDINATES: synthetic grid values used ONLY by the distance
-- simulation. They are not surveyed positions of any real location.
-- ----------------------------------------------------------------------------
INSERT INTO `landmarks`
(`landmark_id`, `name`, `area`, `latitude`, `longitude`, `is_active`, `is_demo`) VALUES
(1, 'Demo Point A — Residential Zone',      'Badr City (demo)', 30.000000, 31.000000, 1, 1),
(2, 'Demo Point B — Market Area',           'Badr City (demo)', 30.002500, 31.004000, 1, 1),
(3, 'Demo Point C — University Area',       'Badr City (demo)', 30.005000, 31.008000, 1, 1),
(4, 'Demo Point D — Industrial Zone',       'Badr City (demo)', 30.007500, 31.012000, 1, 1),
(5, 'Demo Point E — Transport Terminal Area','Badr City (demo)', 30.010000, 31.016000, 1, 1),
(6, 'Demo Point F — Sports Club Area',      'Badr City (demo)', 30.012500, 31.020000, 1, 1);

-- ----------------------------------------------------------------------------
-- rides — eight demonstration rides. Fare snapshots follow the FARE-01 formula
-- exactly (base 10 + km×6 + min×0.5 + booking fee 2 + 5% service fee),
-- with every fee landing exact on the 0.01 grid:
--   ride1: 10 + 61.20 + 15.00 + 2 + 4.31 =  92.51  (completed, both ratings)
--   ride2: 10 + 50.40 + 12.00 + 2 + 3.62 =  78.02  (completed)
--   ride3: 10 + 37.20 + 10.00 + 2 + 2.86 =  62.06  (cancelled C1 by passenger)
--   ride4: 10 + 45.60 + 11.00 + 2 + 3.33 =  71.93  (accepted — active)
--   ride5: 10 + 52.80 + 13.00 + 2 + 3.79 =  81.59  (driver_arriving — active)
--   ride6: 10 + 24.00 +  7.00 + 2 + 2.05 =  45.05  (pending — active)
--   ride7: 10 + 32.40 +  9.00 + 2 + 2.57 =  55.97  (completed)
--   ride8: 10 + 30.00 +  8.00 + 2 + 2.40 =  52.40  (cancelled C4 by driver)
-- Note: an `in_progress` ride would violate the one-active-ride index for the
-- demo accounts used elsewhere; in_progress is exercised in P4/P6 live tests.
-- ----------------------------------------------------------------------------
INSERT INTO `rides`
(`ride_id`, `passenger_id`, `driver_id`, `vehicle_id`,
 `pickup_location`, `pickup_landmark_id`, `destination_location`, `destination_landmark_id`,
 `estimated_distance_km`, `estimated_duration_min`, `fare_setting_id`,
 `base_fare_snapshot`, `distance_fare_snapshot`, `duration_fare_snapshot`, `fees_snapshot`,
 `total_fare`, `currency`, `status`, `cancellation_reason`, `cancelled_by`,
 `requested_at`, `accepted_at`, `started_at`, `completed_at`, `cancelled_at`) VALUES
(1, 7, 1, 1, 'Demo Point A — Residential Zone', 1, 'Demo Point D — Industrial Zone', 4,
 10.20, 30, 1, 10.00, 61.20, 15.00, 6.31, 92.51, 'EGP', 'completed',      NULL, NULL,
 '2026-12-05 08:10:00', '2026-12-05 08:16:00', '2026-12-05 08:26:00', '2026-12-05 08:42:00', NULL),
(2, 8, 2, 2, 'Demo Point B — Market Area', 2, 'Demo Point E — Transport Terminal Area', 5,
 8.40, 24, 1, 10.00, 50.40, 12.00, 5.62, 78.02, 'EGP', 'completed',      NULL, NULL,
 '2026-12-07 17:30:00', '2026-12-07 17:36:00', '2026-12-07 17:48:00', '2026-12-07 18:02:00', NULL),
(3, 7, NULL, NULL, 'Demo Point C — University Area', 3, 'Demo Point A — Residential Zone', 1,
 6.20, 20, 1, 10.00, 37.20, 10.00, 4.86, 62.06, 'EGP', 'cancelled', 'Changed my plans (demo reason)', 7,
 '2026-12-10 13:05:00', NULL, NULL, NULL, '2026-12-10 13:09:00'),
(4, 9, 1, 1, 'Demo Point F — Sports Club Area', 6, 'Demo Point B — Market Area', 2,
 7.60, 22, 1, 10.00, 45.60, 11.00, 5.33, 71.93, 'EGP', 'accepted',       NULL, NULL,
 '2026-12-13 08:40:00', '2026-12-13 08:44:00', NULL, NULL, NULL),
(5, 7, 3, 3, 'Demo Point A — Residential Zone', 1, 'Demo Point E — Transport Terminal Area', 5,
 8.80, 26, 1, 10.00, 52.80, 13.00, 5.79, 81.59, 'EGP', 'driver_arriving', NULL, NULL,
 '2026-12-13 09:05:00', '2026-12-13 09:08:00', NULL, NULL, NULL),
(6, 8, NULL, NULL, 'Demo Point D — Industrial Zone', 4, 'Demo Point C — University Area', 3,
 4.00, 14, 1, 10.00, 24.00, 7.00, 4.05, 45.05, 'EGP', 'pending',        NULL, NULL,
 '2026-12-13 09:20:00', NULL, NULL, NULL, NULL),
(7, 8, 2, 2, 'Demo Point B — Market Area', 2, 'Demo Point F — Sports Club Area', 6,
 5.40, 18, 1, 10.00, 32.40, 9.00, 4.57, 55.97, 'EGP', 'completed',      NULL, NULL,
 '2026-12-08 19:10:00', '2026-12-08 19:15:00', '2026-12-08 19:24:00', '2026-12-08 19:36:00', NULL),
(8, 8, 2, 2, 'Demo Point E — Transport Terminal Area', 5, 'Demo Point A — Residential Zone', 1,
 5.00, 16, 1, 10.00, 30.00, 8.00, 4.40, 52.40, 'EGP', 'cancelled', 'Vehicle issue (demo reason)', 4,
 '2026-12-09 11:00:00', '2026-12-09 11:04:00', NULL, NULL, '2026-12-09 11:07:00');

-- ----------------------------------------------------------------------------
-- ride_status_history — full timeline for every ride, cancellations included
-- ----------------------------------------------------------------------------
INSERT INTO `ride_status_history` (`ride_id`, `from_status`, `to_status`, `changed_by`, `note`, `created_at`) VALUES
(1, NULL, 'pending',          7,    'Ride requested (demo)',                 '2026-12-05 08:10:00'),
(1, 'pending', 'accepted',    3,    'Driver accepted',                       '2026-12-05 08:16:00'),
(1, 'accepted', 'driver_arriving', 3, 'Driver on the way',                   '2026-12-05 08:18:00'),
(1, 'driver_arriving', 'in_progress', 3, 'Trip started',                     '2026-12-05 08:26:00'),
(1, 'in_progress', 'completed', 3,  'Trip completed',                        '2026-12-05 08:42:00'),
(2, NULL, 'pending',          8,    'Ride requested (demo)',                 '2026-12-07 17:30:00'),
(2, 'pending', 'accepted',    4,    'Driver accepted',                       '2026-12-07 17:36:00'),
(2, 'accepted', 'driver_arriving', 4, 'Driver on the way',                   '2026-12-07 17:38:00'),
(2, 'driver_arriving', 'in_progress', 4, 'Trip started',                     '2026-12-07 17:48:00'),
(2, 'in_progress', 'completed', 4,  'Trip completed',                        '2026-12-07 18:02:00'),
(3, NULL, 'pending',          7,    'Ride requested (demo)',                 '2026-12-10 13:05:00'),
(3, 'pending', 'cancelled',   7,    'Changed my plans (demo reason)',        '2026-12-10 13:09:00'),
(4, NULL, 'pending',          9,    'Ride requested (demo)',                 '2026-12-13 08:40:00'),
(4, 'pending', 'accepted',    3,    'Driver accepted',                       '2026-12-13 08:44:00'),
(5, NULL, 'pending',          7,    'Ride requested (demo)',                 '2026-12-13 09:05:00'),
(5, 'pending', 'accepted',    5,    'Driver accepted',                       '2026-12-13 09:08:00'),
(5, 'accepted', 'driver_arriving', 5, 'Driver on the way',                   '2026-12-13 09:10:00'),
(6, NULL, 'pending',          8,    'Ride requested (demo)',                 '2026-12-13 09:20:00'),
(7, NULL, 'pending',          8,    'Ride requested (demo)',                 '2026-12-08 19:10:00'),
(7, 'pending', 'accepted',    4,    'Driver accepted',                       '2026-12-08 19:15:00'),
(7, 'accepted', 'driver_arriving', 4, 'Driver on the way',                   '2026-12-08 19:17:00'),
(7, 'driver_arriving', 'in_progress', 4, 'Trip started',                     '2026-12-08 19:24:00'),
(7, 'in_progress', 'completed', 4,  'Trip completed',                        '2026-12-08 19:36:00'),
(8, NULL, 'pending',          8,    'Ride requested (demo)',                 '2026-12-09 11:00:00'),
(8, 'pending', 'accepted',    4,    'Driver accepted',                       '2026-12-09 11:04:00'),
(8, 'accepted', 'cancelled',  4,    'Vehicle issue (demo reason)',           '2026-12-09 11:07:00');

-- ----------------------------------------------------------------------------
-- payments — one per ride; references SIM-<year>-<seq>; no card data anywhere
-- ----------------------------------------------------------------------------
INSERT INTO `payments`
(`payment_id`, `ride_id`, `payment_method_id`, `amount`, `status`, `transaction_reference`, `paid_at`, `notes`, `created_at`) VALUES
(1, 1, 2, 92.51, 'simulated_paid', 'SIM-2026-0001', '2026-12-05 08:42:00', 'SIMULATED card settlement at completion.', '2026-12-05 08:10:00'),
(2, 2, 1, 78.02, 'simulated_paid', 'SIM-2026-0002', '2026-12-07 18:02:00', 'Cash collected (simulated).',              '2026-12-07 17:30:00'),
(3, 3, 1, 62.06, 'cancelled',      'SIM-2026-0003', NULL,                  'Ride cancelled before settlement.',        '2026-12-10 13:05:00'),
(4, 4, 2, 71.93, 'pending',        'SIM-2026-0004', NULL,                  'Awaiting completion.',                     '2026-12-13 08:40:00'),
(5, 5, 1, 81.59, 'pending',        'SIM-2026-0005', NULL,                  'Awaiting completion.',                     '2026-12-13 09:05:00'),
(6, 6, 2, 45.05, 'pending',        'SIM-2026-0006', NULL,                  'Awaiting driver acceptance.',              '2026-12-13 09:20:00'),
(7, 7, 1, 55.97, 'simulated_paid', 'SIM-2026-0007', '2026-12-08 19:36:00', 'Cash collected (simulated).',              '2026-12-08 19:10:00'),
(8, 8, 2, 52.40, 'cancelled',      'SIM-2026-0008', NULL,                  'Ride cancelled before settlement.',        '2026-12-09 11:00:00');

-- ----------------------------------------------------------------------------
-- ratings — both directions, one per (ride, role); duplicates blocked by UNIQUE
-- aggregates consistency: user3 (driver1) 5.00×1 · user4 (driver2) 4.00×2
-- ----------------------------------------------------------------------------
INSERT INTO `ratings` (`ride_id`, `rater_id`, `ratee_id`, `rater_role`, `stars`, `comment`, `created_at`) VALUES
(1, 7, 3, 'passenger', 5, 'Smooth and polite driver (demo review).',   '2026-12-05 09:00:00'),
(1, 3, 7, 'driver',    4, 'Passenger was ready on time (demo).',       '2026-12-05 09:02:00'),
(2, 8, 4, 'passenger', 4, 'Good trip overall (demo review).',          '2026-12-07 18:20:00'),
(7, 8, 4, 'passenger', 4, 'Clean vehicle and a calm ride (demo).',     '2026-12-08 19:50:00'),
(7, 4, 8, 'driver',    5, 'Friendly passenger (demo).',                '2026-12-08 19:52:00');

-- ----------------------------------------------------------------------------
-- complaints — open, under_review, resolved, and one ARCHIVED (R52 demo)
-- ----------------------------------------------------------------------------
INSERT INTO `complaints`
(`complaint_id`, `complainant_id`, `against_user_id`, `ride_id`, `category`, `subject`, `description`,
 `priority`, `status`, `resolution_notes`, `handled_by`, `resolved_at`, `is_archived`, `created_at`) VALUES
(1, 7, 3, 1, 'fare_dispute', 'Fare felt higher than the estimate (demo)', 'The final amount was higher than I expected from the estimate shown before booking. (Demonstration complaint.)',
 'normal', 'resolved', 'Checked the fare breakdown: estimate matched the stored snapshot and the 5% service fee. Explained the fee to the demo passenger and closed the case.', 2, '2026-12-06 10:30:00', 0, '2026-12-05 12:00:00'),
(2, 8, 4, 2, 'route_issue',  'Driver took a longer route (demo)', 'The trip took a long detour compared to what the app estimated. (Demonstration complaint.)',
 'high', 'under_review', NULL, 2, NULL, 0, '2026-12-08 09:15:00'),
(3, 4, 8, 7, 'other',        'Passenger behaviour concern (demo)', 'Passenger asked for a stop not included in the trip. (Demonstration complaint from a driver.)',
 'low', 'open', NULL, NULL, NULL, 0, '2026-12-09 10:00:00'),
(4, 7, NULL, 3, 'lost_item', 'Lost item after a cancelled trip (demo)', 'I thought I left an item in the vehicle but the trip was cancelled before pickup. (Demonstration complaint, archived.)',
 'low', 'closed', 'No vehicle was ever assigned to this cancelled ride, so the case was archived after review. (Demo.)', 2, '2026-12-11 09:00:00', 1, '2026-12-10 15:30:00');

-- ----------------------------------------------------------------------------
-- alternative_transport — FICTIONAL providers and sample schedules. Every row
-- is data_source='sample' and is badged "Sample data — not live" in the UI.
-- ----------------------------------------------------------------------------
INSERT INTO `alternative_transport`
(`type`, `provider_name`, `start_location`, `end_location`, `route_description`,
 `estimated_duration_min`, `estimated_cost`, `currency`, `frequency_note`, `operating_hours`,
 `notes`, `data_source`, `is_active`, `created_by`) VALUES
('bus',        'Demo Transit Co. (fictional)', 'Demo Point A — Residential Zone', 'Demo Point E — Transport Terminal Area',
 'Sample line via Demo Points B and C', 25, 15.00, 'EGP', 'Every 20 minutes (sample)', '06:00–22:00 (sample)',
 'Fictional operator and schedule, for demonstration only.', 'sample', 1, 1),
('bus',        'Demo Transit Co. (fictional)', 'Demo Point B — Market Area', 'Demo Point D — Industrial Zone',
 'Sample line via the ring service road', 40, 10.00, 'EGP', 'Every 30 minutes (sample)', '05:30–23:00 (sample)',
 'Fictional operator and schedule, for demonstration only.', 'sample', 1, 1),
('microbus',   'Sample Mobility Ltd. (fictional)', 'Demo Point C — University Area', 'Demo Point E — Transport Terminal Area',
 'Sample microbus route along the main corridor', 20, 12.00, 'EGP', 'Every 10 minutes (sample)', '07:00–21:00 (sample)',
 'Fictional operator and schedule, for demonstration only.', 'sample', 1, 1),
('metro',      'Demo Rail Shuttle (fictional)', 'Demo Point D — Industrial Zone', 'Demo Point A — Residential Zone',
 'Sample shuttle line (not a real metro service)', 30, 20.00, 'EGP', 'Every 15 minutes (sample)', '06:00–23:00 (sample)',
 'Fictional operator and schedule, for demonstration only.', 'sample', 1, 1),
('shared_van', 'Sample Mobility Ltd. (fictional)', 'Demo Point F — Sports Club Area', 'Demo Point B — Market Area',
 'Sample shared-van route', 15, 18.00, 'EGP', 'On demand (sample)', '08:00–20:00 (sample)',
 'Fictional operator and schedule, for demonstration only.', 'sample', 1, 1);

-- ----------------------------------------------------------------------------
-- settings — official project geography (v2.1), configurable via admin R49/R50
-- ----------------------------------------------------------------------------
INSERT INTO `settings` (`setting_key`, `setting_value`, `description`, `updated_by`) VALUES
('city_name',        'Badr City',                 'Demonstration city shown across the platform (editable in admin settings).', 1),
('city_region',      'Cairo, Egypt',              'Region label for the demonstration city.', 1),
('currency_display', 'EGP',                       'Currency code displayed in the interface.', 1),
('demo_mode',        '1',                         'When 1, the UI shows demonstration-data notices.', 1),
('support_contact',  'support@gotogether.local',  'Demonstration support contact (not a real mailbox).', 1);

-- End of seed. Expected row counts:
-- users 10 · drivers 4 · vehicles 4 · payment_methods 2 · fare_settings 1 ·
-- landmarks 6 · rides 8 · ride_status_history 26 · payments 8 · ratings 5 ·
-- complaints 4 · alternative_transport 5 · settings 5
