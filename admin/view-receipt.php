<?php
/**
 * Shagalinku Hotel — Secure Protected Payment Receipt Viewer
 * Enforces admin authentication and strict path confinement inside uploads/receipts/.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
if ($bookingId <= 0) {
    http_response_code(400);
    exit('Invalid booking reference.');
}

$db = get_db();
$stmt = $db->prepare('SELECT receipt_file FROM bookings WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $bookingId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || empty($row['receipt_file'])) {
    http_response_code(404);
    exit('Receipt not found.');
}

$baseDir = realpath(__DIR__ . '/../uploads/receipts');
if ($baseDir === false) {
    http_response_code(404);
    exit('Receipt storage unavailable.');
}

$filename = basename((string)$row['receipt_file']);
$fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $filename);

if ($fullPath === false || strpos($fullPath, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    exit('Receipt file missing.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($fullPath) ?: 'application/octet-stream';
$allowed = ['image/jpeg', 'image/pjpeg', 'image/png', 'application/pdf'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(403);
    exit('Unsupported receipt MIME type.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');

readfile($fullPath);
exit;
