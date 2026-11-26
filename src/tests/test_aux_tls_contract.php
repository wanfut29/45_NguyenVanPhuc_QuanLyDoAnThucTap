<?php
declare(strict_types=1);
require_once __DIR__.'/../services/GoogleIntegrationHttp.php';
$trusted=($argv[1]??'')==='trusted';
$host=($argv[1]??'')==='wrong-host'?'127.0.0.1':'localhost';
$ctx=stream_context_create(['http'=>['timeout'=>3],'ssl'=>GoogleIntegrationHttp::tlsOptions()]);
$result=@file_get_contents('https://'.$host.':8444/',false,$ctx);
$ok=$trusted?($result!==false):($result===false);
echo ($ok?'PASS':'FAIL').' TLS '.($argv[1]??'untrusted')."\n";
exit($ok?0:1);
