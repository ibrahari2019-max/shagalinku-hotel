<?php
/**
 * Shagalinku Hotel — Administrator Logout
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$admin = current_admin();
if ($admin) {
    $db = get_db();
    log_admin_action($db, (int)$admin['id'], 'ADMIN_LOGOUT', null, 'Administrator signed out.');
}

logout_admin();
header('Location: login.php');
exit;
