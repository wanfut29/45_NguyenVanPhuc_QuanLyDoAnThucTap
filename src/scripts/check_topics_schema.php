<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
function desc($table, $conn) {
    echo "\nTable: $table\n";
    try {
        $res = $conn->query("DESCRIBE $table");
        while($r = $res->fetch(PDO::FETCH_ASSOC)) {
            echo " - " . $r['Field'] . " (" . $r['Type'] . ")\n";
        }
    } catch (Exception $e) {
        echo " Error: " . $e->getMessage() . "\n";
    }
}
desc('topics', $conn);
desc('enterprise_topics', $conn);
desc('enterprises', $conn);
