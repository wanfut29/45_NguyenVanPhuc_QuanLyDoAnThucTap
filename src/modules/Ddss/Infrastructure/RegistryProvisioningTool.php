<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Infrastructure;

use PDO;
use SmartThesis\Modules\Ddss\Domain\DdssException;
use SmartThesis\Modules\Ddss\Domain\Input;
use SmartThesis\Modules\Ddss\Domain\VersionedAcademicPolicy;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;

/**
 * Operational provisioning, RFC 8785 canonicalization, ECDSA P-256 signing, and
 * compliance validation helper for DDSS scope registries.
 *
 * Never stores secrets in source control and never bypasses JsonScopeProvider runtime gates.
 */
final class RegistryProvisioningTool
{
    private Rfc8785Canonicalizer $canonicalizer;

    public function __construct(?Rfc8785Canonicalizer $canonicalizer = null)
    {
        $this->canonicalizer = $canonicalizer ?? new Rfc8785Canonicalizer();
    }

    /**
     * Validate filesystem safety, permissions, signature, canonical formatting,
     * production environment readiness, and per-grant VersionedAcademicPolicy states.
     */
    public function validate(string $registryPath, string $webRoot, ?\DateTimeImmutable $asOf = null): array
    {
        $now = $asOf ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $runtimeBlockers = [];
        $prodBlockers = [];
        $grantReports = [];
        $grantsChecked = 0;

        if (is_link($registryPath)) {
            $runtimeBlockers[] = 'REGISTRY_SYMLINK_FORBIDDEN';
        }
        $realPath = realpath($registryPath);
        $realWeb = realpath($webRoot);
        if (!$realPath || !is_file($realPath) || !is_readable($realPath)) {
            return [
                'runtime_valid' => false,
                'production_ready' => false,
                'runtime_blockers' => ['REGISTRY_UNREADABLE_OR_MISSING'],
                'production_blockers' => ['REGISTRY_UNREADABLE_OR_MISSING'],
                'grants_checked' => 0,
                'grant_reports' => [],
            ];
        }
        if (!$realWeb || $realPath === $realWeb || str_starts_with($realPath, $realWeb . DIRECTORY_SEPARATOR)) {
            $runtimeBlockers[] = 'REGISTRY_INSIDE_WEBROOT_FORBIDDEN';
        }

        $perms = fileperms($realPath) & 0777;
        if (($perms & 0111) !== 0 || ($perms & 0007) !== 0 || ($perms & 0020) !== 0) {
            $runtimeBlockers[] = sprintf('REGISTRY_INSECURE_PERMISSIONS_%04o', $perms);
        }
        if (($perms & 0040) !== 0 && getenv('DDSS_REGISTRY_ALLOW_GROUP_READ') !== '1') {
            $runtimeBlockers[] = 'REGISTRY_GROUP_READ_WITHOUT_ALLOW_FLAG';
        }
        if (filesize($realPath) > 1048576) {
            $runtimeBlockers[] = 'REGISTRY_EXCEEDS_1MIB';
        }

        $content = (string)file_get_contents($realPath);
        try {
            $assoc = json_decode($content, true, 32, JSON_THROW_ON_ERROR);
            $obj = json_decode($content, false, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [
                'runtime_valid' => false,
                'production_ready' => false,
                'runtime_blockers' => [...$runtimeBlockers, 'REGISTRY_MALFORMED_JSON'],
                'production_blockers' => [...$runtimeBlockers, 'REGISTRY_MALFORMED_JSON'],
                'grants_checked' => 0,
                'grant_reports' => [],
            ];
        }

        if (!$obj instanceof \stdClass || !is_array($assoc) || ($assoc['version'] ?? null) !== 1 || !is_array($assoc['grants'] ?? null) || !array_is_list($assoc['grants']) || count($assoc['grants']) > 5000) {
            $runtimeBlockers[] = 'REGISTRY_SCHEMA_INVALID';
        }

        try {
            $canonical = $obj instanceof \stdClass ? $this->canonicalizer->canonicalize((array)$obj) : '';
            if ($canonical !== $content) {
                $prodBlockers[] = 'NOT_RFC8785_CANONICAL';
            }
        } catch (\Throwable) {
            $prodBlockers[] = 'RFC8785_CANONICALIZATION_FAILED';
        }

        $issuedAt = $assoc['issued_at'] ?? null;
        $expiresAt = $assoc['expires_at'] ?? null;
        $issuedTs = is_string($issuedAt) ? strtotime($issuedAt) : false;
        $expiresTs = is_string($expiresAt) ? strtotime($expiresAt) : false;
        if (!$issuedTs || !$expiresTs || $issuedTs > $now->getTimestamp() || $expiresTs <= $now->getTimestamp() || $expiresTs <= $issuedTs) {
            $prodBlockers[] = 'REGISTRY_TIMESTAMPS_MISSING_OR_EXPIRED';
        }

        $sigPath = $realPath . '.sig';
        if (!is_file($sigPath)) {
            if (getenv('DDSS_REGISTRY_SIGNATURE_REQUIRED') === '1' || getenv('APP_ENV') === 'production') {
                $runtimeBlockers[] = 'MISSING_SIGNATURE_FILE';
            }
            $prodBlockers[] = 'MISSING_SIGNATURE_FILE';
        } else {
            if (is_link($sigPath)) {
                $runtimeBlockers[] = 'SIGNATURE_SYMLINK_FORBIDDEN';
            }
            $sigPerms = fileperms($sigPath) & 0777;
            if (($sigPerms & 0111) !== 0 || ($sigPerms & 0007) !== 0 || ($sigPerms & 0020) !== 0) {
                $runtimeBlockers[] = sprintf('SIGNATURE_INSECURE_PERMISSIONS_%04o', $sigPerms);
            }
            $pubKeyInfo = $this->verifyDetachedSignature($content, $sigPath);
            if (!$pubKeyInfo['verified']) {
                $runtimeBlockers[] = $pubKeyInfo['reason'];
                $prodBlockers[] = $pubKeyInfo['reason'];
            } else {
                foreach ($pubKeyInfo['production_blockers'] as $pb) {
                    $prodBlockers[] = $pb;
                }
            }
        }

        foreach ($assoc['grants'] ?? [] as $idx => $g) {
            $grantsChecked++;
            $dataClass = (string)($g['data_class'] ?? 'UNKNOWN');
            if ($dataClass !== 'VERIFIED_INSTITUTIONAL') {
                $prodBlockers[] = "GRANT_{$idx}_NON_INSTITUTIONAL_{$dataClass}";
            }
            $opStatus = 'NO_ACADEMIC_POLICY';
            $simStatus = 'NO_ACADEMIC_POLICY';
            if (isset($g['policy']['academic_policy']) && is_array($g['policy']['academic_policy'])) {
                try {
                    $vap = new VersionedAcademicPolicy($g['policy']['academic_policy']);
                    $opStatus = $vap->admission('OPERATIONAL_ADVISORY', $now)['reason'];
                    $simStatus = $vap->admission('SIMULATION', $now)['reason'];
                    if ($opStatus !== 'READY') {
                        $prodBlockers[] = "GRANT_{$idx}_POLICY_{$opStatus}";
                    }
                } catch (DdssException $e) {
                    $opStatus = $e->errorCode;
                    $simStatus = $e->errorCode;
                    $runtimeBlockers[] = "GRANT_{$idx}_{$e->errorCode}";
                    $prodBlockers[] = "GRANT_{$idx}_{$e->errorCode}";
                }
            } else {
                $prodBlockers[] = "GRANT_{$idx}_MISSING_VERSIONED_POLICY";
            }

            $grantReports[] = [
                'index' => $idx,
                'actor_id' => $g['actor_id'] ?? null,
                'faculty_id' => $g['faculty_id'] ?? null,
                'round_id' => $g['round_id'] ?? null,
                'data_class' => $dataClass,
                'registration_count' => count($g['registration_ids'] ?? []),
                'topic_count' => count($g['topic_ids'] ?? []),
                'lecturer_count' => count($g['lecturer_ids'] ?? []),
                'operational_policy_admission' => $opStatus,
                'simulation_policy_admission' => $simStatus,
            ];
        }

        if (getenv('APP_ENV') === 'production') {
            foreach ($prodBlockers as $pb) {
                $runtimeBlockers[] = $pb;
            }
        }

        $runtimeBlockers = array_values(array_unique($runtimeBlockers));
        $prodBlockers = array_values(array_unique([...$runtimeBlockers, ...$prodBlockers]));

        return [
            'runtime_valid' => $runtimeBlockers === [],
            'production_ready' => $prodBlockers === [],
            'runtime_blockers' => $runtimeBlockers,
            'production_blockers' => $prodBlockers,
            'grants_checked' => $grantsChecked,
            'grant_reports' => $grantReports,
            'app_env' => getenv('APP_ENV') ?: 'unset',
        ];
    }

    /**
     * Construct/update a canonical scope registry payload directly from read-only MySQL tables,
     * preserving any existing policy definitions on matching (actor_id, faculty_id, round_id).
     */
    public function buildFromDatabase(
        PDO $db,
        int $facultyId,
        int $roundId,
        array $actorIds,
        string $sourceRef,
        string $dataClass = 'VERIFIED_SYNTHETIC',
        ?array $existingRegistry = null,
        ?string $label = null
    ): array {
        Input::id($facultyId);
        Input::id($roundId);
        $actors = Input::ids($actorIds);
        if (!$actors) {
            throw new DdssException('INVALID_INPUT');
        }
        Input::reference($sourceRef);
        if (!in_array($dataClass, ['VERIFIED_SYNTHETIC', 'VERIFIED_INSTITUTIONAL'], true)) {
            throw new DdssException('INVALID_INPUT');
        }
        if ($db->inTransaction()) {
            throw new DdssException('DATABASE_UNAVAILABLE');
        }

        try {
            if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
                $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            }
            $db->beginTransaction();

            $rStmt = $db->prepare('SELECT id, semester, academic_year FROM registration_rounds WHERE id = ? LIMIT 1');
            $rStmt->execute([$roundId]);
            $round = $rStmt->fetch(PDO::FETCH_ASSOC);
            if (!$round) {
                throw new DdssException('DATA_UNAVAILABLE');
            }

            $regStmt = $db->prepare('SELECT r.id FROM registrations r JOIN topics t ON t.id = r.topic_id JOIN users s ON s.id = r.student_id WHERE r.round_id = ? AND t.deleted_at IS NULL AND t.is_deleted = 0 AND s.deleted_at IS NULL AND s.is_deleted = 0 ORDER BY r.id LIMIT 5001');
            $regStmt->execute([$roundId]);
            $regIds = array_map('intval', $regStmt->fetchAll(PDO::FETCH_COLUMN));
            if (count($regIds) > 5000) {
                throw new DdssException('SNAPSHOT_TOO_LARGE');
            }

            $topStmt = $db->prepare('SELECT DISTINCT t.id FROM topics t JOIN topic_offerings o ON o.topic_id = t.id WHERE o.round_id = ? AND t.deleted_at IS NULL AND t.is_deleted = 0 ORDER BY t.id LIMIT 5001');
            $topStmt->execute([$roundId]);
            $topicIds = array_map('intval', $topStmt->fetchAll(PDO::FETCH_COLUMN));
            if (count($topicIds) > 5000) {
                throw new DdssException('SNAPSHOT_TOO_LARGE');
            }

            $lecStmt = $db->query("SELECT id FROM users WHERE role = 'lecturer' AND deleted_at IS NULL AND is_deleted = 0 ORDER BY id LIMIT 5001");
            $lecIds = $lecStmt ? array_map('intval', $lecStmt->fetchAll(PDO::FETCH_COLUMN)) : [];
            if (count($lecIds) > 5000) {
                throw new DdssException('SNAPSHOT_TOO_LARGE');
            }

            $db->commit();
        } catch (DdssException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        } catch (\Throwable) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw new DdssException('DATABASE_UNAVAILABLE');
        }

        $grants = is_array($existingRegistry['grants'] ?? null) ? $existingRegistry['grants'] : [];
        $indexMap = [];
        foreach ($grants as $i => $g) {
            if (isset($g['actor_id'], $g['faculty_id'], $g['round_id'])) {
                $indexMap[$g['actor_id'] . ':' . $g['faculty_id'] . ':' . $g['round_id']] = $i;
            }
        }

        $defaultLabel = $label ?? sprintf(
            'Khoa %d · Đợt %d (%s %s)',
            $facultyId,
            $roundId,
            (string)($round['semester'] ?? ''),
            (string)($round['academic_year'] ?? '')
        );

        foreach ($actors as $actorId) {
            $k = "{$actorId}:{$facultyId}:{$roundId}";
            $newGrant = [
                'actor_id' => $actorId,
                'faculty_id' => $facultyId,
                'round_id' => $roundId,
                'registration_ids' => $regIds,
                'topic_ids' => $topicIds,
                'lecturer_ids' => $lecIds,
                'source_ref' => $sourceRef,
                'data_class' => $dataClass,
                'label' => trim($defaultLabel),
            ];
            if (isset($indexMap[$k])) {
                $existing = $grants[$indexMap[$k]];
                if (isset($existing['policy'])) {
                    $newGrant['policy'] = $existing['policy'];
                }
                if (is_string($existing['label'] ?? null) && trim($existing['label']) !== '') {
                    $newGrant['label'] = $existing['label'];
                }
                $grants[$indexMap[$k]] = $newGrant;
            } else {
                $grants[] = $newGrant;
            }
        }

        $out = $existingRegistry ?? [];
        $out['version'] = 1;
        $out['grants'] = array_values($grants);
        return $out;
    }

    /**
     * Atomically write a canonical RFC 8785 JSON registry outside the webroot.
     */
    public function writeCanonical(string $outPath, string $webRoot, array|\stdClass $registry, bool $allowGroupRead = false): string
    {
        $this->assertSafeOutputPath($outPath, $webRoot);
        $data = $registry instanceof \stdClass ? (array)$registry : $registry;
        $canonical = $this->canonicalizer->canonicalize($data);
        $dir = dirname($outPath);
        if (!is_dir($dir)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $tmp = tempnam($dir, 'ddss-reg-');
        if ($tmp === false) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        if (file_put_contents($tmp, $canonical) === false) {
            @unlink($tmp);
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        chmod($tmp, $allowGroupRead ? 0640 : 0600);
        if (!rename($tmp, $outPath)) {
            @unlink($tmp);
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        return $canonical;
    }

    /**
     * Canonicalize (RFC 8785), stamp validity window, and detach-sign with ECDSA P-256 + SHA-256.
     */
    public function signCanonical(
        string $registryPath,
        string $privateKeyPath,
        string $webRoot,
        int $validDays = 30,
        bool $allowGroupRead = false,
        ?\DateTimeImmutable $now = null
    ): array {
        if ($validDays < 1 || $validDays > 3650) {
            throw new DdssException('INVALID_INPUT');
        }
        $this->assertSafeOutputPath($registryPath, $webRoot);
        if (is_link($privateKeyPath) || !is_file($privateKeyPath) || !is_readable($privateKeyPath)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $privPem = (string)file_get_contents($privateKeyPath);
        $privKey = openssl_pkey_get_private($privPem);
        if (!$privKey) {
            throw new DdssException('INVALID_INPUT');
        }
        $details = openssl_pkey_get_details($privKey);
        if (($details['type'] ?? null) !== OPENSSL_KEYTYPE_EC || ($details['ec']['curve_name'] ?? null) !== 'prime256v1') {
            throw new DdssException('INVALID_INPUT');
        }

        $raw = (string)file_get_contents($registryPath);
        $obj = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
        if (!$obj instanceof \stdClass) {
            throw new DdssException('INVALID_INPUT');
        }
        $ts = ($now ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->getTimestamp();
        $obj->issued_at = gmdate('c', $ts);
        $obj->expires_at = gmdate('c', $ts + $validDays * 86400);

        $canonical = $this->writeCanonical($registryPath, $webRoot, $obj, $allowGroupRead);
        if (!openssl_sign($canonical, $sigRaw, $privKey, OPENSSL_ALGO_SHA256)) {
            throw new DdssException('REGISTRY_SIGNATURE_INVALID');
        }

        $sigPath = $registryPath . '.sig';
        $this->assertSafeOutputPath($sigPath, $webRoot);
        $sigDir = dirname($sigPath);
        $sigTmp = tempnam($sigDir, 'ddss-sig-');
        if ($sigTmp === false || file_put_contents($sigTmp, base64_encode($sigRaw)) === false) {
            if ($sigTmp !== false) {
                @unlink($sigTmp);
            }
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        chmod($sigTmp, $allowGroupRead ? 0640 : 0600);
        if (!rename($sigTmp, $sigPath)) {
            @unlink($sigTmp);
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }

        $pubPem = (string)($details['key'] ?? '');
        $pubKey = openssl_pkey_get_public($pubPem);
        $verified = $pubKey !== false && openssl_verify($canonical, $sigRaw, $pubKey, OPENSSL_ALGO_SHA256) === 1;
        if (!$verified) {
            throw new DdssException('REGISTRY_SIGNATURE_INVALID');
        }

        return [
            'signed' => true,
            'verified' => true,
            'registry_path' => realpath($registryPath) ?: $registryPath,
            'signature_path' => realpath($sigPath) ?: $sigPath,
            'issued_at' => $obj->issued_at,
            'expires_at' => $obj->expires_at,
            'public_key_sha256' => hash('sha256', $pubPem),
        ];
    }

    private function verifyDetachedSignature(string $content, string $sigPath): array
    {
        $prodBlockers = [];
        $sigRaw = @file_get_contents($sigPath);
        if (!is_string($sigRaw) || trim($sigRaw) === '' || strlen($sigRaw) > 4096) {
            return ['verified' => false, 'reason' => 'REGISTRY_SIGNATURE_INVALID', 'production_blockers' => ['REGISTRY_SIGNATURE_INVALID']];
        }
        $pubKeyPath = getenv('DDSS_REGISTRY_PUBLIC_KEY_PATH');
        $pubKeyStr = null;
        if (is_string($pubKeyPath) && $pubKeyPath !== '' && is_file($pubKeyPath) && !is_link($pubKeyPath)) {
            $pubKeyStr = (string)file_get_contents($pubKeyPath);
        } elseif (is_string(getenv('DDSS_REGISTRY_PUBLIC_KEY')) && getenv('DDSS_REGISTRY_PUBLIC_KEY') !== '') {
            $pubKeyStr = (string)getenv('DDSS_REGISTRY_PUBLIC_KEY');
        }
        if (!is_string($pubKeyStr) || trim($pubKeyStr) === '') {
            return ['verified' => false, 'reason' => 'MISSING_PUBLIC_KEY', 'production_blockers' => ['MISSING_PUBLIC_KEY']];
        }
        $pubKey = openssl_pkey_get_public($pubKeyStr);
        if (!$pubKey) {
            return ['verified' => false, 'reason' => 'INVALID_PUBLIC_KEY', 'production_blockers' => ['INVALID_PUBLIC_KEY']];
        }
        $decoded = base64_decode(trim($sigRaw), true);
        $sigBytes = ($decoded !== false && strlen($decoded) > 0) ? $decoded : $sigRaw;
        if (openssl_verify($content, $sigBytes, $pubKey, OPENSSL_ALGO_SHA256) !== 1) {
            return ['verified' => false, 'reason' => 'REGISTRY_SIGNATURE_INVALID', 'production_blockers' => ['REGISTRY_SIGNATURE_INVALID']];
        }

        $details = openssl_pkey_get_details($pubKey);
        if (($details['type'] ?? null) !== OPENSSL_KEYTYPE_EC || ($details['ec']['curve_name'] ?? null) !== 'prime256v1') {
            $prodBlockers[] = 'PUBLIC_KEY_NOT_ECDSA_P256';
        }
        if (getenv('DDSS_REGISTRY_KEY_CLASS') !== 'INSTITUTIONAL') {
            $prodBlockers[] = 'ENV_DDSS_REGISTRY_KEY_CLASS_NOT_INSTITUTIONAL';
        }
        if (getenv('DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED') !== '1') {
            $prodBlockers[] = 'ENV_DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED_UNSET';
        }
        if (getenv('DDSS_REGISTRY_KEY_REVOKED') !== '0') {
            $prodBlockers[] = 'ENV_DDSS_REGISTRY_KEY_REVOKED_INVALID';
        }
        $expectedSha = (string)getenv('DDSS_REGISTRY_KEY_SHA256');
        if ($expectedSha === '' || !hash_equals($expectedSha, hash('sha256', (string)($details['key'] ?? '')))) {
            $prodBlockers[] = 'ENV_DDSS_REGISTRY_KEY_SHA256_MISMATCH';
        }
        $from = strtotime((string)getenv('DDSS_REGISTRY_KEY_NOT_BEFORE'));
        $to = strtotime((string)getenv('DDSS_REGISTRY_KEY_NOT_AFTER'));
        if (!$from || !$to || time() < $from || time() >= $to) {
            $prodBlockers[] = 'ENV_DDSS_REGISTRY_KEY_WINDOW_INVALID';
        }

        return ['verified' => true, 'reason' => 'OK', 'production_blockers' => $prodBlockers];
    }

    private function assertSafeOutputPath(string $targetPath, string $webRoot): void
    {
        if (is_link($targetPath)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $realWeb = realpath($webRoot);
        $parentReal = realpath(dirname($targetPath));
        if (!$realWeb || !$parentReal) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $resolvedTarget = $parentReal . DIRECTORY_SEPARATOR . basename($targetPath);
        if ($resolvedTarget === $realWeb || str_starts_with($resolvedTarget, $realWeb . DIRECTORY_SEPARATOR)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
    }
}
