<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
$res = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
while($r = $res->fetch(PDO::FETCH_ASSOC)) {
    echo "Role: {$r['role']} | Count: {$r['count']}\n";
}
