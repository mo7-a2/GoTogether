-- SQLite twin of database/schema.sql (used ONLY by automated tests in environments
-- without MySQL; generated columns emulated with triggers — see P1 report).
PRAGMA foreign_keys = ON;

CREATE TABLE users (
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'passenger' CHECK (role IN ('passenger','driver','operations','admin')),
    account_status TEXT NOT NULL DEFAULT 'active' CHECK (account_status IN ('active','suspended')),
    last_login_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX uq_users_email_nocase ON users (email COLLATE NOCASE);

CREATE TABLE drivers (
    driver_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(user_id) ON DELETE RESTRICT,
    license_number TEXT NOT NULL UNIQUE,
    approval_status TEXT NOT NULL DEFAULT 'pending' CHECK (approval_status IN ('pending','approved','suspended')),
    availability TEXT NOT NULL DEFAULT 'offline' CHECK (availability IN ('offline','available','on_trip')),
    photo_path TEXT,
    rating_avg REAL NOT NULL DEFAULT 0,
    rating_count INTEGER NOT NULL DEFAULT 0,
    total_trips INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_drivers_matching ON drivers (approval_status, availability);

CREATE TABLE vehicles (
    vehicle_id INTEGER PRIMARY KEY AUTOINCREMENT,
    driver_id INTEGER NOT NULL REFERENCES drivers(driver_id) ON DELETE RESTRICT,
    make TEXT NOT NULL, model TEXT NOT NULL, year INTEGER NOT NULL,
    color TEXT NOT NULL, plate_number TEXT NOT NULL UNIQUE,
    capacity INTEGER NOT NULL DEFAULT 4,
    category TEXT NOT NULL DEFAULT 'economy' CHECK (category IN ('economy','comfort','van')),
    image_path TEXT,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','inactive')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payment_methods (
    method_id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    kind TEXT NOT NULL CHECK (kind IN ('cash','simulated_card')),
    description TEXT,
    is_active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE fare_settings (
    fare_setting_id INTEGER PRIMARY KEY AUTOINCREMENT,
    currency TEXT NOT NULL DEFAULT 'EGP',
    base_fare REAL NOT NULL,
    price_per_km REAL NOT NULL,
    price_per_minute REAL NOT NULL DEFAULT 0,
    booking_fee REAL NOT NULL DEFAULT 0,
    service_fee_percent REAL NOT NULL DEFAULT 0,
    min_fare REAL NOT NULL DEFAULT 0,
    avg_speed_kmh REAL NOT NULL DEFAULT 30,
    pickup_buffer_minutes INTEGER NOT NULL DEFAULT 4,
    default_distance_km REAL NOT NULL DEFAULT 7.5,
    is_active INTEGER NOT NULL DEFAULT 1,
    effective_from TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    active_marker INTEGER
);
CREATE UNIQUE INDEX uq_fare_settings_one_active ON fare_settings (active_marker);
CREATE TRIGGER trg_fare_marker_ai AFTER INSERT ON fare_settings
BEGIN UPDATE fare_settings SET active_marker = CASE WHEN NEW.is_active = 1 THEN 1 ELSE NULL END
      WHERE fare_setting_id = NEW.fare_setting_id; END;
CREATE TRIGGER trg_fare_marker_au AFTER UPDATE OF is_active ON fare_settings
BEGIN UPDATE fare_settings SET active_marker = CASE WHEN NEW.is_active = 1 THEN 1 ELSE NULL END
      WHERE fare_setting_id = NEW.fare_setting_id; END;

CREATE TABLE landmarks (
    landmark_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL, area TEXT NOT NULL,
    latitude REAL NOT NULL, longitude REAL NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    is_demo INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rides (
    ride_id INTEGER PRIMARY KEY AUTOINCREMENT,
    passenger_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
    driver_id INTEGER REFERENCES drivers(driver_id) ON DELETE RESTRICT,
    vehicle_id INTEGER REFERENCES vehicles(vehicle_id) ON DELETE RESTRICT,
    pickup_location TEXT NOT NULL,
    pickup_landmark_id INTEGER REFERENCES landmarks(landmark_id) ON DELETE RESTRICT,
    destination_location TEXT NOT NULL,
    destination_landmark_id INTEGER REFERENCES landmarks(landmark_id) ON DELETE RESTRICT,
    estimated_distance_km REAL NOT NULL,
    estimated_duration_min INTEGER NOT NULL,
    fare_setting_id INTEGER NOT NULL REFERENCES fare_settings(fare_setting_id) ON DELETE RESTRICT,
    base_fare_snapshot REAL NOT NULL,
    distance_fare_snapshot REAL NOT NULL,
    duration_fare_snapshot REAL NOT NULL DEFAULT 0,
    fees_snapshot REAL NOT NULL DEFAULT 0,
    total_fare REAL NOT NULL,
    currency TEXT NOT NULL DEFAULT 'EGP',
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','accepted','driver_arriving','in_progress','completed','cancelled')),
    cancellation_reason TEXT,
    cancelled_by INTEGER REFERENCES users(user_id) ON DELETE RESTRICT,
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at TEXT, started_at TEXT, completed_at TEXT, cancelled_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    active_passenger_id INTEGER,
    active_driver_id INTEGER
);
CREATE UNIQUE INDEX uq_rides_active_passenger ON rides (active_passenger_id);
CREATE UNIQUE INDEX uq_rides_active_driver ON rides (active_driver_id);
CREATE TRIGGER trg_rides_active_ai AFTER INSERT ON rides
BEGIN
  UPDATE rides SET
    active_passenger_id = CASE WHEN NEW.status IN ('pending','accepted','driver_arriving','in_progress') THEN NEW.passenger_id ELSE NULL END,
    active_driver_id    = CASE WHEN NEW.status IN ('accepted','driver_arriving','in_progress') THEN NEW.driver_id ELSE NULL END
  WHERE ride_id = NEW.ride_id;
END;
CREATE TRIGGER trg_rides_active_au AFTER UPDATE OF status, driver_id ON rides
BEGIN
  UPDATE rides SET
    active_passenger_id = CASE WHEN NEW.status IN ('pending','accepted','driver_arriving','in_progress') THEN NEW.passenger_id ELSE NULL END,
    active_driver_id    = CASE WHEN NEW.status IN ('accepted','driver_arriving','in_progress') THEN NEW.driver_id ELSE NULL END
  WHERE ride_id = NEW.ride_id;
END;

CREATE TABLE ride_status_history (
    history_id INTEGER PRIMARY KEY AUTOINCREMENT,
    ride_id INTEGER NOT NULL REFERENCES rides(ride_id) ON DELETE RESTRICT,
    from_status TEXT,
    to_status TEXT NOT NULL,
    changed_by INTEGER REFERENCES users(user_id) ON DELETE RESTRICT,
    note TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ride_declines (
    decline_id INTEGER PRIMARY KEY AUTOINCREMENT,
    ride_id INTEGER NOT NULL REFERENCES rides(ride_id) ON DELETE RESTRICT,
    driver_id INTEGER NOT NULL REFERENCES drivers(driver_id) ON DELETE RESTRICT,
    reason TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (ride_id, driver_id)
);

CREATE TABLE payments (
    payment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    ride_id INTEGER NOT NULL UNIQUE REFERENCES rides(ride_id) ON DELETE RESTRICT,
    payment_method_id INTEGER NOT NULL REFERENCES payment_methods(method_id) ON DELETE RESTRICT,
    amount REAL NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','simulated_paid','cancelled')),
    transaction_reference TEXT NOT NULL UNIQUE,
    paid_at TEXT,
    notes TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ratings (
    rating_id INTEGER PRIMARY KEY AUTOINCREMENT,
    ride_id INTEGER NOT NULL REFERENCES rides(ride_id) ON DELETE RESTRICT,
    rater_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
    ratee_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
    rater_role TEXT NOT NULL CHECK (rater_role IN ('passenger','driver')),
    stars INTEGER NOT NULL CHECK (stars BETWEEN 1 AND 5),
    comment TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (ride_id, rater_role)
);

CREATE TABLE complaints (
    complaint_id INTEGER PRIMARY KEY AUTOINCREMENT,
    complainant_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
    against_user_id INTEGER REFERENCES users(user_id) ON DELETE RESTRICT,
    ride_id INTEGER REFERENCES rides(ride_id) ON DELETE RESTRICT,
    category TEXT NOT NULL, subject TEXT NOT NULL, description TEXT NOT NULL,
    priority TEXT NOT NULL DEFAULT 'normal' CHECK (priority IN ('low','normal','high')),
    status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open','under_review','resolved','rejected','closed')),
    resolution_notes TEXT,
    handled_by INTEGER REFERENCES users(user_id) ON DELETE RESTRICT,
    resolved_at TEXT,
    is_archived INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE alternative_transport (
    alt_id INTEGER PRIMARY KEY AUTOINCREMENT,
    type TEXT NOT NULL CHECK (type IN ('bus','metro','microbus','shared_van','other')),
    provider_name TEXT NOT NULL, start_location TEXT NOT NULL, end_location TEXT NOT NULL,
    route_description TEXT,
    estimated_duration_min INTEGER NOT NULL,
    estimated_cost REAL NOT NULL,
    currency TEXT NOT NULL DEFAULT 'EGP',
    frequency_note TEXT, operating_hours TEXT, notes TEXT,
    data_source TEXT NOT NULL DEFAULT 'sample' CHECK (data_source IN ('sample','manual')),
    is_active INTEGER NOT NULL DEFAULT 1,
    created_by INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE settings (
    setting_key TEXT PRIMARY KEY,
    setting_value TEXT NOT NULL,
    description TEXT,
    updated_by INTEGER REFERENCES users(user_id) ON DELETE RESTRICT,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
