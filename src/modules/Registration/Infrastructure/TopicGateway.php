<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Registration\Domain\TopicGatewayInterface;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;

final class TopicGateway implements TopicGatewayInterface
{
    public function findTopic(int $topicId): ?array
    {
        $topic = TopicBridge::getTopicById($topicId);
        if ($topic === null) {
            return null;
        }
        $type = $topic->getType()->getValue();
        return [
            'id' => (int)$topic->getId(),
            'lecturer_id' => $topic->getLecturerId(),
            'max_slots' => $topic->getMaxSlots(),
            'is_open' => $topic->isOpen(),
            'is_thesis' => $topic->isThesis(),
            'is_course_project' => $type === 'course_project',
            'type' => $type,
            'course_id' => $topic->getCourseId(),
            'section_id' => $topic->getSectionId(),
            'binding_color' => $type === 'thesis' ? 'blue' : ($type === 'internship' ? 'green' : null),
        ];
    }
}
