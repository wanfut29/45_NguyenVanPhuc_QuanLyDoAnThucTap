<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Presentation\Fixture;

/**
 * DdssFixtureAdapter — Isolated synthetic data adapter for UI and contract testing.
 * 
 * Strict Invariants:
 * 1. Used strictly when explicitly requested via test configuration (DDSS_USE_FIXTURES).
 * 2. Every envelope is explicitly labeled with evidence_class = SYNTHETIC_FIXTURE and is_fixture = true.
 * 3. Never masquerades as real production data or alters academic database state.
 */
class DdssFixtureAdapter
{
    public function __construct()
    {
        if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || getenv('DDSS_ALLOW_FIXTURE_ADAPTER')!=='1') {
            throw new \LogicException('DDSS_FIXTURE_TEST_ONLY');
        }
    }

    public function getFunnelMetrics(int $actorId, array $filters = []): array
    {
        return [
            'success' => true,
            'provenance' => [
                'source' => 'VERIFIED_SYNTHETIC',
                'evidence_class' => 'SYNTHETIC_FIXTURE',
                'is_fixture' => true,
                'snapshot_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'freshness' => 'FIXTURE_BASELINE_V1',
                'actor_id' => $actorId,
            ],
            'kpis' => [
                'total_students' => 142,
                'total_topics' => 86,
                'total_lecturers' => 24,
                'completion_rate' => 0.88,
                'avg_sla_days' => 4.2,
                'at_risk_count' => 3,
            ],
            'funnel' => [
                [
                    'gate' => 1,
                    'name' => '1. Khởi tạo & Duyệt đề tài',
                    'count' => 86,
                    'target' => 90,
                    'sla_breach_count' => 2,
                    'avg_duration_days' => 3.5,
                    'status' => 'COMPLETED',
                    'rate' => 95.6,
                ],
                [
                    'gate' => 2,
                    'name' => '2. Đăng ký & Ghép cặp',
                    'count' => 142,
                    'target' => 150,
                    'sla_breach_count' => 4,
                    'avg_duration_days' => 5.1,
                    'status' => 'COMPLETED',
                    'rate' => 94.7,
                ],
                [
                    'gate' => 3,
                    'name' => '3. Nộp & Duyệt Đề cương',
                    'count' => 138,
                    'target' => 142,
                    'sla_breach_count' => 8,
                    'avg_duration_days' => 7.2,
                    'status' => 'IN_PROGRESS',
                    'rate' => 97.2,
                ],
                [
                    'gate' => 4,
                    'name' => '4. Thực tập Doanh nghiệp',
                    'count' => 125,
                    'target' => 142,
                    'sla_breach_count' => 3,
                    'avg_duration_days' => 30.0,
                    'status' => 'IN_PROGRESS',
                    'rate' => 88.0,
                ],
                [
                    'gate' => 5,
                    'name' => '5. Đủ Điều kiện Bảo vệ',
                    'count' => 118,
                    'target' => 142,
                    'sla_breach_count' => 0,
                    'avg_duration_days' => null,
                    'status' => 'PENDING',
                    'rate' => 83.1,
                ],
                [
                    'gate' => 6,
                    'name' => '6. Hội đồng & Chốt điểm',
                    'count' => 0,
                    'target' => 142,
                    'sla_breach_count' => 0,
                    'avg_duration_days' => null,
                    'status' => 'PENDING',
                    'rate' => 0.0,
                ],
            ],
            'at_risk_students' => [
                [
                    'student_id' => 105,
                    'student_code' => 'SV2026105',
                    'full_name' => 'Nguyễn Văn An',
                    'topic_title' => 'Nghiên cứu Kiến trúc Vi dịch vụ chịu tải cao',
                    'lecturer_name' => 'TS. Trần Văn B',
                    'gate' => 3,
                    'risk_level' => 'HIGH',
                    'risk_reason' => 'Trễ hạn nộp đề cương 7 ngày; chưa nộp báo cáo tuần 3',
                    'days_overdue' => 7,
                ],
                [
                    'student_id' => 112,
                    'student_code' => 'SV2026112',
                    'full_name' => 'Lê Thị Thu Thảo',
                    'topic_title' => 'Hệ thống Smart Contract quản lý văn bằng',
                    'lecturer_name' => 'PGS.TS. Lê Thị D',
                    'gate' => 4,
                    'risk_level' => 'MEDIUM',
                    'risk_reason' => 'Doanh nghiệp phản hồi chưa gửi báo cáo tiến độ giữa kỳ',
                    'days_overdue' => 3,
                ],
                [
                    'student_id' => 134,
                    'student_code' => 'SV2026134',
                    'full_name' => 'Phạm Minh Khoa',
                    'topic_title' => 'Ứng dụng NLP phân tích cảm xúc tiếng Việt',
                    'lecturer_name' => 'TS. Phạm Hữu C',
                    'gate' => 3,
                    'risk_level' => 'MEDIUM',
                    'risk_reason' => 'Yêu cầu sửa đề cương lần 2 chưa phản hồi sau 5 ngày',
                    'days_overdue' => 5,
                ],
            ],
        ];
    }

    public function getWorkloadMatrix(int $actorId, array $filters = []): array
    {
        return [
            'success' => true,
            'provenance' => [
                'source' => 'VERIFIED_SYNTHETIC',
                'evidence_class' => 'SYNTHETIC_FIXTURE',
                'is_fixture' => true,
                'snapshot_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'freshness' => 'FIXTURE_BASELINE_V1',
                'actor_id' => $actorId,
            ],
            'workload_summary' => [
                'total_lecturers' => 24,
                'overloaded_count' => 3,
                'balanced_count' => 18,
                'underloaded_count' => 3,
                'avg_load_ratio' => 0.94,
            ],
            'lecturers' => [
                [
                    'id' => 12,
                    'full_name' => 'TS. Phạm Hữu C',
                    'academic_rank' => 'Tiến sĩ',
                    'department' => 'Kỹ thuật Phần mềm',
                    'quota' => 5,
                    'thesis_guided' => 6,
                    'internship_guided' => 4,
                    'councils_assigned' => 4,
                    'workload_ratio' => 1.25,
                    'status' => 'OVERLOADED',
                ],
                [
                    'id' => 14,
                    'full_name' => 'PGS.TS. Lê Thị D',
                    'academic_rank' => 'Phó Giáo sư',
                    'department' => 'Hệ thống Thông tin',
                    'quota' => 8,
                    'thesis_guided' => 7,
                    'internship_guided' => 5,
                    'councils_assigned' => 5,
                    'workload_ratio' => 0.92,
                    'status' => 'BALANCED',
                ],
                [
                    'id' => 18,
                    'full_name' => 'TS. Vũ Minh Q',
                    'academic_rank' => 'Tiến sĩ',
                    'department' => 'An toàn Thông tin',
                    'quota' => 6,
                    'thesis_guided' => 7,
                    'internship_guided' => 6,
                    'councils_assigned' => 3,
                    'workload_ratio' => 1.20,
                    'status' => 'OVERLOADED',
                ],
                [
                    'id' => 20,
                    'full_name' => 'ThS. Nguyễn Văn Hải',
                    'academic_rank' => 'Thạc sĩ',
                    'department' => 'Kỹ thuật Phần mềm',
                    'quota' => 4,
                    'thesis_guided' => 4,
                    'internship_guided' => 3,
                    'councils_assigned' => 2,
                    'workload_ratio' => 1.00,
                    'status' => 'BALANCED',
                ],
                [
                    'id' => 25,
                    'full_name' => 'ThS. Hoàng Thị Lan',
                    'academic_rank' => 'Thạc sĩ',
                    'department' => 'Khoa học Máy tính',
                    'quota' => 4,
                    'thesis_guided' => 2,
                    'internship_guided' => 1,
                    'councils_assigned' => 1,
                    'workload_ratio' => 0.50,
                    'status' => 'UNDERLOADED',
                ],
            ],
            'council_candidates' => [
                [
                    'id' => 14,
                    'full_name' => 'PGS.TS. Lê Thị D',
                    'specialty' => 'Bảo mật & Web3',
                    'eligible_roles' => ['CHAIRMAN', 'REVIEWER_1', 'MEMBER'],
                    'assigned_count' => 3,
                    'max_councils' => 6,
                ],
                [
                    'id' => 18,
                    'full_name' => 'TS. Vũ Minh Q',
                    'specialty' => 'Mạng máy tính & Điện toán Đám mây',
                    'eligible_roles' => ['CHAIRMAN', 'REVIEWER_1', 'MEMBER'],
                    'assigned_count' => 2,
                    'max_councils' => 5,
                ],
                [
                    'id' => 20,
                    'full_name' => 'ThS. Nguyễn Văn Hải',
                    'specialty' => 'Kiến trúc Phần mềm & DevOps',
                    'eligible_roles' => ['SECRETARY', 'MEMBER'],
                    'assigned_count' => 2,
                    'max_councils' => 5,
                ],
            ],
            'coi_rules' => [
                'strict_rules' => [
                    'Giảng viên hướng dẫn KHÔNG ĐƯỢC là Chủ tịch, Thư ký hoặc Phản biện 1 của chính sinh viên mình hướng dẫn.',
                    'Mỗi hội đồng gồm đúng 3 hoặc 5 thành viên; Trưởng ban (Chủ tịch) phải có học vị từ Tiến sĩ trở lên.',
                    'Số lượng hội đồng mỗi giảng viên tham gia không được vượt quá hạn mức tối đa cấu hình.',
                ],
            ],
        ];
    }

    public function getSkillGapAnalytics(int $actorId, array $filters = []): array
    {
        return [
            'success' => true,
            'provenance' => [
                'source' => 'VERIFIED_SYNTHETIC',
                'evidence_class' => 'SYNTHETIC_FIXTURE',
                'is_fixture' => true,
                'skill_provenance' => 'SELF_DECLARED',
                'topic_provenance' => 'TOPIC_DESCRIPTION_EXTRACTION',
                'market_provenance' => 'ENTERPRISE_TOPICS',
                'snapshot_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'freshness' => 'FIXTURE_BASELINE_V1',
                'actor_id' => $actorId,
            ],
            'skills' => [
                [
                    'name' => 'Solidity / Smart Contract',
                    'category' => 'Blockchain & Web3',
                    'student_pct' => 24.5,
                    'topic_demand_pct' => 32.0,
                    'market_demand_pct' => 45.0,
                    'gap' => -20.5,
                    'status' => 'DEFICIT',
                ],
                [
                    'name' => 'Docker & Kubernetes',
                    'category' => 'DevOps & Cloud',
                    'student_pct' => 38.0,
                    'topic_demand_pct' => 55.0,
                    'market_demand_pct' => 62.0,
                    'gap' => -24.0,
                    'status' => 'DEFICIT',
                ],
                [
                    'name' => 'Python / PyTorch (AI/ML)',
                    'category' => 'AI & Data Science',
                    'student_pct' => 68.0,
                    'topic_demand_pct' => 58.0,
                    'market_demand_pct' => 72.0,
                    'gap' => -4.0,
                    'status' => 'BALANCED',
                ],
                [
                    'name' => 'PHP / Laravel / SQL',
                    'category' => 'Web Development',
                    'student_pct' => 82.0,
                    'topic_demand_pct' => 42.0,
                    'market_demand_pct' => 48.0,
                    'gap' => 34.0,
                    'status' => 'SURPLUS',
                ],
                [
                    'name' => 'An toàn Thông tin & Pentest',
                    'category' => 'Security',
                    'student_pct' => 29.0,
                    'topic_demand_pct' => 38.0,
                    'market_demand_pct' => 50.0,
                    'gap' => -21.0,
                    'status' => 'DEFICIT',
                ],
            ],
            'topic_clusters' => [
                [
                    'cluster_id' => 'CL-01',
                    'name' => 'Trí tuệ Nhân tạo & NLP Cá nhân hóa',
                    'count' => 28,
                    'pct' => 32.5,
                    'growth' => '+18.5%',
                ],
                [
                    'cluster_id' => 'CL-02',
                    'name' => 'Blockchain, Merkle Tree & An ninh Phân tán',
                    'count' => 20,
                    'pct' => 23.3,
                    'growth' => '+25.0%',
                ],
                [
                    'cluster_id' => 'CL-03',
                    'name' => 'Kiến trúc Vi dịch vụ, High-load API Gateway',
                    'count' => 22,
                    'pct' => 25.6,
                    'growth' => '+4.8%',
                ],
                [
                    'cluster_id' => 'CL-04',
                    'name' => 'Hệ thống Quản lý Doanh nghiệp & Thương mại điện tử',
                    'count' => 16,
                    'pct' => 18.6,
                    'growth' => '-12.0%',
                ],
            ],
        ];
    }

    public function simulateScenario(int $actorId, string $scenarioType, array $params): array
    {
        $baseStudents = 142;
        $proposedGpa = (float)($params['proposed_gpa_min'] ?? 2.5);
        $currentGpa = (float)($params['current_gpa_min'] ?? 2.0);

        // Deterministic simulation math
        $ineligibleEst = max(0, (int)round(($proposedGpa - $currentGpa) * 28));
        $simStudents = max(0, $baseStudents - $ineligibleEst);
        $impactPct = round(-($ineligibleEst / $baseStudents) * 100, 2);

        return [
            'success' => true,
            'is_simulation' => true,
            'official_data_modified' => false,
            'provenance' => [
                'simulation_engine' => 'DeterministicWhatIfSimulator-V1',
                'advisory_status' => 'NON_AUTHORITATIVE',
                'executed_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'actor_id' => $actorId,
                'scenario_type' => $scenarioType,
                'parameters' => $params,
            ],
            'baseline' => [
                'eligible_students' => $baseStudents,
                'ineligible_students' => 0,
                'overloaded_lecturers' => 3,
                'avg_load_ratio' => 0.94,
            ],
            'simulation' => [
                'eligible_students' => $simStudents,
                'ineligible_students' => $ineligibleEst,
                'overloaded_lecturers' => max(0, 3 - (int)floor($ineligibleEst / 8)),
                'avg_load_ratio' => round(($simStudents / $baseStudents) * 0.94, 2),
            ],
            'delta' => [
                'eligible_students_diff' => -$ineligibleEst,
                'ineligible_students_diff' => $ineligibleEst,
                'impact_percentage' => $impactPct,
            ],
            'feasibility' => $ineligibleEst > 25 ? 'HIGH_RISK_REJECTED' : ($ineligibleEst > 10 ? 'FEASIBLE_WITH_CAUTION' : 'OPTIMAL_FEASIBLE'),
            'advisory_explanation' => sprintf(
                "Kịch bản điều chỉnh chuẩn GPA từ %.1f lên %.1f dự kiến làm giảm %d sinh viên đủ điều kiện (tương đương %.2f%%). " .
                "Tải hướng dẫn trung bình giảm nhưng Khoa cần ban hành kế hoạch học phần thay thế cho nhóm %d sinh viên bị hoãn đợt bảo vệ này.",
                $currentGpa, $proposedGpa, $ineligibleEst, $impactPct, $ineligibleEst
            ),
        ];
    }

    public function exportAuditReport(int $actorId, string $format, array $filters = []): array
    {
        return [
            'success' => true,
            'provenance' => [
                'source' => 'VERIFIED_SYNTHETIC',
                'evidence_class' => 'SYNTHETIC_FIXTURE',
                'is_fixture' => true,
                'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'actor_id' => $actorId,
                'format' => $format,
            ],
            'report_metadata' => [
                'title' => 'Báo cáo Kiểm định Học thuật & Toàn vẹn Khóa luận Tốt nghiệp',
                'accreditation_standard' => 'ABET Criterion 3 / AUN-QA 3.0',
                'faculty' => 'Khoa Công nghệ Thông tin',
                'academic_year' => '2026-2027',
                'merkle_root_hash' => '0x3f545f2cbf44e21a325585dda065b5c21ede60bc275fdfd8dceae9485970dddd',
                'trust_verification_status' => 'ANCHORED_AND_VALIDATED',
                'smart_contract_address' => '0x9965507D1a55bcC2695C58ba16FB37d819B0A4df',
            ],
            'summary_metrics' => [
                'total_cohort_students' => 142,
                'completed_defenses' => 118,
                'pass_rate' => '98.3%',
                'average_score' => 8.15,
                'coi_violations_count' => 0,
            ],
        ];
    }
}
