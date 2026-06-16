<?php
// counsellor/api/get_student_details.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in and is a counsellor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'counsellor') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['student_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Student ID required']);
    exit;
}

$student_user_id = intval($_GET['student_id']);

$stmt = $conn->prepare("SELECT s.full_name, s.student_id, s.phone, u.email, u.profile_pic 
                        FROM students s 
                        JOIN users u ON s.user_id = u.id 
                        WHERE s.user_id = ?");
$stmt->bind_param("i", $student_user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    
    // Handle profile pic path
    $raw_pic = $data['profile_pic'];
    // URL for frontend
    $data['profile_pic'] = $raw_pic 
        ? '../assets/uploads/profile_pics/' . $raw_pic 
        : '../assets/images/default_user.png';
        
    // Physical path for check
    $physical_path = __DIR__ . '/../../assets/uploads/profile_pics/' . $raw_pic;
    
    // Check if file actually exists
    if (empty($raw_pic) || !file_exists($physical_path)) {
         $data['profile_pic'] = "https://ui-avatars.com/api/?name=" . urlencode($data['full_name']) . "&background=random";
    }
    
    echo json_encode($data);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Student not found']);
}
