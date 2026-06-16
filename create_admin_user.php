<?php
// create_admin_user.php
require_once 'includes/config.php';

$email = 'brightonpaul003@gmail.com';
$password = 'brighton';
$role = 'admin';

// Check if admin already exists
$check = $conn->query("SELECT id FROM users WHERE email = '$email'");
if ($check->num_rows > 0) {
    echo "Admin user already exists ($email).\n";
} else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $hash, $role);
    
    if ($stmt->execute()) {
        echo "Admin user created successfully.\nEmail: $email\nPassword: $password\n";
    } else {
        echo "Error creating admin user: " . $conn->error . "\n";
    }
}
?>
