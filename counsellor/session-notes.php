<?php
// counsellor/session-notes.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('counsellor');
$user_id = $_SESSION['user_id'];
$message = '';
$msg_type = 'success';

// Handle Note Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_note'])) {
    $appt_id = (int)$_POST['appointment_id'];
    $note = sanitize($conn, $_POST['note']);
    
    if ($appt_id && !empty($note)) {
        $stmt = $conn->prepare("INSERT INTO session_notes (appointment_id, counsellor_id, note) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $appt_id, $user_id, $note);
        if ($stmt->execute()) {
            $message = "Note saved securely.";
        } else {
            $message = "Error saving note.";
            $msg_type = 'danger';
        }
    }
}

// Handle Search
$search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
$student_filter = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$appt_id = isset($_GET['appt_id']) ? (int)$_GET['appt_id'] : 0;

// Fetch all students this counsellor has had appointments with (for filter dropdown)
$students_sql = "SELECT DISTINCT s.user_id, s.full_name, s.student_id as matric_no 
                 FROM appointments a 
                 JOIN students s ON a.student_id = s.user_id 
                 WHERE a.counsellor_id = $user_id 
                 ORDER BY s.full_name ASC";
$students_res = $conn->query($students_sql);
$students = [];
if ($students_res) {
    while($row = $students_res->fetch_assoc()) {
        $students[] = $row;
    }
}

// Build query for notes history
$history_query = "SELECT sn.*, a.appointment_date, a.appointment_time, a.session_type, s.full_name, s.user_id as student_id 
                  FROM session_notes sn 
                  JOIN appointments a ON sn.appointment_id = a.id 
                  JOIN students s ON a.student_id = s.user_id 
                  WHERE sn.counsellor_id = $user_id";

if ($student_filter) {
    $history_query .= " AND a.student_id = $student_filter";
}
if ($search) {
    $history_query .= " AND (s.full_name LIKE '%$search%' OR sn.note LIKE '%$search%')";
}
$history_query .= " ORDER BY sn.created_at DESC";
$notes_history = $conn->query($history_query);

// Fetch appointment details if appt_id is provided
$appt = null;
if ($appt_id) {
    $appt_stmt = $conn->prepare("SELECT a.*, s.full_name, s.user_id as student_id FROM appointments a JOIN students s ON a.student_id = s.user_id WHERE a.id = ? AND a.counsellor_id = ?");
    $appt_stmt->bind_param("ii", $appt_id, $user_id);
    $appt_stmt->execute();
    $appt = $appt_stmt->get_result()->fetch_assoc();
}

require_once 'includes/dashboard_header.php';
?>

<style>
.notes-layout {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 25px;
    align-items: start;
}

@media (max-width: 900px) {
    .notes-layout {
        grid-template-columns: 1fr;
    }
    .notes-sidebar {
        order: -1; /* Make sidebar appear first on mobile */
    }
}

.search-box {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    background: #fff;
    padding: 15px;
    border-radius: 12px;
    box-shadow: var(--shadow-sm);
}
.search-box input, .search-box select {
    padding: 10px 15px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    flex: 1;
    font-size: 0.95rem;
}
.search-box button {
    background: var(--primary-color);
    color: #fff;
    border: none;
    padding: 0 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}

.note-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 15px;
    box-shadow: var(--shadow-sm);
    border-left: 4px solid var(--primary-color);
}
.note-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #f1f5f9;
}
.note-student {
    font-weight: 700;
    font-size: 1.1rem;
    color: #1e293b;
    margin: 0;
}
.note-meta {
    font-size: 0.85rem;
    color: #64748b;
    margin-top: 5px;
    display: flex;
    gap: 15px;
}
.note-date {
    background: #f8fafc;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.8rem;
    color: #475569;
    font-weight: 600;
}
.note-content {
    color: #334155;
    line-height: 1.6;
    white-space: pre-wrap;
    font-size: 0.95rem;
}

.new-note-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--shadow-md);
    position: sticky;
    top: 25px;
}
.new-note-card h3 {
    margin-top: 0;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 10px;
}
.empty-state {
    text-align: center;
    padding: 40px 20px;
    background: #fff;
    border-radius: 12px;
    color: #94a3b8;
}
.empty-state i {
    font-size: 48px;
    margin-bottom: 15px;
    color: #cbd5e1;
}
</style>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h2 style="margin: 0;">Session Notes</h2>
            <p style="color: #64748b; margin: 5px 0 0;">Manage your confidential student session records.</p>
        </div>
        <?php if ($appt_id): ?>
            <a href="session-notes.php" class="btn-outline" style="text-decoration:none;"><i class="fas fa-arrow-left"></i> View All Notes</a>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="alert <?= $msg_type ?>"><i class="fas <?= $msg_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i> <?= $message ?></div>
    <?php endif; ?>

    <div class="notes-layout">
        <!-- LEFT: Notes History -->
        <div>
            <form class="search-box" method="GET">
                <select name="student_id">
                    <option value="">All Students</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= $s['user_id'] ?>" <?= $student_filter == $s['user_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="search" placeholder="Search notes..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Search</button>
                <?php if ($search || $student_filter): ?>
                    <a href="session-notes.php" class="btn-outline" style="padding: 10px 15px; text-decoration: none;"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>

            <?php if ($notes_history && $notes_history->num_rows > 0): ?>
                <?php while ($note = $notes_history->fetch_assoc()): ?>
                    <div class="note-card">
                        <div class="note-header">
                            <div>
                                <h4 class="note-student"><?= htmlspecialchars($note['full_name']) ?></h4>
                                <div class="note-meta">
                                    <span><i class="fas fa-calendar-day"></i> Session: <?= date('M d, Y', strtotime($note['appointment_date'])) ?></span>
                                    <span><i class="fas fa-video"></i> <?= ucfirst($note['session_type']) ?></span>
                                </div>
                            </div>
                            <div class="note-date" title="Note created at">
                                <i class="fas fa-clock"></i> <?= date('M d, Y h:i A', strtotime($note['created_at'])) ?>
                            </div>
                        </div>
                        <div class="note-content"><?= htmlspecialchars($note['note']) ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard"></i>
                    <h3>No Notes Found</h3>
                    <p>There are no session notes matching your current filters.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Add New Note / Appointment Selector -->
        <div class="notes-sidebar">
            <div class="new-note-card">
                <h3><i class="fas fa-pen-square" style="color: var(--primary-color);"></i> Record New Note</h3>
                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 20px;">Notes are strictly confidential and visible only to you.</p>
                
                <?php if ($appt): ?>
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #e2e8f0;">
                        <strong style="display:block; color: #1e293b; margin-bottom: 5px;">Student: <?= htmlspecialchars($appt['full_name']) ?></strong>
                        <span style="font-size: 0.85rem; color: #64748b;"><i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($appt['appointment_date'])) ?> @ <?= date('h:i A', strtotime($appt['appointment_time'])) ?></span>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
                        <input type="hidden" name="save_note" value="1">
                        <div class="form-group">
                            <label>Session Observations & Notes</label>
                            <textarea name="note" rows="8" placeholder="Enter detailed confidential session notes here..." required style="resize: vertical;"></textarea>
                        </div>
                        <button type="submit" class="btn-primary" style="width: 100%;"><i class="fas fa-save"></i> Save Note securely</button>
                    </form>
                <?php else: ?>
                    <div class="empty-state" style="padding: 20px 10px; background: #f8fafc; border: 1px dashed #cbd5e1;">
                        <i class="fas fa-mouse-pointer" style="font-size: 30px;"></i>
                        <h4 style="margin: 10px 0 5px;">Select an Appointment</h4>
                        <p style="font-size: 0.85rem; margin: 0;">To add a note, please select a specific appointment from your appointments list.</p>
                        <a href="appointments.php" class="btn" style="display: inline-block; margin-top: 15px; text-decoration: none;">Go to Appointments</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
