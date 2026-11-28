<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
$lang = ($_GET['lang'] ?? 'bn') === 'en' ? 'en' : 'bn';
$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = db()->prepare('SELECT title_bn,title_en,body_bn,body_en,source_name,source_url,reviewed_at,created_at,updated_at FROM articles WHERE slug=:slug AND is_published=TRUE LIMIT 1');
$stmt->execute(['slug'=>$slug]);
$article=$stmt->fetch();
if(!$article){http_response_code(404);}
$title=$article?($lang==='bn'?$article['title_bn']:$article['title_en']):'লেখাটি পাওয়া যায়নি';
$body=$article?($lang==='bn'?$article['body_bn']:$article['body_en']):'এই লেখা বর্তমানে প্রকাশিত নয় অথবা ঠিকানাটি সঠিক নয়।';
$description=mb_strimwidth(trim(preg_replace('/\\s+/u',' ',strip_tags($body))??''),0,155,'…','UTF-8');
$base=rtrim((string)((getenv('APP_BASE_URL') ?: getenv('RENDER_EXTERNAL_URL') ?: '')),'/');
$canonical=$base.'/articles/'.rawurlencode($slug);
$published=$article && !empty($article['created_at']) ? date('c',strtotime((string)$article['created_at'])) : null;
$modified=$article && !empty($article['updated_at']) ? date('c',strtotime((string)$article['updated_at'])) : $published;
$structured=$article?[
 '@context'=>'https://schema.org','@type'=>'Article','headline'=>$title,
 'description'=>$description,'inLanguage'=>$lang==='bn'?'bn-BD':'en',
 'mainEntityOfPage'=>$canonical?:null,'datePublished'=>$published,
 'dateModified'=>$modified,'publisher'=>['@type'=>'Organization','name'=>'SexEdu']
]:null;
?><!doctype html><html lang="<?=h($lang)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="<?=h($description)?>"><meta name="robots" content="<?=$article?'index,follow':'noindex,follow'?>"><?php if($article && $base):?><link rel="canonical" href="<?=h($canonical)?>"><?php endif;?><meta property="og:type" content="article"><meta property="og:site_name" content="SexEdu"><meta property="og:title" content="<?=h($title)?> · SexEdu"><meta property="og:description" content="<?=h($description)?>"><?php if($article && $published):?><meta property="article:published_time" content="<?=h($published)?>"><?php endif;?><meta name="twitter:card" content="summary"><meta name="twitter:title" content="<?=h($title)?> · SexEdu"><meta name="twitter:description" content="<?=h($description)?>"><?php if($structured):?><script type="application/ld+json"><?=json_encode($structured,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php endif;?><title><?=h($title)?> · SexEdu</title><link rel="stylesheet" href="/assets/style.css"><style>.article{max-width:850px;margin:55px auto;padding:0 22px}.article h1{font-size:clamp(32px,5vw,48px);line-height:1.3}.article-body{white-space:pre-wrap;color:#d2e5df;font-size:18px;line-height:2}.source{margin-top:35px;padding:18px;border:1px solid var(--line);border-radius:12px;color:var(--muted);font-size:13px}.source a{color:var(--teal)}</style></head><body><header class="topbar"><a class="brand" href="/"><span class="brand-mark">S</span><span>Sex<span class="brand-accent">Edu</span><small>জানুন · বুঝুন · সচেতন থাকুন</small></span></a><div class="nav-actions"><a class="lang" href="/learn.php?lang=<?=h($lang)?>">পাঠাগার</a></div></header><main class="article"><a class="lang" href="/learn.php?lang=<?=h($lang)?>">← পাঠাগারে ফিরুন</a><h1><?=h($title)?></h1><?php if($article):?><p class="section-kicker">EDITORIALLY REVIEWED · <?=h($article['reviewed_at']??'')?></p><?php endif;?><div class="article-body"><?=h($body)?></div><?php if($article && $article['source_name']):?><aside class="source"><strong>তথ্যসূত্র:</strong> <?=h($article['source_name'])?><?php if($article['source_url']):?> · <a href="<?=h($article['source_url'])?>" target="_blank" rel="noopener noreferrer">মূল উৎস দেখুন ↗</a><?php endif;?></aside><?php endif;?><p class="source">এটি সাধারণ শিক্ষামূলক তথ্য, ব্যক্তিগত চিকিৎসা-পরামর্শ নয়। ব্যক্তিগত স্বাস্থ্য সমস্যায় যোগ্য স্বাস্থ্যকর্মীর পরামর্শ নিন।</p></main></body></html>
