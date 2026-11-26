<?php
/**
 * tests/run_all.php — Normalized Comprehensive Test Suite Runner for Smart-Thesis
 *
 * Normalized under BASE-004R:
 * - Explicit criticality classification for all 39 registered suites
 * - Normalized result model: PASSED, FAILED, BLOCKED_MANDATORY, SKIPPED_MANDATORY, BLOCKED_OPTIONAL, SKIPPED_OPTIONAL
 * - Mandatory suite zero-failure exit contract (exit 0 iff all mandatory suites PASS)
 * - Transparent decoupled reporting of optional AI/Trust engineering and research prerequisites
 *
 * Usage: php tests/run_all.php
 */

declare(strict_types=1);

echo "=========================================================\n";
echo "🧪 [Smart-Thesis] RUNNING AUTOMATED SYSTEM TEST SUITE\n";
echo "=========================================================\n\n";

$suites = [
    'test_shared_infrastructure.php' => [
        'id' => 'SUITE-01',
        'name' => 'Shared Infrastructure & Kernel',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_identity_module.php' => [
        'id' => 'SUITE-02',
        'name' => 'Identity & Access Module',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_academic_module.php' => [
        'id' => 'SUITE-03',
        'name' => 'Academic Module',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_topics_module.php' => [
        'id' => 'SUITE-04',
        'name' => 'Topics & Lifecycle Module',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_registration_module.php' => [
        'id' => 'SUITE-05',
        'name' => 'Registration Module (Domain & Repos)',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_submission_module.php' => [
        'id' => 'SUITE-06',
        'name' => 'Submission Module (Domain, Pipeline & Security)',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_defense_module.php' => [
        'id' => 'SUITE-07',
        'name' => 'Defense Module (Council, CSP & Dean Approval Token)',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_evaluation_module.php' => [
        'id' => 'SUITE-08',
        'name' => 'Evaluation Module (Grading, Appeals & Post-Defense)',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_matching.php' => [
        'id' => 'SUITE-09',
        'name' => 'Algorithm (Gale-Shapley Matching)',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_compliance_rules.php' => [
        'id' => 'SUITE-10',
        'name' => 'Compliance & Regulatory Rules',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_privacy.php' => [
        'id' => 'SUITE-11',
        'name' => 'Privacy Vault & PII Redaction',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_scheduler.php' => [
        'id' => 'SUITE-12',
        'name' => 'Council Scheduling (CSP)',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_security_integrity.php' => [
        'id' => 'SUITE-13',
        'name' => 'Security, Digital Signature & TSA',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_advanced_features.php' => [
        'id' => 'SUITE-14',
        'name' => 'Topic Duplication & Letter Lifecycle',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_b2b_portal.php' => [
        'id' => 'SUITE-15',
        'name' => 'B2B Enterprise Portal',
        'classification' => 'MANDATORY_INTEGRATION',
        'criticality' => 'MANDATORY',
    ],
    'test_p0_security.php' => [
        'id' => 'SUITE-16',
        'name' => 'P0 Security Containment',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_p1_security.php' => [
        'id' => 'SUITE-17',
        'name' => 'Core P1 Security & Boundary Hardening',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_p1_csrf_matrix.php' => [
        'id' => 'SUITE-18',
        'name' => 'Contextual CSRF Matrix & Boundaries',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_auth_hardening.php' => [
        'id' => 'SUITE-19',
        'name' => 'Authentication, Recovery & Enterprise Verification',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_p1_xss_output.php' => [
        'id' => 'SUITE-20',
        'name' => 'XSS Output Encoding & Remediation (M7.1B3)',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_m72a_presentation_boundaries.php' => [
        'id' => 'SUITE-21',
        'name' => 'Presentation Boundaries & Delegation (M7.2A)',
        'classification' => 'MANDATORY_ARCHITECTURE',
        'criticality' => 'MANDATORY',
    ],
    'test_m72b_service_boundaries.php' => [
        'id' => 'SUITE-22',
        'name' => 'Service & Architecture Boundaries (M7.2B)',
        'classification' => 'MANDATORY_ARCHITECTURE',
        'criticality' => 'MANDATORY',
    ],
    'test_m73_operational_readiness.php' => [
        'id' => 'SUITE-23',
        'name' => 'Observability & Operational Readiness (M7.3)',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_m74_deployment_performance.php' => [
        'id' => 'SUITE-24',
        'name' => 'Deployment & Performance Hardening (M7.4)',
        'classification' => 'MANDATORY_ARCHITECTURE',
        'criticality' => 'MANDATORY',
    ],
    'test_m75_final_readiness.php' => [
        'id' => 'SUITE-25',
        'name' => 'Final Production Readiness & Core Freeze (M7.5)',
        'classification' => 'MANDATORY_ARCHITECTURE',
        'criticality' => 'MANDATORY',
    ],
    'test_http_smoke.php' => [
        'id' => 'SUITE-26',
        'name' => 'HTTP & Browser Smoke Flows',
        'classification' => 'MANDATORY_HTTP',
        'criticality' => 'MANDATORY',
    ],
    'test_m81_dataset_lineage.php' => [
        'id' => 'SUITE-27',
        'name' => 'Research Dataset & Data Lineage (M8.1)',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m82_intelligence_boundaries.php' => [
        'id' => 'SUITE-28',
        'name' => 'Intelligence Provider Boundaries (M8.2)',
        'classification' => 'OPTIONAL_AI_ENGINEERING',
        'criticality' => 'OPTIONAL',
    ],
    'test_m83_retrieval_benchmarks.php' => [
        'id' => 'SUITE-29',
        'name' => 'Semantic Similarity & Retrieval Suite (M8.3)',
        'classification' => 'OPTIONAL_AI_ENGINEERING',
        'criticality' => 'OPTIONAL',
    ],
    'test_m84_recommendation_constraints.php' => [
        'id' => 'SUITE-30',
        'name' => 'Constraint-Aware Recommendation & Ablation (M8.4)',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m85_allocation_benchmarks.php' => [
        'id' => 'SUITE-31',
        'name' => 'Formal Allocation & Matching Analysis (M8.5)',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m86_telemetry_cost.php' => [
        'id' => 'SUITE-32',
        'name' => 'AI Telemetry & Cost Model Verification (M8.6)',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m91_canonicalization_vc.php' => [
        'id' => 'SUITE-33',
        'name' => 'Deterministic Canonicalization & VC (M9.1)',
        'classification' => 'OPTIONAL_TRUST_ENGINEERING',
        'criticality' => 'OPTIONAL',
    ],
    'test_m92_merkle_evm.php' => [
        'id' => 'SUITE-34',
        'name' => 'Merkle Tree & EVM Blockchain Anchoring (M9.2)',
        'classification' => 'OPTIONAL_TRUST_ENGINEERING',
        'criticality' => 'OPTIONAL',
    ],
    'test_m93_trust_benchmarks.php' => [
        'id' => 'SUITE-35',
        'name' => 'Trust Benchmarks & Adversarial Tamper Suite (M9.3)',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m8_qdrant_e2.php' => [
        'id' => 'SUITE-36',
        'name' => 'Qdrant Local (E2) Integration & Resilience',
        'classification' => 'OPTIONAL_AI_ENGINEERING',
        'criticality' => 'OPTIONAL',
    ],
    'test_m85_property_based_allocation.php' => [
        'id' => 'SUITE-37',
        'name' => 'Property-Based Allocation Invariants',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_m9_rfc8785_conformance.php' => [
        'id' => 'SUITE-38',
        'name' => 'RFC 8785 (JCS) Standards Conformance',
        'classification' => 'MANDATORY_TRUST',
        'criticality' => 'MANDATORY',
    ],
    'test_failure_independence.php' => [
        'id' => 'SUITE-39',
        'name' => 'System Failure Independence (M8/M9 Outages)',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_m82_qdrant_integration.php' => [
        'id' => 'SUITE-40',
        'name' => 'M8.2 Qdrant integration',
        'classification' => 'OPTIONAL_AI_ENGINEERING',
        'criticality' => 'OPTIONAL',
    ],
    'test_m84_empirical.php' => [
        'id' => 'SUITE-41',
        'name' => 'M8.4 empirical recommendation',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m85_empirical.php' => [
        'id' => 'SUITE-42',
        'name' => 'M8.5 empirical allocation',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m86_empirical.php' => [
        'id' => 'SUITE-43',
        'name' => 'M8.6 empirical telemetry',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m93_batch_empirical.php' => [
        'id' => 'SUITE-44',
        'name' => 'M9.3 batch scaling empirical',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_m93_tamper_empirical.php' => [
        'id' => 'SUITE-45',
        'name' => 'M9.3 tamper empirical',
        'classification' => 'OPTIONAL_RESEARCH',
        'criticality' => 'OPTIONAL',
    ],
    'test_mc1_user_management.php' => [
        'id' => 'SUITE-46',
        'name' => 'MC-1 User Management Authorization',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_mc1_http_authorization.php' => [
        'id' => 'SUITE-47',
        'name' => 'MC-1 Grading and User Management HTTP Authorization',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_ep02_profile_read_model.php' => [
        'id' => 'SUITE-48',
        'name' => 'EP-02 Electronic Academic Profile Read Model',
        'classification' => 'MANDATORY_SECURITY',
        'criticality' => 'MANDATORY',
    ],
    'test_ai02_authorized_retrieval.php' => [
        'id' => 'SUITE-49',
        'name' => 'AI02 Authorized Retrieval & Provenance Foundation',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_ai03_recommendation_constraints.php' => [
        'id' => 'SUITE-50',
        'name' => 'AI03 Constraint-Aware Topic Recommendation',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_ai04_project_health.php' => [
        'id' => 'SUITE-51',
        'name' => 'AI04 Project Health & Student Development Intelligence',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_tr01_credential_foundation.php' => [
        'id' => 'SUITE-52',
        'name' => 'TR01 Digital Trust Credential Foundation',
        'classification' => 'MANDATORY_CORE',
        'criticality' => 'MANDATORY',
    ],
    'test_tr02_rfc3161_foundation.php' => [
        'id' => 'SUITE-53',
        'name' => 'TR02 RFC3161 Trusted Timestamp Foundation',
        'classification' => 'MANDATORY_TRUST',
        'criticality' => 'MANDATORY',
    ],

];

$suites['test_runner_integrity.php']=['id'=>'SUITE-54','name'=>'Runner completion integrity','classification'=>'MANDATORY_CORE','criticality'=>'MANDATORY'];
$suites['test_review2_remediation.php']=['id'=>'SUITE-55','name'=>'Review 2 AI and Trust regressions','classification'=>'MANDATORY_CORE','criticality'=>'MANDATORY'];
$completionContracts = [
    'test_shared_infrastructure.php' => '~^.*ALL\\ M1\\ SHARED\\ INFRASTRUCTURE\\ TESTS\\ PASSED!\\s*$~mu',
    'test_identity_module.php' => '~^.*ALL\\ M2\\ IDENTITY\\ \\&\\ ACCESS\\ TESTS\\ PASSED!\\s*$~mu',
    'test_academic_module.php' => '~^.*ALL\\ M3\\ ACADEMIC\\ MODULE\\ TESTS\\ PASSED!\\s*$~mu',
    'test_topics_module.php' => '~^.*TOPICS\\ MODULE\\ TEST\\ SUITE\\ PASSED\\ \\(100%\\)!\\s*$~mu',
    'test_registration_module.php' => '~^.*ALL\\ TESTS\\ PASSED\\ SUCCESSFULLY!\\s*$~mu',
    'test_submission_module.php' => '~^.*ALL\\ SUBMISSION\\ MODULE\\ TESTS\\ PASSED\\ SUCCESSFULLY!\\s*$~mu',
    'test_matching.php' => '~^.*Toàn\\ bộ\\ kiểm\\ thử\\ Gale\\-Shapley\\ \\(1\\-1\\ và\\ Many\\-to\\-One\\)\\ đã\\ thành\\ công\\ hoàn\\ hảo\\.\\s*$~mu',
    'test_compliance_rules.php' => '~^.*Đã\\ xử\\ lý\\ logic\\ đạo\\ văn\\ \\(Database\\ update\\)\\.\\s*$~mu',
    'test_privacy.php' => '~^.*Privacy\\ Redaction\\ testing\\ completed\\.\\s*$~mu',
    'test_scheduler.php' => '~^.*Council\\ Scheduling\\ testing\\ completed\\.\\s*$~mu',
    'test_advanced_features.php' => '~^.*HOÀN\\ TẤT\\ KIỂM\\ THỬ:\\ TẤT\\ CẢ\\ LOGIC\\ NGHIỆP\\ VỤ\\ ĐỀU\\ CHÍNH\\ XÁC\\.\\s*$~mu',
    'test_b2b_portal.php' => '~^.*\\-\\-\\-\\ 3\\.\\ Testing\\ evaluateAndSign\\ \\-\\-\\-\\s*$~mu',
    'test_http_smoke.php' => '~^.*ALL\\ HTTP\\ SMOKE\\ TESTS\\ PASSED!\\s*$~mu',
    'test_defense_module.php' => '~^.*DEFENSE\\ MODULE\\ TEST\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_evaluation_module.php' => '~^.*EVALUATION\\ MODULE\\ TEST\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_p0_security.php' => '~^.*P0\\ SECURITY\\ TEST\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_p1_security.php' => '~^.*M7\\.1B1\\ SECURITY\\ TEST\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_p1_csrf_matrix.php' => '~^.*M7\\.1B2\\ CSRF\\ MATRIX\\ TEST\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_auth_hardening.php' => '~^.*M7\\.1C\\ AUTH\\ HARDENING\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_p1_xss_output.php' => '~^.*RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m72a_presentation_boundaries.php' => '~^.*RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m72b_service_boundaries.php' => '~^.*M7\\.2B:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m73_operational_readiness.php' => '~^.*M7\\.3\\ TEST\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m74_deployment_performance.php' => '~^.*RESULT:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m75_final_readiness.php' => '~^.*M7\\.5\\ TARGETED:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m81_dataset_lineage.php' => '~^.*M8\\.1\\ DATASET\\ LINEAGE\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m83_retrieval_benchmarks.php' => '~^.*M8\\.3\\ RETRIEVAL\\ BENCHMARK\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m91_canonicalization_vc.php' => '~^.*M9\\.1\\ CANONICALIZATION\\ \\&\\ VC\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m92_merkle_evm.php' => '~^.*M9\\.2\\ MERKLE\\ TREE\\ \\&\\ EVM\\ ANCHOR\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m8_qdrant_e2.php' => '~^.*QDRANT\\ E2\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m85_property_based_allocation.php' => '~^.*ALLOCATION\\ PROPERTY\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m9_rfc8785_conformance.php' => '~^.*RFC\\ 8785\\ CONFORMANCE\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_failure_independence.php' => '~^.*FAILURE\\ INDEPENDENCE\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_mc1_user_management.php' => '~^.*MC\\-1\\ USER\\ MANAGEMENT:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_mc1_http_authorization.php' => '~^.*MC\\-1\\ HTTP\\ AUTHORIZATION:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_ep02_profile_read_model.php' => '~^.*EP\\-02\\ PROFILE\\ TARGETED:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_ai02_authorized_retrieval.php' => '~^.*AI02\\ AUTHORIZED\\ RETRIEVAL\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_ai03_recommendation_constraints.php' => '~^.*AI03\\ RECOMMENDATION\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_ai04_project_health.php' => '~^.*AI04H\\ PROJECT\\ HEALTH\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_tr01_credential_foundation.php' => '~^.*TR01\\ CREDENTIAL\\ FOUNDATION\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_tr02_rfc3161_foundation.php' => '~^.*TR02\\ RFC3161\\ FOUNDATION\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_runner_integrity.php' => '~^.*SELF_TESTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_review2_remediation.php' => '~^.*REVIEW2\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m82_intelligence_boundaries.php' => '~^.*M8\\.2\\ INTELLIGENCE\\ BOUNDARY\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m84_recommendation_constraints.php' => '~^.*M8\\.4\\ RECOMMENDATION\\ CONSTRAINT\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m85_allocation_benchmarks.php' => '~^.*M8\\.5\\ ALLOCATION\\ BENCHMARK\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m86_telemetry_cost.php' => '~^.*M8\\.6\\ AI\\ TELEMETRY\\ \\&\\ COST\\ MODEL\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m93_trust_benchmarks.php' => '~^.*M9\\.3\\ TRUST\\ BENCHMARK\\ \\&\\ INTEGRATION\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m82_qdrant_integration.php' => '~^.*M8\\.2\\ INTELLIGENCE\\ BOUNDARY\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m84_empirical.php' => '~^.*M8\\.4\\ RECOMMENDATION\\ CONSTRAINT\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m85_empirical.php' => '~^.*M8\\.5\\ ALLOCATION\\ BENCHMARK\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m86_empirical.php' => '~^.*M8\\.6\\ AI\\ TELEMETRY\\ \\&\\ COST\\ MODEL\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m93_batch_empirical.php' => '~^.*M9\\.3\\ TRUST\\ BENCHMARK\\ \\&\\ INTEGRATION\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_m93_tamper_empirical.php' => '~^.*M9\\.3\\ TRUST\\ BENCHMARK\\ \\&\\ INTEGRATION\\ RESULTS:\\s*[1-9]\\d*(?:/\\d+)?\\s+PASS(?:ED)?(?:\\s*,\\s*0\\s+(?:BLOCKED|SKIPPED))*\\s*,\\s*0\\s+FAIL(?:ED)?(?:\\s*\\(Total: \\d+\\))?\\s*$~mi',
    'test_security_integrity.php' => '~^SECURITY RESULTS: ([1-9]\\d*)/\\1 Passed\\s*$~m',
];
foreach ($suites as $file => &$meta) {
    if (!isset($completionContracts[$file])) { fwrite(STDERR,"RUNNER_ERROR: completion contract missing\n");exit(1); }
    $meta['completion_pattern']=$completionContracts[$file];
}
unset($meta);

require_once __DIR__ . '/RunnerIntegrity.php';
if (!runnerRegistryValid($suites)) { fwrite(STDERR, "RUNNER_ERROR: invalid registry or duplicate ID\n"); exit(1); }
$results=[];
foreach ($suites as $file=>$meta) {
    $start=microtime(true);
    $output=[]; $exit=0;
    if (!is_file(__DIR__.'/'.$file)) {
        $exit=77; $output=['RUNNER_STATE=DECLARED_SKIP', 'Missing suite file'];
    } else {
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/'.$file).' 2>&1', $output, $exit);
    }
    $raw=implode("\n",$output);
    $status=runnerStatus($meta['criticality'],$exit,$raw,$meta['completion_pattern']);
    $results[$file]=$meta+['status'=>$status,'exit_code'=>$exit,'duration_ms'=>(int)round((microtime(true)-$start)*1000),'output'=>$raw];
    echo $meta['id'].' '.$meta['criticality'].' '.$status.' '.$file."\n".$raw."\n";
}
$summary=runnerSummary($suites,$results);
$evidence=getenv('RUNNER_EVIDENCE_DIR');
if ($evidence !== false && $evidence !== '') {
    foreach (['suite_results.json'=>['summary'=>$summary,'suites'=>$results], 'suite_classification.json'=>$suites] as $name=>$payload) {
        $json=json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";
        if (file_put_contents($evidence.'/'.$name,$json) !== strlen($json)) { fwrite(STDERR,"RUNNER_ERROR: evidence write failed\n"); $summary['exit_code']=1; $summary['runner_error']=true; }
    }
}
echo 'RUNNER_SUMMARY='.json_encode($summary,JSON_THROW_ON_ERROR)."\n";
exit($summary['exit_code']);
