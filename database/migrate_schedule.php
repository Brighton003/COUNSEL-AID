<?php
// database/migrate_schedule.php
// Run once to create counsellor_schedule and schedule_exceptions tables.

require_once __DIR__ . '/../includes/config.php';
echo "<pre style='font-family:monospace; padding:20px; background:#f0fdf4;'>";
echo "=== Schedule Migration ===\n\n";

$sqls = [
    "counsellor_schedule" => "CREATE TABLE IF NOT EXISTS counsellor_schedule (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        counsellor_id   INT NOT NULL,
        day_of_week     ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
        start_time      TIME NOT NULL,
        end_time        TIME NOT NULL,
        slot_duration   INT NOT NULL DEFAULT 30,
        is_available    BOOLEAN NOT NULL DEFAULT TRUE,
        created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (counsellor_id) REFERENCES counsellors(user_id) ON DELETE CASCADE,
        UNIQUE KEY uq_counsellor_day (counsellor_id, day_of_week),
        INDEX idx_counsellor_avail (counsellor_id, is_available)
    )",
    "schedule_exceptions" => "CREATE TABLE IF NOT EXISTS schedule_exceptions (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        counsellor_id   INT NOT NULL,
        exception_date  DATE NOT NULL,
        start_time      TIME NULL,
        end_time        TIME NULL,
        reason          VARCHAR(255) NOT NULL DEFAULT '',
        is_available    BOOLEAN NOT NULL DEFAULT FALSE,
        created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (counsellor_id) REFERENCES counsellors(user_id) ON DELETE CASCADE,
        UNIQUE KEY uq_counsellor_date (counsellor_id, exception_date),
        INDEX idx_exception_date (exception_date)
    )"
];

foreach ($sqls as $table => $sql) {
    if ($conn->query($sql)) {
        echo "✅ Table '$table' created (or already exists).\n";
    } else {
        echo "❌ Error creating '$table': " . $conn->error . "\n";
    }
}

// Verify tables
foreach (array_keys($sqls) as $table) {
    $res = $conn->query("SELECT COUNT(*) as cnt FROM $table");
    if ($res) {
        $cnt = $res->fetch_assoc()['cnt'];
        echo "ℹ️  '$table' has $cnt rows.\n";
    }
}

echo "\n✅ Migration complete.";
echo "</pre>";
?>
