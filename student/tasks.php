<?php
// student/tasks.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user_id = $_SESSION['user_id'];
$message = '';

// Handle Completion
if (isset($_GET['complete'])) {
    $task_id = (int)$_GET['complete'];
    $conn->query("UPDATE tasks SET status = 'completed' WHERE id = $task_id AND student_id = $user_id");
    redirect('tasks.php');
}

// Handle New Task
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $desc = sanitize($conn, $_POST['description']);
    $date = sanitize($conn, $_POST['due_date']);
    
    $stmt = $conn->prepare("INSERT INTO tasks (student_id, description, due_date) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $desc, $date);
    $stmt->execute();
    $message = "Task added.";
}

$start_week = date('Y-m-d');
$week_tasks = $conn->query("SELECT * FROM tasks WHERE student_id = $user_id AND status = 'pending' ORDER BY due_date ASC");
$completed_tasks = $conn->query("SELECT * FROM tasks WHERE student_id = $user_id AND status = 'completed' ORDER BY due_date DESC LIMIT 5");
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>My Tasks</h2>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
        <!-- Task List -->
        <div>
            <div class="card" style="margin-bottom: 20px;">
                <h3>Pending Tasks</h3>
                <?php if ($week_tasks->num_rows > 0): ?>
                    <ul style="list-style:none; padding:0;">
                    <?php while($task = $week_tasks->fetch_assoc()): ?>
                        <li style="background:#fff; border-bottom:1px solid #eee; padding:10px; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <?php if ($task['assigned_by']): ?>
                                    <span style="font-size:0.8em; background:var(--primary-color); color:#fff; padding:2px 5px; border-radius:3px;">Assigned by Counsellor</span><br>
                                <?php endif; ?>
                                <strong><?php echo htmlspecialchars($task['description']); ?></strong>
                                <br><small>Due: <?php echo $task['due_date']; ?></small>
                            </div>
                            <a href="?complete=<?php echo $task['id']; ?>" class="btn" style="background:var(--success); padding: 5px 10px; font-size: 0.8em;">Done</a>
                        </li>
                    <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p>No pending tasks. Great job!</p>
                <?php endif; ?>
            </div>

            <div class="card">
                 <h3>Completed (Recent)</h3>
                 <ul>
                     <?php while($task = $completed_tasks->fetch_assoc()): ?>
                         <li style="color:#777; text-decoration: line-through;">
                             <?php echo htmlspecialchars($task['description']); ?>
                         </li>
                     <?php endwhile; ?>
                 </ul>
            </div>
        </div>

        <!-- Add Task -->
        <div class="card" style="height: fit-content;">
            <h3>Add Personal Task</h3>
            <?php if ($message) echo "<p class='success'>$message</p>"; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" required>
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date" required>
                </div>
                <button type="submit" class="btn" style="width:100%;">Add Task</button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
