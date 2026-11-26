<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;

/**
 * TopicValidationService — Legacy Adapter (Milestone 4 Strangler Fig).
 *
 * Lớp chuyển tiếp duy trì tương thích ngược 100% cho toàn bộ caller kế thừa,
 * ủy quyền xử lý kiểm tra tính hợp lệ và chống trùng lặp tiêu đề đề tài cho TopicBridge.
 *
 * TUYỆT ĐỐI KHÔNG XÓA tệp này khi còn mã nguồn kế thừa gọi trực tiếp.
 */
class TopicValidationService
{
    private ?PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    /**
     * Kiểm tra trùng lặp tiêu đề đề tài (Exact match & Fuzzy keyword match).
     *
     * @param string $title Tiêu đề đề tài mới
     * @param int $yearsLookback Số năm kiểm tra ngược lại (mặc định 5 năm)
     * @return array ['is_duplicate' => bool, 'type' => string, 'matches' => array]
     */
    public function checkTitleDuplication(string $title, int $yearsLookback = 5): array
    {
        return TopicBridge::checkTitleDuplication($title, $yearsLookback);
    }

    /**
     * Xác định màu bìa dựa trên loại đề tài
     */
    public function getRequiredBindingColor(string $topicType): string
    {
        return TopicBridge::getRequiredBindingColor($topicType);
    }
}
