<?php
declare(strict_types=1);
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
/** Synthetic engineering double only. Never a product provider or live inference claim. */
class GeminiProductTestAdapter extends GeminiEmbeddingAdapter
{
    public array $requests=[];
    public array $responses=[];
    public bool $fail=false;
    public bool $equal=false;
    public function __construct(int $retries=0) { parent::__construct('SYNTHETIC_TEST_NOT_A_KEY',maxRetries:$retries); }
    public static function vector(float $a=1,float $b=0): array { $v=array_fill(0,768,0.0);$v[0]=$a;$v[1]=$b;return $v; }
    protected function sendRequest(string $url,array $payload): array {
        $this->requests[]=[$url,$payload];
        if ($this->responses!==[]) { return array_shift($this->responses); }
        if ($this->fail) { return [503,'',false]; }
        $text=$payload['content']['parts'][0]['text'];
        $vector=$this->equal || str_starts_with($text,'task:') || str_contains($text,'Databases')
            ? self::vector() : self::vector(0,1);
        return [200,json_encode(['embedding'=>['values'=>$vector]]),false];
    }
    protected function backoff(int $attempt): void {}
    public function getProviderMetadata(): array { $m=parent::getProviderMetadata();$m['evidence_class']='TEST_DOUBLE';$m['test_only']=true;return $m; }
}
