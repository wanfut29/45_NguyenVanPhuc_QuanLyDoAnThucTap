<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * MASSIVE SEEDER SCRIPT for ThesisWeb
 * Generates ~2000 records for load testing and AI features testing.
 */
require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/destructive_guard.php';
require_destructive_db_guard();


// Adjust memory and execution time for large datasets
ini_set('memory_limit', '512M');
ini_set('max_execution_time', 300);

echo "Starting Massive Seeder...\n";
$startTime = microtime(true);

$conn->exec("SET FOREIGN_KEY_CHECKS = 0");

$tablesToTruncate = [
    'users', 'topics', 'enterprise_topics', 'registrations', 'registration_rounds', 'enterprises'
];
foreach ($tablesToTruncate as $table) {
    try {
        $conn->exec("TRUNCATE TABLE `$table`");
    } catch (PDOException $e) {}
}

// --- UTILITY DATA ---
$lastNames = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý'];
$middleNames = ['Văn', 'Thị', 'Hoàng', 'Minh', 'Ngọc', 'Hải', 'Xuân', 'Đức', 'Hữu', 'Quang', 'Thế', 'Bảo', 'Gia', 'Tấn', 'Thành', 'Phú', 'Đình'];
$firstNames = ['Anh', 'Tuấn', 'Dũng', 'Thắng', 'Linh', 'Trang', 'Hương', 'Lan', 'Nam', 'Phong', 'Khoa', 'Kiên', 'Tâm', 'Thảo', 'Trí', 'Trung', 'Hùng', 'Cường', 'An', 'Bình', 'Hòa'];

$itSkills = ['Java', 'Python', 'C++', 'C#', 'PHP', 'JavaScript', 'TypeScript', 'React', 'Angular', 'Vue', 'Node.js', 'Spring Boot', 'Laravel', 'Django', 'MySQL', 'PostgreSQL', 'MongoDB', 'Docker', 'Kubernetes', 'AWS', 'Azure', 'Machine Learning', 'Deep Learning', 'Computer Vision', 'NLP', 'Data Science', 'Big Data', 'IoT', 'Blockchain', 'Cybersecurity'];

function getRandomName() {
    global $lastNames, $middleNames, $firstNames;
    return $lastNames[array_rand($lastNames)] . ' ' . $middleNames[array_rand($middleNames)] . ' ' . $firstNames[array_rand($firstNames)];
}

function getRandomSkills($min = 3, $max = 7) {
    global $itSkills;
    $keys = array_rand($itSkills, rand($min, $max));
    $selected = [];
    if(is_array($keys)) {
        foreach($keys as $k) $selected[] = $itSkills[$k];
    } else {
        $selected[] = $itSkills[$keys];
    }
    return json_encode($selected);
}

function getRandomCapabilityVector() {
    $vector = [];
    for($i=0; $i<10; $i++) {
        $vector[] = round(lcg_value(), 2);
    }
    return json_encode($vector);
}

function getRandomEmbedding() {
    $vector = [];
    for($i=0; $i<384; $i++) { 
        $vector[] = round((lcg_value() * 2) - 1, 4); 
    }
    return json_encode($vector);
}

$passwordHash = password_hash('123456', PASSWORD_DEFAULT);

// --- 1. SEED STAFF (Deans & Secretaries) ---
echo "Seeding Staff...\n";
$roles = ['dean', 'secretary', 'secretary'];
$staffIds = [];
for($i=1; $i<=10; $i++) {
    $role = $roles[array_rand($roles)];
    $username = "staff_$i";
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$username, $passwordHash, getRandomName(), "$username@ctut.edu.vn", $role]);
    $staffIds[] = $conn->lastInsertId();
}

// --- 2. SEED LECTURERS (Target: 40) ---
echo "Seeding Lecturers...\n";
$lecturerIds = [];
$ranks = ['ThS.', 'TS.', 'PGS.TS.'];
for($i=1; $i<=40; $i++) {
    $username = "lecturer_$i";
    $fullName = $ranks[array_rand($ranks)] . ' ' . getRandomName();
    $expertise = json_decode(getRandomSkills(1, 3))[0]; 
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, academic_rank, expertise, max_students_quota, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute([$username, $passwordHash, $fullName, "$username@ctut.edu.vn", 'lecturer', $ranks[array_rand($ranks)], $expertise, rand(5, 15)]);
    $lecturerIds[] = $conn->lastInsertId();
}

// --- 3. SEED ENTERPRISES (Target: 50) ---
echo "Seeding Enterprises...\n";
$enterpriseIds = [];
$companyNames = ['FPT Software', 'TMA Solutions', 'VNG', 'Viettel', 'VNPT', 'KMS Technology', 'NashTech', 'Harvey Nash', 'Global CyberSoft', 'DXC Technology', 'LogiGear', 'BOSCH', 'DEK Technologies'];
for($i=1; $i<=50; $i++) {
    $username = "enterprise_$i";
    $cName = $companyNames[array_rand($companyNames)] . " " . rand(100, 999);
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$username, $passwordHash, $cName, "contact@ent$i.com", 'enterprise']);
    $uId = $conn->lastInsertId();
    $enterpriseIds[] = $uId;
    
    $stmt2 = $conn->prepare("INSERT INTO enterprises (id, name, full_name_vn, tax_code, email, representative_name, address, is_verified, trust_score) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)");
    $stmt2->execute([$uId, $cName, "Công ty TNHH $cName", "031" . rand(1000000, 9999999), "contact@ent$i.com", getRandomName(), "Khu CNC, Q9, TP.HCM", rand(30, 50)/10]);
}

// --- 4. SEED STUDENTS (Target: 1000) ---
echo "Seeding Students...\n";
$studentIds = [];
$classes = ['CNTT21', 'KTPM21', 'KHMT21', 'HTTT21'];

$conn->beginTransaction();
for($i=1; $i<=1000; $i++) {
    $class = $classes[array_rand($classes)];
    $username = $class . str_pad($i, 4, '0', STR_PAD_LEFT);
    $gpa = round(1.5 + (lcg_value() * 2.5), 2);
    $skills = getRandomSkills();
    $capVector = getRandomCapabilityVector();
    $credits = rand(100, 150);
    
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, class_name, gpa, skills, capability_vector, credits_accumulated, total_credits_required, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 150, 1)");
    $stmt->execute([$username, $passwordHash, getRandomName(), "$username@student.ctut.edu.vn", 'student', $class, $gpa, $skills, $capVector, $credits]);
    $studentIds[] = $conn->lastInsertId();
    
    if ($i % 100 == 0) {
        $conn->commit();
        $conn->beginTransaction();
    }
}
$conn->commit();

// --- 5. SEED REGISTRATION ROUNDS ---
echo "Seeding Registration Rounds...\n";
$conn->exec("INSERT INTO registration_rounds (semester, academic_year, start_date, end_date, status) VALUES ('2', '2025-2026', DATE_SUB(NOW(), INTERVAL 1 MONTH), DATE_ADD(NOW(), INTERVAL 1 MONTH), 'open')");

// --- 6. SEED TOPICS (Target: 400) ---
// 200 Lecturer Topics (Thesis), 100 Enterprise Topics (Internship), 100 Lecturer Topics (Internship)
echo "Seeding Topics...\n";
$topicIdsThesis = [];
$topicIdsInternship = [];

$conn->beginTransaction();
for($i=1; $i<=300; $i++) { // 300 Lecturer Topics
    $type = ($i <= 200) ? 'thesis' : 'internship';
    $title = ($type == 'thesis') ? "Nghiên cứu và ứng dụng " . $itSkills[array_rand($itSkills)] . " trong quản lý " . rand(1, 100) : "Đề tài thực tập " . $itSkills[array_rand($itSkills)] . " " . rand(1, 100);
    $desc = "Mô tả chi tiết cho đề tài $title. Yêu cầu sinh viên có kiến thức cơ bản.";
    
    $lecturerId = $lecturerIds[array_rand($lecturerIds)];
    $embVector = getRandomEmbedding();
    
    $stmt = $conn->prepare("INSERT INTO topics (title, description, type, lecturer_id, creator_id, source, max_slots, status, approval_status, description_vector) VALUES (?, ?, ?, ?, ?, 'lecturer', ?, 'open', 'approved', ?)");
    $stmt->execute([$title, $desc, $type, $lecturerId, $lecturerId, rand(1, 3), $embVector]);
    $topicId = $conn->lastInsertId();
    
    if ($type == 'thesis') $topicIdsThesis[] = $topicId;
    else $topicIdsInternship[] = $topicId;
    
    if ($i % 50 == 0) {
        $conn->commit();
        $conn->beginTransaction();
    }
}
$conn->commit();

// 100 Enterprise Topics
echo "Seeding Enterprise Topics...\n";
$conn->beginTransaction();
for($i=1; $i<=100; $i++) {
    $entId = $enterpriseIds[array_rand($enterpriseIds)];
    $title = "Thực tập vị trí Software Engineer " . rand(1, 100);
    $desc = "Mô tả thực tập tại công ty.";
    $reqSkills = getRandomSkills(2, 5);
    $embVector = getRandomEmbedding();
    
    $stmt = $conn->prepare("INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, status, skills_vector, audit_status) VALUES (?, ?, ?, ?, 'active', ?, 'approved')");
    $stmt->execute([$entId, $title, $desc, $reqSkills, $embVector]);
    $entTopicId = $conn->lastInsertId();
    
    if ($i % 50 == 0) {
        $conn->commit();
        $conn->beginTransaction();
    }
}
$conn->commit();

// --- 7. SEED REGISTRATIONS (Target: 800) ---
echo "Seeding Registrations...\n";
$conn->beginTransaction();
$regCount = 0;
// We'll register 800 students randomly to thesis or internship topics
$activeStudents = array_slice($studentIds, 0, 800);
foreach($activeStudents as $sId) {
    $type = rand(0, 1) ? 'thesis' : 'internship';
    $topicId = ($type == 'thesis') ? $topicIdsThesis[array_rand($topicIdsThesis)] : $topicIdsInternship[array_rand($topicIdsInternship)];
    
    $statusArr = ['pending', 'approved', 'rejected', 'in_progress'];
    $status = $statusArr[array_rand($statusArr)];
    
    $stmt = $conn->prepare("INSERT INTO registrations (student_id, topic_id, type, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$sId, $topicId, $type, $status]);
    
    $regCount++;
    if ($regCount % 100 == 0) {
        $conn->commit();
        $conn->beginTransaction();
    }
}
$conn->commit();

// Re-enable checks
$conn->exec("SET FOREIGN_KEY_CHECKS = 1");

$endTime = microtime(true);
$duration = round($endTime - $startTime, 2);

echo "----------------------------------------\n";
echo "MASSIVE SEEDING COMPLETED SUCCESSFULLY!\n";
echo "Generated $regCount registrations for 1000 students and 400 topics.\n";
echo "Execution time: $duration seconds.\n";
?>
