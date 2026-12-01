<?php
/**
 * Shagalinku Hotel — Room Details Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$db = get_db();
$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT * FROM rooms WHERE id = ? AND status = 'Active' LIMIT 1");
$stmt->bind_param('i', $roomId);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    http_response_code(404);
    $pageTitle = 'Room Not Found — Shagalinku Hotel';
    $currentPage = 'rooms';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="empty-state">
          <h1>Room Not Available</h1>
          <p>The room you requested could not be found or is currently inactive.</p>
          <a href="rooms.php" class="btn btn--primary">Browse Available Rooms</a>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch gallery images
$gallery = [];
$stmtImg = $db->prepare('SELECT image_path, caption FROM room_images WHERE room_id = ? ORDER BY sort_order ASC, id ASC');
$stmtImg->bind_param('i', $roomId);
$stmtImg->execute();
$imgRes = $stmtImg->get_result();
while ($imgRow = $imgRes->fetch_assoc()) {
    $gallery[] = $imgRow;
}
$stmtImg->close();

$primaryImage = room_image_src($room['image']);
if (empty($gallery)) {
    $gallery[] = ['image_path' => $room['image'], 'caption' => $room['room_name']];
}

// Check current and upcoming reserved ranges (without exposing guest PII)
$today = date('Y-m-d');
$stmtAvail = $db->prepare("
    SELECT check_in, check_out
    FROM bookings
    WHERE room_id = ?
      AND booking_status IN ('Pending', 'Confirmed')
      AND check_out > ?
    ORDER BY check_in ASC
    LIMIT 6
");
$stmtAvail->bind_param('is', $roomId, $today);
$stmtAvail->execute();
$availRes = $stmtAvail->get_result();
$upcomingBlocks = [];
$occupiedToday = false;
while ($b = $availRes->fetch_assoc()) {
    $upcomingBlocks[] = $b;
    if ($b['check_in'] <= $today && $b['check_out'] > $today) {
        $occupiedToday = true;
    }
}
$stmtAvail->close();

$facilities = parse_facilities((string)$room['facilities']);
$pageTitle = $room['room_name'] . ' — Shagalinku Hotel';
$currentPage = 'rooms';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section--compact">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a>
      <span>/</span>
      <a href="rooms.php">Rooms</a>
      <span>/</span>
      <span><?php echo e($room['room_name']); ?></span>
    </nav>

    <div class="room-detail-layout">
      <div>
        <div class="gallery-main hero-image-reveal">
          <img id="gallery-main-img" src="<?php echo e($primaryImage); ?>" alt="<?php echo e($room['room_name']); ?>">
        </div>

        <?php if (count($gallery) > 1): ?>
          <div class="gallery-thumbs">
            <?php foreach ($gallery as $idx => $g): ?>
              <?php $src = room_image_src($g['image_path']); ?>
              <button
                type="button"
                class="gallery-thumb <?php echo $idx === 0 ? 'is-active' : ''; ?>"
                data-image="<?php echo e($src); ?>"
                data-alt="<?php echo e($g['caption'] ?: $room['room_name']); ?>"
                aria-label="View <?php echo e($g['caption'] ?: 'room photograph ' . ($idx + 1)); ?>"
              >
                <img src="<?php echo e($src); ?>" alt="<?php echo e($g['caption'] ?: $room['room_name']); ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="panel" style="margin-top:28px;" data-animate>
          <span class="eyebrow"><?php echo e($room['room_type']); ?> · Room <?php echo e($room['room_number']); ?></span>
          <h1 class="page-title" style="margin-bottom:16px;"><?php echo e($room['room_name']); ?></h1>
          <p class="lead-copy" style="max-width:none;"><?php echo nl2br(e($room['description'])); ?></p>

          <h2 style="font-size:18px;margin-top:28px;padding-top:20px;border-top:1px solid var(--border);">Room Facilities</h2>
          <ul class="facilities-list">
            <?php foreach ($facilities as $item): ?>
              <li>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                <span><?php echo e($item); ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <aside class="booking-sidebar-box" data-animate>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;">
          <span style="font-size:13px;color:var(--slate);">Current Status</span>
          <span class="status-tag <?php echo $occupiedToday ? 'status-tag--pending' : 'status-tag--confirmed'; ?>">
            <?php echo $occupiedToday ? 'Occupied Today' : 'Available Today'; ?>
          </span>
        </div>

        <div class="room-price tabular-nums" style="font-size:28px;margin-bottom:6px;">
          <?php echo e(format_naira($room['price_per_night'])); ?> <span>/ night</span>
        </div>
        <p style="font-size:13.5px;color:var(--slate);margin:0 0 20px;">
          Room <?php echo e($room['room_number']); ?> · Exclusive checkout at 12:00 PM on your departure date.
        </p>

        <a href="booking.php?room_id=<?php echo (int)$room['id']; ?>" class="btn btn--primary btn--lg btn--full">Book This Room</a>

        <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--border);">
          <h3 style="font-size:14.5px;margin-bottom:10px;color:var(--forest);">Availability Schedule</h3>
          <?php if (empty($upcomingBlocks)): ?>
            <p style="font-size:13.5px;color:var(--slate);margin:0;">
              Open across all upcoming dates. You can select any check-in date starting today.
            </p>
          <?php else: ?>
            <p style="font-size:13px;color:var(--slate);margin:0 0 10px;">
              Currently reserved windows (guests may check in on an existing checkout date):
            </p>
            <ul class="summary-rows tabular-nums">
              <?php foreach ($upcomingBlocks as $block): ?>
                <li>
                  <span>Reserved</span>
                  <strong><?php echo e($block['check_in']); ?> → <?php echo e($block['check_out']); ?></strong>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
