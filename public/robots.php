<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=UTF-8');
$base=rtrim((string)(getenv('APP_BASE_URL')?:''),'/');
echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /src/\nDisallow: /database/\nDisallow: /scripts/\n";
if($base!=='') echo "Sitemap: ".$base."/sitemap.xml\n";
