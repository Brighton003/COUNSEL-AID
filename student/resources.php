<?php
// student/resources.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

// Handle Filtering
$type = isset($_GET['type']) ? sanitize($conn, $_GET['type']) : '';
$where = $type ? "WHERE type = '$type'" : "";

$query = "SELECT * FROM resources $where ORDER BY created_at DESC";
$resources = $conn->query($query);
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<div class="container">
    <h2>Self-Help Hub</h2>
    <div style="margin-bottom: 20px;">
        <a href="resources.php" class="btn">All</a>
        <a href="resources.php?type=book" class="btn" style="background:white;">Books</a>
        <a href="resources.php?type=audio" class="btn" style="background:white;">Audio</a>
        <a href="resources.php?type=video" class="btn" style="background:white;">Video</a>
        <a href="resources.php?type=article" class="btn" style="background:white;">Articles</a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
        <?php if ($resources && $resources->num_rows > 0): ?>
            <?php while($res = $resources->fetch_assoc()): ?>
                <div class="card">
                    <?php if ($res['type'] == 'video'): ?>
                        <div style="background:#000; height:150px; display:flex; align-items:center; justify-content:center; color:#fff;">[Video Player]</div>
                    <?php elseif ($res['type'] == 'audio'): ?>
                        <div style="background:#555; height:150px; display:flex; align-items:center; justify-content:center; color:#fff;">[Audio Player]</div>
                    <?php else: ?>
                        <div style="background:#ddd; height:150px; display:flex; align-items:center; justify-content:center; color:#555;">[Thumbnail]</div>
                    <?php endif; ?>
                    
                    <div style="padding: 10px;">
                        <h4><?php echo htmlspecialchars($res['title']); ?></h4>
                        <p style="font-size: 0.9em;"><?php echo htmlspecialchars($res['description']); ?></p>
                        <a href="<?php echo htmlspecialchars($res['file_path']); ?>" target="_blank" class="btn" style="display:block; text-align:center; margin-top:10px;">Access Resource</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No resources found for this category.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/dashboard_footer.php'; ?>
