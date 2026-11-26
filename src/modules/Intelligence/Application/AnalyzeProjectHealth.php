<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Application;

use RuntimeException;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment;
use SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthSignal;
use SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthStatus;
use SmartThesis\Modules\Intelligence\Domain\Model\StudentDevelopmentSignal;
use SmartThesis\Modules\Intelligence\Domain\Port\ProjectHealthSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\ProjectActivityReadModel;

/**
 * AnalyzeProjectHealth — Application Use Case for Project Health & Student Development Intelligence.
 * 
 * Strict Invariants:
 * 1. Actor -> Authorization -> Student Scope -> Analytics (strict RBAC & IDOR protection).
 * 2. Academic Core facts are read-only; zero mutation to student grades, eligibility, or status.
 * 3. Observable academic progress signals only; strictly zero psychological or mental health diagnosis.
 * 4. Deterministic analytical rules with explicit INITIAL_ENGINEERING_HEURISTIC thresholds.
 * 5. Data quality first: absence of baseline data produces INSUFFICIENT_DATA, never AT_RISK.
 * 6. Stages not yet due are never counted as negative progress signals.
 * 7. Pure Application layer: zero concrete infrastructure or presentation dependencies.
 */
class AnalyzeProjectHealth
{
    private const FORBIDDEN_PSYCHOLOGY_TERMS = [
        'depressed', 'depression', 'trầm cảm',
        'lazy', 'lười', 'lười biếng',
        'unmotivated', 'thiếu động lực',
        'anxiety', 'lo âu',
        'mental disorder', 'rối loạn tâm lý',
        'personality', 'tính cách',
    ];

    public function __construct(
        private readonly ProjectHealthSourceInterface $source
    ) {}

    /**
     * Analyzes project health and educational development signals for a student.
     * 
     * @param UserIdentity $actor Authenticated actor requesting analysis
     * @param int $targetStudentId Target student ID
     * @param string|null $preferredTrack Optional track filter ('THESIS_TRACK' or 'INTERNSHIP_TRACK')
     * @return array{
     *   success: bool,
     *   code: string,
     *   message: string,
     *   assessment: ?array<string, mixed>
     * }
     */
    public function execute(
        UserIdentity $actor,
        int $targetStudentId,
        ?string $preferredTrack = null
    ): array {
        $roleName = $actor->getRoleName();
        $evaluatedAt = date('c');
        $validTracks = [
            ProjectHealthAssessment::TRACK_THESIS,
            ProjectHealthAssessment::TRACK_INTERNSHIP,
            ProjectHealthAssessment::TRACK_COURSE_PROJECT,
        ];

        if ($preferredTrack !== null && !in_array($preferredTrack, $validTracks, true)) {
            return $this->denied('INVALID_TRACK', 'Requested project track is not supported');
        }

        if (in_array($roleName, [Role::DEAN, Role::SECRETARY, Role::ADMIN], true)) {
            return $this->denied(
                'MANAGEMENT_SCOPE_NOT_IMPLEMENTED',
                'Academic management scope is not implemented; access is denied by default'
            );
        }

        if ($roleName === Role::IT_ADMIN) {
            return $this->denied(
                'UNAUTHORIZED_ROLE',
                'IT Administrator possesses zero academic evaluation authority (fail closed)'
            );
        }

        if (!in_array($roleName, [Role::STUDENT, Role::LECTURER, Role::ENTERPRISE], true)) {
            return $this->denied('UNAUTHORIZED_ROLE', "Role '{$roleName}' is not authorized");
        }

        if ($roleName === Role::STUDENT && $actor->getId() !== $targetStudentId) {
            return $this->denied(
                'FORBIDDEN_CROSS_ACTOR_IDOR',
                'Student is not authorized to view project health for other students'
            );
        }

        if ($roleName === Role::ENTERPRISE && in_array($preferredTrack, [ProjectHealthAssessment::TRACK_THESIS, ProjectHealthAssessment::TRACK_COURSE_PROJECT], true)) {
            return $this->denied(
                'FORBIDDEN_ENTERPRISE_TRACK',
                'Enterprise actors cannot access thesis or course-project health'
            );
        }

        $available = $this->source->findAvailableTracks($targetStudentId);
        if ($available === null) {
            if ($roleName === Role::STUDENT) {
                return $this->insufficientResponse($targetStudentId, $roleName, $actor->getId(), $evaluatedAt);
            }
            return $this->denied(
                $roleName === Role::ENTERPRISE ? 'FORBIDDEN_UNASSIGNED_ENTERPRISE' : 'FORBIDDEN_UNSUPERVISED_STUDENT',
                'No authorized project relationship exists for the requested student'
            );
        }

        $hasThesis = !empty($available[ProjectHealthAssessment::TRACK_THESIS]);
        $hasInternship = !empty($available[ProjectHealthAssessment::TRACK_INTERNSHIP]);
        $hasCourseProject = !empty($available[ProjectHealthAssessment::TRACK_COURSE_PROJECT]);
        $activeTrackCount = ($hasThesis ? 1 : 0) + ($hasInternship ? 1 : 0) + ($hasCourseProject ? 1 : 0);

        if ($roleName === Role::ENTERPRISE) {
            $track = ProjectHealthAssessment::TRACK_INTERNSHIP;
        } elseif ($preferredTrack !== null) {
            $track = $preferredTrack;
        } elseif ($activeTrackCount > 1) {
            return $this->denied(
                'AMBIGUOUS_TRACK_SELECTION',
                'Student has multiple project tracks; an explicit track is required'
            );
        } elseif ($hasThesis) {
            $track = ProjectHealthAssessment::TRACK_THESIS;
        } elseif ($hasInternship) {
            $track = ProjectHealthAssessment::TRACK_INTERNSHIP;
        } elseif ($hasCourseProject) {
            $track = ProjectHealthAssessment::TRACK_COURSE_PROJECT;
        } else {
            return $this->insufficientResponse($targetStudentId, $roleName, $actor->getId(), $evaluatedAt);
        }

        if (empty($available[$track])) {
            return $this->denied('TRACK_NOT_AVAILABLE', 'Requested project track is not available');
        }

        if ($roleName === Role::LECTURER
            && !$this->source->isStudentSupervisedByLecturerForTrack($targetStudentId, $actor->getId(), $track)) {
            return $this->denied(
                'FORBIDDEN_UNSUPERVISED_TRACK',
                'Lecturer supervision is not verified for the selected project track'
            );
        }

        if ($roleName === Role::ENTERPRISE) {
            $enterpriseId = $this->source->findEnterpriseIdByUserId($actor->getId());
            if ($enterpriseId === null
                || !$this->source->isStudentAssignedToEnterprise($targetStudentId, $enterpriseId)) {
                return $this->denied(
                    'FORBIDDEN_UNASSIGNED_ENTERPRISE',
                    'Enterprise partner is only authorized for its assigned internship students'
                );
            }
        }

        $activity = $this->source->findStudentActivity($targetStudentId, $track);
        if ($activity === null) {
            return $this->insufficientResponse($targetStudentId, $roleName, $actor->getId(), $evaluatedAt);
        }

        $assessment = match ($track) {
            ProjectHealthAssessment::TRACK_INTERNSHIP => $this->evaluateInternshipTrack($activity, $actor, $evaluatedAt),
            ProjectHealthAssessment::TRACK_COURSE_PROJECT => $this->evaluateAcademicProjectTrack($activity, $actor, $evaluatedAt, ProjectHealthAssessment::TRACK_COURSE_PROJECT),
            default => $this->evaluateAcademicProjectTrack($activity, $actor, $evaluatedAt, ProjectHealthAssessment::TRACK_THESIS),
        };

        $this->assertNoPsychologyClaims($assessment);

        return [
            'success' => true,
            'code' => 'SUCCESS',
            'message' => 'Project health assessment completed successfully',
            'assessment' => $assessment->toArray(),
        ];
    }

    /** @return array{success: false, code: string, message: string, assessment: null} */
    private function denied(string $code, string $message): array
    {
        return ['success' => false, 'code' => $code, 'message' => $message, 'assessment' => null];
    }

    /** @return array{success: true, code: string, message: string, assessment: array<string, mixed>} */
    private function insufficientResponse(
        int $studentId,
        string $roleName,
        int $actorId,
        string $evaluatedAt
    ): array {
        $assessment = new ProjectHealthAssessment(
            studentId: $studentId,
            track: ProjectHealthAssessment::TRACK_UNKNOWN,
            overallStatus: ProjectHealthStatus::INSUFFICIENT_DATA,
            currentPhase: 'UNREGISTERED',
            signals: [],
            developmentSignals: [],
            dataCompleteness: ProjectHealthAssessment::COMPLETENESS_INSUFFICIENT,
            summaryExplanations: ['Chưa có đủ dữ liệu dự án được phép truy cập để đánh giá.'],
            evaluatedAt: $evaluatedAt,
            provenance: ['evaluated_by_role' => $roleName, 'actor_id' => $actorId]
        );

        return [
            'success' => true,
            'code' => 'INSUFFICIENT_DATA',
            'message' => 'No available project activity for the selected scope',
            'assessment' => $assessment->toArray(),
        ];
    }

    /**
     * Evaluates Thesis or Course Project Track project health.
     */
    private function evaluateAcademicProjectTrack(
        ProjectActivityReadModel $activity,
        UserIdentity $actor,
        string $evaluatedAt,
        string $track = ProjectHealthAssessment::TRACK_THESIS
    ): ProjectHealthAssessment {
        $thesis = $activity->getThesisData() ?? [];
        $studentId = $activity->getStudentId();

        $regStatus = (string)($thesis['registration_status'] ?? 'pending');
        $outlineStatus = (string)($thesis['outline_status'] ?? 'none');
        $finalStatus = (string)($thesis['final_submission_status'] ?? 'none');
        $eligibleForDefense = !empty($thesis['eligible_for_defense']);
        $isCourseProject = ($track === ProjectHealthAssessment::TRACK_COURSE_PROJECT);
        $requireOutline = !$isCourseProject || !isset($thesis['require_outline']) || !empty($thesis['require_outline']);

        // Determine current phase
        $currentPhase = $this->determineAcademicProjectPhase(
            $regStatus,
            $outlineStatus,
            $finalStatus,
            $eligibleForDefense,
            $requireOutline
        );

        if ($currentPhase === 'COMPLETED') {
            return $this->completedAssessment($studentId, $track, $actor, $evaluatedAt);
        }

        // Evaluate Signals
        $signals = [];
        $summaryExplanations = [];

        // A. REPORT_REGULARITY
        $weeklyReports = $thesis['weekly_reports'] ?? [];
        $signals[ProjectHealthSignal::SIG_REPORT_REGULARITY] = $this->computeThesisReportRegularity(
            $weeklyReports,
            $thesis['start_date'] ?? null,
            $currentPhase,
            $evaluatedAt
        );

        // B. DEADLINE_ADHERENCE
        $milestones = $thesis['milestones'] ?? [];
        $signals[ProjectHealthSignal::SIG_DEADLINE_ADHERENCE] = $this->computeThesisDeadlineAdherence(
            $milestones,
            $currentPhase,
            $evaluatedAt
        );

        // C. SUBMISSION_PROGRESS
        $submissions = $thesis['submissions'] ?? [];
        $signals[ProjectHealthSignal::SIG_SUBMISSION_PROGRESS] = $this->computeThesisSubmissionProgress(
            $currentPhase,
            $outlineStatus,
            $finalStatus,
            $milestones,
            $evaluatedAt,
            $requireOutline,
            $submissions
        );

        // D. FEEDBACK_RESPONSE
        $signals[ProjectHealthSignal::SIG_FEEDBACK_RESPONSE] = $this->computeThesisFeedbackResponse(
            $weeklyReports,
            $milestones,
            $evaluatedAt
        );

        // E. PROJECT_MILESTONE_PROGRESS
        $signals[ProjectHealthSignal::SIG_MILESTONE_PROGRESS] = $this->computeThesisMilestoneProgress(
            $milestones,
            $currentPhase,
            $evaluatedAt
        );

        // F. DATA_COMPLETENESS
        $dataCompletenessSignal = $this->computeDataCompleteness(
            $thesis,
            $track,
            $evaluatedAt
        );
        $signals[ProjectHealthSignal::SIG_DATA_COMPLETENESS] = $dataCompletenessSignal;
        $completenessLevel = (string)($dataCompletenessSignal->getEvidence()['completeness_level'] ?? ProjectHealthAssessment::COMPLETENESS_MODERATE);

        // Aggregate Overall Status
        $overallStatus = $this->aggregateOverallHealthStatus($signals, $completenessLevel);

        // Generate Human-Readable Constructive Summary Explanations
        foreach ($signals as $sig) {
            if ($sig->getStatus() !== ProjectHealthSignal::STATUS_HEALTHY && $sig->getStatus() !== ProjectHealthSignal::STATUS_INSUFFICIENT_DATA) {
                $summaryExplanations[] = $sig->getExplanation();
            }
        }
        if (empty($summaryExplanations)) {
            $summaryExplanations[] = $overallStatus === ProjectHealthStatus::INSUFFICIENT_DATA
                ? 'Chưa đủ dữ liệu để kết luận trạng thái tiến độ đồ án.'
                : 'Các tín hiệu tiến độ quan sát được chưa ghi nhận cảnh báo.';
        }

        // Longitudinal Student Development Signals
        $developmentSignals = $this->deriveStudentDevelopmentSignals($weeklyReports, $milestones, $submissions);

        $provenance = [
            'actor_id' => $actor->getId(),
            'actor_role' => $actor->getRoleName(),
            'heuristic_version' => '1.0.0-INITIAL_ENGINEERING_HEURISTIC',
            'rule_authority' => 'Academic Core read projection',
        ];
        if ($isCourseProject) {
            $provenance['section_id'] = $thesis['section_id'] ?? null;
            $provenance['group_id'] = $thesis['group_id'] ?? null;
            $provenance['group_aggregated'] = !empty($thesis['group_id']);
        }

        return new ProjectHealthAssessment(
            studentId: $studentId,
            track: $track,
            overallStatus: $overallStatus,
            currentPhase: $currentPhase,
            signals: $signals,
            developmentSignals: $developmentSignals,
            dataCompleteness: $completenessLevel,
            summaryExplanations: $summaryExplanations,
            evaluatedAt: $evaluatedAt,
            provenance: $provenance
        );
    }

    /**
     * Evaluates Internship Track project health.
     */
    private function evaluateInternshipTrack(
        ProjectActivityReadModel $activity,
        UserIdentity $actor,
        string $evaluatedAt
    ): ProjectHealthAssessment {
        $intern = $activity->getInternshipData() ?? [];
        $studentId = $activity->getStudentId();
        $internStatus = (string)($intern['internship_status'] ?? 'ongoing');
        $currentPhase = match ($internStatus) {
            'completed' => 'COMPLETED',
            'suspended' => 'SUSPENDED',
            'approved' => 'DEFENSE_READY',
            default => 'IN_PROGRESS',
        };

        if ($currentPhase === 'COMPLETED') {
            return $this->completedAssessment($studentId, ProjectHealthAssessment::TRACK_INTERNSHIP, $actor, $evaluatedAt);
        }

        $reports = $intern['enterprise_reports'] ?? [];
        $submittedCount = count($reports);
        $verifiedCount = 0;
        $hasFeedback = false;
        foreach ($reports as $report) {
            if (($report['enterprise_verified_status'] ?? '') === 'verified') {
                $verifiedCount++;
            }
            if (!empty($report['has_enterprise_feedback'])
                || !empty($report['has_company_feedback'])
                || !empty($report['has_lecturer_feedback'])) {
                $hasFeedback = true;
            }
        }

        $signals = [];
        $signals[ProjectHealthSignal::SIG_REPORT_REGULARITY] = new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_REPORT_REGULARITY,
            signalType: 'REPORT_REGULARITY',
            status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
            signalStrength: 1.0,
            evidence: [
                'submitted_reports' => $submittedCount,
                'verified_reports' => $verifiedCount,
                'expected_reports' => null,
                'missing_reports' => null,
            ],
            source: 'enterprise_weekly_reports',
            observedAt: $evaluatedAt,
            explanation: "Đã ghi nhận {$submittedCount} báo cáo thực tập; chưa có lịch báo cáo chính thức để suy ra số báo cáo dự kiến hoặc còn thiếu.",
            heuristicClassification: 'NOT_AVAILABLE'
        );

        $signals[ProjectHealthSignal::SIG_DEADLINE_ADHERENCE] = new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_DEADLINE_ADHERENCE,
            signalType: 'DEADLINE_ADHERENCE',
            status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
            signalStrength: 1.0,
            evidence: ['deadline_schedule_available' => false],
            source: 'enterprise_internships',
            observedAt: $evaluatedAt,
            explanation: 'Chưa có dữ liệu thời hạn doanh nghiệp trong Academic Core để đánh giá tuân thủ deadline.',
            heuristicClassification: 'NOT_AVAILABLE'
        );

        $signals[ProjectHealthSignal::SIG_SUBMISSION_PROGRESS] = new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_SUBMISSION_PROGRESS,
            signalType: 'SUBMISSION_PROGRESS',
            status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
            signalStrength: 1.0,
            evidence: [
                'internship_status' => $internStatus,
                'submission_count' => (int)($intern['submission_count'] ?? 0),
                'evaluation_present' => !empty($intern['evaluation_present']),
            ],
            source: 'enterprise_internships',
            observedAt: $evaluatedAt,
            explanation: "Trạng thái thực tập quan sát được: '{$internStatus}'; chưa có policy tiến độ để phân loại sức khỏe dự án.",
            heuristicClassification: 'NOT_AVAILABLE'
        );

        $signals[ProjectHealthSignal::SIG_FEEDBACK_RESPONSE] = new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_FEEDBACK_RESPONSE,
            signalType: 'FEEDBACK_RESPONSE',
            status: $hasFeedback ? ProjectHealthSignal::STATUS_HEALTHY : ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
            signalStrength: $hasFeedback ? 1.0 : 1.0,
            evidence: ['feedback_observed' => $hasFeedback],
            source: 'enterprise_weekly_reports',
            observedAt: $evaluatedAt,
            explanation: $hasFeedback
                ? 'Có bằng chứng nhận xét định kỳ, không tải hoặc xuất nội dung nhận xét thô.'
                : 'Chưa có bằng chứng nhận xét định kỳ trên hệ thống.',
            heuristicClassification: 'OBSERVED_FACT'
        );

        $signals[ProjectHealthSignal::SIG_MILESTONE_PROGRESS] = new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_MILESTONE_PROGRESS,
            signalType: 'PROJECT_MILESTONE_PROGRESS',
            status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
            signalStrength: 1.0,
            evidence: ['milestone_schedule_available' => false],
            source: 'enterprise_internships',
            observedAt: $evaluatedAt,
            explanation: 'Chưa có lộ trình mốc thực tập chuẩn hóa trong Academic Core.',
            heuristicClassification: 'NOT_AVAILABLE'
        );

        $dataCompleteness = $this->computeDataCompleteness(
            $intern,
            ProjectHealthAssessment::TRACK_INTERNSHIP,
            $evaluatedAt
        );
        $signals[ProjectHealthSignal::SIG_DATA_COMPLETENESS] = $dataCompleteness;
        $completenessLevel = (string)($dataCompleteness->getEvidence()['completeness_level']
            ?? ProjectHealthAssessment::COMPLETENESS_INSUFFICIENT);

        return new ProjectHealthAssessment(
            studentId: $studentId,
            track: ProjectHealthAssessment::TRACK_INTERNSHIP,
            overallStatus: ProjectHealthStatus::INSUFFICIENT_DATA,
            currentPhase: $currentPhase,
            signals: $signals,
            developmentSignals: [
                new StudentDevelopmentSignal(
                    signalKey: 'internship_reporting_cadence',
                    normalizedMetric: min(1.0, $submittedCount / 10),
                    observableFact: "Đã ghi nhận {$submittedCount} báo cáo thực tập tại đơn vị tiếp nhận.",
                    evidenceDetails: ['submitted_count' => $submittedCount]
                ),
            ],
            dataCompleteness: $completenessLevel,
            summaryExplanations: ['Chưa đủ policy lịch báo cáo, deadline và milestone để phân loại sức khỏe thực tập.'],
            evaluatedAt: $evaluatedAt,
            provenance: [
                'actor_id' => $actor->getId(),
                'actor_role' => $actor->getRoleName(),
                'heuristic_version' => '2.0.0-AI04H',
                'rule_authority' => 'Academic Core read projection',
            ]
        );
    }

    private function completedAssessment(
        int $studentId,
        string $track,
        UserIdentity $actor,
        string $evaluatedAt
    ): ProjectHealthAssessment {
        return new ProjectHealthAssessment(
            studentId: $studentId,
            track: $track,
            overallStatus: ProjectHealthStatus::ON_TRACK,
            currentPhase: 'COMPLETED',
            signals: [],
            developmentSignals: [],
            dataCompleteness: ProjectHealthAssessment::COMPLETENESS_MODERATE,
            summaryExplanations: ['Dự án đã hoàn tất; AI04H không đánh giá rủi ro tiến độ đang hoạt động.'],
            evaluatedAt: $evaluatedAt,
            provenance: [
                'actor_id' => $actor->getId(),
                'actor_role' => $actor->getRoleName(),
                'heuristic_version' => '2.0.0-AI04H',
                'status_scope' => 'FINALIZED_NOT_ACTIVE',
            ]
        );
    }

    private function determineAcademicProjectPhase(
        string $regStatus,
        string $outlineStatus,
        string $finalStatus,
        bool $eligibleForDefense,
        bool $requireOutline = true
    ): string {
        if ($regStatus === 'completed') {
            return 'COMPLETED';
        }
        if ($eligibleForDefense) {
            return 'DEFENSE_SCHEDULED';
        }
        if ($finalStatus === 'submitted' || $finalStatus === 'approved') {
            return 'FINAL_SUBMISSION';
        }
        if ($regStatus === 'approved' || $regStatus === 'in_progress') {
            if (!$requireOutline || $outlineStatus === 'approved') {
                return 'IN_PROGRESS';
            }
            return 'OUTLINE_PHASE';
        }
        return 'REGISTRATION';
    }

    /**
     * Compute Weekly Report Regularity for Thesis Track.
     * 
     * Heuristic:
     * - missing 0: HEALTHY (strength 1.0)
     * - missing 1-2: NEEDS_ATTENTION (strength ratio)
     * - missing >= 3: AT_RISK (strength ratio)
     * - if expected 0: INSUFFICIENT_DATA (strength 1.0)
     */
    private function computeThesisReportRegularity(
        array $weeklyReports,
        ?string $startDate,
        string $phase,
        string $evaluatedAt
    ): ProjectHealthSignal {
        if ($phase === 'REGISTRATION' || $phase === 'OUTLINE_PHASE') {
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_REPORT_REGULARITY,
                signalType: 'REPORT_REGULARITY',
                status: ProjectHealthSignal::STATUS_HEALTHY,
                signalStrength: 1.0,
                evidence: [
                    'phase' => $phase,
                    'submitted_reports' => count($weeklyReports),
                    'expected_reports' => 0,
                    'note' => 'Báo cáo tuần định kỳ chưa bắt buộc ở giai đoạn đề cương',
                ],
                source: 'weekly_reports',
                observedAt: $evaluatedAt,
                explanation: 'Chưa đến giai đoạn bắt buộc nộp báo cáo tuần định kỳ (đang ở giai đoạn khởi tạo/đề cương).',
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        $submittedCount = count($weeklyReports);
        $approvedCount = 0;
        foreach ($weeklyReports as $r) {
            if (($r['status'] ?? '') === 'approved') {
                $approvedCount++;
            }
        }

        // Calculate expected weeks based on elapsed time from start_date
        $expectedCount = 0;
        if (!empty($startDate) && strtotime($startDate) !== false) {
            $elapsedSeconds = strtotime($evaluatedAt) - strtotime($startDate);
            if ($elapsedSeconds > 0) {
                $expectedCount = (int)floor($elapsedSeconds / (7 * 86400));
            }
        }

        // Cap expected count at 15 weeks (typical semester duration)
        $expectedCount = min(15, max(0, $expectedCount));

        if ($expectedCount === 0) {
            if ($submittedCount > 0) {
                $expectedCount = $submittedCount;
            } else {
                return new ProjectHealthSignal(
                    signalId: ProjectHealthSignal::SIG_REPORT_REGULARITY,
                    signalType: 'REPORT_REGULARITY',
                    status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
                    signalStrength: 1.0,
                    evidence: [
                        'submitted_reports' => 0,
                        'expected_reports' => 0,
                    ],
                    source: 'weekly_reports',
                    observedAt: $evaluatedAt,
                    explanation: 'Chưa phát sinh kỳ báo cáo tuần nào theo lịch trình chính thức.',
                    heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
                );
            }
        }

        $missingCount = max(0, $expectedCount - $submittedCount);
        $ratio = min(1.0, max(0.0, $submittedCount / $expectedCount));

        if ($missingCount === 0) {
            $status = ProjectHealthSignal::STATUS_HEALTHY;
            $explanation = "Đã nộp đầy đủ {$submittedCount} trong số {$expectedCount} báo cáo tuần dự kiến.";
        } elseif ($missingCount <= 2) {
            $status = ProjectHealthSignal::STATUS_NEEDS_ATTENTION;
            $explanation = "Đã nộp {$submittedCount} / {$expectedCount} báo cáo tuần dự kiến ({$missingCount} báo cáo tuần chưa được nộp).";
        } else {
            $status = ProjectHealthSignal::STATUS_AT_RISK;
            $explanation = "Chậm tiến độ báo cáo: {$missingCount} báo cáo tuần dự kiến chưa được nộp (đã nộp {$submittedCount} / {$expectedCount}).";
        }

        return new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_REPORT_REGULARITY,
            signalType: 'REPORT_REGULARITY',
            status: $status,
            signalStrength: round($ratio, 4),
            evidence: [
                'submitted_reports' => $submittedCount,
                'approved_reports' => $approvedCount,
                'expected_reports' => $expectedCount,
                'missing_reports' => $missingCount,
            ],
            source: 'weekly_reports',
            observedAt: $evaluatedAt,
            explanation: $explanation,
            heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
        );
    }

    /**
     * Compute Deadline Adherence from Thesis Milestones.
     */
    private function computeThesisDeadlineAdherence(
        array $milestones,
        string $phase,
        string $evaluatedAt
    ): ProjectHealthSignal {
        if (empty($milestones)) {
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_DEADLINE_ADHERENCE,
                signalType: 'DEADLINE_ADHERENCE',
                status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
                signalStrength: 1.0,
                evidence: ['milestone_count' => 0],
                source: 'thesis_milestones',
                observedAt: $evaluatedAt,
                explanation: 'Chưa có mốc tiến độ cụ thể nào được thiết lập trong lộ trình.',
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        $today = date('Y-m-d', strtotime($evaluatedAt));
        $overdueUnsubmitted = 0;
        $lateSubmitted = 0;
        $onTimeSubmitted = 0;
        $upcomingWithin5Days = 0;

        foreach ($milestones as $m) {
            $deadline = $m['deadline_date'] ?? null;
            $status = $m['status'] ?? 'pending';
            $submittedAt = $m['submitted_at'] ?? null;

            if (empty($deadline)) {
                continue;
            }

            if ($deadline < $today) {
                if ($status === 'pending') {
                    $overdueUnsubmitted++;
                } else {
                    $submitDate = $submittedAt ? date('Y-m-d', strtotime($submittedAt)) : $today;
                    if ($submitDate > $deadline) {
                        $lateSubmitted++;
                    } else {
                        $onTimeSubmitted++;
                    }
                }
            } else {
                // Future deadline
                $diffDays = (int)round((strtotime($deadline) - strtotime($today)) / 86400);
                if ($diffDays <= 5 && $status === 'pending') {
                    $upcomingWithin5Days++;
                }
            }
        }

        if ($overdueUnsubmitted >= 1) {
            $status = ProjectHealthSignal::STATUS_AT_RISK;
            $strength = 0.2;
            $explanation = "Có {$overdueUnsubmitted} mốc tiến độ đã quá hạn quy định nhưng chưa hoàn thành nộp tài liệu.";
        } elseif ($upcomingWithin5Days >= 1) {
            $status = ProjectHealthSignal::STATUS_NEEDS_ATTENTION;
            $strength = 0.7;
            $explanation = "Có mốc tiến độ sắp đến hạn trong vòng 5 ngày tới cần chú ý nộp đúng hạn.";
        } elseif ($lateSubmitted >= 1) {
            $status = ProjectHealthSignal::STATUS_NEEDS_ATTENTION;
            $strength = 0.8;
            $explanation = "Các mốc đến hạn đã nộp, tuy nhiên có {$lateSubmitted} mốc nộp sau thời hạn quy định.";
        } else {
            $status = ProjectHealthSignal::STATUS_HEALTHY;
            $strength = 1.0;
            $explanation = "Các mốc tiến độ đã đến hạn đều được hoàn thành đúng thời hạn quy định.";
        }

        return new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_DEADLINE_ADHERENCE,
            signalType: 'DEADLINE_ADHERENCE',
            status: $status,
            signalStrength: $strength,
            evidence: [
                'overdue_unsubmitted' => $overdueUnsubmitted,
                'late_submitted' => $lateSubmitted,
                'on_time_submitted' => $onTimeSubmitted,
                'upcoming_within_5_days' => $upcomingWithin5Days,
            ],
            source: 'thesis_milestones',
            observedAt: $evaluatedAt,
            explanation: $explanation,
            heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
        );
    }

    /**
     * Compute Submission Progress based on current workflow phase.
     */
    private function computeThesisSubmissionProgress(
        string $phase,
        string $outlineStatus,
        string $finalStatus,
        array $milestones,
        string $evaluatedAt,
        bool $requireOutline = true,
        array $submissions = []
    ): ProjectHealthSignal {
        if ($phase === 'REGISTRATION') {
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_SUBMISSION_PROGRESS,
                signalType: 'SUBMISSION_PROGRESS',
                status: ProjectHealthSignal::STATUS_HEALTHY,
                signalStrength: 0.5,
                evidence: ['phase' => $phase],
                source: 'registrations',
                observedAt: $evaluatedAt,
                explanation: 'Đang trong giai đoạn đăng ký đề tài ban đầu.',
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        if ($phase === 'OUTLINE_PHASE') {
            if ($outlineStatus === 'approved') {
                $status = ProjectHealthSignal::STATUS_HEALTHY;
                $strength = 1.0;
                $explanation = 'Đề cương đồ án đã được phê duyệt chính thức.';
            } elseif ($outlineStatus === 'rejected') {
                $status = ProjectHealthSignal::STATUS_AT_RISK;
                $strength = 0.2;
                $explanation = 'Đề cương chưa được thông qua, cần chỉnh sửa và nộp lại theo yêu cầu của giảng viên.';
            } elseif ($outlineStatus === 'submitted' || $outlineStatus === 'pending') {
                $status = ProjectHealthSignal::STATUS_HEALTHY;
                $strength = 0.7;
                $explanation = 'Đề cương đã được nộp và đang chờ giảng viên xét duyệt.';
            } else {
                $status = ProjectHealthSignal::STATUS_NEEDS_ATTENTION;
                $strength = 0.4;
                $explanation = 'Chưa hoàn thành nộp đề cương đồ án.';
            }

            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_SUBMISSION_PROGRESS,
                signalType: 'SUBMISSION_PROGRESS',
                status: $status,
                signalStrength: $strength,
                evidence: ['outline_status' => $outlineStatus],
                source: 'registrations',
                observedAt: $evaluatedAt,
                explanation: $explanation,
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        if ($phase === 'FINAL_SUBMISSION') {
            if ($finalStatus === 'approved') {
                $status = ProjectHealthSignal::STATUS_HEALTHY;
                $strength = 1.0;
                $explanation = 'Bản nộp đồ án cuối cùng đã được giảng viên xét duyệt hoàn thành.';
            } elseif ($finalStatus === 'rejected') {
                $status = ProjectHealthSignal::STATUS_AT_RISK;
                $strength = 0.3;
                $explanation = 'Bản nộp cuối cùng chưa đạt yêu cầu, cần hiệu chỉnh bổ sung.';
            } else {
                $status = ProjectHealthSignal::STATUS_HEALTHY;
                $strength = 0.8;
                $explanation = 'Bản nộp cuối cùng đã được nộp, đang trong quy trình xét duyệt bảo vệ.';
            }

            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_SUBMISSION_PROGRESS,
                signalType: 'SUBMISSION_PROGRESS',
                status: $status,
                signalStrength: $strength,
                evidence: ['final_submission_status' => $finalStatus],
                source: 'registrations',
                observedAt: $evaluatedAt,
                explanation: $explanation,
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        // IN_PROGRESS phase: check outline approval and milestone progress
        if (!$requireOutline && empty($milestones)) {
            $subCount = count($submissions);
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_SUBMISSION_PROGRESS,
                signalType: 'SUBMISSION_PROGRESS',
                status: ProjectHealthSignal::STATUS_HEALTHY,
                signalStrength: $subCount > 0 ? 0.9 : 0.6,
                evidence: [
                    'require_outline' => false,
                    'submission_count' => $subCount,
                ],
                source: 'registrations',
                observedAt: $evaluatedAt,
                explanation: "Đồ án học phần đang thực hiện (không yêu cầu duyệt đề cương); đã ghi nhận {$subCount} bản nộp.",
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        $approvedMilestones = 0;
        foreach ($milestones as $m) {
            if (($m['status'] ?? '') === 'approved') {
                $approvedMilestones++;
            }
        }
        $totalMilestones = max(1, count($milestones));
        $ratio = min(1.0, $approvedMilestones / $totalMilestones);
        $prefix = $requireOutline ? 'Đề cương đã được duyệt. ' : 'Đồ án học phần đang thực hiện. ';

        return new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_SUBMISSION_PROGRESS,
            signalType: 'SUBMISSION_PROGRESS',
            status: ProjectHealthSignal::STATUS_HEALTHY,
            signalStrength: max(0.5, round($ratio, 4)),
            evidence: [
                'outline_status' => $outlineStatus,
                'approved_milestones' => $approvedMilestones,
                'total_milestones' => $totalMilestones,
            ],
            source: 'registrations',
            observedAt: $evaluatedAt,
            explanation: "{$prefix}Đã hoàn thành {$approvedMilestones}/{$totalMilestones} mốc kiểm tra định kỳ.",
            heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
        );
    }

    /**
     * Compute Feedback Response Signal based on lecturer comments provenance.
     */
    private function computeThesisFeedbackResponse(
        array $weeklyReports,
        array $milestones,
        string $evaluatedAt
    ): ProjectHealthSignal {
        $hasRevisionRequired = false;
        $unresolvedRevision = false;
        $commentCount = 0;

        foreach ($weeklyReports as $r) {
            if (!empty($r['has_lecturer_feedback'])) {
                $commentCount++;
            }
            if (($r['status'] ?? '') === 'revision_required') {
                $hasRevisionRequired = true;
                // If the latest report is still revision_required, it is unresolved
                $unresolvedRevision = true;
            } elseif ($hasRevisionRequired && ($r['status'] ?? '') === 'approved') {
                $unresolvedRevision = false;
            }
        }

        foreach ($milestones as $m) {
            if (!empty($m['has_lecturer_feedback'])) {
                $commentCount++;
            }
            if (($m['status'] ?? '') === 'rejected') {
                $hasRevisionRequired = true;
                $unresolvedRevision = true;
            }
        }

        if ($unresolvedRevision) {
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_FEEDBACK_RESPONSE,
                signalType: 'FEEDBACK_RESPONSE',
                status: ProjectHealthSignal::STATUS_NEEDS_ATTENTION,
                signalStrength: 0.5,
                evidence: [
                    'unresolved_revision' => true,
                    'comment_count' => $commentCount,
                ],
                source: 'weekly_reports',
                observedAt: $evaluatedAt,
                explanation: 'Đang có yêu cầu chỉnh sửa từ giảng viên hướng dẫn chưa hoàn thành nộp lại bổ sung.',
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        if ($commentCount > 0) {
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_FEEDBACK_RESPONSE,
                signalType: 'FEEDBACK_RESPONSE',
                status: ProjectHealthSignal::STATUS_HEALTHY,
                signalStrength: 1.0,
                evidence: [
                    'unresolved_revision' => false,
                    'comment_count' => $commentCount,
                ],
                source: 'weekly_reports',
                observedAt: $evaluatedAt,
                explanation: "Ghi nhận {$commentCount} lượt nhận xét trao đổi học thuật từ giảng viên; các phản hồi được tiếp thu đầy đủ.",
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        return new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_FEEDBACK_RESPONSE,
            signalType: 'FEEDBACK_RESPONSE',
            status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
            signalStrength: 1.0,
            evidence: ['comment_count' => 0],
            source: 'weekly_reports',
            observedAt: $evaluatedAt,
            explanation: 'Chưa có ghi chú hoặc yêu cầu chỉnh sửa phát sinh từ giảng viên hướng dẫn.',
            heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
        );
    }

    /**
     * Compute Project Milestone Progress for Thesis Track.
     */
    private function computeThesisMilestoneProgress(
        array $milestones,
        string $phase,
        string $evaluatedAt
    ): ProjectHealthSignal {
        if (empty($milestones)) {
            return new ProjectHealthSignal(
                signalId: ProjectHealthSignal::SIG_MILESTONE_PROGRESS,
                signalType: 'PROJECT_MILESTONE_PROGRESS',
                status: ProjectHealthSignal::STATUS_INSUFFICIENT_DATA,
                signalStrength: 1.0,
                evidence: ['milestone_count' => 0],
                source: 'thesis_milestones',
                observedAt: $evaluatedAt,
                explanation: 'Lộ trình 4 trạm chưa được phân bổ mốc cụ thể.',
                heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
            );
        }

        $total = count($milestones);
        $approved = 0;
        $submitted = 0;
        foreach ($milestones as $m) {
            if (($m['status'] ?? '') === 'approved') {
                $approved++;
            } elseif (($m['status'] ?? '') === 'submitted') {
                $submitted++;
            }
        }

        $strength = min(1.0, max(0.0, $approved / $total));

        return new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_MILESTONE_PROGRESS,
            signalType: 'PROJECT_MILESTONE_PROGRESS',
            status: ProjectHealthSignal::STATUS_HEALTHY,
            signalStrength: round($strength, 4),
            evidence: [
                'total_milestones' => $total,
                'approved_milestones' => $approved,
                'submitted_milestones' => $submitted,
            ],
            source: 'thesis_milestones',
            observedAt: $evaluatedAt,
            explanation: "Đạt {$approved} trong số {$total} trạm kiểm tra tiến độ đồ án (đã nộp {$submitted} mốc đang chờ duyệt).",
            heuristicClassification: 'INITIAL_ENGINEERING_HEURISTIC'
        );
    }

    /**
     * Compute Evidence Data Completeness.
     */
    private function computeDataCompleteness(
        array $trackData,
        string $track,
        string $evaluatedAt
    ): ProjectHealthSignal {
        $hasSchedule = !empty($trackData['start_date']) || !empty($trackData['created_at']);
        $hasReports = !empty($trackData['weekly_reports']) || !empty($trackData['enterprise_reports']);
        $hasMilestones = !empty($trackData['milestones']);
        $hasEvaluationEvidence = !empty($trackData['evaluation_present'])
            || ((int)($trackData['submission_count'] ?? 0) > 0);

        if (!$hasSchedule && !$hasReports && !$hasMilestones && !$hasEvaluationEvidence) {
            $completeness = ProjectHealthAssessment::COMPLETENESS_INSUFFICIENT;
            $strength = 0.0;
        } elseif ($track === ProjectHealthAssessment::TRACK_THESIS
            && $hasSchedule && $hasMilestones && $hasReports) {
            $completeness = ProjectHealthAssessment::COMPLETENESS_HIGH;
            $strength = 1.0;
        } elseif ($track === ProjectHealthAssessment::TRACK_COURSE_PROJECT
            && $hasSchedule && $hasReports) {
            $completeness = ProjectHealthAssessment::COMPLETENESS_HIGH;
            $strength = 1.0;
        } elseif ($track === ProjectHealthAssessment::TRACK_INTERNSHIP
            && $hasSchedule && $hasReports) {
            $completeness = ProjectHealthAssessment::COMPLETENESS_HIGH;
            $strength = 1.0;
        } else {
            $completeness = ProjectHealthAssessment::COMPLETENESS_MODERATE;
            $strength = 0.7;
        }

        return new ProjectHealthSignal(
            signalId: ProjectHealthSignal::SIG_DATA_COMPLETENESS,
            signalType: 'DATA_COMPLETENESS',
            status: $completeness === ProjectHealthAssessment::COMPLETENESS_INSUFFICIENT
                ? ProjectHealthSignal::STATUS_INSUFFICIENT_DATA
                : ProjectHealthSignal::STATUS_HEALTHY,
            signalStrength: $strength,
            evidence: [
                'completeness_level' => $completeness,
                'has_schedule' => $hasSchedule,
                'has_reports' => $hasReports,
                'has_milestones' => $hasMilestones,
                'has_evaluation_evidence' => $hasEvaluationEvidence,
            ],
            source: 'Academic Core Read Model',
            observedAt: $evaluatedAt,
            explanation: "Mức độ đầy đủ dữ liệu học thuật: {$completeness}.",
            heuristicClassification: 'OBSERVED_FACT'
        );
    }

    /**
     * Explicit Overall Health Status Aggregation Rule.
     */
    private function aggregateOverallHealthStatus(
        array $signals,
        string $completenessLevel
    ): string {
        if ($completenessLevel === ProjectHealthAssessment::COMPLETENESS_INSUFFICIENT) {
            return ProjectHealthStatus::INSUFFICIENT_DATA;
        }

        $progressSignals = array_filter(
            $signals,
            static fn (ProjectHealthSignal $signal, string $key): bool => $key !== ProjectHealthSignal::SIG_DATA_COMPLETENESS,
            ARRAY_FILTER_USE_BOTH
        );
        if ($progressSignals !== [] && count(array_filter(
            $progressSignals,
            static fn (ProjectHealthSignal $signal): bool => $signal->getStatus() === ProjectHealthSignal::STATUS_INSUFFICIENT_DATA
        )) === count($progressSignals)) {
            return ProjectHealthStatus::INSUFFICIENT_DATA;
        }

        // Hard risk signals
        foreach ($signals as $sig) {
            if ($sig->getStatus() === ProjectHealthSignal::STATUS_AT_RISK) {
                return ProjectHealthStatus::AT_RISK;
            }
        }

        // Attention signals
        foreach ($signals as $sig) {
            if ($sig->getStatus() === ProjectHealthSignal::STATUS_NEEDS_ATTENTION) {
                return ProjectHealthStatus::ATTENTION;
            }
        }

        return ProjectHealthStatus::ON_TRACK;
    }

    /**
     * Derive Longitudinal Student Development Signals (Observable facts only).
     * 
     * @return array<int, StudentDevelopmentSignal>
     */
    private function deriveStudentDevelopmentSignals(
        array $weeklyReports,
        array $milestones,
        array $submissions
    ): array {
        $devSignals = [];

        // 1. Consistency: ratio of submitted reports over expected weeks
        $reportCount = count($weeklyReports);
        $consistencyMetric = min(1.0, $reportCount / 10);
        $devSignals[] = new StudentDevelopmentSignal(
            signalKey: 'submission_consistency',
            normalizedMetric: $consistencyMetric,
            observableFact: "Đã hoàn thành {$reportCount} lượt báo cáo tiến độ định kỳ trong suốt quá trình thực hiện.",
            evidenceDetails: ['weekly_report_count' => $reportCount]
        );

        // 2. Evidence Accumulation: count of verified artifacts
        $approvedArtifacts = 0;
        foreach ($weeklyReports as $r) {
            if (($r['status'] ?? '') === 'approved') {
                $approvedArtifacts++;
            }
        }
        foreach ($milestones as $m) {
            if (($m['status'] ?? '') === 'approved') {
                $approvedArtifacts++;
            }
        }
        foreach ($submissions as $s) {
            if (($s['status'] ?? '') === 'approved') {
                $approvedArtifacts++;
            }
        }

        $devSignals[] = new StudentDevelopmentSignal(
            signalKey: 'evidence_accumulation',
            normalizedMetric: min(1.0, $approvedArtifacts / 12),
            observableFact: "Tích lũy được {$approvedArtifacts} minh chứng kết quả học thuật được xác nhận (báo cáo, mốc tiến độ, hồ sơ nộp).",
            evidenceDetails: ['verified_artifact_count' => $approvedArtifacts]
        );

        return $devSignals;
    }

    /**
     * Asserts that no forbidden psychological terms exist in the assessment.
     */
    private function assertNoPsychologyClaims(ProjectHealthAssessment $assessment): void
    {
        $textToCheck = implode(' ', $assessment->getSummaryExplanations());
        foreach ($assessment->getSignals() as $sig) {
            $textToCheck .= ' ' . $sig->getExplanation();
        }
        foreach ($assessment->getDevelopmentSignals() as $dsig) {
            $textToCheck .= ' ' . $dsig->getObservableFact();
        }

        $lowerText = mb_strtolower($textToCheck, 'UTF-8');
        foreach (self::FORBIDDEN_PSYCHOLOGY_TERMS as $term) {
            if (str_contains($lowerText, $term)) {
                throw new RuntimeException("Prohibited psychological claim detected in AI04 assessment: '{$term}'");
            }
        }
    }
}
