<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Application;

use SmartThesis\Modules\Identity\Domain\LoginPortalPolicy;
use SmartThesis\Modules\Identity\Domain\LoginThrottlePortInterface;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserRepositoryInterface;
use SmartThesis\Modules\Identity\Domain\SessionPortInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Domain\PasswordHasherInterface;

/**
 * AuthenticateUser — Use Case xử lý nghiệp vụ đăng nhập người dùng bằng tài khoản và mật khẩu.
 */
class AuthenticateUser
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepo,
        private readonly SessionPortInterface $session,
        private readonly PasswordHasherInterface $passwordHasher,
        private readonly ?LoginThrottlePortInterface $throttle = null
    ) {}

    /**
     * Thực hiện xác thực người dùng.
     *
     * @param string $username Tên đăng nhập hoặc email
     * @param string $password Mật khẩu văn bản thô
     * @param array|null $allowedRoles Danh sách vai trò được phép (null nếu cho phép mọi vai trò)
     * @param string|null $ipAddress Địa chỉ IP nguồn dùng cho throttle
     * @return Result Chứa UserIdentity nếu thành công, hoặc thông báo lỗi nếu thất bại
     */
    public function execute(string $username, string $password, ?array $allowedRoles = null, ?string $ipAddress = null): Result
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return Result::failure('Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.', 'INVALID_INPUT');
        }

        $effectiveIp = ($ipAddress !== null && trim($ipAddress) !== '') ? trim($ipAddress) : 'cli';
        if ($this->throttle !== null && $this->throttle->isBlocked($effectiveIp, $username)) {
            return Result::failure(
                'Đăng nhập thất bại quá nhiều lần. Vui lòng thử lại sau 15 phút.',
                'RATE_LIMITED'
            );
        }

        // Tìm kiếm theo username trước, nếu không thấy thì thử theo email
        $user = $this->userRepo->findByUsername($username) ?? $this->userRepo->findByEmail($username);

        if ($user === null) {
            if ($this->throttle !== null && !$this->throttle->recordFailure($effectiveIp, $username)) {
                return Result::failure(
                    'Đăng nhập thất bại quá nhiều lần. Vui lòng thử lại sau 15 phút.',
                    'RATE_LIMITED'
                );
            }
            return Result::failure('Tên đăng nhập hoặc mật khẩu không chính xác!', 'USER_NOT_FOUND');
        }

        if (!$this->passwordHasher->verify($password, $user->getPasswordHash())) {
            if ($this->throttle !== null && !$this->throttle->recordFailure($effectiveIp, $username)) {
                return Result::failure(
                    'Đăng nhập thất bại quá nhiều lần. Vui lòng thử lại sau 15 phút.',
                    'RATE_LIMITED'
                );
            }
            return Result::failure('Tên đăng nhập hoặc mật khẩu không chính xác!', 'INVALID_CREDENTIALS');
        }

        if (!$user->isActive() || $user->getAccountStatus() === 'suspended') {
            return Result::failure('Tài khoản của bạn đã bị vô hiệu hóa hoặc tạm khóa!', 'ACCOUNT_SUSPENDED');
        }

        if ($user->getRole()->getName() === Role::ENTERPRISE
            && !$this->userRepo->isEnterpriseVerified((int)$user->getId())
        ) {
            return Result::failure(
                'Tài khoản doanh nghiệp đang chờ xác minh hoặc đã bị thu hồi quyền truy cập.',
                'ENTERPRISE_VERIFICATION_REQUIRED'
            );
        }

        if ($allowedRoles !== null && !in_array($user->getRole()->getName(), $allowedRoles, true)) {
            return Result::failure(
                LoginPortalPolicy::roleMismatchMessage($user->getRole()->getName()),
                'ROLE_NOT_ALLOWED'
            );
        }

        $this->throttle?->clear($effectiveIp, $username);

        $identity = $user->toIdentity();

        // Cập nhật thời điểm đăng nhập cuối
        $this->userRepo->updateLastLogin($identity->getId());

        // Khởi tạo phiên làm việc an toàn
        $this->session->login($identity, 'password');

        return Result::success($identity);
    }
}
