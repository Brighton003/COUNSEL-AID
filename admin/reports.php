<?php
// admin/reports.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

// 1. Appointment Status Distribution
$status_dist = $conn->query("SELECT status, COUNT(*) as count FROM appointments GROUP BY status");

// 2. Average Mood Score by Date (Last 30 days)
$mood_trend = $conn->query("SELECT DATE(created_at) as date, AVG(mood_score) as avg_score FROM mood_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY date ASC");

// 3. Most Common Issues (Simulated via Counsellor Specialization demand or random for now as we don't track 'issue' tag on appointment explicitly yet)
// Let's use Session Type preference
$type_pref = $conn->query("SELECT session_type, COUNT(*) as count FROM appointments GROUP BY session_type");
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>System Analytics & Reports</h2>
    
    <div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div class="card">
            <h3>Appointment Status</h3>
            <ul>
                <?php while($row = $status_dist->fetch_assoc()): ?>
                    <li><?php echo ucfirst($row['status']); ?>: <strong><?php echo $row['count']; ?></strong></li>
                <?php endwhile; ?>
            </ul>
        </div>

        <div class="card">
            <h3>Session Type Preference</h3>
            <ul>
                <?php while($row = $type_pref->fetch_assoc()): ?>
                    <li><?php echo ucfirst($row['session_type']); ?>: <strong><?php echo $row['count']; ?></strong></li>
                <?php endwhile; ?>
            </ul>
        </div>
        
        <div class="card" style="grid-column: span 2;">
            <h3>Average Student Mood (Last 30 Days)</h3>
            <table style="width:100%; text-align: left;">
                <tr>
                    <th>Date</th>
                    <th>Average Score (1-10)</th>
                </tr>
                <?php while($row = $mood_trend->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['date']; ?></td>
                    <td>
                        <div style="background:var(--secondary-color); width:<?php echo $row['avg_score'] * 10; ?>%; height:10px; border-radius:5px;"></div>
                        <?php echo round($row['avg_score'], 1); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
