<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Application;

use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;

/**
 * SearchTopics — Use Case: Tìm kiếm, lọc và phân trang kho đề tài mở.
 */
class SearchTopics
{
    private TopicRepositoryInterface $topicRepository;

    public function __construct(TopicRepositoryInterface $topicRepository)
    {
        $this->topicRepository = $topicRepository;
    }

    public function execute(int $page = 1, int $limit = 10, ?string $type = null, ?string $query = null): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $total = $this->topicRepository->countOpenTopics($type, $query);
        $items = $this->topicRepository->findOpenTopics($limit, $offset, $type, $query);
        $totalPages = (int)ceil($total / $limit);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => $totalPages,
        ];
    }
}
