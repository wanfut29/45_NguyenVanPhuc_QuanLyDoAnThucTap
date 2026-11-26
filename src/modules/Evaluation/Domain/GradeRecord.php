<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use DomainException;
use InvalidArgumentException;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * GradeRecord — Thực thể Bảng điểm đánh giá của Đồ án / Khóa luận tốt nghiệp.
 *
 * Quản lý các trường điểm số tương ứng với bảng `grades` và trạng thái `grading_status` của `registrations`.
 *
 * BẤT BIẾN:
 * - INV-EVA-01: Điểm số tuân thủ công thức tính toán và dải giá trị [0.0, 10.0].
 * - INV-EVA-04: Bảng điểm đã chốt (finalized) rơi vào trạng thái bất biến, từ chối mọi cập nhật trừ khi được mở khóa.
 */
class GradeRecord extends BaseEntity
{
    private int $registrationId;
    private string $type;
    private ?float $tp1Score;
    private ?float $tp2Score;
    private ?float $tp3Score;
    private ?float $tp4Score;
    private ?float $preDefenseScore;
    private ?float $supervisorScore;
    private ?float $examinerScore;
    private ?float $councilScore;
    private ?float $finalScore;
    private ?string $councilRemark;
    private ?string $tp3ProofUrl;
    private ?float $score1;
    private ?float $score2;
    private ?float $score3;
    private GradingStatus $gradingStatus;
    private ?float $groupBaseScore;
    private ?float $individualAdjustment;
    private ?string $gradingMode;

    public function __construct(
        ?int $id,
        int $registrationId,
        string $type = 'thesis',
        ?float $tp1Score = null,
        ?float $tp2Score = null,
        ?float $tp3Score = null,
        ?float $tp4Score = null,
        ?float $preDefenseScore = null,
        ?float $supervisorScore = null,
        ?float $examinerScore = null,
        ?float $councilScore = null,
        ?float $finalScore = null,
        ?string $councilRemark = null,
        ?string $tp3ProofUrl = null,
        ?float $score1 = null,
        ?float $score2 = null,
        ?float $score3 = null,
        ?GradingStatus $gradingStatus = null,
        ?float $groupBaseScore = null,
        ?float $individualAdjustment = null,
        ?string $gradingMode = null
    ) {
        parent::__construct($id);

        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Registration ID phải là số nguyên dương hợp lệ.");
        }

        $this->registrationId = $registrationId;
        $this->type = in_array($type, ['thesis', 'internship', 'b2b', 'course_project'], true) ? $type : 'thesis';
        $this->tp1Score = self::assertOptionalScoreRange($tp1Score, 'tp1_score');
        $this->tp2Score = self::assertOptionalScoreRange($tp2Score, 'tp2_score');
        $this->tp3Score = self::assertOptionalScoreRange($tp3Score, 'tp3_score');
        $this->tp4Score = self::assertOptionalScoreRange($tp4Score, 'tp4_score');
        $this->preDefenseScore = self::assertOptionalScoreRange($preDefenseScore, 'pre_defense_score');
        $this->supervisorScore = self::assertOptionalScoreRange($supervisorScore, 'supervisor_score');
        $this->examinerScore = self::assertOptionalScoreRange($examinerScore, 'examiner_score');
        $this->councilScore = self::assertOptionalScoreRange($councilScore, 'council_score');
        $this->finalScore = self::assertOptionalScoreRange($finalScore, 'final_score');
        $this->councilRemark = $councilRemark;
        $this->tp3ProofUrl = $tp3ProofUrl;
        $this->score1 = self::assertOptionalScoreRange($score1, 'score_1');
        $this->score2 = self::assertOptionalScoreRange($score2, 'score_2');
        $this->score3 = self::assertOptionalScoreRange($score3, 'score_3');
        $this->gradingStatus = $gradingStatus ?? new GradingStatus(GradingStatus::PENDING);
        $this->groupBaseScore = self::assertOptionalScoreRange($groupBaseScore, 'group_base_score');
        $this->individualAdjustment = $individualAdjustment;
        $this->gradingMode = $gradingMode;
    }

    private static function assertOptionalScoreRange(?float $score, string $field): ?float
    {
        if ($score === null) {
            return null;
        }
        if (!is_finite($score) || $score < 0.0 || $score > 10.0) {
            throw new DomainException("Điểm '{$field}' phải nằm trong miền hợp lệ [0, 10].");
        }
        return $score;
    }

    /**
     * Kiểm tra tính khả biến (INV-EVA-04).
     */
    public function assertMutable(): void
    {
        if ($this->gradingStatus->isFinalized()) {
            throw new DomainException(
                "Bảng điểm #{$this->id} (Đơn #{$this->registrationId}) đã được chốt sổ (finalized). " .
                "Không được phép chỉnh sửa trừ khi có phê duyệt mở khóa từ Trưởng khoa."
            );
        }
    }

    /**
     * Cập nhật điểm số thành phần và tự động tính toán điểm tổng kết.
     */
    public function updateScores(
        float $tp1,
        float $tp2,
        float $tp3,
        float $supervisor,
        float $s1,
        float $s2,
        float $s3,
        string $remark,
        ?PenaltyLevel $penalty = null
    ): void {
        $this->assertMutable();

        $isIntern = ($this->type === 'internship' || stripos($this->type, 'thuc_tap') !== false);
        $tp4 = ScoreCalculationRule::calculateTP4($isIntern, $supervisor, $s1, $s2, $s3);
        $final = ScoreCalculationRule::calculateFinalScore($tp1, $tp2, $tp3, $tp4, $isIntern, $penalty);

        $hasGap = ScoreCalculationRule::hasScoreDiscrepancy($tp1, $tp4, [$supervisor, $s1, $s2, $s3]);

        $this->tp1Score = self::assertOptionalScoreRange($tp1, 'tp1');
        $this->tp2Score = self::assertOptionalScoreRange($tp2, 'tp2');
        $this->tp3Score = self::assertOptionalScoreRange($tp3, 'tp3');
        $this->tp4Score = self::assertOptionalScoreRange($tp4, 'tp4');
        $this->supervisorScore = self::assertOptionalScoreRange($supervisor, 'supervisor');
        $this->score1 = self::assertOptionalScoreRange($s1, 'score_1');
        $this->score2 = self::assertOptionalScoreRange($s2, 'score_2');
        $this->score3 = self::assertOptionalScoreRange($s3, 'score_3');
        $this->finalScore = self::assertOptionalScoreRange($final, 'final');
        $this->councilRemark = trim($remark);

        if ($hasGap) {
            $this->gradingStatus = new GradingStatus(GradingStatus::FLAGGED);
        } elseif ($this->gradingStatus->isFlagged()) {
            $this->gradingStatus = new GradingStatus(GradingStatus::PENDING);
        }
    }

    /** Only a complete approved prospective assessment snapshot may populate these fields. */
    public function applyRegulationAssessment(array $score, string $minutes): void
    {
        $this->assertMutable();
        if (($score['policy_version'] ?? '') !== RegulationAssessmentPolicy::VERSION) {
            throw new DomainException('Không đúng phiên bản quy định chấm điểm.');
        }
        $this->tp1Score = RegulationAssessmentPolicy::score($score['tp1']);
        $this->tp2Score = RegulationAssessmentPolicy::score($score['tp2']);
        $this->tp3Score = $score['tp3'];
        $this->tp4Score = $score['tp4'];
        $this->supervisorScore = $score['supervisor'];
        $this->examinerScore = $score['examiner'];
        $this->councilScore = $score['council'];
        $this->score1 = $score['chair'];
        $this->score2 = $score['secretary'];
        $this->score3 = $score['examiner'];
        $this->finalScore = RegulationAssessmentPolicy::score($score['final']);
        $this->councilRemark = $minutes;
        $this->gradingStatus = new GradingStatus(GradingStatus::PENDING);
    }

    /**
     * Chốt sổ bảng điểm (Finalize).
     */
    public function finalize(): void
    {
        if ($this->finalScore === null || $this->finalScore < 0.0 || !is_finite($this->finalScore) || $this->finalScore > 10.0 || $this->gradingStatus->isFlagged()) {
            throw new DomainException("Không thể chốt sổ bảng điểm khi chưa có điểm tổng kết hợp lệ.");
        }
        $this->gradingStatus = new GradingStatus(GradingStatus::FINALIZED);
    }

    /**
     * Ghi nhận điểm 0 do hình thức kỷ luật.
     */
    public function setDisciplinaryFailure(string $reason): void
    {
        $this->assertMutable();

        $this->finalScore = 0.0;
        $this->councilRemark = trim($reason);
        
        // Không tự động chốt sổ (finalize) ở đây, vẫn giữ theo luồng thông thường
        // trừ khi quy trình yêu cầu chốt sổ ngay. Chúng ta chỉ gán điểm 0.
    }

    /**
     * Mở khóa bảng điểm (Unlock - Phê duyệt bởi Trưởng khoa).
     */
    public function unlock(): void
    {
        $this->gradingStatus = new GradingStatus(GradingStatus::PENDING);
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTp1Score(): ?float
    {
        return $this->tp1Score;
    }

    public function getTp2Score(): ?float
    {
        return $this->tp2Score;
    }

    public function getTp3Score(): ?float
    {
        return $this->tp3Score;
    }

    public function getTp4Score(): ?float
    {
        return $this->tp4Score;
    }

    public function getPreDefenseScore(): ?float
    {
        return $this->preDefenseScore;
    }

    public function getSupervisorScore(): ?float
    {
        return $this->supervisorScore;
    }

    public function getExaminerScore(): ?float
    {
        return $this->examinerScore;
    }

    public function getCouncilScore(): ?float
    {
        return $this->councilScore;
    }

    public function getFinalScore(): ?float
    {
        return $this->finalScore;
    }

    public function getCouncilRemark(): ?string
    {
        return $this->councilRemark;
    }

    public function getTp3ProofUrl(): ?string
    {
        return $this->tp3ProofUrl;
    }

    public function getScore1(): ?float
    {
        return $this->score1;
    }

    public function getScore2(): ?float
    {
        return $this->score2;
    }

    public function getScore3(): ?float
    {
        return $this->score3;
    }

    public function getGradingStatus(): GradingStatus
    {
        return $this->gradingStatus;
    }

    public function getGroupBaseScore(): ?float
    {
        return $this->groupBaseScore;
    }

    public function getIndividualAdjustment(): ?float
    {
        return $this->individualAdjustment;
    }

    public function getGradingMode(): ?string
    {
        return $this->gradingMode;
    }

    public function applyCourseProjectScore(
        float $groupBaseScore,
        float $individualAdjustment,
        float $individualFinalScore,
        string $gradingMode,
        float $supervisorScore,
        ?float $examinerScore,
        string $remark,
        bool $flagged = false
    ): void {
        $this->assertMutable();
        $this->type = 'course_project';
        $this->groupBaseScore = $groupBaseScore;
        $this->individualAdjustment = $individualAdjustment;
        $this->gradingMode = $gradingMode;
        $this->supervisorScore = $supervisorScore;
        $this->examinerScore = $examinerScore;
        $this->finalScore = $individualFinalScore;
        $this->councilRemark = trim($remark);
        $this->gradingStatus = new GradingStatus($flagged ? GradingStatus::FLAGGED : GradingStatus::PENDING);
    }

    public function isPassed(): bool
    {
        return $this->finalScore !== null && $this->finalScore >= 5.0;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'registration_id' => $this->registrationId,
            'type' => $this->type,
            'tp1_score' => $this->tp1Score,
            'tp2_score' => $this->tp2Score,
            'tp3_score' => $this->tp3Score,
            'tp4_score' => $this->tp4Score,
            'pre_defense_score' => $this->preDefenseScore,
            'supervisor_score' => $this->supervisorScore,
            'examiner_score' => $this->examinerScore,
            'council_score' => $this->councilScore,
            'final_score' => $this->finalScore,
            'group_base_score' => $this->groupBaseScore,
            'individual_adjustment' => $this->individualAdjustment,
            'grading_mode' => $this->gradingMode,
            'council_remark' => $this->councilRemark,
            'tp3_proof_url' => $this->tp3ProofUrl,
            'score_1' => $this->score1,
            'score_2' => $this->score2,
            'score_3' => $this->score3,
            'grading_status' => $this->gradingStatus->getValue(),
        ];
    }
}
