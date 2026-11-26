<?php
require_once '../config/db.php';
$student = fetchOne("SELECT username, full_name, gpa, conduct_points, credits_accumulated, skills, expertise FROM users WHERE username = 'KTPM2300001'");
echo json_encode($student);
?>
