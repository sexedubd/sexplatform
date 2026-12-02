<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_admin();
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $q = db()->prepare('SELECT password_hash FROM admin_users WHERE id=:id');
    $q->execute(['id'=>$user['id']]); $hash = (string)$q->fetchColumn();
    if (!password_verify($current, $hash)) $error = 'বর্তমান পাসওয়ার্ড সঠিক নয়।';
    elseif (strlen($new) < 14) $error = 'নতুন পাসওয়ার্ড কমপক্ষে ১৪ অক্ষরের হতে হবে।';
    elseif ($new !== $confirm) $error = 'নতুন পাসওয়ার্ড ও নিশ্চিতকরণ মিলছে না।';
    elseif (password_verify($new, $hash)) $error = 'নতুন পাসওয়ার্ডটি আগের পাসওয়ার্ডের মতো হতে পারবে না।';
    else {
        $update = db()->prepare('UPDATE admin_users SET password_hash=:hash,auth_version=auth_version+1 WHERE id=:id');
        $update->execute(['hash'=>password_hash($new, PASSWORD_DEFAULT),'id'=>$user['id']]);
        audit('admin.password_changed');
        session_regenerate_id(true);
        $_SESSION['auth_version'] = (int)$user['auth_version'] + 1;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['regenerated_at'] = time();
        $success = 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে।';
    }
}
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Password · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>
.wrap{max-width:620px;margin:50px auto;padding:24px}.panel{padding:26px;border:1px solid var(--line);border-radius:16px;background:#0d2427}label{display:block;margin:16px 0 6px}input{width:100%;padding:12px;border:1px solid var(--line);border-radius:9px;background:#071719;color:white}.btn{margin-top:20px;padding:12px 18px;background:var(--teal);border:0;border-radius:9px;font-weight:700}.msg{padding:10px;border-radius:8px;margin:12px 0}.err{background:#552820;color:#ffd0c8}.ok{background:#123e32;color:#b8f5d8}
</style></head><body><main class="wrap"><p><a href="/admin/">← ড্যাশবোর্ড</a></p><section class="panel"><h1>নিজের পাসওয়ার্ড পরিবর্তন</h1><p>কমপক্ষে ১৪ অক্ষরের শক্তিশালী ও অন্য কোথাও ব্যবহার না করা পাসওয়ার্ড দিন।</p><?php if($error):?><div class="msg err"><?=h($error)?></div><?php endif;?><?php if($success):?><div class="msg ok"><?=h($success)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><label for="current_password">বর্তমান পাসওয়ার্ড</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required><label for="new_password">নতুন পাসওয়ার্ড</label><input id="new_password" type="password" name="new_password" minlength="14" autocomplete="new-password" required><label for="confirm_password">নতুন পাসওয়ার্ড নিশ্চিত করুন</label><input id="confirm_password" type="password" name="confirm_password" minlength="14" autocomplete="new-password" required><button class="btn" type="submit">পাসওয়ার্ড আপডেট</button></form></section></main></body></html>
