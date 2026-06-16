<?php
// student/book-appointment.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/schedule_functions.php';

requireRole('student');
$student_id = $_SESSION['user_id'];
$error = ''; $success = '';

// ── Handle booking submission ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book'])) {
    $counsellor_id = (int)$_POST['counsellor_id'];
    $date          = trim($_POST['date'] ?? '');
    $time          = trim($_POST['slot_time'] ?? '');
    $type          = in_array($_POST['type'], ['physical','online']) ? $_POST['type'] : 'physical';
    $notes         = sanitize($conn, $_POST['notes'] ?? '');

    if (!$counsellor_id || !$date || !$time) {
        $error = 'Please select a counsellor, date and time slot.';
    } elseif ($date < date('Y-m-d')) {
        $error = 'Cannot book a past date.';
    } else {
        // Server-side double-booking guard
        if (is_slot_booked($conn, $counsellor_id, $date, $time)) {
            $error = '⚠️ This slot was just taken. Please pick another.';
        } else {
            // Verify slot is actually in the counsellor's schedule for that day
            $valid_slots = get_slots_for_date($conn, $counsellor_id, $date);
            $slot_times  = array_column(array_filter($valid_slots, fn($s)=>$s['status']==='available'), 'start');

            if (!in_array($time, $slot_times)) {
                $error = '⚠️ Selected slot is no longer available.';
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO appointments (student_id, counsellor_id, appointment_date, appointment_time, session_type)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("iisss", $student_id, $counsellor_id, $date, $time, $type);
                if ($stmt->execute()) {
                    $appt_id = $conn->insert_id;
                    // Notify counsellor
                    $notif_stmt = $conn->prepare(
                        "INSERT INTO notifications (user_id, title, message, type)
                         VALUES (?, 'New Appointment Request', ?, 'appointment')"
                    );
                    if ($notif_stmt) {
                        $msg = "A student requested an appointment on $date at $time.";
                        $notif_stmt->bind_param("is", $counsellor_id, $msg);
                        $notif_stmt->execute();
                    }
                    $success = "✅ Appointment requested for $date at " . date('h:i A', strtotime($time)) . ". Awaiting counsellor confirmation.";
                    $counsellor_id = 0; // Reset form
                } else {
                    $error = 'Booking failed. Please try again.';
                }
            }
        }
    }
}

// ── Fetch approved counsellors with schedule info ─────────────────
$counsellors_raw = $conn->query(
    "SELECT c.user_id, c.full_name, c.specialization, c.bio,
            u.profile_pic,
            (SELECT COUNT(*) FROM counsellor_schedule cs WHERE cs.counsellor_id = c.user_id AND cs.is_available = 1) as schedule_days
     FROM counsellors c
     JOIN users u ON c.user_id = u.user_id
     WHERE c.is_approved = 1
     ORDER BY c.full_name ASC"
);
// Fallback join on u.id if user_id is PK on users
if (!$counsellors_raw) {
    $counsellors_raw = $conn->query(
        "SELECT c.user_id, c.full_name, c.specialization, c.bio,
                u.profile_pic,
                (SELECT COUNT(*) FROM counsellor_schedule cs WHERE cs.counsellor_id = c.user_id AND cs.is_available = 1) as schedule_days
         FROM counsellors c
         JOIN users u ON c.user_id = u.id
         WHERE c.is_approved = 1
         ORDER BY c.full_name ASC"
    );
}
$counsellors = $counsellors_raw ? $counsellors_raw->fetch_all(MYSQLI_ASSOC) : [];

require_once 'includes/dashboard_header.php';
?>
<style>
/* ── Stepper ── */
.stepper{display:flex;align-items:center;gap:0;margin-bottom:32px;}
.step-item{display:flex;align-items:center;gap:8px;flex:1;}
.step-item:last-child{flex:0;}
.step-circle{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;border:2px solid #e2e8f0;background:#f8fafc;color:#94a3b8;flex-shrink:0;transition:all .3s;}
.step-circle.active{background:#007BFF;border-color:#007BFF;color:#fff;box-shadow:0 0 0 4px rgba(0,123,255,.15);}
.step-circle.done{background:#10b981;border-color:#10b981;color:#fff;}
.step-label{font-size:.82rem;font-weight:600;color:#94a3b8;white-space:nowrap;}
.step-label.active{color:#007BFF;}
.step-label.done{color:#10b981;}
.step-line{flex:1;height:2px;background:#e2e8f0;margin:0 8px;}
.step-line.done{background:#10b981;}

/* ── Counsellor Cards ── */
.counsellors-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px;margin-top:12px;}
.c-card{border:2px solid #e2e8f0;border-radius:14px;padding:18px;cursor:pointer;transition:all .2s;position:relative;background:#fff;}
.c-card:hover{border-color:#007BFF;box-shadow:0 4px 16px rgba(0,123,255,.1);transform:translateY(-2px);}
.c-card.selected{border-color:#007BFF;background:#eff6ff;box-shadow:0 4px 16px rgba(0,123,255,.15);}
.c-card .c-name{font-weight:700;color:#1e293b;margin:10px 0 4px;}
.c-card .c-spec{font-size:.82rem;color:#64748b;}
.c-card .c-days{font-size:.78rem;margin-top:8px;padding:4px 10px;background:#f0fdf4;border-radius:20px;color:#065f46;display:inline-block;font-weight:600;}
.c-card .c-days.no-schedule{background:#fef2f2;color:#991b1b;}
.c-avatar{width:56px;height:56px;border-radius:50%;object-fit:cover;border:3px solid #e2e8f0;}
.c-check{position:absolute;top:12px;right:12px;width:22px;height:22px;background:#007BFF;border-radius:50%;display:none;align-items:center;justify-content:center;color:#fff;font-size:.7rem;}
.c-card.selected .c-check{display:flex;}

/* ── Slot Grid ── */
.slots-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;margin-top:16px;}
.slot-btn{border-radius:10px;padding:12px;font-size:.88rem;font-weight:600;text-align:center;cursor:pointer;border:2px solid;transition:all .2s;}
.slot-btn.available{background:#ecfdf5;border-color:#a7f3d0;color:#065f46;}
.slot-btn.available:hover{background:#d1fae5;border-color:#34d399;transform:scale(1.02);}
.slot-btn.available.picked{background:#007BFF;border-color:#007BFF;color:#fff;box-shadow:0 4px 12px rgba(0,123,255,.3);}
.slot-btn.booked{background:#f8fafc;border-color:#e2e8f0;color:#cbd5e1;cursor:not-allowed;}
.slot-btn.blocked{background:#fef2f2;border-color:#fecaca;color:#fca5a5;cursor:not-allowed;}

/* ── Section Boxes ── */
.booking-section{background:#fff;border-radius:16px;padding:28px;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);margin-bottom:20px;display:none;}
.booking-section.visible{display:block;}
.section-title{font-size:1.1rem;font-weight:700;color:#1e293b;margin:0 0 16px;display:flex;align-items:center;gap:10px;}
.section-title .step-badge{background:#007BFF;color:#fff;border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;flex-shrink:0;}

.loading-spinner{text-align:center;padding:30px;color:#94a3b8;}
.no-slots-msg{text-align:center;padding:30px;color:#94a3b8;}
.no-slots-msg i{font-size:36px;display:block;margin-bottom:10px;opacity:.4;}
</style>

<div class="container">
    <?php if ($error): ?>
        <div class="alert danger" style="display:flex;align-items:center;gap:10px;">
            <i class="fas fa-exclamation-circle"></i><?= $error ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert success" style="display:flex;align-items:center;gap:10px;">
            <i class="fas fa-check-circle"></i><?= $success ?>
        </div>
    <?php endif; ?>

    <!-- Stepper -->
    <div class="stepper" id="stepper">
        <div class="step-item"><div class="step-circle active" id="sc1">1</div><span class="step-label active" id="sl1">Counsellor</span></div>
        <div class="step-line" id="line1"></div>
        <div class="step-item"><div class="step-circle" id="sc2">2</div><span class="step-label" id="sl2">Date</span></div>
        <div class="step-line" id="line2"></div>
        <div class="step-item"><div class="step-circle" id="sc3">3</div><span class="step-label" id="sl3">Time Slot</span></div>
        <div class="step-line" id="line3"></div>
        <div class="step-item"><div class="step-circle" id="sc4">4</div><span class="step-label" id="sl4">Confirm</span></div>
    </div>

    <!-- STEP 1: Choose Counsellor -->
    <div class="booking-section visible" id="step1">
        <div class="section-title"><span class="step-badge">1</span> Choose a Counsellor</div>
        <div class="counsellors-grid">
            <?php foreach ($counsellors as $c):
                $pic = $c['profile_pic'] ? '../assets/uploads/profile_pics/'.$c['profile_pic']
                     : "https://ui-avatars.com/api/?name=".urlencode($c['full_name'])."&background=007BFF&color=fff";
                $has_sched = (int)$c['schedule_days'] > 0;
            ?>
            <div class="c-card" onclick="selectCounsellor(<?= $c['user_id'] ?>,'<?= addslashes($c['full_name']) ?>')"
                 id="cc-<?= $c['user_id'] ?>" <?= !$has_sched ? "style='opacity:.6'" : '' ?>>
                <div class="c-check"><i class="fas fa-check"></i></div>
                <img src="<?= htmlspecialchars($pic) ?>" class="c-avatar" alt="">
                <div class="c-name"><?= htmlspecialchars($c['full_name']) ?></div>
                <div class="c-spec"><?= htmlspecialchars($c['specialization'] ?? 'General Counselling') ?></div>
                <?php if ($has_sched): ?>
                    <span class="c-days"><i class="fas fa-calendar-check"></i> <?= $c['schedule_days'] ?> day<?= $c['schedule_days']!=1?'s':'' ?>/week</span>
                <?php else: ?>
                    <span class="c-days no-schedule"><i class="fas fa-calendar-times"></i> No schedule yet</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php if (empty($counsellors)): ?>
                <div style="padding:30px;color:#94a3b8;grid-column:1/-1;text-align:center;">
                    <i class="fas fa-user-md" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No counsellors available at this time.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- STEP 2: Choose Date -->
    <div class="booking-section" id="step2">
        <div class="section-title"><span class="step-badge">2</span> Select a Date</div>
        <div style="display:grid;grid-template-columns:auto 1fr;gap:20px;align-items:start;">
            <div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Pick a Date</label>
                    <input type="date" id="dateInput" min="<?= date('Y-m-d') ?>"
                           style="width:200px;" onchange="loadSlots(this.value)">
                </div>
                <small style="color:#64748b;display:block;margin-top:8px;">
                    <i class="fas fa-info-circle"></i> Only future dates are selectable.
                </small>
            </div>
            <div id="counsellorScheduleHint" style="display:none;padding:14px;background:#eff6ff;border-radius:10px;border-left:4px solid #007BFF;">
                <strong id="hintName"></strong>'s available days are shown once you pick a date.
            </div>
        </div>
    </div>

    <!-- STEP 3: Pick Slot -->
    <div class="booking-section" id="step3">
        <div class="section-title"><span class="step-badge">3</span> Pick a Time Slot</div>
        <div id="slotsContainer">
            <div class="loading-spinner"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading slots…</p></div>
        </div>
    </div>

    <!-- STEP 4: Confirm -->
    <div class="booking-section" id="step4">
        <div class="section-title"><span class="step-badge">4</span> Confirm Booking</div>
        <form method="POST" id="bookingForm">
            <input type="hidden" name="book" value="1">
            <input type="hidden" name="counsellor_id" id="hid_counsellor">
            <input type="hidden" name="date" id="hid_date">
            <input type="hidden" name="slot_time" id="hid_time">

            <!-- Summary Card -->
            <div style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:12px;padding:20px;margin-bottom:20px;">
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                    <div><div style="font-size:.78rem;color:#64748b;font-weight:600;">COUNSELLOR</div><div style="font-weight:700;color:#1e293b;" id="sum_counsellor">—</div></div>
                    <div><div style="font-size:.78rem;color:#64748b;font-weight:600;">DATE</div><div style="font-weight:700;color:#1e293b;" id="sum_date">—</div></div>
                    <div><div style="font-size:.78rem;color:#64748b;font-weight:600;">TIME</div><div style="font-weight:700;color:#1e293b;" id="sum_time">—</div></div>
                </div>
            </div>

            <div class="form-group">
                <label>Session Type</label>
                <select name="type" id="sum_type" style="width:100%;max-width:300px;">
                    <option value="physical">🏛️ Physical (In-Person)</option>
                    <option value="online">💻 Online (Video/Chat)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Notes (Optional)</label>
                <textarea name="notes" rows="3" placeholder="Briefly describe what you'd like to discuss…" style="width:100%;max-width:600px;"></textarea>
            </div>

            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                <button type="submit" class="btn-primary" style="padding:14px 36px;font-size:1rem;">
                    <i class="fas fa-calendar-check"></i> Request Appointment
                </button>
                <button type="button" onclick="resetBooking()" style="background:none;border:2px solid #e2e8f0;padding:12px 24px;border-radius:10px;cursor:pointer;color:#64748b;font-weight:600;">
                    <i class="fas fa-redo"></i> Start Over
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let selectedCounsellor = 0, selectedCounsellorName = '', selectedDate = '', selectedTime = '', selectedTimeLabel = '';

function setStep(n) {
    for (let i = 1; i <= 4; i++) {
        const sc = document.getElementById('sc'+i);
        const sl = document.getElementById('sl'+i);
        const section = document.getElementById('step'+i);
        const line = document.getElementById('line'+i);
        if (i < n) {
            sc.className = 'step-circle done'; sc.innerHTML = '<i class="fas fa-check"></i>';
            sl.className = 'step-label done';
            if (line) line.className = 'step-line done';
        } else if (i === n) {
            sc.className = 'step-circle active'; sc.innerHTML = i;
            sl.className = 'step-label active';
        } else {
            sc.className = 'step-circle'; sc.innerHTML = i;
            sl.className = 'step-label';
            if (line) line.className = 'step-line';
        }
        section.classList.toggle('visible', i <= n);
    }
    // Scroll to current step
    document.getElementById('step'+n).scrollIntoView({behavior:'smooth', block:'start'});
}

function selectCounsellor(id, name) {
    document.querySelectorAll('.c-card').forEach(c => c.classList.remove('selected'));
    document.getElementById('cc-'+id)?.classList.add('selected');
    selectedCounsellor = id;
    selectedCounsellorName = name;
    document.getElementById('hid_counsellor').value = id;
    document.getElementById('hintName').textContent = name;
    document.getElementById('counsellorScheduleHint').style.display = 'block';
    setStep(2);
    // Set date min to today
    const di = document.getElementById('dateInput');
    di.value = '';
    document.getElementById('slotsContainer').innerHTML = '';
}

function loadSlots(date) {
    if (!date || !selectedCounsellor) return;
    selectedDate = date;
    document.getElementById('hid_date').value = date;
    setStep(3);

    const container = document.getElementById('slotsContainer');
    container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading available slots…</p></div>';

    fetch('../api/get_slots.php?counsellor_id=' + selectedCounsellor + '&date=' + date)
        .then(r => r.json())
        .then(data => {
            if (data.blocked) {
                container.innerHTML = `<div class="no-slots-msg">
                    <i class="fas fa-ban"></i>
                    <p><strong>Blocked day.</strong> ${data.reason || 'The counsellor is unavailable on this date.'}</p>
                    <button onclick="setStep(2)" class="btn-outline">← Choose Another Date</button></div>`;
                return;
            }
            if (!data.slots || data.slots.length === 0) {
                container.innerHTML = `<div class="no-slots-msg">
                    <i class="fas fa-calendar-times"></i>
                    <p>No available slots on <strong>${date}</strong>.</p>
                    <p style="font-size:.85rem;color:#94a3b8;">The counsellor may not have set their schedule for this day.</p>
                    <button onclick="setStep(2)" style="background:none;border:2px solid #e2e8f0;padding:10px 20px;border-radius:8px;cursor:pointer;margin-top:8px;color:#64748b;font-weight:600;">← Try Another Date</button></div>`;
                return;
            }

            let html = '<div class="slots-grid">';
            data.slots.forEach(slot => {
                if (slot.status === 'available') {
                    html += `<button type="button" class="slot-btn available" onclick="selectSlot('${slot.start}','${slot.label}',this)">
                        <i class="fas fa-clock" style="display:block;margin-bottom:4px;"></i>
                        ${slot.label}</button>`;
                } else {
                    html += `<div class="slot-btn booked" title="Already booked">
                        <i class="fas fa-user-clock" style="display:block;margin-bottom:4px;"></i>
                        ${slot.label}<br><small>Booked</small></div>`;
                }
            });
            html += '</div>';
            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<div class="no-slots-msg"><i class="fas fa-exclamation-triangle"></i><p>Failed to load slots. Please try again.</p></div>';
        });
}

function selectSlot(time, label, btn) {
    document.querySelectorAll('.slot-btn.available').forEach(b => b.classList.remove('picked'));
    btn.classList.add('picked');
    selectedTime = time;
    selectedTimeLabel = label;
    document.getElementById('hid_time').value = time;

    // Update summary
    document.getElementById('sum_counsellor').textContent = selectedCounsellorName;
    document.getElementById('sum_date').textContent = selectedDate;
    document.getElementById('sum_time').textContent = label;
    setStep(4);
}

function resetBooking() {
    selectedCounsellor = 0; selectedDate = ''; selectedTime = '';
    document.querySelectorAll('.c-card').forEach(c => c.classList.remove('selected'));
    document.getElementById('dateInput').value = '';
    document.getElementById('slotsContainer').innerHTML = '';
    setStep(1);
}

// Restore step 1 on load
setStep(1);
</script>

<?php require_once 'includes/dashboard_footer.php'; ?>
