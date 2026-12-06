<?php
/*
 * Shared helper functions used by every page.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

/* Escape text before printing it in HTML (prevents XSS). */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($page)
{
    header("Location: $page");
    exit;
}

/* One-time messages shown after an action (e.g. "Record saved."). */
function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show">'
           . e($f['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

/* ---------- CSRF protection for forms ---------- */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf()
{
    if (!isset($_POST['csrf']) || !hash_equals(csrf_token(), $_POST['csrf'])) {
        die('Invalid request. Please go back and try again.');
    }
}

/* ---------- Settings (stored as name/value pairs) ---------- */
function setting($name, $default = '')
{
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT name, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$name] ?? $default;
}

/* ---------- Small database shortcuts ---------- */
function db_one($sql, $params = [])
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetch();
}

function db_all($sql, $params = [])
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}

function db_value($sql, $params = [])
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchColumn();
}

function db_run($sql, $params = [])
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s;
}

/* ---------- Formatting ---------- */
function peso($amount)
{
    return '₱' . number_format((float)$amount, 2);
}

function nice_date($date)
{
    return $date ? date('M d, Y', strtotime($date)) : '—';
}

function nice_time($time)
{
    return $time ? date('h:i A', strtotime($time)) : '—';
}

function badge($text, $color = 'secondary')
{
    return '<span class="badge bg-' . e($color) . '">' . e($text) . '</span>';
}

/* Writes an entry to the audit log (who did what, and when). */
function audit($action)
{
    if (!empty($_SESSION['user_id'])) {
        db_run('INSERT INTO audit_log (user_id, action) VALUES (?, ?)', [$_SESSION['user_id'], $action]);
    }
}
