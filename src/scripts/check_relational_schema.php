<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
function desc($table, $conn) {
    echo "\n--- Table: $table ---\n";
    try {
        $res = $conn->query("DESCRIBE $table");
        while($r = $res->fetch(PDO::FETCH_ASSOC)) {
            echo " - " . $r['Field'] . " (" . $r['Type'] . ")\n";
        }
    } catch (Exception $e) {
        echo "Table $table NOT FOUND.\n";
    }
}

$tables = [
    'users', 'topics', 'registrations', 'grades', 
    'defense_councils', 'defense_council_members', 
    'ai_suggestions', 'topic_change_requests', 'enterprise_topics'
];

foreach ($tables as $t) desc($t, $conn);
