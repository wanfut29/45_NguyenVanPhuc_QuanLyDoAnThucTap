<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

use DomainException;

/** Pure, deterministic planner shared by every Defense scheduling adapter. */
final class CspSchedulePlanner
{
    /**
     * @param int[] $registrationIds
     * @param int[] $lecturerIds
     * @param string[] $rooms
     * @param array<int,int> $supervisorByRegistration
     * @return array<int,array<string,mixed>>
     */
    public function plan(
        array $registrationIds,
        array $lecturerIds,
        array $rooms,
        array $supervisorByRegistration,
        array $config = []
    ): array {
        $registrationIds = array_values(array_unique(array_filter(array_map('intval', $registrationIds), fn (int $id): bool => $id > 0)));
        $lecturerIds = array_values(array_unique(array_filter(array_map('intval', $lecturerIds), fn (int $id): bool => $id > 0)));
        if ($registrationIds === []) {
            return [];
        }
        if (count($lecturerIds) < 3) {
            throw new DomainException('Không đủ giảng viên hoạt động (tối thiểu 3) để thành lập hội đồng.');
        }

        $rooms = $rooms !== [] ? array_values(array_filter(array_map(static fn ($r): string => trim((string)$r), $rooms), static fn (string $r): bool => $r !== '')) : ['Phòng 701 (K.CNTT)', 'Phòng 702 (K.CNTT)', 'Phòng Lab 1'];
        if ($rooms === []) {
            $rooms = ['Phòng 701 (K.CNTT)', 'Phòng 702 (K.CNTT)', 'Phòng Lab 1'];
        }
        $days = $config['days'] ?? [date('Y-m-d', strtotime('+7 days')), date('Y-m-d', strtotime('+8 days'))];
        $timeSlots = $config['timeSlots'] ?? [
            'Sáng' => [['07:30', '08:15'], ['08:15', '09:00'], ['09:00', '09:45'], ['09:45', '10:30']],
            'Chiều' => [['13:30', '14:15'], ['14:15', '15:00'], ['15:00', '15:45'], ['15:45', '16:30']],
        ];

        $parsedOccupied = $this->parseOccupiedDefenses((array)($config['occupiedDefenses'] ?? []));

        $result = [];
        $lecturerOccupied = [];
        $roomOccupied = [];
        $index = 0;
        $totalRegistrations = count($registrationIds);

        foreach ($days as $day) {
            $dayStr = trim((string)$day);
            if ($dayStr === '') {
                continue;
            }
            foreach (array_keys($timeSlots) as $session) {
                foreach ($rooms as $room) {
                    if ($index >= $totalRegistrations) {
                        break 3;
                    }

                    $roomNorm = mb_strtolower(trim((string)$room), 'UTF-8');
                    $freeSlots = [];
                    foreach ((array)$timeSlots[$session] as $slot) {
                        if (!is_array($slot) || count($slot) < 2) {
                            throw new DomainException('Cấu hình khung giờ bảo vệ không hợp lệ.');
                        }
                        $slotStart = self::normalizeTime((string)$slot[0]);
                        $slotEnd = self::normalizeTime((string)$slot[1]);
                        $candStartTs = strtotime($dayStr . ' ' . $slotStart);
                        $candEndTs = strtotime($dayStr . ' ' . $slotEnd);
                        if ($candStartTs === false || $candEndTs === false || $candEndTs <= $candStartTs) {
                            throw new DomainException('Cấu hình khung giờ bảo vệ không hợp lệ.');
                        }
                        if ($this->isRoomOccupied($roomNorm, $candStartTs, $candEndTs, $parsedOccupied)) {
                            continue;
                        }
                        $roomKey = $dayStr . '|' . $roomNorm . '|' . $slotStart;
                        if (isset($roomOccupied[$roomKey])) {
                            continue;
                        }
                        $freeSlots[] = [
                            'start'   => $slotStart,
                            'end'     => $slotEnd,
                            'startTs' => $candStartTs,
                            'endTs'   => $candEndTs,
                        ];
                    }

                    if ($freeSlots === []) {
                        continue;
                    }

                    // Keep only slots where at least 3 session-available lecturers have no DB overlap.
                    $usableSlots = [];
                    foreach ($freeSlots as $fs) {
                        $slotAvailable = array_filter(
                            $lecturerIds,
                            fn (int $id): bool => !isset($lecturerOccupied[$dayStr][(string)$session][$id])
                                && !$this->isLecturerBusy($id, $fs['startTs'], $fs['endTs'], $parsedOccupied)
                        );
                        if (count($slotAvailable) >= 3) {
                            $usableSlots[] = $fs;
                        }
                    }

                    if ($usableSlots === []) {
                        continue;
                    }

                    $remaining = $totalRegistrations - $index;
                    $maxBatch = min(4, count($usableSlots), $remaining);
                    $chosenSlots = [];
                    $committeeIds = [];

                    for ($trySize = $maxBatch; $trySize >= 1; $trySize--) {
                        $tryBatch = array_slice($registrationIds, $index, $trySize);
                        $trySlots = array_slice($usableSlots, 0, $trySize);
                        $supervisors = [];
                        foreach ($tryBatch as $registrationId) {
                            $supervisor = (int)($supervisorByRegistration[$registrationId] ?? 0);
                            if ($supervisor > 0) {
                                $supervisors[$supervisor] = true;
                            }
                        }
                        $available = array_values(array_filter(
                            $lecturerIds,
                            function (int $id) use ($supervisors, $lecturerOccupied, $dayStr, $session, $trySlots, $parsedOccupied): bool {
                                if (isset($supervisors[$id]) || isset($lecturerOccupied[$dayStr][(string)$session][$id])) {
                                    return false;
                                }
                                foreach ($trySlots as $ts) {
                                    if ($this->isLecturerBusy($id, $ts['startTs'], $ts['endTs'], $parsedOccupied)) {
                                        return false;
                                    }
                                }
                                return true;
                            }
                        ));
                        if (count($available) >= 3) {
                            $chosenSlots = $trySlots;
                            $committeeIds = array_slice($available, 0, 3);
                            break;
                        }
                    }

                    if ($chosenSlots === [] || count($committeeIds) < 3) {
                        continue;
                    }

                    $roles = ['Chủ tịch', 'Thư ký', 'Phản biện'];
                    $members = [];
                    foreach ($committeeIds as $memberIndex => $lecturerId) {
                        $members[$lecturerId] = $roles[$memberIndex];
                        $lecturerOccupied[$dayStr][(string)$session][$lecturerId] = true;
                    }

                    $batch = array_slice($registrationIds, $index, count($chosenSlots));
                    foreach ($batch as $batchIndex => $registrationId) {
                        $slot = $chosenSlots[$batchIndex];
                        $roomKey = $dayStr . '|' . $roomNorm . '|' . $slot['start'];
                        if (isset($roomOccupied[$roomKey])) {
                            throw new DomainException('Phát hiện xung đột phòng và khung giờ bảo vệ.');
                        }
                        $roomOccupied[$roomKey] = true;
                        $parsedOccupied[] = [
                            'roomNorm'    => $roomNorm,
                            'startTs'     => $slot['startTs'],
                            'endTs'       => $slot['endTs'],
                            'lecturerIds' => array_fill_keys($committeeIds, true),
                        ];
                        $result[] = [
                            'registration_id' => $registrationId,
                            'defense_date'    => $dayStr . ' ' . $slot['start'],
                            'location'        => (string)$room,
                            'start_time'      => $slot['start'],
                            'end_time'        => $slot['end'],
                            'members'         => $members,
                            'room'            => (string)$room,
                            'day'             => $dayStr,
                            'session'         => (string)$session,
                        ];
                        $index++;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * @param array<int,array<string,mixed>> $occupiedDefenses
     * @return array<int,array{roomNorm:string,startTs:int,endTs:int,lecturerIds:array<int,bool>}>
     */
    private function parseOccupiedDefenses(array $occupiedDefenses): array
    {
        $parsed = [];
        foreach ($occupiedDefenses as $occ) {
            if (!is_array($occ)) {
                continue;
            }
            $dateStr = trim((string)($occ['defense_date'] ?? ''));
            if ($dateStr === '') {
                continue;
            }
            $baseTs = strtotime($dateStr);
            if ($baseTs === false) {
                continue;
            }
            $dayOnly = date('Y-m-d', $baseTs);
            $startRaw = trim((string)($occ['start_time'] ?? ''));
            $endRaw = trim((string)($occ['end_time'] ?? ''));

            $startTs = $startRaw !== '' ? (strtotime($dayOnly . ' ' . self::normalizeTime($startRaw)) ?: $baseTs) : $baseTs;
            $endTs = $endRaw !== '' ? (strtotime($dayOnly . ' ' . self::normalizeTime($endRaw)) ?: ($startTs + 3600)) : ($startTs + 3600);
            if ($endTs <= $startTs) {
                $endTs = $startTs + 3600;
            }

            $lecturerMap = [];
            foreach ((array)($occ['lecturer_ids'] ?? []) as $lid) {
                $intId = (int)$lid;
                if ($intId > 0) {
                    $lecturerMap[$intId] = true;
                }
            }

            $parsed[] = [
                'roomNorm'    => mb_strtolower(trim((string)($occ['room'] ?? $occ['location'] ?? '')), 'UTF-8'),
                'startTs'     => $startTs,
                'endTs'       => $endTs,
                'lecturerIds' => $lecturerMap,
            ];
        }
        return $parsed;
    }

    /**
     * @param array<int,array{roomNorm:string,startTs:int,endTs:int,lecturerIds:array<int,bool>}> $parsedOccupied
     */
    private function isRoomOccupied(string $roomNorm, int $startTs, int $endTs, array $parsedOccupied): bool
    {
        foreach ($parsedOccupied as $occ) {
            if ($occ['roomNorm'] === $roomNorm && $occ['startTs'] < $endTs && $occ['endTs'] > $startTs) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int,array{roomNorm:string,startTs:int,endTs:int,lecturerIds:array<int,bool>}> $parsedOccupied
     */
    private function isLecturerBusy(int $lecturerId, int $startTs, int $endTs, array $parsedOccupied): bool
    {
        foreach ($parsedOccupied as $occ) {
            if (isset($occ['lecturerIds'][$lecturerId]) && $occ['startTs'] < $endTs && $occ['endTs'] > $startTs) {
                return true;
            }
        }
        return false;
    }

    private static function normalizeTime(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed . ':00';
        }
        return $trimmed;
    }
}
