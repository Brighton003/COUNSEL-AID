<?php
// counsellor/index.php
require_once 'includes/dashboard_header.php';
// Get current counsellor's user ID from session
$user_id = $_SESSION['user_id'] ?? null;

// Verify user is logged in
if (!$user_id) {
    header('Location: ../login.php');
    exit();
}
// Get current counsellor information from database
$counsellor_sql = "SELECT * FROM counsellors WHERE user_id = $user_id";
$counsellor_result = $conn->query($counsellor_sql);
$current_counsellor = $counsellor_result->fetch_assoc();

// Verify counsellor exists
if (!$current_counsellor) {
    header('Location: ../login.php');
    exit();
}


// Get pending appointments
$pending_sql = "SELECT a.*, s.full_name, s.student_id as sid, s.phone 
                FROM appointments a 
                JOIN students s ON a.student_id = s.user_id 
                WHERE a.counsellor_id = $user_id AND a.status = 'pending' 
                ORDER BY a.appointment_date ASC";
$pending_reqs = $conn->query($pending_sql);

// Get upcoming confirmed appointments
$upcoming_sql = "SELECT a.*, s.full_name 
                 FROM appointments a 
                 JOIN students s ON a.student_id = s.user_id 
                 WHERE a.counsellor_id = $user_id AND a.status = 'confirmed' AND a.appointment_date >= CURDATE()
                 ORDER BY a.appointment_date ASC LIMIT 5";
$upcoming = $conn->query($upcoming_sql);
?>

<div class="card" style="background: linear-gradient(135deg, #11998e, #38ef7d); color: white;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="margin: 0; color: white;">Welcome back, <?php echo htmlspecialchars($current_counsellor['full_name']); ?>!</h2>
            <p style="margin: 10px 0 0; opacity: 0.9;">Manage your schedule and connect with students.</p>
        </div>
        <i class="fas fa-user-md" style="font-size: 60px; opacity: 0.2;"></i>
    </div>
</div>

<div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
    <!-- Pending Requests -->
    <div class="card">
        <h3><i class="fas fa-clock" style="color: orange;"></i> Pending Requests</h3>
        <?php if ($pending_reqs->num_rows > 0): ?>
            <ul style="list-style: none; padding: 0;">
                <?php while($req = $pending_reqs->fetch_assoc()): ?>
                    <li style="padding: 10px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><?php echo htmlspecialchars($req['full_name']); ?></strong><br>
                            <small class="text-muted"><?php echo $req['appointment_date']; ?> @ <?php echo $req['appointment_time']; ?></small>
                        </div>
                        <div>
                             <a href="appointments.php?action=confirm&id=<?php echo $req['id']; ?>" class="btn-primary" style="background:var(--success); padding: 5px 10px; text-decoration: none; font-size: 0.8em; margin-right: 5px;">Confirm</a>
                             <a href="appointments.php?action=cancel&id=<?php echo $req['id']; ?>" class="btn-primary" style="background:var(--danger); padding: 5px 10px; text-decoration: none; font-size: 0.8em;">Decline</a>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; color: #94a3b8;">
                <i class="fas fa-check-circle" style="font-size: 40px; margin-bottom: 10px; display: block; color: #cbd5e1;"></i>
                No pending requests.
            </div>
        <?php endif; ?>
    </div>

    <!-- Upcoming Schedule -->
    <div class="card">
        <h3><i class="fas fa-calendar-alt" style="color: #4b6cb7;"></i> Upcoming Appointments</h3>
         <?php if ($upcoming->num_rows > 0): ?>
            <ul style="list-style: none; padding: 0;">
                <?php while($appt = $upcoming->fetch_assoc()): ?>
                    <li style="padding: 10px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between;">
                         <div>
                            <strong><?php echo htmlspecialchars($appt['full_name']); ?></strong><br>
                            <small><?php echo $appt['appointment_date']; ?> @ <?php echo $appt['appointment_time']; ?></small>
                        </div>
                        <div>
                            <a href="messages.php?student_id=<?php echo $appt['student_id']; ?>" style="color: var(--primary-color); margin-right: 10px;"><i class="fas fa-comment-alt"></i></a>
                            <a href="session-notes.php?appt_id=<?php echo $appt['id']; ?>" style="color: var(--secondary-color);"><i class="fas fa-clipboard"></i></a>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; color: #94a3b8;">
                <i class="fas fa-calendar-day" style="font-size: 40px; margin-bottom: 10px; display: block; color: #cbd5e1;"></i>
                No upcoming appointments.
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr; gap: 20px; margin-top:20px;">
    <!-- Quick Actions -->
    <div class="card">
        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
         <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <a href="schedule.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #e0f7fa; color: #006064; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-clock" style="font-size: 24px; margin-bottom: 10px;"></i>
                 Manage Availability
             </a>
             <a href="manage-resources.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #e8f5e9; color: #2e7d32; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-file-upload" style="font-size: 24px; margin-bottom: 10px;"></i>
                 Upload Resource
             </a>
             <a href="assign-task.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #fff3e0; color: #e65100; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-tasks" style="font-size: 24px; margin-bottom: 10px;"></i>
                 Assign Task
             </a>
             <a href="profile.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #f3e5f5; color: #7b1fa2; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-user-circle" style="font-size: 24px; margin-bottom: 10px;"></i>
                 My Profile
             </a>
        </div>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
