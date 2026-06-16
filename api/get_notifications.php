<?php
// api/get_notifications.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch unread notifications
// For emergency alerts, students don't see them usually, but admins and counsellors do.
$query = "SELECT n.*, 
          COALESCE(s.full_name, c.full_name, 'System') as sender_name 
          FROM notifications n 
          LEFT JOIN users u ON n.sender_id = u.id 
          LEFT JOIN students s ON u.id = s.user_id 
          LEFT JOIN counsellors c ON u.id = c.user_id 
          WHERE n.receiver_id = ? AND n.is_read = 0 
          ORDER BY n.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = [
        'id' => $row['id'],
        'type' => $row['type'],
        'content' => $row['content'],
        'sender' => $row['sender_name'],
        'time' => date('h:i A', strtotime($row['created_at']))
    ];
}

echo json_encode([
    'success' => true,
    'count' => count($notifications),
    'notifications' => $notifications
]);
?>
