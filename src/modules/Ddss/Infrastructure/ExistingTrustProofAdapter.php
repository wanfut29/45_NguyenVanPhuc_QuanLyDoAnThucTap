<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Infrastructure;
use SmartThesis\Modules\Ddss\Domain\TrustProofPort;
use SmartThesis\Modules\Trust\Application\VerifyFinalizedFactProof;
final class ExistingTrustProofAdapter implements TrustProofPort
{
    public function __construct(private readonly VerifyFinalizedFactProof $verifier) {}
    public function verify(string $credentialRef): array
    {
        try {
            $r=$this->verifier->execute($credentialRef);
            // Deliberately do not expose stored proof payloads or external exception text.
            return ['local'=>(string)($r['local']??'UNAVAILABLE'),'chain'=>(string)($r['chain']??'UNAVAILABLE')];
        } catch (\Throwable) { return ['local'=>'UNAVAILABLE','chain'=>'UNAVAILABLE']; }
    }
}
