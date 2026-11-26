<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/** Runs an evidence-only code similarity scan inside the required transaction. */
final class RunCodeIntegrityScan
{
    public function __construct(
        private IntegrityScannerInterface $scanner,
        private SubmissionTransactionInterface $transaction
    ) {}

    public function execute(int $submissionId, string $filePath): Result
    {
        if ($submissionId <= 0 || trim($filePath) === '') {
            return Result::failure('Submission và đường dẫn tệp phải hợp lệ.', 'INVALID_INPUT');
        }
        try {
            if (!$this->transaction->beginTransaction()) {
                return Result::failure('Không thể bắt đầu giao dịch quét liêm chính.', 'TRANSACTION_FAILED');
            }
            $result = $this->scanner->scanCodeSimilarity($submissionId, $filePath);
            if ($result->isFailure()) {
                $this->transaction->rollBack();
                return $result;
            }
            if (!$this->transaction->commit()) {
                $this->transaction->rollBack();
                return Result::failure('Không thể hoàn tất giao dịch quét liêm chính.', 'TRANSACTION_FAILED');
            }
            return $result;
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            error_log('[Submission code integrity] ' . $e->getMessage());
            return Result::failure('Integrity operation failed; no clean result recorded.', 'INTEGRITY_FAILED');
        }
    }
}
