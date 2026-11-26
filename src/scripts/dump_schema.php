<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'c:/xampp/htdocs/ThesisWeb/config/db.php';
$tables = fetchAll("SHOW TABLES");
foreach ($tables as $t) {
    $tableName = array_values($t)[0];
    echo "Table: $tableName\n";
    $cols = fetchAll("DESC $tableName");
    foreach ($cols as $c) {
        echo "  - " . $c['Field'] . " (" . $c['Type'] . ")\n";
    }
    echo "\n";
}
?>
