<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_admin();
$checks = [];
$checks[] = ['label'=>'PHP Runtime','value'=>PHP_VERSION,'ok'=>version_compare(PHP_VERSION,'8.3.0','>=')];
$checks[] = ['label'=>'PDO PostgreSQL Extension','value'=>extension_loaded('pdo_pgsql')?'Enabled':'Missing', 'ok'=>extension_loaded('pdo_pgsql')];
$dbVersion = 'Unavailable'; $dbOk = false;
try { $dbVersion = (string)db()->query('SHOW server_version')->fetchColumn(); $dbOk = true; }
catch (Throwable $e) { $dbVersion = 'Connection unavailable'; }
$checks[] = ['label'=>'PostgreSQL Connection','value'=>$dbOk?'Connected':'Unavailable','ok'=>$dbOk];
$checks[] = ['label'=>'PostgreSQL Version','value'=>$dbOk?$dbVersion:'Not available','ok'=>$dbOk];
$settingsOk = false; try { $settingsOk = (bool)db()->query("SELECT to_regclass('public.site_settings')")->fetchColumn(); } catch (Throwable $e) {}
$checks[] = ['label'=>'Website Settings Table','value'=>$settingsOk?'Ready':'Migration required','ok'=>$settingsOk];
$attemptsOk = false; try { $attemptsOk = (bool)db()->query("SELECT to_regclass('public.admin_login_attempts')")->fetchColumn(); } catch (Throwable $e) {}
$checks[] = ['label'=>'Login Security Table','value'=>$attemptsOk?'Ready':'Migration required','ok'=>$attemptsOk];
$healthy = count(array_filter($checks,fn($c)=>!$c['ok']))===0;
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>System Health · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>
.wrap{max-width:850px;margin:40px auto;padding:0 20px}.panel{padding:25px;border:1px solid var(--line);border-radius:16px;background:#0d2427}.check{display:flex;justify-content:space-between;gap:18px;padding:15px 0;border-bottom:1px solid var(--line)}.status{font-weight:700}.good{color:#8fe0bd}.bad{color:#ff9b91}.summary{padding:12px;border-radius:9px;background:<?=$healthy?'#123e32':'#552820'?>;color:<?=$healthy?'#b8f5d8':'#ffd0c8'?>}
</style></head><body><main class="wrap"><p><a href="/admin/">← ড্যাশবোর্ড</a></p><section class="panel"><h1>System Health</h1><p class="summary"><?=$healthy?'প্রাথমিক সিস্টেম চেকগুলো ঠিক আছে।':'কিছু কনফিগারেশন বা মাইগ্রেশন সম্পন্ন করা প্রয়োজন।'?></p><?php foreach($checks as $c):?><div class="check"><span><?=h($c['label'])?></span><span class="status <?=$c['ok']?'good':'bad'?>"><?=h($c['value'])?></span></div><?php endforeach;?><p style="color:var(--muted);font-size:13px">এই প্যানেল কেবল অ্যাডমিনদের জন্য। কোনো পাসওয়ার্ড, সংযোগ URL বা গোপন পরিবেশ ভেরিয়েবল এখানে দেখানো হয় না।</p></section></main></body></html>
