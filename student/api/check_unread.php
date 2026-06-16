<?php
// student/api/check_unread.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['unread_count' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Count unread messages
$stmt = $conn->prepare("SELECT COUNT(*) as c FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$count = $stmt->get_result()->fetch_assoc()['c'];

// Get latest sender name if there are unread messages
$latest_sender = "";
if ($count > 0) {
    // Get latest sender
    $stmt = $conn->prepare("SELECT m.sender_id, u.role FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.receiver_id = ? AND m.is_read = 0 ORDER BY m.created_at DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $sender_info = $stmt->get_result()->fetch_assoc();
    
    if ($sender_info) {
        if ($sender_info['role'] == 'counsellor') {
             $stmt = $conn->prepare("SELECT full_name FROM counsellors WHERE user_id = ?");
             $stmt->bind_param("i", $sender_info['sender_id']);
             $stmt->execute();
             $name_res = $stmt->get_result();
             if ($name_res->num_rows > 0) {
                 $latest_sender = $name_res->fetch_assoc()['full_name'];
             } else {
                 $latest_sender = "Counsellor";
             }
        } elseif ($sender_info['role'] == 'admin') {
             $latest_sender = "Administrator";
        } else {
             $latest_sender = "Support";
        }
    }
}

echo json_encode([
    'unread_count' => $count,
    'latest_sender' => $latest_sender
]);
