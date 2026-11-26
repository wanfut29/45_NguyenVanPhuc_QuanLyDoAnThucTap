<?php

declare(strict_types=1);

/** AUTHZ-1 wire parsing preserves objects/lists and rejects duplicate keys. */
final class RunnerStrictJson
{
    public static function decode(string $raw): mixed
    {
        try {
            $value = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
            $offset = 0;
            self::scan($raw, $offset);
            return $value;
        } catch (Throwable $e) {
            throw new RuntimeException('AUTHORIZATION_CONTEXT_INVALID: JSON structure');
        }
    }
    private static function space(string $raw, int &$i): void
    {
        while (isset($raw[$i]) && str_contains(" \r\n\t", $raw[$i])) ++$i;
    }
    private static function string(string $raw, int &$i): string
    {
        $start = $i++;
        while (isset($raw[$i])) {
            if ($raw[$i] === '\\') { $i += 2; continue; }
            if ($raw[$i++] === '"') return substr($raw, $start, $i - $start);
        }
        throw new RuntimeException('Unterminated string');
    }
    private static function scan(string $raw, int &$i): void
    {
        self::space($raw, $i);
        $char = $raw[$i] ?? '';
        if ($char === '{' || $char === '[') {
            $object = $char === '{'; $end = $object ? '}' : ']'; ++$i;
            self::space($raw, $i); $keys = [];
            if (($raw[$i] ?? '') === $end) { ++$i; return; }
            do {
                self::space($raw, $i);
                if ($object) {
                    $key = json_decode(self::string($raw, $i), true, 64, JSON_THROW_ON_ERROR);
                    if (array_key_exists($key, $keys)) throw new RuntimeException('Duplicate JSON key');
                    $keys[$key] = true; self::space($raw, $i); ++$i; // validated ':'
                }
                self::scan($raw, $i); self::space($raw, $i);
                if (($raw[$i] ?? '') === $end) { ++$i; return; }
                ++$i; // validated ','
            } while (isset($raw[$i]));
        } elseif ($char === '"') {
            self::string($raw, $i);
        } else {
            while (isset($raw[$i]) && !str_contains(",]} \r\n\t", $raw[$i])) ++$i;
        }
    }
}

/** Read-only verified dataset; caller context cannot manufacture this capability. */
final class RunnerAuthorization
{
    private const REQUIRED = ['schema_version','snapshot_id','actor_pseudo_id','allowed_scopes','public_access','grant_source'];
    private array $queries;
    private array $corpus;
    private array $records;
    private array $descriptor;
    private function __construct(array $queries, array $corpus, array $records, array $descriptor)
    {
        $this->queries = $queries; $this->corpus = $corpus;
        $this->records = $records; $this->descriptor = $descriptor;
    }
    private static function deny(string $reason = 'snapshot binding'): never
    {
        throw new RuntimeException('AUTHORIZATION_CONTEXT_INVALID: '.$reason);
    }
    public static function token(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}\z/D', $value) === 1;
    }
    public static function scopes(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) self::deny('scope list');
        foreach ($value as $token) if (!self::token($token)) self::deny('scope token');
        $sorted = $value; sort($sorted, SORT_STRING);
        if ($sorted !== $value || count(array_unique($value, SORT_STRING)) !== count($value)) self::deny('scope ordering');
        return $value;
    }
    public static function validateContext(mixed $context): stdClass
    {
        if (!$context instanceof stdClass) self::deny('context object');
        $keys = array_keys(get_object_vars($context));
        foreach (self::REQUIRED as $key) if (!property_exists($context, $key)) self::deny('required field');
        if (array_diff($keys, [...self::REQUIRED, 'actor_role'])) self::deny('unsupported field');
        if ($context->schema_version !== 'AUTHZ-1') self::deny('schema version');
        if (!self::token($context->snapshot_id) || !self::token($context->actor_pseudo_id)) self::deny('identity token');
        self::scopes($context->allowed_scopes);
        if (!is_bool($context->public_access)) self::deny('public access');
        if (!in_array($context->grant_source, ['AUTHORIZED_FIXTURE','APPLICATION_AUTHORIZATION_SNAPSHOT'], true)) self::deny('grant source');
        if (property_exists($context, 'actor_role') && !in_array($context->actor_role,
            ['student','lecturer','dean','secretary','admin','enterprise','it_admin'], true)) self::deny('actor role');
        return $context;
    }
    private static function registry(): array
    {
        // Fixed candidate-pinned reviewed descriptor. No CLI/env/dataset registry override.
        $raw = file_get_contents(__DIR__.'/authorization_admissions.json');
        $registry = RunnerStrictJson::decode($raw);
        if (!$registry instanceof stdClass || $registry->schema_version !== 'AUTHZ-1' || !$registry->snapshots instanceof stdClass) self::deny('admission configuration');
        return get_object_vars($registry->snapshots);
    }
    private static function descriptor(string $id): stdClass
    {
        $registry = self::registry();
        if (!isset($registry[$id]) || !$registry[$id] instanceof stdClass) self::deny('unadmitted snapshot');
        return $registry[$id];
    }
    public static function canonical(mixed $value): string
    {
        $normalize = static function (mixed $v) use (&$normalize): mixed {
            if ($v instanceof stdClass) { $a=get_object_vars($v);ksort($a,SORT_STRING);return (object)array_map($normalize,$a); }
            if (is_array($v)) {
                if (!array_is_list($v)) { ksort($v,SORT_STRING); return (object)array_map($normalize,$v); }
                return array_map($normalize,$v);
            }
            return $v;
        };
        return json_encode($normalize($value), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }
    private static function jsonLines(string $file): array
    {
        if (!is_file($file)) self::deny('artifact missing');
        $records=[];
        foreach (file($file, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line) {
            $value=RunnerStrictJson::decode($line);
            if (!$value instanceof stdClass) self::deny('record object');
            $records[]=$value;
        }
        return $records;
    }
    public static function validateDocument(mixed $scope): void
    {
        if (!$scope instanceof stdClass || count(get_object_vars($scope))!==2
            || !property_exists($scope,'visibility') || !property_exists($scope,'allowed_scopes')) {
            throw new RuntimeException('DATASET_AUTHORIZATION_INVALID: document metadata');
        }
        $scopes=self::scopes($scope->allowed_scopes);
        if (!in_array($scope->visibility,['PUBLIC','SCOPED'],true)
            || ($scope->visibility==='PUBLIC' && $scopes!==[])
            || ($scope->visibility==='SCOPED' && $scopes===[])) {
            throw new RuntimeException('DATASET_AUTHORIZATION_INVALID: document visibility');
        }
    }
    public static function load(string $directory): self
    {
        $queries=[];
        foreach (self::jsonLines($directory.'/queries.jsonl') as $q) {
            $context=self::validateContext($q->authorization_context ?? null);
            if (!self::token($q->query_id ?? null) || isset($queries[$q->query_id])) self::deny('query identity');
            $q->text=$q->text ?? $q->query_text ?? '';
            if (!is_string($q->text)) self::deny('query text');
            $queries[$q->query_id]=get_object_vars($q);
        }
        if ($queries===[]) self::deny('query batch empty');
        $first=reset($queries)['authorization_context'];$descriptor=self::descriptor($first->snapshot_id);
        foreach (['corpus.jsonl'=>'corpus_sha256','queries.jsonl'=>'queries_sha256','authorization_snapshot.json'=>'snapshot_sha256'] as $file=>$hashField) {
            if (!is_file($directory.'/'.$file) || hash_file('sha256',$directory.'/'.$file)!==($descriptor->$hashField ?? null)) self::deny('admitted artifact digest');
        }
        $envelope=RunnerStrictJson::decode(file_get_contents($directory.'/authorization_snapshot.json'));
        if (!$envelope instanceof stdClass || ($envelope->schema_version ?? null)!=='AUTHZ-1'
            || ($envelope->snapshot_id ?? null)!==$first->snapshot_id
            || ($envelope->grant_source ?? null)!==$descriptor->grant_source
            || ($envelope->source_revision ?? null)!==$descriptor->source_revision
            || ($envelope->policy_reference ?? null)!==$descriptor->policy_reference
            || ($envelope->corpus_sha256 ?? null)!==$descriptor->corpus_sha256
            || ($envelope->queries_sha256 ?? null)!==$descriptor->queries_sha256
            || !is_array($envelope->records ?? null)) self::deny('snapshot envelope');
        $corpus=[];
        foreach (self::jsonLines($directory.'/corpus.jsonl') as $doc) {
            if (!self::token($doc->doc_id ?? null) || isset($corpus[$doc->doc_id])) self::deny('document identity');
            self::validateDocument($doc->authorization_scope ?? null);
            $doc->text=$doc->text ?? trim(($doc->title ?? '')."\n".($doc->objective ?? $doc->description ?? ''));
            if (!is_string($doc->text)) self::deny('document text');
            $corpus[$doc->doc_id]=get_object_vars($doc);
        }
        $records=[];
        foreach ($envelope->records as $record) {
            if (!$record instanceof stdClass || !self::token($record->query_id ?? null)
                || isset($records[$record->query_id]) || !isset($queries[$record->query_id])) self::deny('snapshot query identity');
            $ctx=self::validateContext($record->authorization_context ?? null);
            $query=$queries[$record->query_id];
            if ($ctx->snapshot_id!==$first->snapshot_id || $ctx->grant_source!==$descriptor->grant_source
                || self::canonical($ctx)!==self::canonical($query['authorization_context'])
                || ($record->query_text_sha256 ?? null)!==hash('sha256',$query['text'])) self::deny('query actor grant binding');
            $eligible=self::scopes($record->eligible_doc_ids ?? null);
            foreach ($eligible as $id) if (!isset($corpus[$id])) self::deny('eligible document identity');
            if ($ctx->grant_source==='APPLICATION_AUTHORIZATION_SNAPSHOT'
                && in_array($ctx->actor_role ?? null,['it_admin','enterprise'],true)
                && ($eligible!==[] || $ctx->allowed_scopes!==[] || $ctx->public_access!==false)) self::deny('application denial snapshot');
            $records[$record->query_id]=get_object_vars($record);
        }
        if (count($records)!==count($queries)) self::deny('incomplete snapshot batch');
        return new self($queries,$corpus,$records,get_object_vars($descriptor));
    }
    public static function forQuery(array $query): self
    {
        $context=self::validateContext($query['authorization_context'] ?? null);
        $descriptor=self::descriptor($context->snapshot_id);
        // Registry paths are candidate-controlled, never taken from caller grants.
        return self::load(dirname(__DIR__,2).'/'.$descriptor->fixture_directory);
    }
    private static function copy(mixed $value): mixed
    {
        if ($value instanceof stdClass) { $copy=new stdClass();foreach(get_object_vars($value) as $k=>$v)$copy->$k=self::copy($v);return $copy; }
        return is_array($value) ? array_map([self::class,'copy'],$value) : $value;
    }
    public function queries(): array { return self::copy($this->queries); }
    public function corpus(): array { return self::copy($this->corpus); }
    public function provenance(): array
    {
        $first=reset($this->queries)['authorization_context'];
        return ['schema_version'=>'AUTHZ-1','snapshot_id'=>$first->snapshot_id,
            'grant_source'=>$first->grant_source,'snapshot_sha256'=>$this->descriptor['snapshot_sha256'],
            'corpus_sha256'=>$this->descriptor['corpus_sha256'],'queries_sha256'=>$this->descriptor['queries_sha256'],
            'source_revision'=>$this->descriptor['source_revision'],'policy_reference'=>$this->descriptor['policy_reference'],
            'trust_boundary'=>'CANDIDATE_PINNED_ADMISSION; NOT_USER_AUTHENTICATION'];
    }
    public function filter(array $query, array $corpus): array
    {
        $context=self::validateContext($query['authorization_context'] ?? null);$id=$query['query_id'] ?? '';
        if (!isset($this->records[$id]) || !is_string($query['text'] ?? null)
            || hash('sha256',$query['text'])!==$this->records[$id]['query_text_sha256']
            || self::canonical($context)!==self::canonical($this->records[$id]['authorization_context'])) self::deny('direct query binding');
        // Validate the entire supplied subset before constructing any candidates.
        foreach ($corpus as $docId=>$doc) {
            if (!isset($this->corpus[$docId]) || self::canonical($doc)!==self::canonical($this->corpus[$docId])) self::deny('direct corpus binding');
        }
        $eligible=$this->records[$id]['eligible_doc_ids'];
        return array_filter($corpus, static function(array $doc) use($eligible,$context):bool {
            if (!in_array($doc['doc_id'],$eligible,true)) return false;
            $scope=$doc['authorization_scope'];
            if ($scope->visibility==='PUBLIC') return $context->public_access;
            return count(array_intersect($scope->allowed_scopes,$context->allowed_scopes))>0;
        });
    }
}
