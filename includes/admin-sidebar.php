<?php
/**
 * Admin Dashboard Shell (Sidebar + Top Navigation)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$adminUser = require_admin();
$db = get_db();
$pendingCountRes = $db->query("SELECT COUNT(*) AS cnt FROM bookings WHERE booking_status = 'Pending'");
$pendingNotifications = (int)(($pendingCountRes->fetch_assoc()['cnt'] ?? 0));
$adminPage = $adminPage ?? 'dashboard';
$adminPageTitle = $adminPageTitle ?? 'Dashboard';
$flashes = consume_flashes();
$initials = strtoupper(substr((string)$adminUser['username'], 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($adminPageTitle); ?> — Shagalinku Hotel Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <link rel="stylesheet" href="../assets/css/animations.css">
</head>
<body class="admin-body">
  <?php if (!empty($flashes)): ?>
    <script id="server-flash-data" type="application/json"><?php echo json_encode($flashes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?></script>
  <?php endif; ?>

  <div class="admin-shell">
    <aside id="admin-sidebar" class="admin-sidebar" aria-label="Administrator Sidebar">
      <div>
        <a href="dashboard.php" class="admin-brand">
          Shagalinku Hotel
          <small>Operations &amp; Reservations</small>
        </a>

        <nav class="sidebar-nav">
          <a href="dashboard.php" class="sidebar-link <?php echo $adminPage === 'dashboard' ? 'is-active' : ''; ?>">Dashboard</a>
          <a href="bookings.php" class="sidebar-link <?php echo $adminPage === 'bookings' ? 'is-active' : ''; ?>">Bookings</a>
          <a href="rooms.php" class="sidebar-link <?php echo $adminPage === 'rooms' ? 'is-active' : ''; ?>">Rooms</a>
          <a href="add-room.php" class="sidebar-link <?php echo $adminPage === 'add-room' ? 'is-active' : ''; ?>">Add Room</a>
          <a href="settings.php" class="sidebar-link <?php echo $adminPage === 'settings' ? 'is-active' : ''; ?>">Settings</a>
        </nav>
      </div>

      <div class="sidebar-footer">
        <a href="../index.php" class="sidebar-link">View Public Website</a>
        <a href="logout.php" class="sidebar-link">Sign Out</a>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button
            type="button"
            id="admin-sidebar-toggle"
            class="admin-sidebar-toggle"
            aria-label="Toggle admin menu"
            aria-expanded="false"
            aria-controls="admin-sidebar"
          >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <h1 class="admin-page-heading"><?php echo e($adminPageTitle); ?></h1>
        </div>

        <div class="admin-topbar-right">
          <a href="bookings.php?booking_status=Pending" class="admin-notify-link" title="Pending payment verifications">
            <span>Pending Reviews</span>
            <span class="admin-notify-count tabular-nums"><?php echo $pendingNotifications; ?></span>
          </a>

          <div class="admin-profile-chip">
            <span class="admin-avatar"><?php echo e($initials); ?></span>
            <div>
              <div style="font-weight:600;line-height:1.2;"><?php echo e($adminUser['username']); ?></div>
              <div style="font-size:11.5px;color:var(--slate);"><?php echo e($adminUser['email']); ?></div>
            </div>
          </div>
        </div>
      </header>

      <div class="admin-content">
