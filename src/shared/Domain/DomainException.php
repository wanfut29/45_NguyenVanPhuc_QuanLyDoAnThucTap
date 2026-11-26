<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Domain;

use Exception;
use Throwable;

/**
 * DomainException — Lớp ngoại lệ nghiệp vụ chuẩn mực cho miền lõi (Domain Layer).
 *
 * Được ném ra khi vi phạm các quy tắc nghiệp vụ (Business Invariants),
 * thay vì sử dụng các ngoại lệ hệ thống hoặc thông báo lỗi không kiểm soát.
 */
class DomainException extends Exception
{
    protected ?string $errorCode;
    protected array $context;

    public function __construct(string $message = "", string $errorCode = "DOMAIN_ERROR", int $code = 400, ?Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous);
        $this->errorCode = $errorCode;
        $this->context = $context;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode ?? "DOMAIN_ERROR";
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public static function withMessage(string $message, string $errorCode = "DOMAIN_ERROR", array $context = []): self
    {
        return new self($message, $errorCode, 400, null, $context);
    }
}
