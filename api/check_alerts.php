<?php
// api/check_alerts.php (Shared API)
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['alerts' => []]);
    exit;
}

// Only Admin and Counsellor should see these alerts
if ($_SESSION['role'] == 'student') {
    echo json_encode(['alerts' => []]);
    exit;
}

// Fetch new alerts
$stmt = $conn->prepare("SELECT a.id, a.created_at, u.email, u.role, 
                        COALESCE(s.full_name, c.full_name, 'Unknown User') as name
                        FROM emergency_alerts a
                        LEFT JOIN users u ON a.user_id = u.id
                        LEFT JOIN students s ON u.id = s.user_id
                        LEFT JOIN counsellors c ON u.id = c.user_id
                        WHERE a.status = 'new'
                        ORDER BY a.created_at DESC");
$stmt->execute();
$result = $stmt->get_result();

$alerts = [];
while ($row = $result->fetch_assoc()) {
    $alerts[] = [
        'id' => $row['id'],
        'message' => "EMERGENCY ALERT from " . $row['name'] . " (" . $row['role'] . ")",
        'time' => date('h:i A', strtotime($row['created_at']))
    ];
}

echo json_encode(['alerts' => $alerts]);
