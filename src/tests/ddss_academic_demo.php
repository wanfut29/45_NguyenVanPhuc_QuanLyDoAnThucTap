<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
if(getenv('APP_ENV')!=='test'){exit(78);}
if(getenv('DB_HOST')!=='st04f-mysql'||getenv('DB_NAME')!=='st_cert_grading_20261017_defense01'){exit(78);}
require __DIR__.'/../config/db.php';require __DIR__.'/fixtures/ddss_versioned_policy.php';require __DIR__.'/fixtures/ddss_academic_demo.php';
academicDemoGuard($conn);$profile=$argv[1]??'baseline';$path=getenv('DDSS_REGISTRY_PATH');$backup='/task-evidence/academic-demo-baseline.json';
if(!is_file($backup)){file_put_contents($backup,file_get_contents($path));chmod($backup,0600);}
$base=json_decode(file_get_contents($backup),true,32,JSON_THROW_ON_ERROR);$registry=academicDemoProfile($base,$profile);if($profile!=='baseline')academicDemoPrepare($conn);
file_put_contents($path,$profile==='baseline'?file_get_contents($backup):json_encode($registry,JSON_THROW_ON_ERROR));chmod($path,0600);
echo json_encode(['classification'=>'CLI_SYNTHETIC_DEMONSTRATION_ONLY','profile'=>$profile,'not_an_institutional_approval'=>true])."\n";
