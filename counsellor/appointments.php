<?php
// counsellor/appointments.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('counsellor');
$user_id = $_SESSION['user_id'];
$message = '';

// Handle Actions (Confirm/Cancel)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $appt_id = (int)$_GET['id'];
    $status = ($_GET['action'] == 'confirm') ? 'confirmed' : 'cancelled';
    
    // Verify ownership
    $check_sql = "SELECT id FROM appointments WHERE id = $appt_id AND counsellor_id = $user_id";
    if ($conn->query($check_sql)->num_rows > 0) {
        $conn->query("UPDATE appointments SET status = '$status' WHERE id = $appt_id");
        $message = "Appointment updated to $status.";
    }
}

// Fetch All Appointments
$sql = "SELECT a.*, s.full_name, s.student_id as sid 
        FROM appointments a 
        JOIN students s ON a.student_id = s.user_id 
        WHERE a.counsellor_id = $user_id 
        ORDER BY a.appointment_date DESC";
$appointments = $conn->query($sql);
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>Manage Appointments</h2>
    <?php if ($message) echo "<div class='alert success'>$message</div>"; ?>

    <table style="width:100%; border-collapse: collapse; background: #fff;">
        <thead>
            <tr style="background: var(--primary-color); color: #fff;">
                <th style="padding:10px;">Date & Time</th>
                <th style="padding:10px;">Student</th>
                <th style="padding:10px;">Type</th>
                <th style="padding:10px;">Status</th>
                <th style="padding:10px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $appointments->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding:10px;"><?php echo $row['appointment_date']; ?> <?php echo $row['appointment_time']; ?></td>
                    <td style="padding:10px;"><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td style="padding:10px;"><?php echo ucfirst($row['session_type']); ?></td>
                    <td style="padding:10px;">
                        <span style="
                            padding: 5px 10px; border-radius: 4px; color: #fff;
                            background-color: <?php 
                                echo ($row['status'] == 'confirmed') ? 'green' : 
                                    (($row['status'] == 'pending') ? 'orange' : 'gray'); 
                            ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </td>
                    <td style="padding:10px;">
                        <?php if ($row['status'] == 'pending'): ?>
                            <a href="?action=confirm&id=<?php echo $row['id']; ?>" style="color:green;">Approve</a> | 
                            <a href="?action=cancel&id=<?php echo $row['id']; ?>" style="color:red;">Decline</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
