<?php
// api/get_slots.php  — shared by both student booking and counsellor preview
header('Content-Type: application/json');
header('Cache-Control: no-cache');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/schedule_functions.php';

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }

$counsellor_id = (int)($_GET['counsellor_id'] ?? 0);
$date          = trim($_GET['date'] ?? '');

// Validate
if (!$counsellor_id || !$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'Invalid parameters']); exit;
}
if ($date < date('Y-m-d')) {
    echo json_encode(['slots' => [], 'message' => 'Past date']); exit;
}

$slots = get_slots_for_date($conn, $counsellor_id, $date);

// Blocked day shortcut
if (!empty($slots) && isset($slots[0]['status']) && $slots[0]['status'] === 'blocked') {
    echo json_encode(['slots' => [], 'blocked' => true, 'reason' => $slots[0]['reason'] ?? '']);
    exit;
}

echo json_encode(['slots' => $slots, 'date' => $date, 'count' => count($slots)]);
