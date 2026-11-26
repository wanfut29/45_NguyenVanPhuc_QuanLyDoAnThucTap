<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

/**
 * TelemetryPortInterface — Outbound port for AI operation telemetry and audit logging.
 */
interface TelemetryPortInterface
{
    /**
     * Records structured telemetry for an AI operational request.
     * 
     * @param array{
     *   request_id: string,
     *   feature: string,
     *   provider: string,
     *   model: string,
     *   dimension: int,
     *   input_tokens: int,
     *   provider_latency_ms: float,
     *   vector_search_ms: float,
     *   total_latency_ms: float,
     *   retry_count: int,
     *   status: string,
     *   estimated_cost: float,
     *   content_hash: string
     * } $data
     */
    public function recordTelemetry(array $data): bool;
}
