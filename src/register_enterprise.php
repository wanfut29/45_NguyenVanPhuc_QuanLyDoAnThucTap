<?php
require_once __DIR__ . '/bootstrap.php';
require_once 'config/db.php';

\SmartThesis\Modules\Identity\Infrastructure\SessionManager::start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');
    $company_name = trim((string)($_POST['company_name'] ?? ''));
    $full_name_vn = trim((string)($_POST['full_name_vn'] ?? ''));
    $tax_code = trim((string)($_POST['tax_code'] ?? ''));
    $website_url = trim((string)($_POST['website_url'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    
    $rep_name = trim((string)($_POST['rep_name'] ?? ''));
    $rep_position = trim((string)($_POST['rep_position'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $rep_phone = trim((string)($_POST['rep_phone'] ?? ''));
    $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $browserKey = session_id() !== '' ? session_id() : 'no-session';
    $registrationGuard = new \SmartThesis\Modules\Identity\Application\EnterpriseRegistrationGuard(
        new \SmartThesis\Shared\Infrastructure\Security\RateLimiter()
    );

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $error = 'Địa chỉ email không hợp lệ.';
    } elseif ($company_name === '') {
        $error = 'Vui lòng nhập đầy đủ Tên doanh nghiệp.';
    } elseif (!$registrationGuard->allow($ipAddress, $email, $browserKey)) {
        http_response_code(429);
        $error = 'Có quá nhiều yêu cầu đăng ký. Vui lòng thử lại sau.';
    } elseif ($password === '' || strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm_password) {
        $error = "Mật khẩu nhập lại không khớp.";
    } else {
        $effectiveTaxCode = $tax_code !== '' ? $tax_code : ('PENDING-' . bin2hex(random_bytes(4)));
        $dupEmail = fetchOne(
            "SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1",
            [$email]
        );
        $dupEnt = fetchOne(
            "SELECT id FROM enterprises WHERE LOWER(email) = LOWER(?) OR (? <> '' AND tax_code = ?) LIMIT 1",
            [$email, $tax_code, $tax_code]
        );
        if ($dupEmail || $dupEnt) {
            $error = 'Email hoặc Mã số thuế doanh nghiệp đã tồn tại trong hệ thống.';
        } else {
            try {
                $conn->beginTransaction();

                // 1. Tạo User (tài khoản đại diện doanh nghiệp)
                $cleanBase = preg_replace('/[^a-z0-9]/', '', strtolower($rep_name)) ?: 'ent';
                $username = substr($cleanBase, 0, 20) . random_int(100, 999);
                $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role, email, is_active, account_status) VALUES (?, ?, ?, 'enterprise', ?, 1, 'active')");
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $rep_name, $email]);
                $userId = (int)$conn->lastInsertId();

                // 2. Tạo Enterprise Profile (AUTO_INCREMENT id + tax_code)
                $stmt = $conn->prepare("INSERT INTO enterprises (name, full_name_vn, tax_code, website_url, email, representative_name, rep_position, rep_phone, address, status, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 0)");
                $stmt->execute([$company_name, $full_name_vn, $effectiveTaxCode, $website_url, $email, $rep_name, $rep_position, $rep_phone, $address]);
                $enterpriseId = (int)$conn->lastInsertId();

                // 3. Gắn membership đại diện doanh nghiệp chính thức
                $stmtMem = $conn->prepare("INSERT INTO enterprise_memberships (account_id, enterprise_id, membership_role, status, created_by) VALUES (?, ?, 'REPRESENTATIVE', 'active', ?)");
                $stmtMem->execute([$userId, $enterpriseId, $userId]);

                $conn->commit();
                $success = "Đăng ký thành công. Tên đăng nhập của bạn là: $username. Vui lòng chờ Giáo vụ xác minh hồ sơ.";
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('Enterprise registration failed.');
                $error = 'Không thể hoàn tất đăng ký lúc này. Vui lòng thử lại sau.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký Đối tác Doanh nghiệp | Smart-Thesis</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('student-theme') || localStorage.getItem('st-theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = saved === 'dark' || (!saved && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/css/fonts.css">
    <link rel="stylesheet" href="assets/css/tailwind-compiled.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <style>
        :root {
            color-scheme: light;
            --reg-bg-page: #f8f9fb;
            --reg-bg-surface: #ffffff;
            --reg-bg-subtle: #f1f4f9;
            --reg-text-primary: #0f172a;
            --reg-text-secondary: #475569;
            --reg-text-muted: #64748b;
            --reg-border: #e2e8f0;
            --reg-input-border: #cbd5e1;
            --reg-accent: #1d4ed8;
        }
        html.dark {
            color-scheme: dark;
            --reg-bg-page: #0f1117;
            --reg-bg-surface: #151922;
            --reg-bg-subtle: #1d2330;
            --reg-text-primary: #f1f5f9;
            --reg-text-secondary: #94a3b8;
            --reg-text-muted: #64748b;
            --reg-border: #262e3d;
            --reg-input-border: #334155;
            --reg-accent: #60a5fa;
        }
        body {
            margin: 0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--reg-bg-page);
            color: var(--reg-text-primary);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        h1, h2, h3, h4, .font-headline {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        }
        .reg-sheet {
            width: 100%;
            max-width: 1080px;
            background: var(--reg-bg-surface);
            border: 1px solid var(--reg-border);
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        html.dark .reg-sheet {
            box-shadow: none;
        }
        .reg-left {
            background: var(--reg-bg-subtle);
            border-right: 1px solid var(--reg-border);
            padding: 36px;
        }
        .reg-right {
            padding: 36px;
            display: flex;
            flex-direction: column;
        }
        .reg-input {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid var(--reg-input-border);
            background: var(--reg-bg-surface);
            color: var(--reg-text-primary);
            font-size: 14px;
            outline: none;
            transition: border-color 140ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 140ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .reg-input:focus {
            border-color: var(--reg-accent);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--reg-accent) 16%, transparent);
        }
        .reg-input.input-error,
        .reg-input.border-rose-500 {
            border-color: #be123c !important;
            box-shadow: 0 0 0 2px rgba(190, 18, 60, 0.16);
        }
        .reg-btn-primary {
            height: 42px;
            padding: 0 18px;
            border-radius: 8px;
            border: 1px solid #1d4ed8;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 140ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .reg-btn-primary:hover {
            background: #1e40af;
            border-color: #1e40af;
        }
        .reg-btn-secondary {
            height: 42px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid var(--reg-border);
            background: var(--reg-bg-subtle);
            color: var(--reg-text-primary);
            font-size: 14px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }
        .step-badge {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            border: 1px solid var(--reg-border);
        }
        @media (max-width: 1023.98px) {
            .reg-left { border-right: 0; border-bottom: 1px solid var(--reg-border); padding: 28px 24px; }
            .reg-right { padding: 28px 20px; }
        }
    </style>
</head>
<body>
    <div class="reg-sheet grid grid-cols-1 lg:grid-cols-12">
        <aside class="lg:col-span-4 reg-left flex flex-col justify-between gap-8">
            <div>
                <div class="flex items-center gap-3 mb-6">
                    <img src="assets/img/logo.png" alt="Logo CTUT" style="width: 36px; height: 36px; object-fit: contain;">
                    <div>
                        <div class="font-headline text-base font-semibold" style="color: var(--reg-text-primary);">Smart-Thesis</div>
                        <div class="text-xs" style="color: var(--reg-text-muted);">Hợp tác doanh nghiệp CTUT</div>
                    </div>
                </div>

                <h1 class="font-headline text-2xl font-semibold leading-snug mb-3" style="color: var(--reg-text-primary);">
                    Đăng ký tài khoản đối tác doanh nghiệp
                </h1>
                <p class="text-sm leading-relaxed mb-6" style="color: var(--reg-text-secondary);">
                    Hoàn tất thông tin pháp lý và người đại diện để tham gia tiếp nhận sinh viên thực tập, đề xuất bài toán thực tế và đánh giá định kỳ.
                </p>

                <div class="space-y-3">
                    <div class="p-3 rounded-xl border flex items-start gap-3" style="background: var(--reg-bg-surface); border-color: var(--reg-border);">
                        <span class="material-symbols-outlined text-lg shrink-0 mt-0.5" style="color: var(--reg-accent);" aria-hidden="true">verified</span>
                        <div>
                            <div class="text-xs font-semibold" style="color: var(--reg-text-primary);">Kiểm duyệt trước kích hoạt</div>
                            <div class="text-xs mt-0.5" style="color: var(--reg-text-secondary);">Hồ sơ doanh nghiệp được Giáo vụ xác minh mã số thuế trước khi mở quyền truy cập.</div>
                        </div>
                    </div>
                    <div class="p-3 rounded-xl border flex items-start gap-3" style="background: var(--reg-bg-surface); border-color: var(--reg-border);">
                        <span class="material-symbols-outlined text-lg shrink-0 mt-0.5" style="color: var(--reg-accent);" aria-hidden="true">history_edu</span>
                        <div>
                            <div class="text-xs font-semibold" style="color: var(--reg-text-primary);">Minh bạch dữ liệu thực tập</div>
                            <div class="text-xs mt-0.5" style="color: var(--reg-text-secondary);">Chỉ tiếp nhận thông tin thực tập thuộc phạm vi đơn vị của bạn.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t space-y-2.5" style="border-color: var(--reg-border);">
                <div class="text-xs font-medium" style="color: var(--reg-text-muted);">Đã có tài khoản đối tác?</div>
                <div class="flex flex-col gap-2">
                    <a href="enterprise_login.php" class="inline-flex items-center gap-2 text-sm font-semibold hover:underline" style="color: var(--reg-accent);">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">login</span>
                        <span>Đăng nhập cổng doanh nghiệp</span>
                    </a>
                    <a href="index.php" class="inline-flex items-center gap-2 text-sm font-medium" style="color: var(--reg-text-secondary);">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_back</span>
                        <span>Về trang chủ Smart-Thesis</span>
                    </a>
                </div>
            </div>
        </aside>

        <main class="lg:col-span-8 reg-right min-w-0">
            <div class="flex items-center gap-3 mb-8">
                <div class="step-badge bg-blue-600 text-white" id="ind-1">1</div>
                <div class="flex-1 h-1.5 rounded-md overflow-hidden" style="background: var(--reg-bg-subtle);">
                    <div class="h-full bg-blue-600" id="progress-bar" style="width: 0%; transition: width 200ms cubic-bezier(0.22, 1, 0.36, 1);"></div>
                </div>
                <div class="step-badge bg-slate-100 text-slate-400" id="ind-2">2</div>
                <div class="flex-1 h-1.5 rounded-md" style="background: var(--reg-bg-subtle);"></div>
                <div class="step-badge bg-slate-100 text-slate-400" id="ind-3">3</div>
            </div>

            <form method="POST" id="reg-form" class="flex-1 flex flex-col" novalidate>
                <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>

                <!-- Step 1: Thông tin đơn vị -->
                <div class="step-content space-y-5" id="step-1">
                    <div class="pb-3 border-b" style="border-color: var(--reg-border);">
                        <h2 class="font-headline text-lg font-semibold" style="color: var(--reg-text-primary);">Bước 1: Thông tin đơn vị</h2>
                        <p class="text-xs mt-0.5" style="color: var(--reg-text-secondary);">Cung cấp tên doanh nghiệp và thông tin đăng ký kinh doanh</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="f_company_name" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Tên viết tắt / Thương hiệu (*)</label>
                            <input id="f_company_name" type="text" name="company_name" placeholder="Ví dụ: CTUT Partner" class="reg-input" required>
                        </div>
                        <div>
                            <label for="f_tax_code" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Mã số thuế (*)</label>
                            <input id="f_tax_code" type="text" name="tax_code" placeholder="Ví dụ: 1800123456" class="reg-input" required>
                        </div>
                        <div>
                            <label for="f_address" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Địa chỉ trụ sở</label>
                            <input id="f_address" type="text" name="address" placeholder="Số nhà, đường, quận/huyện, tỉnh/thành" class="reg-input">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="f_full_name_vn" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Tên đầy đủ theo ĐKKD (*)</label>
                            <input id="f_full_name_vn" type="text" name="full_name_vn" placeholder="Công ty Cổ phần Công nghệ..." class="reg-input" required>
                        </div>
                        <div>
                            <label for="f_website_url" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Website doanh nghiệp</label>
                            <input id="f_website_url" type="url" name="website_url" placeholder="https://example.com.vn" class="reg-input">
                        </div>
                    </div>
                </div>

                <!-- Step 2: Người đại diện -->
                <div class="step-content space-y-5 hidden" id="step-2">
                    <div class="pb-3 border-b" style="border-color: var(--reg-border);">
                        <h2 class="font-headline text-lg font-semibold" style="color: var(--reg-text-primary);">Bước 2: Người đại diện</h2>
                        <p class="text-xs mt-0.5" style="color: var(--reg-text-secondary);">Thông tin đầu mối phụ trách thực tập và tuyển dụng tại doanh nghiệp</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="f_rep_name" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Họ và tên (*)</label>
                            <input id="f_rep_name" type="text" name="rep_name" placeholder="Nguyễn Văn A" class="reg-input" required>
                        </div>
                        <div>
                            <label for="f_rep_position" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Chức vụ (*)</label>
                            <input id="f_rep_position" type="text" name="rep_position" placeholder="Trưởng phòng Nhân sự" class="reg-input" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="f_email" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Email công việc (*)</label>
                            <input id="f_email" type="email" name="email" placeholder="hr@company.com" class="reg-input" required>
                        </div>
                        <div>
                            <label for="f_rep_phone" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Số điện thoại (*)</label>
                            <input id="f_rep_phone" type="text" name="rep_phone" placeholder="09xx xxx xxx" class="reg-input" required>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Bảo mật & Hoàn tất -->
                <div class="step-content space-y-5 hidden" id="step-3">
                    <div class="pb-3 border-b" style="border-color: var(--reg-border);">
                        <h2 class="font-headline text-lg font-semibold" style="color: var(--reg-text-primary);">Bước 3: Bảo mật &amp; Hoàn tất</h2>
                        <p class="text-xs mt-0.5" style="color: var(--reg-text-secondary);">Thiết lập mật khẩu tài khoản đăng nhập cổng doanh nghiệp</p>
                    </div>

                    <div class="p-4 rounded-xl border bg-amber-50 border-amber-200 text-amber-700 text-xs leading-relaxed">
                        Tài khoản sẽ được kích hoạt chính thức sau khi Giáo vụ kiểm duyệt hồ sơ doanh nghiệp và mã số thuế.
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="f_password" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Mật khẩu (*)</label>
                            <input id="f_password" type="password" name="password" placeholder="Tối thiểu 6 ký tự" class="reg-input" required>
                        </div>
                        <div>
                            <label for="f_confirm_password" class="block text-sm font-medium mb-1.5" style="color: var(--reg-text-primary);">Nhập lại mật khẩu (*)</label>
                            <input id="f_confirm_password" type="password" name="confirm_password" placeholder="Xác nhận mật khẩu" class="reg-input" required>
                        </div>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="mt-auto pt-8 flex items-center justify-between gap-3">
                    <button type="button" id="prev-btn" class="hidden reg-btn-secondary">Quay lại</button>
                    <div class="flex-1"></div>
                    <button type="button" id="next-btn" class="reg-btn-primary">
                        <span>Tiếp theo</span>
                        <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_forward</span>
                    </button>
                    <button type="submit" id="submit-btn" class="hidden reg-btn-primary">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">verified_user</span>
                        <span>Gửi đơn đăng ký</span>
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 3;

        function updateStep() {
            document.querySelectorAll('.step-content').forEach(s => s.classList.add('hidden'));
            document.getElementById('step-' + currentStep).classList.remove('hidden');

            document.getElementById('progress-bar').style.width = ((currentStep - 1) / (totalSteps - 1) * 100) + '%';

            for (let i = 1; i <= totalSteps; i++) {
                const ind = document.getElementById('ind-' + i);
                if (i <= currentStep) {
                    ind.classList.add('bg-blue-600', 'text-white');
                    ind.classList.remove('bg-slate-100', 'text-slate-400');
                } else {
                    ind.classList.remove('bg-blue-600', 'text-white');
                    ind.classList.add('bg-slate-100', 'text-slate-400');
                }
            }

            document.getElementById('prev-btn').classList.toggle('hidden', currentStep === 1);
            document.getElementById('next-btn').classList.toggle('hidden', currentStep === totalSteps);
            document.getElementById('submit-btn').classList.toggle('hidden', currentStep !== totalSteps);
        }

        function validateStep(stepNumber) {
            const container = document.getElementById('step-' + stepNumber);
            const inputs = container.querySelectorAll('input');
            let valid = true;
            let errorMessage = '';

            inputs.forEach((input) => {
                const val = input.value.trim();
                let fieldOk = true;

                if (input.hasAttribute('required') && val === '') {
                    fieldOk = false;
                    errorMessage = errorMessage || 'Vui lòng điền đầy đủ các trường bắt buộc (*).';
                } else if (input.type === 'email' && val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    fieldOk = false;
                    errorMessage = errorMessage || 'Vui lòng nhập địa chỉ email công việc hợp lệ.';
                } else if (input.type === 'url' && val !== '' && !/^https?:\/\/\S+$/i.test(val)) {
                    fieldOk = false;
                    errorMessage = errorMessage || 'Website doanh nghiệp phải bắt đầu bằng http:// hoặc https://.';
                }

                if (!fieldOk) {
                    input.classList.add('border-rose-500', 'input-error');
                    valid = false;
                } else {
                    input.classList.remove('border-rose-500', 'input-error');
                }
            });

            if (stepNumber === 3) {
                const pw = container.querySelector('input[name="password"]');
                const confirmPw = container.querySelector('input[name="confirm_password"]');
                if (pw && pw.value.length < 6) {
                    pw.classList.add('border-rose-500', 'input-error');
                    valid = false;
                    errorMessage = 'Mật khẩu phải có ít nhất 6 ký tự.';
                }
                if (pw && confirmPw && pw.value !== confirmPw.value) {
                    confirmPw.classList.add('border-rose-500', 'input-error');
                    valid = false;
                    errorMessage = errorMessage || 'Mật khẩu nhập lại không khớp.';
                }
            }

            if (!valid && errorMessage && typeof Swal !== 'undefined') {
                Swal.fire('Thiếu thông tin', errorMessage, 'warning');
            }
            return valid;
        }

        document.getElementById('next-btn').addEventListener('click', () => {
            if (validateStep(currentStep)) {
                currentStep++;
                updateStep();
            }
        });

        document.getElementById('prev-btn').addEventListener('click', () => {
            currentStep--;
            updateStep();
        });

        document.getElementById('reg-form').addEventListener('submit', (e) => {
            for (let step = 1; step <= totalSteps; step++) {
                if (!validateStep(step)) {
                    e.preventDefault();
                    currentStep = step;
                    updateStep();
                    const firstInvalid = document.querySelector('#step-' + step + ' .border-rose-500');
                    if (firstInvalid) {
                        firstInvalid.focus();
                    }
                    return;
                }
            }
        });
    </script>

    <?php if (isset($success)): ?>
    <script>
        Swal.fire({
            title: 'Đăng ký thành công',
            text: <?= json_encode($success, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            icon: 'success',
            confirmButtonText: 'Về trang đăng nhập'
        }).then(() => location.href = 'login.php');
    </script>
    <?php endif; ?>

    <?php if (isset($error)): ?>
    <script>
        Swal.fire('Không thể hoàn tất đăng ký', <?= json_encode($error, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, 'error');
    </script>
    <?php endif; ?>
</body>
</html>
