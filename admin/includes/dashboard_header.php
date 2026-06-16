<?php
// admin/includes/dashboard_header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch latest user data for sidebar
$stmt = $conn->prepare("SELECT email, profile_pic FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();

$profile_pic = $current_user['profile_pic'] ? '../assets/uploads/profile_pics/' . $current_user['profile_pic'] : '../assets/images/default_user.png';
// Fallback if default image doesn't exist, use a placeholder
if (!file_exists(__DIR__ . '/../../assets/images/default_user.png') && empty($current_user['profile_pic'])) {
    $profile_pic = "https://ui-avatars.com/api/?name=Admin&background=random";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Counsel Aid</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-user-shield" style="color: #2E8B57; font-size: 24px;"></i> 
                <span style="color: white; font-weight: bold; margin-left: 10px;">Counsel Aid</span>
            </div>
            
            <div class="profile-section">
                <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Profile" class="profile-img">
                <h3 class="profile-name">Administrator</h3>
                <p class="profile-email"><?php echo htmlspecialchars($current_user['email']); ?></p>
            </div>

            <nav class="sidebar-nav">
                <ul>
                    <li><a href="index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="users.php" class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                    <li><a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>"><i class="fas fa-file-alt"></i> Analytical Reports</a></li>
                    <li><a href="logs.php" class="<?php echo $current_page == 'logs.php' ? 'active' : ''; ?>"><i class="fas fa-history"></i> System Logs</a></li>
                    <li><a href="manage-resources.php" class="<?php echo $current_page == 'manage-resources.php' ? 'active' : ''; ?>"><i class="fas fa-book-reader"></i> Manage Resources</a></li>
                    <li><a href="profile.php" class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>"><i class="fas fa-user-circle"></i> My Profile</a></li>
                    <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h2 class="page-title"><?php echo $current_page == 'index.php' ? 'Dashboard' : ucfirst(str_replace('-', ' ', str_replace('.php', '', $current_page))); ?></h2>
                <div class="top-actions">
                    <!-- Admin specific top actions -->
                    <div class="user-menu" style="margin-right: 20px;">
                        <div class="user-menu-trigger">
                            <span class="user-name">Administrator</span>
                             <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Profile" class="user-avatar-sm">
                             <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="user-dropdown">
                            <a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
                            <a href="../logout.php" class="text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>

                    <!-- Notification Bell -->
                    <div class="notification-wrapper">
                        <div class="notification-bell" id="notifBell">
                            <i class="fas fa-bell"></i>
                            <span class="notif-badge" id="notifBadge" style="display: none;">0</span>
                        </div>
                        <div class="notif-dropdown" id="notifDropdown">
                            <div class="notif-header">
                                <span>Notifications</span>
                                <a href="#" id="markAllRead" style="font-size: 0.8rem; color: var(--primary-color);">Mark all as read</a>
                            </div>
                            <div class="notif-list" id="notifList">
                                <div class="notif-empty">No new notifications</div>
                            </div>
                            <div class="notif-footer">
                                <a href="users.php">Manage Users</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
