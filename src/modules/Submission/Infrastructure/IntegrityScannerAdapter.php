<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\PlagiarismAssessment;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/** Wraps existing embedding/Winnowing and local HMAC services; errors never pass. */
class IntegrityScannerAdapter implements IntegrityScannerInterface
{
    public function __construct(private ?DatabaseConnection $db = null, private ?object $service = null) {
        $this->db ??= DatabaseConnection::getInstance();
    }
    private function legacy(): object
    {
        if ($this->service) return $this->service;
        return new CodeIntegrityScan(new SqlCodeIntegrityRepository($this->db));
    }
    private function assessment(array $raw): Result
    {
        if (!isset($raw['score'], $raw['status']) || !is_numeric($raw['score']) ||
            !is_finite((float)$raw['score']) || !in_array($raw['status'], ['passed','failed'], true) ||
            ($raw['info'] ?? '') === 'No source code found') {
            return Result::failure('Scanner did not return a verified result.', 'INTEGRITY_FAILED');
        }
        $assessment = new PlagiarismAssessment((float)$raw['score'], null, $raw['report'] ?? $raw['info'] ?? null, $raw['match_with'] ?? null, $raw['matches'] ?? null);
        if ($raw['status'] !== $assessment->getStatus()->getValue()) return Result::failure('Inconsistent scanner result.', 'INTEGRITY_FAILED');
        return Result::success(['assessment'=>$assessment, 'hash'=>$raw['hash'] ?? null, 'vector'=>$raw['vector'] ?? null]);
    }
    public function scanOutline(int $registrationId, string $filePath): Result
    {
        try {
            if (str_contains($filePath, '://') || !is_file($filePath)) throw new \RuntimeException('Expected a readable local upload, not a Drive pointer.');
            $scanner = $this->service ?? new OutlineIntegrityScan(new SqlSubmissionRepository($this->db));
            $raw = $scanner->scanOutline($registrationId, $filePath);
            if (($raw['status'] ?? '') === 'pending') {
                if (!is_string($raw['hash'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $raw['hash'])
                    || ($raw['vector'] ?? null) !== null || array_key_exists('score', $raw)) {
                    return Result::failure('Invalid pending receipt result.', 'INTEGRITY_FAILED');
                }
                return Result::success($raw);
            }
            return $this->assessment($raw);
        } catch (\Throwable $e) { return $this->failure('outline', $e); }
    }
    public function scanCodeSimilarity(int $submissionId, string $filePath, bool $requireSource = true): Result
    {
        try {
            if (!$this->db->inTransaction()) throw new \RuntimeException('Submission transaction required.');
            if (str_contains($filePath, '://') || !is_file($filePath)) throw new \RuntimeException('Source archive unavailable.');
            $validator = new ZipSubmissionValidator();
            $validation = $requireSource ? $validator->validate($filePath) : $validator->validateInternship($filePath);
            if ($validation->isFailure()) return $validation;
            $raw = $this->legacy()->scanCodeSimilarity($submissionId, $filePath);
            if (!$requireSource && ($raw['status'] ?? '') === 'error' && ($raw['info'] ?? '') === 'No source code found') {
                return Result::success([
                    'assessment' => new PlagiarismAssessment(0.0, null, 'No source code found'),
                    'hash' => $raw['hash'] ?? null,
                    'vector' => $raw['vector'] ?? null,
                ]);
            }
            return $this->assessment($raw);
        } catch (\Throwable $e) { return $this->failure('code', $e); }
    }
    public function notarizeSubmission(int $submissionId, string $filePath): Result
    {
        try {
            if (!$this->db->inTransaction()) throw new \RuntimeException('Submission transaction required.');
            if (str_contains($filePath, '://') || !is_file($filePath)) throw new \RuntimeException('Artifact unavailable.');
            require_once dirname(__DIR__, 3) . '/services/CopyrightService.php';
            $service = $this->service ?? new \CopyrightService();
            $signature = $service->notarize($submissionId, $filePath);
            $hash = hash_file('sha256', $filePath);
            if (!is_string($signature) || $signature === '' || !$hash) throw new \RuntimeException('Notarization did not complete.');
            // The ledger owns the complete versioned envelope. The legacy submission
            // projection stores the authenticated 64-hex HMAC, not JSON in varchar(100).
            if (!preg_match('/^[a-f0-9]{64}$/iD', $signature)) {
                $envelope = json_decode($signature, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($envelope) || ($envelope['version'] ?? null) !== 'v1'
                    || ($envelope['algorithm'] ?? null) !== 'HMAC-SHA256'
                    || ($envelope['submission_id'] ?? null) !== $submissionId
                    || ($envelope['file_hash'] ?? null) !== $hash
                    || !is_string($envelope['signature'] ?? null)
                    || !preg_match('/^[a-f0-9]{64}$/iD', $envelope['signature'])) {
                    throw new \RuntimeException('Invalid notarization envelope.');
                }
                $signature = $envelope['signature'];
            }
            return Result::success(['hash'=>$hash, 'signature'=>$signature]);
        } catch (\Throwable $e) { return $this->failure('notarization', $e); }
    }
    private function failure(string $operation, \Throwable $e): Result
    {
        error_log('[Submission integrity ' . $operation . '] ' . $e->getMessage());
        return Result::failure('Integrity operation failed; no clean result recorded.', 'INTEGRITY_FAILED');
    }
}
