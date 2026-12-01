<?php
/**
 * Public Site Header — Shagalinku Hotel
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Shagalinku Hotel — Experience Comfort. Enjoy Every Moment.';
$pageDescription = $pageDescription ?? 'Discover a welcoming stay at Shagalinku Hotel, designed around comfort, convenience, and exceptional hospitality.';
$currentPage = $currentPage ?? 'home';
$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($pageTitle); ?></title>
  <meta name="description" content="<?php echo e($pageDescription); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/animations.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand-wordmark">Shagalinku Hotel</a>

      <nav class="main-nav" aria-label="Primary Navigation">
        <a href="index.php" class="nav-link <?php echo $currentPage === 'home' ? 'is-active' : ''; ?>">Home</a>
        <a href="rooms.php" class="nav-link <?php echo $currentPage === 'rooms' ? 'is-active' : ''; ?>">Rooms</a>
        <a href="about.php" class="nav-link <?php echo $currentPage === 'about' ? 'is-active' : ''; ?>">About</a>
        <a href="contact.php" class="nav-link <?php echo $currentPage === 'contact' ? 'is-active' : ''; ?>">Contact</a>
        <a href="track-booking.php" class="nav-link <?php echo $currentPage === 'track' ? 'is-active' : ''; ?>">Track Booking</a>
      </nav>

      <div class="header-actions">
        <a href="booking.php" class="btn btn--primary btn--sm">Book a Room</a>
        <button
          type="button"
          id="mobile-menu-open"
          class="mobile-menu-btn"
          aria-label="Open navigation menu"
          aria-expanded="false"
          aria-controls="mobile-drawer"
        >
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
      </div>
    </div>
  </header>

  <div id="mobile-drawer" class="mobile-drawer" aria-hidden="true" role="dialog" aria-label="Mobile Navigation">
    <div class="mobile-drawer-panel">
      <div>
        <div class="mobile-drawer-header">
          <span class="brand-wordmark">Shagalinku Hotel</span>
          <button type="button" id="mobile-menu-close" class="mobile-menu-btn" style="display:inline-flex;" aria-label="Close navigation menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>
        <nav class="mobile-drawer-nav" aria-label="Mobile Navigation Links">
          <a href="index.php" class="<?php echo $currentPage === 'home' ? 'is-active' : ''; ?>">Home</a>
          <a href="rooms.php" class="<?php echo $currentPage === 'rooms' ? 'is-active' : ''; ?>">Rooms</a>
          <a href="about.php" class="<?php echo $currentPage === 'about' ? 'is-active' : ''; ?>">About</a>
          <a href="contact.php" class="<?php echo $currentPage === 'contact' ? 'is-active' : ''; ?>">Contact</a>
          <a href="track-booking.php" class="<?php echo $currentPage === 'track' ? 'is-active' : ''; ?>">Track Booking</a>
        </nav>
      </div>
      <a href="booking.php" class="btn btn--primary btn--full">Book a Room</a>
    </div>
  </div>

  <?php if (!empty($flashes)): ?>
    <script id="server-flash-data" type="application/json"><?php echo json_encode($flashes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?></script>
  <?php endif; ?>
  <main>
