<?php
/**
 * Shagalinku Hotel — Rooms Listing Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$db = get_db();
$selectedType = trim((string)($_GET['type'] ?? ''));

// Fetch distinct active room types
$types = [];
$typeRes = $db->query("SELECT DISTINCT room_type FROM rooms WHERE status = 'Active' ORDER BY room_type ASC");
while ($row = $typeRes->fetch_assoc()) {
    $types[] = $row['room_type'];
}

$today = date('Y-m-d');

if ($selectedType !== '') {
    $stmt = $db->prepare("
        SELECT r.*,
               (SELECT COUNT(*) FROM bookings b
                WHERE b.room_id = r.id
                  AND b.booking_status IN ('Pending', 'Confirmed')
                  AND b.check_in <= ?
                  AND b.check_out > ?) AS occupied_today
        FROM rooms r
        WHERE r.status = 'Active' AND r.room_type = ?
        ORDER BY r.id ASC
    ");
    $stmt->bind_param('sss', $today, $today, $selectedType);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $stmt = $db->prepare("
        SELECT r.*,
               (SELECT COUNT(*) FROM bookings b
                WHERE b.room_id = r.id
                  AND b.booking_status IN ('Pending', 'Confirmed')
                  AND b.check_in <= ?
                  AND b.check_out > ?) AS occupied_today
        FROM rooms r
        WHERE r.status = 'Active'
        ORDER BY r.is_featured DESC, r.id ASC
    ");
    $stmt->bind_param('ss', $today, $today);
    $stmt->execute();
    $res = $stmt->get_result();
}

$rooms = [];
while ($row = $res->fetch_assoc()) {
    $rooms[] = $row;
}
$stmt->close();

$pageTitle = 'Rooms & Suites — Shagalinku Hotel';
$currentPage = 'rooms';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Accommodations</span>
    <h1 class="page-title">Rooms &amp; Suites</h1>
    <p class="lead-copy" style="margin-top:10px;">
      Every active residence at Shagalinku Hotel is prepared with crisp linens, high-speed internet, and peaceful interior finishes.
    </p>

    <?php if (!empty($types)): ?>
      <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:24px;">
        <a href="rooms.php" class="btn btn--sm <?php echo $selectedType === '' ? 'btn--primary' : 'btn--secondary'; ?>">All Categories</a>
        <?php foreach ($types as $t): ?>
          <a href="rooms.php?type=<?php echo urlencode($t); ?>" class="btn btn--sm <?php echo $selectedType === $t ? 'btn--primary' : 'btn--secondary'; ?>">
            <?php echo e($t); ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (empty($rooms)): ?>
      <div class="empty-state">
        <h3>No rooms found in this category</h3>
        <p>Try viewing all room categories or reach out to our reservations desk.</p>
        <a href="rooms.php" class="btn btn--primary">Show All Active Rooms</a>
      </div>
    <?php else: ?>
      <div class="rooms-grid" data-stagger>
        <?php foreach ($rooms as $room): ?>
          <?php
            $isOccupiedToday = ((int)$room['occupied_today']) > 0;
            $facilityPreview = array_slice(parse_facilities((string)$room['facilities']), 0, 4);
          ?>
          <article class="room-card">
            <div class="media-frame">
              <img src="<?php echo e(room_image_src($room['image'])); ?>" alt="<?php echo e($room['room_name']); ?>">
            </div>
            <div class="room-card-body">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                <span class="room-meta-line" style="margin:0;"><?php echo e($room['room_type']); ?> · Room <?php echo e($room['room_number']); ?></span>
                <span class="status-tag <?php echo $isOccupiedToday ? 'status-tag--pending' : 'status-tag--confirmed'; ?>">
                  <?php echo $isOccupiedToday ? 'Booked Today' : 'Available Today'; ?>
                </span>
              </div>

              <h2 class="room-card-title"><?php echo e($room['room_name']); ?></h2>
              <p class="room-card-desc"><?php echo e($room['description']); ?></p>
              <div class="room-facilities-line">
                <?php echo e(implode(' · ', $facilityPreview)); ?>
              </div>

              <div class="room-card-footer">
                <div class="room-price tabular-nums">
                  <?php echo e(format_naira($room['price_per_night'])); ?> <span>/ night</span>
                </div>
                <div class="room-card-actions">
                  <a href="room-details.php?id=<?php echo (int)$room['id']; ?>" class="btn btn--secondary btn--sm">View Details</a>
                  <a href="booking.php?room_id=<?php echo (int)$room['id']; ?>" class="btn btn--primary btn--sm">Book Now</a>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
