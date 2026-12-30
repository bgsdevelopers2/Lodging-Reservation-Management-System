-- Lodging Reservation Management System - Cloudflare D1 (SQLite) Schema
-- Note: Do not wrap in BEGIN TRANSACTION / COMMIT (D1 handles transactions automatically).

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS accommodations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    accommodation TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
    date_created TEXT NOT NULL DEFAULT (datetime('now')),
    date_updated TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS room_list (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
    status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
    upload_path TEXT DEFAULT NULL,
    date_created TEXT NOT NULL DEFAULT (datetime('now')),
    date_updated TEXT DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_room_list_status ON room_list (status);

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    firstname TEXT NOT NULL,
    lastname TEXT NOT NULL,
    email TEXT NOT NULL DEFAULT '',
    contact TEXT NOT NULL DEFAULT '',
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    avatar TEXT DEFAULT NULL,
    last_login TEXT DEFAULT NULL,
    type INTEGER NOT NULL DEFAULT 0 CHECK (type IN (0, 1)),
    date_added TEXT NOT NULL DEFAULT (datetime('now')),
    date_updated TEXT DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_users_type ON users (type);

CREATE TABLE IF NOT EXISTS bookings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    room_id INTEGER NOT NULL,
    date_in TEXT NOT NULL,
    date_out TEXT NOT NULL,
    accommodation_ids TEXT NOT NULL DEFAULT '',
    room_rate_sub REAL NOT NULL DEFAULT 0 CHECK (room_rate_sub >= 0),
    accommodation_sub REAL NOT NULL DEFAULT 0 CHECK (accommodation_sub >= 0),
    total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1, 2, 3)),
    date_created TEXT NOT NULL DEFAULT (datetime('now')),
    date_updated TEXT DEFAULT (datetime('now')),
    CHECK (date_out > date_in),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES room_list (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_bookings_user_id ON bookings (user_id);
CREATE INDEX IF NOT EXISTS idx_bookings_room_id ON bookings (room_id);
CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings (status);
CREATE INDEX IF NOT EXISTS idx_bookings_dates ON bookings (date_in, date_out);

CREATE TABLE IF NOT EXISTS inquiry (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
    date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_inquiry_status ON inquiry (status);

CREATE TABLE IF NOT EXISTS system_info (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    meta_field TEXT NOT NULL UNIQUE,
    meta_value TEXT NOT NULL DEFAULT ''
);

-- Seed system_info
INSERT OR IGNORE INTO system_info (id, meta_field, meta_value) VALUES
(1, 'name', 'Lodging Reservation Management System'),
(2, 'short_name', 'LRMS-PHP'),
(3, 'logo', 'uploads/1627090380_logo3.jpg'),
(4, 'user_avatar', 'uploads/user_avatar.jpg'),
(5, 'cover', 'uploads/1627108560_lodge.jpg');

-- Seed users (admin / admin123, jsmith / user123)
INSERT OR IGNORE INTO users (id, firstname, lastname, email, contact, username, password, avatar, last_login, type, date_added, date_updated) VALUES
(1, 'Administrator', 'Admin', 'admin@lodge.local', '09000000001', 'admin', '$2y$10$sswJwRx5wjATGLCVGJroI.vRYqx4bsDm83k9zbJpwW6cagi4PFscy', 'uploads/1627090380_avatar.png', NULL, 1, '2026-12-30 09:00:00', '2026-12-30 09:00:00'),
(2, 'John', 'Smith', 'jsmith@sample.com', '09123456789', 'jsmith', '$2y$10$VVgp4o/bzEWLOeGAQP33puhBA34aWd9bhk9GuSoB7pElXEJ4nTK7W', 'uploads/user_avatar.jpg', NULL, 0, '2026-12-30 09:15:00', '2026-12-30 09:15:00');

-- Seed accommodations
INSERT OR IGNORE INTO accommodations (id, accommodation, description, price, date_created, date_updated) VALUES
(1, 'Extra Bed & Linens', '<p>Comfortable rollaway bed with fresh pillows, duvet, and bath towels for an additional guest.</p>', 350, '2026-12-30 09:20:00', '2026-12-30 09:20:00'),
(2, 'Breakfast Package', '<p>Daily hot breakfast platter with coffee, tea, and seasonal fruit for all registered guests in the room.</p>', 500, '2026-12-30 09:22:00', '2026-12-30 09:22:00'),
(3, 'Airport Shuttle Pickup', '<p>One-way private lodge shuttle transfer from the nearest airport or transit terminal directly to reception.</p>', 750, '2026-12-30 09:25:00', '2026-12-30 09:25:00');

-- Seed rooms (matching uploads/room_1, uploads/room_2, uploads/room_3)
INSERT OR IGNORE INTO room_list (id, room, description, price, status, upload_path, date_created, date_updated) VALUES
(1, 'Room 101 - Standard Pine Suite', '<p>Cozy pine-timber room featuring a queen-size bed, high-speed Wi-Fi, smart TV, private hot-shower bathroom, and forest courtyard view.</p>', 2500, 1, 'uploads/room_1', '2026-12-30 09:30:00', '2026-12-30 09:30:00'),
(2, 'Room 102 - Deluxe Mountain View', '<p>Spacious corner lodge suite with a king-size bed, private balcony overlooking the ridge, mini-fridge, coffee bar, and dedicated workspace.</p>', 3200, 1, 'uploads/room_2', '2026-12-30 09:35:00', '2026-12-30 09:35:00'),
(3, 'Room 103 - Family Timber Cabin', '<p>Warm family lodging unit with two double beds, dining nook, fireplace seating area, and complimentary morning welcome refreshments.</p>', 4500, 1, 'uploads/room_3', '2026-12-30 09:40:00', '2026-12-30 09:40:00');

-- Seed future booking (2027)
INSERT OR IGNORE INTO bookings (id, user_id, room_id, date_in, date_out, accommodation_ids, room_rate_sub, accommodation_sub, total_amount, status, date_created, date_updated) VALUES
(1, 2, 2, '2027-01-10', '2027-01-12', '1,2', 6400, 850, 7250, 1, '2026-12-30 10:00:00', '2026-12-30 10:00:00');

-- Seed inquiry
INSERT OR IGNORE INTO inquiry (id, name, email, subject, message, status, date_created) VALUES
(1, 'John Smith', 'jsmith@sample.com', 'Early Check-In Request', 'Hello, is early check-in around 11:00 AM available for Room 102 on January 10, 2027?', 0, '2026-12-30 10:05:00');
