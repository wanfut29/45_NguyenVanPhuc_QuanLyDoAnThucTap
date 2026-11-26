<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('APP_ENV')!=='test'||getenv('TWIN_OWNER')!=='20261102'||!preg_match('/^st_cert_faculty_twin_(demo|restore)_20261102$/D',(string)getenv('DB_NAME')))throw new RuntimeException('OWNED_RESTORE_ONLY');
require '/var/www/src/config/db.php';
$manifest=json_decode(file_get_contents('/twin/DATA_VALIDATION/snapshot_full_frozen.json'),true,512,JSON_THROW_ON_ERROR);$tables=array_keys($manifest['table_sha256']);$pending=array_fill_keys($tables,true);$done=[];$counts=[];
if((int)$conn->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn()!==1)throw new RuntimeException('FOREIGN_KEYS_REQUIRED');
foreach($tables as$t)if((int)$conn->query('SELECT COUNT(*) FROM `'.$t.'`')->fetchColumn()!==0)throw new RuntimeException('RESTORE_REQUIRES_FRESH_EMPTY_DB');
$edges=$conn->query('SELECT TABLE_NAME,REFERENCED_TABLE_NAME FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND referenced_table_name IS NOT NULL')->fetchAll(PDO::FETCH_ASSOC);
$conn->beginTransaction();try{while($pending){$progress=false;foreach(array_keys($pending)as$t){$blocked=false;foreach($edges as$e)if($e['TABLE_NAME']===$t&&$e['REFERENCED_TABLE_NAME']!==$t&&isset($pending[$e['REFERENCED_TABLE_NAME']])){$blocked=true;break;}if($blocked)continue;
$bytes=file_get_contents('/twin/private/snapshot_full_frozen/'.$t.'.json');if(!hash_equals($manifest['table_sha256'][$t],hash('sha256',$bytes)))throw new RuntimeException('SNAPSHOT_HASH_MISMATCH');$rows=json_decode($bytes,true,512,JSON_THROW_ON_ERROR);if($rows&&isset($rows[0]['id']))usort($rows,fn($a,$b)=>(int)$a['id']<=>(int)$b['id']);
foreach($rows as$r){$cols=array_keys($r);$q=$conn->prepare('INSERT INTO `'.$t.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');$q->execute(array_values($r));}$counts[$t]=count($rows);unset($pending[$t]);$progress=true;}
if(!$progress)throw new RuntimeException('RESTORE_FK_CYCLE_NEEDS_REVIEW');}$conn->commit();}catch(Throwable$e){$conn->rollBack();throw$e;}
echo json_encode(['database'=>getenv('DB_NAME'),'restored_tables'=>count($counts),'rows'=>array_sum($counts),'foreign_keys_enabled'=>1,'method'=>'Exact private all-column snapshot restoration, never a workflow seed','source_snapshot'=>'snapshot_full_frozen']);
