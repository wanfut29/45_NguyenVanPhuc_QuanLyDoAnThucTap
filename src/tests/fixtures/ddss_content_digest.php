<?php
declare(strict_types=1);
function ddssContentDigest(PDO $db): string {
 $all=[];
 foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
  if (!preg_match('/^[a-z_]+$/D',$table)) { throw new RuntimeException('INVALID_TABLE'); }
  $rows=$db->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
  $encoded=array_map(static fn(array $row):string=>json_encode($row,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION),$rows);sort($encoded,SORT_STRING);$all[$table]=hash('sha256',json_encode($encoded,JSON_THROW_ON_ERROR));
 }ksort($all);return hash('sha256',json_encode($all,JSON_THROW_ON_ERROR));
}
