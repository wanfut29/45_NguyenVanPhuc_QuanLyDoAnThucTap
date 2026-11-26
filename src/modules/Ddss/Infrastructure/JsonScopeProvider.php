<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Infrastructure;
use SmartThesis\Modules\Ddss\Domain\{ScopeProvider,ScopeGrant,Input,DdssException};

final class JsonScopeProvider implements ScopeProvider
{
    public function __construct(private readonly string $path, private readonly string $webRoot) {}

    public function resolve(int $actorId, int $facultyId, int $roundId): ScopeGrant
    {
        Input::id($actorId); Input::id($facultyId); Input::id($roundId);
        $registry=$this->registry();
        $matched=[];
        foreach ($registry['grants'] as $grant) {
            if (($grant['actor_id']??null)===$actorId && ($grant['faculty_id']??null)===$facultyId && ($grant['round_id']??null)===$roundId) { $matched[]=$grant; }
        }
        if (count($matched)!==1) { throw new DdssException('ACCESS_DENIED'); }
        $g=$matched[0];
        if (getenv('APP_ENV')==='production' && ($g['data_class']??null)!=='VERIFIED_INSTITUTIONAL') { throw new DdssException('SCOPE_NOT_CONFIGURED'); }
        try { return new ScopeGrant($actorId,$facultyId,$roundId,$g['registration_ids'],$g['topic_ids'],$g['lecturer_ids'],$g['source_ref'],$g['data_class']); }
        catch (\Throwable) { throw new DdssException('SCOPE_NOT_CONFIGURED'); }
    }

    private function registry(): array
    {
        if (is_link($this->path)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $path=realpath($this->path); $web=realpath($this->webRoot);
        if (!$path || !$web || !is_file($path) || !is_readable($path)
            || $path===$web || str_starts_with($path, $web.DIRECTORY_SEPARATOR)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }

        $perms = fileperms($path) & 0777;
        if (($perms & 0111) !== 0 || ($perms & 0007) !== 0 || ($perms & 0020) !== 0) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        if (($perms & 0040) !== 0 && getenv('DDSS_REGISTRY_ALLOW_GROUP_READ') !== '1') {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }

        if (filesize($path)>1048576) { throw new DdssException('SCOPE_NOT_CONFIGURED'); }
        $content = (string)file_get_contents($path);

        $this->verifySignature($path, $content);

        try { $registry=json_decode($content,true,32,JSON_THROW_ON_ERROR); }
        catch (\Throwable) { throw new DdssException('SCOPE_NOT_CONFIGURED'); }
        if (!is_array($registry) || ($registry['version']??null)!==1 || !is_array($registry['grants']??null)) { throw new DdssException('SCOPE_NOT_CONFIGURED'); }

        if (!array_is_list($registry['grants']) || count($registry['grants'])>5000) { throw new DdssException('SCOPE_NOT_CONFIGURED'); }
        return $registry;
    }

    private function verifySignature(string $path, string $content): void
    {
        $sigPath = $path . '.sig';
        $production = getenv('APP_ENV') === 'production';
        $sigRequired = getenv('DDSS_REGISTRY_SIGNATURE_REQUIRED') === '1' || $production;
        $sigExists = is_file($sigPath);

        if (!$sigExists) {
            if ($sigRequired) {
                throw new DdssException('SCOPE_NOT_CONFIGURED');
            }
            return;
        }

        if (is_link($sigPath)) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $sigPerms = fileperms($sigPath) & 0777;
        if (($sigPerms & 0111) !== 0 || ($sigPerms & 0007) !== 0 || ($sigPerms & 0020) !== 0) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        if (($sigPerms & 0040) !== 0 && getenv('DDSS_REGISTRY_ALLOW_GROUP_READ') !== '1') {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        if (filesize($sigPath) > 4096) {
            throw new DdssException('REGISTRY_SIGNATURE_INVALID');
        }

        $sigRaw = file_get_contents($sigPath);
        if (!is_string($sigRaw) || strlen(trim($sigRaw)) === 0) {
            throw new DdssException('REGISTRY_SIGNATURE_INVALID');
        }

        $pubKeyPath = getenv('DDSS_REGISTRY_PUBLIC_KEY_PATH');
        $pubKeyStr = null;
        if (is_string($pubKeyPath) && $pubKeyPath !== '' && is_file($pubKeyPath)) {
            if (is_link($pubKeyPath)) {
                throw new DdssException('SCOPE_NOT_CONFIGURED');
            }
            $pubKeyStr = file_get_contents($pubKeyPath);
        } elseif (is_string(getenv('DDSS_REGISTRY_PUBLIC_KEY')) && getenv('DDSS_REGISTRY_PUBLIC_KEY') !== '') {
            $pubKeyStr = (string)getenv('DDSS_REGISTRY_PUBLIC_KEY');
        }

        if (!is_string($pubKeyStr) || trim($pubKeyStr) === '') {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }

        $pubKey = openssl_pkey_get_public($pubKeyStr);
        if (!$pubKey) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }

        $decoded = base64_decode(trim($sigRaw), true);
        $sigBytes = ($decoded !== false && strlen($decoded) > 0) ? $decoded : $sigRaw;

        if ($production) {
            $details=openssl_pkey_get_details($pubKey);
            if (($details['type']??null)!==OPENSSL_KEYTYPE_EC || ($details['ec']['curve_name']??null)!=='prime256v1'
                || getenv('DDSS_REGISTRY_KEY_CLASS')!=='INSTITUTIONAL'
                || getenv('DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED')!=='1'
                || getenv('DDSS_REGISTRY_KEY_REVOKED')!=='0'
                || !hash_equals((string)getenv('DDSS_REGISTRY_KEY_SHA256'),hash('sha256',$details['key']))) {
                throw new DdssException('REGISTRY_SIGNATURE_INVALID');
            }
            $from=strtotime((string)getenv('DDSS_REGISTRY_KEY_NOT_BEFORE'));
            $to=strtotime((string)getenv('DDSS_REGISTRY_KEY_NOT_AFTER'));
            if (!$from || !$to || time()<$from || time()>=$to) { throw new DdssException('REGISTRY_SIGNATURE_INVALID'); }
            try {
                $object=json_decode($content,false,32,JSON_THROW_ON_ERROR);
                if (!$object instanceof \stdClass) { throw new \RuntimeException(); }
                $canonical=(new \SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer())->canonicalize((array)$object);
                $issued=strtotime($object->issued_at??'');$expires=strtotime($object->expires_at??'');
                if ($canonical!==$content || !$issued || !$expires || $issued>time() || $expires<=time() || $expires<=$issued) { throw new \RuntimeException(); }
            } catch (\Throwable) { throw new DdssException('REGISTRY_SIGNATURE_INVALID'); }
        }
        // Exact bytes only. Production profile is canonical JCS + ECDSA P-256/SHA-256.
        // Non-production preserves legacy raw RSA/EC verification for synthetic regression only.
        $res = openssl_verify($content, $sigBytes, $pubKey, OPENSSL_ALGO_SHA256);

        if ($res !== 1) {
            throw new DdssException('REGISTRY_SIGNATURE_INVALID');
        }
    }

    public function availableContexts(int $actorId): array
    {
        Input::id($actorId); $out=[];
        foreach ($this->registry()['grants'] as $g) {
            if (($g['actor_id']??null)!==$actorId) { continue; }
            $grant=$this->resolve($actorId,$g['faculty_id'],$g['round_id']);
            $out[]=['faculty_id'=>$grant->facultyId,'round_id'=>$grant->roundId,
                'label'=>is_string($g['label']??null)?$g['label']:'Faculty '.$grant->facultyId.' / Round '.$grant->roundId];
        }
        return $out;
    }

    public function configuration(int $actorId,int $facultyId,int $roundId): ?array
    {
        $scope=$this->resolve($actorId,$facultyId,$roundId);
        foreach ($this->registry()['grants'] as $g) {
            if (($g['actor_id']??null)!==$actorId || ($g['faculty_id']??null)!==$facultyId || ($g['round_id']??null)!==$roundId) { continue; }
            $p=$g['policy']??null;
            if ($p===null) { return null; }
            if (!is_array($p) || !is_string($p['source_ref']??null)) { throw new DdssException('POLICY_REQUIRED'); }
            Input::reference($p['source_ref']);
            if (isset($p['academic_policy']) && is_array($p['academic_policy'])) {
                $versioned=new \SmartThesis\Modules\Ddss\Domain\VersionedAcademicPolicy($p['academic_policy']);
                if (getenv('APP_ENV')==='production' && $scope->dataClass==='VERIFIED_SYNTHETIC') { throw new DdssException('POLICY_REQUIRED'); }
                return $p;
            }
            if (($p['status']??null)==='TEST_ONLY' && $scope->dataClass==='VERIFIED_SYNTHETIC' && getenv('APP_ENV')==='test') { return $p; }
            throw new DdssException('POLICY_REQUIRED');
        }
        return null;
    }
}
