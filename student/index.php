<?php
// student/index.php
require_once 'includes/dashboard_header.php';

$student = getCurrentUser($conn);
$quote = get_random_quote($conn);

// Handle Mood Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_mood'])) {
    $mood_score = (int)$_POST['mood_score'];
    $note = sanitize($conn, $_POST['note']);
    $stmt = $conn->prepare("INSERT INTO mood_logs (student_id, mood_score, note) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $mood_score, $note);
    $stmt->execute();
    $message = "Mood logged successfully.";
    $messageType = "success";
}

// Fetch Upcoming Appointments
$query = "SELECT a.*, c.full_name as counsellor_name 
          FROM appointments a 
          JOIN counsellors c ON a.counsellor_id = c.user_id 
          WHERE a.student_id = $user_id AND a.appointment_date >= CURDATE() 
          ORDER BY a.appointment_date ASC LIMIT 5";
$appointments_result = $conn->query($query);
?>

<style>
@keyframes quoteFadeIn {
    from { opacity: 0; transform: translateY(6px); }
    to   { opacity: 1; transform: translateY(0); }
}
.quote-area { animation: quoteFadeIn 0.5s ease; }
.quote-refresh-btn {
    background: rgba(255,255,255,0.2);
    border: 1px solid rgba(255,255,255,0.4);
    color: white;
    padding: 6px 14px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.82rem;
    margin-top: 12px;
    transition: background 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}
.quote-refresh-btn:hover { background: rgba(255,255,255,0.35); }
.quote-refresh-btn .spin { display: inline-block; }
.quote-refresh-btn.loading .spin { animation: spin 0.8s linear infinite; }
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>

<div class="card" style="background: linear-gradient(135deg, #1a6b42, #1a8f80); color: white; position: relative; overflow: hidden;">
    <!-- Decorative background shapes -->
    <div style="position:absolute; top:-30px; right:-30px; width:160px; height:160px; border-radius:50%; background:rgba(255,255,255,0.05);"></div>
    <div style="position:absolute; bottom:-50px; right:60px; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.04);"></div>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; position: relative; z-index:1;">
        <div style="flex: 1;">
            <h2 style="margin: 0 0 12px; color: white; font-size: 1.5rem;">Welcome back, <?php echo htmlspecialchars($current_student['full_name']); ?>! 👋</h2>
            <div class="quote-area" id="quoteArea">
                <i class="fas fa-quote-left" style="font-size: 1.2rem; opacity: 0.5; margin-bottom: 4px; display:block;"></i>
                <p id="quoteText" style="margin: 0 0 6px; opacity: 0.95; font-size: 1.05rem; font-style: italic; line-height: 1.6; max-width: 650px;"><?php echo htmlspecialchars($quote['quote_text']); ?></p>
                <small id="quoteAuthor" style="opacity: 0.8; font-weight: 500;">— <?php echo htmlspecialchars($quote['author'] ?: 'Unknown'); ?></small>
            </div>
            <button class="quote-refresh-btn" id="refreshQuoteBtn" onclick="refreshQuote()" title="Get another quote">
                <span class="spin" id="refreshIcon"><i class="fas fa-sync-alt"></i></span> New Quote
            </button>
        </div>
        <i class="fas fa-seedling" style="font-size: 70px; opacity: 0.12; margin-left: 20px; flex-shrink: 0;"></i>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
    <!-- Mood Tracker -->
    <div class="card">
        <h3><i class="fas fa-smile" style="color: #eda51d;"></i> How are you feeling?</h3>
        <?php if (isset($message)) echo "<div class='alert $messageType'>$message</div>"; ?>
        <form method="POST">
            <input type="hidden" name="log_mood" value="1">
            <div class="form-group mood-tracker-container">
                <label>How are you feeling today?</label>
                <div class="mood-emojis">
                    <span class="mood-emoji" data-mood="0">😭</span>
                    <span class="mood-emoji" data-mood="2">😡</span>
                    <span class="mood-emoji" data-mood="4">😟</span>
                    <span class="mood-emoji" data-mood="6">😐</span>
                    <span class="mood-emoji" data-mood="8">😊</span>
                    <span class="mood-emoji" data-mood="10">🤩</span>
                </div>
                <div class="mood-slider-wrapper">
                    <input type="range" name="mood_score" id="mood_score" min="0" max="10" step="1" value="5" list="mood-intervals" class="custom-mood-slider">
                    <datalist id="mood-intervals" class="mood-datalist">
                        <option value="0">0</option>
                        <option value="2">2</option>
                        <option value="4">4</option>
                        <option value="6">6</option>
                        <option value="8">8</option>
                        <option value="10">10</option>
                    </datalist>
                </div>
                <div class="mood-scale-labels">
                    <span>0</span>
                    <span>2</span>
                    <span>4</span>
                    <span>6</span>
                    <span>8</span>
                    <span>10</span>
                </div>
            </div>
            <div class="form-group">
                <label>Note (Optional)</label>
                <textarea name="note" placeholder="What's on your mind?" rows="3" style="width: 100%;"></textarea>
            </div>
            <button type="submit" class="btn-primary" style="width: 100%;">Log Mood</button>
        </form>
    </div>

    <!-- Upcoming Appointments -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
            <h3 style="margin: 0; border: none; padding: 0;">Upcoming Appointments</h3>
            <a href="book-appointment.php" style="color: var(--primary-color); font-size: 0.9em; text-decoration: none;">View All</a>
        </div>
        
        <?php if ($appointments_result->num_rows > 0): ?>
            <ul style="list-style: none; padding: 0;">
                <?php while($appt = $appointments_result->fetch_assoc()): ?>
                    <li style="padding: 10px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center;">
                        <div style="background: #e0f2f1; color: #00695c; padding: 5px 10px; border-radius: 5px; margin-right: 15px; text-align: center; min-width: 50px;">
                            <strong><?php echo date('d', strtotime($appt['appointment_date'])); ?></strong><br>
                            <small><?php echo date('M', strtotime($appt['appointment_date'])); ?></small>
                        </div>
                        <div>
                            <strong><?php echo date('h:i A', strtotime($appt['appointment_time'])); ?></strong><br>
                            <small>with <?php echo htmlspecialchars($appt['counsellor_name']); ?></small>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; color: #94a3b8;">
                <i class="fas fa-calendar-check" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                No upcoming appointments.
            </div>
        <?php endif; ?>
        <a href="book-appointment.php" class="btn-primary" style="display: block; text-align: center; margin-top: 15px; text-decoration: none;">Book New Session</a>
    </div>

    <!-- Quick Links -->
    <div class="card">
        <h3>Quick Access</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <a href="messages.php" style="display: block; padding: 20px; background: #e0f7fa; color: #006064; text-decoration: none; border-radius: 8px; text-align: center;">
                <i class="fas fa-comments" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                Messages
            </a>
            <a href="journal.php" style="display: block; padding: 20px; background: #f3e5f5; color: #7b1fa2; text-decoration: none; border-radius: 8px; text-align: center;">
                <i class="fas fa-book-open" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                Journal
            </a>
            <a href="tasks.php" style="display: block; padding: 20px; background: #fff3e0; color: #e65100; text-decoration: none; border-radius: 8px; text-align: center;">
                <i class="fas fa-check-square" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                Tasks
            </a>
            <a href="resources.php" style="display: block; padding: 20px; background: #e8f5e9; color: #2e7d32; text-decoration: none; border-radius: 8px; text-align: center;">
                <i class="fas fa-book-reader" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                Resources
            </a>
        </div>
    </div>
    <!-- Panic Button Section -->
    <div class="card" style="border: 2px solid #fee2e2; background: #fffcfc;">
        <div style="text-align: center; padding: 10px;">
            <i class="fas fa-exclamation-circle" style="font-size: 40px; color: #dc3545; margin-bottom: 15px;"></i>
            <h3 style="margin: 0 0 10px 0; color: #dc3545;">Emergency Assistance</h3>
            <p style="color: #64748b; margin-bottom: 20px;">If you are in immediate danger or need urgent help, press the button below.</p>
            <a href="../emergency.php" class="panic-btn-dashboard" style="display: inline-block; background: #dc3545; color: white; padding: 15px 40px; border-radius: 50px; text-decoration: none; font-weight: 800; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); transition: all 0.3s;">
                <i class="fas fa-bullhorn"></i> TRIGGER EMERGENCY
            </a>
        </div>
    </div>
</div>


<script>
    // Mood Tracker Interactivity
    const slider = document.getElementById('mood_score');
    const emojis = document.querySelectorAll('.mood-emoji');

    function updateMoodUI(value) {
        emojis.forEach(emoji => {
            const moodVal = parseInt(emoji.getAttribute('data-mood'));
            // Activate emoji if it's the closest to the current value
            if (Math.abs(moodVal - value) <= 1) {
                emoji.classList.add('active');
            } else {
                emoji.classList.remove('active');
            }
        });
    }

    slider.addEventListener('input', (e) => {
        updateMoodUI(e.target.value);
    });

    // Initial state
    updateMoodUI(slider.value);

    // ===== Quote Refresh via AJAX =====
    function refreshQuote() {
        const btn = document.getElementById('refreshQuoteBtn');
        const icon = document.getElementById('refreshIcon');
        const quoteArea = document.getElementById('quoteArea');
        btn.classList.add('loading');
        btn.disabled = true;

        fetch('../api/get_quote.php')
            .then(r => r.json())
            .then(data => {
                if (data.quote_text) {
                    // Fade out
                    quoteArea.style.opacity = '0';
                    quoteArea.style.transform = 'translateY(-6px)';
                    quoteArea.style.transition = 'opacity 0.25s, transform 0.25s';
                    setTimeout(() => {
                        document.getElementById('quoteText').textContent = data.quote_text;
                        document.getElementById('quoteAuthor').textContent = '— ' + (data.author || 'Unknown');
                        // Fade in
                        quoteArea.style.opacity = '1';
                        quoteArea.style.transform = 'translateY(0)';
                    }, 260);
                }
            })
            .catch(() => {})
            .finally(() => {
                setTimeout(() => {
                    btn.classList.remove('loading');
                    btn.disabled = false;
                }, 600);
            });
    }
</script>

<?php require_once 'includes/dashboard_footer.php'; ?>
