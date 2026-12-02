<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/ResendMailer.php';

$initialEmail = strtolower(trim((string)getenv('INITIAL_ADMIN_EMAIL')));
if (!filter_var($initialEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(503);
    exit('Initial Admin email is not configured. Set INITIAL_ADMIN_EMAIL in Render.');
}
$emailHash = hash('sha256', $initialEmail);
$ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
$error = '';
$success = false;
$step = 'request';
$otpSent = false;

try {
    $pdo = db();
    if ((int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0) {
        http_response_code(404);
        exit('Initial setup is already locked.');
    }
    $pdo->query('SELECT 1 FROM admin_setup_otps LIMIT 0');
    $pdo->query('SELECT 1 FROM admin_setup_otp_requests LIMIT 0');
} catch (Throwable $e) {
    http_response_code(503);
    exit('Admin OTP database migration is not ready. Apply database/migrations/20261202_admin_setup_otp.sql in Neon, then retry.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'request_otp') {
        $submittedEmail = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!hash_equals($initialEmail, $submittedEmail)) {
            $error = 'নির্ধারিত Admin ইমেইল ঠিকানাটি সঠিকভাবে লিখুন।';
        } else {
            try {
                $pdo->exec("DELETE FROM admin_setup_otp_requests WHERE requested_at < NOW() - INTERVAL '1 day'");
                $limits = $pdo->prepare("SELECT
                    COUNT(*) FILTER (WHERE email_hash=:email AND requested_at > NOW() - INTERVAL '15 minutes') AS email_count,
                    COUNT(*) FILTER (WHERE ip_hash=:ip AND requested_at > NOW() - INTERVAL '15 minutes') AS ip_count
                    FROM admin_setup_otp_requests");
                $limits->execute(['email'=>$emailHash,'ip'=>$ipHash]);
                $counts = $limits->fetch();
                if ((int)$counts['email_count'] >= 3 || (int)$counts['ip_count'] >= 5) {
                    $error = 'অনেকবার OTP চাওয়া হয়েছে। ১৫ মিনিট পর আবার চেষ্টা করুন।';
                } else {
                    $otp = (string)random_int(100000, 999999);
                    $pdo->prepare('INSERT INTO admin_setup_otp_requests(email_hash,ip_hash) VALUES(:email,:ip)')
                        ->execute(['email'=>$emailHash,'ip'=>$ipHash]);
                    $pdo->prepare("INSERT INTO admin_setup_otps(email_hash,otp_hash,ip_hash,expires_at,attempts,consumed_at)
                        VALUES(:email,:otp,:ip,NOW() + INTERVAL '10 minutes',0,NULL)
                        ON CONFLICT(email_hash) DO UPDATE SET otp_hash=EXCLUDED.otp_hash,
                        ip_hash=EXCLUDED.ip_hash, expires_at=EXCLUDED.expires_at,
                        attempts=0, consumed_at=NULL, created_at=NOW()")
                        ->execute(['email'=>$emailHash,'otp'=>password_hash($otp,PASSWORD_DEFAULT),'ip'=>$ipHash]);
                    try {
                        $body = "আপনার SexEdu প্রাথমিক Admin সেটআপ OTP: {$otp}\n\nএই কোড ১০ মিনিটের মধ্যে ব্যবহার করুন। কাউকে OTP দেবেন না। আপনি অনুরোধ না করলে এই ইমেইল উপেক্ষা করুন।";
                        ResendMailer::sendFromEnv($initialEmail, 'SexEdu Admin Setup Verification Code', $body);
                        $otpSent = true;
                        $step = 'verify';
                    } catch (Throwable $mailError) {
                        $pdo->prepare('DELETE FROM admin_setup_otps WHERE email_hash=:email')->execute(['email'=>$emailHash]);
                        error_log('SexEdu setup OTP email delivery failed: ' . get_class($mailError));
                        $error = 'OTP ইমেইল পাঠানো যায়নি। Render-এর Resend API Environment সেটিংস যাচাই করুন।';
                    }
                }
            } catch (Throwable $e) {
                error_log('SexEdu setup OTP request failed: ' . get_class($e));
                $error = 'OTP অনুরোধ সম্পন্ন হয়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।';
            }
        }
    } elseif ($action === 'create_admin') {
        $step = 'verify';
        $otp = trim((string)($_POST['otp'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (!preg_match('/^\d{6}$/', $otp)) {
            $error = '৬ সংখ্যার OTP লিখুন।';
        } elseif (strlen($password) < 14) {
            $error = 'পাসওয়ার্ড কমপক্ষে ১৪ অক্ষরের হতে হবে।';
        } elseif (!hash_equals($password, $confirm)) {
            $error = 'দুটি পাসওয়ার্ড এক নয়। আবার মিলিয়ে নিন।';
        } else {
            $setupStage = 'begin_transaction';
            try {
                $pdo->beginTransaction();
                // Serialize first-admin creation using a PostgreSQL table lock.
                // This avoids advisory-lock compatibility issues on pooled Neon connections.
                $setupStage = 'lock_admin_table';
                $pdo->exec('LOCK TABLE admin_users IN SHARE ROW EXCLUSIVE MODE');
                $setupStage = 'lock_otp_record';
                $stmt = $pdo->prepare('SELECT * FROM admin_setup_otps WHERE email_hash=:email FOR UPDATE');
                $stmt->execute(['email'=>$emailHash]);
                $record = $stmt->fetch();
                if (!$record || $record['consumed_at'] !== null
                    || strtotime((string)$record['expires_at']) <= time()
                    || (int)$record['attempts'] >= 5) {
                    $pdo->commit();
                    $error = 'OTP মেয়াদোত্তীর্ণ বা ব্যবহারযোগ্য নয়। নতুন OTP নিন।';
                } elseif (!password_verify($otp, (string)$record['otp_hash'])) {
                    $pdo->prepare('UPDATE admin_setup_otps SET attempts=attempts+1 WHERE id=:id')
                        ->execute(['id'=>$record['id']]);
                    $pdo->commit();
                    $error = 'OTP সঠিক নয়। সর্বোচ্চ ৫ বার চেষ্টা করা যাবে।';
                } else {
                    $setupStage = 'check_admin_count';
                    $existingAdminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
                    if ($existingAdminCount > 0) {
                        $pdo->commit();
                        http_response_code(404);
                        exit('Initial setup is already locked.');
                    }

                    $setupStage = 'prepare_admin_insert';
                    $insert = $pdo->prepare("INSERT INTO admin_users(email,password_hash,role,is_active)
                        VALUES(:email,:hash,'admin',TRUE) RETURNING id");
                    $setupStage = 'execute_admin_insert';
                    $insert->execute(['email'=>$initialEmail,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
                    $setupStage = 'fetch_admin_id';
                    $adminId = (int)$insert->fetchColumn();
                    $setupStage = 'insert_audit_log';
                    $audit = $pdo->prepare("INSERT INTO admin_audit_log(admin_user_id,action,entity_type,entity_id)
                        VALUES(:admin_id,'initial_admin_created','admin_user',:entity_id)");
                    $audit->execute(['admin_id'=>$adminId,'entity_id'=>$adminId]);
                    $setupStage = 'consume_otp';
                    $pdo->prepare('UPDATE admin_setup_otps SET consumed_at=NOW() WHERE id=:id')
                        ->execute(['id'=>$record['id']]);
                    $setupStage = 'commit';
                    $pdo->commit();
                    $success = true;
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $sqlState = $e instanceof PDOException ? (string)$e->getCode() : 'n/a';
                $detail = $e instanceof PDOException ? (string)($e->errorInfo[2] ?? $e->getMessage()) : $e->getMessage();
                error_log('SexEdu initial admin setup failed at ' . ($setupStage ?? 'unknown')
                    . ': ' . get_class($e) . ' [SQLSTATE ' . $sqlState . '] ' . substr($detail, 0, 500));
                $error = 'Admin Account তৈরি করা যায়নি। Render Logs-এ ত্রুটির তথ্য দেখুন।';
            }
        }
    } else {
        http_response_code(400);
        exit('Invalid setup action.');
    }
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>প্রাথমিক Admin Setup · SexEdu</title>
<link rel="stylesheet" href="/assets/style.css">
<style>
*{box-sizing:border-box}body{min-height:100vh;padding:24px 16px;background:var(--bg,#071719);color:var(--text,#e8f4f2)}
.wrap{width:min(560px,100%);margin:42px auto}.panel{padding:clamp(20px,5vw,32px);border:1px solid var(--line,#244447);border-radius:20px;background:var(--surface,#0d2427);box-shadow:0 18px 55px #0003}
h1{font-size:clamp(25px,5vw,32px);margin:0 0 10px}.lead,.hint{color:var(--muted,#a7bfbd);line-height:1.7}
label{display:block;margin:18px 0 7px;font-weight:650}input{width:100%;padding:13px 14px;border:1px solid var(--line,#315256);border-radius:10px;background:#071a1c;color:#fff;font:inherit}
button{width:100%;margin-top:22px;padding:14px;border:0;border-radius:10px;background:var(--teal,#35cdb8);color:#062322;font:inherit;font-weight:800;cursor:pointer}
.note,.error{padding:14px;border-radius:11px;line-height:1.65}.note{background:#123e32;color:#c5f8df}.error{background:#552820;color:#ffd0c8}
a{color:var(--mint,#9df2df)}.hint{font-size:13px;margin:7px 0 0}
</style>
</head>
<body><main class="wrap"><p><a href="/">← SexEdu</a></p><section class="panel">
<h1>প্রাথমিক Admin Account তৈরি</h1>
<p class="lead">নিরাপত্তার জন্য নির্ধারিত ইমেইলে OTP যাচাই করে প্রথম Admin Account তৈরি করুন।</p>
<?php if ($success): ?>
<div class="note" role="status"><strong>Admin Account সফলভাবে তৈরি হয়েছে।</strong><br>প্রাথমিক সেটআপ এখন স্থায়ীভাবে বন্ধ।</div>
<p><a href="/admin/login.php">Admin Login-এ যান →</a></p>
<?php else: ?>
<?php if ($error !== ''): ?><p class="error" role="alert"><?=h($error)?></p><?php endif; ?>
<?php if ($step === 'request'): ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
<input type="hidden" name="action" value="request_otp">
<label for="email">নির্ধারিত Admin ইমেইল</label>
<input id="email" name="email" type="email" value="<?=h($initialEmail)?>" autocomplete="email" required maxlength="254">
<p class="hint">OTP যাবে: <?=h($initialEmail)?>। OTP-এর মেয়াদ ১০ মিনিট।</p>
<button type="submit">ইমেইলে OTP পাঠান</button>
</form>
<?php else: ?>
<?php if ($otpSent): ?><p class="note" role="status">OTP ইমেইলে পাঠানো হয়েছে। ইনবক্স ও Spam ফোল্ডার দেখুন।</p><?php endif; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
<input type="hidden" name="action" value="create_admin">
<label for="otp">৬ সংখ্যার OTP</label><input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
<label for="password">নতুন পাসওয়ার্ড (কমপক্ষে ১৪ অক্ষর)</label><input id="password" name="password" type="password" minlength="14" autocomplete="new-password" required>
<label for="confirm_password">পাসওয়ার্ড নিশ্চিত করুন</label><input id="confirm_password" name="confirm_password" type="password" minlength="14" autocomplete="new-password" required>
<p class="hint">OTP ১০ মিনিট কার্যকর থাকবে এবং সর্বোচ্চ ৫ বার যাচাইয়ের সুযোগ থাকবে।</p>
<button type="submit">OTP যাচাই করে Admin তৈরি করুন</button>
</form>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="request_otp"><input type="hidden" name="email" value="<?=h($initialEmail)?>"><button type="submit">নতুন OTP পাঠান</button></form>
<?php endif; ?>
<?php endif; ?>
</section></main></body></html>
