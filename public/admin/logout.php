<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!empty($_SESSION['admin_id'])) audit('admin.logout');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: /admin/login.php'); exit;
}
$user = require_admin();
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Logout · SexEdu</title><link rel="stylesheet" href="/assets/style.css"></head><body><main style="max-width:520px;margin:12vh auto;padding:28px;background:#0d2427;border:1px solid var(--line);border-radius:16px"><h1>লগআউট নিশ্চিত করুন</h1><p>আপনি কি অ্যাডমিন প্যানেল থেকে বের হতে চান?</p><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><button type="submit" style="padding:12px 18px;border:0;border-radius:9px;background:var(--teal);font-weight:700">হ্যাঁ, লগআউট</button> <a href="/admin/">ফিরে যান</a></form></main></body></html>
