<?php
/**
 * Shagalinku Hotel — Secure Initial Administrator Setup
 * Only accessible when zero administrator accounts exist in the database.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();
if (has_any_admin()) {
    header('Location: login.php');
    exit;
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username)) {
        $errors[] = 'Username must be 3–40 characters (letters, numbers, dot, underscore, or hyphen).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid administrator email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        $db = get_db();
        $db->begin_transaction();
        try {
            $check = $db->query('SELECT COUNT(*) AS total FROM admins FOR UPDATE');
            $cnt = (int)(($check->fetch_assoc()['total'] ?? 0));
            if ($cnt > 0) {
                $db->rollback();
                header('Location: login.php');
                exit;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO admins (username, email, password) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $username, $email, $hash);
            $stmt->execute();
            $adminId = (int)$db->insert_id;
            $stmt->close();

            log_admin_action($db, $adminId, 'ADMIN_INITIAL_SETUP', null, 'Initial administrator account created.');
            $db->commit();

            login_admin($adminId, $username);
            set_flash('success', 'Administrator account created. Welcome to the Shagalinku Hotel dashboard.');
            header('Location: dashboard.php');
            exit;
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $ignore) {}
            error_log('Admin setup error: ' . $e->getMessage());
            $errors[] = 'Unable to create administrator account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Initial Admin Setup — Shagalinku Hotel</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <link rel="stylesheet" href="../assets/css/animations.css">
</head>
<body class="auth-page">
  <main class="auth-card hero-stagger-1">
    <span class="eyebrow">First-Run Configuration</span>
    <h1 style="font-size:22px;color:var(--forest);margin-bottom:8px;">Create Hotel Administrator</h1>
    <p style="font-size:13.5px;color:var(--slate);margin:0 0 22px;">
      No administrator account exists yet. Complete this one-time setup to secure your management dashboard.
    </p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert--error">
        <?php foreach ($errors as $err): ?>
          <div><?php echo e($err); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="setup.php" style="display:flex;flex-direction:column;gap:14px;" data-loading-submit>
      <?php echo csrf_field(); ?>
      <div class="form-group">
        <label for="username" class="form-label">Administrator Username <span class="req">*</span></label>
        <input type="text" id="username" name="username" class="form-control" required value="<?php echo e($username); ?>" placeholder="e.g. hotel_admin">
      </div>
      <div class="form-group">
        <label for="email" class="form-label">Administrator Email <span class="req">*</span></label>
        <input type="email" id="email" name="email" class="form-control" required value="<?php echo e($email); ?>" placeholder="admin@shagalinkuhotel.com">
      </div>
      <div class="form-group">
        <label for="password" class="form-label">Password (min 8 characters) <span class="req">*</span></label>
        <input type="password" id="password" name="password" class="form-control" required minlength="8">
      </div>
      <div class="form-group">
        <label for="confirm_password" class="form-label">Confirm Password <span class="req">*</span></label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
      </div>
      <button type="submit" class="btn btn--primary btn--full" style="margin-top:6px;">Complete Admin Setup</button>
    </form>

    <div style="margin-top:20px;text-align:center;font-size:13px;">
      <a href="../index.php" style="color:var(--slate);text-decoration:underline;">Return to Public Website</a>
    </div>
  </main>
  <script src="../assets/js/main.js"></script>
</body>
</html>
