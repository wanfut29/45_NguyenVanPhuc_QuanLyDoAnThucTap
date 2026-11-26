<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Domain;

/**
 * Persistence port for topic workflows that must update a topic/request and
 * its registration atomically. SQL and transaction mechanics belong to the
 * Infrastructure implementation.
 */
interface TopicWorkflowRepositoryInterface
{
    /** @return array{id:int,student_id?:int,topic_id?:int,lecturer_id?:int,status?:string,start_date?:?string}|null */
    public function findRegistration(int $registrationId): ?array;

    public function hasActiveRegistrationForStudent(int $studentId): bool;

    public function hasActiveRegistrationInSection(int $studentId, int $sectionId): bool;

    public function hasActiveGraduationRegistration(int $studentId): bool;

    public function proposeTopic(
        Topic $topic,
        int $studentId,
        int $lecturerId,
        ?int $roundId = null,
        ?int $sectionId = null,
        ?int $groupId = null,
        ?int $parentRegistrationId = null
    ): int;

    public function approveTopic(Topic $topic, ?int $studentId, ?int $lecturerId): void;

    public function rejectTopic(Topic $topic): void;

    public function approveTopicChange(TopicChangeRequest $request, Topic $branchTopic): int;

    public function saveTransferDecision(TopicTransferRequest $request, bool $moveRegistration): void;
}
