<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Infrastructure;
use PDO;
use DomainException;
use SmartThesis\Modules\Profile\Domain\CredentialLifecyclePolicy;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
/** Frozen academic completion credentials; personal profiles and AI are never sources. */
final class SqlAcademicCredentialRepository
{
    public function __construct(
        private readonly PDO $db,
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly ?CredentialSignatureVerifierInterface $verifier = null
    ) {}
    private function one(string $sql,array $args): array
    {
        $s=$this->db->prepare($sql);$s->execute($args);$r=$s->fetch(PDO::FETCH_ASSOC);
        if (!$r) throw new DomainException('CREDENTIAL_ACCESS_DENIED');return $r;
    }
    private function write(string $sql,array $args): void {$s=$this->db->prepare($sql);$s->execute($args);}
    private function actor(int $id): array {return $this->one("SELECT id,role FROM users WHERE id=? AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0",[$id]);}
    private function readActor(int $id): array {return $this->one("SELECT id,role FROM users WHERE id=? AND is_active=1 AND account_status IN ('active','graduated') AND deleted_at IS NULL AND is_deleted=0",[$id]);}
    private function fact(int $registrationId): array
    {
        return $this->one('SELECT r.*,t.type,t.title AS topic_title,g.final_score FROM registrations r JOIN topics t ON t.id=r.topic_id LEFT JOIN grades g ON g.registration_id=r.id WHERE r.id=? FOR UPDATE',[$registrationId]);
    }
    private function eligible(array $fact): bool
    {
        if (!CredentialLifecyclePolicy::eligible($fact)) return false;
        $s=$this->db->prepare("SELECT COUNT(*) FROM grade_appeals WHERE registration_id=? AND status='pending'");$s->execute([$fact['id']]);
        if ((int)$s->fetchColumn()>0) return false;
        $s=$this->db->prepare('SELECT status,grading_status,is_locked FROM enterprise_internships WHERE registration_id=?');$s->execute([$fact['id']]);$i=$s->fetch(PDO::FETCH_ASSOC);
        return !$i || ($i['status']==='completed' && $i['grading_status']==='finalized' && (bool)$i['is_locked']);
    }
    public function getRevocation(int $credentialId): ?array
    {
        if ($credentialId <= 0) {
            return null;
        }
        $s = $this->db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $s->execute(['cred_revoked_' . $credentialId]);
        $val = $s->fetchColumn();
        if (!is_string($val) || $val === '') {
            return null;
        }
        $decoded = json_decode($val, true);
        return (is_array($decoded) && !empty($decoded['revoked_at'])) ? $decoded : null;
    }

    public function change(int $actorId,int $registrationId,string $action,?CredentialSignerInterface $signer=null): array
    {
        if ($this->db->inTransaction()) throw new DomainException('TRANSACTION_ALREADY_ACTIVE');
        $this->db->beginTransaction();
        try {
            $actor=$this->actor($actorId);
            if (!CredentialLifecyclePolicy::mayManage($actor['role'])) throw new DomainException('ACADEMIC_CREDENTIAL_AUTHORITY_REQUIRED');
            $fact=$this->fact($registrationId);
            if (!in_array($fact['type'] ?? '', ['thesis', 'internship'], true) || !empty($fact['section_id'])) {
                throw new DomainException('COURSE_PROJECT_VC_FORBIDDEN');
            }
            $s=$this->db->prepare('SELECT * FROM academic_credentials WHERE registration_id=? ORDER BY version DESC LIMIT 1 FOR UPDATE');$s->execute([$registrationId]);$c=$s->fetch(PDO::FETCH_ASSOC);
            if ($c && $this->getRevocation((int)$c['id']) !== null && $action !== 'reissue') {
                throw new DomainException('CREDENTIAL_REVOKED');
            }
            if ($action === 'reissue') {
                if (!CredentialLifecyclePolicy::mayRevoke($actor['role'])) throw new DomainException('CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED');
                if (!$c || $this->getRevocation((int)$c['id']) === null) throw new DomainException('INVALID_CREDENTIAL_TRANSITION');
                if (!$this->eligible($fact)) throw new DomainException('FINALIZED_ACADEMIC_COMPLETION_REQUIRED');
                $nextVersion = ((int)$c['version']) + 1;
                $this->write("INSERT INTO academic_credentials (registration_id,version,status) VALUES (?,?,'BUILDING')", [$registrationId, $nextVersion]);
                $newId = (int)$this->db->lastInsertId();
                $this->write("INSERT INTO audit_logs (user_id,action,entity_type,entity_id,new_value,ip_address) VALUES (?, 'CREDENTIAL_REISSUE', 'academic_credentials', ?, ?, ?)", [$actorId, $newId, json_encode(['status' => 'BUILDING', 'version' => $nextVersion, 'supersedes_credential_id' => (int)$c['id']]), $_SERVER['REMOTE_ADDR'] ?? 'LOCAL_OR_SERVER']);
                $result = $this->one('SELECT * FROM academic_credentials WHERE id=?', [$newId]);
                $this->db->commit();
                return $result;
            }
            if (!$c) {
                if (!in_array($action,['initialize','build'],true)) throw new DomainException('BUILD_CREDENTIAL_FIRST');
                $this->write("INSERT INTO academic_credentials (registration_id,status) VALUES (?,'NOT_ELIGIBLE')",[$registrationId]);
                $c=['id'=>(int)$this->db->lastInsertId(),'version'=>1,'status'=>'NOT_ELIGIBLE'];
            }
            if ($action==='initialize') { $result=$this->one('SELECT * FROM academic_credentials WHERE id=?',[(int)$c['id']]); $this->db->commit(); return $result; }
            $next=CredentialLifecyclePolicy::transition($c['status'],$action);
            if ($action==='build' && !in_array($fact['status'],['approved','in_progress','completed'],true)) throw new DomainException('NOT_ELIGIBLE');
            if ($action!=='build' && !$this->eligible($fact)) throw new DomainException('FINALIZED_ACADEMIC_COMPLETION_REQUIRED');
            $id=(int)$c['id'];
            if ($action==='confirm') $this->write('UPDATE academic_credentials SET confirmed_by=?,confirmed_at=CURRENT_TIMESTAMP WHERE id=?',[$actorId,$id]);
            if ($action==='issue') {
                if (!$signer instanceof CredentialSignatureVerifierInterface) throw new DomainException('CREDENTIAL_SIGNER_UNAVAILABLE');
                $snapshot=['schema'=>'smart-thesis-academic-credential/v1','purpose'=>'ACADEMIC_COMPLETION','version'=>(int)$c['version'],
                    'registration_ref'=>(int)$fact['id'],'track'=>strtoupper($fact['type']),'completion_status'=>'COMPLETED',
                    'grading_status'=>'finalized','topic_title'=>$fact['topic_title'],'final_score'=>number_format((float)$fact['final_score'],2,'.','')];
                $canonical=$this->canonicalizer->canonicalize($snapshot);$signature=$signer->sign("smart-thesis-academic-snapshot/v1\n".$canonical);
                if (!$signer->verifySignature("smart-thesis-academic-snapshot/v1\n".$canonical,$signature,$signer->getAlgorithm(),$signer->getVerificationKeyId())) throw new DomainException('SIGNATURE_SELF_CHECK_FAILED');
                $envelope=['algorithm'=>$signer->getAlgorithm(),'key_id'=>$signer->getVerificationKeyId(),'signature'=>$signature];
                $this->write('UPDATE academic_credentials SET issued_by=?,issued_at=CURRENT_TIMESTAMP,verification_id=?,snapshot=?,snapshot_hash=?,signature=? WHERE id=?',[$actorId,bin2hex(random_bytes(32)),$canonical,hash('sha256',$canonical),json_encode($envelope,JSON_THROW_ON_ERROR),$id]);
            }
            if ($action==='activate') $this->write('UPDATE academic_credentials SET activated_by=?,activated_at=CURRENT_TIMESTAMP WHERE id=?',[$actorId,$id]);
            $this->write('UPDATE academic_credentials SET status=? WHERE id=?',[$next,$id]);
            $this->write("INSERT INTO audit_logs (user_id,action,entity_type,entity_id,new_value,ip_address) VALUES (?,?, 'academic_credentials',?,?,?)",[$actorId,'CREDENTIAL_'.strtoupper($action),$id,json_encode(['status'=>$next]),'LOCAL_OR_SERVER']);
            $result=$this->one('SELECT * FROM academic_credentials WHERE id=?',[$id]);$this->db->commit();return $result;
        } catch (\Throwable $e) {$this->db->rollBack();throw $e;}
    }

    public function revoke(int $actorId, int $registrationId, string $reason): array
    {
        if ($this->db->inTransaction()) throw new DomainException('TRANSACTION_ALREADY_ACTIVE');
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('REVOCATION_REASON_REQUIRED');
        }
        $this->db->beginTransaction();
        try {
            $actor = $this->actor($actorId);
            if (!CredentialLifecyclePolicy::mayRevoke($actor['role'])) {
                throw new DomainException('CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED');
            }
            $s = $this->db->prepare('SELECT * FROM academic_credentials WHERE registration_id=? ORDER BY version DESC LIMIT 1 FOR UPDATE');
            $s->execute([$registrationId]);
            $c = $s->fetch(PDO::FETCH_ASSOC);
            if (!$c) {
                throw new DomainException('CREDENTIAL_ACCESS_DENIED');
            }
            if (!in_array($c['status'], ['ISSUED', 'ACTIVE'], true)) {
                throw new DomainException('INVALID_CREDENTIAL_TRANSITION');
            }
            $id = (int)$c['id'];
            if ($this->getRevocation($id) !== null) {
                throw new DomainException('CREDENTIAL_ALREADY_REVOKED');
            }
            $payload = [
                'credential_id'   => $id,
                'registration_id' => $registrationId,
                'version'         => (int)$c['version'],
                'prior_status'    => $c['status'],
                'revoked_by'      => $actorId,
                'revoked_by_role' => $actor['role'],
                'revoked_at'      => gmdate('Y-m-d H:i:s'),
                'reason'          => mb_substr($cleanReason, 0, 500, 'UTF-8'),
            ];
            $settingKey = 'cred_revoked_' . $id;
            $settingVal = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $existsStmt = $this->db->prepare('SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1');
            $existsStmt->execute([$settingKey]);
            if ($existsStmt->fetchColumn()) {
                $this->write('UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?', [$settingVal, $actorId, $settingKey]);
            } else {
                $this->write('INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)', [$settingKey, $settingVal, $actorId]);
            }
            $this->write(
                "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address) VALUES (?, 'CREDENTIAL_REVOKED', 'academic_credentials', ?, ?, ?, ?)",
                [
                    $actorId,
                    $id,
                    json_encode(['status' => $c['status'], 'version' => (int)$c['version']]),
                    json_encode(['status' => 'REVOKED', 'reason' => $payload['reason'], 'revoked_at' => $payload['revoked_at']], JSON_UNESCAPED_UNICODE),
                    $_SERVER['REMOTE_ADDR'] ?? 'LOCAL_OR_SERVER',
                ]
            );
            $this->db->commit();
            $c['raw_status'] = $c['status'];
            $c['status'] = 'REVOKED';
            $c['revoked'] = true;
            $c['revocation'] = $payload;
            return $c;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Inspects cryptographic snapshot digest, Ed25519 signature, and live Academic Core alignment (never PII personal edits). */
    public function inspectIntegrity(int $credentialId): array
    {
        if ($credentialId <= 0) {
            return ['checked' => false, 'tampered' => false, 'reasons' => [], 'drifts' => [], 'frozen_snapshot' => null, 'live_fact' => null];
        }
        $s = $this->db->prepare("SELECT id, registration_id, version, status, snapshot, snapshot_hash, signature FROM academic_credentials WHERE id = ? LIMIT 1");
        $s->execute([$credentialId]);
        $c = $s->fetch(PDO::FETCH_ASSOC);
        if (!$c || !in_array($c['status'], ['ISSUED', 'ACTIVE'], true)) {
            return ['checked' => false, 'tampered' => false, 'reasons' => [], 'drifts' => [], 'frozen_snapshot' => null, 'live_fact' => null];
        }

        $reasons = [];
        $drifts = [];
        $decoded = null;
        $canonical = null;
        try {
            $parsed = json_decode((string)$c['snapshot'], true, 512, JSON_THROW_ON_ERROR);
            if (is_array($parsed)) {
                $decoded = $parsed;
                $canonical = $this->canonicalizer->canonicalize($parsed);
            }
        } catch (\Throwable) {
            $decoded = null;
            $canonical = null;
        }

        if ($canonical === null || !preg_match('/^[a-f0-9]{64}$/D', (string)($c['snapshot_hash'] ?? '')) || !hash_equals((string)$c['snapshot_hash'], hash('sha256', $canonical))) {
            $reasons[] = 'SNAPSHOT_HASH_MISMATCH';
        }

        $env = json_decode((string)($c['signature'] ?? ''), true);
        if (!is_array($env) || empty($env['algorithm']) || empty($env['key_id']) || empty($env['signature'])) {
            $reasons[] = 'SIGNATURE_ENVELOPE_INVALID';
        } elseif ($this->verifier !== null) {
            if ($canonical === null || !$this->verifier->verifySignature(
                "smart-thesis-academic-snapshot/v1\n" . $canonical,
                (string)$env['signature'],
                (string)$env['algorithm'],
                (string)$env['key_id']
            )) {
                $reasons[] = 'ED25519_SIGNATURE_INVALID';
            }
        }

        $liveStmt = $this->db->prepare(
            'SELECT r.id, r.status, r.grading_status, t.type, t.title AS topic_title, g.final_score
             FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE r.id = ? LIMIT 1'
        );
        $liveStmt->execute([(int)$c['registration_id']]);
        $live = $liveStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($live === null) {
            $reasons[] = 'ACADEMIC_CORE_RECORD_MISSING';
        } elseif (is_array($decoded)) {
            $frozenScore = (string)($decoded['final_score'] ?? '');
            $liveScore = $live['final_score'] !== null ? number_format((float)$live['final_score'], 2, '.', '') : null;
            if ($liveScore === null || $liveScore !== $frozenScore) {
                $reasons[] = 'ACADEMIC_CORE_SCORE_DRIFT';
                $drifts['final_score'] = ['frozen' => $frozenScore, 'live' => $liveScore];
            }
            $frozenTitle = (string)($decoded['topic_title'] ?? '');
            $liveTitle = (string)($live['topic_title'] ?? '');
            if ($liveTitle !== $frozenTitle) {
                $reasons[] = 'ACADEMIC_CORE_TITLE_DRIFT';
                $drifts['topic_title'] = ['frozen' => $frozenTitle, 'live' => $liveTitle];
            }
            $frozenTrack = strtoupper((string)($decoded['track'] ?? ''));
            $liveTrack = strtoupper((string)($live['type'] ?? ''));
            if ($liveTrack !== $frozenTrack) {
                $reasons[] = 'ACADEMIC_CORE_TRACK_DRIFT';
                $drifts['track'] = ['frozen' => $frozenTrack, 'live' => $liveTrack];
            }
            $liveRegStatus = (string)($live['status'] ?? '');
            $liveGradStatus = (string)($live['grading_status'] ?? '');
            if ($liveRegStatus !== 'completed' || $liveGradStatus !== 'finalized') {
                $reasons[] = 'ACADEMIC_CORE_STATUS_DRIFT';
                $drifts['academic_status'] = [
                    'frozen' => 'completed / finalized',
                    'live'   => $liveRegStatus . ' / ' . $liveGradStatus,
                ];
            }
        }

        return [
            'checked' => true,
            'tampered' => $reasons !== [],
            'reasons' => array_values(array_unique($reasons)),
            'drifts' => $drifts,
            'frozen_snapshot' => $decoded,
            'live_fact' => $live,
        ];
    }

    public function view(int $actorId,int $registrationId): array
    {
        $actor=$this->readActor($actorId);
        $r=$this->one('SELECT student_id,lecturer_id FROM registrations WHERE id=?',[$registrationId]);
        $owner=$actor['role']==='student' && (int)$r['student_id']===$actorId;
        if (!$owner && !CredentialLifecyclePolicy::mayManage($actor['role']) && !($actor['role']==='lecturer' && (int)$r['lecturer_id']===$actorId)) throw new DomainException('CREDENTIAL_ACCESS_DENIED');
        $s=$this->db->prepare('SELECT * FROM academic_credentials WHERE registration_id=? ORDER BY version DESC LIMIT 1');$s->execute([$registrationId]);$c=$s->fetch(PDO::FETCH_ASSOC);
        if (!$c) return ['status'=>'NOT_ELIGIBLE','snapshot'=>null];
        $rev = !empty($c['id']) ? $this->getRevocation((int)$c['id']) : null;
        if ($rev !== null) {
            $c['raw_status'] = $c['status'];
            $c['status'] = 'REVOKED';
            $c['revoked'] = true;
            $c['revocation'] = $rev;
            $c['tampered'] = false;
            return $c;
        }
        if ($owner && !in_array($c['status'],['ISSUED','ACTIVE'],true)) return ['status'=>$c['status'],'snapshot'=>null];
        if (!empty($c['id']) && in_array($c['status'], ['ISSUED', 'ACTIVE'], true)) {
            $integrity = $this->inspectIntegrity((int)$c['id']);
            $c['tampered'] = $integrity['tampered'];
            $c['integrity'] = $integrity;
        } else {
            $c['tampered'] = false;
        }
        return $c;
    }
    public function publicVerify(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
        $s=$this->db->prepare("SELECT id,status,version,issued_at,snapshot,snapshot_hash FROM academic_credentials WHERE verification_id=? AND status='ACTIVE'");$s->execute([$token]);$c=$s->fetch(PDO::FETCH_ASSOC);
        if (!$c) return null;
        $rev = $this->getRevocation((int)$c['id']);
        $decodedSnapshot = json_decode((string)($c['snapshot'] ?? ''), true);
        $track = (is_array($decodedSnapshot) && in_array($decodedSnapshot['track'] ?? '', ['THESIS', 'INTERNSHIP'], true))
            ? $decodedSnapshot['track']
            : 'ACADEMIC_CREDENTIAL';
        if ($rev !== null) {
            return [
                'status' => 'REVOKED',
                'valid' => false,
                'revoked' => true,
                'revoked_at' => $rev['revoked_at'] ?? null,
                'revocation_reason' => $rev['reason'] ?? null,
                'version' => (int)$c['version'],
                'issued_at' => $c['issued_at'],
                'track' => $track,
                'completion_status' => 'REVOKED',
                'verification' => 'INSTITUTIONAL_RECORD_REVOKED',
                'blockchain' => 'REVOKED_OFF_CHAIN_AUTHORITATIVE',
            ];
        }
        $integrity = $this->inspectIntegrity((int)$c['id']);
        if ($integrity['tampered']) {
            // Strictly Zero-PII: expose tamper status & technical reason codes only, never scores/titles/names.
            return [
                'status' => 'TAMPERED',
                'valid' => false,
                'tampered' => true,
                'tamper_reasons' => $integrity['reasons'],
                'version' => (int)$c['version'],
                'issued_at' => $c['issued_at'],
                'track' => $track,
                'completion_status' => 'INTEGRITY_COMPROMISED',
                'verification' => 'DATA_INTEGRITY_MISMATCH',
                'blockchain' => 'ANCHOR_PROOF_INVALIDATED',
            ];
        }
        $snapshot = is_array($decodedSnapshot) ? $decodedSnapshot : [];
        // No sequential IDs, titles, scores, names, contacts, or private documents in public output.
        return ['status'=>'ACTIVE','version'=>(int)$c['version'],'issued_at'=>$c['issued_at'],'track'=>$snapshot['track'] ?? $track,
            'completion_status'=>$snapshot['completion_status'] ?? 'COMPLETED','verification'=>'INSTITUTIONAL_RECORD','blockchain'=>'NOT_ASSERTED'];
    }
}
