<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;

/**
 * Explicit typed timestamp target binding target_version and signed_credential.
 *
 * Implements positive projection to ensure only declared TargetV1 fields participate
 * in RFC 8785 canonicalization and subsequent hashing. External fields such as
 * timestamp_evidence are strictly excluded from the canonical target.
 */
final readonly class TimestampTarget
{
    public const TARGET_VERSION_V1 = 'smart-thesis-signed-credential-envelope/v1';

    /**
     * @param string $targetVersion
     * @param array{payload:array,envelope:array} $signedCredential
     */
    public function __construct(
        public string $targetVersion,
        public array $signedCredential
    ) {
        if ($this->targetVersion === '') {
            throw new InvalidArgumentException('Timestamp target version is required.');
        }
        if ($this->targetVersion !== self::TARGET_VERSION_V1) {
            throw new InvalidArgumentException('Unsupported timestamp target version: ' . $this->targetVersion);
        }
        if (!isset($this->signedCredential['payload'], $this->signedCredential['envelope'])
            || !is_array($this->signedCredential['payload'])
            || !is_array($this->signedCredential['envelope'])) {
            throw new InvalidArgumentException('Timestamp target signed credential must contain payload and envelope arrays.');
        }
    }

    /**
     * Positively projects untrusted / raw input into TargetV1.
     *
     * @param array $input Untrusted caller array (Target V1 or signed credential)
     * @param string|null $explicitTargetVersion Optional explicit target version parameter
     * @return self
     * @throws InvalidArgumentException
     */
    public static function fromUntrustedInput(array $input, ?string $explicitTargetVersion = null): self
    {
        $version = $explicitTargetVersion;
        if (array_key_exists('target_version', $input)) {
            if (!is_string($input['target_version']) || trim($input['target_version']) === '') {
                throw new InvalidArgumentException('Timestamp target version is missing or empty.');
            }
            $inputVersion = trim($input['target_version']);
            if ($explicitTargetVersion !== null && $inputVersion !== $explicitTargetVersion) {
                throw new InvalidArgumentException('Timestamp target version mismatch between input and parameter.');
            }
            $version = $inputVersion;
        }

        if ($version === null || trim($version) === '') {
            throw new InvalidArgumentException('Timestamp target version is required.');
        }

        if ($version !== self::TARGET_VERSION_V1) {
            throw new InvalidArgumentException('Unsupported timestamp target version: ' . $version);
        }

        // Positively locate payload and envelope
        if (isset($input['signed_credential']) && is_array($input['signed_credential'])) {
            $credCandidate = $input['signed_credential'];
        } elseif (isset($input['payload'], $input['envelope']) && is_array($input['payload']) && is_array($input['envelope'])) {
            $credCandidate = $input;
        } else {
            throw new InvalidArgumentException('Signed credential payload and envelope are required.');
        }

        if (!isset($credCandidate['payload'], $credCandidate['envelope'])
            || !is_array($credCandidate['payload'])
            || !is_array($credCandidate['envelope'])) {
            throw new InvalidArgumentException('Malformed signed credential shape.');
        }

        // Positive projection: strictly take only payload and envelope
        $positiveCredential = [
            'envelope' => $credCandidate['envelope'],
            'payload' => $credCandidate['payload'],
        ];

        return new self($version, $positiveCredential);
    }

    /**
     * Returns the exact positive representation for RFC8785 canonicalization.
     *
     * @return array{signed_credential:array{envelope:array,payload:array},target_version:string}
     */
    public function toCanonicalRepresentation(): array
    {
        return [
            'signed_credential' => [
                'envelope' => $this->signedCredential['envelope'],
                'payload' => $this->signedCredential['payload'],
            ],
            'target_version' => $this->targetVersion,
        ];
    }

    /**
     * Computes the SHA-256 target digest over the RFC 8785 canonicalized target representation.
     */
    public function computeDigest(CanonicalizerInterface $canonicalizer): string
    {
        $canonicalBytes = $canonicalizer->canonicalize($this->toCanonicalRepresentation());
        return hash('sha256', $canonicalBytes);
    }
}
