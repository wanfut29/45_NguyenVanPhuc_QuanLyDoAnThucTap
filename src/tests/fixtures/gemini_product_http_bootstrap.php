<?php
declare(strict_types=1);
if (PHP_SAPI==='cli') { return; }
if (getenv('APP_ENV')!=='test' || getenv('AI_SEC_DB_OWNER')!=='TEST_DISPOSABLE'
    || getenv('DB_NAME')!=='ai_up_sec01_fixture') { throw new RuntimeException('TEST_BOOTSTRAP_FORBIDDEN'); }
require '/var/www/html/bootstrap.php';
require __DIR__.'/GeminiProductTestAdapter.php';
$port=new GeminiProductTestAdapter();
$port->fail=is_file('/tmp/ai-product-force-failure');
\SmartThesis\Modules\Intelligence\Presentation\IntelligenceBridge::configure(embeddingPort:$port);
register_shutdown_function(function()use($port){
    file_put_contents('/tmp/ai-product-port.log',json_encode(['path'=>$_SERVER['REQUEST_URI'] ?? '',
        'test_requests'=>$port->requests,'evidence'=>'TEST_DOUBLE','external_requests'=>0])."\n",FILE_APPEND|LOCK_EX);
});
