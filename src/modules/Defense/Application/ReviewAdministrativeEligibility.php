<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use DomainException;
use InvalidArgumentException;
use NotificationService;
use SmartThesis\Modules\Defense\Domain\AdministrativeEligibilityRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\AdministrativeSoftCopyStatus;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Modules\Defense\Domain\SubmissionStatusGatewayInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ReviewAdministrativeEligibility — Thẩm định điều kiện bảo vệ đồ án hành chính.
 *
 * Thực thi cổng thẩm định INV-DEF-01:
 * Yêu cầu đồng thời:
 * 1. Bản nộp cuối kỳ đã được GVHD duyệt (qua SubmissionStatusGatewayInterface).
 * 2. Bản mềm đồ án được giáo vụ xác nhận hợp lệ (final_soft_copy_status = 'verified').
 * 3. Sinh viên nộp đủ tối thiểu 2 cuốn bản in đóng quyển (final_hard_copy_count >= 2).
 */
class ReviewAdministrativeEligibility
{
    private AdministrativeEligibilityRepositoryInterface $repository;
    private DefenseTransactionInterface $transaction;

    public function __construct(
        AdministrativeEligibilityRepositoryInterface $repository,
        DefenseTransactionInterface $transaction,
        private readonly SubmissionStatusGatewayInterface $submissionStatusGateway
    ) {
        $this->repository = $repository;
        $this->transaction = $transaction;
    }

    /**
     * @param int $registrationId ID hồ sơ đăng ký
     * @param int $actorId ID người thực hiện
     * @param array $roles Danh sách vai trò của actor
     * @param string|null $newSoftCopyStatus Trạng thái bản mềm mới (nếu cập nhật)
     * @param int|null $newHardCopyCount Số lượng bản in mới (nếu cập nhật)
     */
    public function execute(
        int $registrationId,
        int $actorId,
        array $roles,
        ?string $newSoftCopyStatus = null,
        ?int $newHardCopyCount = null
    ): Result {
        // 1. Kiểm tra quyền tác tử: Chỉ Giáo vụ (secretary), Admin, hoặc Trưởng khoa (dean)
        $allowedRoles = ['secretary', 'admin', 'dean', 'it_admin'];
        $hasPermission = false;
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), $allowedRoles, true)) {
                $hasPermission = true;
                break;
            }
        }
        if (!$hasPermission) {
            return Result::failure("Quyền hạn không hợp lệ: Chỉ Giáo vụ hoặc Ban chủ nhiệm Khoa mới có thẩm quyền thẩm định hồ sơ bảo vệ.");
        }

        if ($registrationId <= 0) {
            return Result::failure("ID hồ sơ không hợp lệ: {$registrationId}");
        }

        $this->transaction->begin();
        try {
            // 2. Nạp thực thể điều kiện bảo vệ kèm khóa dòng (FOR UPDATE)
            $eligibility = $this->repository->findByRegistrationId($registrationId, true);
            if (!$eligibility) {
                $this->transaction->rollBack();
                return Result::failure("Không tìm thấy thông tin đăng ký với ID {$registrationId}.");
            }

            $wasEligibleBefore = $eligibility->isEligibleForDefense();

            // 3. Kiểm tra điều kiện hoàn thành chuyên môn từ phân hệ Submission
            $isFinalSubmissionApproved = $this->submissionStatusGateway->isFinalSubmissionApproved($registrationId);

            // 4. Áp dụng cập nhật trạng thái bản mềm nếu có yêu cầu
            if ($newSoftCopyStatus !== null) {
                $softStatus = AdministrativeSoftCopyStatus::tryFrom($newSoftCopyStatus);
                if (!$softStatus) {
                    $this->transaction->rollBack();
                    return Result::failure("Trạng thái bản mềm không hợp lệ: '{$newSoftCopyStatus}'");
                }
                $eligibility->updateSoftCopyStatus($softStatus, $isFinalSubmissionApproved);
            }

            // 5. Áp dụng cập nhật số bản cứng nếu có yêu cầu
            if ($newHardCopyCount !== null) {
                if ($newHardCopyCount < 0) {
                    $this->transaction->rollBack();
                    return Result::failure("Số lượng bản in đóng quyển không hợp lệ: {$newHardCopyCount}");
                }
                $eligibility->updateHardCopyCount($newHardCopyCount, $isFinalSubmissionApproved);
            }

            // Lưu thay đổi
            $this->repository->save($eligibility);

            $isEligibleNow = $eligibility->isEligibleForDefense();

            // 6. Gửi thông báo cho sinh viên nếu chuyển trạng thái sang đủ điều kiện
            if (!$wasEligibleBefore && $isEligibleNow) {
                $studentId = $eligibility->getStudentId();
                if ($studentId > 0 && class_exists('NotificationService')) {
                    NotificationService::send(
                        $studentId,
                        'success',
                        'Đủ điều kiện bảo vệ đồ án',
                        'Hồ sơ của bạn đã hoàn tất thẩm định điều kiện bảo vệ và sẵn sàng được xếp lịch Hội đồng.',
                        'student/my-registration.php'
                    );
                }
            }

            $this->transaction->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'soft_copy_status' => $eligibility->getSoftCopyStatus()->value,
                'hard_copy_count' => $eligibility->getHardCopyCount(),
                'is_eligible' => $isEligibleNow,
                'final_soft_copy_status' => $eligibility->getSoftCopyStatus()->value,
                'final_hard_copy_count' => $eligibility->getHardCopyCount(),
                'eligible_for_defense' => $isEligibleNow ? 1 : 0,
            ]);
        } catch (DomainException|InvalidArgumentException $e) {
            $this->transaction->rollBack();
            return Result::failure($e->getMessage());
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Lỗi hệ thống khi thẩm định điều kiện: " . $e->getMessage());
        }
    }
}
