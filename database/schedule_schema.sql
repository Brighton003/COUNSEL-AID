-- database/schedule_schema.sql
-- Counsellor Schedule Management Tables

-- Weekly recurring availability
CREATE TABLE IF NOT EXISTS counsellor_schedule (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    counsellor_id   INT NOT NULL,
    day_of_week     ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    start_time      TIME NOT NULL,
    end_time        TIME NOT NULL,
    slot_duration   INT NOT NULL DEFAULT 30,   -- minutes per slot
    is_available    BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (counsellor_id) REFERENCES counsellors(user_id) ON DELETE CASCADE,
    UNIQUE KEY uq_counsellor_day (counsellor_id, day_of_week),
    INDEX idx_counsellor_avail (counsellor_id, is_available)
);

-- One-off exceptions (leave, custom hours, etc.)
CREATE TABLE IF NOT EXISTS schedule_exceptions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    counsellor_id   INT NOT NULL,
    exception_date  DATE NOT NULL,
    start_time      TIME NULL,        -- NULL means fully blocked
    end_time        TIME NULL,
    reason          VARCHAR(255) NOT NULL DEFAULT '',
    is_available    BOOLEAN NOT NULL DEFAULT FALSE,  -- FALSE = blocked day
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (counsellor_id) REFERENCES counsellors(user_id) ON DELETE CASCADE,
    UNIQUE KEY uq_counsellor_date (counsellor_id, exception_date),
    INDEX idx_exception_date (exception_date)
);
