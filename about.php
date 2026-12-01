<?php
/**
 * Shagalinku Hotel — About Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About Us — Shagalinku Hotel';
$currentPage = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Our Story</span>
    <h1 class="page-title">Hospitality Grounded in Calm &amp; Trust</h1>
    <p class="lead-copy" style="margin-top:10px;">
      Shagalinku Hotel was established to provide travellers, diplomats, and families with serene, reliable accommodation backed by attentive personal service.
    </p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="intro-grid" data-animate>
      <div class="intro-media">
        <img src="assets/images/about-lobby.jpg" alt="Shagalinku Hotel lobby seating lounge">
      </div>
      <div>
        <span class="eyebrow">The Shagalinku Ethos</span>
        <h2 class="section-title">Designed for unhurried stays, from one night to a full calendar month.</h2>
        <p class="lead-copy" style="margin-top:14px;">
          Every room at Shagalinku Hotel pairs natural timber craftsmanship with warm limestone textures, dependable climate control, and quiet acoustics so guests feel settled the moment they arrive.
        </p>
        <p style="color:var(--slate);margin-top:12px;">
          Our reservation system reflects the same clarity: transparent daily rates, instant date-overlap protection, direct bank transfers without hidden fees, and manual verification by our front-desk team.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="section section--white">
  <div class="container" style="max-width:860px;" data-animate>
    <span class="eyebrow">Guest Policies</span>
    <h2 class="section-title" style="margin-bottom:24px;">Frequently Asked Questions</h2>

    <div class="accordion-list">
      <div class="accordion-item is-open">
        <button type="button" class="accordion-trigger" aria-expanded="true">
          <span>What are the standard check-in and checkout times?</span>
          <span class="accordion-icon">+</span>
        </button>
        <div class="accordion-panel">
          <div class="accordion-inner">
            <div class="accordion-content">
              Check-in opens at 2:00 PM and checkout is 12:00 PM. Because checkout dates are exclusive, a room vacated on a given morning becomes available for a new guest arriving that afternoon.
            </div>
          </div>
        </div>
      </div>

      <div class="accordion-item">
        <button type="button" class="accordion-trigger" aria-expanded="false">
          <span>How are 1-calendar-month stays calculated?</span>
          <span class="accordion-icon">+</span>
        </button>
        <div class="accordion-panel">
          <div class="accordion-inner">
            <div class="accordion-content">
              One-calendar-month stays use exact calendar arithmetic rather than a fixed 30-day assumption—for instance, January 15 checks out February 15, and January 31 checks out February 28 (or February 29 in a leap year).
            </div>
          </div>
        </div>
      </div>

      <div class="accordion-item">
        <button type="button" class="accordion-trigger" aria-expanded="false">
          <span>How do I confirm my payment and track my booking?</span>
          <span class="accordion-icon">+</span>
        </button>
        <div class="accordion-panel">
          <div class="accordion-inner">
            <div class="accordion-content">
              After uploading your bank transfer receipt, you receive a unique Booking UID. Visit the Track Booking page anytime and enter both your Booking UID and email address to check verification progress.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
