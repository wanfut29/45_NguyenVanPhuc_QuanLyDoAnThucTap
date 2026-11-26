<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Intelligence\Infrastructure\Adapter;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector;
use SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingUnavailable;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;

/** Single official client. Credentials and endpoint never originate from request input. */
class GeminiEmbeddingAdapter implements EmbeddingPortInterface
{
    public const DEFAULT_MODEL = 'models/gemini-embedding-2';
    public const DEFAULT_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/';
    public const DIMENSION = 768; // DESIGN_DECISION, not an optimized dimension.
    private string $apiKey;
    private ?float $inferenceDeadline = null;
    public function setInferenceDeadline(?float $deadline): void { $this->inferenceDeadline = $deadline; }
    protected function requestTimeoutMs(): int {
        if ($this->inferenceDeadline === null) { return $this->timeoutMs; }
        $remaining = (int)floor(($this->inferenceDeadline - hrtime(true) / 1e9) * 1000);
        if ($remaining < 1) { throw new EmbeddingUnavailable('BUDGET_EXHAUSTED'); }
        return min($this->timeoutMs, $remaining);
    }
    private bool $verified = false;
    private ?string $failure = null;
    public function __construct(?string $apiKey=null, ?string $baseUrl=null,
        string $modelCode=self::DEFAULT_MODEL, private int $timeoutMs=5000,
        private int $maxRetries=2, bool $isMock=false)
    {
        if ($isMock || ($baseUrl !== null && $baseUrl !== self::DEFAULT_BASE_URL)
            || $modelCode !== self::DEFAULT_MODEL) { throw new EmbeddingUnavailable('GEMINI_CONTRACT_INVALID'); }
        $model = function_exists('env') ? env('GEMINI_EMBEDDING_MODEL', self::DEFAULT_MODEL) : (getenv('GEMINI_EMBEDDING_MODEL') ?: self::DEFAULT_MODEL);
        $dim = function_exists('env') ? env('GEMINI_EMBEDDING_DIMENSION', self::DIMENSION) : (getenv('GEMINI_EMBEDDING_DIMENSION') ?: self::DIMENSION);
        if ($model !== self::DEFAULT_MODEL || (string)$dim !== '768') { throw new EmbeddingUnavailable('GEMINI_CONTRACT_INVALID'); }
        $this->apiKey = $apiKey ?? (function_exists('env') ? (string)env('GEMINI_API_KEY', '') : (getenv('GEMINI_API_KEY') ?: ''));
        $this->timeoutMs = max(100, min(10000,$this->timeoutMs));
        $this->maxRetries = max(0,min(2,$this->maxRetries));
    }
    public function isConfigured(): bool { return $this->apiKey !== ''; }
    public function getModelCode(): string { return self::DEFAULT_MODEL; }
    public function getProviderName(): string { return 'google_gemini'; }
    public function getProviderMetadata(): array {
        return ['provider_id'=>$this->getProviderName(),'model_id'=>self::DEFAULT_MODEL,'dimension'=>768,
            'evidence_class'=>$this->verified ? 'REAL_REMOTE_MODEL' : ($this->failure !== null ? 'UNAVAILABLE' : 'UNVERIFIED'),
            'availability'=>$this->verified,'configured'=>$this->isConfigured(),'failure_reason'=>$this->failure,
            'normalization'=>'MODEL_L2_NORMALIZED','format_version'=>'GEMINI_SEARCH_V1','fallback_mode'=>'NONE'];
    }
    public function generateQueryEmbedding(string $query): EmbeddingVector {
        return $this->generateEmbedding('task: search result | query: '.trim($query));
    }
    public function generateDocumentEmbedding(string $title,string $text): EmbeddingVector {
        return $this->generateEmbedding('title: '.(trim($title) ?: 'none').' | text: '.trim($text));
    }
    public function generateEmbedding(string $text,int $dimension=768): EmbeddingVector {
        if ($dimension !== 768 || trim($text)==='' || mb_strlen($text)>6000) { throw new EmbeddingUnavailable('GEMINI_INPUT_INVALID'); }
        if (!$this->isConfigured()) { throw new EmbeddingUnavailable('GEMINI_UNCONFIGURED'); }
        $payload=['model'=>self::DEFAULT_MODEL,'content'=>['parts'=>[['text'=>$text]]],'outputDimensionality'=>768];
        try {
            $response=$this->executeWithRetry(self::DEFAULT_BASE_URL.self::DEFAULT_MODEL.':embedContent',$payload);
            $values=$response['embedding']['values'] ?? null;
            if (!is_array($values) || !array_is_list($values) || count($values)!==768) { throw new EmbeddingUnavailable('GEMINI_VECTOR_INVALID'); }
            foreach ($values as $v) { if ((!is_int($v)&&!is_float($v)) || !is_finite((float)$v)) { throw new EmbeddingUnavailable('GEMINI_VECTOR_INVALID'); } }
            if (max(array_map('abs',$values))==0.0) { throw new EmbeddingUnavailable('GEMINI_VECTOR_INVALID'); }
            $vector=new EmbeddingVector(array_map('floatval',$values),768,self::DEFAULT_MODEL);
            $this->verified=true; $this->failure=null; return $vector;
        } catch (\Throwable $e) {
            $this->verified=false; $this->failure=$e instanceof EmbeddingUnavailable ? $e->getMessage() : 'GEMINI_UNAVAILABLE';
            throw new EmbeddingUnavailable($this->failure,0,$e);
        }
    }
    public function generateBatchEmbeddings(array $texts,int $dimension=768): array {
        return array_map(fn($text)=>$this->generateEmbedding($text,$dimension),$texts);
    }
    protected function executeWithRetry(string $url,array $payload): array {
        for ($attempt=0;$attempt<=$this->maxRetries;$attempt++) {
            $this->requestTimeoutMs();
            [$status,$raw,$timedOut]=$this->sendRequest($url,$payload);
            $this->requestTimeoutMs();
            if ($status===200 && !$timedOut) {
                try { $decoded=json_decode($raw,true,512,JSON_THROW_ON_ERROR); }
                catch (\JsonException $e) { throw new EmbeddingUnavailable('GEMINI_RESPONSE_INVALID'); }
                if (!is_array($decoded)) { throw new EmbeddingUnavailable('GEMINI_RESPONSE_INVALID'); }
                return $decoded;
            }
            $reason=$timedOut ? 'GEMINI_TIMEOUT' : match(true) {
                $status===401 || $status===403 => 'GEMINI_AUTH_FAILED',
                $status===402 => 'GEMINI_BILLING_REQUIRED',
                $status===429 => 'GEMINI_RATE_LIMITED', $status>=500 => 'GEMINI_SERVICE_UNAVAILABLE',
                default => 'GEMINI_REQUEST_FAILED',
            };
            if (!$timedOut && ($status===429 || $status>=500) && $attempt<$this->maxRetries) {
                $this->backoff($attempt); continue;
            }
            throw new EmbeddingUnavailable($reason);
        }
        throw new EmbeddingUnavailable('GEMINI_UNAVAILABLE');
    }
    protected function backoff(int $attempt): void {
        $delay = 100000*(2**$attempt)+random_int(0,20000);
        if ($this->inferenceDeadline !== null && $delay >= $this->requestTimeoutMs()*1000) {
            throw new EmbeddingUnavailable('BUDGET_EXHAUSTED');
        }
        usleep($delay);
    }
    /** Overridden only by test subclasses; no runtime transport selection or mock flags. */
    protected function sendRequest(string $url,array $payload): array {
        $timeout = $this->requestTimeoutMs();
        $c=curl_init($url);
        curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','x-goog-api-key: '.$this->apiKey],
            CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_TIMEOUT_MS=>$timeout,
            CURLOPT_CONNECTTIMEOUT_MS=>min(2000,$timeout),CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);$failed=$raw===false;curl_close($c);
        return [$status,$failed ? '' : $raw,$failed];
    }
}
