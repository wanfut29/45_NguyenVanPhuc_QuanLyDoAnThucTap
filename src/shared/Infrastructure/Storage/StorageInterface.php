<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Storage;

use SmartThesis\Shared\Domain\StoragePortInterface;

/**
 * StorageInterface — Hợp đồng trừu tượng hóa dịch vụ lưu trữ tệp (File Storage).
 *
 * Cho phép hoán đổi liền mạch giữa lưu trữ cục bộ (Local Storage), Google Drive
 * hoặc các giải pháp Cloud Storage (S3, MinIO, GCS) mà không thay đổi Domain/Application code.
 */
interface StorageInterface extends StoragePortInterface
{
}
