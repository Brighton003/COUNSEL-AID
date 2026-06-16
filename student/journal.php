<?php
// student/journal.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entry = sanitize($conn, $_POST['entry']);
    if (!empty($entry)) {
        $stmt = $conn->prepare("INSERT INTO journals (student_id, entry) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $entry);
        $stmt->execute();
        $message = "Journal entry saved.";
    }
}

$entries = $conn->query("SELECT * FROM journals WHERE student_id = $user_id ORDER BY created_at DESC");
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>My Private Journal</h2>
    
    <div class="card" style="margin-bottom: 20px;">
        <h3>New Entry</h3>
        <?php if ($message) echo "<p class='success'>$message</p>"; ?>
        <form method="POST">
            <div class="form-group">
                <textarea name="entry" rows="5" placeholder="Write about your day..." required></textarea>
            </div>
            <button type="submit" class="btn">Save Entry</button>
        </form>
    </div>

    <div class="journal-entries">
        <?php while($row = $entries->fetch_assoc()): ?>
            <div class="card" style="margin-bottom: 15px; border-left: 5px solid var(--secondary-color);">
                <small style="color:#777;"><?php echo date('F j, Y, g:i a', strtotime($row['created_at'])); ?></small>
                <p><?php echo nl2br(htmlspecialchars($row['entry'])); ?></p>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
