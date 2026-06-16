<?php
// api/check_notifications.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check for unread messages
$stmt = $conn->prepare("
    SELECT COUNT(*) as count, m.message, u.role, 
    CASE 
        WHEN s.full_name IS NOT NULL THEN s.full_name 
        WHEN c.full_name IS NOT NULL THEN c.full_name 
        ELSE 'Admin' 
    END as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    LEFT JOIN students s ON u.id = s.user_id
    LEFT JOIN counsellors c ON u.id = c.user_id
    WHERE m.receiver_id = ? AND m.is_read = 0
    ORDER BY m.created_at DESC LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result['count'] > 0) {
    echo json_encode([
        'success' => true,
        'has_notifications' => true,
        'count' => $result['count'],
        'latest_message' => [
            'sender' => $result['sender_name'],
            'excerpt' => substr($result['message'], 0, 50) . (strlen($result['message']) > 50 ? '...' : '')
        ]
    ]);
} else {
    echo json_encode(['success' => true, 'has_notifications' => false]);
}
?>
