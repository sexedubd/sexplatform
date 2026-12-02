<?php
declare(strict_types=1);
require_once __DIR__ . '/Database.php';

// Harden session handling and apply baseline browser security headers.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, max-age=0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function db(): PDO {
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = Database::connect();
        if (!$pdo) { http_response_code(503); exit('Database is not configured. Set DATABASE_URL before using the admin area.'); }
    }
    return $pdo;
}
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419); exit('Your session token expired. Please go back and try again.');
    }
}
function is_http_url(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $scheme = strtolower((string)(parse_url($url, PHP_URL_SCHEME) ?: ''));
    return in_array($scheme, ['http', 'https'], true);
}
function require_admin(): array {
    if (empty($_SESSION['admin_id'])) { header('Location: /admin/login.php'); exit; }
    $now = time();
    $last = (int)($_SESSION['last_activity'] ?? $now);
    $started = (int)($_SESSION['auth_started_at'] ?? $now);
    if (($now - $last) > 1800 || ($now - $started) > 28800) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: /admin/login.php?expired=1'); exit;
    }
    $_SESSION['last_activity'] = $now;
    if (($now - (int)($_SESSION['regenerated_at'] ?? $now)) > 900) {
        session_regenerate_id(true); $_SESSION['regenerated_at'] = $now;
    }
    $stmt = db()->prepare('SELECT id,email,role,auth_version FROM admin_users WHERE id=:id AND is_active=TRUE');
    $stmt->execute(['id'=>$_SESSION['admin_id']]);
    $user = $stmt->fetch();
    if (!$user || (int)($user['auth_version'] ?? 1) !== (int)($_SESSION['auth_version'] ?? 0)) {
        $_SESSION = []; session_regenerate_id(true);
        header('Location: /admin/login.php?revoked=1'); exit;
    }
    return $user;
}
function audit(string $action, ?string $entityType = null, ?int $entityId = null): void {
    $stmt = db()->prepare('INSERT INTO admin_audit_log(admin_user_id,action,entity_type,entity_id) VALUES(:uid,:action,:type,:eid)');
    $stmt->execute(['uid'=>$_SESSION['admin_id'] ?? null,'action'=>$action,'type'=>$entityType,'eid'=>$entityId]);
}
