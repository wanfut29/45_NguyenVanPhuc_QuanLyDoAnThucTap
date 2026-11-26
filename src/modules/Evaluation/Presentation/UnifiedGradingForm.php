<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Presentation;

final class UnifiedGradingForm
{
    private static function escape(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? 'Chưa xác lập'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Offline stylesheet links serving compiled Tailwind and self-hosted fonts/icons. */
    private static function localAssetLinks(): string
    {
        $baseUrl = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        $tailwindHref = htmlspecialchars($baseUrl . '/assets/css/tailwind-compiled.css', ENT_QUOTES, 'UTF-8');
        $fontsHref = htmlspecialchars($baseUrl . '/assets/css/fonts.css', ENT_QUOTES, 'UTF-8');
        return '<link rel="stylesheet" href="' . $tailwindHref . '"><link rel="stylesheet" href="' . $fontsHref . '">';
    }

    public static function html(array $view, string $csrf = '', bool $export = false): string
    {
        $ctx = $view['context'];
        $scope = $ctx['scope'];
        $assessmentType = $scope['assessment_type'] ?? '';
        
        $typeShort = match ($assessmentType) {
            'DATN' => 'DATN',
            'KLTN' => 'KLTN',
            'TTTN' => 'TTTN',
            default => 'DATN / KLTN - classification not established',
        };

        $typeVietnamese = match ($assessmentType) {
            'DATN' => 'Đồ án tốt nghiệp (DATN)',
            'KLTN' => 'Khóa luận tốt nghiệp (KLTN)',
            'TTTN' => 'Thực tập tốt nghiệp (TTTN)',
            default => 'Đồ án / Khóa luận tốt nghiệp',
        };

        $scopeLabels = [
            'term'             => 'Học kỳ',
            'academic_year'    => 'Năm học',
            'round'            => 'Đợt xét duyệt',
            'cohort'           => 'Khóa sinh viên',
            'faculty'          => 'Khoa / Đơn vị quản lý',
            'program'          => 'Chương trình đào tạo',
            'effective_period' => 'Kỳ áp dụng quy chế',
        ];

        $policyApproved = (($ctx['policy']['status'] ?? '') === 'POLICY_APPROVED');
        $hasTotal = ($view['total'] ?? null) !== null;
        $formattedTotal = $hasTotal ? number_format((float) $view['total'], 2, '.', '') : 'Chưa tính toán';

        // Nếu là xuất bản in PDF (Dompdf), dùng layout tương thích hoàn chỉnh
        if ($export) {
            $regId = (int)$view['registration_id'];
            $isOfficial = $policyApproved && $hasTotal && in_array($view['workflow_state'] ?? '', ['FINALIZED', 'LOCKED', 'SCORED'], true);
            $html = '<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>' . ($isOfficial ? 'Phiếu đánh giá QĐ 369 #' : 'Bản in phiếu chấm điểm nội bộ #') . $regId . '</title><style>'
                . '@page{size:A4 portrait;margin:15mm 15mm 20mm}body{font-family:\'DejaVu Sans\',sans-serif;font-size:10pt;line-height:1.5;color:#111}'
                . 'table{width:100%;border-collapse:collapse;margin:10px 0}th,td{padding:6px 8px;vertical-align:top}'
                . '.bordered th,.bordered td{border:1px solid #888}'
                . '.header-table{width:100%;border-collapse:collapse;margin-bottom:15px}'
                . '.header-table td{border:none;padding:2px 4px}'
                . 'h1{text-align:center;font-size:14pt;margin:12px 0 4px;text-transform:uppercase}'
                . 'h2{font-size:11pt;margin:12px 0 4px}'
                . '.watermark{font-weight:bold;color:' . ($isOfficial ? '#047857' : '#b91c1c') . ';text-align:center;font-size:9pt;margin:4px 0 10px;text-transform:uppercase;letter-spacing:1px}'
                . '.pending{background:' . ($policyApproved ? '#ecfdf5;padding:8px 12px;border:1px solid #10b981;font-size:8.5pt;margin:10px 0;border-radius:4px;color:#065f46' : '#fef3c7;padding:8px 12px;border:1px solid #f59e0b;font-size:8.5pt;margin:10px 0;border-radius:4px;color:#92400e') . '}'
                . '.remark-box{background:#f8fafc;padding:10px;border:1px solid #cbd5e1;font-size:9.5pt;white-space:pre-wrap}'
                . '.sign-table{width:100%;border-collapse:collapse;margin-top:30px}'
                . '.sign-table td{border:none;text-align:center;vertical-align:top;width:33.3%}'
                . '</style></head><body>';

            // Quốc hiệu & Tiêu ngữ
            $html .= '<table class="header-table"><tr>';
            $html .= '<td style="width:50%;text-align:left;"><strong>BỘ GIÁO DỤC VÀ ĐÀO TẠO</strong><br><strong>TRƯỜNG ĐH KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</strong><br><span style="font-size:9pt;color:#475569;">Khoa Công nghệ Thông tin</span><br><span style="font-size:8pt;color:#64748b;">Hồ sơ: #REG-' . $regId . '</span></td>';
            $html .= '<td style="width:50%;text-align:right;"><strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong><br><strong>Độc lập - Tự do - Hạnh phúc</strong><br><span style="font-size:8pt;color:#64748b;">Cần Thơ, ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y') . '</span></td>';
            $html .= '</tr></table>';

            $html .= '<h1>Phiếu Đánh Giá ' . self::escape($typeVietnamese) . '</h1>';
            $html .= '<p class="watermark">' . ($isOfficial ? 'CHÍNH THỨC — QĐ 369/QĐ-ĐHKTCN (BM 2.5)' : 'DRAFT / NOT OFFICIAL — BẢN NHÁP NỘI BỘ') . '</p>';
            $html .= '<p style="text-align:center;font-size:9.5pt;margin:0 0 10px;color:#475569;">Lưu vết thẩm định chuyên môn · Unified grading: <strong>' . self::escape($typeShort) . '</strong></p>';
            
            $html .= '<p class="pending" role="status"><strong>' . self::escape($ctx['policy']['status']) . ' (' . self::escape($ctx['policy']['version'] ?? '') . ').</strong> ' . ($policyApproved ? 'Áp dụng công thức CT1/CT2 theo QĐ 369/QĐ-ĐHKTCN (03/04/2025) & Điều 14.' : 'Phê duyệt, chốt điểm và công bố chính thức đang tạm khóa.') . '</p>';

            $html .= '<table class="bordered"><tbody>';
            $html .= '<tr><th style="width:30%;background:#f1f5f9;text-align:left;">Tên đề tài</th><td><strong>' . self::escape($ctx['title']) . '</strong></td></tr>';
            $html .= '<tr><th style="background:#f1f5f9;text-align:left;">Mã đăng ký & Phân loại</th><td>Hồ sơ #REG-' . $regId . ' · Phân loại: ' . self::escape($typeShort) . ' (' . self::escape($typeVietnamese) . ')</td></tr>';
            foreach (['cohort', 'term', 'academic_year', 'round', 'faculty', 'program', 'effective_period'] as $field) {
                $html .= '<tr><th style="background:#f1f5f9;text-align:left;">' . self::escape($scopeLabels[$field] ?? $field) . '</th><td>' . self::escape($scope[$field] ?? null) . '</td></tr>';
            }
            $html .= '<tr><th style="background:#f1f5f9;text-align:left;">Thẩm quyền đánh giá</th><td>Được phân công thẩm định chuyên môn; binding: <code style="font-size:8pt;">' . self::escape($ctx['binding']) . '</code></td></tr>';
            $html .= '<tr><th style="background:#f1f5f9;text-align:left;">Lưu vết & Phiên bản</th><td>Lịch sử: ' . (int)$view['history_count'] . ' bản ghi · Bản ghi: #' . (int)$view['record_version'] . ' · Trạng thái: ' . self::escape($view['workflow_state']) . '</td></tr>';
            $html .= '<tr><th style="background:#f1f5f9;text-align:left;">Quy chế & Kết quả</th><td>Phiên bản: ' . self::escape($ctx['policy']['version'] ?? 'Chưa phê duyệt') . ' · Tổng điểm: <strong>' . self::escape($formattedTotal) . ($hasTotal ? '/10' : '') . '</strong></td></tr>';
            $html .= '</tbody></table>';

            $html .= '<h2>Ghi chú & Nhận xét riêng / Private draft comments</h2>';
            $html .= '<div class="remark-box">' . self::escape($view['draft']['remark'] ?? 'Chưa có nhận xét') . '</div>';
            if (!empty($view['draft']['evidence_refs'])) {
                $html .= '<p style="font-size:9pt;margin-top:6px;"><strong>Minh chứng liên kết:</strong> ' . self::escape(implode(', ', $view['draft']['evidence_refs'])) . '</p>';
            }

            $html .= '<table class="sign-table"><tr>';
            $html .= '<td><strong>CÁN BỘ CHẤM ĐIỂM</strong><br><span style="font-size:8pt;color:#64748b;">(Ký và ghi rõ họ tên)</span><br><br><br><span style="font-size:8pt;color:#475569;">Xác nhận lưu vết điện tử</span></td>';
            $html .= '<td><strong>THƯ KÝ HỘI ĐỒNG</strong><br><span style="font-size:8pt;color:#64748b;">(Ký và ghi rõ họ tên)</span><br><br><br><span style="font-size:8pt;color:#475569;">Chờ thông qua</span></td>';
            $html .= '<td><strong>CHỦ TỊCH HỘI ĐỒNG</strong><br><span style="font-size:8pt;color:#64748b;">(Ký và ghi rõ họ tên)</span><br><br><br><span style="font-size:8pt;color:#475569;">Chờ phê duyệt</span></td>';
            $html .= '</tr></table>';

            $html .= '</body></html>';
            return $html;
        }

        // Giao diện web hoàn chỉnh hiện đại phong cách Apple Bento UI
        $isLocked = ($view['workflow_state'] === 'LOCKED');
        $statusBadge = $isLocked
            ? ['label' => 'Đã khóa bảo vệ (LOCKED)', 'class' => 'bg-emerald-500/10 text-emerald-700 border-emerald-500/20', 'icon' => 'lock']
            : ['label' => 'Bản nháp đang mở (DRAFT)', 'class' => 'bg-blue-500/10 text-blue-700 border-blue-500/20', 'icon' => 'edit_note'];

        $html = '<!doctype html><html lang="vi" class="h-full bg-slate-50"><head><meta charset="utf-8">';
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1">';
        $html .= '<title>Hồ sơ chấm điểm #' . (int)$view['registration_id'] . ' — Smart-Thesis</title>';
        $html .= self::localAssetLinks();
        $html .= '<style>
            body { font-family: "Inter", system-ui, -apple-system, sans-serif; font-size-adjust: from-font; line-height: 1.6; }
            h1, h2, h3, h4, .font-headline { font-family: "Plus Jakarta Sans", "Inter", system-ui, sans-serif; font-size-adjust: from-font; }
            .material-symbols-outlined { font-variation-settings: "FILL" 0, "wght" 500, "GRAD" 0, "opsz" 24; }
            .bento-card { transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
            .bento-card:hover { transform: translateY(-3px); }
        </style>';
        $html .= '</head><body class="min-h-full flex flex-col text-slate-800 antialiased selection:bg-blue-500/20">';

        $html .= '<div class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 flex-1">';

        // TOP NAVIGATION & BREADCRUMB
        $html .= '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200/80 pb-5">';
        $html .= '<div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-widest">';
        $html .= '<a href="council.php" class="hover:text-blue-600 transition-colors flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">gavel</span><span>Hội đồng bảo vệ</span></a>';
        $html .= '<span class="text-slate-300">/</span>';
        $html .= '<span class="text-slate-700">Phiếu chấm điểm học thuật #' . (int)$view['registration_id'] . '</span>';
        $html .= '</div>';
        $html .= '<div class="flex items-center gap-2.5">';
        $html .= '<a href="council.php" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold uppercase tracking-wider transition-all flex items-center gap-1.5 shadow-sm no-underline">';
        $html .= '<span class="material-symbols-outlined text-[16px]">arrow_back</span><span>Về Lịch Hội đồng</span></a>';
        $html .= '<a href="assessment_document.php?kind=UNIFIED_DRAFT&amp;reg_id=' . (int)$view['registration_id'] . '" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-blue-600 hover:bg-blue-50 text-xs font-bold uppercase tracking-wider transition-all flex items-center gap-1.5 shadow-sm no-underline">';
        $html .= '<span class="material-symbols-outlined text-[16px]">visibility</span><span>Xem bản nháp in</span></a>';
        $html .= '<a href="assessment_document.php?kind=UNIFIED_DRAFT&amp;format=pdf&amp;reg_id=' . (int)$view['registration_id'] . '" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-black text-xs font-bold uppercase tracking-wider transition-all flex items-center gap-1.5 shadow-md shadow-slate-900/15 no-underline">';
        $html .= '<span class="material-symbols-outlined text-[16px]">picture_as_pdf</span><span>Tải bản nháp PDF</span></a>';
        $html .= '</div></div>';

        // HERO SECTION
        $html .= '<div class="bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 text-white rounded-3xl p-6 sm:p-10 shadow-xl border border-slate-800 relative overflow-hidden">';
        $html .= '<div class="absolute -right-16 -top-16 w-64 h-64 bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>';
        $html .= '<div class="relative z-10 space-y-4">';
        $html .= '<div class="flex flex-wrap items-center gap-2.5">';
        $html .= '<span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-blue-500/20 text-blue-400 border border-blue-500/30">Hồ sơ chấm điểm · Unified grading: ' . self::escape($typeShort) . '</span>';
        $html .= '<span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/30">BẢN NHÁP NỘI BỘ · DRAFT / NOT OFFICIAL</span>';
        $html .= '<span class="px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider ' . $statusBadge['class'] . ' bg-white/10 text-white border-white/20 flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">' . $statusBadge['icon'] . '</span>' . self::escape($statusBadge['label']) . '</span>';
        $html .= '</div>';
        $html .= '<h1 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight leading-tight">' . self::escape($ctx['title']) . '</h1>';
        $html .= '<div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs sm:text-sm text-slate-300 font-medium pt-2 border-t border-white/10">';
        $html .= '<span><strong>Hồ sơ số:</strong> #' . (int)$view['registration_id'] . '</span>';
        $html .= '<span><strong>Phân loại:</strong> ' . self::escape($typeVietnamese) . '</span>';
        if (!empty($scope['term']) || !empty($scope['academic_year'])) {
            $html .= '<span><strong>Đợt học vụ:</strong> ' . self::escape($scope['term'] ?? '') . ' (' . self::escape($scope['academic_year'] ?? '') . ')</span>';
        }
        $html .= '</div></div></div>';

        // STATUS / POLICY NOTICE
        if ($policyApproved) {
            $html .= '<div class="bg-emerald-50 border border-emerald-200/80 rounded-2xl p-4 sm:p-5 flex items-start gap-3.5 shadow-sm" role="alert">';
            $html .= '<span class="material-symbols-outlined text-emerald-600 text-2xl shrink-0 mt-0.5">verified</span>';
            $html .= '<div class="text-xs sm:text-sm text-emerald-950 leading-relaxed">';
            $html .= '<p class="pending font-bold tracking-tight mb-1" role="status">' . self::escape($ctx['policy']['status']) . ' · ' . self::escape($ctx['policy']['version'] ?? '') . ' — QĐ 369/QĐ-ĐHKTCN (BM 2.5).</p>';
            $html .= '<p class="text-emerald-800/90 text-xs">CT1 (tại Trường): 10% TP2 + 10% TP3 + 80% TP4 · CT2 (Doanh nghiệp / TTTN): 20% TP1 + 10% TP2 + 10% TP3 + 60% TP4 · Điểm tổng kết hiện tại: <strong class="tabular-nums">' . self::escape($formattedTotal) . ($hasTotal ? '/10' : '') . '</strong>.</p>';
            $html .= '</div></div>';
        } else {
            $html .= '<div class="bg-amber-50 border border-amber-200/80 rounded-2xl p-4 sm:p-5 flex items-start gap-3.5 shadow-sm" role="alert">';
            $html .= '<span class="material-symbols-outlined text-amber-600 text-2xl shrink-0 mt-0.5">verified_user</span>';
            $html .= '<div class="text-xs sm:text-sm text-amber-900 leading-relaxed">';
            $html .= '<p class="pending font-bold tracking-tight mb-1" role="status">' . self::escape($ctx['policy']['status']) . ' - BLOCKED_AUTHORITY. Official calculation, approval, locking, export and publication are disabled.</p>';
            $html .= '<p class="text-amber-800/90 text-xs">Hệ thống đang vận hành cơ chế rà soát bảo mật theo chuẩn CTUT. Mọi ghi chú và nhận xét mang tính chất lưu vết nội bộ của Cán bộ chấm, không thay thế thẩm quyền phê duyệt học vụ chính thức của Hội đồng.</p>';
            $html .= '</div></div>';
        }

        // MAIN GRID CONTAINER (8 COLS / 4 COLS)
        $html .= '<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">';

        // LEFT COLUMN: EVALUATION DRAFT & COMMENTS (7 COLS)
        $html .= '<div class="lg:col-span-7 space-y-6">';

        // BENTO CARD: EVALUATOR'S PRIVATE DRAFT REMARKS
        $html .= '<div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/70 shadow-sm space-y-5 bento-card">';
        $html .= '<div class="flex items-center justify-between pb-4 border-b border-slate-100">';
        $html .= '<div class="flex items-center gap-2.5">';
        $html .= '<div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]">rate_review</span></div>';
        $html .= '<div><h2 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Ý kiến nhận xét & Minh chứng</h2>';
        $html .= '<p class="text-[11px] text-slate-400 font-medium">Private draft comments — Ghi chú chuyên môn lưu vết nội bộ của Giảng viên</p></div>';
        $html .= '</div></div>';

        if ($view['scope_changed']) {
            $html .= '<div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">';
            $html .= '<p class="pending">Phạm vi học vụ đã thay đổi. Bản nháp trước đó được giữ nguyên trong lịch sử. Vui lòng liên kết lại bản nháp mới trước khi chỉnh sửa. (Scope changed. Previous draft retained in history. Rebind an empty draft before editing.)</p></div>';
        }

        if ($isLocked) {
            $html .= '<div class="space-y-4">';
            $html .= '<div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/60">';
            $html .= '<p class="pending text-xs font-bold text-slate-600 mb-2 flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-emerald-600">lock</span>Hồ sơ học thuật đã khóa bảo vệ. Toàn bộ nhận xét và điểm số đã được niêm phong an toàn. Locked academic record. Draft writes and unlock are disabled.</p>';
            $html .= '<div class="text-xs text-slate-700 leading-relaxed bg-white p-3.5 rounded-xl border border-slate-200/60">';
            $html .= '<p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1">Nội dung nhận xét đã lưu:</p>';
            $html .= '<pre class="font-sans whitespace-pre-wrap leading-relaxed text-slate-800">' . self::escape($view['draft']['remark'] ?? 'Chưa ghi nhận nội dung nhận xét.') . '</pre>';
            $html .= '</div>';
            if (!empty($view['draft']['evidence_refs'])) {
                $html .= '<div class="mt-2.5 pt-2 border-t border-slate-200/50 text-[11px] text-slate-500">';
                $html .= '<span class="font-bold text-slate-700">Minh chứng đính kèm:</span> ' . self::escape(implode(', ', $view['draft']['evidence_refs'])) . '</div>';
            }
            $html .= '</div>';

            // FORM YÊU CẦU MỞ KHÓA (NẾU ĐƯỢC PHÉP)
            if (!$export && ($ctx['can_request_unlock'] ?? false)) {
                $html .= '<div class="pt-4 border-t border-slate-100">';
                $html .= '<h3 class="text-xs font-black text-slate-900 uppercase tracking-wider mb-2">Đề nghị mở khóa phiếu chấm</h3>';
                $html .= '<form id="unlock-request" method="post" action="request_unlock.php" class="space-y-3">';
                $html .= '<input type="hidden" name="reg_id" value="' . (int)$view['registration_id'] . '">';
                $html .= '<input type="hidden" name="csrf_token" value="' . self::escape($csrf) . '">';
                $html .= '<label class="block text-xs font-bold text-slate-700">Lý do mở khóa<textarea name="reason" maxlength="20000" rows="3" required class="w-full text-xs rounded-xl border-slate-200 py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500 leading-relaxed mt-1" placeholder="Nhập căn cứ cần mở khóa..."></textarea></label>';
                $html .= '<button type="submit" class="px-5 py-2.5 bg-slate-900 text-white rounded-xl text-xs font-bold uppercase tracking-wider hover:bg-black transition-all shadow-md active:scale-95 flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">key</span><span>Gửi yêu cầu mở khóa</span></button></form>';
                $html .= '<p id="unlock-status" role="status" class="text-xs font-bold mt-2 text-blue-600"></p>';
                $html .= '<script>
                    document.getElementById("unlock-request")?.addEventListener("submit", async function (event) {
                        event.preventDefault();
                        const status = document.getElementById("unlock-status");
                        const button = this.querySelector("button");
                        button.disabled = true;
                        try {
                            const response = await fetch(this.action, {method: "POST", body: new FormData(this)});
                            const result = await response.json();
                            status.textContent = result.message;
                            if (response.ok && result.status === "success") this.reset();
                        } catch {
                            status.textContent = "Không thể xác nhận kết quả. Kiểm tra yêu cầu trước khi gửi lại.";
                        } finally {
                            button.disabled = false;
                        }
                    });
                </script></div>';
            }
            $html .= '</div>';
        } else {
            // FORM LƯU NHÁP KHI CHƯA KHÓA
            $html .= '<form id="draft-grading-form" method="post" action="save_grading.php" class="space-y-4">';
            $html .= '<input type="hidden" name="reg_id" value="' . (int)$view['registration_id'] . '">';
            $html .= '<input type="hidden" name="action" value="' . ($view['scope_changed'] ? 'rebind_draft' : 'save_draft') . '">';
            $html .= '<input type="hidden" name="binding" value="' . self::escape($ctx['binding']) . '">';
            $html .= '<input type="hidden" name="record_version" value="' . (int)$view['record_version'] . '">';
            $html .= '<input type="hidden" name="request_key" value="' . bin2hex(random_bytes(16)) . '">';
            $html .= '<input type="hidden" name="csrf_token" value="' . self::escape($csrf) . '">';

            if (!$view['scope_changed']) {
                $html .= '<div class="space-y-1.5">';
                $html .= '<label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Ý kiến nhận xét chuyên môn (Draft comment)</label>';
                $html .= '<textarea name="remark" maxlength="20000" rows="6" class="w-full text-xs rounded-xl border-slate-300 py-3 px-3.5 focus:ring-blue-500 focus:border-blue-500 leading-relaxed shadow-inner" placeholder="Nhập ý kiến đánh giá chi tiết về bài làm của sinh viên...">' . self::escape($view['draft']['remark'] ?? '') . '</textarea>';
                $html .= '</div>';

                $html .= '<div class="space-y-1.5">';
                $html .= '<label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Mã minh chứng đối chiếu (Internal evidence references, one per line)</label>';
                $html .= '<textarea name="evidence_refs" rows="3" class="w-full text-xs rounded-xl border-slate-300 py-2.5 px-3.5 focus:ring-blue-500 focus:border-blue-500 leading-relaxed font-mono" placeholder="Ví dụ: BM22-P01&#10;REPORT-WK10">' . self::escape(implode("\n", $view['draft']['evidence_refs'] ?? [])) . '</textarea>';
                $html .= '</div>';
            }

            $html .= '<div class="pt-3 flex items-center justify-between">';
            $btnText = $view['scope_changed'] ? 'Rebind empty draft' : 'Save private draft';
            $btnLabelVi = $view['scope_changed'] ? 'Khởi tạo lại bản nháp rỗng' : 'Lưu bản nháp nhận xét';
            $html .= '<button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all shadow-md shadow-blue-600/25 active:scale-95 flex items-center gap-2">';
            $html .= '<span class="material-symbols-outlined text-[16px]">save</span><span>' . $btnLabelVi . ' (' . $btnText . ')</span></button>';
            $html .= '<p id="save-status" role="status" class="text-xs font-bold text-slate-500"></p>';
            $html .= '</div></form>';

            if ($policyApproved && !$view['scope_changed']) {
                $existingScores = is_array($view['scores'] ?? null) ? $view['scores'] : [];
                $isIntern = (($scope['source_type'] ?? '') === 'internship') || ($assessmentType === 'TTTN');
                $dbEnforced = !empty($ctx['db_enforced']);
                $officialReady = !$dbEnforced || !empty($ctx['official_ready']);
                $lockedEntTp1 = $ctx['locked_enterprise_tp1'] ?? null;
                $assessorRole = (string)($ctx['assessor_role'] ?? '');
                $canFinalizeRole = !$dbEnforced || in_array($assessorRole, ['secretary', 'chair', 'examiner'], true);
                $discApproved = !$dbEnforced || !empty($ctx['discrepancy_approved']);
                $hasDiscrepancy = !empty($existingScores['discrepancy']);
                $tp1Prefill = $lockedEntTp1 !== null ? number_format((float)$lockedEntTp1, 2, '.', '') : ($existingScores['tp1'] ?? '');
                $atEntChecked = $lockedEntTp1 !== null || !empty($existingScores['at_enterprise']);

                $html .= '<form id="qd369-score-form" method="post" action="save_grading.php" class="mt-6 pt-6 border-t border-slate-200 space-y-4">';
                $html .= '<input type="hidden" name="reg_id" value="' . (int)$view['registration_id'] . '">';
                $html .= '<input type="hidden" name="action" value="submit_score">';
                $html .= '<input type="hidden" name="binding" value="' . self::escape($ctx['binding']) . '">';
                $html .= '<input type="hidden" name="record_version" value="' . (int)$view['record_version'] . '">';
                $html .= '<input type="hidden" name="request_key" value="' . bin2hex(random_bytes(16)) . '">';
                $html .= '<input type="hidden" name="csrf_token" value="' . self::escape($csrf) . '">';
                $html .= '<div class="flex items-center justify-between"><h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Bảng điểm Thành phần Chính thức (QĐ 369 / BM 2.5)</h3>';
                $html .= '<span class="text-xs font-black tabular-nums text-emerald-700">Tổng: ' . self::escape($formattedTotal) . ($hasTotal ? '/10' : '') . '</span></div>';
                if (!$officialReady) {
                    $html .= '<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-medium">Chưa đủ điều kiện nộp/chốt điểm chính thức (cần duyệt báo cáo cuối kỳ và lịch bảo vệ hoặc phân công thực tập đã duyệt). Lưu bản nháp vẫn khả dụng.</div>';
                }
                if ($lockedEntTp1 !== null) {
                    $html .= '<div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs font-medium">TP1 Doanh nghiệp được đồng bộ tự động từ phiếu đánh giá đã khóa: <strong class="tabular-nums">' . self::escape(number_format((float)$lockedEntTp1, 2)) . '/10</strong>.</div>';
                }
                $html .= '<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">';
                $html .= '<label class="block"><span class="font-bold text-slate-600">TP1 (DN)</span><input type="number" step="0.01" min="0" max="10" name="tp1" value="' . self::escape($tp1Prefill) . '" ' . ($lockedEntTp1 !== null ? 'readonly ' : '') . 'class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2' . ($lockedEntTp1 !== null ? ' bg-slate-100' : '') . '"></label>';
                $html .= '<label class="block"><span class="font-bold text-slate-600">TP2 (Thái độ)</span><input type="number" step="0.01" min="0" max="10" name="tp2" required value="' . self::escape($existingScores['tp2'] ?? '') . '" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"></label>';
                $html .= '<label class="block"><span class="font-bold text-slate-600">TP3 (NCKH/KN)</span><input type="number" step="0.01" min="0" max="10" name="tp3" required value="' . self::escape($existingScores['tp3'] ?? '') . '" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"></label>';
                $html .= '<label class="block"><span class="font-bold text-slate-600">Chế tài (Đ.14)</span><select name="penalty_level" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"><option value="0">Không vi phạm (100%)</option><option value="2">Lần 2 / Khiển trách (-25%)</option><option value="3">Lần 3 / Cảnh cáo (-50%)</option></select></label>';
                $html .= '<label class="block"><span class="font-bold text-slate-600">CBHD</span><input type="number" step="0.01" min="0" max="10" name="supervisor" required value="' . self::escape($existingScores['supervisor'] ?? '') . '" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"></label>';
                $html .= '<label class="block"><span class="font-bold text-slate-600">CBPB</span><input type="number" step="0.01" min="0" max="10" name="examiner" required value="' . self::escape($existingScores['examiner'] ?? '') . '" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"></label>';
                if (!$isIntern) {
                    $html .= '<label class="block"><span class="font-bold text-slate-600">Trưởng ban</span><input type="number" step="0.01" min="0" max="10" name="chair" required value="' . self::escape($existingScores['chair'] ?? '') . '" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"></label>';
                    $html .= '<label class="block"><span class="font-bold text-slate-600">Thư ký</span><input type="number" step="0.01" min="0" max="10" name="secretary" required value="' . self::escape($existingScores['secretary'] ?? '') . '" class="mt-1 w-full rounded-xl border-slate-300 px-3 py-2"></label>';
                }
                $html .= '</div>';
                $html .= '<label class="inline-flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="at_enterprise" value="1" ' . ($atEntChecked ? 'checked ' : '') . ($lockedEntTp1 !== null ? 'onclick="return false;" ' : '') . '> Thực hiện tại Doanh nghiệp (Áp dụng CT2: 20% TP1)</label>';
                if ($hasDiscrepancy) {
                    if ($discApproved) {
                        $html .= '<label class="flex items-center gap-2 text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl p-3"><input type="checkbox" name="discrepancy_resolved" value="1"> Giải trình chênh lệch &gt; 2 điểm đã được Trưởng khoa phê duyệt; xác nhận chốt bảng điểm.</label>';
                    } else {
                        $html .= '<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium">Chênh lệch điểm giữa thành viên chấm vượt ngưỡng 2,0: cần Chủ tịch giải trình và Trưởng khoa phê duyệt trước khi chốt.</div>';
                    }
                }
                $html .= '<div class="flex flex-wrap items-center gap-3">';
                $html .= '<button type="submit" ' . (!$officialReady ? 'disabled ' : '') . 'class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold uppercase tracking-wider">Lưu điểm QĐ 369</button>';
                if ($hasTotal) {
                    if ($canFinalizeRole && $officialReady && (!$hasDiscrepancy || $discApproved)) {
                        $html .= '<button type="button" id="btn-finalize-qd369" class="px-5 py-2.5 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-bold uppercase tracking-wider">Chốt điểm chính thức</button>';
                    } elseif (!$canFinalizeRole) {
                        $html .= '<span class="text-xs font-medium text-slate-500">Chốt điểm chính thức thuộc thẩm quyền Thư ký / Chủ tịch / Phản biện hội đồng.</span>';
                    }
                }
                $html .= '<p id="score-status" role="status" class="text-xs font-bold text-slate-500"></p></div></form>';
            }

            $html .= '<script>
                document.getElementById("draft-grading-form")?.addEventListener("submit", async function(e) {
                    e.preventDefault();
                    const s = document.getElementById("save-status");
                    s.textContent = "Đang lưu...";
                    try {
                        const r = await fetch(this.getAttribute("action"), { method: "POST", body: new FormData(this), credentials: "same-origin" });
                        const d = await r.json();
                        s.textContent = d.code || "Đã lưu bản nháp thành công";
                        if (d.ok) location.reload();
                    } catch (e) {
                        s.textContent = "UNAVAILABLE - reload before retrying";
                    }
                });
                const scoreForm = document.getElementById("qd369-score-form");
                if (scoreForm) {
                    scoreForm.addEventListener("submit", async function(e) {
                        e.preventDefault();
                        const st = document.getElementById("score-status");
                        st.textContent = "Đang tính & lưu điểm...";
                        try {
                            const r = await fetch(this.getAttribute("action"), { method: "POST", body: new FormData(this), credentials: "same-origin" });
                            const d = await r.json();
                            st.textContent = d.code || "DONE";
                            if (d.ok) location.reload();
                        } catch { st.textContent = "UNAVAILABLE"; }
                    });
                    document.getElementById("btn-finalize-qd369")?.addEventListener("click", async function() {
                        const st = document.getElementById("score-status");
                        const fd = new FormData(scoreForm);
                        fd.set("action", "finalize");
                        for (const k of ["tp1","tp2","tp3","supervisor","chair","secretary","examiner","at_enterprise","penalty_level"]) fd.delete(k);
                        try {
                            const r = await fetch(scoreForm.getAttribute("action"), { method: "POST", body: fd, credentials: "same-origin" });
                            const d = await r.json();
                            st.textContent = d.code || "DONE";
                            if (d.ok) location.reload();
                        } catch { st.textContent = "UNAVAILABLE"; }
                    });
                }
            </script>';
        }

        $html .= '</div></div>';

        // RIGHT COLUMN: METADATA & ACADEMIC SCOPE (5 COLS)
        $html .= '<div class="lg:col-span-5 lg:sticky lg:top-6 space-y-6">';

        // BENTO CARD: SERVER SCOPE & BINDING
        $html .= '<div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/70 shadow-sm space-y-5 bento-card">';
        $html .= '<div class="flex items-center justify-between pb-3.5 border-b border-slate-100">';
        $html .= '<div class="flex items-center gap-2">';
        $html .= '<span class="material-symbols-outlined text-blue-600 text-[20px]">hub</span>';
        $html .= '<h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Thông tin Phạm vi Học vụ</h2>';
        $html .= '</div>';
        $html .= '<span class="text-[10px] tabular-nums font-bold bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md">Reg #' . (int)$view['registration_id'] . '</span>';
        $html .= '</div>';

        $html .= '<div class="divide-y divide-slate-100 text-xs">';
        foreach (['cohort', 'term', 'academic_year', 'round', 'faculty', 'program', 'effective_period'] as $field) {
            $val = $scope[$field] ?? null;
            $html .= '<div class="py-2.5 flex items-center justify-between gap-4">';
            $html .= '<span class="text-slate-400 font-semibold">' . self::escape($scopeLabels[$field] ?? $field) . ' <span class="text-[10px] text-slate-300">(' . self::escape($field) . ')</span></span>';
            $html .= '<span class="font-bold text-slate-700 text-right">' . self::escape($val) . '</span>';
            $html .= '</div>';
        }
        $html .= '</div>';

        $html .= '<div class="pt-3 border-t border-slate-100 space-y-2 text-[11px] text-slate-500">';
        $html .= '<p class="leading-relaxed"><strong>Thẩm quyền:</strong> Assignment: server-authorized for this assessment; binding: <span class="font-mono text-[10px] bg-slate-100 px-1.5 py-0.5 rounded text-slate-700 break-all">' . self::escape($ctx['binding']) . '</span></p>';
        $html .= '<p><strong>Lịch sử cập nhật:</strong> Historical neutral revisions: <span class="font-bold text-slate-700 tabular-nums">' . (int)$view['history_count'] . '</span></p>';
        $html .= '<p class="text-slate-600">Policy version: ' . self::escape($ctx['policy']['version'] ?? 'Not approved') . '. Total: ' . self::escape($formattedTotal) . ($hasTotal ? '/10' : '') . '.</p>';
        $html .= '<p><strong>Phiên bản:</strong> Record version: ' . (int)$view['record_version'] . '; state: <span class="font-bold text-slate-800">' . self::escape($view['workflow_state']) . '</span></p>';
        $html .= '</div>';

        $html .= '</div>';

        // BENTO CARD: CHÍNH SÁCH BẢO VỆ ĐỘC LẬP
        $html .= '<div class="bg-blue-50/50 rounded-3xl p-6 border border-blue-100 text-xs text-blue-900 space-y-2.5">';
        $html .= '<div class="flex items-center gap-2 font-black uppercase text-[11px] text-blue-800">';
        $html .= '<span class="material-symbols-outlined text-[18px] text-blue-600">shield</span>';
        $html .= '<span>Bảo mật & Tính độc lập</span>';
        $html .= '</div>';
        $html .= '<p class="leading-relaxed text-blue-800/80">Ý kiến nhận xét của từng Cán bộ chấm được lưu vết độc lập theo định danh tài khoản, đảm bảo tính khách quan và bảo mật tuyệt đối trước thời điểm công bố kết quả chung của Hội đồng.</p>';
        $html .= '</div>';

        $html .= '</div></div>';

        // FOOTER
        $html .= '<footer class="pt-8 border-t border-slate-200/80 text-center text-xs text-slate-400 font-medium">';
        $html .= '<p>Hệ thống Học thuật Thông minh Smart-Thesis · Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT)</p>';
        $html .= '</footer>';

        $html .= '</div></body></html>';

        return $html;
    }

    public static function preview(array $view): string
    {
        $ctx = $view['context'];
        $scope = $ctx['scope'];
        $assessmentType = $scope['assessment_type'] ?? '';
        
        $typeShort = match ($assessmentType) {
            'DATN' => 'DATN',
            'KLTN' => 'KLTN',
            'TTTN' => 'TTTN',
            default => 'DATN / KLTN',
        };

        $typeVietnamese = match ($assessmentType) {
            'DATN' => 'Đồ án tốt nghiệp (DATN)',
            'KLTN' => 'Khóa luận tốt nghiệp (KLTN)',
            'TTTN' => 'Thực tập tốt nghiệp (TTTN)',
            default => 'Đồ án / Khóa luận tốt nghiệp',
        };

        $scopeLabels = [
            'term'             => 'Học kỳ',
            'academic_year'    => 'Năm học',
            'round'            => 'Đợt xét duyệt',
            'cohort'           => 'Khóa sinh viên',
            'faculty'          => 'Khoa / Đơn vị quản lý',
            'program'          => 'Chương trình đào tạo',
            'effective_period' => 'Kỳ áp dụng quy chế',
        ];

        $isLocked = ($view['workflow_state'] === 'LOCKED');
        $regId = (int)$view['registration_id'];
        $termStr = self::escape($scope['term'] ?? 'HK1');
        $yearStr = self::escape($scope['academic_year'] ?? '2026-2027');
        $roundStr = !empty($scope['round']) ? 'Đợt ' . (int)$scope['round'] : 'Chưa phân đợt';
        $facultyStr = !empty($scope['faculty']) ? self::escape($scope['faculty']) : 'Khoa Công nghệ Thông tin';

        $html = '<!doctype html><html lang="vi" class="h-full bg-slate-100/90"><head><meta charset="utf-8">';
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1">';
        $html .= '<title>Bản in phiếu chấm điểm nội bộ #' . $regId . ' — Smart-Thesis</title>';
        $html .= self::localAssetLinks();
        $html .= '<style>
            body { font-family: "Inter", system-ui, -apple-system, sans-serif; font-size-adjust: from-font; line-height: 1.6; }
            h1, h2, h3, h4, .font-headline { font-family: "Plus Jakarta Sans", "Inter", system-ui, sans-serif; font-size-adjust: from-font; }
            .material-symbols-outlined { font-variation-settings: "FILL" 0, "wght" 500, "GRAD" 0, "opsz" 24; }
            @media print {
                .no-print { display: none !important; }
                body { background: #ffffff !important; color: #000000 !important; }
                #document-sheet {
                    box-shadow: none !important;
                    border: none !important;
                    border-radius: 0 !important;
                    max-width: 100% !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }
                @page { size: A4 portrait; margin: 15mm 15mm 20mm; }
            }
        </style>';
        $html .= '</head><body class="min-h-full flex flex-col text-slate-800 antialiased selection:bg-blue-500/20">';

        // STICKY ACTION TOOLBAR (NO-PRINT)
        $html .= '<nav class="no-print sticky top-0 z-40 bg-white/80 backdrop-blur-2xl border-b border-slate-200/80 shadow-xs px-4 sm:px-8 py-3 flex flex-wrap items-center justify-between gap-4">';
        $html .= '<div class="flex items-center gap-3">';
        $html .= '<a href="grading_form.php?reg_id=' . $regId . '" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm no-underline">';
        $html .= '<span class="material-symbols-outlined text-[16px]">arrow_back</span><span>Về Hồ sơ chấm</span></a>';
        $html .= '<a href="council.php" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm no-underline hidden sm:flex">';
        $html .= '<span class="material-symbols-outlined text-[16px]">gavel</span><span>Lịch Hội đồng</span></a>';
        $html .= '<div class="h-4 w-px bg-slate-200 hidden sm:block"></div>';
        $html .= '<div class="flex items-center gap-2">';
        $html .= '<span class="text-xs font-bold text-slate-800">Phiếu chấm điểm #' . $regId . '</span>';
        $html .= '<span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500/10 text-amber-700 border border-amber-500/20">BẢN NHÁP IN</span>';
        $html .= '</div></div>';

        $html .= '<div class="flex items-center gap-2.5">';
        $html .= '<button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider transition-all shadow-md shadow-blue-500/20 active:scale-95 flex items-center gap-1.5 cursor-pointer">';
        $html .= '<span class="material-symbols-outlined text-[16px]">print</span><span>In văn bản (Print)</span></button>';
        $html .= '<a href="assessment_document.php?kind=UNIFIED_DRAFT&amp;format=pdf&amp;reg_id=' . $regId . '" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold uppercase tracking-wider transition-all shadow-md shadow-slate-900/15 active:scale-95 flex items-center gap-1.5 no-underline">';
        $html .= '<span class="material-symbols-outlined text-[16px]">picture_as_pdf</span><span>Tải bản PDF</span></a>';
        $html .= '</div></nav>';

        // DOCUMENT CANVAS WRAPPER
        $html .= '<div class="flex-1 py-8 sm:py-12 px-4 sm:px-6 flex justify-center items-start">';
        $html .= '<article id="document-sheet" class="max-w-[850px] w-full bg-white rounded-3xl shadow-xl shadow-slate-200/80 border border-slate-200/90 p-8 sm:p-14 text-slate-800 space-y-8 relative overflow-hidden">';

        // 1. INSTITUTIONAL HEADER (QUỐC HIỆU & TIÊU NGỮ)
        $html .= '<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 pb-6 border-b border-slate-200/70">';
        $html .= '<div class="text-left space-y-1">';
        $html .= '<p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest">Bộ Giáo dục và Đào tạo</p>';
        $html .= '<h3 class="text-xs sm:text-sm font-black text-slate-900 uppercase tracking-tight">Trường ĐH Kỹ thuật - Công nghệ Cần Thơ</h3>';
        $html .= '<p class="text-xs font-bold text-blue-700 uppercase">' . $facultyStr . '</p>';
        $html .= '<div class="pt-1 text-[11px] text-slate-400 font-mono">Hồ sơ thẩm định: #REG-' . $regId . '</div>';
        $html .= '</div>';

        $html .= '<div class="text-left sm:text-right space-y-1 w-full sm:w-auto">';
        $html .= '<h3 class="text-xs sm:text-sm font-black text-slate-900 uppercase tracking-tight">Cộng hòa Xã hội Chủ nghĩa Việt Nam</h3>';
        $html .= '<p class="text-xs font-bold text-slate-700">Độc lập - Tự do - Hạnh phúc</p>';
        $html .= '<div class="w-28 h-0.5 bg-slate-300 sm:ml-auto my-1.5"></div>';
        $html .= '<p class="text-[11px] text-slate-400 italic">Cần Thơ, ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y') . '</p>';
        $html .= '</div></div>';

        // 2. DOCUMENT TITLE & WATERMARK BANNER
        $html .= '<div class="text-center pt-2 pb-4 space-y-3">';
        $html .= '<div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-500/10 text-amber-800 border border-amber-500/30">';
        $html .= '<span class="material-symbols-outlined text-[15px] text-amber-600">history_edu</span>';
        $html .= '<span>DRAFT / NOT OFFICIAL — BẢN NHÁP NỘI BỘ</span></div>';
        $html .= '<h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight uppercase leading-snug">';
        $html .= 'Phiếu Đánh Giá ' . self::escape($typeVietnamese) . '</h1>';
        $html .= '<p class="text-xs sm:text-sm text-slate-500 font-medium">';
        $html .= 'Lưu vết thẩm định chuyên môn nội bộ · Unified grading: <span class="font-bold text-slate-800">' . self::escape($typeShort) . '</span></p>';
        $html .= '</div>';

        // 3. STATUS POLICY NOTICE (CTUT)
        if ($policyApproved) {
            $html .= '<div class="rounded-2xl bg-emerald-50/80 border border-emerald-200/80 p-4 sm:p-5 flex items-start gap-3.5 text-xs text-emerald-950">';
            $html .= '<span class="material-symbols-outlined text-emerald-600 text-xl shrink-0 mt-0.5">verified</span>';
            $html .= '<div class="space-y-1 leading-relaxed">';
            $html .= '<p class="font-bold tracking-tight text-emerald-950" role="status">' . self::escape($ctx['policy']['status']) . ' — ' . self::escape($ctx['policy']['version'] ?? '') . ' (QĐ 369/QĐ-ĐHKTCN BM 2.5).</p>';
            $html .= '<p class="text-emerald-800/90 text-[11px]">Công thức CT1/CT2 chính thức được áp dụng theo Quyết định 369/QĐ-ĐHKTCN (03/04/2025). Điểm tổng kết hiện tại: <strong>' . self::escape($formattedTotal) . ($hasTotal ? '/10' : '') . '</strong>.</p>';
            $html .= '</div></div>';
        } else {
            $html .= '<div class="rounded-2xl bg-amber-50/80 border border-amber-200/80 p-4 sm:p-5 flex items-start gap-3.5 text-xs text-amber-900">';
            $html .= '<span class="material-symbols-outlined text-amber-600 text-xl shrink-0 mt-0.5">verified_user</span>';
            $html .= '<div class="space-y-1 leading-relaxed">';
            $html .= '<p class="font-bold tracking-tight text-amber-950" role="status">' . self::escape($ctx['policy']['status']) . ' - BLOCKED_AUTHORITY. Phê duyệt, chốt điểm và công bố chính thức đang được bảo vệ.</p>';
            $html .= '<p class="text-amber-800/90 text-[11px]">Hồ sơ này ghi nhận ý kiến thẩm định chuyên môn lưu vết độc lập của Cán bộ chấm. Điểm số và kết quả chính thức chỉ có giá trị sau khi được Hội đồng thẩm định thông qua và ban hành quyết định theo đúng Quy chế CTUT.</p>';
            $html .= '</div></div>';
        }

        // 4. TOPIC SUMMARY CARD
        $html .= '<div class="rounded-2xl bg-slate-50/90 border border-slate-200/80 p-5 sm:p-6 space-y-4">';
        $html .= '<div>';
        $html .= '<span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Tên đề tài thẩm định / Topic Title</span>';
        $html .= '<h2 class="text-base sm:text-lg font-black text-slate-900 leading-snug tracking-tight">' . self::escape($ctx['title']) . '</h2>';
        $html .= '</div>';
        $html .= '<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t border-slate-200/70 text-xs">';
        $html .= '<div><span class="text-[10px] text-slate-400 font-semibold block uppercase">Mã đăng ký</span><span class="font-bold text-slate-800 tabular-nums">#REG-' . $regId . '</span></div>';
        $html .= '<div><span class="text-[10px] text-slate-400 font-semibold block uppercase">Phân loại</span><span class="font-bold text-slate-800">' . self::escape($typeShort) . '</span></div>';
        $html .= '<div><span class="text-[10px] text-slate-400 font-semibold block uppercase">Đợt học vụ</span><span class="font-bold text-slate-800">' . $termStr . ' (' . $yearStr . ')</span></div>';
        $html .= '<div><span class="text-[10px] text-slate-400 font-semibold block uppercase">Trạng thái</span><span class="font-bold ' . ($isLocked ? 'text-emerald-700' : 'text-blue-700') . '">' . self::escape($view['workflow_state']) . '</span></div>';
        $html .= '</div></div>';

        // 5. ACADEMIC SCOPE & AUTHORITY TABLE
        $html .= '<div class="space-y-3">';
        $html .= '<div class="flex items-center gap-2 pb-2 border-b border-slate-200/60">';
        $html .= '<span class="material-symbols-outlined text-blue-600 text-[18px]">hub</span>';
        $html .= '<h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Phạm vi học vụ & Thẩm quyền đánh giá (Server Scope)</h3>';
        $html .= '</div>';
        $html .= '<div class="border border-slate-200 rounded-2xl overflow-hidden shadow-2xs">';
        $html .= '<table class="w-full text-xs border-collapse">';
        $html .= '<tbody class="divide-y divide-slate-100">';
        foreach (['cohort', 'term', 'academic_year', 'round', 'faculty', 'program', 'effective_period'] as $field) {
            $val = $scope[$field] ?? null;
            $html .= '<tr class="hover:bg-slate-50/50 transition-colors">';
            $html .= '<td class="py-2.5 px-4 font-semibold text-slate-500 w-1/3 bg-slate-50/30">' . self::escape($scopeLabels[$field] ?? $field) . ' <span class="text-[10px] text-slate-400">(' . self::escape($field) . ')</span></td>';
            $html .= '<td class="py-2.5 px-4 font-bold text-slate-800">' . self::escape($val) . '</td>';
            $html .= '</tr>';
        }
        $html .= '<tr class="hover:bg-slate-50/50 transition-colors">';
        $html .= '<td class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/30">Thẩm quyền đánh giá</td>';
        $html .= '<td class="py-2.5 px-4 text-slate-800">Được phân công thẩm định chuyên môn (server-authorized); binding: <code class="font-mono text-[10px] bg-slate-100 px-1.5 py-0.5 rounded text-slate-700 break-all select-all">' . self::escape($ctx['binding']) . '</code></td>';
        $html .= '</tr>';
        $html .= '<tr class="hover:bg-slate-50/50 transition-colors">';
        $html .= '<td class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/30">Lưu vết hồ sơ</td>';
        $html .= '<td class="py-2.5 px-4 text-slate-800">Số phiên bản sửa đổi: <span class="font-bold tabular-nums">' . (int)$view['history_count'] . '</span> · Phiên bản bản ghi: <span class="font-bold tabular-nums">#' . (int)$view['record_version'] . '</span> · Trạng thái: <span class="font-bold">' . self::escape($view['workflow_state']) . '</span></td>';
        $html .= '</tr>';
        $html .= '<tr class="hover:bg-slate-50/50 transition-colors">';
        $html .= '<td class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/30">Quy chế & Rubric điểm</td>';
        $html .= '<td class="py-2.5 px-4 text-slate-400 italic">Phiên bản quy chế: Chưa phê duyệt. Rubric: Chưa phê duyệt. Tổng điểm: Chưa tính toán.</td>';
        $html .= '</tr>';
        $html .= '</tbody></table></div></div>';

        // 6. PRIVATE DRAFT REMARKS & EVIDENCE
        $html .= '<div class="space-y-3">';
        $html .= '<div class="flex items-center gap-2 pb-2 border-b border-slate-200/60">';
        $html .= '<span class="material-symbols-outlined text-blue-600 text-[18px]">rate_review</span>';
        $html .= '<h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Ý kiến nhận xét & Căn cứ chuyên môn (Private draft comments)</h3>';
        $html .= '</div>';
        $html .= '<div class="rounded-2xl border border-slate-200 p-5 space-y-3 bg-white">';
        $html .= '<div class="text-xs leading-relaxed text-slate-800 whitespace-pre-wrap font-sans bg-slate-50/50 p-4 rounded-xl border border-slate-100">';
        $html .= self::escape($view['draft']['remark'] ?? 'Chưa ghi nhận nội dung nhận xét lưu vết.');
        $html .= '</div>';
        if (!empty($view['draft']['evidence_refs'])) {
            $html .= '<div class="pt-2 text-xs text-slate-600 flex flex-wrap items-center gap-2">';
            $html .= '<span class="font-bold text-slate-700">Minh chứng đối chiếu liên kết:</span>';
            foreach ($view['draft']['evidence_refs'] as $ref) {
                $html .= '<span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-mono font-semibold">' . self::escape($ref) . '</span>';
            }
            $html .= '</div>';
        }
        $html .= '</div></div>';

        // 7. SIGNATURE BLOCK (CHUẨN CTUT IN ẤN HÀNH CHÍNH)
        $html .= '<div class="pt-8 border-t border-slate-200/80 space-y-12">';
        $html .= '<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-center text-xs">';
        $html .= '<div class="space-y-16">';
        $html .= '<div><p class="font-black uppercase text-slate-900">Cán bộ chấm điểm</p><p class="text-[10px] text-slate-400 italic">(Ký và ghi rõ họ tên)</p></div>';
        $html .= '<div class="text-[11px] text-slate-500 font-semibold border-t border-dashed border-slate-300 pt-2 w-36 mx-auto">Xác nhận lưu vết điện tử</div>';
        $html .= '</div>';
        $html .= '<div class="space-y-16">';
        $html .= '<div><p class="font-black uppercase text-slate-900">Thư ký Hội đồng</p><p class="text-[10px] text-slate-400 italic">(Ký và ghi rõ họ tên)</p></div>';
        $html .= '<div class="text-[11px] text-slate-500 font-semibold border-t border-dashed border-slate-300 pt-2 w-36 mx-auto">Chờ thông qua Hội đồng</div>';
        $html .= '</div>';
        $html .= '<div class="space-y-16">';
        $html .= '<div><p class="font-black uppercase text-slate-900">Chủ tịch Hội đồng</p><p class="text-[10px] text-slate-400 italic">(Ký và ghi rõ họ tên)</p></div>';
        $html .= '<div class="text-[11px] text-slate-500 font-semibold border-t border-dashed border-slate-300 pt-2 w-36 mx-auto">Chờ phê duyệt ban hành</div>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="text-[11px] text-slate-400 italic text-center pt-4 border-t border-slate-100">';
        $html .= '* Bản in dự thảo nội bộ phục vụ công tác rà soát chuyên môn. Điểm số chính thức chỉ có giá trị sau khi Hội đồng thông qua và Phòng Đào tạo phê duyệt theo đúng Quy chế CTUT.';
        $html .= '</div></div>';

        $html .= '</article></div>';

        // FOOTER
        $html .= '<footer class="no-print pb-8 text-center text-xs text-slate-400 font-medium">';
        $html .= '<p>Hệ thống Học thuật Thông minh Smart-Thesis · Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT)</p>';
        $html .= '</footer>';

        $html .= '</body></html>';

        return $html;
    }

    public static function pdf(array $view): string
    {
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultMediaType', 'print');
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml(self::html($view, '', true), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $policyStatus = (string) ($view['context']['policy']['status'] ?? 'POLICY_PENDING');
        $isOfficial = $policyStatus === 'POLICY_APPROVED' && ($view['total'] ?? null) !== null;
        $wm = $isOfficial
            ? 'OFFICIAL GRADE SHEET - QD369/BM2.5 - {PAGE_NUM}/{PAGE_COUNT}'
            : ('DRAFT / NOT OFFICIAL - ' . $policyStatus . ' - {PAGE_NUM}/{PAGE_COUNT}');
        $pdf->getCanvas()->page_text(36, 815, $wm, $font, 8, $isOfficial ? [0.05, 0.4, 0.2] : [0.4, 0.1, 0.1]);
        return $pdf->output();
    }
}
