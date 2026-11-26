<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Domain;

/**
 * CourseSectionRiskPolicy — Pure Domain policy evaluating advisory operational
 * risk signals for credit-based course project sections.
 *
 * Strict Invariants:
 * - Read-only analytical signal evaluation; zero authoritative academic decisions.
 * - Strictly advisory (`advisory_only = true`, `authority = 'ADVISORY_SIGNAL_ONLY'`).
 * - Observable operational signals only; zero psychological or character claims.
 */
final class CourseSectionRiskPolicy
{
    public const LEVEL_ON_TRACK = 'ON_TRACK';
    public const LEVEL_NEEDS_ATTENTION = 'NEEDS_ATTENTION';
    public const LEVEL_HIGH_RISK = 'HIGH_RISK';

    /**
     * Evaluates operational risk signals for a single course project section.
     *
     * @param array<string, mixed> $sectionStats
     * @return array<string, mixed>
     */
    public static function evaluateSection(array $sectionStats): array
    {
        $sectionId = (int)($sectionStats['section_id'] ?? 0);
        $roundId = (int)($sectionStats['round_id'] ?? 0);
        $sectionCode = (string)($sectionStats['section_code'] ?? '');
        $courseCode = (string)($sectionStats['course_code'] ?? '');
        $courseName = (string)($sectionStats['course_name'] ?? '');
        $roundLabel = (string)($sectionStats['round_label'] ?? '');
        $sectionStatus = (string)($sectionStats['section_status'] ?? 'open');
        $gradingMode = (string)($sectionStats['grading_mode'] ?? 'SUPERVISOR_ONLY');
        $lecturerName = (string)($sectionStats['lecturer_name'] ?? '');

        $enrolledCount = max(0, (int)($sectionStats['enrolled_count'] ?? 0));
        $maxStudents = max(0, (int)($sectionStats['max_students'] ?? 0));
        $activeGroupCount = max(0, (int)($sectionStats['active_group_count'] ?? 0));
        $maxGroups = max(0, (int)($sectionStats['max_groups'] ?? 0));
        $totalRegistrations = max(0, (int)($sectionStats['total_registrations'] ?? 0));
        $pendingRegistrations = max(0, (int)($sectionStats['pending_registrations'] ?? 0));
        $approvedRegistrations = max(0, (int)($sectionStats['approved_registrations'] ?? 0));
        $groupsWithoutReports = max(0, (int)($sectionStats['groups_without_reports'] ?? 0));
        $inactive14dGroups = max(0, (int)($sectionStats['inactive_14d_groups'] ?? 0));
        $ungradedStudents = max(0, (int)($sectionStats['ungraded_students'] ?? 0));

        $enrollmentFillRate = $maxStudents > 0 ? round($enrolledCount / $maxStudents, 4) : null;
        $pendingRegRatio = $totalRegistrations > 0 ? round($pendingRegistrations / $totalRegistrations, 4) : 0.0;
        $noReportRatio = $activeGroupCount > 0 ? round($groupsWithoutReports / $activeGroupCount, 4) : 0.0;
        $inactiveRatio = $activeGroupCount > 0 ? round($inactive14dGroups / $activeGroupCount, 4) : 0.0;
        $ungradedRatio = $approvedRegistrations > 0 ? round($ungradedStudents / $approvedRegistrations, 4) : 0.0;

        $highRiskTriggers = 0;
        $attentionTriggers = 0;
        $reasons = [];

        // 1. Enrollment vs Capacity
        if ($maxStudents > 0 && $enrolledCount > $maxStudents) {
            $highRiskTriggers++;
            $reasons[] = "Sĩ số ghi danh ({$enrolledCount}) vượt định mức lớp ({$maxStudents} SV).";
        } elseif ($maxStudents > 0 && $enrolledCount > 0 && $enrolledCount >= (int)ceil($maxStudents * 0.90)) {
            $attentionTriggers++;
            $reasons[] = "Sĩ số ghi danh tiệm cận trần ({$enrolledCount}/{$maxStudents} SV).";
        } elseif ($sectionStatus === 'open' && $enrolledCount === 0) {
            $attentionTriggers++;
            $reasons[] = 'Lớp học phần đang mở nhưng chưa có sinh viên ghi danh.';
        }

        // 2. Pending Topic Registration Ratio
        if ($totalRegistrations > 0 && $pendingRegistrations > 0) {
            $pct = (int)round($pendingRegRatio * 100);
            if ($pendingRegRatio >= 0.50) {
                $highRiskTriggers++;
                $reasons[] = "Tỷ lệ đăng ký đề tài chờ duyệt cao ({$pendingRegistrations}/{$totalRegistrations} hồ sơ, {$pct}%).";
            } elseif ($pendingRegRatio >= 0.25) {
                $attentionTriggers++;
                $reasons[] = "Còn {$pendingRegistrations}/{$totalRegistrations} hồ sơ đăng ký đề tài đang chờ duyệt ({$pct}%).";
            }
        }

        // 3. Groups with 0 weekly reports / inactive > 14 days
        if ($groupsWithoutReports > 0 && in_array($sectionStatus, ['in_progress', 'closed'], true)) {
            if ($activeGroupCount > 0 && $noReportRatio >= 0.40) {
                $highRiskTriggers++;
            } else {
                $attentionTriggers++;
            }
            $reasons[] = "Có {$groupsWithoutReports} nhóm chưa nộp báo cáo tiến độ tuần nào.";
        }

        if ($inactive14dGroups > 0 && $sectionStatus === 'in_progress') {
            if ($activeGroupCount > 0 && $inactiveRatio >= 0.35) {
                $highRiskTriggers++;
            } else {
                $attentionTriggers++;
            }
            $reasons[] = "Có {$inactive14dGroups} nhóm chưa cập nhật báo cáo tiến độ trong hơn 14 ngày gần nhất.";
        }

        // 4. Ungraded students when section is closed
        if ($sectionStatus === 'closed' && $ungradedStudents > 0) {
            $highRiskTriggers++;
            $reasons[] = "Lớp học phần đã đóng nhưng còn {$ungradedStudents} sinh viên chưa hoàn tất điểm tổng kết.";
        }

        $riskLevel = self::LEVEL_ON_TRACK;
        if ($highRiskTriggers > 0) {
            $riskLevel = self::LEVEL_HIGH_RISK;
        } elseif ($attentionTriggers > 0) {
            $riskLevel = self::LEVEL_NEEDS_ATTENTION;
        }

        if ($reasons === []) {
            $reasons[] = 'Các chỉ số vận hành lớp học phần đang trong ngưỡng bình thường.';
        }

        return [
            'section_id' => $sectionId,
            'round_id' => $roundId,
            'section_code' => $sectionCode,
            'course_code' => $courseCode,
            'course_name' => $courseName,
            'round_label' => $roundLabel,
            'section_status' => $sectionStatus,
            'grading_mode' => $gradingMode,
            'lecturer_name' => $lecturerName,
            'enrolled_count' => $enrolledCount,
            'max_students' => $maxStudents,
            'enrollment_fill_rate' => $enrollmentFillRate,
            'active_group_count' => $activeGroupCount,
            'max_groups' => $maxGroups,
            'total_registrations' => $totalRegistrations,
            'pending_registrations' => $pendingRegistrations,
            'approved_registrations' => $approvedRegistrations,
            'pending_registration_ratio' => $pendingRegRatio,
            'groups_without_reports' => $groupsWithoutReports,
            'inactive_14d_groups' => $inactive14dGroups,
            'no_report_group_ratio' => $noReportRatio,
            'inactive_group_ratio' => $inactiveRatio,
            'ungraded_students' => $ungradedStudents,
            'ungraded_ratio' => $ungradedRatio,
            'risk_level' => $riskLevel,
            'reasons' => $reasons,
            'advisory_only' => true,
            'authority' => 'ADVISORY_SIGNAL_ONLY',
            'method' => 'DETERMINISTIC_OPERATIONAL_RULES',
        ];
    }

    /**
     * Summarizes evaluated section risk cards across a cohort.
     *
     * @param array<int, array<string, mixed>> $evaluatedSections
     * @return array<string, int>
     */
    public static function summarize(array $evaluatedSections): array
    {
        $totalSections = count($evaluatedSections);
        $onTrack = 0;
        $needsAttention = 0;
        $highRisk = 0;
        $totalEnrolled = 0;
        $totalGroups = 0;
        $totalInactive14d = 0;
        $totalUngradedClosed = 0;

        foreach ($evaluatedSections as $sec) {
            $level = (string)($sec['risk_level'] ?? self::LEVEL_ON_TRACK);
            if ($level === self::LEVEL_HIGH_RISK) {
                $highRisk++;
            } elseif ($level === self::LEVEL_NEEDS_ATTENTION) {
                $needsAttention++;
            } else {
                $onTrack++;
            }
            $totalEnrolled += (int)($sec['enrolled_count'] ?? 0);
            $totalGroups += (int)($sec['active_group_count'] ?? 0);
            $totalInactive14d += (int)($sec['inactive_14d_groups'] ?? 0);
            if (($sec['section_status'] ?? '') === 'closed') {
                $totalUngradedClosed += (int)($sec['ungraded_students'] ?? 0);
            }
        }

        return [
            'total_sections' => $totalSections,
            'on_track_count' => $onTrack,
            'needs_attention_count' => $needsAttention,
            'high_risk_count' => $highRisk,
            'total_enrolled' => $totalEnrolled,
            'total_groups' => $totalGroups,
            'total_inactive_14d_groups' => $totalInactive14d,
            'total_ungraded_closed' => $totalUngradedClosed,
        ];
    }
}
