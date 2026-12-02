<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_admin();
if ($user['role'] !== 'admin') { http_response_code(403); exit('শুধু Admin এই পৃষ্ঠা ব্যবহার করতে পারবেন।'); }
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'create') {
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $role = (string)($_POST['role'] ?? 'editor');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 14 || !in_array($role, ['admin','editor'], true)) {
                throw new RuntimeException('সঠিক ইমেইল, বৈধ ভূমিকা এবং কমপক্ষে ১৪ অক্ষরের পাসওয়ার্ড দিন।');
            }
            $stmt = db()->prepare('INSERT INTO admin_users(email,password_hash,role) VALUES(:email,:hash,:role)');
            $stmt->execute(['email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role]);
            $newId = (int)db()->lastInsertId();
            audit('user.create','admin_user',$newId);
            $message = 'নতুন ব্যবহারকারী তৈরি হয়েছে।';
        } elseif ($action === 'update' && $id > 0) {
            if ($id === (int)$user['id']) { throw new RuntimeException('নিজের ভূমিকা বা অ্যাকাউন্ট স্ট্যাটাস এই পৃষ্ঠা থেকে পরিবর্তন করা যাবে না।'); }
            $role = (string)($_POST['role'] ?? 'editor');
            $active = isset($_POST['is_active']);
            if (!in_array($role, ['admin','editor'], true)) { throw new RuntimeException('ভূমিকা সঠিক নয়।'); }
            $target = db()->prepare('SELECT id,role,is_active FROM admin_users WHERE id=:id FOR UPDATE');
            db()->beginTransaction();
            $target->execute(['id'=>$id]); $old=$target->fetch();
            if (!$old) { throw new RuntimeException('ব্যবহারকারী পাওয়া যায়নি।'); }
            if ($old['role']==='admin' && ( (!$active) || $role!=='admin' ) && (int)db()->query("SELECT COUNT(*) FROM admin_users WHERE role='admin' AND is_active=TRUE")->fetchColumn() <= 1) {
                throw new RuntimeException('শেষ সক্রিয় Admin-কে নিষ্ক্রিয় বা Editor করা যাবে না।');
            }
            db()->prepare('UPDATE admin_users SET role=:role,is_active=:active,auth_version=auth_version + CASE WHEN role IS DISTINCT FROM :role OR is_active IS DISTINCT FROM :active THEN 1 ELSE 0 END WHERE id=:id')->execute(['role'=>$role,'active'=>$active,'id'=>$id]);
            db()->commit();
            audit('user.update','admin_user',$id);
            $message = 'ব্যবহারকারীর তথ্য আপডেট হয়েছে।';
        } elseif ($action === 'reset_password' && $id > 0) {
            $password = (string)($_POST['password'] ?? '');
            if (strlen($password) < 14) { throw new RuntimeException('নতুন পাসওয়ার্ড কমপক্ষে ১৪ অক্ষরের হতে হবে।'); }
            db()->prepare('UPDATE admin_users SET password_hash=:hash,auth_version=auth_version+1 WHERE id=:id')->execute(['hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id]);
            audit('user.password_reset','admin_user',$id);
            $message = 'পাসওয়ার্ড রিসেট হয়েছে। ব্যবহারকারীকে নতুন পাসওয়ার্ড নিরাপদভাবে জানান।';
        }
    } catch (Throwable $e) {
        if (db()->inTransaction()) { db()->rollBack(); }
        $error = $e instanceof PDOException && $e->getCode()==='23505' ? 'এই ইমেইল দিয়ে অ্যাকাউন্ট আগে থেকেই আছে।' : $e->getMessage();
    }
}
$rows=db()->query('SELECT id,email,role,is_active,last_login_at,created_at FROM admin_users ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>User Management · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>.wrap{max-width:1100px;margin:38px auto;padding:0 20px}.panel{padding:22px;margin:20px 0;border:1px solid var(--line);border-radius:16px;background:#0d2427}.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}label{display:block;color:var(--muted);margin:8px 0 5px}input,select{width:100%;padding:11px;border:1px solid var(--line);border-radius:9px;background:#071719;color:white}.btn{padding:10px 14px;border:0;border-radius:9px;background:var(--teal);font-weight:700;cursor:pointer}.table-scroll{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}td,th{text-align:left;padding:12px;border-bottom:1px solid var(--line);vertical-align:top}.msg,.err{padding:12px;border-radius:9px}.msg{background:#153c35}.err{background:#552820;color:#ffd0c8}.smallform{display:flex;gap:7px;align-items:center;flex-wrap:wrap}.smallform input,.smallform select{width:auto;max-width:180px}.muted{color:var(--muted)}@media(max-width:650px){.grid{grid-template-columns:1fr}}</style></head><body><header class="topbar"><a class="brand" href="/admin/"><span class="brand-mark">S</span><span>Sex<span class="brand-accent">Edu</span><small>User management</small></span></a><div class="nav-actions"><a class="lang" href="/admin/">ড্যাশবোর্ড</a><a class="nav-cta" href="/admin/logout.php">Logout</a></div></header><main class="wrap"><h1>ব্যবহারকারী পরিচালনা</h1><p class="muted">শুধু Admin এই পৃষ্ঠা ব্যবহার করতে পারবেন।</p><?php if($message):?><p class="msg"><?=h($message)?></p><?php endif;?><?php if($error):?><p class="err"><?=h($error)?></p><?php endif;?>
<section class="panel"><h2>নতুন ব্যবহারকারী</h2><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="create"><div class="grid"><div><label>ইমেইল</label><input type="email" name="email" maxlength="254" required></div><div><label>ভূমিকা</label><select name="role"><option value="editor">Editor</option><option value="admin">Admin</option></select></div><div><label>অস্থায়ী পাসওয়ার্ড (কমপক্ষে ১৪ অক্ষর)</label><input type="password" name="password" minlength="14" autocomplete="new-password" required></div></div><p><button class="btn">অ্যাকাউন্ট তৈরি করুন</button></p></form></section>
<section class="panel"><h2>ব্যবহারকারীর তালিকা</h2><div class="table-scroll"><table><thead><tr><th>ইমেইল</th><th>বর্তমান ভূমিকা</th><th>স্ট্যাটাস</th><th>সর্বশেষ লগইন</th><th>পরিবর্তন</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=h($row['email'])?><?php if((int)$row['id']===(int)$user['id']):?> <strong>(আপনি)</strong><?php endif;?></td><td><?=h($row['role'])?></td><td><?=$row['is_active']?'সক্রিয়':'নিষ্ক্রিয়'?></td><td><?=h((string)($row['last_login_at']??'কখনো নয়'))?></td><td><?php if((int)$row['id']!==(int)$user['id']):?><form class="smallform" method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><select name="role"><option value="editor" <?=$row['role']==='editor'?'selected':''?>>Editor</option><option value="admin" <?=$row['role']==='admin'?'selected':''?>>Admin</option></select><label><input type="checkbox" name="is_active" value="1" style="width:auto" <?=$row['is_active']?'checked':''?>> সক্রিয়</label><button class="btn">আপডেট</button></form><form class="smallform" method="post" style="margin-top:8px"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><input type="password" name="password" minlength="14" placeholder="নতুন পাসওয়ার্ড" autocomplete="new-password" required><button class="btn">পাসওয়ার্ড রিসেট</button></form><?php else:?><span class="muted">নিজের অ্যাকাউন্ট সুরক্ষিত</span><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section></main></body></html>