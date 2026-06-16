<?php
// api/mark_read.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

if (isset($_GET['id'])) {
    $notif_id = (int)$_GET['id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
} else {
    // Mark all as read
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE receiver_id = ?");
    $stmt->bind_param("i", $user_id);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>
