<?php
// migrate.php
require_once 'includes/config.php';

$sql = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NULL,
    receiver_id INT NOT NULL,
    role ENUM('student', 'counsellor', 'admin') NOT NULL,
    type ENUM('message', 'emergency', 'info', 'alert') NOT NULL,
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'notifications' created successfully or already exists.\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}
?>
