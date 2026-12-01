<?php
/**
 * Shagalinku Hotel — Public Booking Tracking Page
 * Requires BOTH Booking UID and email address. Never exposes internal admin details.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$db = get_db();
$uidInput = strtoupper(trim((string)($_REQUEST['booking_uid'] ?? '')));
$emailInput = trim((string)($_REQUEST['email'] ?? ''));

$booking = null;
$lookupError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    if ($uidInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $lookupError = 'Please enter both your Booking UID and the valid email address used during booking.';
    } else {
        $stmt = $db->prepare("
            SELECT b.booking_uid, b.customer_name, b.check_in, b.check_out,
                   b.duration, b.duration_type, b.billable_days, b.total_amount,
                   b.booking_status, b.payment_status, b.rejection_reason, b.created_at,
                   r.room_name, r.room_number
            FROM bookings b
            INNER JOIN rooms r ON r.id = b.room_id
            WHERE b.booking_uid = ? AND LOWER(b.email) = LOWER(?)
            LIMIT 1
        ");
        $stmt->bind_param('ss', $uidInput, $emailInput);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$booking) {
            $lookupError = 'No reservation matched that Booking UID and email combination. Please verify both fields and try again.';
        }
    }
}

function status_tag_class(string $status): string
{
    return match ($status) {
        'Confirmed', 'Verified' => 'status-tag--confirmed',
        'Rejected'              => 'status-tag--rejected',
        'Cancelled'             => 'status-tag--cancelled',
        default                 => 'status-tag--pending',
    };
}

$pageTitle = 'Track Booking — Shagalinku Hotel';
$currentPage = 'track';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container narrow-container">
    <span class="eyebrow">Reservation Status</span>
    <h1 class="page-title">Track Your Booking</h1>
    <p class="lead-copy" style="margin-top:8px;">
      Enter your unique Booking UID and the email address used when submitting your reservation to check live confirmation and payment verification progress.
    </p>
  </div>
</section>

<section class="section section--compact">
  <div class="container narrow-container">
    <div class="panel">
      <?php if ($lookupError !== ''): ?>
        <div class="alert alert--error" role="alert"><?php echo e($lookupError); ?></div>
      <?php endif; ?>

      <form method="POST" action="track-booking.php" class="form-grid" data-loading-submit>
        <?php echo csrf_field(); ?>
        <div class="form-group">
          <label for="booking_uid" class="form-label">Booking UID <span class="req">*</span></label>
          <input type="text" id="booking_uid" name="booking_uid" class="form-control tabular-nums" required value="<?php echo e($uidInput); ?>" placeholder="e.g. SHG-2026-A8F92C10">
        </div>
        <div class="form-group">
          <label for="track_email" class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" id="track_email" name="email" class="form-control" required value="<?php echo e($emailInput); ?>" placeholder="name@example.com">
        </div>
        <div class="form-group form-group--full">
          <button type="submit" class="btn btn--primary">Check Reservation Status</button>
        </div>
      </form>
    </div>

    <?php if ($booking): ?>
      <div class="panel" style="margin-top:24px;" data-animate>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-bottom:16px;border-bottom:1px solid var(--border);margin-bottom:16px;">
          <div>
            <span class="eyebrow" style="margin-bottom:4px;">Verified Reservation Record</span>
            <h2 style="font-size:20px;"><?php echo e($booking['booking_uid']); ?></h2>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="status-tag <?php echo status_tag_class((string)$booking['booking_status']); ?>">
              Booking: <?php echo e($booking['booking_status']); ?>
            </span>
            <span class="status-tag <?php echo status_tag_class((string)$booking['payment_status']); ?>">
              Payment: <?php echo e($booking['payment_status']); ?>
            </span>
          </div>
        </div>

        <?php if ($booking['booking_status'] === 'Rejected' && !empty($booking['rejection_reason'])): ?>
          <div class="alert alert--error">
            <strong>Rejection Reason:</strong> <?php echo e($booking['rejection_reason']); ?>
          </div>
        <?php elseif ($booking['booking_status'] === 'Confirmed'): ?>
          <div class="alert alert--success">
            Your payment has been verified and your room is confirmed. We look forward to welcoming you on <?php echo e($booking['check_in']); ?>.
          </div>
        <?php elseif ($booking['booking_status'] === 'Pending'): ?>
          <div class="alert alert--warning">
            Your reservation is awaiting manual bank transfer verification by our reservations team.
          </div>
        <?php endif; ?>

        <ul class="summary-rows">
          <li><span>Customer Name</span><strong><?php echo e($booking['customer_name']); ?></strong></li>
          <li><span>Booking UID</span><strong class="tabular-nums"><?php echo e($booking['booking_uid']); ?></strong></li>
          <li><span>Room</span><strong><?php echo e($booking['room_name']); ?> (Room <?php echo e($booking['room_number']); ?>)</strong></li>
          <li><span>Check-in Date</span><strong class="tabular-nums"><?php echo e($booking['check_in']); ?></strong></li>
          <li><span>Checkout Date</span><strong class="tabular-nums"><?php echo e($booking['check_out']); ?></strong></li>
          <li><span>Duration</span><strong><?php echo e(format_duration_display((int)$booking['duration'], (string)$booking['duration_type'])); ?></strong></li>
          <li><span>Billable Days</span><strong class="tabular-nums"><?php echo (int)$booking['billable_days']; ?> days</strong></li>
          <li><span>Total Amount</span><strong class="tabular-nums"><?php echo e(format_naira($booking['total_amount'])); ?></strong></li>
          <li><span>Date Submitted</span><strong class="tabular-nums"><?php echo e($booking['created_at']); ?></strong></li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
