<?php
/**
 * Shagalinku Hotel — Admin Directory Entry Redirect
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (!has_any_admin()) {
    header('Location: setup.php');
    exit;
}

if (current_admin() !== null) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
