<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Persistence;
/** Derived Trust artifacts only. No Academic Core SQL mutation, no keys, no public web storage. */
final class FileAnchorEvidenceRepository implements \SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface
{
    private readonly string $directory;
    public function __construct(string $directory)
    {
        if ($directory==='' || !str_starts_with($directory,'/')) throw new \RuntimeException('TRUST_ANCHOR_EVIDENCE_DIR_REQUIRED');
        if (!is_dir($directory) && !mkdir($directory,0700,true)) throw new \RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
        $real=realpath($directory);$web=realpath(dirname(__DIR__,4));
        if ($real===false || ($web!==false && ($real===$web || str_starts_with($real,$web.'/')))) throw new \RuntimeException('TRUST_EVIDENCE_MUST_BE_OUTSIDE_WEB_ROOT');
        $this->directory=$real;
    }
    public function withLock(callable $action): mixed
    {
        $h=fopen($this->directory.'/worker.lock','c');
        if (!$h || !flock($h,LOCK_EX|LOCK_NB)) {if ($h) fclose($h);throw new \RuntimeException('ANCHOR_WORKER_BUSY');}
        try{return $action();}finally{flock($h,LOCK_UN);fclose($h);}
    }
    public function transactionPath(int $batchId): string
    {if ($batchId<=0) throw new \InvalidArgumentException('INVALID_BATCH');return $this->directory.'/transaction-'.$batchId.'.json';}
    public function deploymentPath(): string {return $this->directory.'/deployment.json';}
    public function loadBatch(int $id): ?array
    {
        if ($id<=0) throw new \InvalidArgumentException('INVALID_BATCH');
        return $this->load($this->directory.'/batch-'.$id.'.json');
    }
    public function loadRoot(string $root): ?array
    {
        $this->root($root);return $this->load($this->directory.'/root-'.$root.'.json');
    }
    public function loadFactProof(string $reference): ?array
    {
        if (!preg_match('/^urn:smart-thesis:academic-fact:hmac-sha256:[a-f0-9]{64}$/D',$reference)) throw new \InvalidArgumentException('INVALID_FACT_REFERENCE');
        return $this->load($this->directory.'/fact-'.hash('sha256',$reference).'.json');
    }
    private function root(string $root): void
    {if (!preg_match('/^[a-f0-9]{64}$/D',$root)) throw new \InvalidArgumentException('INVALID_ROOT');}
    private function load(string $file): ?array
    {
        if (!is_file($file)) return null;
        if (filesize($file)>200000) throw new \RuntimeException('TRUST_EVIDENCE_CORRUPT');
        $data=json_decode(file_get_contents($file),true,64,JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new \RuntimeException('TRUST_EVIDENCE_CORRUPT');return $data;
    }
    public function saveBatch(int $id,array $data): void
    {
        $root=$data['root']??'';$this->root($root);
        if ($id<=0 || ($data['batch_id']??null)!==$id) throw new \InvalidArgumentException('INVALID_BATCH');
        $existing=$this->loadBatch($id);
        if ($existing && ($existing['root']!==$root || ($existing['record_count']??null)!==($data['record_count']??null))) throw new \RuntimeException('ANCHOR_CONFLICT');
        $sameRoot=$this->loadRoot($root);
        if ($sameRoot && ($sameRoot['batch_id']??null)!==$id) throw new \RuntimeException('ANCHOR_CONFLICT');
        foreach (['private_key','raw_transaction','rpc_url'] as $key) if (isset($data[$key])) throw new \InvalidArgumentException('PRIVATE_EVIDENCE_FIELD_REJECTED');
        $this->write($this->directory.'/batch-'.$id.'.json',$data);
        $this->write($this->directory.'/root-'.$root.'.json',$data);
        foreach ($data['canonical_payloads']??[] as $index=>$bytes) {
            $payload=json_decode($bytes,true,32,JSON_THROW_ON_ERROR);$ref=$payload['academic_fact_ref']??'';
            if (!preg_match('/^urn:smart-thesis:academic-fact:hmac-sha256:[a-f0-9]{64}$/D',$ref)) throw new \InvalidArgumentException('INVALID_FACT_REFERENCE');
            $this->write($this->directory.'/fact-'.hash('sha256',$ref).'.json',['root'=>$root,'proof'=>$data['proofs'][$index]]);
        }
    }
    private function write(string $file,array $data): void
    {
        $temp=$file.'.tmp';$h=fopen($temp,'wb');
        if (!$h) throw new \RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
        chmod($temp,0600);
        if (function_exists('posix_getuid') && posix_getuid() === 0) {
            @chown($temp, 'www-data');
            @chgrp($temp, 'www-data');
        }
        try{$bytes=json_encode($data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
            if (fwrite($h,$bytes)!==strlen($bytes) || !fflush($h) || !fsync($h)) throw new \RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
        }finally{fclose($h);}
        if (!rename($temp,$file)) throw new \RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
    }
}
