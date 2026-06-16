<?php
// student/profile.php
require_once 'includes/dashboard_header.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($conn, $_POST['full_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $user_id = $_SESSION['user_id'];
    
    // Begin transaction
    $conn->begin_transaction();
    try {
        // 1. Update Basic Info
        $stmt = $conn->prepare("UPDATE students SET full_name = ?, phone = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $full_name, $phone, $user_id);
        if (!$stmt->execute()) throw new Exception("Error updating profile info.");

        // 2. Handle Profile Picture Upload
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_pic']['name'];
            $filetype = $_FILES['profile_pic']['type'];
            $filesize = $_FILES['profile_pic']['size'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) throw new Exception("Invalid file format. Only JPG, PNG, GIF allowed.");
            if ($filesize > 5 * 1024 * 1024) throw new Exception("File size too large. Max 5MB.");

            $new_filename = "user_" . $user_id . "_" . time() . "." . $ext;
            $upload_path = "../assets/uploads/profile_pics/" . $new_filename;

            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                // Update DB
                $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $stmt->bind_param("si", $new_filename, $user_id);
                if (!$stmt->execute()) throw new Exception("Error saving profile picture to database.");
            } else {
                throw new Exception("Failed to upload image file.");
            }
        }

        // 3. Handle Password Change
        if (!empty($_POST['new_password'])) {
            $old_password = $_POST['old_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (empty($old_password)) throw new Exception("Current password required to set new password.");
            if ($new_password !== $confirm_password) throw new Exception("New passwords do not match.");

            // Verify old password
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
        
        // Refresh page to show new image in sidebar immediately
        echo "<script>window.location.href='profile.php';</script>";
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $message = $e->getMessage();
        $messageType = "danger";
    }
}

// Fetch current data
$stmt = $conn->prepare("SELECT s.*, u.email, u.profile_pic FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
?>

<div class="card">
    <h3>Edit Profile</h3>
    
    <?php if ($message): ?>
        <div class="alert <?php echo $messageType; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
            <!-- Left Column: Picture -->
            <div style="text-align: center;">
                <label for="profile_pic_input" style="cursor: pointer;">
                    <?php 
                    $pic_path = htmlspecialchars($profile_pic); // From header variable
                    ?>
                    <img src="<?php echo $pic_path; ?>" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid #f1f5f9; box-shadow: 0 4px 6px rgba(0,0,0,0.1);" id="preview_img">
                    <br><br>
                    <span class="btn-primary" style="font-size: 0.9em;">Change Photo</span>
                </label>
                <input type="file" name="profile_pic" id="profile_pic_input" style="display: none;" accept="image/*" onchange="previewImage(this)">
                <p style="font-size: 0.8em; color: gray; margin-top: 10px;">Max 5MB (JPG, PNG)</p>
            </div>

            <!-- Right Column: Form Data -->
            <div>
                <h4>Personal Information</h4>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required style="width: 100%;">
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Email (Read Only)</label>
                    <input type="email" value="<?php echo htmlspecialchars($student['email']); ?>" disabled style="width: 100%; background: #e2e8f0;">
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Phone Number</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" style="width: 100%;">
                </div>

                <h4 style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">Security</h4>
                <div class="form-group">
                    <label>Current Password (required to change)</label>
                    <input type="password" name="old_password" style="width: 100%;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" style="width: 100%;">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-top: 30px; text-align: right;">
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview_img').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once 'includes/dashboard_footer.php'; ?>
