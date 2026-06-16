<?php
// counsellor/profile.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('counsellor');

$user_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($conn, $_POST['full_name']);
    $specialization = sanitize($conn, $_POST['specialization']);
    $bio = sanitize($conn, $_POST['bio']);
    
    $conn->begin_transaction();
    try {
        // Update Counsellor Details
        $stmt = $conn->prepare("UPDATE counsellors SET full_name = ?, specialization = ?, bio = ? WHERE user_id = ?");
        $stmt->bind_param("sssi", $full_name, $specialization, $bio, $user_id);
        if (!$stmt->execute()) throw new Exception("Error updating profile details.");

        // Handle Password Change
        if (!empty($_POST['new_password'])) {
            $old_password = $_POST['old_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (empty($old_password)) throw new Exception("Current password required to change password.");
            if ($new_password !== $confirm_password) throw new Exception("New passwords do not match.");

            $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_data = $stmt->get_result()->fetch_assoc();

            if (!password_verify($old_password, $user_data['password_hash'])) {
                throw new Exception("Current password is incorrect.");
            }

            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->bind_param("si", $new_hash, $user_id);
            if (!$stmt->execute()) throw new Exception("Error updating password.");
        }

        $conn->commit();
        $message = "Profile updated successfully.";
        $messageType = "success";

    } catch (Exception $e) {
        $conn->rollback();
        $message = $e->getMessage();
        $messageType = "danger";
    }

    // Handle Profile Picture Update
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_pic']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        try {
            if (!in_array($ext, $allowed)) throw new Exception("Invalid file type.");
            if ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) throw new Exception("File too large.");

            $new_name = "counsel_" . $user_id . "_" . time() . "." . $ext;
            $upload_path = __DIR__ . '/../assets/uploads/profile_pics/' . $new_name;

            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $stmt->bind_param("si", $new_name, $user_id);
                $stmt->execute();
                
                $message = "Profile picture updated.";
                $messageType = "success";
            }
        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Fetch counsellor data
$stmt = $conn->prepare("SELECT c.*, u.email FROM counsellors c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$counsellor = $stmt->get_result()->fetch_assoc();
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>Counsellor Profile</h2>
    
    <div class="card" style="max-width: 800px; margin: auto;">
        <h3>Edit Profile</h3>
        <?php if ($message): ?>
            <div class="alert <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div style="text-align: center; margin-bottom: 30px;">
                <?php 
                $stmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $pic_result = $stmt->get_result()->fetch_assoc();
                $display_pic = $pic_result['profile_pic'] ? '../assets/uploads/profile_pics/' . $pic_result['profile_pic'] : 'https://ui-avatars.com/api/?name=' . urlencode($counsellor['full_name']) . '&background=random';
                ?>
                <img src="<?php echo $display_pic; ?>" alt="Profile" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary-color); box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <div style="margin-top: 15px;">
                    <label for="profile_pic" class="btn" style="padding: 8px 15px; font-size: 0.8rem; background: #64748b;">
                        <i class="fas fa-camera"></i> Change Photo
                    </label>
                    <input type="file" name="profile_pic" id="profile_pic" style="display: none;" onchange="this.form.submit()">
                </div>
            </div>

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($counsellor['full_name']); ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?php echo htmlspecialchars($counsellor['email']); ?>" disabled style="background: #e9ecef;">
            </div>

            <div class="form-group">
                <label>Specialization</label>
                <input type="text" name="specialization" value="<?php echo htmlspecialchars($counsellor['specialization']); ?>">
            </div>

            <div class="form-group">
                <label>Bio</label>
                <textarea name="bio" rows="4"><?php echo htmlspecialchars($counsellor['bio']); ?></textarea>
            </div>

            <h4 style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">Security</h4>
            
            <div class="form-group">
                <label>Current Password (required to change)</label>
                <input type="password" name="old_password">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password">
                </div>
            </div>

            <div style="margin-top: 20px; text-align: right;">
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
