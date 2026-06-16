<?php
// admin/manage-resources.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');
$user_id = $_SESSION['user_id'];
$message = '';
$messageType = 'success';

// Handle Quote Add
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_quote'])) {
    $quote = sanitize($conn, $_POST['quote']);
    $author = sanitize($conn, $_POST['author']);
    if (!empty($quote)) {
        $stmt = $conn->prepare("INSERT INTO quotes (quote_text, author, added_by) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("ssi", $quote, $author, $user_id);
            if ($stmt->execute()) {
                $message = "Quote added successfully.";
            } else {
                // Fallback without added_by column (in case migration hasn't been run)
                $conn->query("INSERT INTO quotes (quote_text, author) VALUES ('$quote', '$author')");
                $message = "Quote added successfully.";
            }
        } else {
            $conn->query("INSERT INTO quotes (quote_text, author) VALUES ('$quote', '$author')");
            $message = "Quote added successfully.";
        }
    }
}

// Handle Quote Delete
if (isset($_GET['delete_quote'])) {
    $id = (int)$_GET['delete_quote'];
    $conn->query("DELETE FROM quotes WHERE id = $id");
    $message = "Quote deleted.";
    $messageType = 'info';
}

// Handle Resource Add
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_resource'])) {
    $title = sanitize($conn, $_POST['title']);
    $type = sanitize($conn, $_POST['type']);
    $desc = sanitize($conn, $_POST['description']);
    $file_path = sanitize($conn, $_POST['file_path']);

    $stmt = $conn->prepare("INSERT INTO resources (title, type, description, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $title, $type, $desc, $file_path, $user_id);
    if ($stmt->execute()) {
        $message = "Resource uploaded successfully.";
    }
}

// Handle Resource Delete
if (isset($_GET['delete_res'])) {
    $id = (int)$_GET['delete_res'];
    $conn->query("DELETE FROM resources WHERE id = $id");
    $message = "Resource deleted.";
    $messageType = 'info';
}

// Handle Emergency Contact Add
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_emergency'])) {
    $name = sanitize($conn, $_POST['name']);
    $phone = sanitize($conn, $_POST['phone']);
    $description = sanitize($conn, $_POST['description']);

    $stmt = $conn->prepare("INSERT INTO emergency_contacts (name, phone, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $phone, $description);
    if ($stmt->execute()) {
        $message = "Emergency contact added.";
    }
}

// Handle Emergency Contact Delete
if (isset($_GET['delete_emergency'])) {
    $id = (int)$_GET['delete_emergency'];
    $conn->query("DELETE FROM emergency_contacts WHERE id = $id");
    $message = "Emergency contact deleted.";
    $messageType = 'info';
}

// Fetch data — try with join first, fall back if added_by doesn't exist yet
$quotes_result = $conn->query("SELECT q.*, u.email as added_by_email FROM quotes q LEFT JOIN users u ON q.added_by = u.id ORDER BY q.id DESC");
if (!$quotes_result) {
    // Fallback: added_by column may not exist yet
    $quotes_result = $conn->query("SELECT *, NULL as added_by_email FROM quotes ORDER BY id DESC");
}
$quotes_count = $quotes_result ? $quotes_result->num_rows : 0;
$resources = $conn->query("SELECT * FROM resources ORDER BY id DESC");
$emergency_contacts = $conn->query("SELECT * FROM emergency_contacts ORDER BY name ASC");
?>

<?php require_once 'includes/dashboard_header.php'; ?>

<style>
.content-tabs { display: flex; gap: 5px; margin-bottom: 25px; border-bottom: 2px solid #e2e8f0; }
.content-tab { padding: 10px 20px; background: none; border: none; cursor: pointer; font-size: 0.95rem; color: #64748b; border-bottom: 3px solid transparent; margin-bottom: -2px; transition: all 0.2s; font-weight: 500; }
.content-tab.active { color: var(--primary-color); border-bottom-color: var(--primary-color); }
.content-tab:hover { color: var(--primary-color); }
.tab-pane { display: none; }
.tab-pane.active { display: block; }
.quote-card { background: linear-gradient(135deg, #f0fdf4, #fff); border: 1px solid #d1fae5; border-radius: 10px; padding: 15px 18px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; transition: box-shadow 0.2s; }
.quote-card:hover { box-shadow: 0 4px 12px rgba(46,139,87,0.1); }
.quote-card .quote-body { flex: 1; }
.quote-card .quote-text-display { font-style: italic; color: #1e293b; font-size: 0.95rem; margin-bottom: 5px; line-height: 1.5; }
.quote-card .quote-meta { font-size: 0.8rem; color: #64748b; }
.quote-card .quote-meta strong { color: #2E8B57; }
.quote-delete-btn { background: none; border: none; color: #dc3545; cursor: pointer; font-size: 1rem; padding: 5px 8px; border-radius: 6px; transition: background 0.2s; flex-shrink: 0; text-decoration: none; }
.quote-delete-btn:hover { background: #fee2e2; }
.quotes-list-wrap { max-height: 480px; overflow-y: auto; padding-right: 5px; }
.quotes-list-wrap::-webkit-scrollbar { width: 4px; }
.quotes-list-wrap::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 4px; }
.badge-count { background: #2E8B57; color: white; border-radius: 20px; padding: 1px 9px; font-size: 0.78rem; font-weight: 600; margin-left: 6px; vertical-align: middle; }
.two-col-layout { display: grid; grid-template-columns: 360px 1fr; gap: 25px; align-items: start; }
@media (max-width: 900px) { .two-col-layout { grid-template-columns: 1fr; } }
</style>

<div class="container">
    <h2>Content Management</h2>

    <?php if ($message): ?>
        <div class="alert <?php echo $messageType === 'info' ? '' : ($messageType === 'error' ? 'error' : 'success'); ?>"
             style="<?php echo $messageType === 'info' ? 'background:#e0f2fe; color:#0369a1; border-color:#7dd3fc; border-left: 4px solid #0369a1;' : ''; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Tabs Navigation -->
    <div class="content-tabs">
        <button class="content-tab active" id="tab-btn-quotes" onclick="switchTab('quotes', this)">
            <i class="fas fa-quote-left"></i> Motivational Quotes
            <span class="badge-count"><?php echo $quotes_count; ?></span>
        </button>
        <button class="content-tab" id="tab-btn-resources" onclick="switchTab('resources', this)">
            <i class="fas fa-book-reader"></i> Resources
        </button>
        <button class="content-tab" id="tab-btn-emergency" onclick="switchTab('emergency', this)">
            <i class="fas fa-phone-alt"></i> Emergency Contacts
        </button>
    </div>

    <!-- ==================== QUOTES TAB ==================== -->
    <div class="tab-pane active" id="tab-quotes">
        <div class="two-col-layout">
            <!-- Add Quote Form -->
            <div class="card" style="position: sticky; top: 20px;">
                <h3><i class="fas fa-plus-circle" style="color: #2E8B57;"></i> Add New Quote</h3>
                <form method="POST">
                    <input type="hidden" name="add_quote" value="1">
                    <div class="form-group">
                        <label>Quote Text <span style="color: #dc3545;">*</span></label>
                        <textarea name="quote" rows="4" placeholder="Enter an inspiring or motivational quote..." required style="width: 100%; resize: vertical;"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Author</label>
                        <input type="text" name="author" placeholder="e.g. Nelson Mandela" style="width: 100%;">
                    </div>
                    <button type="submit" class="btn" style="width: 100%;"><i class="fas fa-paper-plane"></i> Save Quote</button>
                </form>
                <div style="margin-top: 15px; padding: 12px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; font-size: 0.82rem; color: #92400e;">
                    <i class="fas fa-lightbulb"></i> <strong>Note:</strong> Students see a <em>random</em> quote every time they open their dashboard. The more quotes you add, the more variety they experience!
                </div>
                <div style="margin-top: 10px; padding: 10px 12px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; font-size: 0.82rem; color: #0c4a6e;">
                    <i class="fas fa-info-circle"></i> Run <code>database/migrate_quotes.php</code> once to seed 20 default quotes and enable the "added by" tracking feature.
                </div>
            </div>

            <!-- Quotes List -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <h3 style="margin: 0; border: none; padding: 0;"><i class="fas fa-list-ul" style="color:#2E8B57;"></i> All Quotes in Database</h3>
                    <span style="color: #64748b; font-size: 0.88rem;"><?php echo $quotes_count; ?> quote<?php echo $quotes_count !== 1 ? 's' : ''; ?></span>
                </div>

                <?php if ($quotes_count === 0): ?>
                    <div style="text-align: center; padding: 50px 20px; color: #94a3b8;">
                        <i class="fas fa-quote-left" style="font-size: 48px; margin-bottom: 15px; display: block; opacity: 0.3;"></i>
                        <p>No quotes yet. Add your first one!</p>
                        <small>Or run <code>database/migrate_quotes.php</code> to seed 20 defaults.</small>
                    </div>
                <?php else: ?>
                    <div class="quotes-list-wrap">
                        <?php while($q = $quotes_result->fetch_assoc()): ?>
                            <div class="quote-card">
                                <div class="quote-body">
                                    <div class="quote-text-display">"<?php echo htmlspecialchars($q['quote_text']); ?>"</div>
                                    <div class="quote-meta">
                                        — <strong><?php echo htmlspecialchars($q['author'] ?: 'Unknown'); ?></strong>
                                        <?php if (!empty($q['added_by_email'])): ?>
                                            &nbsp;·&nbsp; <i class="fas fa-user" style="font-size:0.75rem;"></i> <?php echo htmlspecialchars($q['added_by_email']); ?>
                                        <?php endif; ?>
                                        &nbsp;·&nbsp; <?php echo date('M d, Y', strtotime($q['created_at'])); ?>
                                    </div>
                                </div>
                                <a href="?delete_quote=<?php echo $q['id']; ?>"
                                   class="quote-delete-btn"
                                   title="Delete this quote"
                                   onclick="return confirm('Delete this quote?\n\n<?php echo addslashes(htmlspecialchars_decode(substr($q['quote_text'], 0, 80))); ?>...');">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ==================== RESOURCES TAB ==================== -->
    <div class="tab-pane" id="tab-resources">
        <div class="two-col-layout">
            <div class="card" style="position: sticky; top: 20px;">
                <h3><i class="fas fa-upload" style="color: #2E8B57;"></i> Upload New Resource</h3>
                <form method="POST">
                    <input type="hidden" name="add_resource" value="1">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required style="width: 100%;">
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" required style="width: 100%;">
                            <option value="article">Article</option>
                            <option value="book">Book (PDF)</option>
                            <option value="audio">Audio</option>
                            <option value="video">Video</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>File URL / Path</label>
                        <input type="text" name="file_path" placeholder="e.g., https://example.com/resource.pdf" required style="width: 100%;">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3" style="width: 100%;"></textarea>
                    </div>
                    <button type="submit" class="btn" style="width: 100%;"><i class="fas fa-upload"></i> Upload Resource</button>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-archive" style="color: #2E8B57;"></i> All System Resources</h3>
                <div style="overflow-x: auto;">
                    <table style="width:100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align: left; border-bottom: 2px solid #eee;">
                                <th style="padding: 10px;">Title</th>
                                <th style="padding: 10px;">Type</th>
                                <th style="padding: 10px; text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $hasResources = false;
                            while($r = $resources->fetch_assoc()): 
                                $hasResources = true;
                            ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 10px;"><?php echo htmlspecialchars($r['title']); ?></td>
                                    <td style="padding: 10px;"><span class="task-status status-pending"><?php echo ucfirst($r['type']); ?></span></td>
                                    <td style="padding: 10px; text-align: right;">
                                        <a href="?delete_res=<?php echo $r['id']; ?>"
                                           onclick="return confirm('Delete resource: <?php echo addslashes($r['title']); ?>?');"
                                           style="color: #dc3545; text-decoration: none;">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php if (!$hasResources): ?>
                                <tr><td colspan="3" style="text-align:center; padding: 30px; color: #94a3b8;">No resources yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== EMERGENCY CONTACTS TAB ==================== -->
    <div class="tab-pane" id="tab-emergency">
        <div class="two-col-layout">
            <div class="card" style="position: sticky; top: 20px;">
                <h3><i class="fas fa-phone-alt" style="color: #dc3545;"></i> Add Emergency Contact</h3>
                <form method="POST">
                    <input type="hidden" name="add_emergency" value="1">
                    <div class="form-group">
                        <label>Name / Organization</label>
                        <input type="text" name="name" placeholder="e.g. Campus Police" required style="width: 100%;">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" placeholder="e.g. 0800-123-456" required style="width: 100%;">
                    </div>
                    <div class="form-group">
                        <label>Description (Optional)</label>
                        <input type="text" name="description" placeholder="e.g. 24/7 Helpline" style="width: 100%;">
                    </div>
                    <button type="submit" class="btn" style="width: 100%;"><i class="fas fa-plus"></i> Add Contact</button>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-first-aid" style="color: #dc3545;"></i> Emergency Contacts</h3>
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #eee;">
                            <th style="padding: 10px;">Name</th>
                            <th style="padding: 10px;">Phone</th>
                            <th style="padding: 10px;">Description</th>
                            <th style="padding: 10px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $hasContacts = false;
                        while($ec = $emergency_contacts->fetch_assoc()): 
                            $hasContacts = true;
                        ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 10px;"><strong><?php echo htmlspecialchars($ec['name']); ?></strong></td>
                                <td style="padding: 10px;"><?php echo htmlspecialchars($ec['phone']); ?></td>
                                <td style="padding: 10px; color: #64748b; font-size: 0.88rem;"><?php echo htmlspecialchars($ec['description'] ?? ''); ?></td>
                                <td style="text-align: right; padding: 10px;">
                                    <a href="?delete_emergency=<?php echo $ec['id']; ?>"
                                       onclick="return confirm('Delete contact: <?php echo addslashes($ec['name']); ?>?');"
                                       style="color: #dc3545; text-decoration: none;">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <?php if (!$hasContacts): ?>
                            <tr><td colspan="4" style="text-align:center; padding: 30px; color: #94a3b8;">No emergency contacts yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(tabId, btn) {
    document.querySelectorAll('.content-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-' + tabId).classList.add('active');
    // Update URL hash without page jump
    history.replaceState(null, '', '#' + tabId);
}

// Restore active tab on load from URL hash or after redirect
(function() {
    const hash = window.location.hash.replace('#', '');
    if (hash === 'resources') {
        document.getElementById('tab-btn-resources').click();
    } else if (hash === 'emergency') {
        document.getElementById('tab-btn-emergency').click();
    }
    // After form POST or GET action, stay on current section via hidden input tracking
})();
</script>

<?php require_once 'includes/dashboard_footer.php'; ?>
