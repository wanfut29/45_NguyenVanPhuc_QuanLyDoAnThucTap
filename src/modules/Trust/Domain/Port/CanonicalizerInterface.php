<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

/**
 * CanonicalizerInterface — Port for RFC 8785 (JSON Canonicalization Scheme - JCS).
 */
interface CanonicalizerInterface
{
    /**
     * Serializes an arbitrary structured payload into canonical UTF-8 bytes.
     * 
     * Invariants:
     * - Unicode NFC normalization
     * - Lexicographically sorted dictionary keys
     * - Zero extraneous whitespace
     * - Standardized numeric and date representations
     */
    public function canonicalize(array $data): string;

    /**
     * Computes the authoritative SHA-256 hash of a canonicalized data structure.
     */
    public function hash(array $data): string;
}
