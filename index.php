<?php
// index.php
require_once 'includes/config.php';
session_start();
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'student') redirect('student/index.php');
    if ($_SESSION['role'] == 'counsellor') redirect('counsellor/index.php');
    if ($_SESSION['role'] == 'admin') redirect('admin/index.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counsel Aid - Welcome</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .hero {
            background-color: var(--primary-color);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }
        .hero h1 { font-size: 3em; margin-bottom: 10px; }
        .hero p { font-size: 1.2em; margin-bottom: 30px; }
        .features {
            display: flex;
            justify-content: space-around;
            margin-top: 50px;
            flex-wrap: wrap;
        }
        .feature-box {
            width: 30%;
            text-align: center;
            padding: 20px;
            box-shadow: 0 0 10px rgba(115, 207, 10, 0.1);
            background: white;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <div id="branding">
                <h1>Counsel Aid</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Student Register</a></li>
                    <li><a href="counsellor/register.php">Counsellor Apply</a></li>
                    <li class="emergency-btn-li"><a href="emergency.php" style="background:red; padding: 5px 10px; border-radius: 5px;">EMERGENCY</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="hero">
        <div class="container">
            <h1>You Are Not Alone</h1>
            <p>Professional university counselling services, self-help tools, and mental health support at your fingertips.</p>
            <a href="register.php" class="btn" style="background: white; color: var(--primary-color); font-weight: bold;">Get Started</a>
        </div>
    </div>

    <div class="container">
        <div class="features">
            <div class="feature-box">
                <h3>Book Appointments</h3>
                <p>Schedule confidential sessions with approved university counsellors, either in-person or online.</p>
            </div>
            <div class="feature-box">
                <h3>Private Chat</h3>
                <p>Securely message your counsellor anytime you need guidance or support.</p>
            </div>
            <div class="feature-box">
                <h3>Self-Help Hub</h3>
                <p>Access authorized books, audio, and videos to help manage stress and anxiety.</p>
            </div>
        </div>
    </div>

    <footer>
        <p>Counsel Aid by Brighton &copy; <?php echo date('Y'); ?></p>
        <p>If you are in immediate danger, please call campus security.</p>
    </footer>

</body>
</html>
