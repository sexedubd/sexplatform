<?php
declare(strict_types=1);
final class Database {
 public static function connect(): ?PDO {
  $url=getenv('DATABASE_URL');
  if(!$url) return null;
  $p=parse_url($url);
  if($p===false||empty($p['host'])||empty($p['path'])) throw new RuntimeException('Invalid DATABASE_URL');
  $dsn=sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',$p['host'],$p['port']??5432,ltrim($p['path'],'/'),getenv('DB_SSLMODE')?:'prefer');
  return new PDO($dsn,$p['user']??'',isset($p['pass'])?rawurldecode($p['pass']):'',[
   PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
  ]);
 }
}
