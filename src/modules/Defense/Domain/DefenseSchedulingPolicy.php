<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

final class DefenseSchedulingPolicy
{
    private const CNTT_FACULTY_ALIASES = [
        'khoa công nghệ thông tin',
        'công nghệ thông tin',
        'cntt',
        'khoa cntt',
    ];

    private const DEPARTMENT_SYNONYM_GROUPS = [
        ['ktpm', 'kỹ thuật phần mềm', 'bộ môn kỹ thuật phần mềm'],
        ['httt', 'hệ thống thông tin', 'bộ môn hệ thống thông tin'],
        ['khmt', 'khoa học máy tính', 'bộ môn khoa học máy tính'],
        ['mmt', 'mạng máy tính', 'mạng máy tính và truyền thông'],
        ['attt', 'an toàn thông tin'],
        ['khdl', 'khoa học dữ liệu'],
        ['dtvt', 'đtvt', 'điện tử viễn thông', 'kỹ thuật điện tử viễn thông'],
    ];

    public static function isAuthorized(array $roles): bool
    {
        foreach ($roles as $role) {
            if (in_array(strtolower((string)$role), ['secretary', 'admin', 'dean'], true)) {
                return true;
            }
        }
        return false;
    }

    public static function normalizeDepartment(?string $department): string
    {
        $trimmed = trim((string)($department ?? ''));
        if ($trimmed === '') {
            return '';
        }
        $collapsed = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;
        return mb_strtolower($collapsed, 'UTF-8');
    }

    /**
     * Returns normalized department variants accessible to a Dean, or null when the Dean record has no department scope.
     *
     * @return string[]|null
     */
    public static function allowedDepartmentVariants(?string $deanDepartment): ?array
    {
        $dean = self::normalizeDepartment($deanDepartment);
        if ($dean === '') {
            return null;
        }

        if (in_array($dean, self::CNTT_FACULTY_ALIASES, true)) {
            $variants = self::CNTT_FACULTY_ALIASES;
            foreach (self::DEPARTMENT_SYNONYM_GROUPS as $group) {
                if ($group[0] === 'dtvt') {
                    continue;
                }
                $variants = array_merge($variants, $group);
            }
            return array_values(array_unique($variants));
        }

        foreach (self::DEPARTMENT_SYNONYM_GROUPS as $group) {
            if (in_array($dean, $group, true)) {
                return $group;
            }
        }

        return [$dean];
    }

    public static function canDeanAccessDepartment(?string $deanDepartment, ?string $targetDepartment): bool
    {
        $allowed = self::allowedDepartmentVariants($deanDepartment);
        if ($allowed === null) {
            return true;
        }

        $target = self::normalizeDepartment($targetDepartment);
        if ($target === '') {
            return false;
        }

        return in_array($target, $allowed, true);
    }
}
