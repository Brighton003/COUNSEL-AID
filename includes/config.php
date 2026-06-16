<?php
// includes/config.php
$host = 'localhost';
$db_name = 'counsel_aid';
$username = 'root';
$password = '';

$conn = new mysqli($host, $username, $password, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
