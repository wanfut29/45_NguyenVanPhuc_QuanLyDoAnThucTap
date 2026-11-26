<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * Minimal read projection of a fact already finalized by Academic Core.
 *
 * This value object cannot create or finalize an academic fact. It only carries
 * the allowlisted claims needed by a credential purpose.
 */
final class FinalizedAcademicFact
{
    public const TYPE_THESIS_COMPLETION = 'THESIS_COMPLETION';
    public const TYPE_INTERNSHIP_COMPLETION = 'INTERNSHIP_COMPLETION';
    public const TYPE_ACADEMIC_CREDENTIAL = 'ACADEMIC_CREDENTIAL';
    public const SOURCE_ACADEMIC_CORE = 'ACADEMIC_CORE';

    /** @param array{track:string,completion_status:string} $claims */
    public function __construct(
        public readonly string $academicFactRef,
        public readonly string $subjectRef,
        public readonly string $academicFactType,
        public readonly array $claims,
        public readonly string $source = self::SOURCE_ACADEMIC_CORE
    ) {
        if (!str_starts_with($this->academicFactRef, 'urn:smart-thesis:academic-fact:')) {
            throw new InvalidArgumentException('Academic fact reference must be an opaque Smart-Thesis URN.');
        }
        if (!str_starts_with($this->subjectRef, 'urn:smart-thesis:subject:')) {
            throw new InvalidArgumentException('Subject reference must be an opaque Smart-Thesis URN.');
        }
        if ($this->source !== self::SOURCE_ACADEMIC_CORE) {
            throw new InvalidArgumentException('Only Academic Core facts may enter credential issuance.');
        }
        if (!in_array($this->academicFactType,[self::TYPE_THESIS_COMPLETION,self::TYPE_INTERNSHIP_COMPLETION,self::TYPE_ACADEMIC_CREDENTIAL],true)) {
            throw new InvalidArgumentException('Credential fact type is not supported by TR01.');
        }

        $keys = array_keys($this->claims);
        sort($keys, SORT_STRING);
        if ($keys !== ['completion_status', 'track']) {
            throw new InvalidArgumentException('Thesis completion claims must use the minimal TR01 allowlist.');
        }
        $track = match ($this->academicFactType) {self::TYPE_THESIS_COMPLETION=>'THESIS',self::TYPE_INTERNSHIP_COMPLETION=>'INTERNSHIP',self::TYPE_ACADEMIC_CREDENTIAL=>'ACADEMIC_CREDENTIAL'};
        if ($this->claims['track'] !== $track || $this->claims['completion_status'] !== 'COMPLETED') {
            throw new InvalidArgumentException('The Academic Core fact is not finalized thesis completion.');
        }
    }

    /** @return array{completion_status:string,track:string} */
    public function credentialClaims(): array
    {
        return [
            'completion_status' => $this->claims['completion_status'],
            'track' => $this->claims['track'],
        ];
    }
}
