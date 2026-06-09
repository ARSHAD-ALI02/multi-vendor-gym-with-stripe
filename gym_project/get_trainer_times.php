<?php
/**
 * get_trainer_times.php
 *
 * AJAX endpoint: returns available (is_booked = 0) slots for a trainer as JSON.
 *
 * Integration:
 * - Call from your registration page via fetch() when the user changes the trainer dropdown.
 * - Pass the same gym_id you use on the form so a user cannot request slots for a trainer
 *   from another gym by tampering with trainer_id.
 *
 * Request (GET or POST):
 *   trainer_id (required, positive integer)
 *   gym_id     (required, positive integer — must match the trainer's gym)
 *
 * Response JSON:
 *   Success: { "ok": true, "slots": [ { "id", "label", "day_of_week", "start_time", "end_time" }, ... ] }
 *   Error:   { "ok": false, "error": "message" }
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// -----------------------------------------------------------------------------
// Optional: only allow requests from your own origin (browser same-origin fetch
// sends no CORS issues for same site). For cross-domain APIs, add CORS headers.
// -----------------------------------------------------------------------------

require_once __DIR__ . '/db_connection.php';

// Accept trainer_id and gym_id from GET or POST (form posts often use POST).
$trainerId = isset($_POST['trainer_id']) ? (int)$_POST['trainer_id'] : (int)($_GET['trainer_id'] ?? 0);
$gymId = isset($_POST['gym_id']) ? (int)$_POST['gym_id'] : (int)($_GET['gym_id'] ?? 0);

if ($trainerId <= 0 || $gymId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'trainer_id and gym_id are required.']);
    exit;
}

/**
 * Map numeric day (1–7) to a short label for the dropdown.
 */
function day_label(int $d): string
{
    return match ($d) {
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
        default => 'Day ' . (string)$d,
    };
}

try {
    $pdo = get_pdo();

    // Security: ensure this trainer belongs to the gym on the registration form.
    $verify = $pdo->prepare(
        'SELECT id FROM trainers WHERE id = ? AND gym_id = ? LIMIT 1'
    );
    $verify->execute([$trainerId, $gymId]);
    if (!$verify->fetch()) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Trainer not found for this gym.']);
        exit;
    }

    // Only return slots that are still available.
    $sql = 'SELECT id, trainer_id, day_of_week, start_time, end_time, is_booked
            FROM trainer_availability
            WHERE trainer_id = ? AND is_booked = 0
            ORDER BY day_of_week ASC, start_time ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$trainerId]);

    $slots = [];
    while ($row = $stmt->fetch()) {
        // TIME columns often come back as 'HH:MM:SS' strings from MySQL.
        $start = substr((string)$row['start_time'], 0, 5);
        $end = substr((string)$row['end_time'], 0, 5);
        $dayNum = (int)$row['day_of_week'];
        $label = day_label($dayNum) . ' ' . $start . '-' . $end;

        $slots[] = [
            'id' => (int)$row['id'],
            'label' => $label,
            'day_of_week' => $dayNum,
            'start_time' => (string)$row['start_time'],
            'end_time' => (string)$row['end_time'],
        ];
    }

    echo json_encode(['ok' => true, 'slots' => $slots]);
} catch (Throwable $e) {
    error_log('get_trainer_times: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error loading time slots.']);
}
