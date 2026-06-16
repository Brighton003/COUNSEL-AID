<?php
// database/add_profile_column.php
require_once '../includes/config.php';

$sql = "SHOW COLUMNS FROM users LIKE 'profile_pic'";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    $alter = "ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255) DEFAULT NULL";
    if ($conn->query($alter)) {
        echo "Successfully added 'profile_pic' column to 'users' table.";
    } else {
        echo "Error adding column: " . $conn->error;
    }
} else {
    echo "Column 'profile_pic' already exists.";
}
?>
