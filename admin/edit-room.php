<?php
/**
 * Shagalinku Hotel — Admin Edit Room
 */

declare(strict_types=1);

$adminPage = 'rooms';
$adminPageTitle = 'Edit Room';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$roomId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['room_id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM rooms WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $roomId);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    set_flash('error', 'Requested room could not be found.');
    header('Location: rooms.php');
    exit;
}

$errors = [];
$form = $room;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $form['room_name']       = trim((string)($_POST['room_name'] ?? ''));
    $form['room_number']     = trim((string)($_POST['room_number'] ?? ''));
    $form['room_type']       = trim((string)($_POST['room_type'] ?? ''));
    $form['description']     = trim((string)($_POST['description'] ?? ''));
    $form['facilities']      = trim((string)($_POST['facilities'] ?? ''));
    $form['price_per_night'] = trim((string)($_POST['price_per_night'] ?? ''));
    $form['is_featured']     = isset($_POST['is_featured']) ? 1 : 0;
    $form['status']          = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    if ($form['room_name'] === '') $errors[] = 'Room name is required.';
    if ($form['room_number'] === '') $errors[] = 'Room number is required.';
    if ($form['room_type'] === '') $errors[] = 'Room type is required.';
    if ($form['description'] === '') $errors[] = 'Description is required.';
    if ($form['facilities'] === '') $errors[] = 'Facilities list is required.';

    $price = filter_var($form['price_per_night'], FILTER_VALIDATE_FLOAT);
    if ($price === false || $price <= 0) {
        $errors[] = 'Price per night must be a valid positive number.';
    }

    if (empty($errors)) {
        $chk = $db->prepare('SELECT id FROM rooms WHERE room_number = ? AND id <> ? LIMIT 1');
        $chk->bind_param('si', $form['room_number'], $roomId);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            $errors[] = 'Another room already uses this room number.';
        }
        $chk->close();
    }

    $imagePath = (string)$room['image'];
    if (empty($errors) && isset($_FILES['room_image']) && ($_FILES['room_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $uploaded = validate_and_save_upload(
                $_FILES['room_image'],
                __DIR__ . '/../uploads/rooms',
                get_room_image_allowed_map(),
                MAX_ROOM_IMAGE_BYTES
            );
            $imagePath = 'uploads/rooms/' . $uploaded['filename'];

            // Update or insert primary gallery image
            $stmtImg = $db->prepare('INSERT INTO room_images (room_id, image_path, caption, sort_order) VALUES (?, ?, ?, 0)');
            $stmtImg->bind_param('iss', $roomId, $imagePath, $form['room_name']);
            $stmtImg->execute();
            $stmtImg->close();
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $priceFloat = round((float)$price, 2);
        $upd = $db->prepare('
            UPDATE rooms
            SET room_name = ?, room_number = ?, room_type = ?, description = ?, facilities = ?,
                image = ?, price_per_night = ?, is_featured = ?, status = ?
            WHERE id = ?
        ');
        $upd->bind_param(
            'ssssssdisi',
            $form['room_name'],
            $form['room_number'],
            $form['room_type'],
            $form['description'],
            $form['facilities'],
            $imagePath,
            $priceFloat,
            $form['is_featured'],
            $form['status'],
            $roomId
        );
        $upd->execute();
        $upd->close();

        log_admin_action($db, (int)$adminUser['id'], 'ROOM_UPDATED', null, "Updated room {$form['room_name']} (#{$form['room_number']}).");
        set_flash('success', "Room {$form['room_name']} updated successfully.");
        header('Location: rooms.php');
        exit;
    }
}
?>

<div class="admin-card" style="max-width:860px;">
  <div class="admin-card-header">
    <h2 class="admin-card-title">Edit Room: <?php echo e($room['room_name']); ?></h2>
    <a href="rooms.php" class="btn btn--secondary btn--sm">Back to Rooms</a>
  </div>
  <div class="admin-card-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert--error">
        <?php foreach ($errors as $err): ?>
          <div><?php echo e($err); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="edit-room.php?id=<?php echo $roomId; ?>" enctype="multipart/form-data" class="form-grid" data-loading-submit>
      <?php echo csrf_field(); ?>
      <input type="hidden" name="room_id" value="<?php echo $roomId; ?>">

      <div class="form-group">
        <label for="room_name" class="form-label">Room Name <span class="req">*</span></label>
        <input type="text" id="room_name" name="room_name" class="form-control" required value="<?php echo e($form['room_name']); ?>">
      </div>

      <div class="form-group">
        <label for="room_number" class="form-label">Room Number <span class="req">*</span></label>
        <input type="text" id="room_number" name="room_number" class="form-control tabular-nums" required value="<?php echo e($form['room_number']); ?>">
      </div>

      <div class="form-group">
        <label for="room_type" class="form-label">Room Type <span class="req">*</span></label>
        <input type="text" id="room_type" name="room_type" class="form-control" required value="<?php echo e($form['room_type']); ?>">
      </div>

      <div class="form-group">
        <label for="price_per_night" class="form-label">Price Per Night (₦) <span class="req">*</span></label>
        <input type="number" step="0.01" min="1000" id="price_per_night" name="price_per_night" class="form-control tabular-nums" required value="<?php echo e($form['price_per_night']); ?>">
      </div>

      <div class="form-group form-group--full">
        <label for="description" class="form-label">Description <span class="req">*</span></label>
        <textarea id="description" name="description" class="form-control" required><?php echo e($form['description']); ?></textarea>
      </div>

      <div class="form-group form-group--full">
        <label for="facilities" class="form-label">Facilities (comma-separated) <span class="req">*</span></label>
        <input type="text" id="facilities" name="facilities" class="form-control" required value="<?php echo e($form['facilities']); ?>">
      </div>

      <div class="form-group">
        <label for="room_image" class="form-label">Replace Room Photograph</label>
        <input type="file" id="room_image" name="room_image" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="padding:8px;">
        <span class="field-hint">Current photograph shown below. Leave empty to keep existing image.</span>
        <img src="<?php echo e(room_image_src($room['image'], '../')); ?>" alt="<?php echo e($room['room_name']); ?>" style="margin-top:8px;width:160px;height:110px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
      </div>

      <div class="form-group">
        <label for="status" class="form-label">Room Status</label>
        <select id="status" name="status" class="form-control">
          <option value="Active" <?php echo $form['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
          <option value="Inactive" <?php echo $form['status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
      </div>

      <div class="form-group form-group--full">
        <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer;">
          <input type="checkbox" name="is_featured" value="1" <?php echo !empty($form['is_featured']) ? 'checked' : ''; ?>>
          <span>Feature this room on the homepage</span>
        </label>
      </div>

      <div class="form-group form-group--full">
        <button type="submit" class="btn btn--primary">Save Room Changes</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
