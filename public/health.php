<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$checks = [
    'php' => version_compare(PHP_VERSION, '8.3.0', '>='),
    'pdo_pgsql' => extension_loaded('pdo_pgsql'),
];

$ok = !in_array(false, $checks, true);
http_response_code($ok ? 200 : 503);

echo json_encode([
    'status' => $ok ? 'ok' : 'error',
    'checks' => $checks,
], JSON_UNESCAPED_SLASHES);
