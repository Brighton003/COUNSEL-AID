<?php
// counsellor/assign-task.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('counsellor');
$user_id = $_SESSION['user_id'];
$message = '';

// Get assigned students (those with appointments)
$students = $conn->query("SELECT DISTINCT u.id, s.full_name FROM users u JOIN students s ON u.id = s.user_id JOIN appointments a ON a.student_id = u.id WHERE a.counsellor_id = $user_id");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = (int)$_POST['student_id'];
    $desc = sanitize($conn, $_POST['description']);
    $date = sanitize($conn, $_POST['due_date']);

    $stmt = $conn->prepare("INSERT INTO tasks (student_id, assigned_by, description, due_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $student_id, $user_id, $desc, $date);
    if ($stmt->execute()) {
        $message = "Task assigned successfully.";
    }
}
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>Assign Task to Student</h2>
    <?php if ($message) echo "<div class='alert success'>$message</div>"; ?>

    <div class="card" style="max-width: 500px; margin: auto;">
        <form method="POST">
            <div class="form-group">
                <label>Select Student</label>
                <select name="student_id" required>
                    <?php while($s = $students->fetch_assoc()): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['full_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Task Description</label>
                <textarea name="description" required placeholder="e.g., Read Chapter 3 of 'Coping with Stress'"></textarea>
            </div>
            <div class="form-group">
                <label>Due Date</label>
                <input type="date" name="due_date" required>
            </div>
            <button type="submit" class="btn">Assign Task</button>
        </form>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
