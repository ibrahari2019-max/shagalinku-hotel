<?php
/**
 * Administrator Authentication & Authorization
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';

function has_any_admin(): bool
{
    $db = get_db();
    $res = $db->query('SELECT COUNT(*) AS total FROM admins');
    $row = $res->fetch_assoc();
    return ((int)($row['total'] ?? 0)) > 0;
}

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_id']) && is_int($_SESSION['admin_id']);
}

function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    $db = get_db();
    $stmt = $db->prepare('SELECT id, username, email, created_at FROM admins WHERE id = ? LIMIT 1');
    $adminId = (int)$_SESSION['admin_id'];
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $res = $stmt->get_result();
    $admin = $res->fetch_assoc();
    $stmt->close();

    if (!$admin) {
        logout_admin();
        return null;
    }
    return $admin;
}

function require_admin(): array
{
    if (!has_any_admin()) {
        header('Location: setup.php');
        exit;
    }
    $admin = current_admin();
    if (!$admin) {
        header('Location: login.php');
        exit;
    }
    return $admin;
}

function login_admin(int $adminId, string $username): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
