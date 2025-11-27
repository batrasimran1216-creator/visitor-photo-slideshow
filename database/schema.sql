-- Visitor Photo Slideshow Database Schema
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS visitors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    visitor_code VARCHAR(16) NOT NULL UNIQUE,
    display_name VARCHAR(80) NOT NULL,
    consent_given INTEGER NOT NULL DEFAULT 0,
    consent_timestamp DATETIME NULL,
    consent_withdrawn_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_visitors_code ON visitors(visitor_code);

CREATE TABLE IF NOT EXISTS photos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    visitor_id INTEGER NOT NULL,
    stored_filename VARCHAR(128) NOT NULL UNIQUE,
    original_name_sanitized VARCHAR(120) NOT NULL,
    mime_type VARCHAR(40) NOT NULL,
    file_size_bytes INTEGER NOT NULL,
    width INTEGER NOT NULL DEFAULT 0,
    height INTEGER NOT NULL DEFAULT 0,
    checksum_sha256 CHAR(64) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'approved',
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_photos_status_uploaded ON photos(status, uploaded_at);
CREATE INDEX IF NOT EXISTS idx_photos_visitor ON photos(visitor_id);

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(64) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES
    ('slide_duration_seconds', '6'),
    ('slideshow_title', 'Welcome Visitors — Live Photo Wall'),
    ('auto_approve_uploads', '1');
