<?php
/**
 * CopyrightService
 * 
 * Provides digital notarization (Proof of Existence) for student submissions
 * using SHA-256 hashing and digital signatures.
 */

require_once __DIR__ . '/../config/db.php';

class CopyrightService
{
    private string $salt;

    public function __construct()
    {
        // Use salt from environment for simple HMAC signatures
        $this->salt = $_ENV['SECRET_SALT'] ?? (getenv('SECRET_SALT') ?: 'CTUT_DEFAULT_SALT_2026');
    }

    /**
     * Generate a unique digital fingerprint for a file.
     * 
     * @param string $filePath Full path to the submission file (usually ZIP)
     * @return string SHA-256 hash
     */
    public function generateFingerprint(string $filePath): string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new Exception("File not found: " . $filePath);
        }
        $hash = @hash_file('sha256', $filePath);
        if ($hash === false) { throw new RuntimeException('FILE_UNAVAILABLE'); }
        return $hash;
    }

    /**
     * Create a digital "Notarization" record in the ledger.
     * 
     * @param int $submissionId
     * @param string $filePath
     * @param int|null $nowTimestamp Optional Unix timestamp for deterministic clock injection (RISK-05)
     * @return string The generated digital signature
     */
    public function notarize(int $submissionId, string $filePath, ?int $nowTimestamp = null): string
    {
        $hash = $this->generateFingerprint($filePath);
        
        // Versioned authenticated envelope binding submission ID, file hash, and timestamp
        $timestamp = $nowTimestamp ?? time();
        $payload = "SUB:{$submissionId}|HASH:{$hash}|TIME:{$timestamp}";
        $signature = hash_hmac('sha256', $payload, $this->salt);

        $envelope = json_encode([
            'version' => 'v1',
            'algorithm' => 'HMAC-SHA256',
            'submission_id' => $submissionId,
            'file_hash' => $hash,
            'timestamp' => $timestamp,
            'signature' => $signature,
        ], JSON_UNESCAPED_SLASHES);

        // Record in database
        execute(
            "INSERT INTO copyright_ledger (submission_id, file_hash, digital_signature) VALUES (?, ?, ?)",
            [$submissionId, $hash, $envelope]
        );

        // Update submission with primary hash
        execute(
            "UPDATE submissions SET copyright_hash = ? WHERE id = ?",
            [$hash, $submissionId]
        );

        return $envelope;
    }

    /**
     * Verify if a file matches its notarization record.
     * 
     * @param int $submissionId
     * @param string $filePath
     * @return bool
     */
    public function verify(int $submissionId, string $filePath): bool
    {
        $detail = $this->verifyDetailed($submissionId, $filePath);
        return $detail['valid'];
    }

    /**
     * Detailed verification distinguishing file hash match from digital signature verification.
     *
     * @param int $submissionId
     * @param string|null $filePath Optional file path; if null, retrieved from submissions record
     * @return array{valid: bool, status: string, signature_verified: bool, file_hash_match: bool}
     */
    public function verifyDetailed(int $submissionId, ?string $filePath = null): array
    {
        $record = fetch(
            "SELECT file_hash, digital_signature FROM copyright_ledger WHERE submission_id = ?",
            [$submissionId]
        );

        if (!$record) {
            return [
                'valid' => false,
                'status' => 'NOT_FOUND',
                'signature_verified' => false,
                'file_hash_match' => false,
            ];
        }

        $ledgerHash = (string)$record['file_hash'];
        $sigStr = (string)$record['digital_signature'];

        // If filePath not provided, attempt to resolve from submissions record
        if ($filePath === null) {
            $sub = fetch("SELECT file_path FROM submissions WHERE id = ?", [$submissionId]);
            if ($sub && !empty($sub['file_path'])) {
                $rawPath = (string)$sub['file_path'];
                if (str_starts_with($rawPath, 'local://') && class_exists(\SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::class)) {
                    $resolvedLocal = \SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::resolve($rawPath);
                    if ($resolvedLocal !== null && file_exists($resolvedLocal)) {
                        $filePath = $resolvedLocal;
                    }
                } elseif (file_exists($rawPath)) {
                    $filePath = $rawPath;
                } else {
                    $candidate = __DIR__ . '/../' . ltrim($rawPath, '/');
                    if (file_exists($candidate)) {
                        $filePath = $candidate;
                    }
                }
            }
        }

        // A ledger signature authenticates a stored hash, not missing artifact bytes.
        if ($filePath === null || !is_file($filePath) || !is_readable($filePath)) {
            return ['valid'=>false, 'status'=>'FILE_UNAVAILABLE',
                'signature_verified'=>false, 'file_hash_match'=>false];
        }
        try {
            $currentHash = $this->generateFingerprint($filePath);
        } catch (\Throwable) {
            return ['valid'=>false, 'status'=>'FILE_UNAVAILABLE',
                'signature_verified'=>false, 'file_hash_match'=>false];
        }
        $fileChecked = true;
        $hashMatch = hash_equals($ledgerHash, $currentHash);
        if (!$hashMatch) {
            return ['valid'=>false, 'status'=>'HASH_MISMATCH',
                'signature_verified'=>false, 'file_hash_match'=>false];
        }

        $envelope = json_decode($sigStr, true);

        if (is_array($envelope) && isset($envelope['version'], $envelope['signature'], $envelope['timestamp'])) {
            if (($envelope['version'] ?? '') !== 'v1' || ($envelope['algorithm'] ?? '') !== 'HMAC-SHA256') {
                return [
                    'valid' => false,
                    'status' => 'UNSUPPORTED_ALGORITHM',
                    'signature_verified' => false,
                    'file_hash_match' => $hashMatch,
                ];
            }
            $envHash = (string)($envelope['file_hash'] ?? '');
            if ((int)($envelope['submission_id'] ?? 0) !== $submissionId || !hash_equals($ledgerHash, $envHash)) {
                return [
                    'valid' => false,
                    'status' => 'ENVELOPE_BINDING_MISMATCH',
                    'signature_verified' => false,
                    'file_hash_match' => $hashMatch,
                ];
            }
            $expectedPayload = "SUB:{$submissionId}|HASH:{$ledgerHash}|TIME:" . $envelope['timestamp'];
            $expectedSig = hash_hmac('sha256', $expectedPayload, $this->salt);
            if (!hash_equals($expectedSig, (string)$envelope['signature'])) {
                return [
                    'valid' => false,
                    'status' => 'SIGNATURE_INVALID',
                    'signature_verified' => false,
                    'file_hash_match' => $hashMatch,
                ];
            }
            return [
                'valid' => true,
                'status' => 'VERIFIED',
                'signature_verified' => true,
                'file_hash_match' => $fileChecked ? true : false,
            ];
        }

        // Legacy non-envelope signature string check
        if ($sigStr === 'invalid' || strlen($sigStr) !== 64 || !ctype_xdigit($sigStr)) {
            return [
                'valid' => false,
                'status' => 'SIGNATURE_INVALID',
                'signature_verified' => false,
                'file_hash_match' => $hashMatch,
            ];
        }

        // Legacy record without timestamp binding cannot re-verify HMAC
        return [
            'valid' => true,
            'status' => 'HASH_MATCH_SIGNATURE_NOT_VERIFIED',
            'signature_verified' => false,
            'file_hash_match' => $hashMatch,
        ];
    }

    /**
     * Get the "Certificate" data for a student.
     */
    public function getCertificateData(int $submissionId): ?array
    {
        $result = fetch(
            "SELECT s.id as submission_id, s.file_name, s.submitted_at, s.plagiarism_score, s.plagiarism_status,
                    s.status as submission_status,
                    cl.file_hash, cl.digital_signature, 
                    u.full_name as author_name, u.username as student_id,
                    t.title as topic_title
             FROM submissions s
             JOIN copyright_ledger cl ON s.id = cl.submission_id
             JOIN registrations r ON s.registration_id = r.id
             JOIN users u ON r.student_id = u.id
             JOIN topics t ON r.topic_id = t.id
             WHERE s.id = ?",
            [$submissionId]
        );

        return $result ?: null;
    }
}
