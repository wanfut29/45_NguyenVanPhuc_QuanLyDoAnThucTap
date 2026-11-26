<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Presentation;

use PDO;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Application\AnalyzeProjectHealth;
use SmartThesis\Modules\Intelligence\Domain\Port\ProjectHealthSourceInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Persistence\SqlProjectHealthSource;

/**
 * ProjectHealthBridge — Presentation Facade for Project Health & Student Development Intelligence.
 */
class ProjectHealthBridge
{
    private AnalyzeProjectHealth $useCase;

    public function __construct(
        ?AnalyzeProjectHealth $useCase = null,
        ?ProjectHealthSourceInterface $source = null,
        ?PDO $pdo = null
    ) {
        if ($useCase !== null) {
            $this->useCase = $useCase;
            return;
        }

        $healthSource = $source ?? new SqlProjectHealthSource($pdo);
        $this->useCase = new AnalyzeProjectHealth($healthSource);
    }

    /**
     * Analyzes project health and student development for an authorized actor and student.
     * 
     * @param UserIdentity $actor Authenticated actor
     * @param int $targetStudentId Target student ID
     * @param string|null $preferredTrack Optional track ('THESIS_TRACK' or 'INTERNSHIP_TRACK')
     * @return array{
     *   success: bool,
     *   code: string,
     *   message: string,
     *   assessment: ?array<string, mixed>
     * }
     */
    public function analyzeProjectHealth(
        UserIdentity $actor,
        int $targetStudentId,
        ?string $preferredTrack = null
    ): array {
        return $this->useCase->execute($actor, $targetStudentId, $preferredTrack);
    }
}
