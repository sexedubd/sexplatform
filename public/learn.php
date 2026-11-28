<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
$lang = ($_GET['lang'] ?? 'bn') === 'en' ? 'en' : 'bn';
$q = trim((string)($_GET['q'] ?? ''));
$topicSlug = trim((string)($_GET['topic'] ?? ''));
$topicStmt=db()->query('SELECT slug,title_bn,title_en FROM topics WHERE is_published=TRUE ORDER BY title_bn');
$topicList=$topicStmt->fetchAll();
$sql = "SELECT id,slug,title_bn,title_en,body_bn,body_en,source_name,reviewed_at,created_at FROM articles WHERE is_published=TRUE";
$params=[];
if($topicSlug!==''){$sql.=' AND topic_id=(SELECT id FROM topics WHERE slug=:topic AND is_published=TRUE)';$params['topic']=$topicSlug;}
if($q!==''){
 $sql.=" AND (title_bn ILIKE :q OR title_en ILIKE :q OR body_bn ILIKE :q OR body_en ILIKE :q)";
 $params['q']='%'.$q.'%';
}
$sql.=" ORDER BY reviewed_at DESC NULLS LAST, created_at DESC LIMIT 50";
$stmt=db()->prepare($sql);$stmt->execute($params);$articles=$stmt->fetchAll();
$title=$lang==='bn'?'শিক্ষামূলক পাঠাগার':'Learning library';
if($topicSlug!==''){foreach($topicList as $topic){if($topic['slug']===$topicSlug){$title=$lang==='bn'?$topic['title_bn']:$topic['title_en'];break;}}}
?>
<!doctype html><html lang="<?=h($lang)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="SexEdu educational library: reviewed, science-based health information."><title><?=h($title)?> · SexEdu</title><link rel="stylesheet" href="/assets/style.css"></head><body><header class="topbar"><a class="brand" href="/"><span class="brand-mark">S</span><span>Sex<span class="brand-accent">Edu</span><small>জানুন · বুঝুন · সচেতন থাকুন</small></span></a><nav class="nav"><a href="/">হোম</a><a href="/#about">আমাদের সম্পর্কে</a></nav><div class="nav-actions"><a class="lang" href="?lang=<?=$lang==='bn'?'en':'bn'?>"><?=$lang==='bn'?'EN':'বাংলা'?></a></div></header><main class="section-wrap"><div class="section-heading"><div><span class="section-kicker">SCIENCE-BASED LEARNING</span><h2><?=h($title)?></h2></div><p>সম্পাদকীয়ভাবে পর্যালোচিত শিক্ষামূলক লেখা</p></div><div class="topic-filters" style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0"><?php foreach($topicList as $topic):?><a class="lang" style="padding:8px 13px;border:1px solid var(--line);border-radius:9px" href="/learn.php?topic=<?=rawurlencode($topic['slug'])?>&lang=<?=h($lang)?>"><?=h($lang==='bn'?$topic['title_bn']:$topic['title_en'])?></a><?php endforeach;?></div><form method="get" style="display:flex;gap:10px;margin:20px 0 28px"><input name="q" value="<?=h($q)?>" placeholder="বিষয় বা শব্দ দিয়ে খুঁজুন" style="flex:1;min-width:0;padding:12px;border-radius:10px;border:1px solid var(--line);background:#0d2427;color:white"><input type="hidden" name="lang" value="<?=h($lang)?>"><input type="hidden" name="topic" value="<?=h($topicSlug)?>"><button class="primary-btn" type="submit" style="border:0;cursor:pointer">খুঁজুন</button></form><div class="topic-grid"><?php foreach($articles as $article):?><article class="topic-card"><span class="topic-number"><?=h($article['reviewed_at']??'Reviewed')?></span><h3><?=h($lang==='bn'?$article['title_bn']:$article['title_en'])?></h3><p><?=h(mb_strimwidth(strip_tags($lang==='bn'?$article['body_bn']:$article['body_en']),0,180,'…','UTF-8'))?></p><a class="card-arrow" href="/article.php?slug=<?=rawurlencode($article['slug'])?>&lang=<?=h($lang)?>">পড়ুন ↗</a></article><?php endforeach;?><?php if(!$articles):?><article class="topic-card" style="grid-column:1/-1"><h3>এখনো কোনো লেখা প্রকাশিত হয়নি</h3><p>সম্পাদকীয় পর্যালোচনা সম্পন্ন হলে শিক্ষামূলক লেখা এখানে পাওয়া যাবে।</p></article><?php endif;?></div></main><footer><a class="footer-brand" href="/">Sex<span>Edu</span></a><p>জানুন। বুঝুন। সচেতন থাকুন।</p><small>© <?=date('Y')?> SexEdu</small><div class="footer-links"><a href="/editorial-policy.php">সম্পাদকীয় নীতি</a><a href="/privacy.php">গোপনীয়তা নীতি</a></div></footer></body></html>
