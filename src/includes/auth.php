<?php
/**
 * src/includes/auth.php — Legacy Authentication & Authorization Bridge (Milestone 2)
 *
 * Cung cấp cầu nối tương thích ngược 100% cho 83 tệp mã nguồn legacy,
 * ủy quyền toàn bộ chức năng Identity, Session, Authentication và Authorization cho:
 *   SmartThesis\Modules\Identity\Presentation\IdentityBridge
 *
 * TUYỆT ĐỐI KHÔNG XÓA tệp này khi còn các tệp legacy gọi trực tiếp.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/helpers/RoundHelper.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

// 1. TỰ ĐỘNG NHẬN DIỆN ĐƯỜNG DẪN GỐC (Hỗ trợ cả Docker root / và XAMPP /ThesisWeb)
if (!defined('BASE_URL')) {
    $envBase = env('BASE_URL', null);
    if ($envBase !== null) {
        define('BASE_URL', rtrim($envBase, '/'));
    } else {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (str_contains($uri, '/ThesisWeb') || str_contains($script, '/ThesisWeb')) {
            define('BASE_URL', '/ThesisWeb');
        } else {
            define('BASE_URL', '');
        }
    }
}
if (!defined('LOGIN_PAGE')) {
    define('LOGIN_PAGE', (BASE_URL !== '' ? BASE_URL : '') . '/login.php');
}

// 2. DUY TRÌ HẰNG SỐ ROLES & PERMISSIONS CHO TƯƠNG THÍCH NGƯỢC
if (!defined('ROLES')) {
    define('ROLES', Role::ROLES_MAP);
}
if (!defined('ROLE_PERMISSIONS')) {
    define('ROLE_PERMISSIONS', Role::PERMISSIONS_MAP);
}

// Khởi động session an toàn qua SessionManager
SessionManager::start();

// 3. CÁC HÀM XÁC THỰC & PHÂN QUYỀN ỦY QUYỀN CHO IDENTITYBRIDGE
if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return IdentityBridge::can($permission);
    }
}

if (!function_exists('requirePermission')) {
    function requirePermission(string $permission): void
    {
        IdentityBridge::requirePermission($permission);
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool
    {
        return IdentityBridge::isLoggedIn();
    }
}

if (!function_exists('currentUser')) {
    function currentUser(): ?int
    {
        return IdentityBridge::currentUser();
    }
}

if (!function_exists('currentRole')) {
    function currentRole(): ?string
    {
        return IdentityBridge::currentRole();
    }
}

if (!function_exists('currentName')) {
    function currentName(): string
    {
        return IdentityBridge::currentName();
    }
}

if (!function_exists('checkLogin')) {
    function checkLogin(): void
    {
        IdentityBridge::checkLogin();
    }
}

if (!function_exists('hasRole')) {
    function hasRole(string|array $roles): bool
    {
        return IdentityBridge::hasRole($roles);
    }
}

if (!function_exists('hasPermission')) {
    function hasPermission(string $permission): bool
    {
        return can($permission);
    }
}

if (!function_exists('checkRole')) {
    function checkRole(string|array $required_role): void
    {
        IdentityBridge::checkRole($required_role);
    }
}

if (!function_exists('checkRoles')) {
    function checkRoles(array $required_roles): void
    {
        IdentityBridge::checkRoles($required_roles);
    }
}

// 4. TIỆN ÍCH FLASH & REDIRECT
if (!function_exists('setFlash')) {
    function setFlash(string $key, mixed $value): void
    {
        IdentityBridge::setFlash($key, $value);
    }
}

if (!function_exists('getFlash')) {
    function getFlash(string $key): mixed
    {
        return IdentityBridge::getFlash($key);
    }
}

if (!function_exists('hasFlash')) {
    function hasFlash(string $key): bool
    {
        return IdentityBridge::hasFlash($key);
    }
}

if (!function_exists('htmlE')) {
    function htmlE($text): string
    {
        return htmlspecialchars((string)($text ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('formatSemesterLabel')) {
    function formatSemesterLabel(?string $semester, bool $short = false): string
    {
        $raw = trim((string)($semester ?? ''));
        if ($raw === '') {
            return '';
        }
        $upper = strtoupper($raw);
        if (in_array($upper, ['HK_HE', 'HE', 'HÈ', 'HK_HÈ'], true)) {
            return $short ? 'HK Hè' : 'Học kỳ Hè';
        }
        if ($upper === 'HK1' || $raw === '1') {
            return $short ? 'HK1' : 'Học kỳ 1';
        }
        if ($upper === 'HK2' || $raw === '2') {
            return $short ? 'HK2' : 'Học kỳ 2';
        }
        if ($upper === 'HK3' || $raw === '3') {
            return $short ? 'HK3' : 'Học kỳ 3';
        }
        if (str_starts_with($upper, 'HK')) {
            return $short ? $raw : ('Học kỳ ' . ltrim(substr($raw, 2), '_ '));
        }
        return $short ? ('HK ' . $raw) : ('Học kỳ ' . $raw);
    }
}

if (!function_exists('formatAcademicName')) {
    function formatAcademicName(?string $rank, ?string $fullName): string
    {
        $cleanName = trim((string)($fullName ?? ''));
        $cleanRank = trim((string)($rank ?? ''));
        if ($cleanRank === '' || $cleanName === '') {
            return $cleanName;
        }
        $normRank = rtrim($cleanRank, '. ');
        if (
            stripos($cleanName, $normRank) === 0
            || preg_match('/^(GS(\.TS)?|PGS(\.TS)?|TS|ThS|CN|KS|GV)\.?\s/iu', $cleanName) === 1
        ) {
            return $cleanName;
        }
        return $normRank . '. ' . $cleanName;
    }
}

if (!function_exists('safeId')) {
    function safeId($id): int
    {
        return (int)$id;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

// 5. HELPER NGHIỆP VỤ SINH VIÊN (KẾ THỪA NGUYÊN BẢN TỪ LEGACY)
if (!function_exists('isDefensePhaseLocked')) {
    function isDefensePhaseLocked(): bool
    {
        if (currentRole() !== 'student') return false;
        
        static $isLocked = null;
        if ($isLocked !== null) return $isLocked;

        $student_id = currentUser();
        if (!$student_id) return false;

        $lock = fetchOne("
            SELECT r.id 
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            LEFT JOIN defenses d ON r.id = d.registration_id AND d.deleted_at IS NULL
            WHERE r.student_id = ? 
            AND r.section_id IS NULL
            AND r.status = 'approved'
            AND t.type = 'thesis'
            AND COALESCE(r.post_defense_status, 'not_required') = 'not_required'
            AND COALESCE(r.grading_status, 'pending') <> 'finalized'
            AND (d.id IS NULL OR d.status = 'scheduled')
            AND (
                r.final_submission_status = 'approved' 
                OR r.eligible_for_defense = 1 
                OR d.id IS NOT NULL
            )
            LIMIT 1
        ", [$student_id]);
        
        $isLocked = ($lock !== null && $lock !== false);
        return $isLocked;
    }
}

if (!function_exists('checkDefensePhaseLock')) {
    function checkDefensePhaseLock(): void
    {
        if (isDefensePhaseLocked()) {
            $reqSec = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
            $reqReg = isset($_GET['reg_id']) ? (int)$_GET['reg_id'] : 0;
            $currPage = basename($_SERVER['PHP_SELF'] ?? '');
            if ($currPage === 'course-projects.php' || $reqSec > 0) {
                return;
            }
            if ($reqReg > 0 && currentUser()) {
                $ws = resolveCurrentStudentWorkspace($reqReg, null);
                if (($ws['track_type'] ?? '') === 'course_project') {
                    return;
                }
            }
            setFlash('warning', 'Hệ thống đã khóa tính năng này để bạn tập trung chuẩn bị cho buổi bảo vệ Hội đồng.');
            redirect(BASE_URL . '/student/defense-schedule.php');
        }
    }
}

if (!function_exists('hasActiveProject')) {
    function hasActiveProject(): bool
    {
        if (currentRole() !== 'student') return false;
        $student_id = currentUser();
        if (!$student_id) return false;
        
        $reg = fetchOne("SELECT id FROM registrations WHERE student_id = ? AND section_id IS NULL AND status IN ('pending', 'approved', 'in_progress') LIMIT 1", [$student_id]);
        if ($reg) return true;

        $eiActive = fetchOne("SELECT id FROM enterprise_internships WHERE student_id = ? AND status IN ('approved', 'ongoing') LIMIT 1", [$student_id]);
        if ($eiActive) return true;

        $b2b = fetchOne("
            SELECT ta.id
            FROM topic_applications ta
            WHERE ta.student_id = ?
              AND ta.status IN ('pending', 'accepted')
              AND NOT EXISTS (
                  SELECT 1 FROM enterprise_internships ei
                  WHERE (ei.application_id = ta.id OR (ei.application_id IS NULL AND ei.student_id = ta.student_id AND ei.topic_id = ta.topic_id))
                    AND ei.status IN ('completed', 'revoked', 'suspended')
              )
              AND NOT EXISTS (
                  SELECT 1 FROM enterprise_internships ei
                  JOIN registrations r ON r.id = ei.registration_id
                  WHERE (ei.application_id = ta.id OR (ei.application_id IS NULL AND ei.student_id = ta.student_id AND ei.topic_id = ta.topic_id))
                    AND r.status IN ('completed', 'cancelled', 'rejected')
              )
            LIMIT 1
        ", [$student_id]);
        if ($b2b) return true;
        
        return false;
    }
}

if (!function_exists('getActiveProject')) {
    function getActiveProject(): ?array
    {
        if (currentRole() !== 'student') return null;
        $student_id = currentUser();
        if (!$student_id) return null;

        $data = fetchOne("
            SELECT 'internal' as source, r.status, t.title, t.type
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            WHERE r.student_id = ? AND r.section_id IS NULL AND r.status IN ('pending', 'approved', 'in_progress')
            UNION
            SELECT 'b2b' as source, ei.status, et.title, 'internship' as type
            FROM enterprise_internships ei
            JOIN enterprise_topics et ON ei.topic_id = et.id
            WHERE ei.student_id = ? AND ei.status IN ('approved', 'ongoing')
            UNION
            SELECT 'b2b' as source, ta.status, et.title, 'internship' as type
            FROM topic_applications ta
            JOIN enterprise_topics et ON ta.topic_id = et.id
            WHERE ta.student_id = ?
              AND ta.status IN ('pending', 'accepted')
              AND NOT EXISTS (
                  SELECT 1 FROM enterprise_internships ei
                  WHERE (ei.application_id = ta.id OR (ei.application_id IS NULL AND ei.student_id = ta.student_id AND ei.topic_id = ta.topic_id))
                    AND ei.status IN ('completed', 'revoked', 'suspended')
              )
              AND NOT EXISTS (
                  SELECT 1 FROM enterprise_internships ei
                  JOIN registrations r ON r.id = ei.registration_id
                  WHERE (ei.application_id = ta.id OR (ei.application_id IS NULL AND ei.student_id = ta.student_id AND ei.topic_id = ta.topic_id))
                    AND r.status IN ('completed', 'cancelled', 'rejected')
              )
            LIMIT 1
        ", [$student_id, $student_id, $student_id]);

        return $data ?: null;
    }
}

if (!function_exists('getStudentWorkspaces')) {
    function getStudentWorkspaces(): array
    {
        if (currentRole() !== 'student') {
            return [];
        }
        $studentId = currentUser();
        if (!$studentId) {
            return [];
        }
        return \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::listStudentWorkspaces((int)$studentId);
    }
}

if (!function_exists('resolveCurrentStudentWorkspace')) {
    function resolveCurrentStudentWorkspace(?int $overrideRegId = null, ?int $overrideSectionId = null, ?string $overrideWorkspaceKey = null): ?array
    {
        if (currentRole() !== 'student') {
            return null;
        }
        $studentId = currentUser();
        if (!$studentId) {
            return null;
        }
        $rawReqWsKey = $overrideWorkspaceKey ?? (isset($_GET['ws_key']) && is_string($_GET['ws_key']) ? trim($_GET['ws_key']) : null);
        $reqWsKey = ($rawReqWsKey !== null && preg_match('/^(reg|section|b2b):[0-9]+$/', $rawReqWsKey)) ? $rawReqWsKey : null;
        $reqRegId = $overrideRegId ?? (isset($_GET['reg_id']) && (int)$_GET['reg_id'] > 0 ? (int)$_GET['reg_id'] : null);
        $reqSectionId = $overrideSectionId ?? (isset($_GET['section_id']) && (int)$_GET['section_id'] > 0 ? (int)$_GET['section_id'] : null);
        $sessWsKey = isset($_SESSION['active_workspace_key']) && is_string($_SESSION['active_workspace_key']) && preg_match('/^(reg|section|b2b):[0-9]+$/', $_SESSION['active_workspace_key'])
            ? $_SESSION['active_workspace_key']
            : null;
        $sessRegId = isset($_SESSION['active_registration_id']) && (int)$_SESSION['active_registration_id'] > 0 ? (int)$_SESSION['active_registration_id'] : null;
        $sessSectionId = isset($_SESSION['active_section_id']) && (int)$_SESSION['active_section_id'] > 0 ? (int)$_SESSION['active_section_id'] : null;

        $resolved = \SmartThesis\Modules\Registration\Presentation\RegistrationBridge::resolveStudentWorkspace(
            (int)$studentId,
            $reqRegId,
            $reqSectionId,
            $sessRegId,
            $sessSectionId,
            $reqWsKey,
            $sessWsKey
        );
        $active = $resolved['active'] ?? null;
        if ($active !== null) {
            if (!empty($active['workspace_key'])) {
                $_SESSION['active_workspace_key'] = (string)$active['workspace_key'];
            } else {
                unset($_SESSION['active_workspace_key']);
            }
            if (!empty($active['registration_id'])) {
                $_SESSION['active_registration_id'] = (int)$active['registration_id'];
            } else {
                unset($_SESSION['active_registration_id']);
            }
            if (!empty($active['section_id'])) {
                $_SESSION['active_section_id'] = (int)$active['section_id'];
            } else {
                unset($_SESSION['active_section_id']);
            }
            $trackType = (string)($active['track_type'] ?? '');
            $_SESSION['nav_reg_type'] = $trackType === 'b2b' ? 'internship' : ($trackType !== '' ? $trackType : null);
        }
        return $active;
    }
}
