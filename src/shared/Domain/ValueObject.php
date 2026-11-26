<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Domain;

/**
 * ValueObject — Đối tượng giá trị bất biến (Immutable Value Object).
 *
 * Trong DDD, hai Value Object bằng nhau khi toàn bộ giá trị các thuộc tính của chúng bằng nhau,
 * chứ không so sánh theo định danh (ID) như Entity.
 */
abstract class ValueObject
{
    /**
     * So sánh đẳng thức giữa hai Value Object.
     */
    abstract public function equals(ValueObject $other): bool;

    /**
     * Chuyển đổi thành mảng biểu diễn giá trị.
     */
    abstract public function toArray(): array;

    /**
     * Biểu diễn dạng chuỗi của Value Object.
     */
    public function __toString(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
