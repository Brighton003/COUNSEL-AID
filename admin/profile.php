<?php
// admin/profile.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$user_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Admin only really needs password update for now
    if (!empty($_POST['new_password'])) {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        try {
            if (empty($old_password)) throw new Exception("Current password required.");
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

            $message = "Password updated successfully.";
            $messageType = "success";

        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = "danger";
        }
    }

    // Handle Profile Picture Update
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_pic']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        try {
            if (!in_array($ext, $allowed)) throw new Exception("Invalid file type. Only JPG, PNG, and GIF allowed.");
            if ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) throw new Exception("File too large. Max 2MB allowed.");

            $new_name = "admin_" . $user_id . "_" . time() . "." . $ext;
            $upload_path = __DIR__ . '/../assets/uploads/profile_pics/' . $new_name;

            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                // Update database
                $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $stmt->bind_param("si", $new_name, $user_id);
                $stmt->execute();
                
                $message = "Profile picture updated.";
                $messageType = "success";
            } else {
                throw new Exception("Error uploading file.");
            }
        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Fetch admin info (email)
$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>Admin Profile</h2>
    
    <div class="card" style="max-width: 600px; margin: auto;">
        <h3>My Account</h3>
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
                $display_pic = $pic_result['profile_pic'] ? '../assets/uploads/profile_pics/' . $pic_result['profile_pic'] : 'https://ui-avatars.com/api/?name=Admin&background=random';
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
                <label>Email Address</label>
                <input type="email" value="<?php echo htmlspecialchars($admin['email']); ?>" disabled style="background: #f8fafc; border-color: #eee;">
            </div>

            <h4 style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">Change Password</h4>
            
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="old_password" required>
            </div>
            
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required>
            </div>
            
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary">Update Password</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
