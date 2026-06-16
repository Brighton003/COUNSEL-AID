<?php
// emergency.php
require_once 'includes/config.php';
session_start();
require_once 'includes/functions.php';

// Simulate Panic Button Action
if (isset($_POST['panic'])) {
    // In a real app, this would send SMS/Email alerts
    $alert_msg = "EMERGENCY ALERT SENT! Help is on the way. Please stay on the line or find a safe place.";
    
    // Log incident
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $user_id_val = $user_id ? $user_id : 'NULL';
    $conn->query("INSERT INTO emergency_alerts (user_id, status) VALUES ($user_id_val, 'new')");

    // NEW: Get sender name
    $sender_name = "Anonymous Student";
    if ($user_id) {
        $name_res = $conn->query("SELECT full_name FROM students WHERE user_id = $user_id");
        if ($name_res && $name_res->num_rows > 0) {
            $sender_name = $name_res->fetch_assoc()['full_name'];
        }
    }

    // Create notifications for all admins and counsellors
    $staff_query = "SELECT id, role FROM users WHERE role IN ('admin', 'counsellor')";
    $staff_res = $conn->query($staff_query);
    while ($staff = $staff_res->fetch_assoc()) {
        $content = "EMERGENCY: Immediate Attention Required from $sender_name";
        $stmt = $conn->prepare("INSERT INTO notifications (sender_id, receiver_id, role, type, content) VALUES (?, ?, ?, 'emergency', ?)");
        $stmt->bind_param("iiss", $user_id, $staff['id'], $staff['role'], $content);
        $stmt->execute();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMERGENCY - Counsel Aid</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { background-color: #ffebee; }
        .emergency-container {
            max-width: 600px;
            margin: 50px auto;
            text-align: center;
            padding: 40px;
            background: white;
            border: 5px solid red;
            border-radius: 10px;
        }
        .panic-btn {
            background: red;
            color: white;
            font-size: 2em;
            padding: 20px 40px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 0 20px rgba(255,0,0,0.5);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>

    <div class="emergency-container">
        <h1 style="color:red;">EMERGENCY HELPLINE</h1>
        <p>If you or someone else is in immediate danger, please call national emergency services immediately.</p>
        
        <?php if (isset($alert_msg)): ?>
            <div class="alert" style="background:red; color:white; font-size:1.2em;"><?php echo $alert_msg; ?></div>
        <?php else: ?>
            <form method="POST">
                <button type="submit" name="panic" class="panic-btn">PANIC BUTTON<br><small>Click to Alert Campus Security</small></button>
            </form>
        <?php endif; ?>

        <div style="margin-top: 40px; text-align: left;">
            <h3>Important Contacts</h3>
            <ul>
                <?php 
                $contacts = $conn->query("SELECT * FROM emergency_contacts ORDER BY name ASC");
                if ($contacts && $contacts->num_rows > 0): 
                    while($row = $contacts->fetch_assoc()): 
                ?>
                    <li style="margin-bottom: 10px;">
                        <strong><?php echo htmlspecialchars($row['name']); ?>:</strong> 
                        <span style="color: red; font-weight: bold;"><?php echo htmlspecialchars($row['phone']); ?></span>
                        <?php if($row['description']): ?>
                            <br><small style="color: #666;"><?php echo htmlspecialchars($row['description']); ?></small>
                        <?php endif; ?>
                    </li>
                <?php endwhile; else: ?>
                    <li><strong>National Police:</strong> 999 / 112</li>
                    <li><strong>Campus Security:</strong> 0800-000-000</li>
                    <li><strong>University Clinic:</strong> 0800-273-637</li>
                <?php endif; ?>
            </ul>
        </div>
        
        <br>
        <a href="index.php" class="btn">Return to Home</a>
    </div>

</body>
</html>
