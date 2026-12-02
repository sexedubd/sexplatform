<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
if (!empty($_SESSION['admin_id'])) { header('Location: /admin/'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $emailHash = hash('sha256', $email);
    $pdo = db();
    $pdo->exec("DELETE FROM admin_login_attempts WHERE attempted_at < NOW() - INTERVAL '2 days'");
    $limit = $pdo->prepare("SELECT COUNT(*) FROM admin_login_attempts WHERE ip_hash=:ip AND email_hash=:email AND succeeded=FALSE AND attempted_at > NOW() - INTERVAL '15 minutes'");
    $limit->execute(['ip'=>$ipHash,'email'=>$emailHash]);
    $ipLimit = $pdo->prepare("SELECT COUNT(*) FROM admin_login_attempts WHERE ip_hash=:ip AND succeeded=FALSE AND attempted_at > NOW() - INTERVAL '15 minutes'");
    $ipLimit->execute(['ip'=>$ipHash]);
    $blocked = (int)$limit->fetchColumn() >= 5 || (int)$ipLimit->fetchColumn() >= 20;
    $user = false;
    if (!$blocked) {
        $stmt = $pdo->prepare('SELECT id,email,password_hash,role,auth_version FROM admin_users WHERE email=:email AND is_active=TRUE LIMIT 1');
        $stmt->execute(['email'=>$email]);
        $user = $stmt->fetch();
    }
    $valid = !$blocked && $user && password_verify($password, $user['password_hash']);
    $attempt = $pdo->prepare('INSERT INTO admin_login_attempts(ip_hash,email_hash,succeeded) VALUES(:ip,:email,:ok)');
    $attempt->execute(['ip'=>$ipHash,'email'=>$emailHash,'ok'=>$valid ? 'true' : 'false']);
    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$user['id'];
        $_SESSION['auth_version'] = (int)$user['auth_version'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['auth_started_at'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['regenerated_at'] = time();
        $pdo->prepare('UPDATE admin_users SET last_login_at=NOW() WHERE id=:id')->execute(['id'=>$user['id']]);
        audit('admin.login');
        header('Location: /admin/'); exit;
    }
    $error = $blocked ? 'অনেকবার ভুল চেষ্টা হয়েছে। ১৫ মিনিট পর আবার চেষ্টা করুন।' : 'ইমেইল অথবা পাসওয়ার্ড সঠিক নয়।';
}
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>
body{min-height:100vh;display:grid;place-items:center;padding:20px}.login{width:min(430px,100%);padding:34px;border:1px solid var(--line);border-radius:20px;background:#0d2427}.login h1{font-size:30px;margin:0 0 8px}.login p{color:var(--muted)}label{display:block;margin:17px 0 6px}input{width:100%;padding:13px;border:1px solid var(--line);border-radius:10px;background:#071719;color:white;font:inherit}.submit{width:100%;margin-top:22px;padding:13px;background:var(--teal);border:0;border-radius:10px;font-weight:700;cursor:pointer}.error{color:#ffb4a9;background:#552820;padding:10px;border-radius:9px}.back{color:var(--mint)}
</style></head><body><main class="login"><a class="back" href="/">← SexEdu</a><h1>Admin Login</h1><p>অনুমোদিত Admin ও Editor-দের জন্য নিরাপদ প্রবেশ।</p><?php if($error):?><div class="error" role="alert"><?=h($error)?></div><?php elseif(isset($_GET['revoked'])):?><div class="error" role="alert">অ্যাকাউন্টের নিরাপত্তা পরিবর্তনের কারণে পুরোনো সেশন বন্ধ করা হয়েছে। আবার প্রবেশ করুন।</div><?php elseif(isset($_GET['expired'])):?><div class="error" role="alert">নিরাপত্তার জন্য আপনার সেশন শেষ হয়েছে। আবার প্রবেশ করুন।</div><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><label for="email">ইমেইল</label><input id="email" name="email" type="email" autocomplete="username" required maxlength="254"><label for="password">পাসওয়ার্ড</label><input id="password" name="password" type="password" autocomplete="current-password" required><button class="submit" type="submit">নিরাপদে প্রবেশ করুন</button></form></main></body></html>
