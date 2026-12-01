<?php
/**
 * Shagalinku Hotel — Administrator Dashboard
 */

declare(strict_types=1);

$adminPage = 'dashboard';
$adminPageTitle = 'Dashboard Overview';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$stats = get_hotel_stats($db);
$bankSettings = get_bank_settings($db);

// Recent bookings
$recentBookings = [];
$resRecent = $db->query("
    SELECT b.id, b.booking_uid, b.customer_name, b.check_in, b.check_out, b.total_amount,
           b.booking_status, b.payment_status, b.created_at, r.room_name
    FROM bookings b
    INNER JOIN rooms r ON r.id = b.room_id
    ORDER BY b.created_at DESC
    LIMIT 8
");
while ($row = $resRecent->fetch_assoc()) {
    $recentBookings[] = $row;
}

// Recent activity logs
$logs = [];
$resLogs = $db->query("
    SELECT l.action, l.description, l.created_at, a.username
    FROM admin_activity_logs l
    INNER JOIN admins a ON a.id = l.admin_id
    ORDER BY l.created_at DESC
    LIMIT 8
");
while ($row = $resLogs->fetch_assoc()) {
    $logs[] = $row;
}

function admin_status_tag(string $status): string
{
    return match ($status) {
        'Confirmed', 'Verified', 'Active' => 'status-tag--confirmed',
        'Rejected', 'Inactive'            => 'status-tag--rejected',
        'Cancelled'                       => 'status-tag--cancelled',
        default                           => 'status-tag--pending',
    };
}
?>

<?php if (!$bankSettings): ?>
  <div class="alert alert--warning">
    <strong>Action Required:</strong> Hotel bank transfer details are missing. <a href="settings.php" style="text-decoration:underline;font-weight:600;">Configure Bank Settings</a> so customers can submit bookings.
  </div>
<?php endif; ?>

<div class="kpi-grid" data-stagger>
  <div class="kpi-card">
    <div class="kpi-label">Total Rooms</div>
    <div class="kpi-value tabular-nums" data-countup="<?php echo $stats['total_rooms']; ?>"><?php echo $stats['total_rooms']; ?></div>
    <div class="kpi-sub tabular-nums"><?php echo $stats['active_rooms']; ?> Active rooms</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Available Rooms Today</div>
    <div class="kpi-value tabular-nums" data-countup="<?php echo $stats['available_rooms']; ?>"><?php echo $stats['available_rooms']; ?></div>
    <div class="kpi-sub tabular-nums"><?php echo $stats['occupied_rooms']; ?> Occupied today</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Pending Bookings</div>
    <div class="kpi-value tabular-nums" data-countup="<?php echo $stats['pending_bookings']; ?>"><?php echo $stats['pending_bookings']; ?></div>
    <div class="kpi-sub tabular-nums"><?php echo $stats['confirmed_bookings']; ?> Confirmed · <?php echo $stats['rejected_bookings']; ?> Rejected</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Verified Revenue</div>
    <div class="kpi-value tabular-nums" data-countup="<?php echo $stats['verified_revenue']; ?>" data-currency="true"><?php echo e(format_naira($stats['verified_revenue'])); ?></div>
    <div class="kpi-sub">Calculated from verified payments only</div>
  </div>
</div>

<div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:24px;">
  <a href="bookings.php?booking_status=Pending" class="btn btn--primary btn--sm">Review Pending Payments</a>
  <a href="add-room.php" class="btn btn--secondary btn--sm">Add New Room</a>
  <a href="settings.php" class="btn btn--secondary btn--sm">Update Bank Details</a>
</div>

<div class="admin-grid-2">
  <div class="admin-card">
    <div class="admin-card-header">
      <h2 class="admin-card-title">Recent Bookings &amp; Payment Submissions</h2>
      <a href="bookings.php" class="btn btn--secondary btn--sm">View All Bookings</a>
    </div>

    <?php if (empty($recentBookings)): ?>
      <div class="admin-card-body">
        <p style="margin:0;color:var(--slate);">No customer reservations have been submitted yet.</p>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Booking / Guest</th>
              <th>Room</th>
              <th>Stay Dates</th>
              <th class="table-num">Amount</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentBookings as $b): ?>
              <tr>
                <td class="cell-nowrap">
                  <div class="tabular-nums" style="font-weight:600;color:var(--forest);"><?php echo e($b['booking_uid']); ?></div>
                  <div style="font-size:12.5px;color:var(--slate);"><?php echo e($b['customer_name']); ?></div>
                </td>
                <td><?php echo e($b['room_name']); ?></td>
                <td class="tabular-nums cell-nowrap"><?php echo e($b['check_in']); ?> → <?php echo e($b['check_out']); ?></td>
                <td class="table-num"><?php echo e(format_naira($b['total_amount'])); ?></td>
                <td>
                  <span class="status-tag <?php echo admin_status_tag((string)$b['booking_status']); ?>">
                    <?php echo e($b['booking_status']); ?>
                  </span>
                </td>
                <td>
                  <a href="booking-details.php?id=<?php echo (int)$b['id']; ?>" class="btn btn--secondary btn--sm">Inspect</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div>
    <div class="admin-card">
      <div class="admin-card-header">
        <h2 class="admin-card-title">Booking Status Overview</h2>
      </div>
      <div class="admin-card-body">
        <ul class="summary-rows">
          <li><span>Pending Verification</span><strong class="tabular-nums"><?php echo $stats['pending_bookings']; ?></strong></li>
          <li><span>Confirmed Stays</span><strong class="tabular-nums"><?php echo $stats['confirmed_bookings']; ?></strong></li>
          <li><span>Rejected Bookings</span><strong class="tabular-nums"><?php echo $stats['rejected_bookings']; ?></strong></li>
          <li><span>Active Rooms</span><strong class="tabular-nums"><?php echo $stats['active_rooms']; ?> / <?php echo $stats['total_rooms']; ?></strong></li>
        </ul>
      </div>
    </div>

    <div class="admin-card">
      <div class="admin-card-header">
        <h2 class="admin-card-title">Administrative Activity</h2>
      </div>
      <div class="admin-card-body">
        <?php if (empty($logs)): ?>
          <p style="margin:0;color:var(--slate);font-size:13.5px;">No administrative actions recorded yet.</p>
        <?php else: ?>
          <ul class="summary-rows">
            <?php foreach ($logs as $log): ?>
              <li style="flex-direction:column;align-items:flex-start;gap:4px;">
                <div style="display:flex;justify-content:space-between;width:100%;font-size:12.5px;">
                  <strong style="color:var(--forest);"><?php echo e($log['action']); ?></strong>
                  <span class="tabular-nums" style="color:var(--slate);"><?php echo e($log['created_at']); ?></span>
                </div>
                <span style="font-size:13px;color:var(--charcoal);"><?php echo e($log['description']); ?> (by <?php echo e($log['username']); ?>)</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
