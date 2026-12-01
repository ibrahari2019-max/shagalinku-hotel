<?php
/**
 * Shagalinku Hotel — Booking Success Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

start_secure_session();
$db = get_db();

$uid = trim((string)($_GET['uid'] ?? ''));
$sessionUid = (string)($_SESSION['last_booking_uid'] ?? '');
$sessionEmail = (string)($_SESSION['last_booking_email'] ?? '');

// Only display booking details right after submission for the matching session UID + email
$booking = null;
if ($uid !== '' && $sessionUid !== '' && hash_equals($sessionUid, $uid) && $sessionEmail !== '') {
    $stmt = $db->prepare("
        SELECT b.*, r.room_name, r.room_number
        FROM bookings b
        INNER JOIN rooms r ON r.id = b.room_id
        WHERE b.booking_uid = ? AND LOWER(b.email) = LOWER(?)
        LIMIT 1
    ");
    $stmt->bind_param('ss', $uid, $sessionEmail);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$pageTitle = 'Booking Received — Shagalinku Hotel';
$currentPage = 'track';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section--compact">
  <div class="container narrow-container">
    <?php if (!$booking): ?>
      <div class="empty-state">
        <h1>Reservation Lookup Required</h1>
        <p>For your privacy, booking summaries are shown immediately after submission or through Booking Tracking using both your Booking UID and email address.</p>
        <a href="track-booking.php" class="btn btn--primary">Track Your Booking</a>
      </div>
    <?php else: ?>
      <div class="uid-display-box" data-animate>
        <div>
          <span style="display:block;font-size:12.5px;color:#D8B979;text-transform:uppercase;letter-spacing:0.06em;">Your Unique Booking UID</span>
          <div id="success-booking-uid" class="uid-code tabular-nums"><?php echo e($booking['booking_uid']); ?></div>
        </div>
        <button type="button" class="btn btn--gold btn--sm" data-copy-target="success-booking-uid">Copy Booking UID</button>
      </div>

      <div class="panel" data-animate>
        <h1 class="page-title" style="font-size:24px;margin-bottom:8px;">Reservation Submitted for Verification</h1>
        <p style="color:var(--slate);margin:0 0 20px;">
          Thank you, <strong><?php echo e($booking['customer_name']); ?></strong>. Your room dates are now held as <strong>Pending</strong> while our team manually verifies your payment receipt. Please save your Booking UID above—you will need it along with your email address to check confirmation status.
        </p>

        <ul class="summary-rows">
          <li><span>Booking UID</span><strong class="tabular-nums"><?php echo e($booking['booking_uid']); ?></strong></li>
          <li><span>Customer Name</span><strong><?php echo e($booking['customer_name']); ?></strong></li>
          <li><span>Selected Room</span><strong><?php echo e($booking['room_name']); ?> (Room <?php echo e($booking['room_number']); ?>)</strong></li>
          <li><span>Check-in Date</span><strong class="tabular-nums"><?php echo e($booking['check_in']); ?></strong></li>
          <li><span>Checkout Date</span><strong class="tabular-nums"><?php echo e($booking['check_out']); ?></strong></li>
          <li><span>Duration</span><strong><?php echo e(format_duration_display((int)$booking['duration'], (string)$booking['duration_type'])); ?></strong></li>
          <li><span>Total Amount</span><strong class="tabular-nums"><?php echo e(format_naira($booking['total_amount'])); ?></strong></li>
          <li>
            <span>Booking Status</span>
            <span class="status-tag status-tag--pending"><?php echo e($booking['booking_status']); ?></span>
          </li>
          <li>
            <span>Payment Status</span>
            <span class="status-tag status-tag--pending"><?php echo e($booking['payment_status']); ?></span>
          </li>
        </ul>

        <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:24px;">
          <a href="track-booking.php" class="btn btn--primary">Track This Booking</a>
          <a href="rooms.php" class="btn btn--secondary">Browse Other Rooms</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
