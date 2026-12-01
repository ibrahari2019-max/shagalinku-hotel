<?php
/**
 * Shagalinku Hotel — Admin Booking Management List
 */

declare(strict_types=1);

$adminPage = 'bookings';
$adminPageTitle = 'Booking Management';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$search        = trim((string)($_GET['q'] ?? ''));
$bookingStatus = trim((string)($_GET['booking_status'] ?? ''));
$paymentStatus = trim((string)($_GET['payment_status'] ?? ''));
$dateFilter    = trim((string)($_GET['date'] ?? ''));

$sql = "
    SELECT b.*, r.room_name, r.room_number
    FROM bookings b
    INNER JOIN rooms r ON r.id = b.room_id
    WHERE 1=1
";
$types = '';
$params = [];

if ($search !== '') {
    $sql .= " AND (b.booking_uid LIKE ? OR b.customer_name LIKE ? OR b.phone LIKE ? OR b.email LIKE ?)";
    $like = '%' . $search . '%';
    $types .= 'ssss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$allowedBookingStatuses = ['Pending', 'Confirmed', 'Rejected', 'Cancelled'];
if (in_array($bookingStatus, $allowedBookingStatuses, true)) {
    $sql .= " AND b.booking_status = ?";
    $types .= 's';
    $params[] = $bookingStatus;
}

$allowedPaymentStatuses = ['Pending Verification', 'Verified', 'Rejected'];
if (in_array($paymentStatus, $allowedPaymentStatuses, true)) {
    $sql .= " AND b.payment_status = ?";
    $types .= 's';
    $params[] = $paymentStatus;
}

if ($dateFilter !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $sql .= " AND ((b.check_in <= ? AND b.check_out > ?) OR DATE(b.created_at) = ?)";
    $types .= 'sss';
    $params[] = $dateFilter;
    $params[] = $dateFilter;
    $params[] = $dateFilter;
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $db->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
$bookings = [];
while ($row = $res->fetch_assoc()) {
    $bookings[] = $row;
}
$stmt->close();

function booking_tag(string $status): string
{
    return match ($status) {
        'Confirmed', 'Verified' => 'status-tag--confirmed',
        'Rejected'              => 'status-tag--rejected',
        'Cancelled'             => 'status-tag--cancelled',
        default                 => 'status-tag--pending',
    };
}
?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2 class="admin-card-title">All Customer Reservations (<?php echo count($bookings); ?>)</h2>
  </div>

  <form method="GET" action="bookings.php" class="filter-bar">
    <div class="form-group">
      <label for="q" class="form-label">Search UID, Name, or Phone</label>
      <input type="text" id="q" name="q" class="form-control" value="<?php echo e($search); ?>" placeholder="SHG-2026-... or guest name">
    </div>

    <div class="form-group" style="max-width:190px;">
      <label for="booking_status" class="form-label">Booking Status</label>
      <select id="booking_status" name="booking_status" class="form-control">
        <option value="">All Booking Statuses</option>
        <?php foreach ($allowedBookingStatuses as $st): ?>
          <option value="<?php echo e($st); ?>" <?php echo $bookingStatus === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="max-width:210px;">
      <label for="payment_status" class="form-label">Payment Status</label>
      <select id="payment_status" name="payment_status" class="form-control">
        <option value="">All Payment Statuses</option>
        <?php foreach ($allowedPaymentStatuses as $pst): ?>
          <option value="<?php echo e($pst); ?>" <?php echo $paymentStatus === $pst ? 'selected' : ''; ?>><?php echo e($pst); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="max-width:170px;">
      <label for="date" class="form-label">Date</label>
      <input type="date" id="date" name="date" class="form-control tabular-nums" value="<?php echo e($dateFilter); ?>">
    </div>

    <button type="submit" class="btn btn--primary btn--sm">Apply Filters</button>
    <?php if ($search !== '' || $bookingStatus !== '' || $paymentStatus !== '' || $dateFilter !== ''): ?>
      <a href="bookings.php" class="btn btn--secondary btn--sm">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (empty($bookings)): ?>
    <div class="admin-card-body">
      <p style="margin:0;color:var(--slate);">No bookings found matching the selected filters.</p>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Booking UID</th>
            <th>Guest</th>
            <th>Phone</th>
            <th>Room</th>
            <th>Stay Window</th>
            <th class="table-num">Total</th>
            <th>Booking</th>
            <th>Payment</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td class="tabular-nums cell-nowrap" style="font-weight:600;"><?php echo e($b['booking_uid']); ?></td>
              <td>
                <div style="font-weight:500;"><?php echo e($b['customer_name']); ?></div>
                <div style="font-size:12px;color:var(--slate);"><?php echo e($b['email']); ?></div>
              </td>
              <td class="tabular-nums cell-nowrap"><?php echo e($b['phone']); ?></td>
              <td><?php echo e($b['room_name']); ?> (#<?php echo e($b['room_number']); ?>)</td>
              <td class="tabular-nums cell-nowrap"><?php echo e($b['check_in']); ?> → <?php echo e($b['check_out']); ?></td>
              <td class="table-num" style="font-weight:600;"><?php echo e(format_naira($b['total_amount'])); ?></td>
              <td><span class="status-tag <?php echo booking_tag((string)$b['booking_status']); ?>"><?php echo e($b['booking_status']); ?></span></td>
              <td><span class="status-tag <?php echo booking_tag((string)$b['payment_status']); ?>"><?php echo e($b['payment_status']); ?></span></td>
              <td><a href="booking-details.php?id=<?php echo (int)$b['id']; ?>" class="btn btn--secondary btn--sm">View Details</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
