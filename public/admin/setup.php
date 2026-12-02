<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';

$setupToken = getenv('APP_SETUP_TOKEN') ?: '';
if ($setupToken === '') { http_response_code(404); exit('Initial setup is disabled.'); }

$error = '';
$success = false;
$emailValue = '';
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
    $emailValue = $email;
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($setupToken, $submittedToken)) {
        $attempt = db()->prepare('INSERT INTO admin_login_attempts(ip_hash,email_hash,succeeded) VALUES(:ip,:email,FALSE)');
        $attempt->execute(['ip'=>$ipHash,'email'=>$setupEmailHash]);
        $error = 'Setup Token মেলেনি। Render Environment থেকে APP_SETUP_TOKEN হুবহু কপি করুন; আগে-পরে কোনো ফাঁকা জায়গা রাখবেন না।';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'সঠিক ইমেইল ঠিকানা লিখুন।';
    } elseif (strlen($password) < 14) {
        $error = 'পাসওয়ার্ড কমপক্ষে ১৪ অক্ষরের হতে হবে।';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'দুটি পাসওয়ার্ড এক নয়। আবার মিলিয়ে নিন।';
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
            $error = 'Admin Account তৈরি করা যায়নি। Render-এর Logs-এ setup error দেখুন।';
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
*{box-sizing:border-box}
body{min-height:100vh;padding:24px 16px;background:var(--bg,#071719);color:var(--text,#e8f4f2)}
.wrap{width:min(580px,100%);margin:34px auto}
.brand{display:inline-flex;align-items:center;gap:9px;color:var(--mint,#9df2df);text-decoration:none;font-weight:800;margin:0 0 18px}
.panel{padding:clamp(20px,5vw,34px);border:1px solid var(--line,#244447);border-radius:20px;background:var(--surface,#0d2427);box-shadow:0 18px 55px #0003}
h1{font-size:clamp(25px,5vw,32px);line-height:1.25;margin:0 0 10px}
.lead,.help{color:var(--muted,#a7bfbd);line-height:1.7}
.steps{margin:18px 0;padding:14px 18px;border:1px solid var(--line,#244447);border-radius:12px;background:#092023;color:#c9e4df;line-height:1.75}
label{display:block;margin:18px 0 7px;font-weight:650}
.field{display:flex;gap:8px}
input{width:100%;min-width:0;padding:13px 14px;border:1px solid var(--line,#315256);border-radius:10px;background:#071a1c;color:#fff;font:inherit}
input:focus{outline:2px solid var(--teal,#35cdb8);outline-offset:2px}
button{font:inherit;cursor:pointer}
.secondary{flex:0 0 auto;padding:0 13px;border:1px solid var(--line,#315256);border-radius:10px;background:#153538;color:#d9f5ef}
.primary{width:100%;margin-top:24px;padding:14px 18px;border:0;border-radius:10px;background:var(--teal,#35cdb8);color:#062322;font-weight:800}
.note,.error{padding:14px;border-radius:11px;line-height:1.65}
.note{background:#123e32;color:#c5f8df}
.error{background:#552820;color:#ffd0c8}
.hint{font-size:13px;color:var(--muted,#a7bfbd);margin:7px 0 0;line-height:1.6}
.success-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:18px}
.success-actions a{color:var(--mint,#9df2df);font-weight:700}
@media(max-width:420px){.field{gap:6px}.secondary{padding:0 10px;font-size:13px}}
</style>
</head>
<body>
<main class="wrap">
<a class="brand" href="/">← SexEdu</a>
<section class="panel">
<h1>প্রাথমিক Admin Account তৈরি</h1>
<p class="lead">একবারই এই সেটআপ করতে হবে। নিচের তথ্য দিয়ে আপনার প্রথম Admin Account তৈরি করুন।</p>
<?php if ($success): ?>
<div class="note" role="status"><strong>Admin Account সফলভাবে তৈরি হয়েছে!</strong><br>নিরাপত্তার জন্য এখন Render → Environment থেকে <code>APP_SETUP_TOKEN</code> মুছে Save Changes করুন। তারপর Admin Login-এ প্রবেশ করুন।</div>
<div class="success-actions"><a href="/admin/login.php">Admin Login-এ যান →</a><a href="/">ওয়েবসাইটে ফিরুন</a></div>
<?php else: ?>
<div class="steps"><strong>যেভাবে পূরণ করবেন</strong><br>১. Render → Environment থেকে <code>APP_SETUP_TOKEN</code> কপি করে নিচে দিন।<br>২. Admin-এর ইমেইল লিখুন।<br>৩. শক্তিশালী পাসওয়ার্ড লিখুন অথবা Generate বাটন ব্যবহার করুন।</div>
<?php if ($error !== ''): ?><p class="error" role="alert"><?=h($error)?></p><?php endif; ?>
<form method="post" autocomplete="on">
<input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
<label for="setup_token">Setup Token</label>
<div class="field"><input id="setup_token" name="setup_token" type="password" autocomplete="off" required><button class="secondary" type="button" data-toggle="setup_token">দেখুন</button></div>
<p class="hint">Render-এর Environment-এ থাকা APP_SETUP_TOKEN-এর সম্পূর্ণ মান কপি করুন। এটি কাউকে পাঠাবেন না।</p>

<label for="email">Admin Email</label>
<input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?=h($emailValue)?>" placeholder="আপনার ইমেইল ঠিকানা" required>

<label for="password">নতুন পাসওয়ার্ড</label>
<div class="field"><input id="password" name="password" type="password" autocomplete="new-password" minlength="14" required><button class="secondary" type="button" data-toggle="password">দেখুন</button></div>
<p class="hint">কমপক্ষে ১৪ অক্ষর। Generate বাটনে একটি শক্তিশালী পাসওয়ার্ড তৈরি হবে।</p>

<label for="confirm_password">পাসওয়ার্ড নিশ্চিত করুন</label>
<div class="field"><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="14" required><button class="secondary" type="button" data-toggle="confirm_password">দেখুন</button></div>

<div class="field" style="margin-top:12px"><button class="secondary" type="button" id="generate" style="min-height:44px">শক্তিশালী পাসওয়ার্ড Generate</button><button class="secondary" type="button" id="copy" style="min-height:44px">পাসওয়ার্ড কপি</button></div>
<p class="hint" id="password-help" aria-live="polite">পাসওয়ার্ডটি নিরাপদ জায়গায় সংরক্ষণ করুন।</p>
<button class="primary" type="submit">Admin Account তৈরি করুন</button>
</form>
<?php endif; ?>
</section>
</main>
<script>
document.querySelectorAll('[data-toggle]').forEach(button => {
  button.addEventListener('click', () => {
    const field = document.getElementById(button.dataset.toggle);
    const show = field.type === 'password';
    field.type = show ? 'text' : 'password';
    button.textContent = show ? 'লুকান' : 'দেখুন';
  });
});
const password = document.getElementById('password');
const confirmPassword = document.getElementById('confirm_password');
const help = document.getElementById('password-help');
document.getElementById('generate')?.addEventListener('click', () => {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*-_=+';
  const bytes = new Uint8Array(24);
  crypto.getRandomValues(bytes);
  let value = '';
  for (const byte of bytes) value += chars[byte % chars.length];
  password.value = value;
  confirmPassword.value = value;
  password.type = 'text';
  confirmPassword.type = 'text';
  document.querySelector('[data-toggle="password"]').textContent = 'লুকান';
  document.querySelector('[data-toggle="confirm_password"]').textContent = 'লুকান';
  help.textContent = 'শক্তিশালী পাসওয়ার্ড তৈরি হয়েছে। কপি করে নিরাপদ জায়গায় সংরক্ষণ করুন।';
});
document.getElementById('copy')?.addEventListener('click', async () => {
  if (!password.value) { help.textContent = 'আগে পাসওয়ার্ড লিখুন অথবা Generate করুন।'; return; }
  try {
    await navigator.clipboard.writeText(password.value);
    help.textContent = 'পাসওয়ার্ড কপি হয়েছে। নিরাপদ জায়গায় সংরক্ষণ করুন।';
  } catch (_) {
    help.textContent = 'কপি করা যায়নি। পাসওয়ার্ডটি দেখিয়ে নিজে কপি করুন।';
  }
});
</script>
</body></html>
