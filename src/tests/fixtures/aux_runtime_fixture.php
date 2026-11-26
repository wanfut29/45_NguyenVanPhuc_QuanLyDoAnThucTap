<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/db.php';
if (!in_array(getenv('DB_NAME'), ['st_aux_restore_test','st_aux_restore_test_v2','st_demo_synthetic_v1'], true) || getenv('APP_ENV') !== 'local') {
    throw new RuntimeException('DISPOSABLE_FIXTURE_ONLY');
}
$db = SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
$hash=password_hash('Data0@Synth!2024', PASSWORD_BCRYPT);
// Legacy canonical tests require an explicitly provisioned active admin at ID 1.
if (!fetchOne('SELECT id FROM users WHERE id=1')) {
    execute("INSERT INTO users(id,username,password,full_name,email,role,is_active,is_deleted,account_status) VALUES (1,?,?,?,?, 'admin',1,0,'active')",
        ['aux_fixed_admin',$hash,'SYNTHETIC fixed test admin','aux_fixed_admin@test.invalid']);
}
$names=['admin_main'=>'admin','sv0001'=>'student','gv0001'=>'lecturer','dean_khoa'=>'dean',
    'aux_lecturer2'=>'lecturer','aux_lecturer3'=>'lecturer','aux_lecturer4'=>'lecturer','aux_student2'=>'student'];
foreach ($names as $name=>$role) {
    if (!fetchOne('SELECT id FROM users WHERE username=?',[$name])) {
        execute('INSERT INTO users (username,password,full_name,email,role,is_active,is_deleted,account_status,thesis_eligible,gpa,credits_accumulated,total_credits_required,academic_rank,max_students_quota) VALUES (?,?,?,?,?,1,0,?,1,3.5,135,140,?,8)',
            [$name,$hash,'SYNTHETIC '.$name,$name.'@test.invalid',$role,'active','TS']);
    }
}
$student=fetchOne('SELECT id FROM users WHERE username=?',['sv0001'])['id'];
$lecturer=fetchOne('SELECT id FROM users WHERE username=?',['gv0001'])['id'];
$topic=fetchOne('SELECT id FROM topics WHERE title=?',['AUX SYNTHETIC local fixture']);
if (!$topic) {
    execute("INSERT INTO topics (title,description,lecturer_id,creator_id,max_slots,status,approval_status,type) VALUES (?,?,?,?,10,'open','approved','thesis')",['AUX SYNTHETIC local fixture','Synthetic non-sensitive fixture only',$lecturer,$lecturer]);
    $topic=['id'=>lastId()];
}
if (!fetchOne('SELECT id FROM registrations WHERE student_id=? AND topic_id=?',[$student,$topic['id']])) {
    execute("INSERT INTO registrations (student_id,topic_id,lecturer_id,status,approved_at) VALUES (?,?,?,'approved',NOW())",[$student,$topic['id'],$lecturer]);
}
echo "SYNTHETIC_RUNTIME_FIXTURE_READY\n";
