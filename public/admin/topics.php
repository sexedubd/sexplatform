<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user=require_admin();$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if($user['role']!=='admin'){http_response_code(403);exit('শুধু অ্যাডমিন বিষয়/ক্যাটাগরি পরিবর্তন করতে পারবেন।');}
 $action=(string)($_POST['action']??'');
 if($action==='save'){
  $id=(int)($_POST['id']??0);$slug=trim((string)($_POST['slug']??''));$bn=trim((string)($_POST['title_bn']??''));$en=trim((string)($_POST['title_en']??''));
  $summaryBn=trim((string)($_POST['summary_bn']??''));$summaryEn=trim((string)($_POST['summary_en']??''));$published=isset($_POST['is_published']);
  if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug)||$bn===''||$en===''){$message='সঠিক Slug এবং বাংলা ও ইংরেজি নাম দিতে হবে।';}
  else{
   $data=['slug'=>$slug,'bn'=>$bn,'en'=>$en,'sbn'=>$summaryBn,'sen'=>$summaryEn,'pub'=>$published];
   if($id>0){$data['id']=$id;$sql='UPDATE topics SET slug=:slug,title_bn=:bn,title_en=:en,summary_bn=:sbn,summary_en=:sen,is_published=:pub,updated_at=NOW() WHERE id=:id';db()->prepare($sql)->execute($data);audit('topic.update','topic',$id);}
   else{$sql='INSERT INTO topics(slug,title_bn,title_en,summary_bn,summary_en,is_published) VALUES(:slug,:bn,:en,:sbn,:sen,:pub) RETURNING id';$st=db()->prepare($sql);$st->execute($data);$newId=(int)$st->fetchColumn();audit('topic.create','topic',$newId);}
   $message='বিষয় সংরক্ষণ হয়েছে।';
  }
 }elseif($action==='delete'){
  $id=(int)($_POST['id']??0);
  $st=db()->prepare('SELECT COUNT(*) FROM articles WHERE topic_id=:id');$st->execute(['id'=>$id]);
  if((int)$st->fetchColumn()>0){$message='এই বিষয়ের অধীনে আর্টিকেল আছে। আগে সেগুলো অন্য বিষয়ে সরান।';}
  else{db()->prepare('DELETE FROM topics WHERE id=:id')->execute(['id'=>$id]);audit('topic.delete','topic',$id);$message='বিষয় মুছে ফেলা হয়েছে।';}
 }
}
$edit=null;if(isset($_GET['edit'])){$st=db()->prepare('SELECT * FROM topics WHERE id=:id');$st->execute(['id'=>(int)$_GET['edit']]);$edit=$st->fetch()?:null;}
$rows=db()->query('SELECT t.*,COUNT(a.id) AS article_count FROM topics t LEFT JOIN articles a ON a.topic_id=t.id GROUP BY t.id ORDER BY t.updated_at DESC')->fetchAll();
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>বিষয় পরিচালনা · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>
.wrap{max-width:1100px;margin:38px auto;padding:0 20px}.panel{padding:22px;margin:22px 0;border:1px solid var(--line);border-radius:16px;background:#0d2427}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{margin-bottom:13px}.field label{display:block;color:var(--muted);font-size:13px;margin-bottom:5px}.field input,.field textarea{width:100%;padding:11px;border:1px solid var(--line);border-radius:9px;background:#071719;color:white;font:inherit}.field textarea{min-height:90px}.wide{grid-column:1/-1}.btn{padding:11px 17px;border:0;border-radius:9px;background:var(--teal);font-weight:700;cursor:pointer}.msg{padding:12px;background:#153c35;border-radius:9px;color:#a2f1df}.table-scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:600px}td,th{text-align:left;padding:12px;border-bottom:1px solid var(--line)}th{color:var(--mint)}td a{color:var(--teal)}@media(max-width:650px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}}
</style></head><body><header class="topbar"><a class="brand" href="/admin/"><span class="brand-mark">S</span><span>Sex<span class="brand-accent">Edu</span><small>Topic management</small></span></a><div class="nav-actions"><a class="lang" href="/admin/">ড্যাশবোর্ড</a><a class="nav-cta" href="/admin/logout.php">Logout</a></div></header>
<main class="wrap"><h1>বিষয় ও ক্যাটাগরি পরিচালনা</h1><p>শিক্ষামূলক বিষয় তৈরি, সম্পাদনা ও প্রকাশের অবস্থা নিয়ন্ত্রণ করুন।</p><?php if($message):?><p class="msg"><?=h($message)?></p><?php endif;?>
<?php if($user['role']==='admin'):?><section class="panel"><h2><?=$edit?'বিষয় সম্পাদনা':'নতুন বিষয় তৈরি'?></h2><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><div class="grid">
<div class="field"><label>Slug (English)</label><input name="slug" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?=h($edit['slug']??'')?>"></div>
<div class="field"><label>বাংলা নাম</label><input name="title_bn" required value="<?=h($edit['title_bn']??'')?>"></div>
<div class="field"><label>English name</label><input name="title_en" required value="<?=h($edit['title_en']??'')?>"></div>
<div class="field"><label><input type="checkbox" name="is_published" value="1" style="width:auto" <?=!empty($edit['is_published'])?'checked':''?>> প্রকাশিত বিষয়</label></div>
<div class="field"><label>বাংলা সংক্ষিপ্ত পরিচিতি</label><textarea name="summary_bn"><?=h($edit['summary_bn']??'')?></textarea></div>
<div class="field"><label>English summary</label><textarea name="summary_en"><?=h($edit['summary_en']??'')?></textarea></div>
</div><button class="btn" type="submit">সংরক্ষণ করুন</button></form></section><?php else:?><p class="msg">আপনার অ্যাকাউন্টে বিষয় সম্পাদনার অনুমতি নেই।</p><?php endif;?>
<section class="panel"><h2>সকল বিষয়</h2><div class="table-scroll"><table><thead><tr><th>বিষয়</th><th>Slug</th><th>আর্টিকেল</th><th>অবস্থা</th><th>অ্যাকশন</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['title_bn'])?></td><td><?=h($r['slug'])?></td><td><?=(int)$r['article_count']?></td><td><?=$r['is_published']?'প্রকাশিত':'খসড়া'?></td><td><?php if($user['role']==='admin'):?><a href="?edit=<?=(int)$r['id']?>">সম্পাদনা</a><?php if((int)$r['article_count']===0):?> · <form method="post" style="display:inline" onsubmit="return confirm('বিষয়টি মুছে ফেলবেন?')"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button style="background:none;border:0;color:#ff9b91;cursor:pointer">মুছুন</button></form><?php endif;?><?php else:?>শুধু দেখুন<?php endif;?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5">কোনো বিষয় তৈরি হয়নি।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>