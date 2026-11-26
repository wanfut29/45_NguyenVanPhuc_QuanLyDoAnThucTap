<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Application;

use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReport;
use SmartThesis\Modules\Submission\Domain\WeeklyReportRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\Result;

final class InitializeWeeklyReports
{
    public function __construct(
        private WeeklyReportRepositoryInterface $reports,
        private SubmissionTransactionInterface $tx,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {}

    public function execute(int $registrationId, int $actorId, bool $isAdmin = false): Result
    {
        try {
            $this->tx->beginTransaction();
            $this->tx->lockRegistration($registrationId);
            $reg = $this->registrationGateway->getRegistrationById($registrationId);
            if ($actorId <= 0 || !$reg || !$reg->isApproved() || (!$isAdmin && $reg->getLecturerId() !== $actorId)) {
                throw new \DomainException('Không có quyền khởi tạo báo cáo tuần.');
            }
            $created = 0;
            for ($week=1; $week<=15; $week++) {
                if (!$this->reports->findByRegistrationAndWeek($registrationId, $week)) {
                    $this->reports->save(WeeklyReport::create($registrationId, $week, '', ''));
                    $created++;
                }
            }
            $this->tx->commit();
            return Result::success(['created'=>$created]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure($e->getMessage());
        }
    }
}
