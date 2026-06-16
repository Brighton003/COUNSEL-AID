<?php
require_once '../includes/config.php';

$sql = "CREATE TABLE IF NOT EXISTS emergency_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT, -- NULL if anonymous, but usually logged in
    status ENUM('new', 'resolved') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "Table emergency_alerts created successfully\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}
