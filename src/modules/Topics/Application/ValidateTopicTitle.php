<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;

/**
 * ValidateTopicTitle — Use Case: Kiểm tra tính hợp lệ và chống trùng lặp tiêu đề đề tài.
 */
class ValidateTopicTitle
{
    private TopicRepositoryInterface $topicRepository;

    public function __construct(TopicRepositoryInterface $topicRepository)
    {
        $this->topicRepository = $topicRepository;
    }

    /**
     * Kiểm tra trùng lặp tiêu đề đề tài (Exact match & Fuzzy match).
     */
    public function checkDuplication(string $title, int $yearsLookback = 5): array
    {
        return $this->topicRepository->checkTitleDuplication($title, $yearsLookback);
    }

    /**
     * Xác định màu bìa dựa trên loại đề tài.
     */
    public function getRequiredBindingColor(string $topicType): string
    {
        return $topicType === 'thesis' ? 'blue' : 'green';
    }
}
