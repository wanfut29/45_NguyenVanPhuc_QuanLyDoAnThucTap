<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Domain;

/**
 * StoragePortInterface — Hợp đồng trừu tượng hóa dịch vụ lưu trữ tệp (File Storage Port).
 *
 * Cho phép Application và Domain tương tác với hệ thống lưu trữ tệp tin
 * mà không phụ thuộc vào tầng Infrastructure cụ thể (Local, S3, Drive, v.v.).
 */
interface StoragePortInterface
{
    /**
     * Lưu trữ nội dung tệp vào hệ thống lưu trữ.
     *
     * @param string $path Đường dẫn logic hoặc tên tệp
     * @param string $content Nội dung nhị phân của tệp
     * @return string Định danh (Identifier) hoặc đường dẫn lưu trữ
     */
    public function store(string $path, string $content): string;

    /**
     * Đọc nội dung tệp dựa trên định danh.
     *
     * @param string $identifier Định danh hoặc đường dẫn tệp
     * @return string|null Nội dung tệp hoặc null nếu không tìm thấy
     */
    public function get(string $identifier): ?string;

    /**
     * Kiểm tra tệp có tồn tại trong hệ thống lưu trữ hay không.
     */
    public function exists(string $identifier): bool;

    /**
     * Xóa tệp khỏi hệ thống lưu trữ.
     */
    public function delete(string $identifier): bool;

    /**
     * Lấy URL truy cập hoặc đường dẫn hiển thị của tệp.
     */
    public function getUrl(string $identifier): string;
}
