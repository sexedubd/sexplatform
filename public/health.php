<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$checks = [
    'php' => version_compare(PHP_VERSION, '8.3.0', '>='),
    'pdo_pgsql' => extension_loaded('pdo_pgsql'),
];
$checks['database_connection'] = false;
$checks['required_schema'] = false;

if ($checks['php'] && $checks['pdo_pgsql'] && getenv('DATABASE_URL')) {
    try {
        require_once __DIR__ . '/../src/Database.php';
        $pdo = Database::connect();
        if ($pdo instanceof PDO) {
            $pdo->query('SELECT 1')->fetchColumn();
            $checks['database_connection'] = true;
            $required = ['topics','articles','admin_users','admin_audit_log','admin_login_attempts','site_settings'];
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public' AND table_name = ANY(:tables)");
            // Use a direct, fixed allow-list query to avoid driver-specific array binding.
            $found = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public' AND table_name IN ('topics','articles','admin_users','admin_audit_log','admin_login_attempts','site_settings')")->fetchColumn();
            $checks['required_schema'] = $found === count($required);
        }
    } catch (Throwable $e) {
        error_log('SexEdu health check database failure: ' . get_class($e) . ' [' . (string)$e->getCode() . ']');
    }
}

$ok = !in_array(false, $checks, true);
http_response_code($ok ? 200 : 503);
echo json_encode([
    'status' => $ok ? 'ok' : 'error',
    'checks' => $checks,
], JSON_UNESCAPED_SLASHES);
