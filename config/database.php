<?php
/**
 * Database Configuration — Shagalinku Hotel
 * Uses MySQLi with strict error logging and UTF-8mb4 encoding.
 */

declare(strict_types=1);

// Prevent raw database errors from leaking to public responses
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('DB_HOST', getenv('SHAGALINKU_DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('SHAGALINKU_DB_USER') ?: 'root');
define('DB_PASS', getenv('SHAGALINKU_DB_PASS') !== false ? (string)getenv('SHAGALINKU_DB_PASS') : '');
define('DB_NAME', getenv('SHAGALINKU_DB_NAME') ?: 'shagalinku_hotel');
define('DB_PORT', (int)(getenv('SHAGALINKU_DB_PORT') ?: 3306));

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function get_db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (Throwable $e) {
        error_log('Shagalinku Hotel DB Connection Error: ' . $e->getMessage());
        http_response_code(500);
        exit('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Temporarily Unavailable</title></head><body style="font-family:Poppins,sans-serif;background:#F8F6F1;color:#1F2421;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;"><div style="max-width:480px;background:#fff;border:1px solid #E3DFD6;padding:32px;border-radius:8px;"><h1 style="margin:0 0 12px;font-size:20px;color:#18392B;">Database Connection Unavailable</h1><p style="margin:0;font-size:14px;line-height:1.6;color:#5C645E;">Unable to connect to the Shagalinku Hotel database. Please ensure MySQL is running in XAMPP and that <code>database/shagalinku_hotel.sql</code> has been imported.</p></div></body></html>');
    }
}
