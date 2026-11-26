<?php
/**
 * tests/test_privacy.php
 * 
 * Kiểm thử cơ chế Privacy Redaction (DataRedactionService)
 */

require_once __DIR__ . '/TestAssistant.php';
require_once __DIR__ . '/../services/DataRedactionService.php';

TestAssistant::section("TESTING: Privacy & Redaction");

$privacy = new DataRedactionService();

// Kịch bản 1: Ẩn danh văn bản thô
$rawText = "Chào thầy, em là Nguyễn Văn A (MSSV: SV123456). Email của em là student@gmail.com, số điện thoại 0912345678.";
$redacted = $privacy->redact($rawText);

TestAssistant::log("Original: $rawText");
TestAssistant::log("Redacted: $redacted");

TestAssistant::assert(!str_contains($redacted, "SV123456"), "MSSV phải được che.");
TestAssistant::assert(str_contains($redacted, "[REDACTED_ID]"), "MSSV phải được thay bằng tag [REDACTED_ID].");
TestAssistant::assert(!str_contains($redacted, "student@gmail.com"), "Email phải được che.");
TestAssistant::assert(str_contains($redacted, "[REDACTED_PHONE]"), "Số điện thoại phải được che.");

// Kịch bản 2: Ẩn danh Payload JSON (cho AI)
$payload = [
    'student_name' => 'Lê Anh Tuấn',
    'content' => 'Gửi mail cho tuat@ctuet.edu.vn để hỏi về SV01',
    'metadata' => ['id' => 'B12345']
];

$redactedPayload = $privacy->securePayload($payload, ['Lê Anh Tuấn']);

TestAssistant::log("Redacted Payload: " . json_encode($redactedPayload));

TestAssistant::assert($redactedPayload['student_name'] === '[REDACTED_NAME]', "Key student_name phải được che.");
TestAssistant::assert(!str_contains($redactedPayload['content'], "tuat@ctuet.edu.vn"), "Email trong content phải được che.");
TestAssistant::assert(!str_contains(json_encode($redactedPayload), "B12345"), "ID trong metadata cũng phải được che.");

TestAssistant::log("Privacy Redaction testing completed.");
