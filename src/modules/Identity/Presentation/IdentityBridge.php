<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Presentation;

use SmartThesis\Modules\Identity\Application\AuthenticateUser;
use SmartThesis\Modules\Identity\Application\AuthorizeAction;
use SmartThesis\Modules\Identity\Application\GetCurrentUser;
use SmartThesis\Modules\Identity\Application\LogoutUser;
use SmartThesis\Modules\Identity\Domain\LoginPortalPolicy;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Infrastructure\LoginRateLimiter;
use SmartThesis\Modules\Identity\Infrastructure\SessionAdapter;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter;

/**
 * IdentityBridge — Lớp điều phối Presentation Adapter của Phân hệ Identity & Access.
 *
 * Đóng vai trò là cầu nối chính thống cho các trang giao diện, API và Legacy auth.php.
 */
class IdentityBridge
{
    private static ?AuthenticateUser $authenticator = null;
    private static ?AuthorizeAction $authorizer = null;
    private static ?GetCurrentUser $currentUserQuery = null;
    private static ?LogoutUser $logoutAction = null;
    private static ?SqlUserRepository $userRepository = null;
    private static ?SessionAdapter $session = null;

    private static function getUserRepository(): SqlUserRepository { return self::$userRepository ??= new SqlUserRepository(); }
    private static function getSession(): SessionAdapter { return self::$session ??= new SessionAdapter(); }

    private static function getAuthenticator(): AuthenticateUser
    {
        return self::$authenticator ??= new AuthenticateUser(
            self::getUserRepository(),
            self::getSession(),
            new PasswordHasherAdapter(),
            new LoginRateLimiter()
        );
    }

    private static function getAuthorizer(): AuthorizeAction
    {
        return self::$authorizer ??= new AuthorizeAction(self::getSession());
    }

    private static function getCurrentUserQuery(): GetCurrentUser
    {
        return self::$currentUserQuery ??= new GetCurrentUser(self::getUserRepository(), self::getSession());
    }

    private static function getLogoutAction(): LogoutUser
    {
        return self::$logoutAction ??= new LogoutUser(self::getSession());
    }

    public static function authenticate(string $username, string $password, ?array $allowedRoles = null, ?string $ipAddress = null): Result
    {
        $clientIp = $ipAddress ?? (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        return self::getAuthenticator()->execute($username, $password, $allowedRoles, $clientIp);
    }

    public static function logout(): void
    {
        self::getLogoutAction()->execute();
    }

    public static function isLoggedIn(): bool
    {
        return SessionManager::isLoggedIn();
    }

    /** Verify session + live DB account lifecycle without redirecting (safe for JSON endpoints). */
    public static function verifyActiveSession(): bool
    {
        if (!self::isLoggedIn()) {
            return false;
        }
        $userId = self::currentUser();
        if ($userId === null || $userId <= 0) {
            self::logout();
            return false;
        }
        $roleName = self::currentRole() ?? '';
        $repo = self::getUserRepository();
        if ($roleName === Role::ENTERPRISE && !$repo->isEnterpriseVerified($userId)) {
            self::logout();
            return false;
        }
        $identity = $repo->findIdentityById($userId);
        if ($identity === null || !$identity->isEligibleForLogin()) {
            self::logout();
            return false;
        }
        return true;
    }

    public static function currentUser(): ?int
    {
        return SessionManager::getUserId();
    }

    public static function currentRole(): ?string
    {
        return SessionManager::getRole();
    }

    public static function currentName(): string
    {
        return SessionManager::getFullName();
    }

    public static function hasRole(string|array $roles): bool
    {
        return self::getAuthorizer()->hasRole($roles);
    }

    public static function can(string $permission): bool
    {
        return self::getAuthorizer()->can($permission);
    }

    public static function checkLogin(): void
    {
        $isAjax = isset($_GET['ajax'])
            || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');
        $base = defined('BASE_URL') ? BASE_URL : '';

        if (!self::isLoggedIn()) {
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Hết phiên làm việc. Vui lòng đăng nhập lại.']);
                exit;
            }

            $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
            if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET') {
                $safeReturn = LoginPortalPolicy::capturableRequestUri($requestUri, $base);
                if ($safeReturn !== null) {
                    SessionManager::setRedirectAfterLogin($safeReturn);
                }
            }

            $loginUrl = LoginPortalPolicy::loginPathForRequestUri($requestUri, $base);
            header('Location: ' . $loginUrl);
            exit;
        }

        // Ngăn chặn trình duyệt lưu cache cho các trang yêu cầu đăng nhập (sửa BUG-02)
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Cache-Control: post-check=0, pre-check=0', false);
            header('Pragma: no-cache');
            header('Expires: Wed, 11 Jan 1984 05:00:00 GMT'); // Ngày trong quá khứ
        }

        // Kiểm tra vòng đời tài khoản định kỳ
        $user = self::getCurrentUserQuery()->execute();
        if ($user === null) {
            $priorRole = self::currentRole();
            self::logout();
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động. Vui lòng liên hệ Admin.']);
                exit;
            }
            self::setFlash('danger', 'Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động. Vui lòng liên hệ Admin.');
            $loginUrl = LoginPortalPolicy::loginPathForRole($priorRole, $base);
            header('Location: ' . $loginUrl);
            exit;
        }
    }

    public static function checkRole(string|array $requiredRole): void
    {
        self::checkLogin();
        if (!self::hasRole($requiredRole)) {
            http_response_code(403);
            die('❌ Bạn không có quyền truy cập trang này!');
        }
    }

    public static function checkRoles(array $requiredRoles): void
    {
        self::checkRole($requiredRoles);
    }

    public static function requirePermission(string $permission): void
    {
        self::checkLogin();
        if (!self::can($permission)) {
            $isAjax = isset($_GET['ajax']) 
                || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');

            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => "⛔ Bạn không có quyền: {$permission}"]);
                exit;
            }

            http_response_code(403);
            $baseUrl = defined('BASE_URL') ? BASE_URL : '';
            echo "<div style='padding: 20px; border: 1px solid red; background: #fff0f0; color: #a00; border-radius: 8px; font-family: sans-serif;'>";
            echo "<h3>⛔ Truy cập bị từ chối</h3>";
            echo "<p>Tài khoản của bạn không có quyền thực hiện hành động: <strong>" . htmlspecialchars($permission, ENT_QUOTES, 'UTF-8') . "</strong></p>";
            echo "<a href='{$baseUrl}/index.php'>Quay về trang chủ</a>";
            echo "</div>";
            exit;
        }
    }

    public static function setFlash(string $key, mixed $value): void
    {
        SessionManager::setFlash($key, $value);
    }

    public static function getFlash(string $key): mixed
    {
        return SessionManager::getFlash($key);
    }

    public static function hasFlash(string $key): bool
    {
        return SessionManager::hasFlash($key);
    }

    public static function redirectBasedOnRole(?string $role = null): void
    {
        $targetRole = $role ?? self::currentRole();
        $base = defined('BASE_URL') ? BASE_URL : '';

        $redirectAfter = SessionManager::getRedirectAfterLogin();
        $safeReturn = LoginPortalPolicy::sanitizeReturnPath($redirectAfter, $targetRole, $base);
        if ($safeReturn !== null) {
            header('Location: ' . $safeReturn);
            exit;
        }

        $dashboard = LoginPortalPolicy::defaultDashboardForRole($targetRole, $base);
        if ($dashboard !== null) {
            header('Location: ' . $dashboard);
            exit;
        }

        self::logout();
        $loginUrl = defined('LOGIN_PAGE') ? LOGIN_PAGE : ($base . '/login.php');
        header('Location: ' . $loginUrl);
        exit;
    }

    public static function changePassword(int $userId, string $newPasswordHash): Result
    {
        if ($userId <= 0 || trim($newPasswordHash) === '') {
            return Result::failure('Dữ liệu mật khẩu không hợp lệ.');
        }
        $repo = new \SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository();
        $user = $repo->findById($userId);
        if (!$user) {
            return Result::failure('Không tìm thấy người dùng.');
        }
        $user->setPasswordHash($newPasswordHash);
        $saved = $repo->save($user);
        return $saved ? Result::success(true) : Result::failure('Không thể cập nhật mật khẩu.');
    }

    public static function updateUserProfile(int $userId, array $data): Result
    {
        if ($userId <= 0) {
            return Result::failure('ID người dùng không hợp lệ.');
        }
        $repo = new \SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository();
        $user = $repo->findById($userId);
        if (!$user) {
            return Result::failure('Không tìm thấy người dùng.');
        }

        if (isset($data['full_name'])) {
            $user->setFullName(trim((string)$data['full_name']));
        }
        if (isset($data['email'])) {
            $nextEmail = trim((string)$data['email']);
            if ($nextEmail !== '') {
                $existing = $repo->findByEmail($nextEmail);
                if ($existing !== null && (int)$existing->getId() !== $userId) {
                    return Result::failure('Email đã được sử dụng bởi tài khoản khác.');
                }
            }
            $user->setEmail($nextEmail);
        }
        if (isset($data['phone'])) {
            $user->setPhone(trim((string)$data['phone']));
        }

        $saved = $repo->save($user);
        return $saved ? Result::success(['user' => $user]) : Result::failure('Không thể cập nhật hồ sơ.');
    }

    public static function toggleUserStatus(int $userId): Result
    {
        if ($userId <= 0) {
            return Result::failure('ID người dùng không hợp lệ.');
        }
        $repo = new \SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository();
        $user = $repo->findById($userId);
        if (!$user) {
            return Result::failure('Không tìm thấy người dùng.');
        }

        if ($user->isActive()) {
            $user->deactivate();
        } else {
            $user->activate();
        }

        $saved = $repo->save($user);
        return $saved ? Result::success(['is_active' => $user->isActive()]) : Result::failure('Không thể đổi trạng thái.');
    }
}
