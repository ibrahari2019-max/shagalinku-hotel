<?php
/**
 * Shagalinku Hotel — Administrator Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

if (!has_any_admin()) {
    header('Location: setup.php');
    exit;
}

if (current_admin() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $username = trim((string)($_POST['username'] ?? $_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both your username and password.';
    } else {
        $db = get_db();
        $stmt = $db->prepare('SELECT id, username, email, password FROM admins WHERE username = ? OR LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, (string)$admin['password'])) {
            login_admin((int)$admin['id'], (string)$admin['username']);
            log_admin_action($db, (int)$admin['id'], 'ADMIN_LOGIN', null, 'Administrator signed in.');
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administrator Sign In — Shagalinku Hotel</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <link rel="stylesheet" href="../assets/css/animations.css">
</head>
<body class="auth-page">
  <main class="auth-card hero-stagger-1">
    <span class="eyebrow">Staff Portal</span>
    <h1 style="font-size:22px;color:var(--forest);margin-bottom:8px;">Shagalinku Hotel Admin</h1>
    <p style="font-size:13.5px;color:var(--slate);margin:0 0 22px;">
      Sign in to verify customer payments, manage reservations, and configure rooms.
    </p>

    <?php if ($error !== ''): ?>
      <div class="alert alert--error" role="alert"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" style="display:flex;flex-direction:column;gap:14px;" data-loading-submit>
      <?php echo csrf_field(); ?>
      <div class="form-group">
        <label for="username" class="form-label">Username <span class="req">*</span></label>
        <input type="text" id="username" name="username" class="form-control" required value="<?php echo e($username); ?>" autocomplete="username" placeholder="Enter your username">
      </div>
      <div class="form-group">
        <label for="password" class="form-label">Password <span class="req">*</span></label>
        <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password" placeholder="Enter your password">
      </div>
      <button type="submit" class="btn btn--primary btn--full" style="margin-top:6px;">Sign In</button>
    </form>

    <div style="margin-top:20px;text-align:center;font-size:13px;">
      <a href="../index.php" style="color:var(--slate);text-decoration:underline;">Return to Public Website</a>
    </div>
  </main>
  <script src="../assets/js/main.js"></script>
</body>
</html>
