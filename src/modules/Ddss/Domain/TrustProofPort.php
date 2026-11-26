<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
interface TrustProofPort { public function verify(string $credentialRef): array; }
