<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Presentation;
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;

/** Read-only presentation. No issuance, graduation or Trust state is inferred. */
final class ElectronicProfileView
{
    public const LIFECYCLE_LABELS = [
        'NOT_ELIGIBLE' => 'Chưa đủ điều kiện',
        'BUILDING' => 'Đang tổng hợp',
        'GRADUATION_CONFIRMED' => 'Đã xác nhận hoàn tất học thuật',
        'ISSUED' => 'Đã cấp',
        'ACTIVE' => 'Đang hiệu lực',
        'REVOKED' => 'Đã thu hồi',
    ];

    public const PROVENANCE_LABELS = [
        'SCHOOL_AUTHORITATIVE' => 'Xác thực từ Nhà trường (SCHOOL_AUTHORITATIVE)',
        'VERIFICATION_ONLY' => 'Chỉ xác thực (VERIFICATION_ONLY)',
        'SELF_DECLARED / STUDENT_PROVIDED' => 'Sinh viên tự khai báo (SELF_DECLARED)',
        'AI_SUGGESTED' => 'Đề xuất từ AI (AI_SUGGESTED)',
        'EVIDENCE_BACKED' => 'Có minh chứng xác thực (EVIDENCE_BACKED)',
    ];

    public const STATUS_LABELS = [
        'approved' => 'Đã phê duyệt',
        'pending' => 'Đang chờ duyệt',
        'submitted' => 'Đã nộp',
        'revision_required' => 'Cần chỉnh sửa',
        'draft' => 'Bản nháp',
        'locked' => 'Đã khóa',
        'rejected' => 'Bị từ chối',
        'completed' => 'Đã hoàn thành',
        'in_progress' => 'Đang thực hiện',
        'ongoing' => 'Đang diễn ra',
        'finalized' => 'Đã chốt điểm',
        'verified' => 'Đã xác thực',
        'verified_on_chain' => 'Đã xác thực trên chuỗi',
        'active' => 'Đang hiệu lực',
        'available' => 'Khả dụng',
        'not_available' => 'Chưa khả dụng',
        'not_required' => 'Không bắt buộc',
        'chain_anchor_verified' => 'Đã xác thực trên chuỗi',
        'not_anchored' => 'Chưa neo chuỗi',
        'not_verified' => 'Chưa xác thực',
        'partial_data' => 'Dữ liệu từng phần',
        'verified_4_of_4_sections' => 'Khớp toàn vẹn 4/4 phân vùng',
        'profile_chain_anchor_verified' => 'Đã xác thực trên chuỗi (Ethereum Sepolia)',
        'profile_data_tampered' => 'Không khớp (Phát hiện chỉnh sửa sau đóng băng)',
        'profile_revoked' => 'Đã thu hồi (REVOKED)',
    ];

    private static function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? 'Chưa có dữ liệu'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function initials(mixed $fullName): string
    {
        $raw = trim((string)($fullName ?? ''));
        if ($raw === '') {
            return 'SV';
        }
        $words = preg_split('/\s+/u', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = [];
        foreach ($words as $word) {
            $clean = preg_replace('/[^\p{L}\p{N}]/u', '', $word) ?? '';
            if ($clean !== '') {
                $letters[] = mb_strtoupper(mb_substr($clean, 0, 1, 'UTF-8'), 'UTF-8');
            }
        }
        if ($letters === []) {
            return 'SV';
        }
        if (count($letters) === 1) {
            return self::e($letters[0]);
        }
        return self::e($letters[0] . $letters[count($letters) - 1]);
    }

    private static function evaluateCredentialChain(array $trust): array
    {
        $e = $trust['evidence'] ?? null;
        $verified = ($trust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'
            && is_array($e)
            && ($e['status'] ?? '') === 'VERIFIED_ON_CHAIN'
            && ($e['chain_id'] ?? null) === 11155111
            && ($e['receipt_status'] ?? null) === 1
            && ($e['root_match'] ?? false) === true
            && preg_match('/^0x[a-fA-F0-9]{64}$/D', (string)($e['tx_hash'] ?? '')) === 1;
        $chainStatus = (string)($trust['chain'] ?? 'NOT_ANCHORED');
        if ($chainStatus === 'CHAIN_ANCHOR_VERIFIED' && !$verified) {
            $chainStatus = 'NOT_VERIFIED';
        }
        $chainStatusVi = match ($chainStatus) {
            'CHAIN_ANCHOR_VERIFIED' => 'Đã xác thực trên chuỗi (Sepolia)',
            'DATA_TAMPERED' => 'Cảnh báo: Dữ liệu bị chỉnh sửa sau phát hành',
            'NOT_ANCHORED' => 'Chưa neo chuỗi',
            'NOT_VERIFIED' => 'Chưa xác thực',
            'CHAIN_UNAVAILABLE' => 'Tạm gián đoạn',
            default => $chainStatus,
        };
        return [$verified, $chainStatus, $chainStatusVi, is_array($e) ? $e : null];
    }

    /** Fixture lifecycle rendering is separate from live academic data. */
    public static function lifecycleFixture(string $state): string
    {
        if (!isset(self::LIFECYCLE_LABELS[$state])) {
            throw new \InvalidArgumentException('Unknown lifecycle fixture');
        }
        return '<span data-fixture-only="true">' . self::e(self::LIFECYCLE_LABELS[$state]) . ' — mẫu trình bày, không phải trạng thái thực</span>';
    }

    public static function render(ElectronicAcademicProfile $profile, bool $print = false, ?array $credentials = null, string $actorContext = 'student'): string
    {
        $s = $profile->sections();
        $id = is_array($s['identity'] ?? null) ? $s['identity'] : [];
        $a = is_array($s['academic_summary'] ?? null) ? $s['academic_summary'] : [];
        $t = is_array($s['thesis'] ?? null) ? $s['thesis'] : [];
        $i = is_array($s['internship'] ?? null) ? $s['internship'] : [];
        $gradPath = strtoupper((string)($s['graduation_path']['value'] ?? ''));

        $isThesisAvailable = ($t['availability'] ?? '') === 'AVAILABLE';
        $isInternshipAvailable = in_array($i['availability'] ?? '', ['AVAILABLE', 'PARTIAL_DATA'], true);
        if ($isThesisAvailable) {
            $capstoneMode = 'THESIS';
            $project = $t;
        } elseif ($isInternshipAvailable) {
            $capstoneMode = 'INTERNSHIP';
            $project = $i;
        } else {
            $capstoneMode = 'BUILDING';
            $project = [];
        }

        $icon = static function (string $glyph, string $extraClass = '') use ($print): string {
            if ($print) {
                return '';
            }
            $cls = 'material-symbols-outlined' . ($extraClass !== '' ? ' ' . $extraClass : '');
            return '<span class="' . self::e($cls) . '" aria-hidden="true">' . self::e($glyph) . '</span>';
        };

        // Preserves exact <dt>Label</dt><dd data-raw-value="...">...</dd> zero-whitespace adjacency.
        $field = static function (string $label, mixed $value, ?string $provenance = null): string {
            $normalized = ($value === null || $value === '') ? null : $value;
            $rawVal = (string)($normalized ?? '');
            $displayVal = $normalized;
            $lowerVal = strtolower($rawVal);
            if ($rawVal !== '' && isset(self::STATUS_LABELS[$lowerVal])) {
                $displayVal = self::STATUS_LABELS[$lowerVal];
            }
            $provHtml = '';
            if ($provenance !== null) {
                $pText = self::PROVENANCE_LABELS[$provenance] ?? $provenance;
                $provHtml = '<span class="ep-provenance" data-provenance="' . self::e($provenance) . '">' . self::e($pText) . '</span>';
            }
            return '<div class="ep-field"><dt>' . self::e($label) . '</dt><dd data-raw-value="' . self::e($normalized) . '">' . self::e($displayVal) . '</dd>' . $provHtml . '</div>';
        };

        $primaryCredState = null;
        $hasVerifiedOnChain = false;
        $hasTamperedCred = false;
        $hasLocalValidSig = false;
        $primaryOnChainEvidence = null;
        if (is_array($credentials)) {
            foreach ($credentials as $c) {
                $state = (string)($c['status'] ?? 'NOT_ELIGIBLE');
                if (!isset(self::LIFECYCLE_LABELS[$state])) {
                    throw new \DomainException('UNKNOWN_CREDENTIAL_STATE');
                }
                if ($primaryCredState === null) {
                    $primaryCredState = $state;
                }
                $isTamperedItem = $state === 'REVOKED'
                    || !empty($c['tampered'])
                    || (($c['trust']['chain'] ?? '') === 'DATA_TAMPERED')
                    || (($c['trust']['local'] ?? '') === 'DATA_TAMPERED');
                if ($isTamperedItem && $state !== 'REVOKED') {
                    $hasTamperedCred = true;
                }
                if (!$isTamperedItem && isset($c['trust']) && is_array($c['trust'])) {
                    if (($c['trust']['local'] ?? '') === 'LOCAL_PROOF_VALID') {
                        $hasLocalValidSig = true;
                    }
                    [$v, , , $ev] = self::evaluateCredentialChain($c['trust']);
                    if ($v) {
                        $hasVerifiedOnChain = true;
                        if ($primaryOnChainEvidence === null) {
                            $primaryOnChainEvidence = $ev;
                        }
                    }
                }
            }
        }

        $pmTrust = is_array($s['profile_merkle_trust'] ?? null) ? $s['profile_merkle_trust'] : null;
        $pmEv = is_array($pmTrust['evidence'] ?? null) ? $pmTrust['evidence'] : null;
        $pmTxHash = (string)($pmEv['tx_hash'] ?? ($pmTrust['tx_hash'] ?? ''));
        $pmProfileRoot = (string)($pmTrust['profile_merkle_root'] ?? '');
        $pmBatchRoot = (string)($pmTrust['batch_merkle_root'] ?? '');
        $pmStatusRaw = (string)($pmTrust['status'] ?? 'NOT_AVAILABLE');
        $pmIsRevoked = $pmTrust !== null && (
            $primaryCredState === 'REVOKED'
            || $pmStatusRaw === 'REVOKED'
            || !empty($pmTrust['revoked'])
        );
        $pmIsTampered = $pmTrust !== null && !$pmIsRevoked && (
            $hasTamperedCred
            || $pmStatusRaw === 'DATA_TAMPERED'
            || !empty($pmTrust['tampered'])
        );
        $pmVerified = $pmTrust !== null
            && !$pmIsRevoked
            && !$pmIsTampered
            && $pmStatusRaw === 'VERIFIED_ON_CHAIN'
            && ($pmTrust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'
            && is_array($pmEv)
            && ($pmEv['status'] ?? '') === 'VERIFIED_ON_CHAIN'
            && ($pmEv['chain_id'] ?? null) === 11155111
            && ($pmEv['receipt_status'] ?? null) === 1
            && ($pmEv['root_match'] ?? false) === true
            && preg_match('/^0x[a-fA-F0-9]{64}$/D', $pmTxHash) === 1
            && preg_match('/^[a-f0-9]{64}$/D', $pmProfileRoot) === 1
            && preg_match('/^[a-f0-9]{64}$/D', $pmBatchRoot) === 1;

        $metadata = $profile->metadata();
        $metaStatus = (string)($metadata['status'] ?? 'NOT_AVAILABLE');
        $metaStatusLabel = match (strtoupper($metaStatus)) {
            'AVAILABLE' => 'Khả dụng',
            'NOT_AVAILABLE' => 'Chưa khả dụng',
            'PARTIAL_DATA' => 'Dữ liệu từng phần',
            default => $metaStatus,
        };

        $result = $project['final_result'] ?? ($t['final_result'] ?? ($i['final_result'] ?? null));
        $scoreDisplay = (is_array($result) && isset($result['final_score']) && is_numeric($result['final_score']))
            ? number_format((float)$result['final_score'], 2, '.', '')
            : null;

        $academicProjects = is_array($s['academic_projects'] ?? null) ? $s['academic_projects'] : [];
        $courseProjectItems = (($academicProjects['availability'] ?? '') === 'AVAILABLE' && is_array($academicProjects['items'] ?? null))
            ? array_values(array_filter($academicProjects['items'], 'is_array'))
            : [];
        $integrity = is_array($s['integrity_evidence'] ?? null) ? $s['integrity_evidence'] : [];
        $tsaCount = (($integrity['availability'] ?? '') === 'AVAILABLE' && isset($integrity['tsa']['record_count']) && is_numeric($integrity['tsa']['record_count']))
            ? (int)$integrity['tsa']['record_count']
            : null;
        $copyCount = (($integrity['availability'] ?? '') === 'AVAILABLE' && isset($integrity['copyright_record_count']) && is_numeric($integrity['copyright_record_count']))
            ? (int)$integrity['copyright_record_count']
            : null;

        $baseUrl = self::e(defined('BASE_URL') ? BASE_URL : '');
        $mainClasses = 'ep-page ep-portfolio ep-context-' . self::e($actorContext) . ($print ? ' ep-portfolio--print' : '');
        $html = '<main class="' . $mainClasses . '" data-ep-view="all">';

        // 0. Staff Institutional Read-Only Context Banner
        if ($actorContext !== 'student') {
            $viewerRoleLabel = match ($actorContext) {
                'lecturer' => 'Cán bộ hướng dẫn · Chế độ xem học thuật được phân quyền (Chỉ đọc)',
                'dean' => 'Ban Chủ nhiệm Khoa · Chế độ giám sát hồ sơ học thuật (Chỉ đọc)',
                'secretary' => 'Giáo vụ Khoa · Chế độ tra cứu hồ sơ học vụ (Chỉ đọc)',
                'admin' => 'Quản trị hệ thống · Phiên kiểm tra hồ sơ nội bộ (Chỉ đọc)',
                default => 'Chế độ xem học vụ nội bộ (Chỉ đọc)',
            };
            $html .= '<div class="ep-portfolio-context-banner" role="region" aria-label="Ngữ cảnh truy cập học vụ">'
                . $icon('verified_user')
                . '<span><strong>' . self::e($viewerRoleLabel) . '</strong> — Tác vụ chia sẻ chứng nhận công khai thuộc quyền sinh viên sở hữu hồ sơ.</span>'
                . '</div>';
        }

        // 1. Academic Dossier Hero Band (.ep-portfolio-hero): 8-col Identity + 4-col North Star Trust Seal (#0f172a)
        $avatarInitials = self::initials($id['full_name'] ?? null);
        $trackLabel = match ($capstoneMode) {
            'THESIS' => 'Đồ án / Khóa luận Tốt nghiệp',
            'INTERNSHIP' => 'Thực tập Doanh nghiệp B2B',
            default => ($gradPath === 'INTERNSHIP' ? 'Thực tập Doanh nghiệp B2B' : ($gradPath === 'THESIS' ? 'Đồ án / Khóa luận Tốt nghiệp' : 'Đang tích lũy lộ trình tốt nghiệp')),
        };
        if ($primaryCredState !== null) {
            $heroLifecycleTone = match ($primaryCredState) {
                'ACTIVE', 'ISSUED', 'GRADUATION_CONFIRMED' => $hasTamperedCred ? 'ep-portfolio-pill--revoked' : 'ep-portfolio-pill--active',
                'REVOKED' => 'ep-portfolio-pill--revoked',
                default => 'ep-portfolio-pill--building',
            };
            $heroLifecycleText = 'Chứng nhận: ' . self::LIFECYCLE_LABELS[$primaryCredState];
        } elseif ($credentials === []) {
            $heroLifecycleTone = 'ep-portfolio-pill--building';
            $heroLifecycleText = 'Đang tích lũy học thuật';
        } else {
            $heroLifecycleTone = 'ep-portfolio-pill--building';
            $heroLifecycleText = 'Hồ sơ chỉ đọc';
        }

        $html .= '<header class="ep-heading ep-portfolio-hero">';
        $html .= '<div class="ep-portfolio-hero-main">';
        $html .= '<div class="ep-portfolio-hero-left">';
        $html .= '<div class="ep-portfolio-avatar" aria-hidden="true">' . $avatarInitials . '</div>';
        $html .= '<div class="ep-portfolio-identity">';
        $html .= '<p class="ep-eyebrow">Hồ sơ Năng lực Học thuật Điện tử · Academic CV</p>';
        $html .= '<div class="ep-portfolio-name-row">';
        $html .= '<h1 class="ep-portfolio-name">' . self::e($id['full_name'] ?? null) . '</h1>';
        $html .= '<span class="ep-portfolio-pill ' . $heroLifecycleTone . '">' . $icon($hasTamperedCred ? 'warning' : 'verified') . '<span>' . self::e($heroLifecycleText) . '</span></span>';
        if ($hasVerifiedOnChain && !$hasTamperedCred) {
            $html .= '<span class="ep-portfolio-pill ep-portfolio-pill--onchain">' . $icon('link') . '<span>Neo Sepolia</span></span>';
        }
        $html .= '</div>';
        $html .= '<p class="ep-portfolio-meta-row">'
            . '<span class="ep-portfolio-meta-chip">Mã SV: <strong>' . self::e($id['student_code'] ?? null) . '</strong></span>'
            . '<span class="ep-portfolio-meta-chip">Lớp: <strong>' . self::e($id['class_name'] ?? null) . '</strong></span>'
            . '<span class="ep-portfolio-meta-chip">' . self::e($id['department'] ?? null) . '</span>'
            . '<span class="ep-portfolio-meta-chip"><strong>' . self::e($trackLabel) . '</strong></span>'
            . '</p>';

        if (!$print && $actorContext === 'student') {
            $html .= '<div class="ep-portfolio-hero-toolbar">';
            $html .= '<a class="ep-portfolio-btn ep-portfolio-btn--primary" href="' . $baseUrl . '/student/e-profile-print.php">' . $icon('print') . '<span>Xuất bản in CV</span></a>';
            $html .= '<a class="ep-portfolio-btn" href="' . $baseUrl . '/student/academic-credential.php">' . $icon('workspace_premium') . '<span>Chứng nhận số</span></a>';
            $html .= '<a class="ep-portfolio-btn" href="' . $baseUrl . '/verify-academic-credential.php">' . $icon('fact_check') . '<span>Xác minh</span></a>';
            $html .= '</div>';
        }
        $html .= '</div>'; // .ep-portfolio-identity
        $html .= '</div>'; // .ep-portfolio-hero-left

        // North Star Dark Trust Seal Card (.ep-trust-seal-card)
        $sealStateClass = 'ep-trust-seal-card--neutral';
        $sealHeadline = 'Đang tích lũy minh chứng';
        $sealDesc = 'Chứng thư số Ed25519 chỉ phát hành sau khi Khoa khóa sổ điểm tốt nghiệp chính thức.';
        $sealIcon = 'shield';
        if ($pmIsRevoked) {
            $sealStateClass = 'ep-trust-seal-card--critical';
            $sealHeadline = 'Chứng nhận đã bị thu hồi';
            $sealDesc = 'Chứng thư tốt nghiệp đã bị thu hồi; toàn bộ bằng chứng neo hồ sơ không còn hiệu lực.';
            $sealIcon = 'gpp_bad';
        } elseif ($pmIsTampered) {
            $sealStateClass = 'ep-trust-seal-card--critical';
            $sealHeadline = $hasTamperedCred ? 'Cảnh báo toàn vẹn Ed25519' : 'Cảnh báo toàn vẹn Hồ sơ';
            $sealDesc = 'Phát hiện sai lệch dữ liệu so với bản đóng băng mật mã. Kiểm tra chi tiết hậu kiểm ở cột bên.';
            $sealIcon = 'gpp_bad';
        } elseif ($credentials === null) {
            $sealHeadline = 'Hồ sơ học thuật nội bộ (Chỉ đọc)';
            $sealDesc = 'Phạm vi hiển thị được lọc theo vai trò ' . ($actorContext === 'lecturer' ? 'Giảng viên hướng dẫn.' : 'cán bộ Khoa.');
            $sealIcon = 'policy';
        } elseif ($hasTamperedCred || $primaryCredState === 'REVOKED') {
            $sealStateClass = 'ep-trust-seal-card--critical';
            $sealHeadline = $primaryCredState === 'REVOKED' ? 'Chứng nhận đã bị thu hồi' : 'Cảnh báo toàn vẹn Ed25519';
            $sealDesc = 'Phát hiện sai lệch chữ ký số hoặc trạng thái thu hồi. Kiểm tra chi tiết hậu kiểm ở cột bên.';
            $sealIcon = 'gpp_bad';
        } elseif ($hasVerifiedOnChain) {
            $sealStateClass = 'ep-trust-seal-card--verified';
            $sealHeadline = 'Bảo chứng Số & Chuỗi khối Hợp lệ';
            $sealDesc = 'Chữ ký Ed25519 / RFC 8785 khớp chuẩn và Merkle Root đã neo thành công lên Ethereum Sepolia.';
            $sealIcon = 'verified_user';
        } elseif ($primaryCredState !== null && $hasLocalValidSig) {
            $sealStateClass = 'ep-trust-seal-card--verified';
            $sealHeadline = 'Chữ ký số Ed25519 Hợp lệ';
            $sealDesc = 'Chứng thư số được ký xác thực nội bộ (chưa neo giao dịch công khai Sepolia).';
            $sealIcon = 'verified';
        } elseif ($primaryCredState !== null) {
            $sealHeadline = 'Trạng thái: ' . (self::LIFECYCLE_LABELS[$primaryCredState] ?? $primaryCredState);
            $sealDesc = 'Hồ sơ chứng nhận đang được theo dõi tại Kho lưu trữ hậu kiểm.';
        }

        $sealBadgeLabel = ($pmIsRevoked || $pmIsTampered || $hasTamperedCred || $primaryCredState === 'REVOKED')
            ? 'Cảnh báo'
            : ($credentials === null ? 'Chỉ đọc' : ($hasVerifiedOnChain ? 'On-Chain' : ($hasLocalValidSig ? 'Ed25519' : 'Hồ sơ')));

        $html .= '<aside class="ep-trust-seal-card ' . $sealStateClass . '" aria-label="Tóm tắt bảo chứng mật mã">';
        $html .= '<div class="ep-trust-seal-top">';
        $html .= '<span class="ep-trust-seal-eyebrow">Con dấu Hậu kiểm Số</span>';
        $html .= '<span class="ep-trust-seal-badge">' . $icon($sealIcon) . '<span>' . self::e($sealBadgeLabel) . '</span></span>';
        $html .= '</div>';
        $html .= '<p class="ep-trust-seal-title">' . self::e($sealHeadline) . '</p>';
        $html .= '<p class="ep-trust-seal-desc">' . self::e($sealDesc) . '</p>';

        $sealMetrics = [];
        if ($tsaCount !== null) {
            $sealMetrics[] = '<span class="ep-trust-seal-chip">' . $icon('schedule') . '<span>TSA: ' . self::e((string)$tsaCount) . ' bản ghi</span></span>';
        }
        if ($copyCount !== null) {
            $sealMetrics[] = '<span class="ep-trust-seal-chip">' . $icon('gavel') . '<span>Bản quyền: ' . self::e((string)$copyCount) . '</span></span>';
        }
        if ($courseProjectItems !== []) {
            $sealMetrics[] = '<span class="ep-trust-seal-chip">' . $icon('layers') . '<span>' . self::e((string)count($courseProjectItems)) . ' Đồ án HP</span></span>';
        }
        if ($sealMetrics !== []) {
            $html .= '<div class="ep-trust-seal-chips">' . implode('', $sealMetrics) . '</div>';
        }
        if (!$print) {
            $html .= '<div class="ep-trust-seal-foot">'
                . '<span class="ep-trust-seal-scope">Mỗi bằng chứng xác minh độc lập</span>'
                . '<a href="#ep-lifecycle" class="ep-trust-seal-jump">Chi tiết hậu kiểm &rarr;</a>'
                . '</div>';
        }
        $html .= '</aside>';

        $html .= '</div>'; // .ep-portfolio-hero-main
        $html .= '</header>';

        // 2. CV Highlights Ribbon (.ep-portfolio-metrics — Flush 4-column Bento summary ribbon)
        $hasGpaKey = array_key_exists('gpa', $a);
        if ($hasGpaKey) {
            $rawGpa = $a['gpa'];
            $gpaVal = ($rawGpa === null || $rawGpa === '') ? null : (is_numeric($rawGpa) ? number_format((float)$rawGpa, 2, '.', '') : $rawGpa);
            $gpaNote = $gpaVal !== null ? 'Thang điểm 4.0 chính thức' : 'Chưa ghi nhận điểm tích lũy';
        } else {
            $gpaVal = 'Ngoài phạm vi hiển thị';
            $gpaNote = 'Giới hạn theo phân quyền';
        }

        $hasCreditsKey = array_key_exists('credits_accumulated', $a);
        $reqCredits = (array_key_exists('total_credits_required', $a) && $a['total_credits_required'] !== null && $a['total_credits_required'] !== '')
            ? $a['total_credits_required']
            : null;
        $creditsProgressPct = null;
        if ($hasCreditsKey) {
            $rawCredits = $a['credits_accumulated'];
            $creditsVal = ($rawCredits === null || $rawCredits === '') ? null : $rawCredits;
            $creditsNote = $reqCredits !== null
                ? 'Định mức chuẩn: ' . self::e($reqCredits) . ' tín chỉ'
                : 'Định mức chuẩn: Chưa cập nhật';
            if (is_numeric($rawCredits) && is_numeric($reqCredits) && (float)$reqCredits > 0) {
                $creditsProgressPct = (int)round(min(100, max(0, ((float)$rawCredits / (float)$reqCredits) * 100)));
            }
        } else {
            $creditsVal = 'Ngoài phạm vi hiển thị';
            $creditsNote = 'Giới hạn theo phân quyền';
        }

        if (array_key_exists('thesis_eligible', $a)) {
            if ((bool)$a['thesis_eligible'] === true) {
                $eligVal = 'Đủ điều kiện';
                $eligNote = 'Đạt chuẩn xét duyệt ĐATN / KLTN';
            } elseif ($capstoneMode === 'INTERNSHIP' || $gradPath === 'INTERNSHIP') {
                $eligVal = 'Nhánh Thực tập';
                $eligNote = 'Chương trình hợp tác doanh nghiệp';
            } else {
                $eligVal = 'Đang tích lũy';
                $eligNote = 'Đang hoàn thiện học phần tiên quyết';
            }
        } else {
            $eligVal = 'Chưa cập nhật';
            $eligNote = 'Dữ liệu từ Phòng Đào tạo';
        }

        if ($scoreDisplay !== null) {
            $capstoneCountVal = '01 Hoàn tất';
            $capstoneCountNote = 'Đã nghiệm thu và khóa sổ điểm';
        } elseif ($capstoneMode !== 'BUILDING') {
            $capstoneCountVal = 'Đang thực hiện';
            $capstoneCountNote = 'Đang ghi nhận tiến độ thực hiện';
        } else {
            $capstoneCountVal = 'Chưa nghiệm thu';
            $capstoneCountNote = 'Cập nhật sau khi chốt kết quả';
        }

        $creditsBarHtml = '';
        if (!$print && $creditsProgressPct !== null) {
            $creditsBarHtml = '<div class="ep-credit-progress" aria-label="Tiến độ tín chỉ ' . $creditsProgressPct . '%">'
                . '<span class="ep-credit-progress-fill" style="width:' . $creditsProgressPct . '%"></span>'
                . '</div>';
        }

        $html .= '<section class="ep-portfolio-metrics" aria-label="Tóm tắt học lực chính thức">';
        $html .= '<article class="ep-portfolio-metric-card"><dl class="ep-portfolio-metric-dl">' . $field('GPA', $gpaVal) . '</dl><p class="ep-portfolio-metric-note">' . $gpaNote . '</p></article>';
        $html .= '<article class="ep-portfolio-metric-card"><dl class="ep-portfolio-metric-dl">' . $field('Tín chỉ tích lũy', $creditsVal) . '</dl>' . $creditsBarHtml . '<p class="ep-portfolio-metric-note">' . $creditsNote . '</p></article>';
        $html .= '<article class="ep-portfolio-metric-card"><dl class="ep-portfolio-metric-dl">' . $field('Điều kiện tốt nghiệp', $eligVal) . '</dl><p class="ep-portfolio-metric-note">' . self::e($eligNote) . '</p></article>';
        $html .= '<article class="ep-portfolio-metric-card ep-portfolio-metric-card--highlight"><dl class="ep-portfolio-metric-dl">' . $field('Công trình hoàn tất', $capstoneCountVal) . '</dl><p class="ep-portfolio-metric-note">' . self::e($capstoneCountNote) . '</p></article>';
        $html .= '</section>';

        // 2B. 0ms Zero-Reload View Switcher Bar (Screen only; <div role="tablist"> so print / test <nav> count is unaffected)
        if (!$print) {
            $cpCountBadge = $courseProjectItems !== [] ? (' <span class="ep-view-tab-count">' . count($courseProjectItems) . '</span>') : '';
            $html .= '<div class="ep-view-tabs" role="tablist" aria-label="Chế độ xem hồ sơ học thuật">'
                . '<button type="button" role="tab" aria-selected="true" class="ep-view-tab-btn is-active" data-ep-tab-btn="all">' . $icon('dashboard') . '<span>Tổng quan Hồ sơ</span></button>'
                . '<button type="button" role="tab" aria-selected="false" class="ep-view-tab-btn" data-ep-tab-btn="capstone">' . $icon('school') . '<span>Công trình Tốt nghiệp</span></button>'
                . '<button type="button" role="tab" aria-selected="false" class="ep-view-tab-btn" data-ep-tab-btn="courses">' . $icon('account_tree') . '<span>Chuỗi Đồ án HP' . $cpCountBadge . '</span></button>'
                . '<button type="button" role="tab" aria-selected="false" class="ep-view-tab-btn" data-ep-tab-btn="journey">' . $icon('timeline') . '<span>Hành trình &amp; Nguồn gốc</span></button>'
                . '</div>';
        }

        // 3. Two-Column Academic Dossier Body (.ep-portfolio-body-grid: main-col + side-col)
        $html .= '<div class="ep-portfolio-body-grid">';

        // ================= MAIN CV COLUMN (1.7fr) =================
        $html .= '<div class="ep-portfolio-main-col">';

        // 3A. Capstone Project & Research / Internship Experience Section
        $capstoneModClass = match ($capstoneMode) {
            'THESIS' => 'ep-portfolio-capstone--thesis',
            'INTERNSHIP' => 'ep-portfolio-capstone--internship',
            default => 'ep-portfolio-capstone--building',
        };
        $capstoneBadgeLabel = match ($capstoneMode) {
            'THESIS' => 'Đồ án / Khóa luận Tốt nghiệp',
            'INTERNSHIP' => 'Thực tập Doanh nghiệp Hợp tác B2B',
            default => 'Công trình đang tích lũy',
        };

        $html .= '<section class="ep-card ep-portfolio-capstone ' . $capstoneModClass . '" data-ep-section="capstone" aria-labelledby="ep-capstone-heading">';
        $html .= '<div class="ep-portfolio-section-head">';
        $html .= '<h2 id="ep-capstone-heading">Công trình &amp; Kinh nghiệm Tốt nghiệp</h2>';
        $html .= '<span class="ep-provenance" data-provenance="SCHOOL_AUTHORITATIVE">Xác thực từ Nhà trường</span>';
        $html .= '</div>';

        $html .= '<div class="ep-portfolio-capstone-top">';
        $html .= '<span class="ep-portfolio-track-badge">' . $icon($capstoneMode === 'INTERNSHIP' ? 'apartment' : 'school') . '<span>' . self::e($capstoneBadgeLabel) . '</span></span>';
        if ($scoreDisplay !== null) {
            $html .= '<div class="ep-portfolio-score-badge"><span class="ep-portfolio-score-label">Điểm nghiệm thu:</span><span class="ep-portfolio-score-value">' . self::e($scoreDisplay) . ' / 10</span></div>';
        } else {
            $rawGradingState = (string)($project['grading_status'] ?? ($project['registration_status'] ?? ($project['status'] ?? '')));
            $gradingLabel = $rawGradingState !== ''
                ? (self::STATUS_LABELS[strtolower($rawGradingState)] ?? $rawGradingState)
                : 'Đang tích lũy · Chưa chốt điểm';
            $html .= '<span class="ep-portfolio-pill ep-portfolio-pill--building">' . self::e($gradingLabel) . '</span>';
        }
        $html .= '</div>';

        if ($capstoneMode === 'BUILDING') {
            $html .= '<div class="ep-building-roadmap">';
            $html .= '<h3 class="ep-portfolio-capstone-title">Không gian trưng bày công trình học thuật đang được xây dựng</h3>';
            $html .= '<p>Sinh viên đang hoàn thiện các học phần trong chương trình đào tạo. Đề tài tốt nghiệp, mốc tiến độ và minh chứng nghiệm thu sẽ tự động cập nhật vào CV ngay khi được Khoa phê duyệt.</p>';
            if (!$print) {
                $html .= '<div class="ep-building-steps">'
                    . '<div class="ep-building-step ' . (!empty($a['thesis_eligible']) ? 'is-done' : 'is-current') . '"><span class="ep-building-step-dot">1</span><span>Hoàn tất học phần &amp; điều kiện</span></div>'
                    . '<div class="ep-building-step"><span class="ep-building-step-dot">2</span><span>Đăng ký Đề tài / Thực tập</span></div>'
                    . '<div class="ep-building-step"><span class="ep-building-step-dot">3</span><span>Báo cáo tiến độ &amp; Phản biện</span></div>'
                    . '<div class="ep-building-step"><span class="ep-building-step-dot">4</span><span>Khóa sổ điểm &amp; Cấp Chứng nhận Số</span></div>'
                    . '</div>';
            }
            $html .= '</div>';
        } else {
            $html .= '<h3 class="ep-portfolio-capstone-title">' . self::e($project['topic_title'] ?? null) . '</h3>';
        }

        $defense = $t['defense'] ?? null;
        $html .= '<dl class="ep-portfolio-capstone-meta">';
        if ($capstoneMode === 'INTERNSHIP' || !empty($project['enterprise_name'])) {
            $html .= $field('Doanh nghiệp đồng hành', $project['enterprise_name'] ?? null);
        }
        $html .= $field('Giảng viên hướng dẫn', $project['supervisor_name'] ?? null);
        $projectStateRaw = $project['registration_status'] ?? ($project['status'] ?? null);
        $html .= $field('Trạng thái công trình', $projectStateRaw);
        $html .= $field('Kết quả đã chốt', $scoreDisplay);
        if ($capstoneMode === 'INTERNSHIP' && is_array($project['enterprise_evaluation'] ?? null)) {
            $entScoreRaw = $project['enterprise_evaluation']['total_score'] ?? null;
            $entScoreFmt = ($entScoreRaw !== null && is_numeric($entScoreRaw))
                ? number_format((float)$entScoreRaw, 2, '.', '')
                : $entScoreRaw;
            $html .= $field('Điểm đánh giá từ Doanh nghiệp', $entScoreFmt);
        } else {
            $html .= $field('Ngày bảo vệ hội đồng', is_array($defense) ? ($defense['defense_date'] ?? null) : null);
        }
        $html .= '</dl>';

        // Deliverables & Weekly Progress inside CV Experience
        $milestones = is_array($project['milestones'] ?? null) ? $project['milestones'] : [];
        $weeklyReports = is_array($project['weekly_reports'] ?? null) ? $project['weekly_reports'] : [];
        $documents = is_array($project['submissions'] ?? null) ? $project['submissions'] : [];

        $html .= '<div class="ep-portfolio-deliverables">';

        $html .= '<div class="ep-portfolio-deliverable-col">';
        $html .= '<div class="ep-portfolio-section-head"><h3 class="ep-portfolio-subheading">' . $icon('flag') . '<span>Mốc tiến độ đã kiểm duyệt</span></h3></div>';
        if ($milestones === []) {
            $html .= '<p class="ep-empty-note">Chưa có mốc tiến độ trong phạm vi truy cập.</p>';
        } else {
            $html .= '<div class="ep-portfolio-milestone-list">';
            foreach ($milestones as $milestone) {
                $html .= '<div class="ep-portfolio-milestone-card"><dl>'
                    . $field('Mốc tiến độ', $milestone['phase_name'] ?? null)
                    . $field('Trạng thái', $milestone['status'] ?? null)
                    . $field('Thời điểm nộp', $milestone['submitted_at'] ?? null)
                    . '</dl></div>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';

        $html .= '<div class="ep-portfolio-deliverable-col">';
        $html .= '<div class="ep-portfolio-section-head"><h3 class="ep-portfolio-subheading">' . $icon('inventory_2') . '<span>Hồ sơ nghiệm thu &amp; Nhật ký tuần</span></h3><span class="ep-provenance" data-provenance="EVIDENCE_BACKED">Minh chứng đã kiểm duyệt</span></div>';

        if ($weeklyReports !== []) {
            $isInternLockedOrCompleted = !empty($project['is_locked'])
                || in_array(strtolower((string)($project['status'] ?? '')), ['completed'], true);
            $html .= '<div class="ep-portfolio-week-strip">';
            foreach ($weeklyReports as $wr) {
                $wkNum = $wr['week_number'] ?? null;
                $wkStatusRaw = strtolower((string)($wr['status'] ?? ''));
                $wkStatusVi = self::STATUS_LABELS[$wkStatusRaw] ?? (string)($wr['status'] ?? '');
                $entVer = !empty($wr['enterprise_verified'])
                    || strtolower((string)($wr['enterprise_verified_status'] ?? '')) === 'verified'
                    || ($isInternLockedOrCompleted && trim((string)($wr['company_comment'] ?? '')) !== '');
                $isApprovedChip = $entVer || in_array($wkStatusRaw, ['approved', 'completed', 'verified'], true);
                $chipClass = 'ep-portfolio-week-chip' . ($isApprovedChip ? '' : ' ep-portfolio-week-chip--pending');
                $chipSuffix = $entVer ? ' · DN xác thực' : (!$isApprovedChip && $wkStatusVi !== '' ? ' · ' . $wkStatusVi : '');
                $html .= '<span class="' . $chipClass . '">Tuần ' . self::e($wkNum) . self::e($chipSuffix) . '</span>';
            }
            $html .= '</div>';
        }

        if ($documents === []) {
            $html .= '<p class="ep-empty-note">Chưa có minh chứng trong phạm vi truy cập.</p>';
        } else {
            foreach ($documents as $doc) {
                $rawDocStatus = (string)($doc['status'] ?? '');
                $docStatusVi = self::STATUS_LABELS[strtolower($rawDocStatus)] ?? $rawDocStatus;
                $docIdLabel = (isset($doc['id']) && is_numeric($doc['id'])) ? ' #' . self::e($doc['id']) : '';
                $html .= '<div class="ep-portfolio-doc-item"><span>Hồ sơ nộp' . $docIdLabel . ': <strong>' . self::e($docStatusVi) . '</strong></span><span>' . self::e($doc['submitted_at'] ?? null) . '</span></div>';
            }
        }
        $html .= '</div>';

        $html .= '</div>'; // .ep-portfolio-deliverables
        $html .= '</section>';

        // 3A-bis. Multi-Semester Credit Course Projects with Visual Lineage & Team/Individual Score Breakdown
        if ($courseProjectItems !== []) {
            $html .= '<section class="ep-card ep-portfolio-section" data-ep-section="courses" aria-labelledby="ep-course-projects-heading">';
            $html .= '<div class="ep-portfolio-section-head">';
            $html .= '<h2 id="ep-course-projects-heading">Đồ án Học phần Tín chỉ Đa Học kỳ</h2>';
            $html .= '<span class="ep-provenance" data-provenance="SCHOOL_AUTHORITATIVE">Xác thực từ Nhà trường</span>';
            $html .= '</div>';

            // Quick visual lineage progression chain when >= 2 course projects exist
            if (count($courseProjectItems) >= 2 && !$print) {
                $html .= '<div class="ep-lineage-summary" aria-label="Chuỗi tiến trình đồ án học phần">';
                foreach ($courseProjectItems as $idx => $cpNode) {
                    if ($idx > 0) {
                        $hasParentEdge = !empty($cpNode['lineage_parent_course_code']) || !empty($cpNode['lineage_parent_title']);
                        $html .= '<span class="ep-lineage-summary-edge" aria-hidden="true">'
                            . $icon($hasParentEdge ? 'trending_flat' : 'arrow_forward')
                            . ($hasParentEdge ? '<em>Kế thừa</em>' : '')
                            . '</span>';
                    }
                    $nodeCode = trim((string)($cpNode['course_code'] ?? ('ĐA ' . ($idx + 1))));
                    $nodeScore = (isset($cpNode['final_score']) && is_numeric($cpNode['final_score']))
                        ? number_format((float)$cpNode['final_score'], 2, '.', '')
                        : null;
                    $html .= '<span class="ep-lineage-summary-node">'
                        . '<strong>' . self::e($nodeCode) . '</strong>'
                        . ($nodeScore !== null ? ' <span>' . self::e($nodeScore) . '</span>' : '')
                        . '</span>';
                }
                if ($capstoneMode !== 'BUILDING') {
                    $html .= '<span class="ep-lineage-summary-edge" aria-hidden="true">' . $icon('arrow_forward') . '</span>'
                        . '<span class="ep-lineage-summary-node ep-lineage-summary-node--target">'
                        . '<strong>' . self::e($capstoneMode === 'INTERNSHIP' ? 'TTTN' : 'KLTN') . '</strong>'
                        . ($scoreDisplay !== null ? ' <span>' . self::e($scoreDisplay) . '</span>' : '')
                        . '</span>';
                }
                $html .= '</div>';
            }

            $html .= '<div class="ep-lineage-track">';
            foreach ($courseProjectItems as $cp) {
                $cpCourseLabel = trim((string)($cp['course_code'] ?? '') . (!empty($cp['course_name']) ? ' · ' . (string)$cp['course_name'] : ''));
                $cpSemParts = array_filter([
                    trim((string)($cp['semester'] ?? '')),
                    trim((string)($cp['academic_year'] ?? '')),
                ], static fn(string $v): bool => $v !== '');
                $cpSemLabel = implode(' · ', $cpSemParts);

                $rawRole = strtolower((string)($cp['team_role'] ?? 'individual'));
                $roleLabel = match ($rawRole) {
                    'leader' => 'Trưởng nhóm',
                    'member' => 'Thành viên nhóm',
                    default => 'Cá nhân',
                };
                if (!empty($cp['group_code'])) {
                    $roleLabel .= ' · ' . (string)$cp['group_code'];
                }

                $hasLineage = !empty($cp['lineage_parent_title']) || !empty($cp['lineage_parent_course_code']);
                $lineageParent = trim((!empty($cp['lineage_parent_course_code']) ? ((string)$cp['lineage_parent_course_code'] . ': ') : '') . (string)($cp['lineage_parent_title'] ?? ''));

                $cpFinalNum = (isset($cp['final_score']) && is_numeric($cp['final_score'])) ? (float)$cp['final_score'] : null;
                $cpBaseNum = (isset($cp['group_base_score']) && is_numeric($cp['group_base_score'])) ? (float)$cp['group_base_score'] : null;
                $cpAdjNum = (isset($cp['individual_adjustment']) && is_numeric($cp['individual_adjustment'])) ? (float)$cp['individual_adjustment'] : null;

                $cpScoreFmt = $cpFinalNum !== null ? number_format($cpFinalNum, 2, '.', '') : null;
                $cpBaseFmt = $cpBaseNum !== null ? number_format($cpBaseNum, 2, '.', '') : null;
                $cpAdjFmt = $cpAdjNum !== null ? (($cpAdjNum > 0 ? '+' : '') . number_format($cpAdjNum, 2, '.', '')) : null;

                $html .= '<article class="ep-lineage-item' . ($hasLineage ? ' ep-lineage-item--inherited' : '') . '">';
                $html .= '<div class="ep-lineage-rail" aria-hidden="true"><span class="ep-lineage-dot"></span></div>';
                $html .= '<div class="ep-portfolio-milestone-card ep-lineage-card">';

                if ($hasLineage) {
                    $html .= '<div class="ep-lineage-bridge">'
                        . $icon('subdirectory_arrow_right')
                        . '<span><strong>Kế thừa liên học kỳ</strong> từ ' . self::e($lineageParent !== '' ? $lineageParent : 'Đồ án trước') . '</span>'
                        . '</div>';
                }

                $html .= '<div class="ep-portfolio-capstone-top">';
                $html .= '<div class="ep-portfolio-hero-badges">';
                if ($cpCourseLabel !== '') {
                    $html .= '<span class="ep-portfolio-track-badge">' . $icon('layers') . '<span>' . self::e($cpCourseLabel) . '</span></span>';
                }
                if ($cpSemLabel !== '') {
                    $html .= '<span class="ep-portfolio-pill ep-portfolio-pill--path">' . self::e($cpSemLabel) . '</span>';
                }
                $html .= '<span class="ep-portfolio-pill' . ($rawRole === 'leader' ? ' ep-portfolio-pill--path' : '') . '">' . self::e($roleLabel) . '</span>';
                $html .= '</div>';
                if ($cpScoreFmt !== null) {
                    $html .= '<div class="ep-portfolio-score-badge"><span class="ep-portfolio-score-label">Điểm chốt:</span><span class="ep-portfolio-score-value">' . self::e($cpScoreFmt) . ' / 10</span></div>';
                }
                $html .= '</div>';

                $html .= '<h3 class="ep-portfolio-subheading">' . self::e($cp['topic_title'] ?? null) . '</h3>';

                // Visual Score Breakdown Bar (Team Base + Individual Delta = Final Score)
                if (($cpBaseNum !== null || $cpFinalNum !== null) && !$print) {
                    $baseValForBar = $cpBaseNum ?? $cpFinalNum ?? 0.0;
                    $finalValForBar = $cpFinalNum ?? $baseValForBar;
                    $adjValForBar = $cpAdjNum ?? 0.0;
                    $basePct = min(100.0, max(0.0, ($baseValForBar / 10.0) * 100.0));
                    $bonusPct = $adjValForBar > 0 ? min(100.0 - $basePct, ($adjValForBar / 10.0) * 100.0) : 0.0;
                    $finalPct = min(100.0, max(0.0, ($finalValForBar / 10.0) * 100.0));
                    $adjTone = $adjValForBar > 0 ? 'is-positive' : ($adjValForBar < 0 ? 'is-negative' : 'is-neutral');

                    $html .= '<div class="ep-score-breakdown" aria-label="Phân rã điểm nhóm và cá nhân">';
                    $html .= '<div class="ep-score-formula">';
                    if ($cpBaseFmt !== null) {
                        $html .= '<span class="ep-score-term">Điểm nền nhóm <strong>' . self::e($cpBaseFmt) . '</strong></span>';
                    }
                    if ($cpAdjFmt !== null) {
                        $html .= '<span class="ep-score-op">+</span>'
                            . '<span class="ep-score-delta ' . $adjTone . '">Cá nhân ' . self::e($cpAdjFmt) . '</span>';
                    }
                    if ($cpScoreFmt !== null) {
                        $html .= '<span class="ep-score-op">=</span>'
                            . '<span class="ep-score-final">Chốt sổ <strong>' . self::e($cpScoreFmt) . '/10</strong></span>';
                    }
                    $html .= '</div>';
                    $html .= '<div class="ep-score-bar-track" aria-hidden="true">';
                    if ($adjValForBar > 0 && $cpBaseNum !== null) {
                        $html .= '<span class="ep-score-bar-base" style="width:' . number_format($basePct, 1, '.', '') . '%"></span>';
                        $html .= '<span class="ep-score-bar-bonus" style="left:' . number_format($basePct, 1, '.', '') . '%;width:' . number_format($bonusPct, 1, '.', '') . '%"></span>';
                    } elseif ($adjValForBar < 0 && $cpBaseNum !== null) {
                        $html .= '<span class="ep-score-bar-final-warn" style="width:' . number_format($finalPct, 1, '.', '') . '%"></span>';
                    } else {
                        $html .= '<span class="ep-score-bar-base" style="width:' . number_format($finalPct, 1, '.', '') . '%"></span>';
                    }
                    $html .= '</div>';
                    $html .= '</div>';
                }

                $html .= '<dl class="ep-portfolio-capstone-meta">';
                $html .= $field('Giảng viên phụ trách', $cp['supervisor_name'] ?? null);
                if (!empty($cp['section_code'])) {
                    $html .= $field('Mã lớp học phần', $cp['section_code']);
                }
                if (isset($cp['credits']) && is_numeric($cp['credits'])) {
                    $html .= $field('Số tín chỉ', (string)(int)$cp['credits'] . ' TC');
                }
                if ($cpBaseFmt !== null) {
                    $html .= $field('Điểm nền nhóm', $cpBaseFmt);
                }
                if ($cpAdjFmt !== null) {
                    $html .= $field('Điều chỉnh cá nhân', $cpAdjFmt);
                }
                if ($cpScoreFmt !== null) {
                    $html .= $field('Điểm cá nhân chốt sổ', $cpScoreFmt);
                }
                if ($hasLineage) {
                    $html .= $field('Kế thừa từ đồ án trước', $lineageParent !== '' ? $lineageParent : null);
                }
                $html .= '</dl>';

                $tsaCountCp = isset($cp['tsa_record_count']) && is_numeric($cp['tsa_record_count']) ? (int)$cp['tsa_record_count'] : 0;
                $tsaVerifiedCp = !empty($cp['tsa_verified']) || $tsaCountCp > 0;
                $html .= '<div class="ep-portfolio-week-strip">';
                if ($tsaVerifiedCp) {
                    $html .= '<span class="ep-portfolio-pill ep-portfolio-pill--active" data-provenance="VERIFICATION_ONLY">'
                        . $icon('verified_user')
                        . '<span>Dấu thời gian RFC 3161 TSA — Đã xác thực (' . self::e((string)max(1, $tsaCountCp)) . ' bản ghi) · Không neo Sepolia</span>'
                        . '</span>';
                } else {
                    $html .= '<span class="ep-portfolio-pill" data-provenance="VERIFICATION_ONLY">'
                        . $icon('schedule')
                        . '<span>Dấu thời gian RFC 3161 TSA — Chưa ghi nhận · Không neo Sepolia</span>'
                        . '</span>';
                }
                $html .= '</div>';

                $html .= '</div>'; // .ep-lineage-card
                $html .= '</article>';
            }
            $html .= '</div>'; // .ep-lineage-track
            $html .= '</section>';
        } else {
            $html .= '<section class="ep-card ep-portfolio-section ep-courses-empty" data-ep-section="courses" aria-labelledby="ep-course-projects-empty-heading">'
                . '<div class="ep-portfolio-section-head">'
                . '<h2 id="ep-course-projects-empty-heading">Đồ án Học phần Tín chỉ Đa Học kỳ</h2>'
                . '<span class="ep-provenance" data-provenance="SCHOOL_AUTHORITATIVE">Xác thực từ Nhà trường</span>'
                . '</div>'
                . '<p class="ep-empty-note">Chưa có đồ án học phần tín chỉ nào hoàn tất trong hồ sơ này.</p>'
                . '</section>';
        }

        // 3B. Academic Journey Timeline Section
        $labels = [
            'REGISTRATION_CREATED' => 'Đã ghi nhận đăng ký',
            'TOPIC_APPROVED' => 'Đề tài được duyệt',
            'PROJECT_STARTED' => 'Bắt đầu thực hiện',
            'MILESTONE_SUBMITTED' => 'Đã nộp mốc tiến độ',
            'MILESTONE_REVIEWED' => 'Mốc tiến độ được nhận xét',
            'WEEKLY_REPORT_RECORDED' => 'Đã ghi nhận báo cáo tuần',
            'FINAL_SUBMISSION_RECORDED' => 'Đã ghi nhận bài nộp cuối kỳ',
            'DEFENSE_SCHEDULED' => 'Lịch bảo vệ',
            'COURSE_PROJECT_COMPLETED' => 'Hoàn thành đồ án học phần',
        ];
        $rawEvents = is_array($s['learning_journey']['events'] ?? null) ? $s['learning_journey']['events'] : [];
        $weeklyEvents = array_values(array_filter($rawEvents, static fn(array $ev): bool => ($ev['type'] ?? '') === 'WEEKLY_REPORT_RECORDED'));
        $collapseWeekly = count($weeklyEvents) > 2;
        $weeklySeenCount = 0;

        $html .= '<section class="ep-card" data-ep-section="journey"><h2>Quá trình &amp; Hành trình Học thuật</h2>';
        if ($rawEvents === []) {
            $html .= '<p>Chưa có sự kiện được ghi nhận.</p>';
        } else {
            $html .= '<ol class="ep-timeline">';
            foreach ($rawEvents as $event) {
                $evType = (string)($event['type'] ?? '');
                if ($collapseWeekly && $evType === 'WEEKLY_REPORT_RECORDED') {
                    $weeklySeenCount++;
                    if ($weeklySeenCount < count($weeklyEvents)) {
                        continue;
                    }
                    $firstWeekly = $weeklyEvents[0];
                    $lastWeekly = $weeklyEvents[count($weeklyEvents) - 1];
                    $firstAt = (string)($firstWeekly['occurred_at'] ?? '');
                    $lastAt = (string)($lastWeekly['occurred_at'] ?? '');
                    $rangeNote = ($firstAt !== '' && $firstAt !== $lastAt)
                        ? (' · Từ ' . self::e($firstAt))
                        : '';
                    $html .= '<li><strong>Đã ghi nhận báo cáo tuần (' . count($weeklyEvents) . ' kỳ liên tiếp)</strong><p><time>' . self::e($lastWeekly['occurred_at'] ?? null) . '</time>' . $rangeNote . '</p></li>';
                    continue;
                }
                $evTitle = $labels[$evType] ?? 'Sự kiện học thuật';
                $phaseName = (string)($event['data']['phase_name'] ?? '');
                $weekNum = (string)($event['data']['week_number'] ?? '');
                $courseCodeEv = (string)($event['data']['course_code'] ?? '');
                $topicTitleEv = (string)($event['data']['topic_title'] ?? '');
                $detailSuffix = '';
                if ($phaseName !== '') {
                    $detailSuffix = ' · ' . self::e($phaseName);
                } elseif ($weekNum !== '') {
                    $detailSuffix = ' · Tuần ' . self::e($weekNum);
                } elseif ($courseCodeEv !== '' || $topicTitleEv !== '') {
                    $cpPartsEv = array_filter([$courseCodeEv, $topicTitleEv], static fn(string $v): bool => $v !== '');
                    $detailSuffix = ' · ' . self::e(implode(' — ', $cpPartsEv));
                }
                $html .= '<li><strong>' . self::e($evTitle) . '</strong><p><time>' . self::e($event['occurred_at'] ?? null) . '</time>' . $detailSuffix . '</p></li>';
            }
            $html .= '</ol>';
        }
        $html .= '</section>';

        $html .= '</div>'; // .ep-portfolio-main-col

        // ================= CV SIDEBAR COLUMN (1fr) =================
        $html .= '<div class="ep-portfolio-side-col">';

        // 4A. Digital Credentials & Blockchain Proof Section
        $html .= '<section class="ep-card ep-portfolio-vault" data-ep-section="vault" aria-labelledby="ep-lifecycle">';
        $html .= '<div class="ep-portfolio-section-head"><h2 id="ep-lifecycle">'
            . ($credentials === null ? 'Trạng thái hồ sơ' : 'Chứng nhận Số &amp; Blockchain')
            . '</h2><span class="ep-provenance" data-provenance="VERIFICATION_ONLY">Xác minh hậu kiểm</span></div>';

        if ($credentials === null) {
            $html .= '<div class="ep-portfolio-credential-card"><p data-credential-availability="NOT_AVAILABLE"><strong>Chưa có dữ liệu vòng đời chứng nhận</strong></p><p>Chưa có nguồn xác nhận vòng đời cấp chứng thư. Không suy diễn tốt nghiệp từ điểm số.</p></div>';
        } else {
            if ($credentials === []) {
                $html .= '<div class="ep-portfolio-credential-card"><p><strong>Chưa có chứng nhận học thuật đã cấp.</strong></p><p>Chứng nhận số Ed25519 chỉ phát hành sau khi Khoa khóa sổ điểm chính thức.</p></div>';
            }
            foreach ($credentials as $c) {
                $state = (string)($c['status'] ?? 'NOT_ELIGIBLE');
                $isTamperedCred = $state !== 'REVOKED' && (
                    !empty($c['tampered'])
                    || (($c['trust']['chain'] ?? '') === 'DATA_TAMPERED')
                    || (($c['trust']['local'] ?? '') === 'DATA_TAMPERED')
                );
                $credPillTone = match ($state) {
                    'ACTIVE', 'ISSUED', 'GRADUATION_CONFIRMED' => $isTamperedCred ? 'ep-portfolio-pill--revoked' : 'ep-portfolio-pill--active',
                    'REVOKED' => 'ep-portfolio-pill--revoked',
                    default => 'ep-portfolio-pill--building',
                };
                $versionSuffix = isset($c['version']) && is_numeric($c['version']) ? 'Phiên bản v' . self::e($c['version']) : '';
                $html .= '<div class="ep-portfolio-credential-card">';
                $html .= '<div class="ep-portfolio-hero-badges">'
                    . '<span data-lifecycle="' . self::e($state) . '" class="ep-portfolio-pill ' . $credPillTone . '">' . self::e(self::LIFECYCLE_LABELS[$state]) . '</span>'
                    . ($versionSuffix !== '' ? '<span class="ep-portfolio-pill">' . $versionSuffix . '</span>' : '')
                    . ($isTamperedCred ? '<span class="ep-portfolio-pill ep-portfolio-pill--revoked" data-tamper-alert="true">Cảnh báo toàn vẹn dữ liệu</span>' : ($hasVerifiedOnChain ? '<span class="ep-portfolio-pill ep-portfolio-pill--onchain">Đã xác thực Sepolia</span>' : ''))
                    . '</div>';

                if (!empty($c['revoked']) && is_array($c['revocation'] ?? null)) {
                    $revAt = $c['revocation']['revoked_at'] ?? null;
                    $revReason = $c['revocation']['reason'] ?? null;
                    $html .= '<p>Thu hồi: ' . self::e($revAt) . ($revReason !== null ? ' · ' . self::e($revReason) : '') . '</p>';
                }

                if ($isTamperedCred) {
                    $html .= '<p>Toàn vẹn Ed25519 / Snapshot: <strong>Không khớp (Phát hiện chỉnh sửa sau phát hành)</strong></p>';
                }

                if (isset($c['trust']) && is_array($c['trust'])) {
                    $trust = $c['trust'];
                    [$verified, $chainStatus, $chainStatusVi, $e] = self::evaluateCredentialChain($trust);
                    if (!$isTamperedCred && ($trust['local'] ?? '') === 'LOCAL_PROOF_VALID') {
                        $html .= '<p>Chữ ký số Ed25519 / RFC 8785: <strong>Hợp lệ</strong></p>';
                    }
                    $html .= '<p class="ep-portfolio-chain-status" data-credential-chain>Anchor chứng nhận: ' . self::e($chainStatus) . ' <span>(' . self::e($chainStatusVi) . ')</span></p>';

                    if ($verified && !$isTamperedCred && is_array($e)) {
                        $html .= '<div class="ep-portfolio-onchain-box">';
                        $html .= '<p><strong>Bằng chứng Ethereum Sepolia (Chain ID: 11155111)</strong></p>';
                        $html .= '<p>Mã giao dịch: <a class="ep-portfolio-hash" rel="noopener noreferrer" target="_blank" href="https://sepolia.etherscan.io/tx/' . self::e($e['tx_hash']) . '">' . self::e($e['tx_hash']) . '</a></p>';
                        if (!empty($e['merkle_root'])) {
                            $html .= '<p>Merkle Root: <span class="ep-portfolio-hash">' . self::e($e['merkle_root']) . '</span></p>';
                        }
                        $metaChips = [];
                        if (isset($e['batch_id']) && $e['batch_id'] !== '') {
                            $metaChips[] = '<p><strong>Lô:</strong> #' . self::e($e['batch_id']) . '</p>';
                        }
                        if (isset($e['block_number']) && $e['block_number'] !== '') {
                            $metaChips[] = '<p><strong>Khối:</strong> #' . self::e($e['block_number']) . '</p>';
                        }
                        if (!empty($e['block_timestamp'])) {
                            $metaChips[] = '<p><strong>Thời điểm:</strong> ' . self::e($e['block_timestamp']) . '</p>';
                        }
                        if ($metaChips !== []) {
                            $html .= '<div class="ep-portfolio-onchain-grid">' . implode('', $metaChips) . '</div>';
                        }
                        $html .= '</div>';
                    }
                }
                $html .= '</div>';
            }
        }

        if (($integrity['availability'] ?? '') === 'AVAILABLE') {
            $tsaDisplayCount = $tsaCount ?? 0;
            $copyDisplayCount = $copyCount ?? 0;
            $tsaText = $tsaDisplayCount > 0 ? ('Dấu thời gian RFC 3161: ' . $tsaDisplayCount . ' bản ghi xác thực') : 'Dấu thời gian RFC 3161: Chưa phát sinh';
            $copyText = $copyDisplayCount > 0 ? ('Sổ cái bản quyền: ' . $copyDisplayCount . ' bản ghi') : 'Sổ cái bản quyền: Chưa phát sinh';
            $html .= '<div class="ep-portfolio-evidence-strip">'
                . '<span class="ep-portfolio-evidence-chip">' . $icon('schedule') . '<span>' . self::e($tsaText) . '</span></span>'
                . '<span class="ep-portfolio-evidence-chip">' . $icon('gavel') . '<span>' . self::e($copyText) . '</span></span>'
                . '</div>';
        }

        if ($pmVerified) {
            $pmBatchId = (string)($pmEv['batch_id'] ?? ($pmTrust['batch_id'] ?? ''));
            $pmBlockNum = (string)($pmEv['block_number'] ?? ($pmTrust['block_number'] ?? ''));
            $pmBlockTs = (string)($pmEv['block_timestamp'] ?? ($pmTrust['block_timestamp'] ?? ''));
            $html .= '<details class="ep-vault-scope-box ep-vault-scope-box--verified" open data-profile-merkle-state="VERIFIED_ON_CHAIN">';
            $html .= '<summary>Phạm vi xác thực toàn hồ sơ (Profile Merkle Snapshot v1 · Đã neo Sepolia)</summary>';
            $html .= '<dl>' . $field('Merkle tổng thể hồ sơ', 'VERIFIED_4_OF_4_SECTIONS') . $field('Xác thực blockchain', 'PROFILE_CHAIN_ANCHOR_VERIFIED') . '</dl>';
            $html .= '<div class="ep-profile-merkle-chips">'
                . '<span class="ep-portfolio-pill ep-portfolio-pill--active">' . $icon('verified') . '<span>Tổng kết học vụ</span></span>'
                . '<span class="ep-portfolio-pill ep-portfolio-pill--active">' . $icon('verified') . '<span>Chuỗi Đồ án HP</span></span>'
                . '<span class="ep-portfolio-pill ep-portfolio-pill--active">' . $icon('verified') . '<span>Công trình tốt nghiệp</span></span>'
                . '<span class="ep-portfolio-pill ep-portfolio-pill--active">' . $icon('verified') . '<span>Bảo chứng TSA &amp; Bản quyền</span></span>'
                . '</div>';
            $html .= '<div class="ep-profile-merkle-proof">';
            $html .= '<p><strong>Profile Merkle Root:</strong> <span class="ep-portfolio-hash">' . self::e($pmProfileRoot) . '</span></p>';
            $html .= '<p><strong>Batch Merkle Root:</strong> <span class="ep-portfolio-hash">' . self::e($pmBatchRoot) . '</span></p>';
            $html .= '<p><strong>Giao dịch Sepolia:</strong> <a class="ep-portfolio-hash" rel="noopener noreferrer" target="_blank" href="https://sepolia.etherscan.io/tx/' . self::e($pmTxHash) . '">' . self::e($pmTxHash) . '</a></p>';
            $pmMeta = [];
            if ($pmBatchId !== '') {
                $pmMeta[] = '<p><strong>Lô:</strong> #' . self::e($pmBatchId) . '</p>';
            }
            if ($pmBlockNum !== '') {
                $pmMeta[] = '<p><strong>Khối:</strong> #' . self::e($pmBlockNum) . '</p>';
            }
            if ($pmBlockTs !== '') {
                $pmMeta[] = '<p><strong>Thời điểm:</strong> ' . self::e($pmBlockTs) . '</p>';
            }
            if ($pmMeta !== []) {
                $html .= '<div class="ep-portfolio-onchain-grid">' . implode('', $pmMeta) . '</div>';
            }
            $html .= '</div>';
            $html .= '<p class="ep-vault-scope-note">Bốn phân vùng học thuật chính thức đã được đóng gói vào cây Merkle 4 lá (EP-MERKLE-SNAPSHOT-V1); anchor từng chứng nhận riêng lẻ hiển thị phía trên không đồng nghĩa toàn bộ hồ sơ đã được neo khi chưa có Profile Merkle Snapshot.</p>';
            $html .= '</details>';
        } elseif ($pmIsRevoked) {
            $html .= '<details class="ep-vault-scope-box ep-vault-scope-box--tampered" open data-profile-merkle-state="REVOKED">';
            $html .= '<summary>Phạm vi xác thực toàn hồ sơ (Profile Merkle Snapshot v1 · Đã thu hồi)</summary>';
            $html .= '<dl>' . $field('Merkle tổng thể hồ sơ', 'PROFILE_REVOKED') . $field('Xác thực blockchain', 'PROFILE_REVOKED') . '</dl>';
            $html .= '<p class="ep-vault-scope-note">Chứng nhận tốt nghiệp đã bị thu hồi; bằng chứng neo trước đó không còn hiệu lực và anchor riêng lẻ không đồng nghĩa toàn bộ hồ sơ đã được neo.</p>';
            $html .= '</details>';
        } elseif ($pmIsTampered) {
            $tamperedLabels = is_array($pmTrust['tampered_labels_vi'] ?? null) ? $pmTrust['tampered_labels_vi'] : [];
            $html .= '<details class="ep-vault-scope-box ep-vault-scope-box--tampered" open data-profile-merkle-state="DATA_TAMPERED">';
            $html .= '<summary>Phạm vi xác thực toàn hồ sơ (Profile Merkle Snapshot v1 · Cảnh báo toàn vẹn)</summary>';
            $html .= '<dl>' . $field('Merkle tổng thể hồ sơ', 'PROFILE_DATA_TAMPERED') . $field('Xác thực blockchain', 'DATA_TAMPERED') . '</dl>';
            if ($tamperedLabels !== []) {
                $html .= '<div class="ep-profile-merkle-chips">';
                foreach ($tamperedLabels as $tLabel) {
                    $html .= '<span class="ep-portfolio-pill ep-portfolio-pill--revoked">' . $icon('warning') . '<span>Sai lệch: ' . self::e($tLabel) . '</span></span>';
                }
                $html .= '</div>';
            }
            $html .= '<p class="ep-vault-scope-note">Phát hiện dữ liệu hồ sơ không khớp bản đóng băng mật mã sau phát hành; anchor từng chứng nhận hiển thị riêng phía trên không đồng nghĩa toàn bộ hồ sơ đã được neo hợp lệ.</p>';
            $html .= '</details>';
        } else {
            $html .= '<details class="ep-vault-scope-box">';
            $html .= '<summary>Phạm vi xác thực toàn hồ sơ (Giải thích kỹ thuật)</summary>';
            $html .= '<dl>' . $field('Merkle tổng thể hồ sơ', 'NOT_AVAILABLE') . $field('Xác thực blockchain', 'NOT_AVAILABLE') . '</dl>';
            $html .= '<p class="ep-vault-scope-note">Anchor từng chứng nhận hiển thị riêng phía trên; không đồng nghĩa toàn bộ hồ sơ đã được neo.</p>';
            $html .= '</details>';
        }
        $html .= '</section>';

        // 4B. CV Sidebar: Profile Scope & Data Provenance Rules
        $html .= '<section class="ep-card" data-ep-section="provenance"><h2>Thông tin Hồ sơ &amp; Nguồn gốc</h2>';
        $html .= '<p data-profile-availability>Phạm vi dữ liệu: <strong>' . self::e($metaStatusLabel) . ' (' . self::e($metaStatus) . ')</strong></p>';
        $html .= '<dl>'
            . '<div class="ep-field"><span class="ep-provenance" data-provenance="SELF_DECLARED / STUDENT_PROVIDED">Sinh viên tự khai báo</span><p>Kỹ năng tự khai báo quản lý riêng tại Hồ sơ cá nhân, không phải năng lực đã kiểm chứng.</p></div>'
            . '<div class="ep-field"><span class="ep-provenance" data-provenance="AI_SUGGESTED">AI gợi ý tham khảo</span><p>Gợi ý từ AI chỉ hỗ trợ tham khảo, tuyệt đối không thay thế quyết định học thuật.</p></div>'
            . '</dl>';
        $html .= '</section>';

        // 4C. Admin-Only Diagnostics
        if ($actorContext === 'admin') {
            $html .= '<section class="ep-card ep-admin-diag" data-ep-section="admin-diag"><h2>Chẩn đoán hệ thống</h2><dl>'
                . $field('Phiên bản Schema', $metadata['schema_version'] ?? null)
                . $field('Authority', $metadata['authority'] ?? null)
                . '</dl></section>';
        }

        $html .= '</div>'; // .ep-portfolio-side-col
        $html .= '</div>'; // .ep-portfolio-body-grid

        // 5. CV Footer Action Bar (Screen Only)
        if (!$print) {
            $html .= '<nav class="ep-actions ep-portfolio-actions" aria-label="Thao tác hồ sơ">';
            if ($actorContext === 'student') {
                $html .= '<a class="ep-button" href="' . $baseUrl . '/student/academic-credential.php">' . $icon('workspace_premium') . '<span>Chứng nhận hoàn tất học thuật</span></a>'
                    . '<a class="ep-button" href="' . $baseUrl . '/student/e-profile-print.php">' . $icon('print') . '<span>Bản in hồ sơ của tôi</span></a>'
                    . '<a class="ep-button" href="' . $baseUrl . '/verify-e-profile.php">' . $icon('fact_check') . '<span>Kiểm tra proof công khai</span></a>'
                    . '<a class="ep-button" href="' . $baseUrl . '/student/profile.php">' . $icon('person') . '<span>Hồ sơ cá nhân</span></a>';
            } elseif ($actorContext === 'secretary' || $actorContext === 'dean') {
                $html .= '<button type="button" class="ep-button" onclick="window.print()">' . $icon('print') . '<span>In trang bằng trình duyệt</span></button>'
                    . '<a class="ep-button" href="' . $baseUrl . '/' . ($actorContext === 'secretary' ? 'admin' : $actorContext) . '/dashboard.php">' . $icon('arrow_back') . '<span>Quay lại quản lý</span></a>';
            } elseif ($actorContext === 'lecturer') {
                $html .= '<a class="ep-button" href="' . $baseUrl . '/lecturer/dashboard.php">' . $icon('arrow_back') . '<span>Quay lại danh sách hướng dẫn</span></a>';
            } elseif ($actorContext === 'admin') {
                $html .= '<a class="ep-button" href="' . $baseUrl . '/admin/dashboard.php">' . $icon('arrow_back') . '<span>Quay lại quản lý</span></a>';
            }
            $html .= '</nav>';
        }

        return $html . '</main>';
    }
}
