<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use DomainException;
use Throwable;
use SmartThesis\Modules\Registration\Domain\InternshipOnboardingRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationStatus;
use SmartThesis\Shared\Domain\Result;

/**
 * OnboardInternshipStudentViaQr — Xác nhận tiếp nhận thực tập qua mã QR giấy giới thiệu.
 *
 * Bảo đảm cập nhật ĐÚNG DUY NHẤT hồ sơ đăng ký thực tập gắn với giấy giới thiệu
 * (qua registration_id hoặc qua topic_application_id -> enterprise_internships.registration_id),
 * tuyệt đối không cập nhật hàng loạt theo student_id.
 */
final class OnboardInternshipStudentViaQr
{
    public function __construct(private readonly InternshipOnboardingRepositoryInterface $repo)
    {
    }

    public function execute(string $token): Result
    {
        $normalizedToken = trim($token);
        if ($normalizedToken === '') {
            return Result::failure('Token không hợp lệ.', 'INVALID_TOKEN');
        }

        $startedTransaction = false;
        try {
            if (!$this->repo->inTransaction()) {
                if (!$this->repo->beginTransaction()) {
                    return Result::failure('Không thể khởi tạo giao dịch tiếp nhận.', 'TRANSACTION_ERROR');
                }
                $startedTransaction = true;
            }

            $letter = $this->repo->findLetterByQrTokenForUpdate($normalizedToken);
            if (!$letter) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Thông tin không tồn tại.', 'LETTER_NOT_FOUND');
            }

            if ((string)($letter['status'] ?? '') !== 'issued') {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Giấy giới thiệu chưa được cấp phát hoặc không còn hiệu lực.', 'LETTER_NOT_ISSUED');
            }

            $onboardedStatus = (string)($letter['onboarded_status'] ?? '');
            if ($onboardedStatus === 'onboarded') {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Giấy giới thiệu này đã được xác nhận tiếp nhận trước đó.', 'ALREADY_ONBOARDED');
            }
            if ($onboardedStatus !== 'pending') {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Trạng thái tiếp nhận của giấy giới thiệu không hợp lệ.', 'INVALID_ONBOARD_STATE');
            }

            $letterId = (int)$letter['id'];
            $studentId = (int)$letter['student_id'];
            $enterpriseId = (int)$letter['enterprise_id'];

            if (method_exists($this->repo, 'isEnterpriseActiveAndVerified') && !$this->repo->isEnterpriseActiveAndVerified($enterpriseId)) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Doanh nghiệp chưa được kích hoạt hoặc chưa xác minh hợp lệ.', 'ENTERPRISE_NOT_VERIFIED');
            }

            $letterRegId = isset($letter['registration_id']) && $letter['registration_id'] !== null
                ? (int)$letter['registration_id']
                : null;
            $letterAppId = isset($letter['topic_application_id']) && $letter['topic_application_id'] !== null
                ? (int)$letter['topic_application_id']
                : null;

            if (($letterRegId !== null && $letterRegId <= 0) || ($letterAppId !== null && $letterAppId <= 0)) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Liên kết hồ sơ trên giấy giới thiệu không hợp lệ.', 'INVALID_LINK_IDENTIFIER');
            }

            if ($letterRegId === null && $letterAppId === null) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Giấy giới thiệu thiếu liên kết hồ sơ thực tập hợp lệ.', 'MISSING_REGISTRATION_LINK');
            }

            $resolvedInternshipId = null;
            $resolvedInternshipStatus = null;
            $targetRegistrationId = 0;

            if ($letterAppId !== null) {
                $app = $this->repo->findTopicApplicationForUpdate($letterAppId);
                if (
                    !$app ||
                    (int)$app['student_id'] !== $studentId ||
                    (int)$app['enterprise_id'] !== $enterpriseId ||
                    (string)($app['status'] ?? '') !== 'accepted'
                ) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Hồ sơ ứng tuyển B2B gắn với giấy giới thiệu không khớp hoặc chưa được chấp nhận.', 'APPLICATION_LINK_MISMATCH');
                }

                $internship = $this->repo->findEnterpriseInternshipByApplicationIdForUpdate($letterAppId);
                if ($internship === null) {
                    $candidates = $this->repo->findUnlinkedEnterpriseInternshipCandidatesForUpdate(
                        $studentId,
                        (int)$app['topic_id'],
                        $enterpriseId,
                        $letterRegId
                    );
                    if (count($candidates) === 0) {
                        $this->rollbackIfOwned($startedTransaction);
                        return Result::failure('Chưa có hồ sơ tiếp nhận doanh nghiệp tương ứng với giấy giới thiệu.', 'INTERNSHIP_LINK_MISSING');
                    }
                    if (count($candidates) > 1) {
                        $this->rollbackIfOwned($startedTransaction);
                        return Result::failure('Phát hiện nhiều hồ sơ thực tập trùng khớp không phân biệt được.', 'INTERNSHIP_LINK_AMBIGUOUS');
                    }
                    $internship = $candidates[0];
                }

                if (
                    (int)$internship['student_id'] !== $studentId ||
                    (int)$internship['enterprise_id'] !== $enterpriseId ||
                    (int)$internship['topic_id'] !== (int)$app['topic_id']
                ) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Kỳ thực tập doanh nghiệp không khớp thông tin trên giấy giới thiệu.', 'INTERNSHIP_LINK_MISMATCH');
                }

                if (!in_array((string)($internship['status'] ?? ''), ['approved', 'ongoing'], true)) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Kỳ thực tập doanh nghiệp không ở trạng thái cho phép tiếp nhận.', 'INVALID_INTERNSHIP_STATE');
                }

                $internRegId = isset($internship['registration_id']) && $internship['registration_id'] !== null
                    ? (int)$internship['registration_id']
                    : 0;
                if ($internRegId <= 0) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Hồ sơ thực tập doanh nghiệp chưa được liên kết với đăng ký học vụ.', 'MISSING_REGISTRATION_LINK');
                }

                if ($letterRegId !== null && $internRegId !== $letterRegId) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Đăng ký học vụ trên giấy giới thiệu không khớp với kỳ thực tập doanh nghiệp.', 'REGISTRATION_LINK_MISMATCH');
                }

                $targetRegistrationId = $internRegId;
                $resolvedInternshipId = (int)$internship['id'];
                $resolvedInternshipStatus = (string)($internship['status'] ?? '');
            } else {
                $targetRegistrationId = $letterRegId ?? 0;

                $placementEntId = $this->repo->findInternshipPlacementEnterpriseIdForUpdate($targetRegistrationId);
                if ($placementEntId !== null && $placementEntId !== $enterpriseId) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Đơn vị thực tập gắn với đăng ký không khớp doanh nghiệp trên giấy giới thiệu.', 'PLACEMENT_ENTERPRISE_MISMATCH');
                }

                $linkedInternships = $this->repo->findEnterpriseInternshipsByRegistrationIdForUpdate($targetRegistrationId);
                if (count($linkedInternships) > 1) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Phát hiện nhiều kỳ thực tập gắn cùng một đăng ký.', 'INTERNSHIP_LINK_AMBIGUOUS');
                }
                if (count($linkedInternships) === 1) {
                    $li = $linkedInternships[0];
                    if ((int)$li['student_id'] !== $studentId || (int)$li['enterprise_id'] !== $enterpriseId) {
                        $this->rollbackIfOwned($startedTransaction);
                        return Result::failure('Kỳ thực tập liên kết không khớp sinh viên hoặc doanh nghiệp.', 'INTERNSHIP_LINK_MISMATCH');
                    }
                    if (!in_array((string)($li['status'] ?? ''), ['approved', 'ongoing'], true)) {
                        $this->rollbackIfOwned($startedTransaction);
                        return Result::failure('Kỳ thực tập liên kết không ở trạng thái cho phép tiếp nhận.', 'INVALID_INTERNSHIP_STATE');
                    }
                    $resolvedInternshipId = (int)$li['id'];
                    $resolvedInternshipStatus = (string)($li['status'] ?? '');
                }
            }

            $registration = $this->repo->findRegistrationWithTopicTypeForUpdate($targetRegistrationId);
            if (!$registration) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Không tìm thấy hồ sơ đăng ký thực tập gắn với giấy giới thiệu.', 'REGISTRATION_NOT_FOUND');
            }

            if ((int)$registration['student_id'] !== $studentId) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Hồ sơ đăng ký không thuộc về sinh viên trên giấy giới thiệu.', 'STUDENT_MISMATCH');
            }

            if ((string)($registration['topic_type'] ?? '') !== 'internship') {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Giấy giới thiệu chỉ áp dụng cho hồ sơ thực tập.', 'NON_INTERNSHIP_REGISTRATION');
            }

            $currentStatus = new RegistrationStatus((string)$registration['status']);
            $targetStatus = new RegistrationStatus(RegistrationStatus::IN_PROGRESS);
            if (!$currentStatus->canTransitionTo($targetStatus)) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure(
                    "Hồ sơ thực tập đang ở trạng thái '{$currentStatus->getValue()}', không thể chuyển sang đang thực tập.",
                    'INVALID_REGISTRATION_TRANSITION'
                );
            }

            $letterUpdated = $this->repo->markLetterOnboarded($letterId);
            if ($letterUpdated !== 1) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Không thể cập nhật trạng thái tiếp nhận trên giấy giới thiệu.', 'LETTER_UPDATE_CONFLICT');
            }

            $regUpdated = $this->repo->transitionRegistrationToInProgress($targetRegistrationId, $studentId);
            if ($regUpdated !== 1) {
                $this->rollbackIfOwned($startedTransaction);
                return Result::failure('Không thể chuyển trạng thái hồ sơ thực tập sang in_progress.', 'REGISTRATION_UPDATE_CONFLICT');
            }

            if ($resolvedInternshipId !== null && $resolvedInternshipStatus === 'approved' && method_exists($this->repo, 'transitionEnterpriseInternshipToOngoing')) {
                $internUpdated = $this->repo->transitionEnterpriseInternshipToOngoing($resolvedInternshipId, $studentId, $enterpriseId);
                if ($internUpdated !== 1) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Không thể chuyển trạng thái kỳ thực tập doanh nghiệp sang ongoing.', 'INTERNSHIP_UPDATE_CONFLICT');
                }
            }

            if ($startedTransaction && $this->repo->inTransaction()) {
                if (!$this->repo->commit()) {
                    $this->rollbackIfOwned($startedTransaction);
                    return Result::failure('Không thể hoàn tất giao dịch tiếp nhận.', 'TRANSACTION_COMMIT_ERROR');
                }
            }

            return Result::success([
                'letter_id' => $letterId,
                'student_id' => $studentId,
                'registration_id' => $targetRegistrationId,
                'internship_id' => $resolvedInternshipId,
                'registration_status' => RegistrationStatus::IN_PROGRESS,
                'onboarded_status' => 'onboarded',
            ]);
        } catch (DomainException $e) {
            $this->rollbackIfOwned($startedTransaction);
            return Result::failure($e->getMessage(), $e->getMessage());
        } catch (Throwable $e) {
            $this->rollbackIfOwned($startedTransaction);
            return Result::failure('Lỗi cập nhật tiếp nhận: ' . $e->getMessage(), 'ONBOARD_SYSTEM_ERROR');
        }
    }

    private function rollbackIfOwned(bool $startedTransaction): void
    {
        if ($startedTransaction && $this->repo->inTransaction()) {
            $this->repo->rollBack();
        }
    }
}
