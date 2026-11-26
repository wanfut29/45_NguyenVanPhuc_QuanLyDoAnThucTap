<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Domain;

/**
 * Result — Lớp bao gói kết quả xử lý nghiệp vụ (Operation Result Monad).
 *
 * Giúp các Use Case và Service trả về kết quả thành công hoặc thất bại một cách tường minh,
 * hạn chế việc bắt exception cho luồng xử lý thông thường.
 */
final class Result
{
    private bool $success;
    private mixed $data;
    private ?string $error;
    private ?string $errorCode;

    private function __construct(bool $success, mixed $data = null, ?string $error = null, ?string $errorCode = null)
    {
        $this->success = $success;
        $this->data = $data;
        $this->error = $error;
        $this->errorCode = $errorCode;
    }

    public static function success(mixed $data = null): self
    {
        return new self(true, $data, null, null);
    }

    public static function failure(string $error, ?string $errorCode = null, mixed $data = null): self
    {
        return new self(false, $data, $error, $errorCode);
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function getMessage(): string
    {
        if ($this->error !== null) {
            return $this->error;
        }
        if (is_array($this->data) && isset($this->data['message'])) {
            return (string)$this->data['message'];
        }
        return '';
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function toArray(): array
    {
        if ($this->success) {
            return [
                'success' => true,
                'data' => $this->data,
            ];
        }

        return [
            'success' => false,
            'error' => $this->error,
            'error_code' => $this->errorCode,
            'data' => $this->data,
        ];
    }
}
