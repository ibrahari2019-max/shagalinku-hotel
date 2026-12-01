<?php
/**
 * Shagalinku Hotel — Admin Add Room
 */

declare(strict_types=1);

$adminPage = 'add-room';
$adminPageTitle = 'Add New Room';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$errors = [];
$form = [
    'room_name'       => '',
    'room_number'     => '',
    'room_type'       => 'Deluxe Room',
    'description'     => '',
    'facilities'      => 'King Bed, High-Speed Wi-Fi, Smart TV, Air Conditioning, Daily Housekeeping',
    'price_per_night' => '30000',
    'is_featured'     => 0,
    'status'          => 'Active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $form['room_name']       = trim((string)($_POST['room_name'] ?? ''));
    $form['room_number']     = trim((string)($_POST['room_number'] ?? ''));
    $form['room_type']       = trim((string)($_POST['room_type'] ?? ''));
    $form['description']     = trim((string)($_POST['description'] ?? ''));
    $form['facilities']      = trim((string)($_POST['facilities'] ?? ''));
    $form['price_per_night'] = trim((string)($_POST['price_per_night'] ?? '30000'));
    $form['is_featured']     = isset($_POST['is_featured']) ? 1 : 0;
    $form['status']          = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    if ($form['room_name'] === '') $errors[] = 'Room name is required.';
    if ($form['room_number'] === '') $errors[] = 'Room number is required.';
    if ($form['room_type'] === '') $errors[] = 'Room type is required.';
    if ($form['description'] === '') $errors[] = 'Room description is required.';
    if ($form['facilities'] === '') $errors[] = 'Room facilities list is required.';

    $price = filter_var($form['price_per_night'], FILTER_VALIDATE_FLOAT);
    if ($price === false || $price <= 0) {
        $errors[] = 'Price per night must be a valid positive amount.';
    }

    // Check duplicate room_number
    if (empty($errors)) {
        $chk = $db->prepare('SELECT id FROM rooms WHERE room_number = ? LIMIT 1');
        $chk->bind_param('s', $form['room_number']);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            $errors[] = 'A room with this room number already exists.';
        }
        $chk->close();
    }

    $imagePath = 'assets/images/room-executive-suite.jpg';
    if (empty($errors) && isset($_FILES['room_image']) && ($_FILES['room_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $uploaded = validate_and_save_upload(
                $_FILES['room_image'],
                __DIR__ . '/../uploads/rooms',
                get_room_image_allowed_map(),
                MAX_ROOM_IMAGE_BYTES
            );
            $imagePath = 'uploads/rooms/' . $uploaded['filename'];
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $priceFloat = round((float)$price, 2);
        $stmt = $db->prepare('
            INSERT INTO rooms (room_name, room_number, room_type, description, facilities, image, price_per_night, is_featured, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->bind_param(
            'ssssssdis',
            $form['room_name'],
            $form['room_number'],
            $form['room_type'],
            $form['description'],
            $form['facilities'],
            $imagePath,
            $priceFloat,
            $form['is_featured'],
            $form['status']
        );
        $stmt->execute();
        $newRoomId = (int)$db->insert_id;
        $stmt->close();

        // Add primary image to room_images gallery
        $stmtImg = $db->prepare('INSERT INTO room_images (room_id, image_path, caption, sort_order) VALUES (?, ?, ?, 1)');
        $stmtImg->bind_param('iss', $newRoomId, $imagePath, $form['room_name']);
        $stmtImg->execute();
        $stmtImg->close();

        log_admin_action($db, (int)$adminUser['id'], 'ROOM_CREATED', null, "Added room {$form['room_name']} (#{$form['room_number']}).");
        set_flash('success', "Room {$form['room_name']} created successfully.");
        header('Location: rooms.php');
        exit;
    }
}
?>

<div class="admin-card" style="max-width:860px;">
  <div class="admin-card-header">
    <h2 class="admin-card-title">Room Details &amp; Photography</h2>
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

    <form method="POST" action="add-room.php" enctype="multipart/form-data" class="form-grid" data-loading-submit>
      <?php echo csrf_field(); ?>

      <div class="form-group">
        <label for="room_name" class="form-label">Room Name <span class="req">*</span></label>
        <input type="text" id="room_name" name="room_name" class="form-control" required value="<?php echo e($form['room_name']); ?>" placeholder="e.g. Presidential Garden Suite">
      </div>

      <div class="form-group">
        <label for="room_number" class="form-label">Room Number <span class="req">*</span></label>
        <input type="text" id="room_number" name="room_number" class="form-control tabular-nums" required value="<?php echo e($form['room_number']); ?>" placeholder="e.g. 301">
      </div>

      <div class="form-group">
        <label for="room_type" class="form-label">Room Type <span class="req">*</span></label>
        <input type="text" id="room_type" name="room_type" class="form-control" required value="<?php echo e($form['room_type']); ?>" placeholder="Executive Suite / Deluxe Room / Standard Room">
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
        <label for="room_image" class="form-label">Room Photograph (JPG, PNG, WEBP, max 5MB)</label>
        <input type="file" id="room_image" name="room_image" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="padding:8px;">
      </div>

      <div class="form-group">
        <label for="status" class="form-label">Initial Status</label>
        <select id="status" name="status" class="form-control">
          <option value="Active" <?php echo $form['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
          <option value="Inactive" <?php echo $form['status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
      </div>

      <div class="form-group form-group--full">
        <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer;">
          <input type="checkbox" name="is_featured" value="1" <?php echo $form['is_featured'] ? 'checked' : ''; ?>>
          <span>Feature this room on the homepage</span>
        </label>
      </div>

      <div class="form-group form-group--full">
        <button type="submit" class="btn btn--primary">Create Room</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
