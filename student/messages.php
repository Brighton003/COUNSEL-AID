<?php
// student/messages.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user_id = $_SESSION['user_id'];


// Get list of counsellors with profile pic
$counsellors_query = "SELECT c.user_id, c.full_name, u.profile_pic 
                      FROM counsellors c 
                      JOIN users u ON c.user_id = u.id 
                      WHERE c.is_approved = 1";
$counsellors = $conn->query($counsellors_query);

$active_chat_id = isset($_GET['counsellor_id']) ? (int)$_GET['counsellor_id'] : 0;
$messages = [];
$active_counsellor = null;

if ($active_chat_id) {
    // Get active counsellor details for header if needed
    $stmt = $conn->prepare("SELECT full_name FROM counsellors WHERE user_id = ?");
    $stmt->bind_param("i", $active_chat_id);
    $stmt->execute();
    $course_res = $stmt->get_result();
    if ($course_res->num_rows > 0) {
        $active_counsellor = $course_res->fetch_assoc();
    }

    // Handle sending message
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['message'])) {
        $msg = sanitize($conn, $_POST['message']);
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $active_chat_id, $msg);
        $stmt->execute();

        // Trigger Notification
        $notif_content = "New unread message from " . $current_student['full_name'];
        $n_stmt = $conn->prepare("INSERT INTO notifications (sender_id, receiver_id, role, type, content) VALUES (?, ?, 'counsellor', 'message', ?)");
        $n_stmt->bind_param("iis", $user_id, $active_chat_id, $notif_content);
        $n_stmt->execute();

        // Redirect to avoid form resubmission
        header("Location: messages.php?counsellor_id=$active_chat_id");
        exit;
    }

    // Fetch messages with sender profile details
    $sql = "SELECT m.*, u.profile_pic, u.role
            FROM messages m 
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = $user_id AND m.receiver_id = $active_chat_id) 
               OR (m.sender_id = $active_chat_id AND m.receiver_id = $user_id) 
            ORDER BY m.created_at ASC";
    $messages = $conn->query($sql);
    
    // Mark as read
    $conn->query("UPDATE messages SET is_read = 1 WHERE sender_id = $active_chat_id AND receiver_id = $user_id");
}

require_once 'includes/dashboard_header.php';
?>

<div class="chat-layout">
    <!-- Sidebar -->
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            Counsellors
        </div>
        <div class="users-list">
            <?php while($c = $counsellors->fetch_assoc()): 
                $pic_url = $c['profile_pic'] ? '../assets/uploads/profile_pics/' . $c['profile_pic'] : '../assets/images/default_user.png';
                $pic_path = __DIR__ . '/../assets/uploads/profile_pics/' . $c['profile_pic'];
                
                if (empty($c['profile_pic']) || !file_exists($pic_path)) {
                     $pic_url = "https://ui-avatars.com/api/?name=" . urlencode($c['full_name']) . "&background=random";
                }
            ?>
                <div class="user-list-item-wrapper" style="position: relative;">
                    <a href="?counsellor_id=<?php echo $c['user_id']; ?>" class="user-list-item <?php echo ($active_chat_id == $c['user_id']) ? 'active' : ''; ?>">
                        <img src="<?php echo htmlspecialchars($pic_url); ?>" alt="Profile" 
                             class="counsellor-profile-thumb" 
                             onclick="event.preventDefault(); showCounsellorDetails(<?php echo $c['user_id']; ?>)">
                        <strong><?php echo htmlspecialchars($c['full_name']); ?></strong>
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Chat Area -->
    <div class="chat-area">
        <?php if ($active_chat_id): ?>
            <div class="chat-header" style="padding: 15px 20px; border-bottom: 1px solid #e2e8f0; background: #fff; font-weight: bold;">
                <?php echo htmlspecialchars($active_counsellor['full_name'] ?? 'Chat'); ?>
            </div>
            <div id="chat-box" class="chat-messages">
                <?php if ($messages && $messages->num_rows > 0): ?>
                    <?php while($msg = $messages->fetch_assoc()): 
                         $is_me = ($msg['sender_id'] == $user_id);
                         $raw_pic = $msg['profile_pic'];
                         $pic_url = $raw_pic ? '../assets/uploads/profile_pics/' . $raw_pic : '../assets/images/default_user.png';
                         $pic_path = __DIR__ . '/../assets/uploads/profile_pics/' . $raw_pic;

                         if (empty($raw_pic) || !file_exists($pic_path)) {
                             // Determine name for avatar
                             $name = $is_me ? 'Me' : ($active_counsellor['full_name'] ?? 'User');
                             $pic_url = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=random";
                         }
                    ?>
                        <div class="message-wrapper <?php echo $is_me ? 'sent' : 'received'; ?>">
                            <div style="display: flex; align-items: flex-end; gap: 8px; <?php echo $is_me ? 'flex-direction: row-reverse;' : ''; ?>">
                                <img src="<?php echo htmlspecialchars($pic_url); ?>" alt="Profile" class="chat-avatar-sm">
                                <div class="message-bubble <?php echo $is_me ? 'sent' : 'received'; ?>">
                                    <?php echo htmlspecialchars($msg['message']); ?>
                                </div>
                            </div>
                            <div class="message-meta" style="<?php echo $is_me ? 'text-align: right;' : 'text-align: left; margin-left: 40px;'; ?>">
                                <?php echo date('h:i A', strtotime($msg['created_at'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; color: #94a3b8; margin-top: 50px;">
                        <i class="fas fa-comments" style="font-size: 40px; margin-bottom: 10px;"></i><br>
                        No messages yet. Start the conversation!
                    </div>
                <?php endif; ?>
            </div>
            
            <form method="POST" class="chat-input-area">
                <input type="text" name="message" placeholder="Type a message..." required autocomplete="off">
                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i></button>
            </form>
        <?php else: ?>
            <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8;">
                <i class="fas fa-comment-dots" style="font-size: 60px; margin-bottom: 20px; opacity: 0.5;"></i>
                <h3>Select a counsellor to start chatting</h3>
                <p>Click on their profile picture to view details.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Counsellor Details Modal -->
<div id="counsellorModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div id="modalBody" style="text-align: center;">
            <div class="spinner"></div>
        </div>
    </div>
</div>

<style>
/* Modal Styles */
.modal {
    display: none; 
    position: fixed; 
    z-index: 1000; 
    left: 0;
    top: 0;
    width: 100%; 
    height: 100%; 
    overflow: auto; 
    background-color: rgba(0,0,0,0.5); 
    animation: fadeIn 0.3s;
}

.modal-content {
    background-color: #fefefe;
    margin: 15% auto; 
    padding: 20px;
    border: 1px solid #888;
    width: 80%; 
    max-width: 400px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    position: relative;
    animation: slideIn 0.3s;
}

.close-modal {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    position: absolute;
    right: 15px;
    top: 10px;
}

.close-modal:hover,
.close-modal:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}

.counsellor-profile-thumb {
    width: 40px; 
    height: 40px; 
    border-radius: 50%; 
    object-fit: cover; 
    margin-right: 10px; 
    cursor: pointer; 
    border: 2px solid transparent; 
    transition: all 0.2s;
}

.counsellor-profile-thumb:hover {
    transform: scale(1.1);
    border-color: var(--primary-color);
}

.chat-avatar-sm {
    width: 30px; 
    height: 30px; 
    border-radius: 50%; 
    object-fit: cover; 
    flex-shrink: 0;
}

@keyframes fadeIn {
    from {opacity: 0}
    to {opacity: 1}
}

@keyframes slideIn {
    from {transform: translateY(-20px); opacity: 0}
    to {transform: translateY(0); opacity: 1}
}
</style>

<script>
    // Auto-scroll to bottom of chat
    var chatBox = document.getElementById('chat-box');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // Modal Logic
    function showCounsellorDetails(id) {
        const modal = document.getElementById('counsellorModal');
        const modalBody = document.getElementById('modalBody');
        
        modal.style.display = "block";
        modalBody.innerHTML = '<div style="padding: 20px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading details...</p></div>';

        fetch(`api/get_counsellor_details.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if(data.error) {
                    modalBody.innerHTML = `<p style="color: red;">${data.error}</p>`;
                } else {
                    modalBody.innerHTML = `
                        <img src="${data.profile_pic}" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 4px solid #f1f5f9;">
                        <h2 style="margin: 0 0 5px 0; color: #333;">${data.full_name}</h2>
                        <span style="background: #e0f2f1; color: #00695c; padding: 4px 10px; border-radius: 12px; font-size: 0.85rem; font-weight: 600;">${data.specialization}</span>
                        <p style="margin-top: 15px; color: #555; line-height: 1.6;">${data.bio || 'No bio available.'}</p>
                        <button onclick="window.location.href='?counsellor_id=${id}'" class="btn-primary" style="margin-top: 15px;">Start Chat</button>
                    `;
                }
            })
            .catch(err => {
                modalBody.innerHTML = `<p style="color: red;">Error fetching details.</p>`;
                console.error(err);
            });
    }

    function closeModal() {
        document.getElementById('counsellorModal').style.display = "none";
    }

    window.onclick = function(event) {
        const modal = document.getElementById('counsellorModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

<?php require_once 'includes/dashboard_footer.php'; ?>
