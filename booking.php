<?php
/**
 * Shagalinku Hotel — Complete Customer Booking System
 * Uses InnoDB transactions + SELECT ... FOR UPDATE for concurrency-safe availability protection.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

start_secure_session();
$db = get_db();

// Fetch active rooms for selection
$activeRooms = [];
$resRooms = $db->query("SELECT id, room_name, room_number, room_type, price_per_night FROM rooms WHERE status = 'Active' ORDER BY is_featured DESC, id ASC");
while ($r = $resRooms->fetch_assoc()) {
    $activeRooms[(int)$r['id']] = $r;
}

$bankSettings = get_bank_settings($db);
$durationOptions = get_duration_options();
$today = date('Y-m-d');

$requestedRoomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
if ($requestedRoomId <= 0 || !isset($activeRooms[$requestedRoomId])) {
    $requestedRoomId = !empty($activeRooms) ? (int)array_key_first($activeRooms) : 0;
}

$form = [
    'customer_name'         => '',
    'email'                 => '',
    'phone'                 => '',
    'state'                 => '',
    'address'               => '',
    'room_id'               => $requestedRoomId,
    'check_in'              => $today,
    'duration_option'       => '1_day',
    'transaction_reference' => '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $form['customer_name']         = trim((string)($_POST['customer_name'] ?? ''));
    $form['email']                 = trim((string)($_POST['email'] ?? ''));
    $form['phone']                 = trim((string)($_POST['phone'] ?? ''));
    $form['state']                 = trim((string)($_POST['state'] ?? ''));
    $form['address']               = trim((string)($_POST['address'] ?? ''));
    $form['room_id']               = (int)($_POST['room_id'] ?? 0);
    $form['check_in']              = trim((string)($_POST['check_in'] ?? ''));
    $form['duration_option']       = trim((string)($_POST['duration_option'] ?? ''));
    $form['transaction_reference'] = trim((string)($_POST['transaction_reference'] ?? ''));

    if (!$bankSettings) {
        $errors[] = 'Hotel bank transfer details are not yet configured. Bookings are temporarily paused until administration updates bank settings.';
    }
    if ($form['customer_name'] === '' || mb_strlen($form['customer_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($form['phone'] === '' || mb_strlen($form['phone']) < 7) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($form['state'] === '') {
        $errors[] = 'Please enter your state of residence.';
    }
    if ($form['address'] === '') {
        $errors[] = 'Please enter your residential address.';
    }
    if ($form['room_id'] <= 0) {
        $errors[] = 'Please select a valid room.';
    }

    $stay = null;
    try {
        $stay = calculate_checkout_and_days($form['check_in'], $form['duration_option']);
        if ($stay['check_in'] < $today) {
            $errors[] = 'Check-in date cannot be in the past.';
        }
    } catch (InvalidArgumentException $e) {
        $errors[] = $e->getMessage();
    }

    // Validate receipt upload before opening DB transaction
    $uploadedReceipt = null;
    $receiptTargetDir = __DIR__ . '/uploads/receipts';
    if (empty($errors)) {
        try {
            $uploadedReceipt = validate_and_save_upload(
                $_FILES['receipt'] ?? [],
                $receiptTargetDir,
                get_receipt_allowed_map(),
                MAX_RECEIPT_BYTES
            );
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors) && $stay !== null && $uploadedReceipt !== null) {
        $receiptFilename = $uploadedReceipt['filename'];
        $savedSuccessfully = false;
        $finalUid = '';

        try {
            $db->begin_transaction();

            // Lock selected room row to serialize overlapping concurrent bookings
            $stmtRoom = $db->prepare('SELECT id, room_name, price_per_night, status FROM rooms WHERE id = ? LIMIT 1 FOR UPDATE');
            $stmtRoom->bind_param('i', $form['room_id']);
            $stmtRoom->execute();
            $lockedRoom = $stmtRoom->get_result()->fetch_assoc();
            $stmtRoom->close();

            if (!$lockedRoom || $lockedRoom['status'] !== 'Active') {
                throw new RuntimeException('Selected room is inactive or unavailable for booking.');
            }

            // Availability check inside transaction (checkout is exclusive)
            if (!is_room_available($db, (int)$lockedRoom['id'], $stay['check_in'], $stay['check_out'])) {
                throw new RuntimeException('This room has already been reserved for overlapping dates. Please choose different dates or another room.');
            }

            // Server-side authoritative price calculation (never trust browser price)
            $pricePerDay = (float)$lockedRoom['price_per_night'];
            $totalAmount = round($stay['billable_days'] * $pricePerDay, 2);

            $bookingStatus = 'Pending';
            $paymentStatus = 'Pending Verification';
            $inserted = false;

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidateUid = generate_booking_uid();
                try {
                    $stmtIns = $db->prepare("
                        INSERT INTO bookings (
                            booking_uid, customer_name, email, phone, state, address,
                            room_id, check_in, check_out, duration, duration_type,
                            billable_days, price_per_day, total_amount,
                            transaction_reference, receipt_file, booking_status, payment_status
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtIns->bind_param(
                        'ssssssissisiddssss',
                        $candidateUid,
                        $form['customer_name'],
                        $form['email'],
                        $form['phone'],
                        $form['state'],
                        $form['address'],
                        $lockedRoom['id'],
                        $stay['check_in'],
                        $stay['check_out'],
                        $stay['duration'],
                        $stay['duration_type'],
                        $stay['billable_days'],
                        $pricePerDay,
                        $totalAmount,
                        $form['transaction_reference'],
                        $receiptFilename,
                        $bookingStatus,
                        $paymentStatus
                    );
                    $stmtIns->execute();
                    $stmtIns->close();
                    $finalUid = $candidateUid;
                    $inserted = true;
                    break;
                } catch (mysqli_sql_exception $sqlEx) {
                    if ((int)$sqlEx->getCode() === 1062) {
                        // Retry on rare UID collision
                        continue;
                    }
                    throw $sqlEx;
                }
            }

            if (!$inserted) {
                throw new RuntimeException('Unable to generate a unique booking reference. Please try again.');
            }

            $db->commit();
            $savedSuccessfully = true;
        } catch (Throwable $e) {
            try {
                $db->rollback();
            } catch (Throwable $ignore) {}

            // Clean up uploaded receipt on transaction failure
            $orphanPath = $receiptTargetDir . DIRECTORY_SEPARATOR . $receiptFilename;
            if (is_file($orphanPath)) {
                @unlink($orphanPath);
            }

            if ($e instanceof RuntimeException) {
                $errors[] = $e->getMessage();
            } else {
                error_log('Booking submission error: ' . $e->getMessage());
                $errors[] = 'We could not complete your reservation at this moment. Please verify your details and try again.';
            }
        }

        if ($savedSuccessfully) {
            $_SESSION['last_booking_uid'] = $finalUid;
            $_SESSION['last_booking_email'] = $form['email'];
            header('Location: booking-success.php?uid=' . urlencode($finalUid));
            exit;
        }
    }
}

$pageTitle = 'Book a Room — Shagalinku Hotel';
$currentPage = 'rooms';
$extraScripts = ['assets/js/booking.js'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Direct Reservation</span>
    <h1 class="page-title">Reserve Your Stay</h1>
    <p class="lead-copy" style="margin-top:8px;">
      No customer registration required. Select your room and stay duration, transfer the exact total to our hotel bank account, and upload your payment receipt.
    </p>
  </div>
</section>

<section class="section section--compact">
  <div class="container">
    <?php if (empty($activeRooms)): ?>
      <div class="empty-state">
        <h2>No active rooms available</h2>
        <p>All rooms are currently inactive. Please check back later or contact our reception desk.</p>
        <a href="contact.php" class="btn btn--primary">Contact Us</a>
      </div>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert--error" role="alert">
          <strong>Please address the following before submitting:</strong>
          <ul style="margin:8px 0 0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="booking-layout">
        <div>
          <form
            id="booking-form"
            method="POST"
            action="booking.php"
            enctype="multipart/form-data"
            data-availability-url="api/check-availability.php"
            novalidate
          >
            <?php echo csrf_field(); ?>

            <div class="panel">
              <h2 class="panel-title">01. Guest Information</h2>
              <div class="form-grid">
                <div class="form-group">
                  <label for="customer_name" class="form-label">Full Name <span class="req">*</span></label>
                  <input type="text" id="customer_name" name="customer_name" class="form-control" required value="<?php echo e($form['customer_name']); ?>" placeholder="e.g. Amina Bello">
                  <span id="error-customer_name" class="field-error"></span>
                </div>

                <div class="form-group">
                  <label for="email" class="form-label">Email Address <span class="req">*</span></label>
                  <input type="email" id="email" name="email" class="form-control" required value="<?php echo e($form['email']); ?>" placeholder="name@example.com">
                  <span class="field-hint">Required later to track your reservation status.</span>
                  <span id="error-email" class="field-error"></span>
                </div>

                <div class="form-group">
                  <label for="phone" class="form-label">Phone Number <span class="req">*</span></label>
                  <input type="tel" id="phone" name="phone" class="form-control" required value="<?php echo e($form['phone']); ?>" placeholder="+234 800 000 0000">
                  <span id="error-phone" class="field-error"></span>
                </div>

                <div class="form-group">
                  <label for="state" class="form-label">State <span class="req">*</span></label>
                  <input type="text" id="state" name="state" class="form-control" required value="<?php echo e($form['state']); ?>" placeholder="e.g. Kano, Abuja FCT, Lagos">
                  <span id="error-state" class="field-error"></span>
                </div>

                <div class="form-group form-group--full">
                  <label for="address" class="form-label">Residential Address <span class="req">*</span></label>
                  <input type="text" id="address" name="address" class="form-control" required value="<?php echo e($form['address']); ?>" placeholder="Street address and city">
                  <span id="error-address" class="field-error"></span>
                </div>
              </div>
            </div>

            <div class="panel">
              <h2 class="panel-title">02. Room &amp; Stay Duration</h2>

              <div id="availability-feedback" class="alert alert--info" hidden></div>

              <div class="form-grid">
                <div class="form-group form-group--full">
                  <label for="room_id" class="form-label">Selected Room <span class="req">*</span></label>
                  <select id="room_id" name="room_id" class="form-control" required>
                    <?php foreach ($activeRooms as $rm): ?>
                      <option
                        value="<?php echo (int)$rm['id']; ?>"
                        data-price="<?php echo e($rm['price_per_night']); ?>"
                        data-name="<?php echo e($rm['room_name'] . ' (Room ' . $rm['room_number'] . ')'); ?>"
                        <?php echo ((int)$form['room_id'] === (int)$rm['id']) ? 'selected' : ''; ?>
                      >
                        <?php echo e($rm['room_name']); ?> — Room <?php echo e($rm['room_number']); ?> (<?php echo e(format_naira($rm['price_per_night'])); ?>/night)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <span id="error-room_id" class="field-error"></span>
                </div>

                <div class="form-group">
                  <label for="check_in" class="form-label">Check-in Date <span class="req">*</span></label>
                  <input type="date" id="check_in" name="check_in" class="form-control tabular-nums" required min="<?php echo e($today); ?>" value="<?php echo e($form['check_in']); ?>">
                  <span id="error-check_in" class="field-error"></span>
                </div>

                <div class="form-group">
                  <label for="duration_option" class="form-label">Booking Duration <span class="req">*</span></label>
                  <select id="duration_option" name="duration_option" class="form-control" required>
                    <?php foreach ($durationOptions as $key => $opt): ?>
                      <option value="<?php echo e($key); ?>" <?php echo $form['duration_option'] === $key ? 'selected' : ''; ?>>
                        <?php echo e($opt['label']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <span id="error-duration_option" class="field-error"></span>
                </div>

                <div class="form-group form-group--full">
                  <label for="check_out_preview" class="form-label">Calculated Checkout Date (Exclusive)</label>
                  <input type="text" id="check_out_preview" class="form-control tabular-nums" readonly value="">
                  <span class="field-hint">Calendar-month stays use exact calendar arithmetic (e.g., Jan 31 → Feb 28 or Feb 29 in leap years).</span>
                </div>
              </div>
            </div>

            <div class="panel">
              <h2 class="panel-title">03. Bank Transfer &amp; Payment Receipt</h2>

              <?php if (!$bankSettings): ?>
                <div class="alert alert--warning">
                  <strong>Hotel Bank Account Setup Pending:</strong> Bank transfer instructions have not been configured by the hotel administrator yet. Please check back shortly or contact reception before transferring funds.
                </div>
              <?php else: ?>
                <div class="bank-box">
                  <div style="font-size:13px;font-weight:600;color:var(--forest);margin-bottom:10px;">
                    Transfer the exact calculated total to the official Shagalinku Hotel account below:
                  </div>
                  <div class="bank-detail-row">
                    <span>Bank Name</span>
                    <strong><?php echo e($bankSettings['bank_name']); ?></strong>
                  </div>
                  <div class="bank-detail-row">
                    <span>Account Name</span>
                    <strong><?php echo e($bankSettings['account_name']); ?></strong>
                  </div>
                  <div class="bank-detail-row">
                    <span>Account Number</span>
                    <div style="display:flex;align-items:center;gap:10px;">
                      <strong id="hotel-account-number" class="tabular-nums" style="font-size:16px;color:var(--forest);"><?php echo e($bankSettings['account_number']); ?></strong>
                      <button type="button" class="btn btn--secondary btn--sm" data-copy-target="hotel-account-number">Copy</button>
                    </div>
                  </div>
                  <div class="bank-detail-row">
                    <span>Exact Amount to Transfer</span>
                    <strong id="transfer-exact-amount" class="tabular-nums" style="font-size:17px;color:var(--forest);">₦0.00</strong>
                  </div>
                </div>
              <?php endif; ?>

              <div class="form-grid">
                <div class="form-group form-group--full">
                  <label for="transaction_reference" class="form-label">Transaction Reference (Optional)</label>
                  <input type="text" id="transaction_reference" name="transaction_reference" class="form-control" value="<?php echo e($form['transaction_reference']); ?>" placeholder="Bank transfer reference or session ID">
                </div>

                <div class="form-group form-group--full">
                  <label for="receipt" class="form-label">Upload Payment Receipt <span class="req">*</span></label>
                  <div class="upload-zone">
                    <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required>
                    <p id="receipt-file-name" class="field-hint" style="margin:8px 0 0;">Accepted formats: JPG, JPEG, PNG, PDF (maximum size 5MB).</p>
                  </div>
                  <span id="error-receipt" class="field-error"></span>
                  <span class="field-hint">Submitting a receipt initiates manual verification by our reservations team. Your booking remains Pending until verified.</span>
                </div>
              </div>

              <div style="margin-top:24px;">
                <button
                  type="submit"
                  id="booking-submit-btn"
                  class="btn btn--primary btn--lg btn--full"
                  <?php echo !$bankSettings ? 'disabled data-bank-missing="true"' : ''; ?>
                >
                  Submit Booking &amp; Payment Receipt
                </button>
              </div>
            </div>
          </form>
        </div>

        <aside class="summary-card">
          <h2 class="panel-title">Booking Summary</h2>
          <ul class="summary-rows">
            <li><span>Selected Room</span><strong id="summary-room">—</strong></li>
            <li><span>Check-in Date</span><strong id="summary-check-in" class="tabular-nums">—</strong></li>
            <li><span>Checkout Date</span><strong id="summary-check-out" class="tabular-nums">—</strong></li>
            <li><span>Duration</span><strong id="summary-duration">—</strong></li>
            <li><span>Billable Days</span><strong id="summary-days" class="tabular-nums">—</strong></li>
            <li><span>Price Per Day</span><strong id="summary-rate" class="tabular-nums">—</strong></li>
          </ul>
          <div class="summary-total">
            <span class="summary-total-label">Total Amount</span>
            <span id="summary-total" class="summary-total-value tabular-nums">₦0.00</span>
          </div>
          <p class="field-hint" style="margin:14px 0 0;">
            Final pricing and room availability are independently verified by the server when your reservation is submitted.
          </p>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
