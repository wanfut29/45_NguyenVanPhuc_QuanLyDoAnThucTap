<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../shared/Infrastructure/Configuration/Env.php';
require_once __DIR__ . '/../shared/Infrastructure/Database/DatabaseConnection.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/TsaRecordRepositoryInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Persistence/SqlTsaRecordRepository.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlTsaRecordRepository;

$dbName = $argv[1] ?? (getenv('DB_DATABASE') ?: 'st_cert_tr02i_h2_a_20261003');
$regId = isset($argv[2]) ? (int)$argv[2] : 9999;
$workerId = isset($argv[3]) ? (int)$argv[3] : 0;
$host = getenv('DB_HOST') ?: 'smart_mysql';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$socket = getenv('DB_SOCKET') ?: '';

putenv("DB_DATABASE={$dbName}");
putenv("DB_HOST={$host}");
putenv("DB_PORT={$port}");
putenv("DB_USERNAME={$user}");
putenv("DB_PASSWORD={$pass}");
if ($socket !== '') {
    putenv("DB_SOCKET={$socket}");
    $_ENV['DB_SOCKET'] = $socket;
}
$_ENV['DB_DATABASE'] = $dbName;
$_ENV['DB_HOST'] = $host;
$_ENV['DB_PORT'] = (string)$port;
$_ENV['DB_USERNAME'] = $user;
$_ENV['DB_PASSWORD'] = $pass;

DatabaseConnection::resetInstance();
$db = DatabaseConnection::getInstance();
$repo = new SqlTsaRecordRepository($db);

if (!$repo->acquireLock($regId, 10)) {
    echo "LOCKED\n";
    exit(30);
}

try {
    if ($repo->existsForRegistration($regId)) {
        echo "ALREADY_ISSUED\n";
        exit(20);
    }
    
    // Simulate concurrent work / external delay
    usleep(200000); 
    
    $repo->saveRecord($regId, "hash_{$workerId}", "token_{$workerId}", "sig_{$workerId}");
    echo "INSERTED\n";
    exit(10);
} finally {
    $repo->releaseLock($regId);
}
