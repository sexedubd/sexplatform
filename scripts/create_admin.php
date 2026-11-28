<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$email = strtolower(trim((string)($argv[1] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php admin@example.com\n");
    exit(1);
}
fwrite(STDOUT, "New admin password: ");
if (function_exists('shell_exec') && DIRECTORY_SEPARATOR === '/') {
    shell_exec('stty -echo');
}
$password = trim((string)fgets(STDIN));
if (function_exists('shell_exec') && DIRECTORY_SEPARATOR === '/') {
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");
}
if (strlen($password) < 14) {
    fwrite(STDERR, "Use a password with at least 14 characters.\n");
    exit(1);
}
$pdo = Database::connect();
if (!$pdo) {
    fwrite(STDERR, "DATABASE_URL is not configured.\n");
    exit(1);
}
$stmt = $pdo->prepare("INSERT INTO admin_users(email,password_hash,role) VALUES(:email,:hash,'admin') ON CONFLICT(email) DO UPDATE SET password_hash=EXCLUDED.password_hash, role='admin', is_active=TRUE");
$stmt->execute(['email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Admin account created or updated.\n");
