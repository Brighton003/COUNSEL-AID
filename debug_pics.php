<?php
require_once 'includes/config.php';

// Check DB
echo "--- DB CONTENT ---\n";
$res = $conn->query("SELECT id, email, role, profile_pic FROM users");
while($row = $res->fetch_assoc()) {
    echo "ID: {$row['id']}, Email: {$row['email']}, Role: {$row['role']}, Pic: {$row['profile_pic']}\n";
    if ($row['profile_pic']) {
        $path = __DIR__ . '/assets/uploads/profile_pics/' . $row['profile_pic'];
        echo "  -> File Check: " . (file_exists($path) ? "EXISTS" : "MISSING") . " ($path)\n";
    }
}

// Check Directory
echo "\n--- DIR CONTENT ---\n";
$files = scandir(__DIR__ . '/assets/uploads/profile_pics/');
print_r($files);
