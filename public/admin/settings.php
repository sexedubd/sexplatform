<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_admin();
if ($user['role'] !== 'admin') { http_response_code(403); exit('শুধু অ্যাডমিন ওয়েবসাইট সেটিংস পরিবর্তন করতে পারবেন।'); }
$allowed = ['site_name','tagline_bn','tagline_en','meta_description_bn','meta_description_en','logo_url'];
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = [];
    foreach ($allowed as $key) $values[$key] = trim((string)($_POST[$key] ?? ''));
    if ($values['site_name'] === '' || mb_strlen($values['site_name']) > 80) $error = 'ওয়েবসাইটের নাম ১–৮০ অক্ষরের মধ্যে দিন।';
    elseif (mb_strlen($values['meta_description_bn']) > 300 || mb_strlen($values['meta_description_en']) > 300) $error = 'Meta Description সর্বোচ্চ ৩০০ অক্ষরের হতে পারবে।';
    elseif ($values['logo_url'] !== '' && !preg_match('~^(?:/assets/[a-zA-Z0-9._/-]+|https://[a-zA-Z0-9.-]+(?::[0-9]+)?/[a-zA-Z0-9._/?=&%-]*)$~', $values['logo_url'])) $error = 'লোগোর ঠিকানা /assets/ এর ভেতরের ফাইল অথবা HTTPS URL হতে হবে।';
    if ($error === '') {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO site_settings(setting_key,setting_value,updated_at) VALUES(:key,:value,NOW()) ON CONFLICT(setting_key) DO UPDATE SET setting_value=EXCLUDED.setting_value,updated_at=NOW()');
            foreach ($values as $key=>$value) $stmt->execute(['key'=>$key,'value'=>$value]);
            $pdo->commit(); audit('settings.update','site_settings'); $success = 'ওয়েবসাইট সেটিংস সংরক্ষণ হয়েছে।';
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = 'সেটিংস সংরক্ষণ করা যায়নি। ডেটাবেজ সংযোগ ও মাইগ্রেশন পরীক্ষা করুন।'; }
    }
}
$rows = db()->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll();
$current = []; foreach ($rows as $row) $current[$row['setting_key']] = $row['setting_value'];
$defaults = ['site_name'=>'SexEdu','tagline_bn'=>'জানুন · বুঝুন · সচেতন থাকুন','tagline_en'=>'Learn · Understand · Stay informed','meta_description_bn'=>'','meta_description_en'=>'','logo_url'=>''];
$current = array_merge($defaults,$current);
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Website Settings · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>
.wrap{max-width:850px;margin:40px auto;padding:0 20px}.panel{padding:25px;border:1px solid var(--line);border-radius:16px;background:#0d2427}.field{margin:17px 0}.field label{display:block;margin-bottom:7px;color:var(--muted)}input,textarea{box-sizing:border-box;width:100%;padding:12px;border:1px solid var(--line);border-radius:9px;background:#071719;color:white;font:inherit}textarea{min-height:90px}.btn{padding:12px 18px;border:0;border-radius:9px;background:var(--teal);font-weight:700}.msg{padding:12px;border-radius:9px;margin:12px 0}.err{background:#552820;color:#ffd0c8}.ok{background:#123e32;color:#b8f5d8}.hint{color:var(--muted);font-size:13px}
</style></head><body><main class="wrap"><p><a href="/admin/">← ড্যাশবোর্ড</a></p><section class="panel"><h1>ওয়েবসাইট সেটিংস</h1><p>সাইটের পরিচিতি, বাংলা-ইংরেজি SEO এবং লোগোর ঠিকানা নির্ধারণ করুন।</p><?php if($error):?><div class="msg err"><?=h($error)?></div><?php endif;?><?php if($success):?><div class="msg ok"><?=h($success)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
<div class="field"><label for="site_name">ওয়েবসাইটের নাম</label><input id="site_name" name="site_name" maxlength="80" required value="<?=h($current['site_name'])?>"></div>
<div class="field"><label for="tagline_bn">বাংলা ট্যাগলাইন</label><input id="tagline_bn" name="tagline_bn" maxlength="180" value="<?=h($current['tagline_bn'])?>"></div>
<div class="field"><label for="tagline_en">English tagline</label><input id="tagline_en" name="tagline_en" maxlength="180" value="<?=h($current['tagline_en'])?>"></div>
<div class="field"><label for="meta_description_bn">বাংলা Meta Description</label><textarea id="meta_description_bn" name="meta_description_bn" maxlength="300"><?=h($current['meta_description_bn'])?></textarea></div>
<div class="field"><label for="meta_description_en">English Meta Description</label><textarea id="meta_description_en" name="meta_description_en" maxlength="300"><?=h($current['meta_description_en'])?></textarea></div>
<div class="field"><label for="logo_url">Logo URL (ঐচ্ছিক)</label><input id="logo_url" name="logo_url" maxlength="500" value="<?=h($current['logo_url'])?>" placeholder="/assets/logo.svg অথবা https://..."><p class="hint">শুধু নিজের ওয়েবসাইটের /assets/ ফাইল বা HTTPS ঠিকানা গ্রহণ করা হবে।</p></div>
<button class="btn" type="submit">সেটিংস সংরক্ষণ</button></form></section></main></body></html>
