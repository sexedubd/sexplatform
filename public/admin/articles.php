<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_admin();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $slug = trim((string)($_POST['slug'] ?? ''));
        $bn = trim((string)($_POST['title_bn'] ?? ''));
        $en = trim((string)($_POST['title_en'] ?? ''));
        $bodyBn = trim((string)($_POST['body_bn'] ?? ''));
        $bodyEn = trim((string)($_POST['body_en'] ?? ''));
        $source = trim((string)($_POST['source_name'] ?? ''));
        $sourceUrl = trim((string)($_POST['source_url'] ?? ''));
        $reviewed = trim((string)($_POST['reviewed_at'] ?? ''));
        $topicId = (int)($_POST['topic_id'] ?? 0);
        $publish = $user['role'] === 'admin' ? isset($_POST['is_published']) : false;
        $canSave = true;
        $workflowStatus = $user['role'] === 'admin' ? ($publish ? 'published' : 'draft') : 'review';
        if ($user['role'] !== 'admin' && $id > 0) {
            $current = db()->prepare('SELECT is_published FROM articles WHERE id=:id');
            $current->execute(['id'=>$id]);
            if ((bool)$current->fetchColumn()) { $canSave = false; }
        }
        if (!$canSave) {
            $message = 'প্রকাশিত আর্টিকেল সম্পাদনার জন্য Admin-এর সহায়তা প্রয়োজন।';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || $bn === '' || $en === '' || $bodyBn === '' || $bodyEn === '') {
            $message = 'Slug, দুই ভাষার শিরোনাম ও দুই ভাষার লেখা পূরণ করুন।';
        } elseif ($publish && ($source === '' || $sourceUrl === '' || $reviewed === '')) {
            $message = 'প্রকাশের আগে তথ্যসূত্রের নাম, URL এবং পর্যালোচনার তারিখ দিতে হবে।';
        } elseif ($sourceUrl !== '' && !filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
            $message = 'উৎসের URL সঠিক নয়।';
        } else {
            $data=['slug'=>$slug,'bn'=>$bn,'en'=>$en,'body_bn'=>$bodyBn,'body_en'=>$bodyEn,'source'=>$source ?: null,'url'=>$sourceUrl ?: null,'reviewed'=>$reviewed ?: null,'published'=>$publish,'workflow_status'=>$workflowStatus,'workflow_status_check'=>$workflowStatus,'submitted_by'=>$user['id'],'reviewed_by'=>$publish ? $user['id'] : null,'topic_id'=>$topicId ?: null];
            if ($id > 0) {
                $data['id']=$id;
                $sql="UPDATE articles SET topic_id=:topic_id,slug=:slug,title_bn=:bn,title_en=:en,body_bn=:body_bn,body_en=:body_en,source_name=:source,source_url=:url,reviewed_at=:reviewed,is_published=:published,workflow_status=:workflow_status,submitted_by=CASE WHEN :workflow_status_check='review' THEN :submitted_by ELSE submitted_by END,reviewed_by=CASE WHEN :workflow_status='published' THEN :reviewed_by ELSE reviewed_by END,workflow_updated_at=NOW(),updated_at=NOW() WHERE id=:id";
                db()->prepare($sql)->execute($data); audit('article.update','article',$id);
            } else {
                $sql='INSERT INTO articles(topic_id,slug,title_bn,title_en,body_bn,body_en,source_name,source_url,reviewed_at,is_published,workflow_status,submitted_by,reviewed_by) VALUES(:topic_id,:slug,:bn,:en,:body_bn,:body_en,:source,:url,:reviewed,:published,:workflow_status,:submitted_by,:reviewed_by) RETURNING id';
                $stmt=db()->prepare($sql);$stmt->execute($data);$newId=(int)$stmt->fetchColumn();audit('article.create','article',$newId);
            }
            $message='আর্টিকেল সংরক্ষণ হয়েছে।';
        }
    } elseif ($action === 'delete' && $user['role'] === 'admin') {
        $id=(int)($_POST['id']??0);
        db()->prepare('DELETE FROM articles WHERE id=:id')->execute(['id'=>$id]);audit('article.delete','article',$id);$message='আর্টিকেল মুছে ফেলা হয়েছে।';
    }
}
$edit=null;
if(isset($_GET['edit'])){$stmt=db()->prepare('SELECT * FROM articles WHERE id=:id');$stmt->execute(['id'=>(int)$_GET['edit']]);$edit=$stmt->fetch()?:null;}
$rows=db()->query('SELECT a.id,a.slug,a.title_bn,a.is_published,a.workflow_status,a.created_at,t.title_bn AS topic_title FROM articles a LEFT JOIN topics t ON t.id=a.topic_id ORDER BY a.updated_at DESC LIMIT 100')->fetchAll();
$topics=db()->query('SELECT id,title_bn FROM topics ORDER BY title_bn')->fetchAll();
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Articles · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>
.wrap{max-width:1150px;margin:38px auto;padding:0 20px}.head{display:flex;justify-content:space-between;align-items:center}.head h1{font-size:30px;margin:0}.panel{padding:22px;margin:22px 0;border:1px solid var(--line);border-radius:16px;background:#0d2427}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}label{display:block;color:var(--muted);font-size:13px;margin-bottom:5px}input,textarea{width:100%;padding:11px;border:1px solid var(--line);border-radius:9px;background:#071719;color:white;font:inherit}textarea{min-height:150px}.field{margin-bottom:13px}.wide{grid-column:1/-1}.btn{padding:11px 17px;border:0;border-radius:9px;background:var(--teal);font-weight:700;cursor:pointer}.msg{padding:12px;background:#153c35;border-radius:9px;color:#a2f1df}.table-scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:550px}td,th{text-align:left;padding:12px;border-bottom:1px solid var(--line)}th{color:var(--mint)}td a{color:var(--teal)}.status{color:var(--muted)}@media(max-width:650px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}.head{align-items:flex-start;gap:12px;flex-direction:column}}
</style></head><body><header class="topbar"><a class="brand" href="/admin/"><span class="brand-mark">S</span><span>Sex<span class="brand-accent">Edu</span><small>Content management</small></span></a><div class="nav-actions"><a class="lang" href="/admin/">ড্যাশবোর্ড</a><a class="nav-cta" href="/admin/logout.php">Logout</a></div></header><main class="wrap"><div class="head"><h1>আর্টিকেল পরিচালনা</h1><a href="/admin/articles.php" class="lang">+ নতুন আর্টিকেল</a></div><?php if($message):?><p class="msg"><?=h($message)?></p><?php endif;?>
<section class="panel"><h2><?=$edit?'আর্টিকেল সম্পাদনা':'নতুন আর্টিকেল'?></h2><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h((string)($edit['id']??0))?>"><div class="grid">
<div class="field"><label>Slug (English, hyphen separated)</label><input name="slug" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?=h($edit['slug']??'')?>"></div><div class="field"><label>বিষয় / ক্যাটাগরি</label><select name="topic_id" style="width:100%;padding:11px;border:1px solid var(--line);border-radius:9px;background:#071719;color:white"><option value="0">বিষয় নির্বাচন (ঐচ্ছিক)</option><?php foreach($topics as $topic):?><option value="<?=(int)$topic['id']?>" <?=((int)($edit['topic_id']??0)===(int)$topic['id'])?'selected':''?>><?=h($topic['title_bn'])?></option><?php endforeach;?></select></div><div class="field"><label>বাংলা শিরোনাম</label><input name="title_bn" required value="<?=h($edit['title_bn']??'')?>"></div>
<div class="field"><label>English title</label><input name="title_en" required value="<?=h($edit['title_en']??'')?>"></div><div class="field"><label>উৎসের নাম</label><input name="source_name" value="<?=h($edit['source_name']??'')?>"></div>
<div class="field wide"><label>উৎসের URL</label><input type="url" name="source_url" value="<?=h($edit['source_url']??'')?>"></div>
<div class="field"><label>বাংলা লেখা</label><textarea name="body_bn" required><?=h($edit['body_bn']??'')?></textarea></div><div class="field"><label>English content</label><textarea name="body_en" required><?=h($edit['body_en']??'')?></textarea></div>
<div class="field"><label>পর্যালোচনার তারিখ</label><input type="date" name="reviewed_at" value="<?=h($edit['reviewed_at']??'')?>"></div>
<?php if($user['role']==='admin'):?><div class="field"><label><input type="checkbox" name="is_published" value="1" style="width:auto" <?=!empty($edit['is_published'])?'checked':''?>> প্রকাশ করুন</label></div><?php endif;?>
</div><button class="btn" type="submit">সংরক্ষণ করুন</button></form></section>
<section class="panel"><h2>সাম্প্রতিক আর্টিকেল</h2><div class="table-scroll"><table><thead><tr><th>শিরোনাম</th><th>বিষয়</th><th>Slug</th><th>অবস্থা</th><th>অ্যাকশন</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=h($row['title_bn'])?></td><td><?=h($row['topic_title']??'—')?></td><td><?=h($row['slug'])?></td><td class="status"><?=['published'=>'প্রকাশিত','review'=>'পর্যালোচনাধীন','draft'=>'খসড়া'][$row['workflow_status']??($row['is_published']?'published':'draft')]?></td><td><a href="?edit=<?=(int)$row['id']?>">সম্পাদনা</a><?php if($user['role']==='admin'):?> · <form method="post" style="display:inline" onsubmit="return confirm('মুছে ফেলবেন?')"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button type="submit" style="background:none;border:0;color:#ff9b91;cursor:pointer">মুছুন</button></form><?php endif;?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5">এখনো কোনো আর্টিকেল নেই।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>
