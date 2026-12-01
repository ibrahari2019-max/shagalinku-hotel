<?php
/**
 * Shagalinku Hotel — Admin Booking Details, Receipt Inspection & Payment Verification
 */

declare(strict_types=1);

$adminPage = 'bookings';
$adminPageTitle = 'Booking Details & Payment Verification';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$bookingId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['booking_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string)($_POST['decision'] ?? '');

    if ($action === 'approve' || $action === 'reject' || $action === 'cancel') {
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        if ($action === 'reject' && $reason === '') {
            set_flash('error', 'A rejection reason is required when rejecting a booking.');
            header('Location: booking-details.php?id=' . $bookingId);
            exit;
        }

        $db->begin_transaction();
        try {
            $lockStmt = $db->prepare('SELECT id, booking_uid, booking_status, payment_status FROM bookings WHERE id = ? LIMIT 1 FOR UPDATE');
            $lockStmt->bind_param('i', $bookingId);
            $lockStmt->execute();
            $locked = $lockStmt->get_result()->fetch_assoc();
            $lockStmt->close();

            if (!$locked) {
                throw new RuntimeException('Booking record not found.');
            }

            $adminId = (int)$adminUser['id'];

            if ($action === 'cancel') {
                if ($locked['booking_status'] !== 'Confirmed') {
                    throw new RuntimeException('Only Confirmed bookings can be cancelled.');
                }
                $upd = $db->prepare("
                    UPDATE bookings
                    SET booking_status = 'Cancelled',
                        verified_by = ?,
                        verified_at = NOW()
                    WHERE id = ?
                ");
                $upd->bind_param('ii', $adminId, $bookingId);
                $upd->execute();
                $upd->close();

                log_admin_action($db, $adminId, 'BOOKING_CANCELLED', $bookingId, "Cancelled confirmed booking {$locked['booking_uid']} and released room dates.");
                set_flash('success', "Booking {$locked['booking_uid']} has been cancelled and room dates released.");
            } else {
                if ($locked['booking_status'] !== 'Pending') {
                    throw new RuntimeException('Only Pending bookings can be approved or rejected. This booking is already ' . $locked['booking_status'] . '.');
                }

                if ($action === 'approve') {
                    $upd = $db->prepare("
                        UPDATE bookings
                        SET booking_status = 'Confirmed',
                            payment_status = 'Verified',
                            verified_by = ?,
                            verified_at = NOW()
                        WHERE id = ?
                    ");
                    $upd->bind_param('ii', $adminId, $bookingId);
                    $upd->execute();
                    $upd->close();

                    log_admin_action($db, $adminId, 'BOOKING_APPROVED', $bookingId, "Verified payment and confirmed booking {$locked['booking_uid']}.");
                    set_flash('success', "Booking {$locked['booking_uid']} has been confirmed and payment marked Verified.");
                } else {
                    $upd = $db->prepare("
                        UPDATE bookings
                        SET booking_status = 'Rejected',
                            payment_status = 'Rejected',
                            rejection_reason = ?,
                            verified_by = ?,
                            verified_at = NOW()
                        WHERE id = ?
                    ");
                    $upd->bind_param('sii', $reason, $adminId, $bookingId);
                    $upd->execute();
                    $upd->close();

                    log_admin_action($db, $adminId, 'BOOKING_REJECTED', $bookingId, "Rejected booking {$locked['booking_uid']}. Reason: {$reason}");
                    set_flash('success', "Booking {$locked['booking_uid']} rejected and room dates released.");
                }
            }

            $db->commit();
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $ignore) {}
            set_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update booking status.');
        }

        header('Location: booking-details.php?id=' . $bookingId);
        exit;
    }
}

$stmt = $db->prepare("
    SELECT b.*, r.room_name, r.room_number, r.room_type, a.username AS verified_admin_name
    FROM bookings b
    INNER JOIN rooms r ON r.id = b.room_id
    LEFT JOIN admins a ON a.id = b.verified_by
    WHERE b.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $bookingId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    set_flash('error', 'Booking record was not found.');
    header('Location: bookings.php');
    exit;
}

$receiptExt = strtolower(pathinfo((string)$booking['receipt_file'], PATHINFO_EXTENSION));
$isPdfReceipt = ($receiptExt === 'pdf');
$statusClass = match ($booking['booking_status']) {
    'Confirmed' => 'status-tag--confirmed',
    'Rejected'  => 'status-tag--rejected',
    'Cancelled' => 'status-tag--cancelled',
    default     => 'status-tag--pending',
};
$payClass = match ($booking['payment_status']) {
    'Verified' => 'status-tag--confirmed',
    'Rejected' => 'status-tag--rejected',
    default    => 'status-tag--pending',
};
?>

<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
  <div>
    <a href="bookings.php" style="font-size:13.5px;color:var(--forest);text-decoration:underline;">← Back to Bookings</a>
    <h2 style="font-size:22px;margin-top:6px;" class="tabular-nums"><?php echo e($booking['booking_uid']); ?></h2>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <span class="status-tag <?php echo $statusClass; ?>">Booking: <?php echo e($booking['booking_status']); ?></span>
    <span class="status-tag <?php echo $payClass; ?>">Payment: <?php echo e($booking['payment_status']); ?></span>
  </div>
</div>

<div class="admin-grid-2">
  <div>
    <div class="admin-card">
      <div class="admin-card-header">
        <h3 class="admin-card-title">Guest &amp; Stay Summary</h3>
      </div>
      <div class="admin-card-body">
        <ul class="summary-rows">
          <li><span>Customer Name</span><strong><?php echo e($booking['customer_name']); ?></strong></li>
          <li><span>Email Address</span><strong><?php echo e($booking['email']); ?></strong></li>
          <li><span>Phone Number</span><strong class="tabular-nums"><?php echo e($booking['phone']); ?></strong></li>
          <li><span>State</span><strong><?php echo e($booking['state']); ?></strong></li>
          <li><span>Address</span><strong><?php echo e($booking['address']); ?></strong></li>
          <li><span>Room</span><strong><?php echo e($booking['room_name']); ?> (Room <?php echo e($booking['room_number']); ?> · <?php echo e($booking['room_type']); ?>)</strong></li>
          <li><span>Check-in Date</span><strong class="tabular-nums"><?php echo e($booking['check_in']); ?></strong></li>
          <li><span>Checkout Date</span><strong class="tabular-nums"><?php echo e($booking['check_out']); ?></strong></li>
          <li><span>Duration</span><strong><?php echo e(format_duration_display((int)$booking['duration'], (string)$booking['duration_type'])); ?></strong></li>
          <li><span>Billable Days</span><strong class="tabular-nums"><?php echo (int)$booking['billable_days']; ?> days</strong></li>
          <li><span>Rate Per Day</span><strong class="tabular-nums"><?php echo e(format_naira($booking['price_per_day'])); ?></strong></li>
          <li><span>Total Amount</span><strong class="tabular-nums" style="font-size:18px;color:var(--forest);"><?php echo e(format_naira($booking['total_amount'])); ?></strong></li>
          <li><span>Transaction Reference</span><strong class="tabular-nums"><?php echo e($booking['transaction_reference'] !== '' ? $booking['transaction_reference'] : 'Not provided'); ?></strong></li>
          <li><span>Submitted At</span><strong class="tabular-nums"><?php echo e($booking['created_at']); ?></strong></li>
          <?php if (!empty($booking['verified_at'])): ?>
            <li><span>Reviewed At</span><strong class="tabular-nums"><?php echo e($booking['verified_at']); ?></strong></li>
          <?php endif; ?>
          <?php if (!empty($booking['verified_admin_name'])): ?>
            <li><span>Reviewed By</span><strong><?php echo e($booking['verified_admin_name']); ?></strong></li>
          <?php endif; ?>
        </ul>

        <?php if ($booking['booking_status'] === 'Rejected' && !empty($booking['rejection_reason'])): ?>
          <div class="alert alert--error" style="margin-top:18px;margin-bottom:0;">
            <strong>Recorded Rejection Reason:</strong> <?php echo e($booking['rejection_reason']); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="admin-card">
      <div class="admin-card-header">
        <h3 class="admin-card-title">Payment Receipt Verification</h3>
        <a href="view-receipt.php?booking_id=<?php echo (int)$booking['id']; ?>" target="_blank" rel="noopener" class="btn btn--secondary btn--sm">Open Full Receipt</a>
      </div>
      <div class="admin-card-body">
        <div class="receipt-preview-box">
          <?php if ($isPdfReceipt): ?>
            <iframe src="view-receipt.php?booking_id=<?php echo (int)$booking['id']; ?>" title="Payment Receipt PDF"></iframe>
          <?php else: ?>
            <img src="view-receipt.php?booking_id=<?php echo (int)$booking['id']; ?>" alt="Customer bank transfer receipt">
          <?php endif; ?>
        </div>

        <?php if ($booking['booking_status'] === 'Pending'): ?>
          <div style="display:flex;flex-direction:column;gap:12px;margin-top:22px;">
            <form method="POST" action="booking-details.php?id=<?php echo (int)$booking['id']; ?>" data-confirm="Confirm that bank transfer funds of <?php echo e(format_naira($booking['total_amount'])); ?> have been received?">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="booking_id" value="<?php echo (int)$booking['id']; ?>">
              <input type="hidden" name="decision" value="approve">
              <button type="submit" class="btn btn--primary btn--full">Verify Payment &amp; Approve Booking</button>
            </form>

            <button type="button" class="btn btn--secondary btn--full" style="color:var(--danger);border-color:#E2B4B4;" data-open-modal="reject-booking-modal">
              Reject Booking
            </button>
          </div>
        <?php elseif ($booking['booking_status'] === 'Confirmed'): ?>
          <div class="alert alert--info" style="margin-top:18px;margin-bottom:14px;">
            This reservation is <strong>Confirmed</strong> and payment is verified.
          </div>
          <form method="POST" action="booking-details.php?id=<?php echo (int)$booking['id']; ?>" data-confirm="Cancel confirmed booking <?php echo e($booking['booking_uid']); ?>? This will immediately release the room dates for other guests.">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="booking_id" value="<?php echo (int)$booking['id']; ?>">
            <input type="hidden" name="decision" value="cancel">
            <button type="submit" class="btn btn--secondary btn--full" style="color:var(--danger);border-color:#E2B4B4;">Cancel Confirmed Booking</button>
          </form>
        <?php else: ?>
          <div class="alert alert--info" style="margin-top:18px;margin-bottom:0;">
            This reservation has already been processed (<strong><?php echo e($booking['booking_status']); ?></strong>).
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if ($booking['booking_status'] === 'Pending'): ?>
  <div id="reject-booking-modal" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="reject-modal-title">
    <div class="modal-dialog">
      <h2 id="reject-modal-title" style="font-size:18px;color:var(--danger);margin-bottom:8px;">Reject Booking <?php echo e($booking['booking_uid']); ?></h2>
      <p style="font-size:13.5px;color:var(--slate);margin:0 0 16px;">
        Rejecting this reservation updates payment status to Rejected and immediately releases the room dates for other guests. Please provide a clear reason.
      </p>
      <form method="POST" action="booking-details.php?id=<?php echo (int)$booking['id']; ?>" data-loading-submit>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="booking_id" value="<?php echo (int)$booking['id']; ?>">
        <input type="hidden" name="decision" value="reject">
        <div class="form-group">
          <label for="rejection_reason" class="form-label">Rejection Reason <span class="req">*</span></label>
          <textarea id="rejection_reason" name="rejection_reason" class="form-control" required placeholder="e.g. Payment receipt could not be verified against bank statement."></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px;">
          <button type="button" class="btn btn--secondary btn--sm" data-close-modal>Cancel</button>
          <button type="submit" class="btn btn--primary btn--sm" style="background:var(--danger);border-color:var(--danger);">Confirm Rejection</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
