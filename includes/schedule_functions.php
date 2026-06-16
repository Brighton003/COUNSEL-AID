<?php
// includes/schedule_functions.php
// Core scheduling engine for Counsel Aid.
// Used by both counsellor and student pages.

/**
 * Generate 30-min (or custom) time slots between two times.
 * Returns array of ['start' => 'HH:MM', 'end' => 'HH:MM', 'label' => 'HH:MM – HH:MM']
 */
function generate_time_slots(string $start_time, string $end_time, int $duration_mins = 30): array {
    $slots    = [];
    $current  = strtotime($start_time);
    $end      = strtotime($end_time);
    $step     = $duration_mins * 60;

    while ($current + $step <= $end) {
        $slot_start = date('H:i', $current);
        $slot_end   = date('H:i', $current + $step);
        $slots[] = [
            'start' => $slot_start,
            'end'   => $slot_end,
            'label' => date('h:i A', $current) . ' – ' . date('h:i A', $current + $step),
        ];
        $current += $step;
    }
    return $slots;
}

/**
 * Get all weekly schedule rows for a counsellor.
 * Returns associative array keyed by day_of_week.
 */
function get_counsellor_weekly_schedule(mysqli $conn, int $counsellor_id): array {
    $schedule = [];
    $stmt = $conn->prepare(
        "SELECT * FROM counsellor_schedule WHERE counsellor_id = ? ORDER BY FIELD(day_of_week,
         'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')"
    );
    $stmt->bind_param("i", $counsellor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $schedule[$row['day_of_week']] = $row;
    }
    return $schedule;
}

/**
 * Get all upcoming exceptions for a counsellor.
 */
function get_counsellor_exceptions(mysqli $conn, int $counsellor_id): array {
    $exceptions = [];
    $stmt = $conn->prepare(
        "SELECT * FROM schedule_exceptions
         WHERE counsellor_id = ? AND exception_date >= CURDATE()
         ORDER BY exception_date ASC"
    );
    $stmt->bind_param("i", $counsellor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $exceptions[] = $row;
    }
    return $exceptions;
}

/**
 * Check if a specific time slot is already booked.
 */
function is_slot_booked(mysqli $conn, int $counsellor_id, string $date, string $time): bool {
    $stmt = $conn->prepare(
        "SELECT id FROM appointments
         WHERE counsellor_id = ? AND appointment_date = ? AND appointment_time = ?
         AND status IN ('pending','confirmed')"
    );
    $stmt->bind_param("iss", $counsellor_id, $date, $time);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

/**
 * Get all booked slot start-times for a counsellor on a given date.
 * Returns array of 'HH:MM:SS' strings.
 */
function get_booked_times(mysqli $conn, int $counsellor_id, string $date): array {
    $booked = [];
    $stmt = $conn->prepare(
        "SELECT appointment_time FROM appointments
         WHERE counsellor_id = ? AND appointment_date = ? AND status IN ('pending','confirmed')"
    );
    $stmt->bind_param("is", $counsellor_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Normalize to H:i
        $booked[] = date('H:i', strtotime($row['appointment_time']));
    }
    return $booked;
}

/**
 * THE MAIN SCHEDULING ALGORITHM.
 *
 * Given a counsellor and a date, returns all time slots with availability status.
 * Each slot: ['start', 'end', 'label', 'status' => 'available'|'booked'|'blocked']
 *
 * Logic:
 *  1. Convert date → day of week
 *  2. Check schedule_exceptions for that date (overrides base schedule)
 *  3. If no exception, use counsellor_schedule for that day
 *  4. If no schedule at all → all slots unavailable
 *  5. Generate slots from start→end
 *  6. Mark booked slots from appointments table
 */
function get_slots_for_date(mysqli $conn, int $counsellor_id, string $date): array {
    $day_of_week  = date('l', strtotime($date)); // e.g. 'Monday'
    $start_time   = null;
    $end_time     = null;
    $duration     = 30;
    $is_available = false;
    $blocked      = false;

    // Step 1: Check for an exception on this specific date
    $stmt = $conn->prepare(
        "SELECT * FROM schedule_exceptions WHERE counsellor_id = ? AND exception_date = ?"
    );
    $stmt->bind_param("is", $counsellor_id, $date);
    $stmt->execute();
    $exception = $stmt->get_result()->fetch_assoc();

    if ($exception) {
        if (!$exception['is_available']) {
            // Full day blocked
            return [['status' => 'blocked', 'reason' => $exception['reason']]];
        }
        // Exception with custom hours
        $start_time   = $exception['start_time'];
        $end_time     = $exception['end_time'];
        $is_available = true;
    } else {
        // Step 2: Check base weekly schedule
        $stmt = $conn->prepare(
            "SELECT * FROM counsellor_schedule
             WHERE counsellor_id = ? AND day_of_week = ? AND is_available = 1"
        );
        $stmt->bind_param("is", $counsellor_id, $day_of_week);
        $stmt->execute();
        $schedule = $stmt->get_result()->fetch_assoc();

        if (!$schedule) {
            // No schedule for this day
            return [];
        }
        $start_time   = $schedule['start_time'];
        $end_time     = $schedule['end_time'];
        $duration     = (int)$schedule['slot_duration'];
        $is_available = true;
    }

    if (!$is_available || !$start_time || !$end_time) {
        return [];
    }

    // Step 3: Generate slots
    $raw_slots  = generate_time_slots($start_time, $end_time, $duration);
    $booked     = get_booked_times($conn, $counsellor_id, $date);
    $today      = date('Y-m-d');
    $now_ts     = time();

    $slots = [];
    foreach ($raw_slots as $slot) {
        // Skip past slots for today
        if ($date === $today) {
            $slot_ts = strtotime($date . ' ' . $slot['start']);
            if ($slot_ts <= $now_ts) {
                continue; // past slot — skip entirely
            }
        }
        $status = in_array($slot['start'], $booked) ? 'booked' : 'available';
        $slots[] = array_merge($slot, ['status' => $status]);
    }

    return $slots;
}

/**
 * Save or update a weekly schedule slot for a counsellor.
 * Uses INSERT ... ON DUPLICATE KEY UPDATE (unique key: counsellor_id + day_of_week).
 */
function save_schedule_slot(mysqli $conn, int $counsellor_id, string $day, string $start, string $end, int $duration = 30): bool {
    $stmt = $conn->prepare(
        "INSERT INTO counsellor_schedule (counsellor_id, day_of_week, start_time, end_time, slot_duration, is_available)
         VALUES (?, ?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time),
                                  slot_duration = VALUES(slot_duration), is_available = 1"
    );
    $stmt->bind_param("isssi", $counsellor_id, $day, $start, $end, $duration);
    return $stmt->execute();
}

/**
 * Remove availability for a specific day (sets is_available = 0).
 */
function remove_schedule_day(mysqli $conn, int $counsellor_id, string $day): bool {
    $stmt = $conn->prepare(
        "UPDATE counsellor_schedule SET is_available = 0 WHERE counsellor_id = ? AND day_of_week = ?"
    );
    $stmt->bind_param("is", $counsellor_id, $day);
    return $stmt->execute();
}

/**
 * Delete a schedule row entirely.
 */
function delete_schedule_slot(mysqli $conn, int $id, int $counsellor_id): bool {
    $stmt = $conn->prepare("DELETE FROM counsellor_schedule WHERE id = ? AND counsellor_id = ?");
    $stmt->bind_param("ii", $id, $counsellor_id);
    return $stmt->execute();
}

/**
 * Save a schedule exception.
 */
function save_exception(mysqli $conn, int $counsellor_id, string $date, ?string $start, ?string $end, string $reason, bool $is_available): bool {
    $stmt = $conn->prepare(
        "INSERT INTO schedule_exceptions (counsellor_id, exception_date, start_time, end_time, reason, is_available)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time),
                                  reason = VALUES(reason), is_available = VALUES(is_available)"
    );
    $avail = $is_available ? 1 : 0;
    $stmt->bind_param("issssi", $counsellor_id, $date, $start, $end, $reason, $avail);
    return $stmt->execute();
}

/**
 * Delete an exception.
 */
function delete_exception(mysqli $conn, int $id, int $counsellor_id): bool {
    $stmt = $conn->prepare("DELETE FROM schedule_exceptions WHERE id = ? AND counsellor_id = ?");
    $stmt->bind_param("ii", $id, $counsellor_id);
    return $stmt->execute();
}

/**
 * Get a list of dates (next N days) with availability summary for a counsellor.
 * Used by the calendar preview.
 */
function get_availability_calendar(mysqli $conn, int $counsellor_id, int $days = 28): array {
    $calendar = [];
    $weekly   = get_counsellor_weekly_schedule($conn, $counsellor_id);

    // Load all exceptions in range
    $end_date = date('Y-m-d', strtotime("+$days days"));
    $stmt = $conn->prepare(
        "SELECT * FROM schedule_exceptions
         WHERE counsellor_id = ? AND exception_date BETWEEN CURDATE() AND ?"
    );
    $stmt->bind_param("is", $counsellor_id, $end_date);
    $stmt->execute();
    $exc_rows = $stmt->get_result();
    $exceptions = [];
    while ($row = $exc_rows->fetch_assoc()) {
        $exceptions[$row['exception_date']] = $row;
    }

    for ($i = 0; $i < $days; $i++) {
        $date       = date('Y-m-d', strtotime("+$i days"));
        $day_name   = date('l', strtotime($date));
        $status     = 'unavailable'; // default

        if (isset($exceptions[$date])) {
            $exc = $exceptions[$date];
            $status = $exc['is_available'] ? 'exception' : 'blocked';
        } elseif (isset($weekly[$day_name]) && $weekly[$day_name]['is_available']) {
            $status = 'available';
        }

        $calendar[] = [
            'date'     => $date,
            'day_name' => $day_name,
            'display'  => date('D d', strtotime($date)),
            'status'   => $status,
        ];
    }
    return $calendar;
}
