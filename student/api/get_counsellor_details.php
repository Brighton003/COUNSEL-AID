<?php
// student/api/get_counsellor_details.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$counsellor_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT c.full_name, c.specialization, c.bio, u.profile_pic 
                        FROM counsellors c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.user_id = ?");
$stmt->bind_param("i", $counsellor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    $raw_pic = $data['profile_pic'];
    // Handle profile pic path
    $data['profile_pic'] = $raw_pic
        ? '../assets/uploads/profile_pics/' . $raw_pic
        : '../assets/images/default_user.png';

    // Check if file actually exists on server
    $pic_ondisk = __DIR__ . '/../../assets/uploads/profile_pics/' . $raw_pic;
    
    // If no raw pic, or file doesn't exist, use Avatar
    if (empty($raw_pic) || !file_exists($pic_ondisk)) {
        // Only use fallback if default is not being used or also doesn't exist (though default logic above handles empty raw_pic)
        // If raw_pic WAS provided but file missing:
        if (!empty($raw_pic)) {
             $data['profile_pic'] = "https://ui-avatars.com/api/?name=" . urlencode($data['full_name']) . "&background=random";
        }
    }
    
    // Final safety: if it's the default image but default image is missing?
    if ($data['profile_pic'] == '../assets/images/default_user.png' && !file_exists(__DIR__ . '/../../assets/images/default_user.png')) {
          $data['profile_pic'] = "https://ui-avatars.com/api/?name=" . urlencode($data['full_name']) . "&background=random";
    }

    echo json_encode($data);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Counsellor not found']);
}
