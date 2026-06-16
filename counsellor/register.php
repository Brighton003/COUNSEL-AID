<?php
// counsellor/register.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($conn, $_POST['full_name']);
    $email = sanitize($conn, $_POST['email']);
    $specialization = sanitize($conn, $_POST['specialization']);
    $bio = sanitize($conn, $_POST['bio']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();

            try {
                $sql_user = "INSERT INTO users (email, password_hash, role) VALUES ('$email', '$password_hash', 'counsellor')";
                $conn->query($sql_user);
                $user_id = $conn->insert_id;

                $sql_counsellor = "INSERT INTO counsellors (user_id, full_name, specialization, bio) VALUES ($user_id, '$full_name', '$specialization', '$bio')";
                $conn->query($sql_counsellor);

                $conn->commit();
                $success = "Application submitted! Please wait for admin approval.";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Application failed: " . $e->getMessage();
            }
        }
    }
}

// Adjust valid path for header since we are in a subdirectory
// NOTE: includes are in parent directory
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counsellor Application - Counsel Aid</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1><a href="/index.php">Counsel Aid</a></h1>
            </div>
            <nav>
                <ul>
                     <li><a href="/index.php">Home</a></li>
                     <li><a href="/login.php">Login</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <div class="container">

<div class="auth-container" style="max-width: 600px;">
    <h2>Counsellor Application</h2>
    <?php if ($error): ?>
        <div class="alert"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form action="" method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" required>
        </div>
        <div class="form-group">
            <label>Specialization (e.g., Anxiety, Career, Academic)</label>
            <input type="text" name="specialization" required>
        </div>
        <div class="form-group">
            <label>Professional Bio</label>
            <textarea name="bio" rows="4" required></textarea>
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required>
        </div>
        <div class="form-group">
            <button type="submit" class="btn" style="width:100%;">Submit Application</button>
        </div>
    </form>
</div>

    </div>
    <footer>
        <p>Counsel Aid &copy; <?php echo date('Y'); ?></p>
    </footer>
</body>
</html>
