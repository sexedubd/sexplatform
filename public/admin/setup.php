<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';

$setupToken = getenv('APP_SETUP_TOKEN') ?: '';
if ($setupToken === '') { http_response_code(404); exit('Initial setup is disabled.'); }

$error = '';
$success = false;
$ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
$setupEmailHash = hash('sha256', 'sexedu-initial-admin-setup');
try {
    $pdo = db();
    $count = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($count > 0) { http_response_code(404); exit('Initial setup is already locked.'); }
    $throttle = $pdo->prepare("SELECT COUNT(*) FROM admin_login_attempts WHERE ip_hash=:ip AND email_hash=:email AND succeeded=FALSE AND attempted_at > NOW() - INTERVAL '15 minutes'");
    $throttle->execute(['ip'=>$ipHash,'email'=>$setupEmailHash]);
    if ((int)$throttle->fetchColumn() >= 5) {
        http_response_code(429);
        exit('Too many setup attempts. Please wait 15 minutes.');
    }
} catch (Throwable $e) {
    http_response_code(503);
    exit('Database schema is not ready. Please apply database/schema.sql first.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedToken = (string)($_POST['setup_token'] ?? '');
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($setupToken, $submittedToken)) {
        $attempt = db()->prepare('INSERT INTO admin_login_attempts(ip_hash,email_hash,succeeded) VALUES(:ip,:email,FALSE)');
        $attempt->execute(['ip'=>$ipHash,'email'=>$setupEmailHash]);
        $error = 'Setup token is incorrect.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 14) {
        $error = 'Use a password with at least 14 characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'The password confirmation does not match.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->query("SELECT pg_advisory_xact_lock(hashtext('sexedu_initial_admin_setup'))");
            $existing = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
            if ($existing > 0) {
                $pdo->rollBack();
                http_response_code(404);
                exit('Initial setup is already locked.');
            }
            $stmt = $pdo->prepare("INSERT INTO admin_users(email,password_hash,role,is_active) VALUES(:email,:hash,'admin',TRUE) RETURNING id");
            $stmt->execute(['email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
            $adminId = (int)$stmt->fetchColumn();
            $audit = $pdo->prepare("INSERT INTO admin_audit_log(admin_user_id,action,entity_type,entity_id) VALUES(:admin_id,'initial_admin_created','admin_user',:entity_id)");
            $audit->execute(['admin_id'=>$adminId,'entity_id'=>$adminId]);
            $pdo->commit();
            $success = true;
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            error_log('SexEdu initial admin setup failed: ' . get_class($e) . ' [' . (string)$e->getCode() . '] ' . $e->getMessage());
            $error = 'Could not create the administrator. Check the Render application logs for the setup error.';
        }
    }
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Initial Admin Setup · SexEdu</title><link rel="stylesheet" href="/assets/style.css">
<style>
.wrap{max-width:560px;margin:48px auto;padding:0 20px}.panel{padding:26px;border:1px solid var(--line);border-radius:18px;background:#0d2427}
label{display:block;margin:16px 0 7px;color:var(--muted)}input{width:100%;padding:13px;border:1px solid var(--line);border-radius:9px;background:#071a1c;color:#fff;font:inherit}
button{margin-top:20px;padding:13px 18px;border:0;border-radius:9px;background:#35cdb8;color:#062322;font-weight:700;font:inherit;cursor:pointer}
.note{padding:12px;border-radius:9px;background:#123e32;color:#b8f5d8}.error{padding:12px;border-radius:9px;background:#552820;color:#ffd0c8}
.help{color:var(--muted);font-size:14px;line-height:1.6}
</style></head>
<body><main class="wrap"><p><a href="/">SexEdu</a></p><section class="panel">
<h1>প্রাথমিক Admin Account তৈরি</h1>
<?php if ($success): ?>
<p class="note">Admin Account সফলভাবে তৈরি হয়েছে। এখনই Render → Environment থেকে APP_SETUP_TOKEN মুছে Save Changes করুন। এরপর নিচের Login বাটনে প্রবেশ করুন।</p>
<p><a href="/admin/login.php">Admin Login-এ যান →</a></p>
<?php else: ?>
<p class="help">এটি একবারের প্রাথমিক সেটআপ। ডেটাবেসে Admin তৈরি হলে পেজটি স্বয়ংক্রিয়ভাবে বন্ধ হয়ে যাবে।</p>
<?php if ($error !== ''): ?><p class="error"><?=h($error)?></p><?php endif; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
<label for="setup_token">Setup Token</label><input id="setup_token" name="setup_token" type="password" autocomplete="off" required>
<label for="email">Admin Email</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" required>
<label for="password">নতুন পাসওয়ার্ড (কমপক্ষে ১৪ অক্ষর)</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="14" required>
<label for="confirm_password">পাসওয়ার্ড নিশ্চিত করুন</label><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="14" required>
<button type="submit">Admin Account তৈরি করুন</button>
</form>
<?php endif; ?>
</section></main></body></html>
