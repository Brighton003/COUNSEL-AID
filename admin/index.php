<?php
// admin/index.php
require_once 'includes/dashboard_header.php';

// Statistics
$total_students = $conn->query("SELECT COUNT(*) as c FROM students")->fetch_assoc()['c'];
$total_counsellors = $conn->query("SELECT COUNT(*) as c FROM counsellors")->fetch_assoc()['c'];
$pending_approvals = $conn->query("SELECT COUNT(*) as c FROM counsellors WHERE is_approved = 0")->fetch_assoc()['c'];
$total_appointments = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'];
$total_messages = $conn->query("SELECT COUNT(*) as c FROM messages")->fetch_assoc()['c'];
?>

<div class="card" style="background: linear-gradient(135deg, #4b6cb7, #182848); color: white;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="margin: 0; color: white;">Admin Dashboard</h2>
            <p style="margin: 10px 0 0; opacity: 0.9;">Overview of system performance and activity.</p>
        </div>
        <i class="fas fa-tachometer-alt" style="font-size: 60px; opacity: 0.2;"></i>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-top: 20px;">
    <!-- Students Stats -->
    <div class="card" style="text-align: center;">
        <i class="fas fa-user-graduate" style="font-size: 30px; color: var(--primary-color); margin-bottom: 10px;"></i>
        <h1 style="color:var(--primary-color); margin: 0;"><?php echo $total_students; ?></h1>
        <p style="color: #666;">Students</p>
    </div>

    <!-- Counsellors Stats -->
    <div class="card" style="text-align: center;">
        <i class="fas fa-user-md" style="font-size: 30px; color: var(--secondary-color); margin-bottom: 10px;"></i>
        <h1 style="color:var(--secondary-color); margin: 0;"><?php echo $total_counsellors; ?></h1>
        <p style="color: #666;">Counsellors</p>
    </div>

    <!-- Pending Approvals -->
    <div class="card" style="text-align: center;">
        <i class="fas fa-user-clock" style="font-size: 30px; color: orange; margin-bottom: 10px;"></i>
        <h1 style="color:orange; margin: 0;"><?php echo $pending_approvals; ?></h1>
        <p style="color: #666;">Pending Approvals</p>
        <?php if ($pending_approvals > 0): ?>
            <a href="users.php?tab=counsellors" class="btn-primary" style="font-size:0.8em; margin-top: 10px; display: inline-block;">Review</a>
        <?php endif; ?>
    </div>

    <!-- Total Appointments -->
    <div class="card" style="text-align: center;">
        <i class="fas fa-calendar-check" style="font-size: 30px; color: #555; margin-bottom: 10px;"></i>
        <h1 style="color:#555; margin: 0;"><?php echo $total_appointments; ?></h1>
        <p style="color: #666;">Total Appointments</p>
    </div>
</div>

<div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr; gap: 20px; margin-top:20px;">
     <div class="card">
         <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
         <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
             <a href="users.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #e0f7fa; color: #006064; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-users-cog" style="font-size: 24px; margin-bottom: 10px;"></i>
                 Manage Users
             </a>
             <a href="reports.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #e8f5e9; color: #2e7d32; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-chart-bar" style="font-size: 24px; margin-bottom: 10px;"></i>
                 Reports
             </a>
             <a href="logs.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #fff3e0; color: #e65100; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-list-alt" style="font-size: 24px; margin-bottom: 10px;"></i>
                 System Logs
             </a>
             <a href="profile.php" style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: #f3e5f5; color: #7b1fa2; text-decoration: none; border-radius: 8px; text-align: center;">
                 <i class="fas fa-user-circle" style="font-size: 24px; margin-bottom: 10px;"></i>
                 My Profile
             </a>
         </div>
     </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
