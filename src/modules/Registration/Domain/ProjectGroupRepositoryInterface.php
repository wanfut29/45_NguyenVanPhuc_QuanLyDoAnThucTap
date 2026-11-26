<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

/**
 * ProjectGroupRepositoryInterface — Cổng lưu trữ cho Nhóm đồ án học phần và Workspace sinh viên.
 */
interface ProjectGroupRepositoryInterface
{
    public function findGroupById(int $groupId): ?ProjectGroup;

    public function findGroupByIdForUpdate(int $groupId): ?ProjectGroup;

    public function findGroupByJoinCode(int $sectionId, string $joinCode): ?ProjectGroup;

    public function findGroupByJoinCodeForUpdate(int $sectionId, string $joinCode): ?ProjectGroup;

    public function findActiveGroupForStudentInSection(int $studentId, int $sectionId): ?ProjectGroup;

    /**
     * @return ProjectGroupMember[]
     */
    public function findActiveMembers(int $groupId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveMemberDetails(int $groupId): array;

    public function countActiveMembers(int $groupId): int;

    public function countActiveMembersForUpdate(int $groupId): int;

    public function countGroupsInSectionForUpdate(int $sectionId): int;

    public function nextGroupCodeForSection(int $sectionId): string;

    public function saveGroup(ProjectGroup $group): int;

    public function addOrReactivateMember(int $groupId, int $sectionId, int $studentId, string $role = 'member'): void;

    public function markMemberLeft(int $groupId, int $studentId): void;

    public function updateGroupStatusAndTopic(int $groupId, string $status, ?int $topicId): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSectionGroups(int $sectionId): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStudentWorkspaces(int $studentId): array;
}
