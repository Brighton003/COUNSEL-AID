<?php
// register.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($conn, $_POST['full_name']);
    $email = sanitize($conn, $_POST['email']);
    $student_id = sanitize($conn, $_POST['student_id']);
    $phone = sanitize($conn, $_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email exists
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();

            try {
                // Insert into users
                $sql_user = "INSERT INTO users (email, password_hash, role) VALUES ('$email', '$password_hash', 'student')";
                if (!$conn->query($sql_user)) {
                    throw new Exception("Error checking user email");
                }
                $user_id = $conn->insert_id;

                // Insert into students
                $sql_student = "INSERT INTO students (user_id, full_name, student_id, phone) VALUES ($user_id, '$full_name', '$student_id', '$phone')";
                if (!$conn->query($sql_student)) {
                    throw new Exception("Error creating student profile");
                }

                $conn->commit();
                $success = "Registration successful! You can now <a href='login.php'>Login</a>.";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="auth-container" style="max-width: 500px;">
    <h2>Student Registration</h2>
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
            <label>Student ID</label>
            <input type="text" name="student_id" required>
        </div>
        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" required>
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
            <button type="submit" class="btn" style="width:100%;">Register</button>
        </div>
        <p>Allowed to help? <a href="counsellor/register.php">Apply as Counsellor</a></p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
