<?php
/**
 * Shagalinku Hotel — Bank Account Settings, Admin Password Change & Activity Log
 */

declare(strict_types=1);

$adminPage = 'settings';
$adminPageTitle = 'Hotel & Account Settings';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$bankErrors = [];
$passwordErrors = [];
$currentBank = get_bank_settings($db);
$form = [
    'bank_name'      => $currentBank['bank_name'] ?? '',
    'account_name'   => $currentBank['account_name'] ?? '',
    'account_number' => $currentBank['account_number'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $settingsAction = (string)($_POST['settings_action'] ?? 'update_bank');

    if ($settingsAction === 'update_password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $passwordErrors[] = 'All password fields are required.';
        } elseif (strlen($newPassword) < 8) {
            $passwordErrors[] = 'New password must be at least 8 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $passwordErrors[] = 'New password and confirmation do not match.';
        }

        if (empty($passwordErrors)) {
            $adminId = (int)$adminUser['id'];
            $stmtAuth = $db->prepare('SELECT password FROM admins WHERE id = ? LIMIT 1');
            $stmtAuth->bind_param('i', $adminId);
            $stmtAuth->execute();
            $adminRecord = $stmtAuth->get_result()->fetch_assoc();
            $stmtAuth->close();

            if (!$adminRecord || !password_verify($currentPassword, (string)$adminRecord['password'])) {
                $passwordErrors[] = 'Your current password is incorrect.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updPass = $db->prepare('UPDATE admins SET password = ? WHERE id = ?');
                $updPass->bind_param('si', $newHash, $adminId);
                $updPass->execute();
                $updPass->close();

                session_regenerate_id(true);
                log_admin_action($db, $adminId, 'ADMIN_PASSWORD_UPDATED', null, 'Administrator updated account password.');
                set_flash('success', 'Administrator password updated securely.');
                header('Location: settings.php');
                exit;
            }
        }
    } else {
        $form['bank_name']      = trim((string)($_POST['bank_name'] ?? ''));
        $form['account_name']   = trim((string)($_POST['account_name'] ?? ''));
        $form['account_number'] = trim((string)($_POST['account_number'] ?? ''));

        if ($form['bank_name'] === '') $bankErrors[] = 'Bank name is required.';
        if ($form['account_name'] === '') $bankErrors[] = 'Account name is required.';
        if ($form['account_number'] === '' || !preg_match('/^[0-9A-Za-z\- ]{6,30}$/', $form['account_number'])) {
            $bankErrors[] = 'Please enter a valid account number.';
        }

        if (empty($bankErrors)) {
            if ($currentBank) {
                $upd = $db->prepare('UPDATE bank_settings SET bank_name = ?, account_name = ?, account_number = ? WHERE id = ?');
                $id = (int)$currentBank['id'];
                $upd->bind_param('sssi', $form['bank_name'], $form['account_name'], $form['account_number'], $id);
                $upd->execute();
                $upd->close();
            } else {
                $ins = $db->prepare('INSERT INTO bank_settings (bank_name, account_name, account_number) VALUES (?, ?, ?)');
                $ins->bind_param('sss', $form['bank_name'], $form['account_name'], $form['account_number']);
                $ins->execute();
                $ins->close();
            }

            log_admin_action($db, (int)$adminUser['id'], 'BANK_SETTINGS_UPDATED', null, "Updated hotel bank details ({$form['bank_name']} - {$form['account_number']}).");
            set_flash('success', 'Bank account settings saved. Customers will see the updated account details immediately.');
            header('Location: settings.php');
            exit;
        }
    }
}

$logs = [];
$resLogs = $db->query("
    SELECT l.action, l.description, l.created_at, a.username
    FROM admin_activity_logs l
    INNER JOIN admins a ON a.id = l.admin_id
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 15
");
while ($row = $resLogs->fetch_assoc()) {
    $logs[] = $row;
}
?>

<div class="admin-grid-2">
  <div>
    <div class="admin-card">
      <div class="admin-card-header">
        <h2 class="admin-card-title">Official Hotel Bank Account</h2>
      </div>
      <div class="admin-card-body">
        <p style="font-size:13.5px;color:var(--slate);margin:0 0 18px;">
          These bank details are displayed dynamically on the public booking page so guests know where to transfer stay payments.
        </p>

        <?php if (!empty($bankErrors)): ?>
          <div class="alert alert--error" role="alert">
            <?php foreach ($bankErrors as $err): ?>
              <div><?php echo e($err); ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="settings.php" style="display:flex;flex-direction:column;gap:16px;" data-loading-submit>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="settings_action" value="update_bank">
          <div class="form-group">
            <label for="bank_name" class="form-label">Bank Name <span class="req">*</span></label>
            <input type="text" id="bank_name" name="bank_name" class="form-control" required value="<?php echo e($form['bank_name']); ?>" placeholder="e.g. Zenith Bank">
          </div>
          <div class="form-group">
            <label for="account_name" class="form-label">Account Name <span class="req">*</span></label>
            <input type="text" id="account_name" name="account_name" class="form-control" required value="<?php echo e($form['account_name']); ?>" placeholder="e.g. Shagalinku Hotel & Suites Ltd">
          </div>
          <div class="form-group">
            <label for="account_number" class="form-label">Account Number <span class="req">*</span></label>
            <input type="text" id="account_number" name="account_number" class="form-control tabular-nums" required value="<?php echo e($form['account_number']); ?>" placeholder="e.g. 0123456789">
          </div>
          <div>
            <button type="submit" class="btn btn--primary">Save Bank Settings</button>
          </div>
        </form>
      </div>
    </div>

    <div class="admin-card">
      <div class="admin-card-header">
        <h2 class="admin-card-title">Change Administrator Password</h2>
      </div>
      <div class="admin-card-body">
        <p style="font-size:13.5px;color:var(--slate);margin:0 0 18px;">
          Signed in as <strong><?php echo e($adminUser['username']); ?></strong> (<?php echo e($adminUser['email']); ?>). Update your password from the default development credentials for stronger security.
        </p>

        <?php if (!empty($passwordErrors)): ?>
          <div class="alert alert--error" role="alert">
            <?php foreach ($passwordErrors as $err): ?>
              <div><?php echo e($err); ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="settings.php" style="display:flex;flex-direction:column;gap:16px;" data-loading-submit>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="settings_action" value="update_password">
          <div class="form-group">
            <label for="current_password" class="form-label">Current Password <span class="req">*</span></label>
            <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
          </div>
          <div class="form-group">
            <label for="new_password" class="form-label">New Password (min 8 characters) <span class="req">*</span></label>
            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
          </div>
          <div class="form-group">
            <label for="confirm_password" class="form-label">Confirm New Password <span class="req">*</span></label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8" autocomplete="new-password">
          </div>
          <div>
            <button type="submit" class="btn btn--primary">Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h2 class="admin-card-title">Recent Audit Trail</h2>
    </div>
    <div class="admin-card-body">
      <?php if (empty($logs)): ?>
        <p style="margin:0;color:var(--slate);font-size:13.5px;">No activity logged yet.</p>
      <?php else: ?>
        <ul class="summary-rows">
          <?php foreach ($logs as $log): ?>
            <li style="flex-direction:column;align-items:flex-start;gap:4px;">
              <div style="display:flex;justify-content:space-between;width:100%;font-size:12px;">
                <strong style="color:var(--forest);"><?php echo e($log['action']); ?></strong>
                <span class="tabular-nums" style="color:var(--slate);"><?php echo e($log['created_at']); ?></span>
              </div>
              <span style="font-size:13px;color:var(--charcoal);"><?php echo e($log['description']); ?> — <em><?php echo e($log['username']); ?></em></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
