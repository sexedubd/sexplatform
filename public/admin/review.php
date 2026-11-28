<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_admin();
if ($user['role'] !== 'admin') { http_response_code(403); exit('শুধু Admin এই পৃষ্ঠা ব্যবহার করতে পারবেন।'); }
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'approve') {
        $stmt = db()->prepare("SELECT source_name,source_url,reviewed_at FROM articles WHERE id=:id AND workflow_status='review'");
        $stmt->execute(['id'=>$id]); $article = $stmt->fetch();
        if (!$article) { $message = 'পর্যালোচনার জন্য আর্টিকেলটি পাওয়া যায়নি।'; }
        elseif (empty($article['source_name']) || empty($article['source_url']) || empty($article['reviewed_at']) || !filter_var($article['source_url'], FILTER_VALIDATE_URL)) { $message = 'প্রকাশের আগে উৎসের নাম, সঠিক URL ও পর্যালোচনার তারিখ আবশ্যক।'; }
        else { db()->prepare("UPDATE articles SET is_published=TRUE,workflow_status='published',reviewed_by=:uid,workflow_updated_at=NOW(),updated_at=NOW() WHERE id=:id")->execute(['uid'=>$user['id'],'id'=>$id]); audit('article.approve','article',$id); $message='আর্টিকেল অনুমোদন ও প্রকাশ করা হয়েছে।'; }
    } elseif ($action === 'return') {
        db()->prepare("UPDATE articles SET is_published=FALSE,workflow_status='draft',reviewed_by=:uid,workflow_updated_at=NOW(),updated_at=NOW() WHERE id=:id AND workflow_status='review'")->execute(['uid'=>$user['id'],'id'=>$id]); audit('article.return_to_draft','article',$id); $message='আর্টিকেলটি সংশোধনের জন্য Draft-এ ফেরত পাঠানো হয়েছে।';
    }
}
$rows=db()->query("SELECT a.id,a.title_bn,a.title_en,a.slug,a.source_name,a.source_url,a.reviewed_at,a.updated_at,t.title_bn AS topic_title,u.email AS submitted_email FROM articles a LEFT JOIN topics t ON t.id=a.topic_id LEFT JOIN admin_users u ON u.id=a.submitted_by WHERE a.workflow_status='review' ORDER BY a.workflow_updated_at ASC")->fetchAll();
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Review Queue · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>.wrap{max-width:1000px;margin:38px auto;padding:0 20px}.panel{padding:22px;margin:18px 0;border:1px solid var(--line);border-radius:16px;background:#0d2427}.muted{color:var(--muted)}.btn{padding:10px 15px;border:0;border-radius:8px;background:var(--teal);font-weight:700;cursor:pointer}.return{background:#34484a;color:white}.msg{padding:12px;background:#153c35;border-radius:9px}</style></head><body><header class="topbar"><a class="brand" href="/admin/"><span class="brand-mark">S</span><span>Sex<span class="brand-accent">Edu</span><small>Editorial review</small></span></a><div class="nav-actions"><a class="lang" href="/admin/">ড্যাশবোর্ড</a><a class="nav-cta" href="/admin/logout.php">Logout</a></div></header><main class="wrap"><h1>প্রকাশের আগে পর্যালোচনা</h1><p class="muted">Editor-এর জমা দেওয়া লেখা যাচাই করে অনুমোদন অথবা সংশোধনের জন্য ফেরত পাঠান।</p><?php if($message):?><p class="msg"><?=h($message)?></p><?php endif;?><?php foreach($rows as $row):?><section class="panel"><h2><?=h($row['title_bn'])?></h2><p class="muted"><?=h($row['title_en'])?> · <?=h($row['topic_title']??'বিষয় নির্ধারিত নয়')?> · জমাদানকারী: <?=h($row['submitted_email']??'—')?></p><p>তথ্যসূত্র: <?=h($row['source_name']??'—')?> · পর্যালোচনার তারিখ: <?=h((string)($row['reviewed_at']??'—'))?></p><?php if(!empty($row['source_url'])):?><p><a href="<?=h($row['source_url'])?>" target="_blank" rel="noopener noreferrer">তথ্যসূত্র খুলুন</a></p><?php endif;?><p><a href="/admin/articles.php?edit=<?=(int)$row['id']?>">আর্টিকেল সম্পাদনা</a></p><form method="post" style="display:flex;gap:10px;flex-wrap:wrap"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="btn" name="action" value="approve">অনুমোদন ও প্রকাশ</button><button class="btn return" name="action" value="return">Draft-এ ফেরত</button></form></section><?php endforeach;?><?php if(!$rows):?><section class="panel">এখন কোনো আর্টিকেল পর্যালোচনার অপেক্ষায় নেই।</section><?php endif;?></main></body></html>
