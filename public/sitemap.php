<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
header('Content-Type: application/xml; charset=UTF-8');
$base=rtrim((string)((getenv('APP_BASE_URL') ?: getenv('RENDER_EXTERNAL_URL') ?: '')),'/');
if($base===''){$host=preg_replace('/[^a-zA-Z0-9.:-]/','',(string)($_SERVER['HTTP_HOST']??''));$base='https://'.$host;}
$urls=[['loc'=>$base.'/','freq'=>'weekly','priority'=>'1.0'],['loc'=>$base.'/learn.php','freq'=>'daily','priority'=>'0.8']];
foreach(db()->query('SELECT slug,updated_at FROM topics WHERE is_published=TRUE') as $row){$urls[]=['loc'=>$base.'/topics/'.rawurlencode($row['slug']),'lastmod'=>substr((string)$row['updated_at'],0,10),'freq'=>'weekly','priority'=>'0.7'];}
foreach(db()->query('SELECT slug,updated_at FROM articles WHERE is_published=TRUE') as $row){$urls[]=['loc'=>$base.'/articles/'.rawurlencode($row['slug']),'lastmod'=>substr((string)$row['updated_at'],0,10),'freq'=>'monthly','priority'=>'0.6'];}
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach($urls as $url){echo '<url><loc>'.htmlspecialchars($url['loc'],ENT_XML1|ENT_QUOTES,'UTF-8').'</loc>';if(!empty($url['lastmod']))echo '<lastmod>'.htmlspecialchars($url['lastmod'],ENT_XML1,'UTF-8').'</lastmod>';echo '<changefreq>'.$url['freq'].'</changefreq><priority>'.$url['priority'].'</priority></url>';}
echo '</urlset>';
