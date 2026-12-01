<?php
/**
 * Shagalinku Hotel — Contact Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$db = get_db();
$sent = false;
$errorMsg = '';
$values = ['full_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $values['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $values['email']     = trim((string)($_POST['email'] ?? ''));
    $values['phone']     = trim((string)($_POST['phone'] ?? ''));
    $values['subject']   = trim((string)($_POST['subject'] ?? ''));
    $values['message']   = trim((string)($_POST['message'] ?? ''));

    if ($values['full_name'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL) || $values['subject'] === '' || $values['message'] === '') {
        $errorMsg = 'Please fill in your name, a valid email address, subject, and message.';
    } else {
        $stmt = $db->prepare('INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $values['full_name'], $values['email'], $values['phone'], $values['subject'], $values['message']);
        $stmt->execute();
        $stmt->close();
        $sent = true;
        $values = ['full_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
    }
}

$pageTitle = 'Contact Us — Shagalinku Hotel';
$currentPage = 'contact';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Guest Relations</span>
    <h1 class="page-title">Contact Shagalinku Hotel</h1>
    <p class="lead-copy" style="margin-top:8px;">
      Speak with our hospitality desk for corporate bookings, airport transfers, or special stay requests.
    </p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="contact-grid">
      <div>
        <h2 class="section-title" style="font-size:24px;">Hotel Reception &amp; Reservations</h2>
        <ul class="contact-info-list">
          <li>
            <span class="contact-info-label">Location</span>
            <span class="contact-info-value">14 Ahmadu Bello Way, Hospitality District</span>
          </li>
          <li>
            <span class="contact-info-label">Reservations Email</span>
            <span class="contact-info-value">reservations@shagalinkuhotel.com</span>
          </li>
          <li>
            <span class="contact-info-label">Front Desk Telephone</span>
            <span class="contact-info-value tabular-nums">+234 (0) 800 742 4254</span>
          </li>
          <li>
            <span class="contact-info-label">Reception Hours</span>
            <span class="contact-info-value">Open 24 Hours Daily</span>
          </li>
        </ul>
      </div>

      <div class="panel">
        <h2 class="panel-title">Send a Direct Inquiry</h2>
        <?php if ($sent): ?>
          <div class="alert alert--success">Your message has been delivered to Shagalinku Hotel Guest Relations. We will reply shortly.</div>
        <?php elseif ($errorMsg !== ''): ?>
          <div class="alert alert--error"><?php echo e($errorMsg); ?></div>
        <?php endif; ?>

        <form method="POST" action="contact.php" class="form-grid" data-loading-submit>
          <?php echo csrf_field(); ?>
          <div class="form-group">
            <label for="contact_name" class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" id="contact_name" name="full_name" class="form-control" required value="<?php echo e($values['full_name']); ?>">
          </div>
          <div class="form-group">
            <label for="contact_email" class="form-label">Email Address <span class="req">*</span></label>
            <input type="email" id="contact_email" name="email" class="form-control" required value="<?php echo e($values['email']); ?>">
          </div>
          <div class="form-group">
            <label for="contact_phone" class="form-label">Phone Number</label>
            <input type="tel" id="contact_phone" name="phone" class="form-control" value="<?php echo e($values['phone']); ?>">
          </div>
          <div class="form-group">
            <label for="contact_subject" class="form-label">Subject <span class="req">*</span></label>
            <input type="text" id="contact_subject" name="subject" class="form-control" required value="<?php echo e($values['subject']); ?>">
          </div>
          <div class="form-group form-group--full">
            <label for="contact_message" class="form-label">Message <span class="req">*</span></label>
            <textarea id="contact_message" name="message" class="form-control" required><?php echo e($values['message']); ?></textarea>
          </div>
          <div class="form-group form-group--full">
            <button type="submit" class="btn btn--primary">Submit Message</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
