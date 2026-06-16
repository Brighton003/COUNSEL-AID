<?php
// login.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            // Check for counsellor approval
            if ($user['role'] == 'counsellor') {
                $c_sql = "SELECT is_approved FROM counsellors WHERE user_id = " . $user['id'];
                $c_result = $conn->query($c_sql);
                $counsellor = $c_result->fetch_assoc();
                if (!$counsellor['is_approved']) {
                    $error = "Your account is pending administrator approval.";
                    goto end;
                }
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            // Role-based redirect
            if ($user['role'] == 'student') {
                redirect('student/index.php');
            } elseif ($user['role'] == 'counsellor') {
                redirect('counsellor/index.php');
            } elseif ($user['role'] == 'admin') {
                redirect('admin/index.php');
            }
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "No user found with that email.";
    }
    end:
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <h2>Login</h2>
    <?php if ($error): ?>
        <div class="alert"><?php echo $error; ?></div>
    <?php endif; ?>
    <form action="" method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <button type="submit" class="btn" style="width:100%;">Login</button>
        </div>
        <p>Don't have an account? <a href="register.php">Register as Student</a> or <a href="counsellor/register.php">Apply as Counsellor</a>.</p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
