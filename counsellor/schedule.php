<?php
// counsellor/schedule.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/schedule_functions.php';

requireRole('counsellor');
$user_id = $_SESSION['user_id'];
$message = '';
$msg_type = 'success';

$days_of_week = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

// ── Save weekly slot ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_slot'])) {
    $day      = in_array($_POST['day'], $days_of_week) ? $_POST['day'] : '';
    $start    = $_POST['start_time'] ?? '';
    $end      = $_POST['end_time']   ?? '';
    $duration = (int)($_POST['slot_duration'] ?? 30);
    if ($day && $start && $end && $start < $end) {
        if (save_schedule_slot($conn, $user_id, $day, $start, $end, $duration)) {
            $message = "✅ Schedule saved for $day.";
        } else { $message = "❌ Save failed."; $msg_type = 'danger'; }
    } else { $message = "⚠️ Invalid time range."; $msg_type = 'danger'; }
}

// ── Bulk weekday save ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_weekdays'])) {
    $start    = $_POST['bulk_start'] ?? '';
    $end      = $_POST['bulk_end']   ?? '';
    $duration = (int)($_POST['bulk_duration'] ?? 30);
    $weekdays = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
    if ($start && $end && $start < $end) {
        $count = 0;
        foreach ($weekdays as $d) {
            if (save_schedule_slot($conn, $user_id, $d, $start, $end, $duration)) $count++;
        }
        $message = "✅ Schedule applied to $count weekdays.";
    } else { $message = "⚠️ Invalid bulk time range."; $msg_type = 'danger'; }
}

// ── Delete weekly slot ────────────────────────────────────────────
if (isset($_GET['delete_slot'])) {
    $id = (int)$_GET['delete_slot'];
    $conn->query("DELETE FROM counsellor_schedule WHERE id = $id AND counsellor_id = $user_id");
    $message = "🗑️ Day removed from schedule.";
}

// ── Save exception ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_exception'])) {
    $exc_date    = $_POST['exc_date']  ?? '';
    $exc_start   = $_POST['exc_start'] ?: null;
    $exc_end     = $_POST['exc_end']   ?: null;
    $exc_reason  = sanitize($conn, $_POST['exc_reason'] ?? '');
    $exc_avail   = isset($_POST['exc_available']) ? true : false;
    if ($exc_date) {
        if (save_exception($conn, $user_id, $exc_date, $exc_start, $exc_end, $exc_reason, $exc_avail)) {
            $message = "✅ Exception saved for $exc_date.";
        } else { $message = "❌ Exception save failed."; $msg_type = 'danger'; }
    }
}

// ── Delete exception ──────────────────────────────────────────────
if (isset($_GET['delete_exc'])) {
    $id = (int)$_GET['delete_exc'];
    $conn->query("DELETE FROM schedule_exceptions WHERE id = $id AND counsellor_id = $user_id");
    $message = "🗑️ Exception removed.";
}

// ── Fetch data ────────────────────────────────────────────────────
$weekly     = get_counsellor_weekly_schedule($conn, $user_id);
$exceptions = get_counsellor_exceptions($conn, $user_id);
$calendar   = get_availability_calendar($conn, $user_id, 28);

require_once 'includes/dashboard_header.php';
?>
<style>
/* ── Tab Nav ── */
.sched-tabs{display:flex;gap:4px;margin-bottom:28px;border-bottom:2px solid #e2e8f0;}
.sched-tab{padding:10px 22px;background:none;border:none;cursor:pointer;font-size:.95rem;color:#64748b;border-bottom:3px solid transparent;margin-bottom:-2px;transition:all .2s;font-weight:600;}
.sched-tab.active{color:#007BFF;border-bottom-color:#007BFF;}
.sched-tab:hover{color:#007BFF;}
.sched-pane{display:none;}.sched-pane.active{display:block;}

/* ── Day Row ── */
.day-row{display:grid;grid-template-columns:130px 1fr 1fr 110px auto;gap:10px;align-items:end;padding:14px 0;border-bottom:1px solid #f1f5f9;}
.day-label{font-weight:700;color:#1e293b;font-size:.95rem;}
.day-row.has-schedule .day-label{color:#007BFF;}

/* ── Slot Grid ── */
.slots-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;margin-top:16px;}
.slot-card{border-radius:10px;padding:10px 14px;font-size:.85rem;font-weight:600;text-align:center;border:2px solid transparent;cursor:default;}
.slot-card.available{background:#ecfdf5;border-color:#a7f3d0;color:#065f46;}
.slot-card.booked{background:#fef2f2;border-color:#fecaca;color:#991b1b;}
.slot-card.blocked{background:#f1f5f9;border-color:#e2e8f0;color:#94a3b8;}

/* ── Calendar ── */
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;margin-top:16px;}
.cal-cell{border-radius:8px;padding:8px 4px;text-align:center;font-size:.78rem;font-weight:600;cursor:pointer;transition:transform .15s;}
.cal-cell:hover{transform:scale(1.08);}
.cal-cell.available{background:#d1fae5;color:#065f46;}
.cal-cell.unavailable{background:#f1f5f9;color:#cbd5e1;}
.cal-cell.blocked{background:#fee2e2;color:#991b1b;}
.cal-cell.exception{background:#fef3c7;color:#92400e;}
.cal-cell .date-num{font-size:1rem;display:block;}
.cal-cell .day-abbr{font-size:.68rem;opacity:.7;}

/* ── Exception Table ── */
.exc-badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:.78rem;font-weight:700;}
.exc-badge.blocked{background:#fee2e2;color:#991b1b;}
.exc-badge.custom{background:#fef3c7;color:#92400e;}

/* ── Inline form inputs ── */
.inline-time{padding:8px 10px;border:2px solid #e2e8f0;border-radius:8px;font-size:.88rem;background:#f8fafc;}
.inline-select{padding:8px 10px;border:2px solid #e2e8f0;border-radius:8px;font-size:.88rem;background:#f8fafc;}
.btn-save{background:#007BFF;color:#fff;border:none;padding:9px 18px;border-radius:8px;cursor:pointer;font-weight:600;font-size:.85rem;white-space:nowrap;}
.btn-save:hover{filter:brightness(110%);}
.btn-del{background:none;border:none;color:#dc3545;cursor:pointer;font-size:.9rem;padding:6px 8px;border-radius:6px;}
.btn-del:hover{background:#fee2e2;}
.btn{background:#007BFF;color:#fff;border:none;padding:11px 24px;border-radius:10px;cursor:pointer;font-weight:600;font-size:.92rem;}
.btn:hover{filter:brightness(110%);}
.btn-outline{background:none;color:#007BFF;border:2px solid #007BFF;padding:9px 20px;border-radius:10px;cursor:pointer;font-weight:600;font-size:.88rem;}
.btn-outline:hover{background:#007BFF;color:#fff;}
</style>

<div class="container">
    <?php if ($message): ?>
        <div class="alert <?= $msg_type === 'danger' ? 'danger' : 'success' ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="sched-tabs">
        <button class="sched-tab active" id="tb-weekly"    onclick="showTab('weekly',this)"><i class="fas fa-calendar-week"></i> Weekly Schedule</button>
        <button class="sched-tab"         id="tb-exceptions" onclick="showTab('exceptions',this)"><i class="fas fa-calendar-times"></i> Exceptions / Leave</button>
        <button class="sched-tab"         id="tb-preview"  onclick="showTab('preview',this)"><i class="fas fa-eye"></i> Preview Calendar</button>
    </div>

    <!-- ══════════ TAB 1 — WEEKLY ══════════ -->
    <div class="sched-pane active" id="pane-weekly">
        <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">

            <!-- Day Rows -->
            <div class="card">
                <h3><i class="fas fa-clock" style="color:#007BFF"></i> Set Weekly Availability</h3>
                <p style="color:#64748b;font-size:.88rem;margin-top:-10px;">Each day row saves independently. Students only see slots on days you configure here.</p>

                <?php foreach ($days_of_week as $day):
                    $s = $weekly[$day] ?? null;
                    $has = $s && $s['is_available'];
                ?>
                <form method="POST" style="margin:0;">
                    <div class="day-row <?= $has ? 'has-schedule' : '' ?>">
                        <div>
                            <div class="day-label"><i class="fas fa-circle" style="font-size:.5rem;color:<?= $has ? '#10b981' : '#cbd5e1' ?>;vertical-align:middle;"></i> <?= $day ?></div>
                            <?php if ($has): ?>
                                <small style="color:#64748b;"><?= date('h:i A',strtotime($s['start_time'])) ?> – <?= date('h:i A',strtotime($s['end_time'])) ?></small>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label style="font-size:.78rem;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">Start</label>
                            <input type="time" name="start_time" class="inline-time" value="<?= $s['start_time'] ?? '09:00' ?>" required>
                        </div>
                        <div>
                            <label style="font-size:.78rem;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">End</label>
                            <input type="time" name="end_time" class="inline-time" value="<?= $s['end_time'] ?? '17:00' ?>" required>
                        </div>
                        <div>
                            <label style="font-size:.78rem;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">Slot (min)</label>
                            <select name="slot_duration" class="inline-select">
                                <?php foreach([15,20,30,45,60] as $d): ?>
                                    <option value="<?=$d?>" <?= ($s['slot_duration'] ?? 30)==$d ? 'selected' : '' ?>><?=$d?> min</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="save_slot" value="1">
                            <input type="hidden" name="day" value="<?= $day ?>">
                            <button type="submit" class="btn-save" title="Save <?= $day ?>"><i class="fas fa-save"></i></button>
                            <?php if ($has && $s['id']): ?>
                                <a href="?delete_slot=<?= $s['id'] ?>" class="btn-del" onclick="return confirm('Remove <?= $day ?> from your schedule?')" title="Remove"><i class="fas fa-trash"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
                <?php endforeach; ?>
            </div>

            <!-- Bulk + Tips -->
            <div>
                <div class="card">
                    <h3><i class="fas fa-bolt" style="color:#f59e0b"></i> Bulk: Apply to Weekdays</h3>
                    <p style="color:#64748b;font-size:.85rem;">Set the same hours for Monday–Friday at once.</p>
                    <form method="POST">
                        <input type="hidden" name="bulk_weekdays" value="1">
                        <div class="form-group">
                            <label>Start Time</label>
                            <input type="time" name="bulk_start" value="09:00" required style="width:100%;">
                        </div>
                        <div class="form-group">
                            <label>End Time</label>
                            <input type="time" name="bulk_end" value="17:00" required style="width:100%;">
                        </div>
                        <div class="form-group">
                            <label>Slot Duration</label>
                            <select name="bulk_duration" style="width:100%;">
                                <option value="15">15 min</option>
                                <option value="20">20 min</option>
                                <option value="30" selected>30 min</option>
                                <option value="45">45 min</option>
                                <option value="60">60 min</option>
                            </select>
                        </div>
                        <button type="submit" class="btn" style="width:100%;"><i class="fas fa-calendar-check"></i> Apply to Mon–Fri</button>
                    </form>
                </div>

                <div class="card" style="background:#fffbeb;border:1px solid #fde68a;">
                    <h3 style="color:#92400e;font-size:1rem;"><i class="fas fa-lightbulb"></i> Tips</h3>
                    <ul style="color:#78350f;font-size:.82rem;padding-left:18px;margin:0;">
                        <li>Students only see <strong>available</strong> slots, not blocked ones.</li>
                        <li>Use <strong>Exceptions</strong> tab to block holidays or set custom hours.</li>
                        <li>Slot duration affects how many appointments fit per day.</li>
                        <li>A 30-min slot from 09:00–12:00 = 6 bookable slots.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════ TAB 2 — EXCEPTIONS ══════════ -->
    <div class="sched-pane" id="pane-exceptions">
        <div style="display:grid;grid-template-columns:360px 1fr;gap:24px;align-items:start;">

            <!-- Exception Form -->
            <div class="card" style="position:sticky;top:20px;">
                <h3><i class="fas fa-calendar-times" style="color:#dc3545"></i> Add Exception</h3>
                <form method="POST">
                    <input type="hidden" name="save_exception" value="1">
                    <div class="form-group">
                        <label>Date <span style="color:#dc3545">*</span></label>
                        <input type="date" name="exc_date" min="<?= date('Y-m-d') ?>" required style="width:100%;">
                    </div>
                    <div class="form-group">
                        <label>Reason</label>
                        <input type="text" name="exc_reason" placeholder="e.g. Public holiday, Staff meeting" style="width:100%;">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="exc_available" id="excAvail" onchange="toggleCustomTime(this)">
                            &nbsp;Available with custom hours (override)
                        </label>
                    </div>
                    <div id="customTimeFields" style="display:none;">
                        <div class="form-group">
                            <label>Custom Start</label>
                            <input type="time" name="exc_start" style="width:100%;">
                        </div>
                        <div class="form-group">
                            <label>Custom End</label>
                            <input type="time" name="exc_end" style="width:100%;">
                        </div>
                    </div>
                    <button type="submit" class="btn" style="width:100%;background:#dc3545;">
                        <i class="fas fa-ban"></i> Save Exception
                    </button>
                </form>
            </div>

            <!-- Exceptions List -->
            <div class="card">
                <h3><i class="fas fa-list" style="color:#dc3545"></i> Upcoming Exceptions</h3>
                <?php if (empty($exceptions)): ?>
                    <div style="text-align:center;padding:40px;color:#94a3b8;">
                        <i class="fas fa-calendar-check" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                        No exceptions — your schedule runs as configured.
                    </div>
                <?php else: ?>
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:2px solid #f1f5f9;text-align:left;">
                            <th style="padding:10px;">Date</th>
                            <th style="padding:10px;">Day</th>
                            <th style="padding:10px;">Type</th>
                            <th style="padding:10px;">Hours</th>
                            <th style="padding:10px;">Reason</th>
                            <th style="padding:10px;text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($exceptions as $exc): ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:10px;font-weight:700;"><?= date('M d, Y', strtotime($exc['exception_date'])) ?></td>
                            <td style="padding:10px;color:#64748b;"><?= date('l', strtotime($exc['exception_date'])) ?></td>
                            <td style="padding:10px;">
                                <?php if (!$exc['is_available']): ?>
                                    <span class="exc-badge blocked"><i class="fas fa-ban"></i> Blocked</span>
                                <?php else: ?>
                                    <span class="exc-badge custom"><i class="fas fa-clock"></i> Custom</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:10px;font-size:.85rem;">
                                <?php if ($exc['is_available'] && $exc['start_time']): ?>
                                    <?= date('h:i A',strtotime($exc['start_time'])) ?> – <?= date('h:i A',strtotime($exc['end_time'])) ?>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">All day off</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:10px;font-size:.85rem;color:#64748b;"><?= htmlspecialchars($exc['reason']) ?></td>
                            <td style="padding:10px;text-align:right;">
                                <a href="?delete_exc=<?= $exc['id'] ?>" class="btn-del" onclick="return confirm('Remove this exception?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══════════ TAB 3 — PREVIEW ══════════ -->
    <div class="sched-pane" id="pane-preview">
        <div class="card">
            <h3><i class="fas fa-eye" style="color:#007BFF"></i> 4-Week Availability Preview</h3>
            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;">
                <span><span style="display:inline-block;width:14px;height:14px;background:#d1fae5;border-radius:3px;vertical-align:middle;margin-right:5px;"></span>Available</span>
                <span><span style="display:inline-block;width:14px;height:14px;background:#fee2e2;border-radius:3px;vertical-align:middle;margin-right:5px;"></span>Blocked (Exception)</span>
                <span><span style="display:inline-block;width:14px;height:14px;background:#fef3c7;border-radius:3px;vertical-align:middle;margin-right:5px;"></span>Custom Hours</span>
                <span><span style="display:inline-block;width:14px;height:14px;background:#f1f5f9;border-radius:3px;vertical-align:middle;margin-right:5px;"></span>Off Day</span>
            </div>
            <!-- Day-of-week headers -->
            <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:6px;margin-bottom:4px;">
                <?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $h): ?>
                    <div style="text-align:center;font-size:.78rem;font-weight:700;color:#94a3b8;"><?=$h?></div>
                <?php endforeach; ?>
            </div>
            <!-- Calendar Cells -->
            <div class="cal-grid" id="calGrid">
                <?php
                // Pad first row to align day-of-week
                $first = $calendar[0]['date'];
                $first_dow = (int)date('N', strtotime($first)); // 1=Mon,7=Sun
                for ($p = 1; $p < $first_dow; $p++): ?>
                    <div></div>
                <?php endfor; ?>
                <?php foreach ($calendar as $cell): ?>
                    <div class="cal-cell <?= $cell['status'] ?>"
                         onclick="previewSlots('<?= $cell['date'] ?>','<?= $cell['status'] ?>')"
                         title="<?= $cell['display'] ?> — <?= ucfirst($cell['status']) ?>">
                        <span class="date-num"><?= date('d', strtotime($cell['date'])) ?></span>
                        <span class="day-abbr"><?= date('M', strtotime($cell['date'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Slot Preview Panel -->
            <div id="slotPreviewPanel" style="display:none;margin-top:24px;padding-top:20px;border-top:1px solid #f1f5f9;">
                <h4 id="slotPreviewTitle" style="margin:0 0 12px;color:#1e293b;"></h4>
                <div class="slots-grid" id="slotPreviewGrid"></div>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(id, btn) {
    document.querySelectorAll('.sched-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.sched-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pane-' + id).classList.add('active');
    history.replaceState(null,'','#'+id);
}
// Restore tab from hash
(function(){
    const h = location.hash.replace('#','');
    if(h) { const btn = document.getElementById('tb-'+h); if(btn) btn.click(); }
})();

function toggleCustomTime(cb) {
    document.getElementById('customTimeFields').style.display = cb.checked ? 'block' : 'none';
}

function previewSlots(date, status) {
    const panel = document.getElementById('slotPreviewPanel');
    const grid  = document.getElementById('slotPreviewGrid');
    const title = document.getElementById('slotPreviewTitle');

    if (status === 'blocked') {
        panel.style.display = 'block';
        title.textContent = '🚫 ' + date + ' — Blocked (Exception)';
        grid.innerHTML = '<p style="color:#94a3b8;">This day is blocked. No slots available.</p>';
        return;
    }
    if (status === 'unavailable') {
        panel.style.display = 'block';
        title.textContent = '📅 ' + date + ' — Off Day';
        grid.innerHTML = '<p style="color:#94a3b8;">No schedule configured for this day.</p>';
        return;
    }

    panel.style.display = 'block';
    title.textContent = 'Loading slots for ' + date + '…';
    grid.innerHTML = '<p style="color:#94a3b8;"><i class="fas fa-spinner fa-spin"></i> Loading…</p>';

    fetch('../api/get_slots.php?counsellor_id=<?= $user_id ?>&date=' + date)
        .then(r => r.json())
        .then(data => {
            title.textContent = '📅 Slots for ' + date;
            if (!data.slots || data.slots.length === 0) {
                grid.innerHTML = '<p style="color:#94a3b8;">No slots for this date.</p>';
                return;
            }
            grid.innerHTML = data.slots.map(s =>
                `<div class="slot-card ${s.status}">
                    <i class="fas ${s.status==='available'?'fa-check-circle':s.status==='booked'?'fa-user-clock':'fa-ban'}"></i>
                    <div>${s.label}</div>
                    <small>${s.status.charAt(0).toUpperCase()+s.status.slice(1)}</small>
                </div>`
            ).join('');
        })
        .catch(() => { grid.innerHTML = '<p style="color:#dc3545;">Failed to load slots.</p>'; });
}
</script>

<?php require_once 'includes/dashboard_footer.php'; ?>
