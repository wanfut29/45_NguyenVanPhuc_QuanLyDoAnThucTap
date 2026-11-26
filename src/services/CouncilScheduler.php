<?php

declare(strict_types=1);

require_once __DIR__ . '/../modules/Defense/Domain/CspSchedulePlanner.php';
require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Defense\Domain\CspSchedulePlanner;
use SmartThesis\Modules\Defense\Domain\CspSchedulerInterface;
use SmartThesis\Modules\Defense\Infrastructure\CspSchedulerAdapter;
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;

/** @deprecated Thin compatibility adapter; Defense owns all scheduling rules. */
final class CouncilScheduler
{
    public function __construct(
        private ?CspSchedulerInterface $scheduler = null,
        private ?CspSchedulePlanner $planner = null
    ) {
        $this->planner ??= new CspSchedulePlanner();
    }

    public function autoSchedule(array $regIds = [], array $lecturerIds = [], array $rooms = [], array $config = []): array
    {
        $items = ($this->scheduler ?? new CspSchedulerAdapter())->autoSchedule($regIds, $lecturerIds, $rooms, $config);
        return $this->toLegacy($items);
    }

    /** Compatibility for the historical CLI unit harness; planning remains canonical Domain logic. */
    public function schedule(array $registrationIds, array $lecturerIds, array $rooms): array
    {
        $supervisors = [];
        foreach ($registrationIds as $registrationId) {
            $row = function_exists('fetchOne') ? fetchOne('SELECT lecturer_id FROM registrations WHERE id = ?', [$registrationId]) : null;
            $supervisors[(int)$registrationId] = (int)($row['lecturer_id'] ?? 0);
        }
        return $this->toLegacy($this->planner->plan($registrationIds, $lecturerIds, $rooms, $supervisors));
    }

    public function saveSchedule(array $schedule, array $roles = []): bool
    {
        if ($roles === [] && function_exists('currentRole') && currentRole() !== null) {
            $roles = [(string)currentRole()];
        }

        $items = [];
        foreach ($schedule as $row) {
            if (isset($row['defenses'])) {
                foreach ((array)$row['defenses'] as $defense) {
                    $items[] = [
                        'registration_id' => $defense['registration_id'] ?? 0,
                        'defense_date'    => ($row['defense_date'] ?? '') . ' ' . ($defense['start_time'] ?? ''),
                        'location'        => $row['room'] ?? '',
                        'start_time'      => $defense['start_time'] ?? null,
                        'end_time'        => $defense['end_time'] ?? null,
                        'members'         => $row['members'] ?? [],
                    ];
                }
            } else {
                $legacyMembers = (array)($row['members'] ?? $row['council_members'] ?? []);
                if (array_is_list($legacyMembers)) {
                    $roleNames = ['Chủ tịch', 'Thư ký', 'Phản biện'];
                    $legacyMembers = array_slice($legacyMembers, 0, 3);
                    $legacyMembers = array_combine(array_map('intval', $legacyMembers), $roleNames) ?: [];
                }
                $scheduledAt = (string)($row['defense_date'] ?? $row['scheduled_at'] ?? $row['slot'] ?? '');
                $items[] = [
                    'registration_id' => (int)($row['registration_id'] ?? 0),
                    'defense_date'    => $scheduledAt,
                    'location'        => (string)($row['location'] ?? $row['room'] ?? ''),
                    'start_time'      => $row['start_time'] ?? (strlen($scheduledAt) >= 19 ? substr($scheduledAt, 11, 8) : null),
                    'end_time'        => $row['end_time'] ?? null,
                    'members'         => $legacyMembers,
                ];
            }
        }
        return DefenseBridge::persistScheduledDefenses($items, $roles)->isSuccess();
    }

    private function toLegacy(array $items): array
    {
        return array_map(static fn (array $item): array => [
            'registration_id' => (int)$item['registration_id'],
            'council_members' => array_map('intval', array_keys((array)$item['members'])),
            'members'         => array_map('intval', array_keys((array)$item['members'])),
            'room'            => (string)$item['room'],
            'scheduled_at'    => (string)$item['defense_date'],
            'slot'            => (string)$item['defense_date'],
        ], $items);
    }
}
