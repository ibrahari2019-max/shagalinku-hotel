<?php
/**
 * Shagalinku Hotel — Homepage
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$db = get_db();

// Retrieve featured active rooms; fall back to first 3 active rooms if none marked featured
$featuredRooms = [];
$res = $db->query("
    SELECT id, room_name, room_number, room_type, description, facilities, image, price_per_night
    FROM rooms
    WHERE status = 'Active'
    ORDER BY is_featured DESC, id ASC
    LIMIT 3
");
while ($row = $res->fetch_assoc()) {
    $featuredRooms[] = $row;
}

$contactSent = false;
$contactError = '';
$contactValues = ['full_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'home_contact') {
    require_valid_csrf();
    $contactValues['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $contactValues['email']     = trim((string)($_POST['email'] ?? ''));
    $contactValues['phone']     = trim((string)($_POST['phone'] ?? ''));
    $contactValues['subject']   = trim((string)($_POST['subject'] ?? ''));
    $contactValues['message']   = trim((string)($_POST['message'] ?? ''));

    if ($contactValues['full_name'] === '' || !filter_var($contactValues['email'], FILTER_VALIDATE_EMAIL) || $contactValues['subject'] === '' || $contactValues['message'] === '') {
        $contactError = 'Please complete your name, valid email address, subject, and message.';
    } else {
        $stmt = $db->prepare('INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param(
            'sssss',
            $contactValues['full_name'],
            $contactValues['email'],
            $contactValues['phone'],
            $contactValues['subject'],
            $contactValues['message']
        );
        $stmt->execute();
        $stmt->close();
        $contactSent = true;
        $contactValues = ['full_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
    }
}

$pageTitle = 'Shagalinku Hotel — Experience Comfort. Enjoy Every Moment.';
$currentPage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <div class="container">
    <div class="hero-grid">
      <div>
        <span class="eyebrow hero-stagger-1">Shagalinku Hospitality</span>
        <h1 class="hero-headline hero-stagger-1">Experience Comfort. Enjoy Every Moment.</h1>
        <p class="hero-subcopy hero-stagger-2">
          Discover a welcoming stay designed around comfort, convenience, and exceptional hospitality. Reserve your preferred suite online in minutes with transparent daily rates and direct bank transfer confirmation.
        </p>
        <div class="hero-cta-group hero-stagger-3">
          <a href="rooms.php" class="btn btn--primary btn--lg">Explore Rooms</a>
          <a href="booking.php" class="btn btn--secondary btn--lg">Book Your Stay</a>
        </div>

        <div class="hero-meta-strip hero-stagger-3">
          <div>
            <span class="hero-meta-label">Standard Nightly Rate</span>
            <span class="hero-meta-value tabular-nums">From ₦30,000 / night</span>
          </div>
          <div>
            <span class="hero-meta-label">Flexible Stay Plans</span>
            <span class="hero-meta-value">1 Day to 1 Calendar Month</span>
          </div>
          <div>
            <span class="hero-meta-label">Instant Lookup</span>
            <span class="hero-meta-value"><a href="track-booking.php" style="text-decoration:underline;color:var(--forest);">Track with Booking UID</a></span>
          </div>
        </div>
      </div>

      <div class="hero-media">
        <div class="hero-image-wrap hero-image-reveal">
          <img src="assets/images/hero-exterior.jpg" alt="Shagalinku Hotel courtyard architecture at golden hour">
        </div>
        <div class="hero-caption-bar">
          <span>Main Courtyard &amp; Guest Residences</span>
          <span>Check-in 2:00 PM · 24/7 Concierge</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section section--white">
  <div class="container">
    <div class="intro-grid" data-animate>
      <div class="intro-media">
        <img src="assets/images/about-lobby.jpg" alt="Shagalinku Hotel lobby lounge and travertine reception desk">
      </div>
      <div>
        <span class="eyebrow">Welcome to Shagalinku Hotel</span>
        <h2 class="section-title">Calm architecture, attentive service, and rest without compromise.</h2>
        <p class="lead-copy" style="margin-top:16px;">
          From crisp cotton bedding and acoustic privacy to flexible short and extended monthly stays, every detail at Shagalinku Hotel is shaped around unhurried comfort.
        </p>
        <ul class="intro-points">
          <li><span>Direct Reservation</span><strong>No Account Required</strong></li>
          <li><span>Payment Method</span><strong>Bank Transfer &amp; Receipt Upload</strong></li>
          <li><span>Booking Protection</span><strong>Real-Time Room Locking</strong></li>
        </ul>
        <a href="about.php" class="btn btn--secondary">Learn More About Us</a>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header" data-animate>
      <div>
        <span class="eyebrow">Curated Accommodations</span>
        <h2 class="section-title">Featured Rooms &amp; Suites</h2>
      </div>
      <a href="rooms.php" class="btn btn--secondary">View All Rooms</a>
    </div>

    <?php if (empty($featuredRooms)): ?>
      <div class="empty-state">
        <h3>Rooms are currently being updated</h3>
        <p>Please check back shortly or contact our reception desk for direct assistance.</p>
        <a href="contact.php" class="btn btn--primary">Contact Reception</a>
      </div>
    <?php else: ?>
      <div class="rooms-grid" data-stagger>
        <?php foreach ($featuredRooms as $room): ?>
          <?php $facilityPreview = array_slice(parse_facilities((string)$room['facilities']), 0, 4); ?>
          <article class="room-card">
            <div class="media-frame">
              <img src="<?php echo e(room_image_src($room['image'])); ?>" alt="<?php echo e($room['room_name']); ?>">
            </div>
            <div class="room-card-body">
              <div class="room-meta-line">
                <?php echo e($room['room_type']); ?> · Room <?php echo e($room['room_number']); ?>
              </div>
              <h3 class="room-card-title"><?php echo e($room['room_name']); ?></h3>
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

<section class="section section--white">
  <div class="container">
    <div class="section-header" data-animate>
      <div>
        <span class="eyebrow">The Shagalinku Standard</span>
        <h2 class="section-title">Why Guests Choose Shagalinku Hotel</h2>
      </div>
    </div>

    <div class="pillars-grid" data-stagger>
      <div class="pillar-item">
        <div class="pillar-num">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
          <span>01. Quiet Comfort</span>
        </div>
        <h3>Restful Interiors</h3>
        <p>Thoughtful acoustic insulation, natural wood finishes, and supportive bedding tailored for deep rest.</p>
      </div>

      <div class="pillar-item">
        <div class="pillar-num">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <span>02. Calendar Accuracy</span>
        </div>
        <h3>Flexible Durations</h3>
        <p>Book from a single night up to a true calendar month with transparent daily pricing and automatic checkout dates.</p>
      </div>

      <div class="pillar-item">
        <div class="pillar-num">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <span>03. Guaranteed Dates</span>
        </div>
        <h3>Zero Double-Booking</h3>
        <p>Every reservation validates date availability inside a locked database check so your chosen room stays yours.</p>
      </div>

      <div class="pillar-item">
        <div class="pillar-num">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span>04. Effortless Tracking</span>
        </div>
        <h3>No Account Needed</h3>
        <p>Reserve without creating a password and track your payment verification anytime using your unique Booking UID.</p>
      </div>
    </div>
  </div>
</section>

<section id="contact" class="section">
  <div class="container">
    <div class="contact-grid" data-animate>
      <div>
        <span class="eyebrow">Direct Hospitality Desk</span>
        <h2 class="section-title">Questions before you arrive?</h2>
        <p class="lead-copy" style="margin-top:14px;">
          Our reception team is available daily to assist with extended corporate stays, arrival logistics, or reservation inquiries.
        </p>

        <ul class="contact-info-list">
          <li>
            <span class="contact-info-label">Hotel Address</span>
            <span class="contact-info-value">14 Ahmadu Bello Way, Hospitality District</span>
          </li>
          <li>
            <span class="contact-info-label">Reservations Email</span>
            <span class="contact-info-value">reservations@shagalinkuhotel.com</span>
          </li>
          <li>
            <span class="contact-info-label">Telephone</span>
            <span class="contact-info-value tabular-nums">+234 (0) 800 742 4254</span>
          </li>
        </ul>
      </div>

      <div class="panel">
        <h3 class="panel-title">Send Us a Message</h3>
        <?php if ($contactSent): ?>
          <div class="alert alert--success">Thank you for contacting Shagalinku Hotel. Our guest relations desk has received your inquiry and will respond shortly.</div>
        <?php elseif ($contactError !== ''): ?>
          <div class="alert alert--error"><?php echo e($contactError); ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php#contact" class="form-grid" data-loading-submit>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="form_action" value="home_contact">
          <div class="form-group">
            <label for="home_full_name" class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" id="home_full_name" name="full_name" class="form-control" required value="<?php echo e($contactValues['full_name']); ?>">
          </div>
          <div class="form-group">
            <label for="home_email" class="form-label">Email Address <span class="req">*</span></label>
            <input type="email" id="home_email" name="email" class="form-control" required value="<?php echo e($contactValues['email']); ?>">
          </div>
          <div class="form-group">
            <label for="home_phone" class="form-label">Phone Number</label>
            <input type="tel" id="home_phone" name="phone" class="form-control" value="<?php echo e($contactValues['phone']); ?>">
          </div>
          <div class="form-group">
            <label for="home_subject" class="form-label">Subject <span class="req">*</span></label>
            <input type="text" id="home_subject" name="subject" class="form-control" required value="<?php echo e($contactValues['subject']); ?>">
          </div>
          <div class="form-group form-group--full">
            <label for="home_message" class="form-label">Message <span class="req">*</span></label>
            <textarea id="home_message" name="message" class="form-control" required><?php echo e($contactValues['message']); ?></textarea>
          </div>
          <div class="form-group form-group--full">
            <button type="submit" class="btn btn--primary">Send Inquiry</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
