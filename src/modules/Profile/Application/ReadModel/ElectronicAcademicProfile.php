<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Application\ReadModel;
final readonly class ElectronicAcademicProfile {
    public function __construct(private int $studentId,private string $projection,private array $sections,private array $metadata) {}
    public function studentId(): int { return $this->studentId; }
    public function projection(): string { return $this->projection; }
    public function sections(): array { return $this->sections; }
    public function metadata(): array { return $this->metadata; }
    public function toArray(): array { return ['student_id'=>$this->studentId,'projection'=>$this->projection,'sections'=>$this->sections,'metadata'=>$this->metadata]; }
}
