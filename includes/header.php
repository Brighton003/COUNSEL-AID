<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counsel Aid - University Support</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- FontAwesome for icons (optional but good for UX) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1><a href="/index.php"><i class="fas fa-hands-helping"></i> Counsel Aid</a></h1>
            </div>
            <nav>
                <ul>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['role'] == 'student'): ?>
                            <li><a href="/student/index.php">Dashboard</a></li>
                            <li><a href="/student/resources.php">Resources</a></li>
                            <li><a href="/student/messages.php">Messages</a></li>
                        <?php elseif ($_SESSION['role'] == 'counsellor'): ?>
                            <li><a href="/counsellor/index.php">Dashboard</a></li>
                            <li><a href="/counsellor/appointments.php">Appointments</a></li>
                        <?php elseif ($_SESSION['role'] == 'admin'): ?>
                            <li><a href="/admin/index.php">Dashboard</a></li>
                            <li><a href="/admin/users.php">Users</a></li>
                        <?php endif; ?>
                        <li><a href="/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="/index.php">Home</a></li>
                        <li><a href="/login.php">Login</a></li>
                        <li><a href="/register.php">Student Register</a></li>
                        <li><a href="/counsellor/register.php">Counsellor Apply</a></li>
                    <?php endif; ?>
                    <li class="emergency-btn-li"><a href="/emergency.php" style="background:red; padding: 5px 10px; border-radius: 5px;">EMERGENCY</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <div class="container">
        <!-- Main Content Start -->
