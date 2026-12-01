<?php
/**
 * Live Room Availability & Calendar-Month Calculation Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

$roomId      = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
$checkIn     = trim((string)($_GET['check_in'] ?? ''));
$durationKey = trim((string)($_GET['duration_option'] ?? ''));

if ($roomId <= 0 || $checkIn === '' || $durationKey === '') {
    echo json_encode([
        'available' => false,
        'message'   => 'Please select a room, check-in date, and duration.',
    ]);
    exit;
}

try {
    $stay = calculate_checkout_and_days($checkIn, $durationKey);
} catch (InvalidArgumentException $e) {
    echo json_encode([
        'available' => false,
        'message'   => $e->getMessage(),
    ]);
    exit;
}

$today = date('Y-m-d');
if ($stay['check_in'] < $today) {
    echo json_encode([
        'available' => false,
        'message'   => 'Check-in date cannot be in the past.',
    ]);
    exit;
}

$db = get_db();
$stmt = $db->prepare('SELECT id, room_name, price_per_night, status FROM rooms WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $roomId);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room || $room['status'] !== 'Active') {
    echo json_encode([
        'available' => false,
        'message'   => 'This room is currently unavailable for reservations.',
    ]);
    exit;
}

$available = is_room_available($db, $roomId, $stay['check_in'], $stay['check_out']);
$rate      = (float)$room['price_per_night'];
$total     = $stay['billable_days'] * $rate;

echo json_encode([
    'available'     => $available,
    'check_in'      => $stay['check_in'],
    'check_out'     => $stay['check_out'],
    'billable_days' => $stay['billable_days'],
    'price_per_day' => $rate,
    'total_amount'  => $total,
    'message'       => $available
        ? 'Room is available for your selected dates.'
        : 'Selected dates overlap with an existing Pending or Confirmed reservation. Please choose different dates or another room.',
]);
