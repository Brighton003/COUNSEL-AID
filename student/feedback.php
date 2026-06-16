<?php
// student/feedback.php
require_once 'includes/dashboard_header.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $feedback_text = sanitize($conn, $_POST['message']);
    
    if (!empty($feedback_text)) {
        // Find an admin to send to (pick the first one found)
        $admin_query = "SELECT id FROM users WHERE role = 'admin' LIMIT 1";
        $admin_res = $conn->query($admin_query);
        
        if ($admin_res->num_rows > 0) {
            $admin_id = $admin_res->fetch_assoc()['id'];
            
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $user_id, $admin_id, $feedback_text);
            
            if ($stmt->execute()) {
                $message = "Feedback sent successfully to Administration.";
                $messageType = "success";
            } else {
                $message = "Error sending feedback.";
                $messageType = "danger";
            }
        } else {
            $message = "No administrator found to receive feedback.";
            $messageType = "warning";
        }
    } else {
        $message = "Message cannot be empty.";
        $messageType = "danger";
    }
}
?>

<div class="card">
    <h3><i class="fas fa-comment-dots" style="color: var(--accent-color);"></i> Send Feedback to Admin</h3>
    <p>Have a suggestion or facing an issue? Send a message directly to the administration.</p>
    
    <?php if ($message): ?>
        <div class="alert <?php echo $messageType; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Your Message</label>
            <textarea name="message" rows="5" required placeholder="Type your feedback here..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send Feedback</button>
    </form>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
