<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\ProjectGroupRepositoryInterface;

/**
 * ResolveStudentWorkspace — Use Case: Xác định danh sách workspace học tập & workspace đang chọn của sinh viên.
 */
final class ResolveStudentWorkspace
{
    public function __construct(
        private readonly ProjectGroupRepositoryInterface $groupRepo
    ) {
    }

    /**
     * @return array{active: ?array<string, mixed>, workspaces: array<int, array<string, mixed>>}
     */
    public function execute(
        int $studentId,
        ?int $requestedRegId = null,
        ?int $requestedSectionId = null,
        ?int $sessionRegId = null,
        ?int $sessionSectionId = null,
        ?string $requestedWorkspaceKey = null,
        ?string $sessionWorkspaceKey = null
    ): array {
        if ($studentId <= 0) {
            return ['active' => null, 'workspaces' => []];
        }

        $workspaces = $this->groupRepo->listStudentWorkspaces($studentId);
        if ($workspaces === []) {
            return ['active' => null, 'workspaces' => []];
        }

        $active = null;

        if ($requestedWorkspaceKey !== null && $requestedWorkspaceKey !== '') {
            $active = $this->findByWorkspaceKey($workspaces, $requestedWorkspaceKey);
        }

        if ($active === null && $requestedRegId !== null && $requestedRegId > 0) {
            $active = $this->findByRegistrationId($workspaces, $requestedRegId);
        }

        if ($active === null && $requestedSectionId !== null && $requestedSectionId > 0) {
            $active = $this->findBySectionId($workspaces, $requestedSectionId);
        }

        if ($active === null && $sessionWorkspaceKey !== null && $sessionWorkspaceKey !== '') {
            $active = $this->findByWorkspaceKey($workspaces, $sessionWorkspaceKey);
        }

        if ($active === null && $sessionRegId !== null && $sessionRegId > 0) {
            $active = $this->findByRegistrationId($workspaces, $sessionRegId);
        }

        if ($active === null && $sessionSectionId !== null && $sessionSectionId > 0) {
            $active = $this->findBySectionId($workspaces, $sessionSectionId);
        }

        if ($active === null) {
            $active = $workspaces[0];
        }

        return [
            'active' => $active,
            'workspaces' => $workspaces,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $workspaces
     * @return ?array<string, mixed>
     */
    private function findByWorkspaceKey(array $workspaces, string $workspaceKey): ?array
    {
        foreach ($workspaces as $workspace) {
            if (isset($workspace['workspace_key']) && (string)$workspace['workspace_key'] === $workspaceKey) {
                return $workspace;
            }
        }
        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $workspaces
     * @return ?array<string, mixed>
     */
    private function findByRegistrationId(array $workspaces, int $registrationId): ?array
    {
        foreach ($workspaces as $workspace) {
            if (isset($workspace['registration_id']) && (int)$workspace['registration_id'] === $registrationId) {
                return $workspace;
            }
        }
        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $workspaces
     * @return ?array<string, mixed>
     */
    private function findBySectionId(array $workspaces, int $sectionId): ?array
    {
        foreach ($workspaces as $workspace) {
            if (isset($workspace['section_id']) && (int)$workspace['section_id'] === $sectionId) {
                return $workspace;
            }
        }
        return null;
    }
}
