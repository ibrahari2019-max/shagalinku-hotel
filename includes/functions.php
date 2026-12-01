<?php
/**
 * Core Domain & Helper Functions — Shagalinku Hotel
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';

define('DEFAULT_ROOM_RATE', 30000.00);
define('MAX_RECEIPT_BYTES', 5 * 1024 * 1024); // 5MB
define('MAX_ROOM_IMAGE_BYTES', 5 * 1024 * 1024);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_naira(float|int|string $amount): string
{
    return '₦' . number_format((float)$amount, 2, '.', ',');
}

function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function consume_flashes(): array
{
    start_secure_session();
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

/**
 * Supported booking duration options.
 */
function get_duration_options(): array
{
    return [
        '1_day'    => ['label' => '1 Day', 'duration' => 1, 'type' => 'days'],
        '2_days'   => ['label' => '2 Days', 'duration' => 2, 'type' => 'days'],
        '3_days'   => ['label' => '3 Days', 'duration' => 3, 'type' => 'days'],
        '5_days'   => ['label' => '5 Days', 'duration' => 5, 'type' => 'days'],
        '7_days'   => ['label' => '7 Days', 'duration' => 7, 'type' => 'days'],
        '2_weeks'  => ['label' => '2 Weeks (14 Days)', 'duration' => 14, 'type' => 'weeks'],
        '1_month'  => ['label' => '1 Calendar Month', 'duration' => 1, 'type' => 'month'],
    ];
}

/**
 * Exact calendar-month and day arithmetic.
 * Checkout date is exclusive.
 * Example: Jan 31 + 1 month -> Feb 28 (or Feb 29 in leap year).
 */
function calculate_checkout_and_days(string $checkInDate, string $durationKey): array
{
    $options = get_duration_options();
    if (!isset($options[$durationKey])) {
        throw new InvalidArgumentException('Invalid booking duration selected.');
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $checkInDate, new DateTimeZone('UTC'));
    $errors = DateTimeImmutable::getLastErrors();
    if (!$dt || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        throw new InvalidArgumentException('Invalid check-in date format.');
    }

    $opt = $options[$durationKey];

    if ($opt['type'] === 'month') {
        $year  = (int)$dt->format('Y');
        $month = (int)$dt->format('n');
        $day   = (int)$dt->format('j');

        $targetMonth = $month + 1;
        $targetYear  = $year;
        if ($targetMonth > 12) {
            $targetMonth = 1;
            $targetYear++;
        }

        $daysInTargetMonth = (int)(new DateTimeImmutable(
            sprintf('%04d-%02d-01', $targetYear, $targetMonth),
            new DateTimeZone('UTC')
        ))->format('t');

        $targetDay = min($day, $daysInTargetMonth);
        $checkOutDt = new DateTimeImmutable(
            sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $targetDay),
            new DateTimeZone('UTC')
        );
    } else {
        $daysToAdd = (int)$opt['duration'];
        $checkOutDt = $dt->modify('+' . $daysToAdd . ' days');
    }

    $billableDays = (int)$dt->diff($checkOutDt)->days;
    if ($billableDays < 1) {
        throw new InvalidArgumentException('Calculated stay duration must be at least 1 day.');
    }

    return [
        'check_in'      => $dt->format('Y-m-d'),
        'check_out'     => $checkOutDt->format('Y-m-d'),
        'duration'      => (int)$opt['duration'],
        'duration_type' => $opt['type'],
        'duration_label'=> $opt['label'],
        'billable_days' => $billableDays,
    ];
}

function format_duration_display(int $duration, string $durationType): string
{
    if ($durationType === 'month') {
        return $duration === 1 ? '1 Calendar Month' : $duration . ' Calendar Months';
    }
    if ($durationType === 'weeks') {
        return '2 Weeks (' . $duration . ' Days)';
    }
    return $duration === 1 ? '1 Day' : $duration . ' Days';
}

/**
 * Generates a cryptographically secure booking UID: SHG-YYYY-XXXXXXXX
 */
function generate_booking_uid(): string
{
    $year = gmdate('Y');
    $hex  = strtoupper(bin2hex(random_bytes(4)));
    return "SHG-{$year}-{$hex}";
}

/**
 * Checks whether a room is available for [checkIn, checkOut) (exclusive checkout).
 * Blocking statuses: Pending, Confirmed.
 */
function is_room_available(mysqli $db, int $roomId, string $checkIn, string $checkOut): bool
{
    $sql = "SELECT COUNT(*) AS conflicts
            FROM bookings
            WHERE room_id = ?
              AND booking_status IN ('Pending', 'Confirmed')
              AND check_in < ?
              AND check_out > ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('iss', $roomId, $checkOut, $checkIn);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    return ((int)($row['conflicts'] ?? 0)) === 0;
}

function get_bank_settings(mysqli $db): ?array
{
    $res = $db->query('SELECT id, bank_name, account_name, account_number, updated_at FROM bank_settings ORDER BY id DESC LIMIT 1');
    $row = $res->fetch_assoc();
    if (!$row) {
        return null;
    }
    if (
        trim((string)$row['bank_name']) === ''
        || trim((string)$row['account_name']) === ''
        || trim((string)$row['account_number']) === ''
    ) {
        return null;
    }
    return $row;
}

function log_admin_action(mysqli $db, int $adminId, string $action, ?int $bookingId, string $description): void
{
    $stmt = $db->prepare('INSERT INTO admin_activity_logs (admin_id, action, booking_id, description) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isis', $adminId, $action, $bookingId, $description);
    $stmt->execute();
    $stmt->close();
}

/**
 * Secure upload validator (MIME inspection via finfo + extension allowlist + size limit + random filename).
 */
function validate_and_save_upload(array $file, string $targetDir, array $allowedMap, int $maxBytes): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid file upload parameters.');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new RuntimeException('Please upload the required file.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new RuntimeException('Uploaded file exceeds the maximum allowed 5MB size.');
        default:
            throw new RuntimeException('An unexpected upload error occurred.');
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        throw new RuntimeException('File size must be greater than 0 bytes and not exceed 5MB.');
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Security check failed: invalid upload source.');
    }

    $originalName = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === '' || !isset($allowedMap[$ext])) {
        throw new RuntimeException('Unsupported file extension. Allowed formats: ' . strtoupper(implode(', ', array_keys($allowedMap))));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($tmpPath);
    if ($detectedMime === false || !in_array($detectedMime, $allowedMap[$ext], true)) {
        throw new RuntimeException('The uploaded file content does not match a valid allowed format.');
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        throw new RuntimeException('Unable to prepare upload destination directory.');
    }

    $safeFilename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination  = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $safeFilename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        throw new RuntimeException('Failed to store the uploaded file.');
    }

    return [
        'filename' => $safeFilename,
        'mime'     => $detectedMime,
        'size'     => (int)$file['size'],
    ];
}

function get_receipt_allowed_map(): array
{
    return [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'pdf'  => ['application/pdf'],
    ];
}

function get_room_image_allowed_map(): array
{
    return [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];
}

function parse_facilities(string $facilities): array
{
    $parts = array_map('trim', explode(',', $facilities));
    return array_values(array_filter($parts, static fn(string $item): bool => $item !== ''));
}

function room_image_src(?string $imagePath, string $prefix = ''): string
{
    $clean = trim((string)$imagePath);
    if ($clean === '') {
        return $prefix . 'assets/images/room-executive-suite.jpg';
    }
    if (preg_match('#^https?://#i', $clean)) {
        return $clean;
    }
    return $prefix . ltrim($clean, '/');
}

function get_hotel_stats(mysqli $db): array
{
    $today = date('Y-m-d');

    $resRooms = $db->query("
        SELECT
            COUNT(*) AS total_rooms,
            COALESCE(SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END), 0) AS active_rooms
        FROM rooms
    ");
    $roomRow = $resRooms->fetch_assoc() ?: ['total_rooms' => 0, 'active_rooms' => 0];

    // Occupied rooms today: Active rooms with a blocking booking covering today
    $stmtOcc = $db->prepare("
        SELECT COUNT(DISTINCT b.room_id) AS occupied_rooms
        FROM bookings b
        INNER JOIN rooms r ON r.id = b.room_id
        WHERE r.status = 'Active'
          AND b.booking_status IN ('Pending', 'Confirmed')
          AND b.check_in <= ?
          AND b.check_out > ?
    ");
    $stmtOcc->bind_param('ss', $today, $today);
    $stmtOcc->execute();
    $occRow = $stmtOcc->get_result()->fetch_assoc() ?: ['occupied_rooms' => 0];
    $stmtOcc->close();

    $resBookings = $db->query("
        SELECT
            COALESCE(SUM(CASE WHEN booking_status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_bookings,
            COALESCE(SUM(CASE WHEN booking_status = 'Confirmed' THEN 1 ELSE 0 END), 0) AS confirmed_bookings,
            COALESCE(SUM(CASE WHEN booking_status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected_bookings,
            COALESCE(SUM(CASE WHEN payment_status = 'Verified' AND booking_status = 'Confirmed' THEN total_amount ELSE 0 END), 0) AS verified_revenue
        FROM bookings
    ");
    $bookRow = $resBookings->fetch_assoc() ?: [
        'pending_bookings'   => 0,
        'confirmed_bookings' => 0,
        'rejected_bookings'  => 0,
        'verified_revenue'   => 0,
    ];

    $totalRooms    = (int)$roomRow['total_rooms'];
    $activeRooms   = (int)$roomRow['active_rooms'];
    $occupiedRooms = min($activeRooms, (int)$occRow['occupied_rooms']);
    $availableRooms = max(0, $activeRooms - $occupiedRooms);

    return [
        'total_rooms'        => $totalRooms,
        'active_rooms'       => $activeRooms,
        'available_rooms'    => $availableRooms,
        'occupied_rooms'     => $occupiedRooms,
        'pending_bookings'   => (int)$bookRow['pending_bookings'],
        'confirmed_bookings' => (int)$bookRow['confirmed_bookings'],
        'rejected_bookings'  => (int)$bookRow['rejected_bookings'],
        'verified_revenue'   => (float)$bookRow['verified_revenue'],
    ];
}
