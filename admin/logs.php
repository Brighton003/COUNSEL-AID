<?php
// admin/logs.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

// Simulate logs since we aren't writing them to the DB yet
$dummy_logs = [
    ['time' => date('Y-m-d H:i:s'), 'level' => 'INFO', 'message' => 'Admin accessed Logs page'],
    ['time' => date('Y-m-d H:i:s', strtotime('-5 minutes')), 'level' => 'INFO', 'message' => 'Student ID 1 logged in'],
    ['time' => date('Y-m-d H:i:s', strtotime('-15 minutes')), 'level' => 'WARNING', 'message' => 'Failed login attempt for email: unknown@test.com'],
    ['time' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'level' => 'INFO', 'message' => 'Counsellor updated availability'],
    ['time' => date('Y-m-d H:i:s', strtotime('-2 hours')), 'level' => 'ERROR', 'message' => 'Database connection timeout (Recovered)'],
];

?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>System Logs</h2>
    <div class="card">
        <table style="width:100%; border-collapse: collapse;">
            <thead>
                <tr style="background:#ddd;">
                    <th style="padding:10px;">Timestamp</th>
                    <th style="padding:10px;">Level</th>
                    <th style="padding:10px;">Message</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($dummy_logs as $log): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding:10px; color:#555;"><?php echo $log['time']; ?></td>
                    <td style="padding:10px;">
                        <span style="font-weight:bold; color: <?php echo ($log['level']=='ERROR'?'red':($log['level']=='WARNING'?'orange':'green')); ?>">
                            <?php echo $log['level']; ?>
                        </span>
                    </td>
                    <td style="padding:10px;"><?php echo $log['message']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
