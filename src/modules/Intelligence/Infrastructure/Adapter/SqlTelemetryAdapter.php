<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Adapter;

use SmartThesis\Modules\Intelligence\Domain\Port\TelemetryPortInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlTelemetryAdapter — Infrastructure adapter for recording AI telemetry.
 */
class SqlTelemetryAdapter implements TelemetryPortInterface
{
    private ?DatabaseConnection $db = null;
    private array $inMemoryLogs = [];

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db;
    }

    private function getDb(): ?DatabaseConnection
    {
        if ($this->db === null) {
            try {
                $this->db = DatabaseConnection::getInstance();
            } catch (\Throwable $e) {
                return null;
            }
        }
        return $this->db;
    }

    public function recordTelemetry(array $data): bool
    {
        // Keep in-memory buffer for immediate testing / inspections
        $this->inMemoryLogs[] = $data;

        // Structured logging to stdout / operational error log
        $logPayload = [
            'type'        => 'AI_TELEMETRY',
            'request_id'  => $data['request_id'] ?? 'none',
            'feature'     => $data['feature'] ?? 'unknown',
            'provider'    => $data['provider'] ?? 'unknown',
            'model'       => $data['model'] ?? 'unknown',
            'dim'         => $data['dimension'] ?? 768,
            'tokens'      => $data['input_tokens'] ?? 0,
            'latency_ms'  => $data['total_latency_ms'] ?? 0.0,
            'status'      => $data['status'] ?? 'success',
            'est_cost'    => $data['estimated_cost'] ?? 0.0,
        ];
        error_log(json_encode($logPayload));

        // If ai_telemetry_logs table exists in DB, insert record
        $db = $this->getDb();
        if ($db !== null) {
            try {
                $tableExists = $db->fetchOne("SHOW TABLES LIKE 'ai_telemetry_logs'");
                if ($tableExists) {
                    $sql = "INSERT INTO ai_telemetry_logs 
                            (request_id, feature, provider, model, dimension, input_tokens, provider_latency_ms, vector_search_ms, total_latency_ms, retry_count, status, estimated_cost, content_hash, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    $db->execute($sql, [
                        $data['request_id'],
                        $data['feature'],
                        $data['provider'],
                        $data['model'],
                        $data['dimension'],
                        $data['input_tokens'],
                        $data['provider_latency_ms'],
                        $data['vector_search_ms'],
                        $data['total_latency_ms'],
                        $data['retry_count'],
                        $data['status'],
                        $data['estimated_cost'],
                        $data['content_hash']
                    ]);
                }
            } catch (\Throwable $e) {
                // Non-blocking telemetry failure
                error_log("Telemetry DB write notice: " . $e->getMessage());
            }
        }

        return true;
    }

    public function getInMemoryLogs(): array
    {
        return $this->inMemoryLogs;
    }
}
