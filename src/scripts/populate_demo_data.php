<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * scripts/populate_demo_data.php
 * 
 * Script bổ sung thông tin kỹ năng, GPA và Vector AI cho sinh viên để demo.
 */
require_once __DIR__ . '/../config/db.php';

echo "<pre>";
echo "--- Bắt đầu bổ sung dữ liệu Sinh viên ---\n";

$skillSets = [
    "PHP, Laravel, MySQL, JavaScript, Tailwind CSS",
    "React, Next.js, TypeScript, Node.js, REST API",
    "Flutter, Dart, Firebase, Mobile App Design",
    "Python, TensorFlow, Data Analysis, Machine Learning",
    "Java, Spring Boot, Microservices, Docker, Kubernetes",
    "C#, .NET Core, SQL Server, Entity Framework",
    "Network Security, Pentest, Linux Administration, CCNA",
    "UI/UX Design, Figma, Adobe XD, Frontend Development",
    "Blockchain, Solidity, Smart Contracts, Web3.js",
    "Vue.js, Nuxt.js, Bootstrap, PHP, MongoDB"
];

$students = fetchAll("SELECT id, full_name, expertise, gpa FROM users WHERE role = 'student'");

$count = 0;
foreach ($students as $s) {
    $updates = [];
    $params = [];
    
    // 1. Bổ sung kỹ năng nếu trống
    if (empty($s['expertise'])) {
        $skills = $skillSets[array_rand($skillSets)];
        $updates[] = "expertise = ?";
        $params[] = $skills;
        $s['expertise'] = $skills; // Cập nhật để tính vector
    }

    // 2. Bổ sung GPA nếu trống hoặc bằng 0
    if (empty($s['gpa']) || $s['gpa'] == 0) {
        $gpa = rand(25, 39) / 10.0;
        $updates[] = "gpa = ?";
        $params[] = $gpa;
    }

    // 3. Bổ sung Tín chỉ và Điểm rèn luyện
    $credits = rand(110, 148);
    $conduct = rand(65, 98);
    $updates[] = "credits_accumulated = ?";
    $params[] = $credits;
    $updates[] = "conduct_points = ?";
    $params[] = $conduct;
    $updates[] = "total_credits_required = ?";
    $params[] = 150;

    // 4. Tạo Vector AI giả lập (768 chiều)
    $vector = [];
    for ($i = 0; $i < 768; $i++) {
        $vector[] = (float)rand(-100, 100) / 1000.0;
    }
    
    // Thêm "tín hiệu" vào vector dựa trên kỹ năng để matching chuẩn hơn
    $skills = strtolower($s['expertise']);
    if (str_contains($skills, 'php') || str_contains($skills, 'laravel')) {
        $vector[10] += 0.6; // PHP dimension
    }
    if (str_contains($skills, 'react') || str_contains($skills, 'vue')) {
        $vector[20] += 0.6; // Frontend dimension
    }
    if (str_contains($skills, 'python') || str_contains($skills, 'learning')) {
        $vector[30] += 0.6; // AI dimension
    }
    if (str_contains($skills, 'flutter') || str_contains($skills, 'mobile')) {
        $vector[40] += 0.6; // Mobile dimension
    }

    $updates[] = "expertise_vector = ?";
    $params[] = json_encode($vector);

    if (!empty($updates)) {
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
        $params[] = $s['id'];
        execute($sql, $params);
        $count++;
    }
}

echo "Thành công: Đã cập nhật thông tin cho $count sinh viên.\n";
echo "--- Hoàn tất ---\n";
echo "</pre>";
