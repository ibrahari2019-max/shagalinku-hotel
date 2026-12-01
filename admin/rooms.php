<?php
/**
 * Shagalinku Hotel — Admin Room Management
 */

declare(strict_types=1);

$adminPage = 'rooms';
$adminPageTitle = 'Room Management';
require_once __DIR__ . '/../includes/admin-sidebar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    require_valid_csrf();
    $roomId = (int)($_POST['room_id'] ?? 0);
    $newStatus = ($_POST['new_status'] ?? '') === 'Active' ? 'Active' : 'Inactive';

    $stmt = $db->prepare('SELECT id, room_name, room_number FROM rooms WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $roomId);
    $stmt->execute();
    $roomRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($roomRow) {
        $upd = $db->prepare('UPDATE rooms SET status = ? WHERE id = ?');
        $upd->bind_param('si', $newStatus, $roomId);
        $upd->execute();
        $upd->close();

        $actionCode = $newStatus === 'Active' ? 'ROOM_REACTIVATED' : 'ROOM_DEACTIVATED';
        log_admin_action($db, (int)$adminUser['id'], $actionCode, null, "Room {$roomRow['room_name']} (#{$roomRow['room_number']}) set to {$newStatus}.");
        set_flash('success', "Room {$roomRow['room_name']} is now {$newStatus}.");
    }
    header('Location: rooms.php');
    exit;
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT r.*, (SELECT COUNT(*) FROM bookings b WHERE b.room_id = r.id) AS total_bookings FROM rooms r WHERE 1=1";
$types = '';
$params = [];

if ($statusFilter === 'Active' || $statusFilter === 'Inactive') {
    $sql .= " AND r.status = ?";
    $types .= 's';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= " AND (r.room_name LIKE ? OR r.room_number LIKE ? OR r.room_type LIKE ?)";
    $like = '%' . $search . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY r.id ASC";

$stmt = $db->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
$rooms = [];
while ($row = $res->fetch_assoc()) {
    $rooms[] = $row;
}
$stmt->close();
?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2 class="admin-card-title">Hotel Rooms &amp; Suites</h2>
    <a href="add-room.php" class="btn btn--primary btn--sm">Add New Room</a>
  </div>

  <form method="GET" action="rooms.php" class="filter-bar">
    <div class="form-group">
      <label for="room_q" class="form-label">Search Room</label>
      <input type="text" id="room_q" name="q" class="form-control" value="<?php echo e($search); ?>" placeholder="Name, number, or type">
    </div>
    <div class="form-group" style="max-width:200px;">
      <label for="room_status" class="form-label">Status</label>
      <select id="room_status" name="status" class="form-control">
        <option value="">All Statuses</option>
        <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
        <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>
    <button type="submit" class="btn btn--secondary btn--sm">Filter</button>
    <?php if ($search !== '' || $statusFilter !== ''): ?>
      <a href="rooms.php" class="btn btn--secondary btn--sm">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (empty($rooms)): ?>
    <div class="admin-card-body">
      <p style="margin:0;color:var(--slate);">No rooms match your filter criteria.</p>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Room</th>
            <th>Number</th>
            <th>Type</th>
            <th class="table-num">Rate / Night</th>
            <th class="table-num">Bookings</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rooms as $r): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:12px;">
                  <img src="<?php echo e(room_image_src($r['image'], '../')); ?>" alt="<?php echo e($r['room_name']); ?>" style="width:52px;height:38px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                  <div>
                    <div style="font-weight:600;"><?php echo e($r['room_name']); ?></div>
                    <?php if ((int)$r['is_featured'] === 1): ?>
                      <span style="font-size:11.5px;color:var(--gold-text);font-weight:500;">Featured on Homepage</span>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td class="tabular-nums"><?php echo e($r['room_number']); ?></td>
              <td><?php echo e($r['room_type']); ?></td>
              <td class="table-num"><?php echo e(format_naira($r['price_per_night'])); ?></td>
              <td class="table-num"><?php echo (int)$r['total_bookings']; ?></td>
              <td>
                <span class="status-tag <?php echo $r['status'] === 'Active' ? 'status-tag--active' : 'status-tag--inactive'; ?>">
                  <?php echo e($r['status']); ?>
                </span>
              </td>
              <td>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <a href="edit-room.php?id=<?php echo (int)$r['id']; ?>" class="btn btn--secondary btn--sm">Edit</a>
                  <form
                    method="POST"
                    action="rooms.php"
                    data-confirm="<?php echo $r['status'] === 'Active' ? 'Deactivating this room hides it from public booking while preserving all historical records. Continue?' : 'Reactivate this room so guests can book it again?'; ?>"
                  >
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="room_id" value="<?php echo (int)$r['id']; ?>">
                    <input type="hidden" name="new_status" value="<?php echo $r['status'] === 'Active' ? 'Inactive' : 'Active'; ?>">
                    <button type="submit" class="btn btn--secondary btn--sm">
                      <?php echo $r['status'] === 'Active' ? 'Deactivate' : 'Reactivate'; ?>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
