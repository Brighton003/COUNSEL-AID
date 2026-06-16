<?php
// admin/users.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');
$message = '';

if (isset($_GET['approve'])) {
    $uid = (int)$_GET['approve'];
    $conn->query("UPDATE counsellors SET is_approved = 1 WHERE user_id = $uid");
    $message = "Counsellor approved.";
}

if (isset($_GET['suspend'])) {
    $uid = (int)$_GET['suspend'];
    $conn->query("UPDATE counsellors SET is_approved = 0 WHERE user_id = $uid");
    $message = "Counsellor suspended.";
}

if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    // Delete from users table (cascades to others)
    $conn->query("DELETE FROM users WHERE id = $uid");
    $message = "User deleted.";
}

// Fetch Counsellors
$counsellors = $conn->query("SELECT u.email, c.* FROM counsellors c JOIN users u ON c.user_id = u.id");

// Fetch Students
$students = $conn->query("SELECT u.email, s.* FROM students s JOIN users u ON s.user_id = u.id LIMIT 50");
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>User Management</h2>
    <?php if ($message) echo "<div class='alert success'>$message</div>"; ?>

    <h3>Counsellors</h3>
    <table style="width:100%; border-collapse: collapse; background: #fff; margin-bottom: 30px;">
        <thead>
            <tr style="background: #eee;">
                <th style="padding:10px;">Name</th>
                <th style="padding:10px;">Email</th>
                <th style="padding:10px;">Status</th>
                <th style="padding:10px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($c = $counsellors->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding:10px;"><?php echo htmlspecialchars($c['full_name']); ?></td>
                    <td style="padding:10px;"><?php echo $c['email']; ?></td>
                    <td style="padding:10px;">
                        <?php echo $c['is_approved'] ? '<span style="color:green">Active</span>' : '<span style="color:red">Pending</span>'; ?>
                    </td>
                    <td style="padding:10px;">
                        <?php if (!$c['is_approved']): ?>
                            <a href="?approve=<?php echo $c['user_id']; ?>" class="btn" style="background:green; font-size:0.8em;">Approve</a>
                        <?php else: ?>
                            <a href="?suspend=<?php echo $c['user_id']; ?>" class="btn" style="background:orange; font-size:0.8em;">Suspend</a>
                        <?php endif; ?>
                        <a href="?delete=<?php echo $c['user_id']; ?>" class="btn" style="background:red; font-size:0.8em;" onclick="return confirm('Are you sure?');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <h3>Students (Recent 50)</h3>
    <table style="width:100%; border-collapse: collapse; background: #fff;">
        <thead>
            <tr style="background: #eee;">
                <th style="padding:10px;">Name</th>
                <th style="padding:10px;">Student ID</th>
                <th style="padding:10px;">Email</th>
                <th style="padding:10px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($s = $students->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding:10px;"><?php echo htmlspecialchars($s['full_name']); ?></td>
                    <td style="padding:10px;"><?php echo htmlspecialchars($s['student_id']); ?></td>
                    <td style="padding:10px;"><?php echo $s['email']; ?></td>
                    <td style="padding:10px;">
                        <a href="?delete=<?php echo $s['user_id']; ?>" style="color:red;" onclick="return confirm('Delete student?');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
