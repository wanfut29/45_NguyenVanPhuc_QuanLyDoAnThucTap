<?php
declare(strict_types=1);

/** Offline BM2.5 renderer XSS regression. Synthetic data only; no DB/bootstrap. */
require_once __DIR__ . '/../modules/Evaluation/Domain/Bm25SourceContract.php';
require_once __DIR__ . '/../modules/Evaluation/Presentation/AssessmentDocumentRenderer.php';

function expectSafe(bool $condition, string $name): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL " . $name . PHP_EOL);
        exit(1);
    }
    echo "PASS " . $name . PHP_EOL;
}

$payload = '<script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">x</a>';
$view = __DIR__ . '/../modules/Evaluation/Presentation/views/bm25_source_v1.php';
$fields = [
    'decision_read' => $payload,
    'presentation_duration' => '15',
    'review_comments' => $payload,
    'discussion' => $payload,
    'deliberation' => $payload,
    'resolution' => 'Thông qua, không cần chỉnh sửa',
    'corrections' => $payload,
    'closing_time' => '10:30'
];
$document = [
    'source_form' => 'BM25',
    'template' => ['bm25_template' => [
        'version' => 1,
        'definition_sha256' => hash_file('sha256', $view)
    ]],
    'metadata' => [
        'semester' => 'SYN',
        'academic_year' => '2025-2026',
        'student_name' => $payload,
        'student_code' => $payload,
        'topic_title' => $payload . ' Hợp lệ & hiển thị',
        'supervisor_name' => $payload
    ],
    'record' => [
        'id' => 1,
        'version' => 1,
        'content' => ['bm25_fields' => $fields],
        'submitted_ts' => 1791600000,
        'approved_by' => 0,
        'approved_ts' => null
    ],
    'evaluation_at' => 1791600000,
    'defenses' => [['location' => $payload]],
    'registration_id' => 1,
    'kind' => 'MINUTES',
    'pdf_export' => false,
    'state' => 'DRAFT',
    'score' => ['final' => null],
    'people' => [5 => $payload],
    'assigned' => ['chair' => 5, 'examiner' => 5, 'secretary' => 5]
];

$html = \SmartThesis\Modules\Evaluation\Presentation\AssessmentDocumentRenderer::html($document);
expectSafe(!str_contains($html, '<script>alert(1)</script>'), 'script markup is encoded');
expectSafe(!str_contains($html, '<img src=x onerror='), 'event-handler markup is encoded');
expectSafe(!str_contains($html, '<a href="javascript:'), 'javascript anchor markup is encoded');
expectSafe(str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'encoded payload remains visible as text');
expectSafe(str_contains($html, 'Hợp lệ &amp; hiển thị'), 'ordinary text and ampersands render safely');
echo "COUNCIL_XSS_OFFLINE: PASS/5" . PHP_EOL;
