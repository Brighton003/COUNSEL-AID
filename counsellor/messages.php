<?php
// counsellor/messages.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('counsellor');
$user_id = $_SESSION['user_id'];

// Get current counsellor information from database
$counsellor_sql = "SELECT * FROM counsellors WHERE user_id = $user_id";
$counsellor_result = $conn->query($counsellor_sql);
$current_counsellor = $counsellor_result->fetch_assoc();

// Verify counsellor exists
if (!$current_counsellor) {
    header('Location: ../login.php');
    exit();
}

// Get list of students who have messaged or booked
// Get list of students who have messaged or booked
$students_sql = "SELECT DISTINCT u.id, s.full_name, u.profile_pic 
                 FROM users u 
                 JOIN students s ON u.id = s.user_id 
                 JOIN messages m ON (m.sender_id = u.id AND m.receiver_id = $user_id) OR (m.receiver_id = u.id AND m.sender_id = $user_id)
                 UNION
                 SELECT DISTINCT u.id, s.full_name, u.profile_pic 
                 FROM users u
                 JOIN students s ON u.id = s.user_id
                 JOIN appointments a ON a.student_id = u.id AND a.counsellor_id = $user_id";
$students = $conn->query($students_sql);

$active_chat_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$messages = [];

if ($active_chat_id) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['message'])) {
        $msg = sanitize($conn, $_POST['message']);
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $active_chat_id, $msg);
        $stmt->execute();

        // Trigger Notification
        $notif_content = "New unread message from " . $current_counsellor['full_name'];
        $n_stmt = $conn->prepare("INSERT INTO notifications (sender_id, receiver_id, role, type, content) VALUES (?, ?, 'student', 'message', ?)");
        $n_stmt->bind_param("iis", $user_id, $active_chat_id, $notif_content);
        $n_stmt->execute();
    }


    $sql = "SELECT m.*, u.profile_pic, u.role
            FROM messages m 
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = $user_id AND m.receiver_id = $active_chat_id) 
               OR (m.sender_id = $active_chat_id AND m.receiver_id = $user_id) 
            ORDER BY m.created_at ASC";
    $messages = $conn->query($sql);

    // Fetch assigned tasks for this student by this counselor
    $tasks_sql = "SELECT * FROM tasks WHERE student_id = $active_chat_id AND assigned_by = $user_id ORDER BY due_date ASC";
    $student_tasks = $conn->query($tasks_sql);
}

require_once 'includes/dashboard_header.php';
?>

<div class="chat-layout">
    <!-- Sidebar -->
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            Students
        </div>
        <div class="users-list">
            <?php while($s = $students->fetch_assoc()): 
                $pic_url = $s['profile_pic'] ? '../assets/uploads/profile_pics/' . $s['profile_pic'] : '../assets/images/default_user.png';
                $pic_path = __DIR__ . '/../assets/uploads/profile_pics/' . $s['profile_pic'];

                if (empty($s['profile_pic']) || !file_exists($pic_path)) {
                     $pic_url = "https://ui-avatars.com/api/?name=" . urlencode($s['full_name']) . "&background=random";
                }
            ?>
                <a href="?student_id=<?php echo $s['id']; ?>" class="user-list-item <?php echo ($active_chat_id == $s['id']) ? 'active' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($pic_url); ?>" alt="Profile" 
                         class="counsellor-profile-thumb"
                         style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; margin-right: 10px;"
                         onclick="event.preventDefault(); showStudentDetails(<?php echo $s['id']; ?>)">
                    <strong><?php echo htmlspecialchars($s['full_name']); ?></strong>
                </a>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Chat Area -->
    <div class="chat-area">
        <?php if ($active_chat_id): ?>
            <div id="chat-box" class="chat-messages">
                <?php if ($messages && $messages->num_rows > 0): ?>
                    <?php while($msg = $messages->fetch_assoc()): 
                         $is_me = ($msg['sender_id'] == $user_id);
                         $raw_pic = $msg['profile_pic'];
                         $pic_url = $raw_pic ? '../assets/uploads/profile_pics/' . $raw_pic : '../assets/images/default_user.png';
                         $pic_path = __DIR__ . '/../assets/uploads/profile_pics/' . $raw_pic;

                         if (empty($raw_pic) || !file_exists($pic_path)) {
                            // If it's me (counsellor), I can access my name from session or query.
                            // If it's student, I need their name.
                            // Simplified: use generic if name not readily available in loop or fetch from session/query
                            // For me: $current_counsellor['full_name'] (available in header include scope)
                            // For student: I have access to student list, but it's hard to map here without more queries or array.
                            // Let's just use 'User' or 'Me' for fallback to allow UI Avatars to work properly
                             $name = $is_me ? 'Me' : 'Student'; 
                             $pic_url = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=random";
                         }
                    ?>
                        <div class="message-wrapper <?php echo $msg['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                            <div style="display: flex; align-items: flex-end; gap: 8px; <?php echo $msg['sender_id'] == $user_id ? 'flex-direction: row-reverse;' : ''; ?>">
                                <img src="<?php echo htmlspecialchars($pic_url); ?>" alt="Profile" class="chat-avatar-sm" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                                <div class="message-bubble <?php echo $msg['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                                    <?php echo htmlspecialchars($msg['message']); ?>
                                </div>
                            </div>
                            <div class="message-meta" style="<?php echo $msg['sender_id'] == $user_id ? 'text-align: right;' : 'text-align: left; margin-left: 40px;'; ?>">
                                <?php echo date('h:i A', strtotime($msg['created_at'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; color: #94a3b8; margin-top: 50px;">
                        <i class="fas fa-comments" style="font-size: 40px; margin-bottom: 10px;"></i><br>
                        No messages yet.
                    </div>
                <?php endif; ?>
            </div>
            
            <form method="POST" class="chat-input-area">
                <input type="text" name="message" placeholder="Type a message..." required autocomplete="off">
                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i></button>
            </form>
        <?php else: ?>
            <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8;">
                <i class="fas fa-user-friends" style="font-size: 60px; margin-bottom: 20px; opacity: 0.5;"></i>
                <h3>Select a student to chat with</h3>
            </div>
        <?php endif; ?>
    </div>

    <!-- Task Sidebar (Right) -->
    <?php if ($active_chat_id): ?>
    <div class="task-sidebar">
        <h4 style="margin-top: 0; margin-bottom: 20px; color: var(--text-color); border-bottom: 1px solid #eee; padding-bottom: 10px;">
            <i class="fas fa-tasks" style="color: var(--accent-color);"></i> Assigned Tasks
        </h4>
        
        <?php if ($student_tasks && $student_tasks->num_rows > 0): ?>
            <?php while($task = $student_tasks->fetch_assoc()): ?>
                <div class="task-item">
                    <div style="font-weight: 600; font-size: 0.9rem; margin-bottom: 5px;">
                        <?php echo htmlspecialchars($task['description']); ?>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <small style="color: #94a3b8;">Due: <?php echo date('M d', strtotime($task['due_date'])); ?></small>
                        <span class="task-status <?php echo ($task['status'] == 'completed') ? 'status-completed' : 'status-pending'; ?>">
                            <?php echo ucfirst($task['status']); ?>
                        </span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color: #94a3b8; font-size: 0.9rem; text-align: center;">No active tasks assigned to this student.</p>
        <?php endif; ?>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="assign-task.php" class="btn-primary" style="font-size: 0.8rem; text-decoration: none; padding: 8px 16px;">+ Assign New Task</a>
        </div>
    </div>
    <?php endif; ?>
</div>
<script>
   var chatBox = document.getElementById('chat-box');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // Modal Logic
    function showStudentDetails(studentId) {
        const modal = document.getElementById('studentModal');
        const content = document.getElementById('studentDetailsContent');
        
        // Show loading state
        content.innerHTML = '<div style="text-align:center; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        modal.style.display = 'block';

        // Fetch details
        fetch(`api/get_student_details.php?student_id=${studentId}`)
            .then(response => response.json())
            .then(data => {
                if(data.error) {
                    content.innerHTML = `<p class="text-danger">${data.error}</p>`;
                } else {
                    content.innerHTML = `
                        <div style="text-align: center;">
                            <img src="${data.profile_pic}" alt="Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 3px solid #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                            <h2 style="margin: 0 0 5px 0; color: #333;">${data.full_name}</h2>
                            <span style="background: #e0f2fe; color: #0284c7; padding: 4px 12px; border-radius: 15px; font-size: 0.85rem; font-weight: 600;">Student</span>
                            
                            <div style="margin-top: 20px; text-align: left; padding: 0 20px;">
                                <p><strong><i class="fas fa-id-card" style="width: 20px; color: #64748b;"></i> Student ID:</strong> ${data.student_id}</p>
                                <p><strong><i class="fas fa-envelope" style="width: 20px; color: #64748b;"></i> Email:</strong> ${data.email}</p>
                                <p><strong><i class="fas fa-phone" style="width: 20px; color: #64748b;"></i> Phone:</strong> ${data.phone || 'N/A'}</p>
                            </div>
                            
                            <div style="margin-top: 25px;">
                                <button onclick="window.location.href='?student_id=${studentId}'" class="btn-primary" style="width: 100%;">Start Chat</button>
                            </div>
                        </div>
                    `;
                }
            })
            .catch(err => {
                console.error(err);
                content.innerHTML = '<p class="text-danger">Failed to load details.</p>';
            });
    }

    function closeStudentModal() {
        document.getElementById('studentModal').style.display = 'none';
    }

    // Close on outside click
    window.onclick = function(event) {
        const modal = document.getElementById('studentModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

<!-- Student Details Modal -->
<div id="studentModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(5px);">
    <div class="modal-content" style="background-color: #fefefe; margin: 10% auto; padding: 0; border: none; width: 90%; max-width: 400px; border-radius: 15px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); position: relative; overflow: hidden;">
        <span onclick="closeStudentModal()" style="color: #64748b; position: absolute; top: 15px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer; z-index: 10; transition: color 0.2s;">&times;</span>
        <div id="studentDetailsContent" style="padding: 30px;">
            <!-- Content loaded via JS -->
        </div>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
