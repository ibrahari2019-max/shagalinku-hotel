<?php
/**
 * Public Site Footer — Shagalinku Hotel
 */

declare(strict_types=1);
?>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="footer-brand">Shagalinku Hotel</div>
          <p class="footer-copy">
            Thoughtfully designed suites, calm hospitality, and attentive service for leisure guests and business travellers.
          </p>
        </div>

        <div>
          <h3 class="footer-heading">Explore</h3>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="rooms.php">Rooms &amp; Suites</a></li>
            <li><a href="about.php">About the Hotel</a></li>
            <li><a href="contact.php">Contact Us</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">Reservations</h3>
          <ul class="footer-links">
            <li><a href="booking.php">Book a Room</a></li>
            <li><a href="track-booking.php">Track Booking</a></li>
            <li><a href="admin/login.php">Staff Portal</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">Guest Relations</h3>
          <ul class="footer-links">
            <li>14 Ahmadu Bello Way, Kano / Abuja Hospitality District</li>
            <li>reservations@shagalinkuhotel.com</li>
            <li class="tabular-nums">+234 (0) 800 742 4254</li>
            <li>Check-in: 2:00 PM · Checkout: 12:00 PM</li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; <?php echo gmdate('Y'); ?> Shagalinku Hotel. All rights reserved.</span>
        <a href="track-booking.php">Verify Reservation Status</a>
      </div>
    </div>
  </footer>

  <script src="assets/js/main.js"></script>
  <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptPath): ?>
      <script src="<?php echo e($scriptPath); ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
