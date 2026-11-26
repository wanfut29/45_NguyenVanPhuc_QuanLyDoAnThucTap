<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use SmartThesis\Modules\Defense\Domain\AdministrativeEligibilityRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\CspSchedulerInterface;
use SmartThesis\Modules\Defense\Domain\DefenseRepositoryInterface;
use SmartThesis\Modules\Defense\Domain\DefenseSchedulingPolicy;
use SmartThesis\Modules\Defense\Domain\DefenseTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * BatchAutoSchedule — Thực thi lập lịch hội đồng tự động hàng loạt qua thuật toán CSP an toàn tương tranh.
 */
class BatchAutoSchedule
{
    private CspSchedulerInterface $scheduler;
    private DefenseRepositoryInterface $defenseRepo;
    private AdministrativeEligibilityRepositoryInterface $eligibilityRepo;
    private DefenseTransactionInterface $transaction;

    public function __construct(
        CspSchedulerInterface $scheduler,
        DefenseRepositoryInterface $defenseRepo,
        AdministrativeEligibilityRepositoryInterface $eligibilityRepo,
        DefenseTransactionInterface $transaction
    ) {
        $this->scheduler = $scheduler;
        $this->defenseRepo = $defenseRepo;
        $this->eligibilityRepo = $eligibilityRepo;
        $this->transaction = $transaction;
    }

    /**
     * @param int $actorId ID người kích hoạt
     * @param array $roles Vai trò của người kích hoạt
     * @param array $config Cấu hình mở rộng (days, rooms, timeSlots, regIds, lecturerIds)
     */
    public function execute(int $actorId, array $roles, array $config = []): Result
    {
        if (!DefenseSchedulingPolicy::isAuthorized($roles)) {
            return Result::failure("Quyền hạn không hợp lệ: Chỉ Giáo vụ hoặc Admin mới có quyền chạy lập lịch tự động.");
        }

        $regIds = is_array($config['reg_ids'] ?? null) ? $config['reg_ids'] : [];
        $lecturerIds = is_array($config['lecturer_ids'] ?? null) ? $config['lecturer_ids'] : [];
        $rooms = is_array($config['rooms'] ?? null) ? $config['rooms'] : [];
        $plannerConfig = $config;
        if (isset($config['config']) && is_array($config['config'])) {
            $plannerConfig = array_merge($config, $config['config']);
            unset($plannerConfig['config']);
        }

        // 1. Chiếm khóa tương tranh toàn cục (Advisory Lock) cho phân hệ lập lịch
        $lockAcquired = $this->transaction->acquireLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK, 15);
        if (!$lockAcquired) {
            return Result::failure("Hệ thống đang bận: Đang có tiến trình lập lịch bảo vệ khác đang diễn ra. Vui lòng thử lại sau giây lát.");
        }

        try {
            // 2. Chạy động cơ CSP dưới khóa để thu nhận lịch tối ưu
            $scheduledItems = $this->scheduler->autoSchedule($regIds, $lecturerIds, $rooms, $plannerConfig);
            if (empty($scheduledItems)) {
                return Result::failure("Không có sinh viên nào 'Đủ điều kiện bảo vệ' để xếp lịch (hoặc không đủ giảng viên hợp lệ).");
            }

            return (new PersistScheduledDefenses($this->defenseRepo, $this->eligibilityRepo, $this->transaction))
                ->execute($scheduledItems, $roles);
        } catch (\Throwable $e) {
            if ($this->transaction->inTransaction()) {
                $this->transaction->rollBack();
            }
            return Result::failure("Lỗi lập lịch tự động: " . $e->getMessage());
        } finally {
            $this->transaction->releaseLock(DefenseTransactionInterface::DEFENSE_SCHEDULE_LOCK);
        }
    }
}
