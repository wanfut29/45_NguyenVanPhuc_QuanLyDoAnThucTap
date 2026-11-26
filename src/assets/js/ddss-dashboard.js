/* DDSS contract 1.0 + Academic supplement 1.1: render canonical values, never decide academic rules. */
(() => {
if (window.DDSSDashboard) {
    return;
}
const DDSSDashboard = {
    csrfToken: '',
    activeTab: 'funnel',
    context: null,
    contexts: [],
    workload: null,
    funnelData: null,
    skillAlignments: [],
    skillFilter: 'all',
    skillVisibleLimit: 20,
    workloadFilter: 'all',
    simulationHistory: [],
    generation: 0,
    simulationSequence: 0,
    loadSequence: 0,

    CODE_LABELS: {
        ADMITTED_METADATA_REQUIRES_AUTHENTICATED_PROVISIONING: 'Dữ liệu đã đối chiếu quy định (cần xác thực cấp phát khi vận hành chính thức)',
        ADMITTED_METADATA_REQUIRES_VERIFIED_PROVISIONING: 'Định mức đã đối chiếu quy định (cần xác thực cấp phát)',
        ADVISORY_ONLY: 'Chỉ mang tính tham khảo điều hành',
        OPERATIONAL_ADVISORY: 'Tham khảo điều hành học vụ',
        CONFIGURED_CHECKS_PASSED: 'Đạt kiểm tra ràng buộc đã cấu hình',
        CONFIGURED_RULES_ONLY_NOT_COI_FREE_CERTIFICATION: 'Chỉ kiểm tra theo quy tắc cấu hình (không chứng nhận tuyệt đối không xung đột lợi ích)',
        NOT_VERIFIABLE: 'Chưa đủ dữ liệu để xác minh',
        CONFLICT: 'Phát hiện xung đột lợi ích',
        COI_RELATION_NOT_VERIFIABLE: 'Chưa đủ dữ liệu quan hệ để xác minh xung đột',
        SUPERVISOR_STUDENT_KINSHIP_CONFLICT: 'Xung đột quan hệ hướng dẫn / thân nhân',
        READY: 'Sẵn sàng',
        PARTIAL: 'Dữ liệu từng phần',
        UNAVAILABLE: 'Tạm chưa khả dụng',
        VERIFIED_SYNTHETIC: 'Dữ liệu tổng hợp kiểm định (Môi trường QA)',
        VERIFIED_INSTITUTIONAL: 'Dữ liệu chính thức của nhà trường',
        SYNTHETIC_FIXTURE: 'Dữ liệu mẫu kiểm thử',
        INSTITUTIONALLY_APPROVED: 'Quy định đã phê duyệt cấp nhà trường',
        PROJECT_APPROVED: 'Quy định ở mức dự án (chưa phê duyệt cấp trường)',
        TEST_ONLY: 'Cấu hình thử nghiệm',
        UNVERSIONED: 'Chưa đánh số phiên bản',
        UNVERSIONED_ADVISORY_CONFIGURATION: 'Cấu hình tham khảo chưa đánh số phiên bản',
        POLICY_REQUIRED: 'Thiếu quy định học vụ bắt buộc',
        POLICY_NOT_CONFIGURED: 'Chưa cấu hình quy định học vụ',
        POLICY_EXPIRED: 'Quy định học vụ đã hết hiệu lực',
        POLICY_NOT_EFFECTIVE: 'Quy định học vụ chưa đến ngày hiệu lực',
        POLICY_CONFLICTING: 'Quy định học vụ bị mâu thuẫn',
        POLICY_INVALID: 'Quy định học vụ không hợp lệ',
        POLICY_REVALIDATION_REQUIRED: 'Cần thẩm định lại quy định học vụ',
        INSTITUTIONAL_VERIFICATION_REQUIRED: 'Cần xác minh cấp nhà trường',
        INSTITUTIONAL_REVIEW_REQUIRED: 'Cần rà soát cấp nhà trường',
        WORKLOAD_POLICY_NOT_CONFIGURED: 'Chưa cấu hình quy định định mức giảng viên',
        WEIGHT_POLICY_REQUIRED: 'Cần cấu hình trọng số tính tải',
        NEAR_DEADLINE_POLICY_NOT_CONFIGURED: 'Chưa cấu hình ngưỡng cảnh báo cận hạn',
        SCOPE_NOT_CONFIGURED: 'Chưa cấu hình phạm vi khoa và đợt học vụ',
        SCOPE_RESPONSE_MISMATCH: 'Dữ liệu trả về không khớp phạm vi khoa/đợt đang chọn',
        ACCESS_DENIED: 'Không có quyền truy cập phạm vi này',
        AUTHENTICATION_REQUIRED: 'Yêu cầu đăng nhập lại',
        CSRF_INVALID: 'Phiên thao tác đã hết hạn, vui lòng tải lại trang',
        INVALID_INPUT: 'Thông số nhập vào chưa hợp lệ',
        INVALID_SIMULATION_RESPONSE: 'Phản hồi mô phỏng không đạt chuẩn an toàn',
        DDSS_UNAVAILABLE: 'Hệ thống hỗ trợ quyết định tạm gián đoạn',
        DATABASE_UNAVAILABLE: 'Cơ sở dữ liệu tạm gián đoạn',
        DATA_UNAVAILABLE: 'Chưa có đủ dữ liệu nguồn',
        SNAPSHOT_TOO_LARGE: 'Khối lượng dữ liệu phạm vi vượt giới hạn xử lý',
        COUNCIL_NOT_APPLICABLE: 'Loại hồ sơ đã chọn không áp dụng xếp hội đồng bảo vệ',
        BENCHMARK_NOT_AVAILABLE: 'Chưa tìm thấy bộ dữ liệu đối sánh mô phỏng',
        OBSERVED_COMPLETE: 'Đã ghi nhận đầy đủ trong phạm vi',
        OBSERVED_INCOMPLETE: 'Còn hồ sơ chưa hoàn tất trong phạm vi',
        NO_OBSERVED_COHORT: 'Chưa có hồ sơ trong phạm vi quan sát',
        PARTIAL_OBSERVED_THESIS_PHASE1_ONLY: 'Chỉ ghi nhận đầy đủ ở mốc giai đoạn 1 của khóa luận',
        NONE: 'Không có thiếu sót bản ghi',
        MISSING_RELATED_RECORDS: 'Có bản ghi thiếu liên kết dữ liệu',
        NO_COMPLETENESS_CLAIM_BEYOND_OBSERVED_ROWS: 'Chỉ phản ánh các bản ghi hiện có trong phạm vi',
        INTERNSHIP_ONLY: 'Chỉ áp dụng cho hồ sơ thực tập doanh nghiệp',
        RECORDED_CORE_FLAG_ONLY: 'Chỉ phản ánh trạng thái đã ghi nhận trong hệ thống học vụ',
        OVERDUE: 'Quá hạn nộp',
        NEAR_DEADLINE: 'Sắp đến hạn nộp',
        SUBMITTED_LATE: 'Đã nộp nhưng trễ hạn',
        DEADLINE_UNAVAILABLE: 'Chưa cấu hình hạn nộp',
        SUBMISSION_TIMESTAMP_UNAVAILABLE: 'Thiếu dấu thời gian nộp bài',
        PROPOSAL_REVISION_REQUIRED: 'Đề cương cần chỉnh sửa lại',
        COMPARABLE: 'Đủ căn cứ đối chiếu định mức',
        INCOMPLETE_QUOTAS: 'Thiếu định mức ở một số hạng mục',
        RESOLVED: 'Đã xác định định mức',
        UNRESOLVED: 'Chưa xác định được định mức',
        CONFLICTING: 'Xung đột định mức',
        RANK_POLICY: 'Theo quy định học hàm/học vị',
        INDIVIDUAL_AUTHORIZED_OVERRIDE: 'Điều chỉnh riêng đã được phê duyệt',
        VERIFIED_LEGACY_WITH_POLICY_BOUND: 'Định mức kế thừa trong giới hạn quy định',
        LEGACY_DB_DIFFERS_FROM_RANK_LIMIT: 'Định mức cũ khác quy định học hàm/học vị',
        UNKNOWN_QUOTA: 'Chưa rõ định mức',
        OVERLOADED: 'Vượt định mức',
        BALANCED: 'Cân đối trong định mức',
        UNDERLOADED: 'Dưới mức định mức cấu hình',
        BASELINE_OVERLOAD_NOT_VERIFIABLE: 'Chưa đủ dữ liệu xác minh vượt định mức hiện trạng',
        REVIEWED_EXPERTISE_SCORED: 'Đã chấm điểm mức độ phù hợp chuyên môn',
        SLOT_CONFLICT_CHECKED: 'Đã kiểm tra trùng lịch ca bảo vệ',
        NOT_CONFIGURED: 'Chưa cấu hình',
        NO_ELIGIBLE_CANDIDATE: 'Không có giảng viên đủ điều kiện cho vai trò này',
        SCHEDULE_CONFLICT_NO_CANDIDATE: 'Không còn giảng viên trống lịch trong ca bảo vệ',
        ROLE_CAPACITY_DEFICIT: 'Thiếu chỉ tiêu giảng viên cho vai trò yêu cầu',
        SHARED_CAPACITY_DEFICIT: 'Tổng chỉ tiêu hội đồng không đủ cho toàn bộ danh sách hồ sơ',
        NO_DISTINCT_ELIGIBLE_COMBINATION: 'Không tìm được tổ hợp giảng viên không trùng vai trò',
        SEARCH_LIMIT_REACHED: 'Đạt giới hạn lượt tìm kiếm thuật toán',
        INELIGIBLE_REGISTRATION: 'Hồ sơ không thuộc diện xếp hội đồng',
        CONSTRAINTS_UNSATISFIABLE: 'Không thỏa mãn đồng thời các ràng buộc bắt buộc',
        CONFIGURED_SUPERVISOR_EXCLUSION: 'Không xếp GVHD làm thành viên hội đồng (theo cấu hình)',
        UNIQUE_MEMBER: 'Mỗi giảng viên chỉ giữ một vai trò trong cùng hội đồng',
        REVIEWED_ROLE_ELIGIBILITY: 'Chỉ chọn giảng viên thuộc danh sách đủ điều kiện vai trò',
        EXACT_RANK: 'Đáp ứng đúng chuẩn học vị/học hàm của vai trò',
        SHARED_ADDITIONAL_CAPACITY: 'Không vượt tổng chỉ tiêu hội đồng còn lại',
        SCOPED_CAPACITY_ONLY: 'Tính giới hạn trong phạm vi đợt học vụ hiện tại',
        SCHEDULE_SLOT_NO_DOUBLE_BOOKING: 'Không xếp trùng giảng viên trong cùng ca bảo vệ',
        BALANCE_ADDITIONAL_ASSIGNMENTS: 'Cân bằng số lượt phân công mới',
        BALANCE_EXISTING_PLUS_ADDITIONAL_COUNCIL_COUNTS: 'Cân bằng tổng lượt hội đồng hiện có và phân công mới',
        BOUNDED_SINGLE_MOVE_DESCENT: 'Tối ưu hoán đổi cục bộ có giới hạn',
        SELF_DECLARED: 'Sinh viên tự khai',
        SELF_DECLARED_ONLY: 'Chỉ từ dữ liệu sinh viên tự khai',
        SELF_DECLARATIONS_OBSERVED: 'Đã ghi nhận kỹ năng sinh viên tự khai',
        NO_DECLARATIONS_AVAILABLE: 'Sinh viên chưa tự khai kỹ năng',
        NOT_AVAILABLE: 'Chưa có dữ liệu',
        ADVISORY_LOCAL_EMBEDDING_MEASURED: 'Đã đo gợi ý gần nghĩa bằng mô hình nội bộ (tham khảo)',
        DEGRADED_UNAVAILABLE: 'Dịch vụ gợi ý ngữ nghĩa tạm gián đoạn',
        EXACT_CANONICAL_REQUIREMENT_SET_NOT_SEMANTIC_CLUSTERING: 'Nhóm theo tập từ khóa yêu cầu trùng khớp chính xác (không phải phân cụm ngữ nghĩa tự động)',
        HYPOTHETICAL_CAPACITY_EXCEEDED: 'Vượt sức chứa giả định',
        NO_REVIEWED_REPLACEMENT_CANDIDATE: 'Không tìm thấy giảng viên thay thế phù hợp',
        NOT_COMPARABLE_OR_ZERO_BASELINE: 'Không thể tính tỷ lệ phần trăm do hiện trạng bằng 0 hoặc khác đơn vị đo',
        OVERLOADED_LECTURERS: 'Số giảng viên vượt định mức',
        MEMBER_SLOTS: 'Số vị trí thành viên hội đồng',
        GPA_CONDITION_ONLY_NOT_DEFENSE_ELIGIBILITY: 'Chỉ đánh giá riêng điều kiện GPA, không thay thế quyết định đủ điều kiện bảo vệ',
        NO_AUTOMATIC_ELIGIBILITY_DECISION: 'Hệ thống không tự động duyệt hoặc loại điều kiện bảo vệ của sinh viên',
        HYPOTHETICAL_ONLY: 'Kết quả chỉ mang tính giả định tham khảo',
        HYPOTHETICAL_REFERENCE_ONLY: 'Số liệu giả định chỉ dùng để tham khảo',
        SIMULATION_ONLY: 'Chế độ mô phỏng, không ghi vào dữ liệu chính thức',
        NOT_AN_ACADEMIC_DECISION: 'Không phải quyết định học vụ chính thức',
        NON_AUTHORITATIVE: 'Không có giá trị pháp lý thay thế quyết định của Hội đồng/Khoa',
        SCOPED_PERIOD_ONLY_NOT_GLOBAL_WORKLOAD: 'Chỉ tính trong đợt học vụ đang chọn, không phản ánh toàn bộ giờ công tác',
        NOT_CLAIMED: 'Không phải chứng nhận kiểm định',
        NOT_PERFORMED: 'Chưa thực hiện xác thực tại bước xuất này',
        NOT_ASSERTED: 'Không xác nhận neo chuỗi khối trên báo cáo này',
        AUTHORIZED_AGGREGATES_ONLY: 'Chỉ tổng hợp số liệu trong phạm vi được phân quyền',
        NOT_REQUESTED: 'Chưa yêu cầu',
        NOT_CHECKED: 'Chưa kiểm tra',
        LOCAL_PROOF_VALID: 'Bằng chứng nội bộ hợp lệ',
        ANCHORED_AND_VALIDATED: 'Đã neo chuỗi khối và xác thực',
        NOT_ANCHORED: 'Chưa neo chuỗi khối'
    },
    translateCode(code, fallback = null) {
        if (code === null || code === undefined || code === '') return 'Chưa có dữ liệu';
        const s = String(code).trim();
        if (Object.prototype.hasOwnProperty.call(this.CODE_LABELS, s)) {
            return this.CODE_LABELS[s];
        }
        if (s.startsWith('MIN_SUM_SQUARED_')) {
            return 'Tối thiểu hóa tổng bình phương tải hội đồng';
        }
        if (/^[A-Z][A-Z0-9_]{2,}$/.test(s)) {
            return fallback || 'Trạng thái cần rà soát kỹ thuật';
        }
        return s;
    },
    roleLabel(role) {
        const map = {
            president: 'Chủ tịch hội đồng',
            chairman: 'Chủ tịch hội đồng',
            secretary: 'Thư ký hội đồng',
            reviewer: 'Ủy viên phản biện',
            reviewer_1: 'Phản biện 1',
            reviewer_2: 'Phản biện 2',
            member: 'Ủy viên'
        };
        const key = String(role || '').toLowerCase();
        return map[key] || this.translateCode(role);
    },
    trackLabel(track) {
        const map = {
            thesis: 'Khóa luận',
            internship: 'Thực tập',
            council: 'Hội đồng',
            supervision: 'Hướng dẫn'
        };
        const key = String(track || '').toLowerCase();
        return map[key] || this.translateCode(track);
    },
    formatSourceRef(ref, dataClass = '') {
        if (ref === null || ref === undefined || ref === '') return 'Chưa rõ nguồn cấu hình';
        const s = String(ref).trim();
        if (/SYNTHETIC|TWIN/i.test(s) || dataClass === 'VERIFIED_SYNTHETIC') {
            return 'Nguồn dữ liệu mô phỏng kiểm định của khoa';
        }
        if (/^[A-Z0-9_-]{8,}$/.test(s)) {
            return 'Nguồn cấu hình học vụ đã xác thực';
        }
        return s;
    },
    formatSimulationParams(kind, params) {
        if (!params || typeof params !== 'object') return 'Mặc định theo cấu hình';
        if (kind === 'eligibility' && params.minimum_gpa !== undefined) {
            return `Ngưỡng GPA tối thiểu giả định: ${params.minimum_gpa}`;
        }
        if (kind === 'council_structure' && Array.isArray(params.registration_ids)) {
            return `Hồ sơ khóa luận: ${params.registration_ids.map(id => `#${id}`).join(', ')}`;
        }
        if (kind === 'redistribution' && params.from_lecturer_id !== undefined) {
            const count = params.quotas ? Object.keys(params.quotas).length : 0;
            return `Điều chuyển từ ${this.lecturerDisplay(params.from_lecturer_id)} (xem xét sức chứa ${count} giảng viên)`;
        }
        if (kind === 'quota' && params.quotas) {
            return `Điều chỉnh định mức cho ${Object.keys(params.quotas).length} giảng viên`;
        }
        return 'Thông số điều chỉnh theo biểu mẫu';
    },
    formatContextLabel(c) {
        const raw = c?.label || `Khoa ${c?.faculty_id} · Đợt ${c?.round_id}`;
        return String(raw)
            .replace(/\(Chưa cấu hình Policy\s*[—-]\s*POLICY_REQUIRED\)/gi, '(Chưa cấu hình quy định học vụ)')
            .replace(/Đủ Policy đối chiếu/gi, 'Đủ quy định đối chiếu')
            .replace(/\b[A-Z]{2,}_[A-Z0-9_]{2,}\b/g, token => this.translateCode(token));
    },

    node(tag, text, className = '') {
        const n = document.createElement(tag);
        if (text !== undefined && text !== null) n.textContent = String(text);
        n.className = className;
        return n;
    },
    value(v, digits = null) {
        if (v === null || v === undefined) return 'Chưa có dữ liệu';
        if (typeof v === 'number') return digits === null ? String(v) : v.toFixed(digits);
        if (typeof v === 'boolean') return v ? 'Có' : 'Không';
        return String(v);
    },
    percent(v) {
        return typeof v === 'number' ? `${(v * 100).toFixed(1)}%` : 'Chưa có dữ liệu';
    },
    formatDateTime(iso) {
        if (!iso || typeof iso !== 'string') return 'Chưa có dữ liệu';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return iso;
        const pad = n => String(n).padStart(2, '0');
        return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
    },
    lecturerDisplay(id) {
        const meta = window.__DDSS_LECTURER_META?.[id];
        if (meta && meta.name) {
            const prefix = meta.rank ? `${meta.rank}. ` : '';
            return `${prefix}${meta.name} (GV ${id})`;
        }
        const name = window.__DDSS_LECTURERS?.[id];
        return name ? `${name} (GV ${id})` : `GV ${id}`;
    },
    badge(text, variant = 'neutral') {
        return this.node('span', text, `dss-badge dss-badge-${variant}`);
    },
    status(text) {
        const el = document.getElementById('ddssStatus');
        if (el) el.textContent = text;
    },
    note(text, tone = '') {
        return this.node('p', text, `ddss-note ${tone}`.trim());
    },
    metric(label, value, key = '', digits = null) {
        const box = this.node('div', undefined, 'ddss-metric');
        box.append(this.node('span', label, 'ddss-label'));
        const n = this.node('strong', this.value(value, digits));
        if (key) n.dataset.metric = key;
        n.dataset.state = value === null || value === undefined ? 'unknown' : 'observed';
        box.append(n);
        return box;
    },
    raw(data) {
        const d = this.node('details', undefined, 'ddss-raw');
        d.append(this.node('summary', 'Xem dữ liệu kỹ thuật gốc (JSON)'), this.node('pre', JSON.stringify(data, null, 2)));
        return d;
    },
    loadingCard(message = 'Đang đồng bộ dữ liệu từ máy chủ…') {
        const box = this.node('div', undefined, 'p-8 rounded-[2rem] border border-slate-100 bg-slate-50/70 flex items-center gap-3 text-xs font-bold text-slate-500');
        const icon = this.node('span', 'progress_activity', 'material-symbols-outlined text-primary animate-spin text-lg');
        box.append(icon, this.node('span', message));
        return box;
    },
    fillInput(id, value) {
        const el = document.getElementById(id);
        if (el) {
            el.value = value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();
        }
    },
    table(headers, rows, caption = 'Chi tiết theo dữ liệu DDSS') {
        const wrap = this.node('div', undefined, 'ddss-table-wrapper');
        wrap.tabIndex = 0;
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', caption);
        const t = this.node('table');
        t.append(this.node('caption', caption));
        const tr = this.node('tr');
        headers.forEach(h => {
            const th = this.node('th', h);
            th.scope = 'col';
            tr.append(th);
        });
        const head = this.node('thead');
        head.append(tr);
        t.append(head);
        const body = this.node('tbody');
        rows.forEach(values => {
            const row = this.node('tr');
            values.forEach(v => {
                if (v && typeof v === 'object' && v.nodeType === 1) {
                    const td = this.node('td');
                    td.append(v);
                    row.append(td);
                } else {
                    row.append(this.node('td', this.value(v)));
                }
            });
            body.append(row);
        });
        t.append(body);
        wrap.append(t);
        if (!rows.length) wrap.append(this.note('Không có bản ghi trong phạm vi quan sát.', 'p-4'));
        return wrap;
    },
    progress(value, label, cap = 1, tone = '') {
        if (typeof value !== 'number') return this.note(`${label}: chưa có dữ liệu để vẽ.`);
        const toneCls = tone ? ` ddss-progress-${tone}` : '';
        const wrap = this.node('div', undefined, `ddss-chart${toneCls}`);
        const bar = this.node('progress');
        bar.max = cap;
        bar.value = Math.min(cap, Math.max(0, value));
        bar.setAttribute('aria-label', label);
        bar.setAttribute('aria-valuetext', `${this.value(value)}; thang hiển thị tối đa ${cap}`);
        wrap.append(bar);
        return wrap;
    },

    setTab(key, focus = false, pushUrl = true) {
        const validKeys = ['funnel', 'workload', 'skill_gap', 'simulation', 'trust', 'research'];
        if (!validKeys.includes(key)) key = 'funnel';
        this.activeTab = key;
        document.querySelectorAll('[data-ddss-tab]').forEach(tab => {
            const active = tab.dataset.ddssTab === key;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            if (active && focus) tab.focus();
        });
        document.querySelectorAll('[data-ddss-pane]').forEach(p => {
            const hidden = p.dataset.ddssPane !== key;
            p.classList.toggle('hidden', hidden);
            p.hidden = hidden;
        });
        if (pushUrl) {
            const url = new URL(window.location.href);
            if (key === 'funnel') url.searchParams.delete('tab');
            else url.searchParams.set('tab', key);
            window.history.pushState({}, '', url.toString());
        }
        this.loadCurrentTab();
    },

    applyActiveFilters() {
        const workVal = document.getElementById('ddssWorkTypeFilter')?.value || 'ALL_SUPPORTED';
        const stageVal = document.getElementById('ddssStageFilter')?.value || 'ALL';
        const term = (document.getElementById('ddssSearchFilter')?.value || '').trim().toLowerCase();

        const banner = document.getElementById('ddssWorkTypeBanner');
        if (banner) {
            const workLabels = {
                ALL_SUPPORTED: '',
                GRADUATION_PROJECT: 'Phạm vi: Khóa luận tốt nghiệp',
                GRADUATION_INTERNSHIP: 'Phạm vi: Thực tập doanh nghiệp',
                COURSE_PROJECT: 'Phạm vi: Đồ án môn học — Chưa có nguồn dữ liệu học vụ tích hợp trong DDSS (không suy diễn số 0)'
            };
            banner.textContent = workLabels[workVal] || '';
        }

        // 1. Filter funnel gate cards (WorkType + Stage + Search combined)
        const gatesGrid = document.getElementById('funnelGatesContainer');
        document.getElementById('ddssCourseProjectNotice')?.remove();
        document.querySelectorAll('#funnelGatesContainer [data-gate]').forEach(card => {
            const gate = card.dataset.gate;
            const matchWork = workVal === 'ALL_SUPPORTED'
                || (workVal === 'GRADUATION_INTERNSHIP' && gate === 'enterprise_internship')
                || (workVal === 'GRADUATION_PROJECT' && gate !== 'enterprise_internship');
            const matchStage = stageVal === 'ALL' || gate === stageVal;
            const matchSearch = !term || card.textContent.toLowerCase().includes(term);
            const show = matchWork && matchStage && matchSearch;
            card.style.display = show ? '' : 'none';
            card.classList.toggle('ring-4', stageVal !== 'ALL' && gate === stageVal && show);
            card.classList.toggle('ring-indigo-500/20', stageVal !== 'ALL' && gate === stageVal && show);
        });

        // 2. Filter Decision Queue items & At-Risk rows by search
        document.querySelectorAll('#ddssDecisionQueue .dss-decision-item').forEach(el => {
            el.style.display = !term || el.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
        document.querySelectorAll('#atRiskListContainer tbody tr').forEach(row => {
            row.style.display = !term || row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });

        // 3. Filter Workload table rows & per-lecturer cards
        let visibleLecs = 0;
        const wf = this.workloadFilter;
        const matchLecturerStatus = (el) => {
            if (wf === 'active') return el.dataset.activeSup === '1';
            if (wf === 'idle') return el.dataset.activeSup === '0';
            if (wf === 'overloaded') return el.dataset.overloaded === '1';
            return true;
        };
        document.querySelectorAll('#lecturerWorkloadList tbody tr[data-lecturer-row]').forEach(row => {
            const show = matchLecturerStatus(row) && (!term || row.textContent.toLowerCase().includes(term));
            row.style.display = show ? '' : 'none';
            if (show) visibleLecs++;
        });
        document.querySelectorAll('#lecturerWorkloadList [data-lecturer]').forEach(card => {
            const show = matchLecturerStatus(card) && (!term || card.textContent.toLowerCase().includes(term));
            card.style.display = show ? '' : 'none';
        });
        const countEl = document.getElementById('ddssWorkloadVisibleCount');
        if (countEl && this.workload?.lecturers) {
            countEl.textContent = `Hiển thị ${visibleLecs} / ${this.workload.lecturers.length} giảng viên`;
        }

        // 4. Filter Skill Alignments if loaded
        if (this.skillAlignments.length) {
            this.renderSkillAlignments();
        }
        if (workVal === 'COURSE_PROJECT' && gatesGrid) {
            const notice = this.node(
                'div',
                'Học phần Đồ án môn học chưa có nguồn dữ liệu học vụ tích hợp trong DDSS ở phiên bản hiện tại — hệ thống không hiển thị hoặc suy diễn số 0 cho các cổng Tốt nghiệp.',
                'col-span-full p-6 rounded-3xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold leading-relaxed'
            );
            notice.id = 'ddssCourseProjectNotice';
            gatesGrid.prepend(notice);
            const regMeta = document.getElementById('kpiRegistrationCount');
            const topicMeta = document.getElementById('kpiTopicsMeta');
            if (regMeta && /Đang đồng bộ|Đang tải/i.test(regMeta.textContent || '')) {
                regMeta.textContent = 'Ngoài phạm vi cấu hình ĐAMH';
            }
            if (topicMeta && /Đang đồng bộ|Đang tải/i.test(topicMeta.textContent || '')) {
                topicMeta.textContent = 'Ngoài phạm vi cấu hình ĐAMH';
            }
        }
    },

    async init(csrfToken) {
        if (!document.getElementById('ddssContext')) return;
        this.csrfToken = csrfToken;
        this.activeTab = 'funnel';
        this.context = null;
        this.contexts = [];
        this.workload = null;
        this.funnelData = null;
        this.skillAlignments = [];
        this.lastSnapshot = null;
        this.lastPolicyStatus = null;
        this.generation++;
        this.loadSequence++;
        this.simulationSequence++;
        const tabs = [...document.querySelectorAll('[data-ddss-tab]')];
        tabs.forEach((tab, i) => {
            const key = tab.dataset.ddssTab;
            tab.id = `ddss-tab-${key}`;
            tab.setAttribute('aria-controls', `ddss-pane-${key}`);
            tab.tabIndex = i === 0 ? 0 : -1;
            const pane = document.querySelector(`[data-ddss-pane="${key}"]`);
            if (pane) {
                pane.id = `ddss-pane-${key}`;
                pane.setAttribute('role', 'tabpanel');
                pane.setAttribute('aria-labelledby', tab.id);
            }
            tab.addEventListener('click', () => this.setTab(key));
            tab.addEventListener('keydown', e => {
                let next;
                if (e.key === 'ArrowRight') next = (i + 1) % tabs.length;
                if (e.key === 'ArrowLeft') next = (i + tabs.length - 1) % tabs.length;
                if (e.key === 'Home') next = 0;
                if (e.key === 'End') next = tabs.length - 1;
                if (next !== undefined) {
                    e.preventDefault();
                    this.setTab(tabs[next].dataset.ddssTab, true);
                }
            });
        });

        document.getElementById('whatIfSimulationForm')?.addEventListener('submit', e => {
            e.preventDefault();
            this.executeSimulation();
        });
        document.getElementById('simScenarioType')?.addEventListener('change', () => this.renderSimulationFields());
        document.getElementById('councilRecommend')?.addEventListener('click', () => this.loadCouncil());

        document.getElementById('btnResetSimulation')?.addEventListener('click', () => {
            this.renderSimulationFields();
            const res = document.getElementById('simulationResultContainer');
            if (res) {
                const empty = this.node('div', 'Nhập thông số và nhấn "Chạy thử nghiệm" để xem kết quả đối sánh.', 'p-10 text-center bg-slate-50 rounded-[2.5rem] border border-dashed border-slate-200 text-xs text-slate-500 font-bold uppercase tracking-wider');
                res.replaceChildren(empty);
            }
            this.status('Đã đặt lại thông số kịch bản thử nghiệm.');
        });

        const workTypeSelect = document.getElementById('ddssWorkTypeFilter');
        const stageSelect = document.getElementById('ddssStageFilter');
        const searchInput = document.getElementById('ddssSearchFilter');
        const resetBtn = document.getElementById('ddssResetFilters');

        workTypeSelect?.addEventListener('change', () => this.applyActiveFilters());
        stageSelect?.addEventListener('change', () => {
            this.applyActiveFilters();
            if (stageSelect.value !== 'ALL') {
                const target = document.querySelector(`#funnelGatesContainer [data-gate="${stageSelect.value}"]`);
                target?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
        searchInput?.addEventListener('input', () => {
            this.skillVisibleLimit = 20;
            this.applyActiveFilters();
        });
        resetBtn?.addEventListener('click', () => {
            if (workTypeSelect) workTypeSelect.value = 'ALL_SUPPORTED';
            if (stageSelect) stageSelect.value = 'ALL';
            if (searchInput) searchInput.value = '';
            this.workloadFilter = 'all';
            this.skillFilter = 'all';
            this.skillVisibleLimit = 20;
            document.querySelectorAll('#lecturerWorkloadList .ddss-filter-pill').forEach(btn => {
                btn.dataset.active = btn.dataset.wlFilter === 'all' ? 'true' : 'false';
            });
            this.applyActiveFilters();
        });

        document.getElementById('ddssContext')?.addEventListener('change', e => {
            const value = e.target.value;
            this.context = /^\d+$/.test(value) ? this.contexts[Number(value)] || null : null;
            this.generation++;
            this.simulationSequence++;
            this.loadSequence++;
            this.workload = null;
            this.funnelData = null;
            this.skillAlignments = [];
            this.skillFilter = 'all';
            this.skillVisibleLimit = 20;
            this.workloadFilter = 'all';
            [
                'funnelGatesContainer', 'atRiskListContainer', 'lecturerWorkloadList',
                'workloadSummaryCards', 'skillGapTopChart', 'skillGapListContainer',
                'topicClustersContainer', 'trustAuditContainer', 'simulationResultContainer',
                'councilCandidatesList', 'simFields', 'ddssDecisionQueue'
            ].forEach(id => document.getElementById(id)?.replaceChildren());
            ['kpiTotalStudents', 'kpiTotalTopics', 'kpiTotalLecturers', 'kpiAvgSla'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = '—';
            });
            const regCount = document.getElementById('kpiRegistrationCount');
            if (regCount) regCount.textContent = 'Đang đồng bộ từ Core…';
            const provBadge = document.getElementById('funnelProvenanceBadge');
            if (provBadge) provBadge.textContent = 'Chờ nguồn mới';
            const runBtn = document.getElementById('btnRunSimulation');
            if (runBtn) runBtn.disabled = false;
            const exp = document.getElementById('ddssExplainabilityPanel');
            if (exp) exp.replaceChildren(
                this.node('h3', 'Thông tin Chi tiết & Hướng xử lý', 'text-xs font-black uppercase tracking-widest text-primary'),
                this.node('p', 'Chọn một hạng mục bên trái để xem số liệu cụ thể và đề xuất xử lý cho Ban Chủ nhiệm Khoa.', 'text-xs text-slate-500 leading-relaxed font-medium')
            );
            this.status('Đang tải phạm vi mới; không so sánh số liệu giữa các đợt.');
            this.loadCurrentTab();
        });

        if (!this._popstateBound) {
            this._popstateBound = true;
            window.addEventListener('popstate', () => {
                if (!document.getElementById('ddssContext')) return;
                const tabParam = new URLSearchParams(window.location.search).get('tab') || 'funnel';
                this.setTab(tabParam, false, false);
            });
        }

        try {
            const r = await this.request('contexts', {}, false);
            this.contexts = r.contexts || [];
            const select = document.getElementById('ddssContext');
            select.replaceChildren();
            this.contexts.forEach((c, i) => {
                const option = this.node('option', this.formatContextLabel(c));
                option.value = String(i);
                select.append(option);
            });
            this.context = this.contexts[0] || null;
            if (!this.context) throw new Error('SCOPE_NOT_CONFIGURED');

            const initialTab = new URLSearchParams(window.location.search).get('tab') || 'funnel';
            const validTabs = ['funnel', 'workload', 'skill_gap', 'simulation', 'trust', 'research'];
            if (validTabs.includes(initialTab) && initialTab !== 'funnel') {
                this.setTab(initialTab, false, false);
            } else {
                await this.loadCurrentTab();
            }
        } catch (e) {
            ['kpiRegistrationCount', 'kpiTopicsMeta', 'kpiLecturersMeta', 'kpiSlaMeta'].forEach(id => {
                const el = document.getElementById(id);
                if (el && /Đang đồng bộ|Đang tải/i.test(el.textContent || '')) {
                    el.textContent = this.translateCode(e.message);
                }
            });
            const provBadge = document.getElementById('funnelProvenanceBadge');
            if (provBadge && /ĐANG CẬP NHẬT/i.test(provBadge.textContent || '')) {
                provBadge.textContent = 'Chưa cấu hình phạm vi';
            }
            this.status(`Tạm chưa khả dụng: ${this.translateCode(e.message)}`);
        }
    },

    async request(endpoint, extra = {}, scoped = true) {
        if (scoped && !this.context) throw new Error('SCOPE_NOT_CONFIGURED');
        const context = this.context;
        const query = new URLSearchParams(scoped ? { faculty_id: context.faculty_id, round_id: context.round_id } : {});
        Object.entries(extra).forEach(([k, value]) => {
            if (Array.isArray(value)) value.forEach(v => query.append(`${k}[]`, v));
            else query.set(k, value);
        });
        const response = await fetch(`${BASE_URL}/api/dean/ddss_${endpoint}.php?${query}`, {
            cache: 'no-store',
            credentials: 'same-origin'
        });
        const r = await response.json();
        if (!response.ok || !r.success) throw new Error(r.code || 'DDSS_UNAVAILABLE');
        if (scoped && (r.snapshot?.faculty_id !== context.faculty_id || r.snapshot?.round_id !== context.round_id)) {
            throw new Error('SCOPE_RESPONSE_MISMATCH');
        }
        return r;
    },

    provenance(r) {
        const s = r.snapshot;
        this.lastSnapshot = s || null;
        this.lastPolicyStatus = r.policy_status || null;
        const versionRaw = r.data?.policy_provenance?.version || r.data?.policy_version || 'UNVERSIONED';
        const versionLabel = versionRaw === 'UNVERSIONED' ? 'chưa đánh số phiên bản' : `phiên bản ${versionRaw}`;
        const assuranceRaw = r.data?.coi_status || r.data?.institutional_assurance || 'ADVISORY_ONLY';
        const synthetic = s.data_class === 'VERIFIED_SYNTHETIC';
        const badgeEl = document.getElementById('ddssSourceBadge');
        if (badgeEl) {
            badgeEl.textContent = this.translateCode(s.data_class);
            badgeEl.className = `dss-badge ${synthetic ? 'dss-badge-info' : 'dss-badge-ok'} ml-1`;
        }
        const scopeMode = this.translateCode(assuranceRaw);
        const statusText = this.translateCode(r.status);
        const policyText = this.translateCode(r.policy_status);
        this.status(`${scopeMode} · ${statusText} · Khoa ${s.faculty_id}, Đợt ${s.round_id} · Cập nhật lúc ${this.formatDateTime(s.as_of)} · ${policyText} (${versionLabel})`);
    },

    async loadCurrentTab() {
        if (!this.context && this.activeTab !== 'research') return;
        const generation = this.generation;
        const tab = this.activeTab;
        const sequence = ++this.loadSequence;
        const pane = document.querySelector(`[data-ddss-pane="${tab}"]`);
        pane?.setAttribute('aria-busy', 'true');
        const refreshIcon = document.getElementById('ddssRefreshIcon');
        refreshIcon?.classList.add('animate-spin');

        const loadingTargets = {
            funnel: 'funnelGatesContainer',
            workload: 'workloadSummaryCards',
            skill_gap: 'skillGapTopChart',
            trust: 'trustAuditContainer',
            research: 'ddssResearch'
        };
        const targetId = loadingTargets[tab];
        const targetEl = targetId ? document.getElementById(targetId) : null;
        if (targetEl && !targetEl.children.length) {
            targetEl.replaceChildren(this.loadingCard());
        }

        try {
            if (tab === 'research') {
                await this.renderResearch();
                return;
            }
            if (tab === 'simulation') {
                document.getElementById('btnRunSimulation').disabled = true;
                const r = await this.request('workload');
                if (generation !== this.generation || tab !== this.activeTab || sequence !== this.loadSequence) return;
                this.workload = r.data;
                this.provenance(r);
                this.renderSimulationFields();
                this.renderSimulationHistory();
                document.getElementById('btnRunSimulation').disabled = false;
                return;
            }
            const endpoint = { funnel: 'funnel', workload: 'workload', skill_gap: 'skill_gap', trust: 'export' }[tab];
            if (!endpoint) return;
            const r = await this.request(endpoint);
            if (generation !== this.generation || tab !== this.activeTab || sequence !== this.loadSequence) return;
            this.provenance(r);

            if (tab === 'funnel') {
                this.renderFunnel(r);
                try {
                    const w = await this.request('workload');
                    if (generation !== this.generation || tab !== this.activeTab || sequence !== this.loadSequence) return;
                    this.workload = w.data;
                    const lecs = w.data.lecturers || [];
                    const activeSup = lecs.filter(l => (l.thesis || 0) + (l.internship || 0) > 0).length;
                    const idleSup = lecs.length - activeSup;
                    document.getElementById('kpiTotalLecturers').textContent = this.value(lecs.length);
                    const lecMeta = document.getElementById('kpiLecturersMeta');
                    if (lecMeta) lecMeta.textContent = `${activeSup} đang HD · ${idleSup} còn trống chỉ tiêu`;
                    this.renderDecisionQueue(this.funnelData, this.workload);
                } catch (e) {
                    if (generation !== this.generation || tab !== this.activeTab || sequence !== this.loadSequence) return;
                    this.workload = null;
                    document.getElementById('kpiTotalLecturers').textContent = 'Chưa có dữ liệu';
                    const lecMeta = document.getElementById('kpiLecturersMeta');
                    if (lecMeta) lecMeta.textContent = `Chưa tải được dữ liệu tải GV (${this.translateCode(e.message)})`;
                    this.provenance(r);
                    this.status(document.getElementById('ddssStatus').textContent + ` · Tải giảng viên chưa có: ${this.translateCode(e.message)}`);
                }
            }
            if (tab === 'workload') { this.workload = r.data; this.renderWorkload(r); }
            if (tab === 'skill_gap') this.renderSkills(r);
            if (tab === 'trust') this.renderExport(r);

            if (tab !== 'funnel' && !this.funnelData) {
                this.request('funnel').then(fr => {
                    if (generation === this.generation && !this.funnelData) this.renderFunnel(fr);
                }).catch(() => {});
            }
            if (tab !== 'funnel' && tab !== 'workload' && !this.workload) {
                this.request('workload').then(wr => {
                    if (generation === this.generation && !this.workload) {
                        this.workload = wr.data;
                        const lecs = wr.data.lecturers || [];
                        const activeSup = lecs.filter(l => (l.thesis || 0) + (l.internship || 0) > 0).length;
                        document.getElementById('kpiTotalLecturers').textContent = this.value(lecs.length);
                        const lecMeta = document.getElementById('kpiLecturersMeta');
                        if (lecMeta) lecMeta.textContent = `${activeSup} đang HD · ${lecs.length - activeSup} còn trống chỉ tiêu`;
                    }
                }).catch(() => {});
            }
        } catch (e) {
            if (generation !== this.generation || tab !== this.activeTab || sequence !== this.loadSequence) return;
            const containers = {
                funnel: ['funnelGatesContainer', 'atRiskListContainer'],
                workload: ['lecturerWorkloadList', 'workloadSummaryCards', 'councilCandidatesList'],
                skill_gap: ['skillGapTopChart', 'skillGapListContainer', 'topicClustersContainer'],
                trust: ['trustAuditContainer'],
                simulation: ['simFields', 'simulationResultContainer']
            };
            (containers[tab] || []).forEach(id => {
                const el = document.getElementById(id);
                if (el) el.replaceChildren();
            });
            if (containers[tab]?.[0]) {
                const box = document.getElementById(containers[tab][0]);
                box?.append(this.note(`Không khả dụng trong phạm vi này: ${this.translateCode(e.message)}`, 'ddss-note-warn'));
            }
            if (tab === 'funnel') {
                ['kpiTotalStudents', 'kpiTotalTopics', 'kpiTotalLecturers', 'kpiAvgSla'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = '—';
                });
                const regEl = document.getElementById('kpiRegistrationCount');
                if (regEl) regEl.textContent = '';
            }
            if (tab === 'simulation') document.getElementById('btnRunSimulation').disabled = true;
            this.status(`Tạm chưa khả dụng: ${this.translateCode(e.message)}`);
        } finally {
            if (sequence === this.loadSequence) {
                pane?.setAttribute('aria-busy', 'false');
                refreshIcon?.classList.remove('animate-spin');
            }
        }
    },

    renderFunnel(r) {
        const d = r.data;
        const grid = document.getElementById('funnelGatesContainer');
        grid.replaceChildren();
        const labels = {
            topic_approval: '1. Duyệt đề tài',
            student_topic_matching: '2. Đăng ký & ghép cặp',
            proposal_submission: '3. Đề cương học thuật',
            enterprise_internship: '4. Thực tập doanh nghiệp',
            pre_defense_eligibility: '5. Xét điều kiện bảo vệ',
            defense_completion: '6. Hoàn tất & chốt điểm'
        };

        Object.entries(d.gates).forEach(([key, g], idx) => {
            const evidence = d.stage_evidence?.[key];
            const card = this.node('article', undefined, 'ddss-card flex flex-col justify-between gap-3');
            card.dataset.gate = key;

            const header = this.node('div', undefined, 'flex items-start justify-between gap-2');
            const titleWrap = this.node('div', undefined, 'flex items-center gap-2');
            const stepNum = this.node('span', String(idx + 1).padStart(2, '0'), 'w-7 h-7 rounded-xl bg-slate-100 text-slate-700 text-[11px] font-black inline-flex items-center justify-center shrink-0 tabular-nums');
            const title = this.node('h3', labels[key] || key, 'font-bold text-slate-900 text-sm');
            titleWrap.append(stepNum, title);

            let statusText = 'Chưa mở';
            let badgeVariant = 'neutral';
            let progressTone = '';
            if (g.rate === 1) {
                statusText = 'Hoàn tất 100%';
                badgeVariant = 'ok';
                progressTone = 'ok';
            } else if (typeof g.rate === 'number' && g.rate > 0) {
                statusText = `Đang chạy (${this.percent(g.rate)})`;
                badgeVariant = 'info';
            }
            header.append(titleWrap, this.badge(statusText, badgeVariant));
            card.append(header);

            const statBox = this.node('div', undefined, 'space-y-1');
            const statNum = this.node('p', `${this.value(g.completed)} / ${this.value(g.eligible)}`, 'text-2xl font-extrabold text-slate-900 font-sans tabular-nums');
            const unitLabel = key === 'topic_approval' ? 'đề tài hoàn tất' : 'hồ sơ hoàn tất';
            const statSub = this.node('p', `${unitLabel} · Tỷ lệ ${this.percent(g.rate)} · Thiếu DL: ${this.value(g.missing)}`, 'text-xs text-slate-500 font-semibold');
            statBox.append(statNum, statSub);
            card.append(statBox);

            card.append(this.progress(g.rate, `Tỷ lệ quan sát: ${labels[key]}`, 1, progressTone));

            const completed = typeof g.completed === 'number' ? g.completed : 0;
            const eligible = typeof g.eligible === 'number' ? g.eligible : 0;
            const remaining = Math.max(0, eligible - completed);
            let insight = `Trạng thái quan sát: ${evidence?.status ? this.translateCode(evidence.status) : 'Chưa có căn cứ chi tiết'}`;
            if (key === 'topic_approval') {
                insight = eligible > 0 ? `Đã duyệt ${completed}/${eligible} đề tài trong đợt.` : 'Chưa ghi nhận đề tài trong phạm vi.';
            } else if (key === 'student_topic_matching') {
                insight = remaining > 0
                    ? `Đã ghép ${completed}/${eligible} hồ sơ. Còn ${remaining} hồ sơ đang chờ xét hoặc chưa hoàn tất.`
                    : `Toàn bộ ${eligible} hồ sơ đã hoàn tất bước ghép đề tài.`;
            } else if (key === 'enterprise_internship') {
                insight = `Chỉ tính hồ sơ thực tập doanh nghiệp: ${completed}/${eligible} hoàn tất; ${g.missing ?? 0} bản ghi chưa đủ mốc.`;
            } else if (key === 'proposal_submission' || key === 'pre_defense_eligibility' || key === 'defense_completion') {
                insight = `Ghi nhận ${completed}/${eligible} hồ sơ đã hoàn tất; ${remaining} hồ sơ đang trong lộ trình.`;
            }
            card.append(this.node('p', insight, 'text-xs text-slate-600 font-medium leading-relaxed'));

            const details = this.node('details', undefined, 'pt-3 border-t border-slate-100 text-xs');
            const summary = this.node('summary', 'Căn cứ chi tiết & hạn nộp mốc', 'cursor-pointer text-[11px] font-bold text-slate-500 hover:text-slate-900');
            const detailBody = this.node('div', undefined, 'mt-2 space-y-1.5 text-[11px] text-slate-600');
            detailBody.append(this.note(`Trạng thái: ${evidence?.status ? this.translateCode(evidence.status) : 'Chưa có căn cứ chi tiết'}`));
            detailBody.append(this.note(evidence?.duration_seconds == null ? 'Thời lượng: chưa có lịch sử bắt đầu/kết thúc; không quy đổi thành 0 ngày.' : `Thời lượng theo nguồn: ${this.value(evidence.duration_seconds)} giây`));
            detailBody.append(this.note(`Phần chưa hoàn thành quan sát: ${this.percent(evidence?.bottleneck_indicator)}; không phải nguyên nhân tắc nghẽn hay dự báo tự động.`));
            if (key === 'enterprise_internship') detailBody.append(this.note('Chỉ áp dụng cho hồ sơ thực tập doanh nghiệp.'));
            if (key === 'student_topic_matching') detailBody.append(this.note('Mẫu số là hồ sơ đăng ký, gồm bản ghi chưa hoàn thành; không phải số sinh viên phân biệt hay hàng đợi xử lý.'));
            detailBody.append(this.note(`Thiếu bản ghi liên quan: ${this.value(g.missing)} · ${evidence?.missing_data_status ? this.translateCode(evidence.missing_data_status) : 'Chưa có căn cứ'}`));
            for (const m of evidence?.milestones || []) {
                detailBody.append(this.note(`Mốc ${m.evidence_ref} · Hạn: ${this.value(m.deadline)} · Múi giờ: ${this.value(m.deadline_timezone)} · Quá hạn: ${this.value(m.overdue)} · Nộp trễ: ${this.value(m.submitted_late)}`));
            }
            const refs = evidence?.evidence_refs || [];
            detailBody.append(this.raw({ evidence_refs: refs, milestones: evidence?.milestones || [] }));
            details.append(summary, detailBody);
            card.append(details);
            grid.append(card);
        });

        this.funnelData = d;
        document.getElementById('kpiTotalStudents').textContent = this.value(d.observed_unique_students);
        document.getElementById('kpiRegistrationCount').textContent = `${this.value(d.gates.student_topic_matching?.eligible)} hồ sơ đăng ký · tách biệt đơn vị sinh viên`;

        const gTopic = d.gates.topic_approval;
        document.getElementById('kpiTotalTopics').textContent = this.value(gTopic?.eligible);
        const topicsMeta = document.getElementById('kpiTopicsMeta');
        if (topicsMeta && gTopic) {
            topicsMeta.textContent = `Đã duyệt: ${this.value(gTopic.completed)} (${this.percent(gTopic.rate)})`;
        }

        const warnings = d.sla_warnings || [];
        const slaEl = document.getElementById('kpiAvgSla');
        const slaMeta = document.getElementById('kpiSlaMeta');
        const slaDot = document.getElementById('kpiSlaDot');
        if (slaEl) slaEl.textContent = warnings.length === 0 ? '0 cảnh báo' : `${warnings.length} cảnh báo`;
        if (slaMeta) {
            slaMeta.textContent = warnings.length === 0
                ? 'Chưa ghi nhận trễ hạn theo mốc quan sát'
                : 'Có hồ sơ vi phạm mốc deadline quy định';
        }
        if (slaDot) {
            slaDot.className = `w-2 h-2 rounded-full ${warnings.length === 0 ? 'bg-emerald-400' : 'bg-rose-400'} animate-pulse shrink-0`;
        }

        const provBadge = document.getElementById('funnelProvenanceBadge');
        if (provBadge) provBadge.textContent = this.formatSourceRef(r.snapshot.source_ref, r.snapshot.data_class);

        const atRiskBox = document.getElementById('atRiskListContainer');
        const atRiskChildren = [];
        if (warnings.length === 0) {
            atRiskChildren.push(
                this.note('Cảnh báo theo quy tắc hạn nộp có nguồn; không phải mô hình dự đoán.'),
                this.note('Hiện ghi nhận 0 cảnh báo trễ hạn từ dữ liệu hạn nộp hiện có (không suy ra mọi hồ sơ đều không có rủi ro tiềm ẩn).', 'ddss-note-ok')
            );
        } else {
            atRiskChildren.push(
                this.note('Cảnh báo theo quy tắc hạn nộp có nguồn; không phải mô hình dự đoán.', 'ddss-note-warn'),
                this.table(['Hồ sơ', 'Tín hiệu', 'Căn cứ'], warnings.map(w => [`#${w.registration_id}`, this.translateCode(w.code), w.evidence_ref]), 'Cảnh báo tiến độ có căn cứ')
            );
        }
        if (Array.isArray(d.milestone_phases) && d.milestone_phases.length) {
            const fmtDuration = (sec) => {
                if (typeof sec !== 'number') return 'Chưa có mốc duyệt';
                if (sec < 3600) return `${Math.round(sec / 60)} phút`;
                if (sec < 86400) return `${(sec / 3600).toFixed(1)} giờ`;
                return `${(sec / 86400).toFixed(2)} ngày`;
            };
            atRiskChildren.push(this.table(
                ['Giai đoạn mốc', 'Tên giai đoạn', 'Tổng HS', 'Đã nộp / Duyệt', 'Quá hạn / Trễ', 'Trung vị duyệt đo được'],
                d.milestone_phases.map(p => [
                    `P${p.phase_order}`,
                    p.phase_name,
                    p.total,
                    `${p.submitted} / ${p.approved}`,
                    `${p.overdue} quá hạn · ${p.submitted_late} trễ`,
                    fmtDuration(p.median_review_turnaround_seconds)
                ]),
                'Theo dõi mốc Khóa luận đa giai đoạn (chỉ tính thời gian duyệt khi có đủ dấu thời gian nộp & duyệt)'
            ));
        }
        atRiskBox.replaceChildren(...atRiskChildren);

        this.renderDecisionQueue(d, this.workload);
        this.applyActiveFilters();
    },

    renderDecisionQueue(funnelData, workloadData) {
        const queue = document.getElementById('ddssDecisionQueue');
        const countBadge = document.getElementById('ddssDecisionCountBadge');
        const explainPanel = document.getElementById('ddssExplainabilityPanel');
        if (!queue || !explainPanel) return;

        const d = funnelData;
        const w = workloadData;
        const lecs = w?.lecturers || [];
        const totalLecs = lecs.length;
        const activeSupLecs = lecs.filter(l => (l.thesis || 0) + (l.internship || 0) > 0).length;
        const idleSupLecs = totalLecs > 0 ? totalLecs - activeSupLecs : null;
        const overloadedLecs = lecs.filter(l => l.overloaded === true).length;
        const quotaNums = lecs.map(l => l.quotas?.thesis).filter(v => typeof v === 'number');
        const minQuota = quotaNums.length ? Math.min(...quotaNums) : null;
        const maxQuota = quotaNums.length ? Math.max(...quotaNums) : null;
        const quotaRange = minQuota === null ? 'Chưa có dữ liệu' : (minQuota === maxQuota ? `${maxQuota} SV / GV` : `${minQuota}–${maxQuota} SV / GV`);

        const items = [];

        // 1. Stage 2 Student-Topic Matching
        const gate2 = d?.gates?.student_topic_matching;
        if (gate2) {
            const pending = Math.max(0, (gate2.eligible || 0) - (gate2.completed || 0));
            const rateStr = this.percent(gate2.rate);
            items.push({
                id: 'item-matching',
                badgeText: pending > 0 ? 'Cần chỉ đạo' : 'Ổn định',
                badgeClass: pending > 0 ? 'dss-badge-warn' : 'dss-badge-ok',
                title: 'Rà soát ghép cặp sinh viên — đề tài & GVHD',
                summary: `Đã hoàn tất ${this.value(gate2.completed)}/${this.value(gate2.eligible)} hồ sơ (${rateStr}). Còn ${pending} hồ sơ chưa hoàn tất ghép cặp.`,
                metrics: [
                    { label: 'Hồ sơ đã ghép thành công', value: `${this.value(gate2.completed)} hồ sơ` },
                    { label: 'Hồ sơ chưa hoàn tất', value: `${pending} hồ sơ` },
                    { label: 'Tỷ lệ hoàn tất Giai đoạn 2', value: rateStr },
                    { label: 'GV chưa nhận hướng dẫn', value: idleSupLecs === null ? 'Chưa có dữ liệu' : `${idleSupLecs} / ${totalLecs} GV` },
                    { label: 'Định mức khóa luận', value: quotaRange }
                ],
                recommendation: pending > 0
                    ? `Ban Chủ nhiệm Khoa chỉ đạo Thư ký Khoa & Trưởng Bộ môn rà soát ${pending} hồ sơ còn lại và cân đối vào nhóm giảng viên còn dư chỉ tiêu để kịp tiến độ đợt.`
                    : 'Toàn bộ hồ sơ đã ghép cặp hoàn tất; tiếp tục giám sát giai đoạn nộp đề cương.',
                actionText: 'Xem Bảng Phân bổ Giảng viên (Tab 2)',
                actionTab: 'workload'
            });
        }

        // 2. Workload Distribution
        const supStats = w?.load_distribution?.supervision;
        const supVar = supStats?.population_variance;
        const supMean = supStats?.mean;
        items.push({
            id: 'item-workload',
            badgeText: totalLecs > 0 ? 'Phân bổ tải' : 'Chưa có tải GV',
            badgeClass: totalLecs > 0 ? 'dss-badge-info' : 'dss-badge-neutral',
            title: 'Theo dõi phân bổ & phương sai tải giảng viên',
            summary: totalLecs > 0
                ? `${activeSupLecs}/${totalLecs} giảng viên đang hướng dẫn. Phương sai tải: ${this.value(supVar, 3)}; trung bình ${this.value(supMean, 1)} lượt/GV.`
                : 'Chưa tải được số liệu phân bổ tải giảng viên từ máy chủ.',
            metrics: [
                { label: 'Lực lượng giảng viên', value: totalLecs ? `${totalLecs} giảng viên` : 'Chưa có dữ liệu' },
                { label: 'Đang hướng dẫn', value: totalLecs ? `${activeSupLecs} GV` : 'Chưa có dữ liệu' },
                { label: 'Chưa nhận hướng dẫn', value: idleSupLecs !== null ? `${idleSupLecs} GV` : 'Chưa có dữ liệu' },
                { label: 'Tải trung bình', value: supMean !== undefined ? `${this.value(supMean, 1)} lượt / GV` : 'Chưa có dữ liệu' },
                { label: 'Giảng viên vượt quota', value: totalLecs ? `${overloadedLecs} GV` : 'Chưa có dữ liệu' }
            ],
            recommendation: idleSupLecs && idleSupLecs > 0
                ? `Cân nhắc điều phối các hồ sơ mới sang ${idleSupLecs} giảng viên chưa nhận hướng dẫn nhằm giảm phương sai tải và đảm bảo công bằng học vụ.`
                : 'Kiểm tra cân đối tải chi tiết và thử nghiệm kịch bản phân bổ lại khi cần.',
            actionText: 'Thử nghiệm Kịch bản What-If (Tab 4)',
            actionTab: 'simulation'
        });

        // 3. Stage 3 Proposal Submission
        const gate3 = d?.gates?.proposal_submission;
        if (gate3) {
            items.push({
                id: 'item-proposal',
                badgeText: 'Kế hoạch đợt',
                badgeClass: 'dss-badge-neutral',
                title: 'Chuẩn bị nộp & duyệt đề cương học thuật (Giai đoạn 3)',
                summary: `${this.value(gate3.eligible)} hồ sơ trong phạm vi đề cương; hiện có ${this.value(gate3.completed)} hồ sơ hoàn tất (${this.percent(gate3.rate)}).`,
                metrics: [
                    { label: 'Hồ sơ trong phạm vi', value: `${this.value(gate3.eligible)} hồ sơ` },
                    { label: 'Đã hoàn tất đề cương', value: `${this.value(gate3.completed)} hồ sơ` },
                    { label: 'Tỷ lệ hoàn tất', value: this.percent(gate3.rate) },
                    { label: 'Thiếu bản ghi liên kết', value: `${this.value(gate3.missing)}` }
                ],
                recommendation: 'Đôn đốc sinh viên và giảng viên hướng dẫn hoàn thiện phê duyệt đề cương đúng mốc lịch của đợt học vụ.',
                actionText: 'Xem Chi tiết 6 Giai đoạn',
                actionTab: 'funnel'
            });
        }

        // 4. SLA & Milestone Warnings
        const warnings = d?.sla_warnings || [];
        const isSlaOk = warnings.length === 0;
        items.push({
            id: 'item-sla',
            badgeText: isSlaOk ? '0 Cảnh báo' : `${warnings.length} Cảnh báo`,
            badgeClass: isSlaOk ? 'dss-badge-ok' : 'dss-badge-danger',
            title: 'Giám sát hạn mốc quy trình học vụ (SLA)',
            summary: isSlaOk
                ? 'Không ghi nhận hồ sơ trễ hạn trong phạm vi các mốc deadline đã cấu hình.'
                : `${warnings.length} hồ sơ có tín hiệu trễ hạn theo mốc cần đôn đốc ngay.`,
            metrics: [
                { label: 'Cảnh báo hạn nộp', value: `${warnings.length} bản ghi` },
                { label: 'Cơ chế xác định', value: 'Đối chiếu quy tắc hạn nộp (không dự đoán AI)' },
                { label: 'Tình trạng quan sát', value: isSlaOk ? 'Trong hạn' : 'Cần nhắc nhở' }
            ],
            recommendation: isSlaOk
                ? 'Duy trì nhắc lịch định kỳ theo các mốc giai đoạn và nhật ký hướng dẫn.'
                : 'Rà soát danh sách cảnh báo bên dưới để đôn đốc sinh viên và GVHD kịp thời.',
            actionText: 'Xem Danh sách Cảnh báo',
            actionTab: 'funnel'
        });

        // 5. Stage 6 Academic Completion & Credential Portal Link
        const gate6 = d?.gates?.defense_completion;
        if (gate6) {
            items.push({
                id: 'item-defense',
                badgeText: 'Học vụ chính thức',
                badgeClass: 'dss-badge-info',
                title: 'Hoàn tất Bảo vệ & Cấp Chứng nhận Học thuật',
                summary: `Ghi nhận ${this.value(gate6.completed)}/${this.value(gate6.eligible)} hồ sơ hoàn tất chốt điểm (${this.percent(gate6.rate)}).`,
                metrics: [
                    { label: 'Hồ sơ hoàn tất bảo vệ', value: `${this.value(gate6.completed)} / ${this.value(gate6.eligible)}` },
                    { label: 'Tỷ lệ hoàn tất', value: this.percent(gate6.rate) },
                    { label: 'Nguồn thẩm quyền', value: 'Hồ sơ học vụ chính thức của nhà trường' },
                    { label: 'Xác thực chữ ký / neo chuỗi', value: 'Đối chiếu tại cổng Chứng nhận' }
                ],
                recommendation: 'Kiểm tra trạng thái phát hành, chữ ký Ed25519 và biên nhận neo chuỗi thực tế trực tiếp tại trang Quản lý Chứng nhận Học thuật.',
                actionText: 'Mở Quản lý Chứng nhận Học thuật',
                actionUrl: `${BASE_URL}/admin/academic-credentials.php`
            });
        }

        if (countBadge) {
            countBadge.textContent = `${items.length} hạng mục điều hành`;
            countBadge.className = 'dss-badge dss-badge-info shrink-0 px-4 py-2';
        }

        queue.replaceChildren();

        const selectItem = (item, element) => {
            queue.querySelectorAll('.dss-decision-item').forEach(el => {
                el.removeAttribute('data-active');
            });
            element.setAttribute('data-active', 'true');
            explainPanel.replaceChildren();

            const topRow = this.node('div', undefined, 'flex items-start justify-between gap-3 pb-4 border-b border-slate-200/80');
            const h = this.node('h3', item.title, 'text-base font-extrabold text-slate-900 tracking-tight font-headline');
            const b = this.node('span', item.badgeText, `dss-badge ${item.badgeClass} shrink-0`);
            topRow.append(h, b);

            const summaryP = this.node('p', item.summary, 'text-xs text-slate-600 font-medium leading-relaxed');
            const dl = this.node('dl', undefined, 'dss-explain-dl');
            item.metrics.forEach(m => {
                const row = this.node('div', undefined, 'dss-explain-row');
                row.append(this.node('dt', m.label, 'dss-explain-dt'), this.node('dd', m.value, 'dss-explain-dd'));
                dl.append(row);
            });

            const recoBox = this.node('div', undefined, 'p-4 rounded-2xl bg-indigo-50/80 border border-indigo-200/70 space-y-1');
            recoBox.append(
                this.node('p', 'ĐỀ XUẤT THAM KHẢO CHO BAN CHỦ NHIỆM KHOA', 'text-[10px] font-black uppercase tracking-wider text-indigo-700'),
                this.node('p', item.recommendation, 'text-xs text-indigo-950 font-bold leading-relaxed')
            );

            explainPanel.append(topRow, summaryP, dl, recoBox);

            if (item.actionTab) {
                const btn = this.node('button', item.actionText, 'px-5 py-2.5 bg-slate-900 hover:bg-primary text-white text-xs font-black uppercase tracking-wider rounded-xl transition cursor-pointer shadow-md border-none outline-none');
                btn.type = 'button';
                btn.addEventListener('click', () => this.setTab(item.actionTab));
                explainPanel.append(btn);
            } else if (item.actionUrl) {
                const link = this.node('a', item.actionText, 'inline-flex items-center gap-2 px-5 py-2.5 bg-slate-900 hover:bg-primary text-white text-xs font-black uppercase tracking-wider rounded-xl transition no-underline shadow-md');
                link.href = item.actionUrl;
                explainPanel.append(link);
            }
        };

        items.forEach((item, index) => {
            const el = this.node('div', undefined, 'dss-decision-item cursor-pointer');
            el.tabIndex = 0;
            el.setAttribute('role', 'button');
            el.setAttribute('aria-label', item.title);

            const header = this.node('div', undefined, 'flex items-center justify-between gap-2');
            header.append(this.node('strong', item.title, 'text-xs font-black text-slate-900'), this.node('span', item.badgeText, `dss-badge ${item.badgeClass}`));
            el.append(header, this.node('p', item.summary, 'text-[11px] text-slate-500 font-medium mt-0.5'));

            el.addEventListener('click', () => selectItem(item, el));
            el.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    selectItem(item, el);
                }
            });

            queue.append(el);
            if (index === 0) selectItem(item, el);
        });
    },

    renderWorkload(r) {
        const d = r.data;
        const summary = document.getElementById('workloadSummaryCards');
        summary.replaceChildren();

        const lecs = d.lecturers || [];
        const activeSup = lecs.filter(l => (l.thesis || 0) + (l.internship || 0) > 0).length;
        const idleSup = lecs.length - activeSup;
        const overloadedCount = lecs.filter(l => l.overloaded === true).length;

        const lecTotalEl = document.getElementById('kpiTotalLecturers');
        if (lecTotalEl) lecTotalEl.textContent = this.value(lecs.length);
        const lecMetaEl = document.getElementById('kpiLecturersMeta');
        if (lecMetaEl) lecMetaEl.textContent = `${activeSup} đang HD · ${idleSup} còn trống chỉ tiêu`;

        const kpiRow = this.node('div', undefined, 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4');
        const makeCard = (label, main, sub, toneClass = 'bg-slate-50 border-slate-200/80') => {
            const box = this.node('div', undefined, `${toneClass} border p-4 rounded-2xl`);
            box.append(
                this.node('span', label, 'text-[10px] font-black text-slate-500 uppercase tracking-widest block'),
                this.node('strong', main, 'text-xl font-extrabold text-slate-900 font-sans tabular-nums block mt-1'),
                this.node('span', sub, 'text-xs text-slate-500 font-medium block mt-0.5')
            );
            return box;
        };

        const supStats = d.load_distribution?.supervision;
        kpiRow.append(
            makeCard('Lực lượng giảng viên', `${lecs.length} giảng viên`, `${activeSup} đang HD · ${idleSup} chưa nhận`),
            makeCard('Tổng lượt hướng dẫn', `${(d.aggregate?.thesis || 0) + (d.aggregate?.internship || 0)} lượt`, `${d.aggregate?.thesis || 0} Khóa luận · ${d.aggregate?.internship || 0} Thực tập`),
            makeCard('Phương sai tải hướng dẫn', this.value(supStats?.population_variance, 3), `TB: ${this.value(supStats?.mean, 1)} · Trần ĐM: ${this.value(supStats?.maximum)}`),
            makeCard('Tuân thủ định mức', `${overloadedCount} vượt định mức`, overloadedCount === 0 ? '100% trong ngưỡng quy định' : 'Có giảng viên vượt định mức', overloadedCount === 0 ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/70 border-rose-200')
        );
        summary.append(kpiRow);

        const metricRow = this.node('div', undefined, 'grid grid-cols-1 sm:grid-cols-2 gap-3');
        for (const [kind, stats] of Object.entries(d.load_distribution || {})) {
            metricRow.append(this.metric(`${this.trackLabel(kind)}: phương sai số lượt`, stats.population_variance, `variance-${kind}`, 3));
        }
        summary.append(metricRow);

        const policyDetails = this.node('details', undefined, 'text-xs text-slate-600 bg-slate-50/70 p-4 rounded-2xl border border-slate-200/70');
        policyDetails.append(this.node('summary', 'Căn cứ định mức & công thức tính tải trọng số', 'cursor-pointer font-bold text-slate-700 hover:text-slate-900'));
        const pBody = this.node('div', undefined, 'mt-2 space-y-1 text-[11px]');
        pBody.append(this.note('Chỉ tính trong phạm vi khoa/đợt hiện tại; không phản ánh toàn bộ định mức giờ chuẩn ngoài đợt.'));
        pBody.append(this.note(`Nguồn định mức: ${this.formatSourceRef(d.policy_ref)} · ${d.policy_complete ? 'Đủ cấu hình đối chiếu' : 'Thiếu quy định định mức bắt buộc để đối chiếu'}`));
        pBody.append(this.note('Chỉ số tải là tổng các tỷ lệ số lượt trên định mức nhân trọng số quy định; chỉ tính khi các thành phần có căn cứ đối chiếu.'));
        const calcText = d.calculation === 'SUM(COUNT/QUOTA*WEIGHT)'
            ? 'Tổng (số lượt / định mức × trọng số)'
            : this.translateCode(d.calculation, 'Chưa có công thức từ nguồn');
        pBody.append(this.note(`Công thức tính: ${calcText}`));
        for (const [lecturer, tracks] of Object.entries(d.quota_resolutions || {})) {
            for (const [track, q] of Object.entries(tracks)) {
                pBody.append(this.note(`${this.lecturerDisplay(Number(lecturer))} — ${this.trackLabel(track)}: ${this.translateCode(q.status)} · ${q.tier ? this.translateCode(q.tier) : 'chưa có nguồn'} · ${q.comparable ? 'phạm vi đã đối chiếu' : 'phạm vi chưa xác minh'}`));
            }
        }
        policyDetails.append(pBody);
        summary.append(policyDetails);

        const container = document.getElementById('lecturerWorkloadList');
        container.replaceChildren();

        // Zero-reload filter pills + visible count
        const toolbar = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-3');
        const pillGroup = this.node('div', undefined, 'flex flex-wrap items-center gap-2');
        const filters = [
            { id: 'all', label: `Tất cả (${lecs.length})` },
            { id: 'active', label: `Đang hướng dẫn (${activeSup})` },
            { id: 'idle', label: `Còn trống (${idleSup})` },
            { id: 'overloaded', label: `Vượt định mức (${overloadedCount})` }
        ];
        filters.forEach(f => {
            const btn = this.node('button', f.label, 'ddss-filter-pill');
            btn.type = 'button';
            btn.dataset.wlFilter = f.id;
            btn.dataset.active = this.workloadFilter === f.id ? 'true' : 'false';
            btn.addEventListener('click', () => {
                this.workloadFilter = f.id;
                pillGroup.querySelectorAll('.ddss-filter-pill').forEach(p => {
                    p.dataset.active = p.dataset.wlFilter === f.id ? 'true' : 'false';
                });
                this.applyActiveFilters();
            });
            pillGroup.append(btn);
        });
        const visibleBadge = this.node('span', `Hiển thị ${lecs.length} / ${lecs.length} giảng viên`, 'text-xs font-bold text-slate-500');
        visibleBadge.id = 'ddssWorkloadVisibleCount';
        toolbar.append(pillGroup, visibleBadge);
        container.append(toolbar);

        // Styled Data Table with Status Badges & Load Bars
        const wrap = this.node('div', undefined, 'ddss-table-wrapper');
        wrap.tabIndex = 0;
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', 'Tải hiện hành và định mức đã đối chiếu');
        const t = this.node('table');
        t.append(this.node('caption', 'Tải hiện hành và định mức đã đối chiếu'));
        const head = this.node('thead');
        const htr = this.node('tr');
        ['Giảng viên', 'Khóa luận', 'Thực tập', 'Hội đồng', 'Tải trọng số', 'Trạng thái định mức'].forEach(h => {
            const th = this.node('th', h);
            th.scope = 'col';
            htr.append(th);
        });
        head.append(htr);
        t.append(head);

        const tbody = this.node('tbody');
        lecs.forEach(l => {
            const tr = this.node('tr');
            const supCount = (l.thesis || 0) + (l.internship || 0);
            tr.dataset.lecturerRow = String(l.lecturer_id);
            tr.dataset.activeSup = supCount > 0 ? '1' : '0';
            tr.dataset.overloaded = l.overloaded === true ? '1' : '0';

            const nameTd = this.node('td', this.lecturerDisplay(l.lecturer_id), 'font-bold text-slate-900 whitespace-nowrap');
            const thesisTd = this.node('td', `${this.value(l.thesis)} / ${this.value(l.quotas?.thesis)}`, 'tabular-nums text-slate-700');
            const internTd = this.node('td', `${this.value(l.internship)} / ${this.value(l.quotas?.internship)}`, 'tabular-nums text-slate-700');
            const councilTd = this.node('td', `${this.value(l.council)} / ${this.value(l.quotas?.council)}`, 'tabular-nums text-slate-700');

            const loadTd = this.node('td', undefined, 'min-w-[130px]');
            const loadWrap = this.node('div', undefined, 'space-y-1');
            loadWrap.append(this.node('span', this.value(l.weighted_load, 3), 'font-black text-slate-900 tabular-nums text-xs block'));
            if (typeof l.weighted_load === 'number') {
                const track = this.node('div', undefined, 'ddss-bar-track');
                const fill = this.node('div', undefined, `ddss-bar-fill ${l.overloaded ? 'bg-rose-500' : 'bg-indigo-600'}`);
                fill.style.width = `${Math.min(100, Math.max(0, l.weighted_load * 100)).toFixed(1)}%`;
                track.append(fill);
                loadWrap.append(track);
            }
            loadTd.append(loadWrap);

            const statusTd = this.node('td', undefined, 'whitespace-nowrap');
            if (l.overloaded === true) {
                statusTd.append(this.badge('Vượt định mức', 'danger'));
            } else if (l.underutilized === true) {
                statusTd.append(this.badge('Dưới mức cấu hình', 'info'));
            } else if (l.overloaded === false) {
                statusTd.append(this.badge('Trong định mức', 'ok'));
            } else {
                statusTd.append(this.badge('Chưa xác minh', 'neutral'));
            }

            tr.append(nameTd, thesisTd, internTd, councilTd, loadTd, statusTd);
            tbody.append(tr);
        });
        t.append(tbody);
        wrap.append(t);
        if (!lecs.length) wrap.append(this.note('Không có dữ liệu giảng viên trong phạm vi.', 'p-4'));
        container.append(wrap);

        // Collapsible Per-Lecturer Quota Cards
        const cardAcc = this.node('details', undefined, 'border border-slate-200 rounded-2xl bg-slate-50/70 p-4');
        cardAcc.append(this.node('summary', `Xem chi tiết thẻ chỉ tiêu từng giảng viên (${lecs.length} giảng viên)`, 'cursor-pointer text-xs font-bold text-slate-700 hover:text-primary'));
        const cardGrid = this.node('div', undefined, 'grid grid-cols-1 md:grid-cols-2 gap-4 mt-4');
        const trackLabels = { thesis: 'Khóa luận', internship: 'Thực tập', council: 'Hội đồng' };

        for (const l of lecs) {
            const card = this.node('article', undefined, 'ddss-card space-y-2.5');
            const supCount = (l.thesis || 0) + (l.internship || 0);
            card.dataset.lecturer = l.lecturer_id;
            card.dataset.activeSup = supCount > 0 ? '1' : '0';
            card.dataset.overloaded = l.overloaded === true ? '1' : '0';
            card.append(this.node('h4', this.lecturerDisplay(l.lecturer_id), 'text-sm font-black text-slate-900'));
            for (const track of ['thesis', 'internship', 'council']) {
                const line = this.node('div', undefined, 'space-y-1');
                line.append(this.node('p', `${trackLabels[track]}: ${this.value(l[track])} / quota ${this.value(l.quotas?.[track])} (${this.percent(l.ratios?.[track])}) · còn trống ${this.value(l.capacity_delta?.[track])}`, 'text-xs text-slate-600 font-medium'));
                const ratio = l.ratios?.[track];
                const tone = typeof ratio === 'number' && ratio > 1 ? 'danger' : (typeof ratio === 'number' && ratio >= 0.8 ? 'warn' : '');
                line.append(this.progress(ratio, `${this.lecturerDisplay(l.lecturer_id)} — ${this.trackLabel(track)}: ${this.percent(ratio)} định mức`, 1, tone));
                card.append(line);
            }
            card.append(this.note(`Trạng thái đối chiếu: ${this.translateCode(l.comparison_status)} · Thanh hiển thị chặn tại 100%; tỷ lệ số vẫn giữ nguyên.`));
            cardGrid.append(card);
        }
        cardAcc.append(cardGrid);
        container.append(cardAcc);
        this.applyActiveFilters();
    },

    renderCouncil(r, targetId = 'councilCandidatesList', sourceMode = 'live') {
        const d = r.data;
        const out = document.getElementById(targetId);
        out.replaceChildren();
        const hasProposal = (d.recommendations || []).length > 0;
        const label = d.feasible === true
            ? (hasProposal ? 'Có đề xuất khả thi' : 'Không có phân công được đề xuất')
            : d.feasible === false
                ? 'Bất khả thi đã được chứng minh'
                : 'Chưa xác định do giới hạn tìm kiếm';

        const headerRow = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-2');
        const heading = this.node('h4', label, 'text-base font-extrabold text-slate-900 font-headline');
        heading.dataset.councilState = d.feasible === true ? (hasProposal ? 'feasible' : 'empty') : d.feasible === false ? 'infeasible' : 'undetermined';
        const stateVariant = d.feasible === true && hasProposal ? 'ok' : (d.feasible === false ? 'danger' : 'warn');
        headerRow.append(heading, this.badge(d.coi_status ? this.translateCode(d.coi_status) : 'Trạng thái xung đột lợi ích', d.coi_status === 'CONFLICT' ? 'danger' : (d.coi_status === 'NOT_VERIFIABLE' ? 'warn' : stateVariant)));
        out.append(headerRow, this.note(`Kiểm tra xung đột lợi ích: ${this.translateCode(d.coi_status)} · chỉ đối chiếu các ràng buộc đã cấu hình, không chứng nhận tuyệt đối không xung đột.`));

        if (d.coi_status === 'NOT_VERIFIABLE') out.append(this.note('Chưa có dữ liệu quan hệ để xác minh; không kết luận không xung đột lợi ích.', 'ddss-note-warn'));
        if (d.coi_status === 'CONFLICT') out.append(this.note('Có xung đột đã xác nhận; không trình bày như phân công thành công.', 'ddss-note-danger'));

        out.append(this.table(
            ['Hồ sơ', 'Phân vai đề xuất'],
            (d.recommendations || []).map(v => [
                `#${v.registration_id}`,
                Object.entries(v.assignments).map(([role, id]) => `${this.roleLabel(role)}: ${this.lecturerDisplay(id)}`).join(' · ')
            ]),
            'Phương án đề xuất đầy đủ'
        ));
        if (!d.recommendations?.length) out.append(this.note('Không có phân công đề xuất được trả về; không phải phân công thành công.', 'ddss-note-warn'));
        if (d.violations?.length) {
            out.append(this.table(
                ['Ràng buộc', 'Vai trò', 'Yêu cầu vị trí', 'Sức chứa'],
                d.violations.map(v => [this.translateCode(v.code), v.role ? this.roleLabel(v.role) : 'Chung', v.requested_slots, v.available_slots]),
                'Bằng chứng bất khả thi/giới hạn'
            ));
        }
        if (d.feasible === false && d.partial_diagnostics) {
            const diag = d.partial_diagnostics;
            const diagBox = this.node('div', undefined, 'p-4 rounded-2xl bg-amber-50/80 border border-amber-200 space-y-2 text-xs');
            diagBox.append(this.node('strong', 'Chẩn đoán Khả thi Từng phần (Không tự ghép bán phần)', 'text-amber-900 font-black block'));
            diagBox.append(this.note(`Hồ sơ đạt điều kiện đơn lẻ: ${(diag.individually_feasible_ids || []).length ? diag.individually_feasible_ids.map(id => `#${id}`).join(', ') : 'Không có'}`));
            if ((diag.blocked_registrations || []).length) {
                diagBox.append(this.note(`Hồ sơ bị nghẽn trực tiếp: ${diag.blocked_registrations.map(b => `#${b.registration_id} (${(b.codes || []).map(c => this.translateCode(c)).join(', ')})`).join('; ')}`));
            }
            if ((diag.bottleneck_roles || []).length) {
                diagBox.append(this.note(`Vai trò thiếu sức chứa: ${diag.bottleneck_roles.map(b => `${this.roleLabel(b.role)} (thiếu ${b.deficit})`).join(', ')}`));
            }
            out.append(diagBox);
        }

        const balance = d.balance_evaluation;
        if (balance) {
            if (balance.expertise_similarity && balance.expertise_similarity !== 'NOT_CONFIGURED') {
                out.append(this.badge(`Chuyên môn: ${this.translateCode(balance.expertise_similarity)}`, 'info'));
            }
            if (balance.scheduling && balance.scheduling !== 'NOT_CONFIGURED') {
                out.append(this.badge(`Lịch hội đồng: ${this.translateCode(balance.scheduling)}`, 'info'));
            }
            out.append(this.note(balance.enabled
                ? (sourceMode === 'research' ? 'Phương pháp đã chạy trên bộ dữ liệu mô phỏng chuẩn; không bật tối ưu cho dữ liệu vận hành.' : 'Cân bằng được bật bởi cấu hình quy định phía máy chủ.')
                : 'Cân bằng chưa được bật; không gọi phương án ban đầu là phương án đã tối ưu.'));
            const metricGrid = this.node('div', undefined, 'grid grid-cols-2 sm:grid-cols-4 gap-3');
            metricGrid.append(
                this.metric('Độ lệch tải trước cân bằng', balance.baseline?.sum_squared_load, 'council-baseline-j'),
                this.metric('Độ lệch tải sau cân bằng', balance.proposed?.sum_squared_load, 'council-proposed-j'),
                this.metric('Phương sai trước', balance.baseline?.population_variance, 'council-baseline-variance', 3),
                this.metric('Phương sai sau', balance.proposed?.population_variance, 'council-proposed-variance', 3)
            );
            out.append(
                metricGrid,
                this.table(
                    ['Phân bố số lượt hội đồng', 'Phương án gốc ban đầu', 'Phương án trả về'],
                    [
                        ['Số giảng viên', balance.baseline?.count, balance.proposed?.count],
                        ['Tổng số lượt', balance.baseline?.total, balance.proposed?.total],
                        ['Trung bình', this.value(balance.baseline?.mean, 3), this.value(balance.proposed?.mean, 3)],
                        ['Nhỏ nhất', balance.baseline?.minimum, balance.proposed?.minimum],
                        ['Lớn nhất', balance.baseline?.maximum, balance.proposed?.maximum],
                        ['Phương sai', this.value(balance.baseline?.population_variance, 3), this.value(balance.proposed?.population_variance, 3)]
                    ],
                    'Phân bố tải hội đồng thống kê'
                ),
                this.note(`Hàm mục tiêu: ${this.translateCode(balance.objective)}; bước cải thiện: ${this.value(balance.moves)}; lượt đánh giá: ${this.value(balance.evaluated_moves)}; hoàn tất tìm kiếm cục bộ: ${this.value(balance.local_search_complete)}.`)
            );
        }
        out.append(
            this.note(`Trạng thái tìm kiếm khả thi: ${this.value(d.search_complete)} · số trạng thái đã duyệt: ${this.value(d.searched_nodes)}. Cân bằng cục bộ có giới hạn ngân sách, không bảo đảm tối ưu toàn cục.`),
            this.note(`Ràng buộc bắt buộc: ${(d.hard_constraints || []).map(c => this.translateCode(c)).join(' · ')}`),
            this.raw(d)
        );
    },

    renderSkills(r) {
        const d = r.data;
        this.skillAlignments = d.alignments || [];

        // 1. Visual Top Missing Skills Chart Card
        const chartBox = document.getElementById('skillGapTopChart');
        if (chartBox) {
            chartBox.replaceChildren();
            const header = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-3');
            header.append(
                this.node('h3', 'Thống kê Kỹ năng Còn Thiếu Theo Tự Khai (Phổ biến nhất)', 'text-base font-extrabold text-slate-900 font-headline'),
                this.badge('Sinh viên tự khai · Không thay thế đánh giá năng lực', 'warn')
            );
            chartBox.append(
                header,
                this.note('Thiếu tự khai không chứng minh người học thiếu năng lực thực tế; dữ liệu phản ánh phần chưa khai báo so với từ khóa yêu cầu đề tài.')
            );

            const missingEntries = Object.entries(d.aggregate_missing_self_declarations || {}).sort((a, b) => Number(b[1]) - Number(a[1]));
            if (missingEntries.length) {
                const maxVal = Math.max(1, ...missingEntries.map(([, cnt]) => Number(cnt) || 0));
                const barsGrid = this.node('div', undefined, 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2');
                missingEntries.slice(0, 8).forEach(([skill, cnt]) => {
                    const count = Number(cnt) || 0;
                    const pctTotal = this.skillAlignments.length ? ((count / this.skillAlignments.length) * 100).toFixed(1) : '0.0';
                    const card = this.node('div', undefined, 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2');
                    const row = this.node('div', undefined, 'flex items-center justify-between gap-2');
                    row.append(
                        this.node('span', skill, 'text-xs font-black uppercase tracking-wider text-slate-900'),
                        this.node('span', `${count} HS (${pctTotal}%)`, 'text-xs font-bold text-indigo-700 tabular-nums')
                    );
                    const track = this.node('div', undefined, 'ddss-bar-track');
                    const fill = this.node('div', undefined, 'ddss-bar-fill bg-amber-500');
                    fill.style.width = `${Math.max(4, (count / maxVal) * 100).toFixed(1)}%`;
                    track.append(fill);
                    card.append(row, track);
                    barsGrid.append(card);
                });
                chartBox.append(barsGrid);
            } else {
                chartBox.append(this.note('Không ghi nhận kỹ năng còn thiếu theo từ điển chuẩn hóa trong phạm vi này.', 'ddss-note-ok'));
            }
        }

        // 2. Render Right Sidebar: Taxonomy Groups & Summary Table cleanly (no 173-ID overflow!)
        const groups = document.getElementById('topicClustersContainer');
        const methodText = this.translateCode(d.grouping_method, 'Chưa có căn cứ nhóm từ khóa');
        groups.replaceChildren(
            this.note(`So khớp ngữ nghĩa kỹ năng: ${this.translateCode(d.semantic_similarity)} · nhóm theo bộ từ khóa yêu cầu trùng khớp chính xác.`, 'ddss-note-info'),
            this.note(methodText)
        );

        const groupCards = this.node('div', undefined, 'space-y-3');
        (d.taxonomy_groups || []).forEach((g, idx) => {
            const card = this.node('div', undefined, 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2');
            const top = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-2');
            const chips = this.node('div', undefined, 'flex flex-wrap items-center gap-1.5');
            (g.skills || []).forEach(sk => chips.append(this.badge(sk, 'info')));
            top.append(chips, this.badge(`${(g.topic_ids || []).length} đề tài`, 'neutral'));
            card.append(top);

            const idsDetail = this.node('details', undefined, 'text-[11px] text-slate-600');
            idsDetail.append(
                this.node('summary', `Xem danh sách ${(g.topic_ids || []).length} mã đề tài nhóm #${idx + 1}`, 'cursor-pointer font-bold text-slate-500 hover:text-slate-900'),
                this.node('p', (g.topic_ids || []).join(', '), 'mt-1.5 leading-relaxed break-words text-slate-600')
            );
            card.append(idsDetail);
            groupCards.append(card);
        });
        groups.append(
            groupCards,
            this.table(
                ['Kỹ năng', 'Hồ sơ chưa tự khai'],
                Object.entries(d.aggregate_missing_self_declarations || {}),
                'Khoảng trống tự khai — đơn vị hồ sơ đăng ký'
            )
        );

        // 3. Render Filterable & Paginated Alignments List
        this.renderSkillAlignments();
    },

    renderSkillAlignments() {
        const out = document.getElementById('skillGapListContainer');
        if (!out) return;
        out.replaceChildren();

        const term = (document.getElementById('ddssSearchFilter')?.value || '').trim().toLowerCase();
        const filtered = this.skillAlignments.filter(item => {
            const missingCount = (item.missing_self_declarations || []).length;
            const matchPill = this.skillFilter === 'all'
                || (this.skillFilter === 'missing' && missingCount > 0)
                || (this.skillFilter === 'full' && missingCount === 0);
            if (!matchPill) return false;
            if (!term) return true;
            const hay = `${item.registration_id} ${(item.matched || []).join(' ')} ${(item.missing_self_declarations || []).join(' ')}`.toLowerCase();
            return hay.includes(term);
        });

        // Filter bar
        const toolbar = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-3');
        const pills = this.node('div', undefined, 'flex flex-wrap items-center gap-2');
        const missingTotal = this.skillAlignments.filter(x => (x.missing_self_declarations || []).length > 0).length;
        const fullTotal = this.skillAlignments.length - missingTotal;
        [
            { id: 'all', label: `Tất cả (${this.skillAlignments.length})` },
            { id: 'missing', label: `Còn thiếu tự khai (${missingTotal})` },
            { id: 'full', label: `Khớp đủ nhãn (${fullTotal})` }
        ].forEach(p => {
            const btn = this.node('button', p.label, 'ddss-filter-pill');
            btn.type = 'button';
            btn.dataset.active = this.skillFilter === p.id ? 'true' : 'false';
            btn.addEventListener('click', () => {
                this.skillFilter = p.id;
                this.skillVisibleLimit = 20;
                this.renderSkillAlignments();
            });
            pills.append(btn);
        });
        const shown = filtered.slice(0, this.skillVisibleLimit);
        toolbar.append(pills, this.node('span', `Đang hiển thị ${shown.length} / ${filtered.length} hồ sơ`, 'text-xs font-bold text-slate-500'));
        out.append(toolbar);

        if (!shown.length) {
            out.append(this.note('Không có hồ sơ đối sánh khớp bộ lọc hiện tại.', 'ddss-note-warn'));
            return;
        }

        const grid = this.node('div', undefined, 'grid grid-cols-1 md:grid-cols-2 gap-4');
        for (const item of shown) {
            const card = this.node('article', undefined, 'ddss-card space-y-3');
            card.dataset.skillRegistration = item.registration_id;

            const top = this.node('div', undefined, 'flex items-center justify-between gap-2');
            top.append(this.node('h4', `Hồ sơ #${item.registration_id}`, 'text-sm font-black text-slate-900'), this.badge(this.translateCode(item.source || 'SELF_DECLARED'), 'neutral'));
            card.append(top);

            const covDisplay = typeof item.topic_coverage === 'number' ? this.percent(item.topic_coverage) : null;
            card.append(this.metric('Độ phủ yêu cầu theo tự khai', covDisplay, `coverage-${item.registration_id}`));
            card.append(this.progress(item.topic_coverage, `Độ phủ hồ sơ ${item.registration_id}`, 1, item.topic_coverage === 1 ? 'ok' : ''));

            const matchedWrap = this.node('div', undefined, 'flex flex-wrap items-center gap-1.5');
            matchedWrap.append(this.node('span', 'Trùng khớp:', 'text-[11px] font-bold text-slate-500 mr-1'));
            if (item.matched?.length) {
                item.matched.forEach(s => matchedWrap.append(this.badge(s, 'ok')));
            } else {
                matchedWrap.append(this.node('span', 'Không có', 'text-[11px] text-slate-400'));
            }
            card.append(matchedWrap);

            const missingWrap = this.node('div', undefined, 'flex flex-wrap items-center gap-1.5');
            missingWrap.append(this.node('span', 'Chưa tự khai:', 'text-[11px] font-bold text-slate-500 mr-1'));
            if (item.missing_self_declarations?.length) {
                item.missing_self_declarations.forEach(s => missingWrap.append(this.badge(s, 'warn')));
            } else {
                missingWrap.append(this.node('span', 'Không thiếu theo từ điển chuẩn hóa', 'text-[11px] text-emerald-600 font-bold'));
            }
            card.append(missingWrap);

            if (Array.isArray(item.advisory_semantic_matches) && item.advisory_semantic_matches.length) {
                const semWrap = this.node('div', undefined, 'flex flex-wrap items-center gap-1.5');
                semWrap.append(this.node('span', 'Gợi ý kỹ năng gần nghĩa (mô hình nội bộ tham khảo):', 'text-[11px] font-bold text-indigo-700 mr-1'));
                item.advisory_semantic_matches.forEach(m => {
                    const text = `${m.declared} ≈ ${m.required} (${Number(m.cosine).toFixed(2)})`;
                    semWrap.append(this.badge(text, m.above_threshold ? 'info' : 'neutral'));
                });
                card.append(semWrap);
            }

            const details = this.node('details', undefined, 'pt-2 border-t border-slate-100 text-[11px] text-slate-500');
            details.append(
                this.node('summary', 'Căn cứ & nhãn chưa ánh xạ', 'cursor-pointer font-bold hover:text-slate-800'),
                this.node('div', `Nguồn: ${this.translateCode(item.source)} · ${this.translateCode(item.evidence_status)} · Kiểm định năng lực chính thức: ${this.translateCode(item.verified_skill_evidence)} · Độ phủ yêu cầu doanh nghiệp: ${this.percent(item.partner_requirement_coverage)} · Tham chiếu: ${this.formatSourceRef(item.requirement_ref)}`, 'mt-1.5 leading-relaxed')
            );
            card.append(details);
            grid.append(card);
        }
        out.append(grid);

        if (filtered.length > shown.length) {
            const moreBtn = this.node('button', `Xem thêm 20 hồ sơ (còn ${filtered.length - shown.length})`, 'px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer border-none outline-none');
            moreBtn.type = 'button';
            moreBtn.addEventListener('click', () => {
                this.skillVisibleLimit += 20;
                this.renderSkillAlignments();
            });
            out.append(moreBtn);
        }
    },

    dataBlock(data) {
        const box = this.node('div', undefined, 'space-y-3');
        const labels = {
            recorded_core_eligible: 'Cờ điều kiện được ghi trong Core',
            gpa_condition_met: 'Đạt riêng điều kiện GPA giả định',
            missing_gpa: 'Thiếu GPA có căn cứ',
            cohort: 'Số hồ sơ',
            affected_registrations: 'Hồ sơ cần xét lại',
            unassigned: 'Yêu cầu chưa có đề xuất',
            overloaded_lecturers: 'Số giảng viên vượt quota',
            member_slots: 'Chênh số vị trí',
            gpa_condition_met_minus_core_flag: 'Chênh hai tiêu chí khác nhau — không phải duyệt điều kiện'
        };
        if (!data || typeof data !== 'object') {
            box.append(this.note(this.value(data)));
            return box;
        }
        for (const [key, value] of Object.entries(data)) {
            if (value === null || typeof value !== 'object') {
                const displayVal = typeof value === 'string' ? this.translateCode(value) : value;
                box.append(this.metric(labels[key] || key, displayVal, key));
            }
        }
        if (data.lecturers) {
            box.append(this.table(
                ['Giảng viên', 'Tải trọng số', 'Vượt định mức'],
                data.lecturers.map(v => [this.lecturerDisplay(v.lecturer_id), this.value(v.weighted_load, 3), v.overloaded]),
                'Tải giả định'
            ));
        }
        if (data.recommendations) {
            box.append(this.table(
                ['Hồ sơ', 'Phân vai'],
                data.recommendations.map(v => [`#${v.registration_id}`, Object.entries(v.assignments || {}).map(([role, id]) => `${this.roleLabel(role)}: ${this.lecturerDisplay(id)}`).join(' · ')]),
                'Phân vai giả định'
            ));
        }
        box.append(this.raw(data));
        return box;
    },

    renderSimulation(r) {
        const d = r.data;
        const out = document.getElementById('simulationResultContainer');
        out.replaceChildren();

        out.append(this.note('KẾT QUẢ MÔ PHỎNG GIẢ ĐỊNH · CHỈ MANG TÍNH THAM KHẢO · KHÔNG THAY ĐỔI DỮ LIỆU CHÍNH THỨC', 'ddss-note-advisory'));
        const metaRow = this.node('div', undefined, 'flex flex-wrap items-center gap-2');
        metaRow.append(
            this.badge(`Mã bản chụp: ${String(r.snapshot.id).slice(0, 12)}…`, 'neutral'),
            this.badge(`Thuật toán: ${this.value(d.algorithm_version)}`, 'info'),
            this.badge(`Quy định: ${this.translateCode(d.policy_version)}`, 'info'),
            this.badge(d.feasible === false ? 'Không khả thi' : 'Khả thi theo mô hình', d.feasible === false ? 'danger' : 'ok')
        );
        out.append(metaRow, this.note(`Tham số giả định: ${this.formatSimulationParams(d.scenario_type, d.parameters)}`));

        const cols = this.node('div', undefined, 'ddss-comparison');
        for (const [key, title] of [['baseline', 'Hiện trạng hiện tại'], ['simulated', 'Giả định sau tính toán'], ['delta', 'Mức chênh lệch dự kiến']]) {
            const col = this.node('section', undefined, 'ddss-card space-y-3');
            col.dataset.simulationPart = key;
            col.append(this.node('h4', title, 'text-sm font-extrabold text-slate-900 font-headline'), this.dataBlock(d[key]));
            cols.append(col);
        }
        out.append(
            cols,
            this.metric('Chênh tương đối theo cơ sở so sánh', d.relative_delta, 'relative-delta', 4),
            this.note(`Cơ sở đối chiếu: ${this.translateCode(d.relative_delta_basis)}; giá trị chưa có căn cứ hoặc mẫu số bằng 0 không được quy đổi thành 0.`)
        );
        out.append(
            this.table(
                ['Ràng buộc mô phỏng', 'Giảng viên / hồ sơ'],
                (d.constraint_violations || []).map(v => [
                    this.translateCode(v.code),
                    v.lecturer_id ? this.lecturerDisplay(v.lecturer_id) : (v.registration_id ? `Hồ sơ #${v.registration_id}` : 'Chung')
                ]),
                'Chi tiết ràng buộc mô phỏng'
            ),
            this.note(d.explanation || 'Không có giải trình bổ sung'),
            this.note(`Lưu ý quy phạm: ${(d.warnings || []).map(w => this.translateCode(w)).join(' · ') || 'Không có cảnh báo bổ sung'}`),
            this.raw(d)
        );
    },

    renderSimulationHistory() {
        const container = document.getElementById('simulationHistoryContainer');
        if (!container) return;
        container.replaceChildren();
        if (!this.simulationHistory.length) {
            container.append(this.node('p', 'Chưa có kịch bản nào được chạy trong phiên.', 'text-xs text-slate-400'));
            return;
        }
        this.simulationHistory.forEach((entry, idx) => {
            const card = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs');
            const left = this.node('div', undefined, 'space-y-0.5');
            left.append(
                this.node('strong', `#${this.simulationHistory.length - idx} · ${entry.scenarioLabel}`, 'text-slate-900 font-black block'),
                this.node('span', `${entry.timestamp} · ${this.formatSimulationParams(entry.scenarioType, entry.parameters)}`, 'text-slate-500 font-medium text-[11px]')
            );
            const btn = this.node('button', 'Xem lại kết quả', 'ddss-filter-pill');
            btn.type = 'button';
            btn.addEventListener('click', () => this.renderSimulation(entry.response));
            card.append(left, btn);
            container.append(card);
        });
    },

    renderExport(r) {
        const out = document.getElementById('trustAuditContainer');
        out.replaceChildren();

        const disclosure = this.note('Báo cáo JSON tổng hợp chỉ chứa số liệu phạm vi được phân quyền; KHÔNG phải chứng nhận kiểm định và KHÔNG thực hiện ký số/neo blockchain tại thao tác này.', 'ddss-note-info');
        const infoCard = this.node('div', undefined, 'p-6 rounded-[2rem] bg-slate-50 border border-slate-200/80 space-y-4');
        const snapRow = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-3');
        const snapText = this.node('div', undefined, 'space-y-1 min-w-0');
        snapText.append(
            this.node('span', 'Mã bản chụp dữ liệu (SHA-256)', 'text-[10px] font-black uppercase tracking-widest text-slate-500 block'),
            this.node('code', r.snapshot.id, 'text-xs font-mono text-slate-800 break-all block')
        );
        const copyBtn = this.node('button', 'Sao chép mã bản chụp', 'ddss-filter-pill shrink-0');
        copyBtn.type = 'button';
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(r.snapshot.id);
                copyBtn.textContent = 'Đã sao chép';
                setTimeout(() => { copyBtn.textContent = 'Sao chép mã bản chụp'; }, 1500);
            } catch {
                copyBtn.textContent = 'Không thể sao chép tự động';
            }
        });
        snapRow.append(snapText, copyBtn);

        const badges = this.node('div', undefined, 'flex flex-wrap items-center gap-2');
        badges.append(
            this.badge(`Xác thực tin cậy: ${this.translateCode(r.report?.trust_verification)}`, 'neutral'),
            this.badge(`Chuỗi khối: ${this.translateCode(r.report?.blockchain)}`, 'neutral'),
            this.badge(`Chứng nhận kiểm định: ${this.translateCode(r.report?.certification)}`, 'neutral')
        );
        infoCard.append(snapRow, badges);

        const actions = this.node('div', undefined, 'flex flex-wrap items-center gap-3');

        const a = this.node('a', 'Tải báo cáo JSON không chứng nhận', 'ddss-action');
        a.id = 'ddssDownload';
        a.href = `${BASE_URL}/api/dean/ddss_export.php?faculty_id=${this.context.faculty_id}&round_id=${this.context.round_id}`;

        const pdfLink = this.node('a', 'Mở Bản In / Lưu PDF (A4)', 'px-5 py-3.5 bg-white border border-slate-200 hover:border-primary text-slate-800 rounded-2xl text-xs font-black uppercase tracking-wider no-underline inline-flex items-center gap-2 transition shadow-sm');
        pdfLink.id = 'ddssOpenPrintReport';
        pdfLink.href = `${BASE_URL}/dean/ddss-report.php?faculty_id=${this.context.faculty_id}&round_id=${this.context.round_id}`;
        pdfLink.target = '_blank';
        pdfLink.rel = 'noopener';

        const csvBtn = this.node('button', 'Tải Bảng CSV (Excel UTF-8)', 'px-5 py-3.5 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-800 rounded-2xl text-xs font-black uppercase tracking-wider cursor-pointer transition');
        csvBtn.id = 'ddssDownloadCsv';
        csvBtn.type = 'button';
        csvBtn.addEventListener('click', () => this.downloadExecutiveCsv());

        actions.append(a, pdfLink, csvBtn);
        out.append(disclosure, infoCard, actions, this.raw(r));
    },

    csvCell(v) {
        let s = v === null || v === undefined ? '' : String(v);
        if (/^[=+\-@\t\r]/.test(s)) s = `'${s}`;
        return `"${s.replace(/"/g, '""')}"`;
    },

    async downloadExecutiveCsv() {
        if (!this.context) return;
        const btn = document.getElementById('ddssDownloadCsv');
        if (btn) btn.disabled = true;
        try {
            const [funnelRes, workloadRes] = await Promise.all([
                (this.funnelData && this.lastSnapshot)
                    ? Promise.resolve({ data: this.funnelData, snapshot: this.lastSnapshot, policy_status: this.lastPolicyStatus })
                    : this.request('funnel'),
                this.workload ? Promise.resolve({ data: this.workload }) : this.request('workload')
            ]);
            const f = funnelRes.data || {};
            const w = workloadRes.data || {};
            const snap = funnelRes.snapshot || this.lastSnapshot || {};
            const policyStatus = funnelRes.policy_status || this.lastPolicyStatus || '';
            const sourceOrigin = snap.data_class === 'VERIFIED_SYNTHETIC'
                ? 'Bộ dữ liệu tổng hợp kiểm định (Môi trường QA)'
                : (snap.data_class === 'VERIFIED_INSTITUTIONAL'
                    ? (snap.source_ref || 'Cơ sở dữ liệu vận hành chính thức cấp trường')
                    : 'Chưa xác minh nguồn cấp phát');
            const gateNames = {
                topic_approval: '1. Duyệt đề tài',
                student_topic_matching: '2. Đăng ký & ghép cặp',
                proposal_submission: '3. Đề cương học thuật',
                enterprise_internship: '4. Thực tập doanh nghiệp',
                pre_defense_eligibility: '5. Xét điều kiện bảo vệ',
                defense_completion: '6. Bảo vệ & chốt điểm'
            };
            const rows = [
                ['LƯU Ý PHẠM VI', 'CHỈ MANG TÍNH THAM KHẢO · KHÔNG PHẢI CHỨNG NHẬN KIỂM ĐỊNH · KHÔNG XÁC NHẬN NEO CHUỖI KHỐI'],
                ['PHÂN LOẠI NGUỒN DỮ LIỆU', this.translateCode(snap.data_class || 'UNAVAILABLE')],
                ['NGUỒN CUNG CẤP', sourceOrigin],
                ['TRẠNG THÁI CHÍNH SÁCH', this.translateCode(policyStatus || 'POLICY_REQUIRED')],
                ['MÃ BẢN CHỤP (SHA-256)', snap.id || 'Chưa có dữ liệu'],
                ['THỜI ĐIỂM TỔNG HỢP', snap.as_of || 'Chưa có dữ liệu'],
                ['MÃ KHOA', this.context.faculty_id],
                ['MÃ ĐỢT', this.context.round_id],
                ['SINH VIÊN QUAN SÁT', f.observed_unique_students ?? ''],
                [],
                ['GIAI ĐOẠN TIẾN ĐỘ', 'HOÀN TẤT', 'PHẠM VI HỢP LỆ', 'THIẾU LIÊN KẾT', 'TỶ LỆ QUAN SÁT']
            ];
            Object.entries(f.gates || {}).forEach(([k, g]) => {
                rows.push([gateNames[k] || k, g.completed, g.eligible, g.missing, typeof g.rate === 'number' ? (g.rate * 100).toFixed(1) + '%' : 'Chưa có dữ liệu']);
            });
            rows.push([], ['GIẢNG VIÊN', 'KHÓA LUẬN', 'THỰC TẬP', 'HỘI ĐỒNG', 'TẢI TRỌNG SỐ', 'TÌNH TRẠNG ĐỊNH MỨC']);
            (w.lecturers || []).forEach(l => {
                rows.push([
                    this.lecturerDisplay(l.lecturer_id),
                    l.thesis,
                    l.internship,
                    l.council,
                    typeof l.weighted_load === 'number' ? l.weighted_load.toFixed(3) : 'Chưa có dữ liệu',
                    l.overloaded === null ? 'Chưa xác minh' : (l.overloaded ? 'Vượt định mức' : 'Trong định mức')
                ]);
            });
            const csvBody = '\uFEFF' + rows.map(r => r.map(c => this.csvCell(c)).join(',')).join('\r\n');
            const blob = new Blob([csvBody], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `ddss-executive-summary-f${this.context.faculty_id}-r${this.context.round_id}.csv`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch (e) {
            this.status(`Không thể tạo tệp CSV: ${this.translateCode(e.message)}`);
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    async renderResearch() {
        const out = document.getElementById('ddssResearch');
        if (!out) return;
        const response = await fetch(out.dataset.source, { cache: 'no-store' });
        if (!response.ok) throw new Error('BENCHMARK_NOT_AVAILABLE');
        const data = await response.json();
        if (this.activeTab !== 'research') return;

        this.status('Dữ liệu thực nghiệm mô phỏng đã lưu · tách biệt hoàn toàn với khoa/đợt đang vận hành');
        const badgeEl = document.getElementById('ddssSourceBadge');
        if (badgeEl) {
            badgeEl.textContent = 'Dữ liệu mô phỏng · Thực nghiệm';
            badgeEl.className = 'dss-badge dss-badge-info ml-1';
        }

        const comparisons = data.comparisons || [];
        const feasibleCount = comparisons.filter(c => c.feasibility === 'FEASIBLE').length;
        const maxRed = comparisons.reduce((m, c) => typeof c.objective_reduction === 'number' && c.objective_reduction > m ? c.objective_reduction : m, 0);
        const caseLabels = { small: 'Quy mô nhỏ', medium: 'Quy mô vừa', large: 'Quy mô lớn' };

        const summaryRow = this.node('div', undefined, 'grid grid-cols-1 sm:grid-cols-3 gap-4');
        summaryRow.append(
            this.metric('Số kịch bản đối sánh', comparisons.length),
            this.metric('Kịch bản tìm được phương án', feasibleCount),
            this.metric('Mức giảm độ lệch tải lớn nhất', maxRed)
        );

        out.replaceChildren(
            this.note('DỮ LIỆU ĐỐI SÁNH MÔ PHỎNG ĐÃ LƯU · không phải số liệu đang vận hành của khoa và không suy ra hiệu quả trên thực tế.', 'ddss-note-warn'),
            this.note(`Dữ liệu đối chiếu phiên bản ${data.artifact_version} · mã kiểm chứng ${String(data.source_sha256 || '').slice(0, 12)}…`),
            summaryRow,
            this.table(
                ['Phân hệ', 'Quy mô / Hạt giống', 'Khả thi', 'Độ lệch tải gốc', 'Độ lệch tải cân bằng', 'Mức giảm đã đo'],
                comparisons.map(v => [
                    this.trackLabel(v.track),
                    `${caseLabels[v.case] || v.case} / ${v.seed}`,
                    v.feasibility === 'UNDETERMINED' ? 'Chưa xác định do giới hạn tìm kiếm' : v.feasibility === 'INFEASIBLE' ? 'Bất khả thi trong mẫu dữ liệu' : 'Có đề xuất khả thi',
                    v.baseline_objective,
                    v.balanced_objective,
                    v.objective_reduction
                ]),
                'So sánh thực nghiệm trên bộ dữ liệu mô phỏng chuẩn'
            )
        );

        if (data.previews?.length) {
            const box = this.node('div', undefined, 'p-5 rounded-[2rem] bg-slate-50 border border-slate-200/80 space-y-4');
            const label = this.node('label', 'Xem trước mẫu phân công hội đồng trên dữ liệu mô phỏng', 'text-xs font-black uppercase tracking-wider text-slate-700 block');
            label.htmlFor = 'researchPreviewCase';
            const select = this.node('select', undefined, 'w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold');
            select.id = 'researchPreviewCase';
            data.previews.forEach((v, i) => {
                const o = this.node('option', v.label);
                o.value = String(i);
                select.append(o);
            });
            const facts = this.node('p', undefined, 'text-xs font-semibold text-slate-600');
            facts.id = 'researchPreviewFacts';
            const preview = this.node('div', undefined, 'space-y-4');
            preview.id = 'researchCouncilPreview';
            box.append(label, select, facts, preview);
            out.append(box);
            const show = () => {
                const item = data.previews[Number(select.value)];
                facts.textContent = `MẪU DỮ LIỆU MÔ PHỎNG · mã tập dữ liệu ${String(item.dataset_hash || '').slice(0, 12)}… · giới hạn tìm kiếm ${item.search_limit} bước · không phải đề xuất vận hành thật của khoa`;
                this.renderCouncil(item.dto, 'researchCouncilPreview', 'research');
            };
            select.addEventListener('change', show);
            show();
        }
    },

    input(container, id, label, value = '', min = 0, max = null) {
        const row = this.node('div', undefined, 'flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2');
        const lab = this.node('label', label, 'text-xs font-bold text-slate-700 flex-1');
        lab.htmlFor = id;
        const field = this.node('input');
        field.id = id;
        field.type = 'number';
        field.min = min;
        if (max !== null) field.max = max;
        field.step = max === 4 ? '0.1' : '1';
        field.value = value;
        field.required = true;
        field.className = 'border border-slate-200 rounded-xl p-2.5 text-xs font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500 w-full sm:w-44 bg-white';
        row.append(lab, field);
        container.append(row);
        return field;
    },

    renderSimulationFields() {
        const fields = document.getElementById('simFields');
        fields.replaceChildren();
        const kind = document.getElementById('simScenarioType').value;

        if (kind === 'eligibility') {
            const box = this.node('div', undefined, 'space-y-3');
            const numField = this.input(box, 'simProposedGpa', 'Ngưỡng GPA tối thiểu giả định (0.0 – 4.0)', '2.5', 0, 4);
            const sliderWrap = this.node('div', undefined, 'px-2 space-y-2');
            const slider = this.node('input');
            slider.type = 'range';
            slider.min = '0';
            slider.max = '4';
            slider.step = '0.1';
            slider.value = '2.5';
            slider.className = 'w-full accent-indigo-600 cursor-pointer';
            slider.setAttribute('aria-label', 'Thanh trượt chọn GPA giả định');
            slider.addEventListener('input', () => { numField.value = slider.value; });
            numField.addEventListener('input', () => { slider.value = numField.value || '0'; });

            const presets = this.node('div', undefined, 'flex flex-wrap items-center gap-2');
            presets.append(this.node('span', 'Mốc gợi ý:', 'text-[11px] font-bold text-slate-500'));
            ['2.0', '2.5', '3.0', '3.2'].forEach(g => {
                const chip = this.node('button', `GPA ${g}`, 'ddss-filter-pill text-[10px] py-1 px-2.5');
                chip.type = 'button';
                chip.addEventListener('click', () => {
                    numField.value = g;
                    slider.value = g;
                });
                presets.append(chip);
            });
            sliderWrap.append(slider, presets);
            box.append(sliderWrap);
            fields.append(box);
        }

        if (kind === 'council_structure') {
            const row = this.node('div', undefined, 'space-y-2 p-2');
            const label = this.node('label', 'Mã hồ sơ khóa luận trong phạm vi (cách nhau bằng dấu phẩy)', 'text-xs font-bold text-slate-700 block');
            label.htmlFor = 'simRegistrationIds';
            const i = this.node('input');
            i.id = 'simRegistrationIds';
            i.placeholder = 'Ví dụ: 2 hoặc 2, 3, 4';
            i.value = '2';
            i.required = true;
            i.className = 'w-full border border-slate-200 rounded-xl p-2.5 text-xs font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white';
            const chips = this.node('div', undefined, 'flex flex-wrap items-center gap-2');
            chips.append(this.node('span', 'Mẫu nhanh:', 'text-[11px] font-bold text-slate-500'));
            ['2', '2, 3, 4'].forEach(v => {
                const btn = this.node('button', v, 'ddss-filter-pill text-[10px] py-1 px-2.5');
                btn.type = 'button';
                btn.addEventListener('click', () => { i.value = v; });
                chips.append(btn);
            });
            row.append(label, i, chips);
            fields.append(row);
        }

        if (kind === 'redistribution') {
            const lecs = this.workload?.lecturers || [];
            const activeFirst = lecs.find(l => (l.thesis || 0) + (l.internship || 0) > 0) || lecs[0];
            const defaultAbsentId = activeFirst ? activeFirst.lecturer_id : 100;

            const pickerBox = this.node('div', undefined, 'grid grid-cols-1 sm:grid-cols-2 gap-4 p-2');
            const pickCol = this.node('div', undefined, 'space-y-1.5');
            const pickLab = this.node('label', 'Chọn giảng viên tạm vắng / nghỉ công tác', 'text-xs font-bold text-slate-700 block');
            pickLab.htmlFor = 'simFromLecturerPicker';
            const picker = this.node('select', undefined, 'w-full border border-slate-200 rounded-xl p-2.5 text-xs font-bold bg-white');
            picker.id = 'simFromLecturerPicker';
            lecs.forEach(l => {
                const opt = this.node('option', `${this.lecturerDisplay(l.lecturer_id)} — Đang HD: ${(l.thesis || 0) + (l.internship || 0)}`);
                opt.value = String(l.lecturer_id);
                if (l.lecturer_id === defaultAbsentId) opt.selected = true;
                picker.append(opt);
            });
            pickCol.append(pickLab, picker);

            const idCol = this.node('div', undefined, 'space-y-1.5');
            const idLab = this.node('label', 'Mã giảng viên vắng mặt', 'text-xs font-bold text-slate-700 block');
            idLab.htmlFor = 'simFromLecturer';
            const idField = this.node('input');
            idField.id = 'simFromLecturer';
            idField.type = 'number';
            idField.min = '1';
            idField.required = true;
            idField.value = String(defaultAbsentId);
            idField.className = 'w-full border border-slate-200 rounded-xl p-2.5 text-xs font-bold tabular-nums bg-white';
            idCol.append(idLab, idField);
            pickerBox.append(pickCol, idCol);
            fields.append(pickerBox);

            const searchRow = this.node('div', undefined, 'flex items-center justify-between gap-3 px-2 pt-2 border-t border-slate-100');
            const searchIn = this.node('input');
            searchIn.type = 'search';
            searchIn.placeholder = 'Lọc giảng viên bên dưới theo tên hoặc mã…';
            searchIn.className = 'border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium w-full sm:w-72 bg-slate-50';
            searchRow.append(this.node('span', 'Sức chứa nhận sinh viên thay thế (mặc định giữ quota hiện hành, GV vắng = 0):', 'text-xs font-bold text-slate-600'), searchIn);
            fields.append(searchRow);

            const grid = this.node('div', undefined, 'ddss-sim-quota-grid mt-2');
            for (const l of lecs) {
                const baseCap = typeof l.quotas?.thesis === 'number' ? l.quotas.thesis : 10;
                const card = this.node('div', undefined, 'p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2');
                card.dataset.simLecCard = String(l.lecturer_id);
                card.append(this.node('span', this.lecturerDisplay(l.lecturer_id), 'text-xs font-black text-slate-900 block'));
                const capVal = l.lecturer_id === defaultAbsentId ? 0 : baseCap;
                const capField = this.input(card, `capacity-${l.lecturer_id}`, 'Sức chứa giả định', String(capVal), 0);
                capField.dataset.defaultCap = String(baseCap);
                grid.append(card);
            }
            fields.append(grid);

            const syncAbsent = (newId) => {
                idField.value = String(newId);
                grid.querySelectorAll('input[id^="capacity-"]').forEach(inp => {
                    const lecId = Number(inp.id.replace('capacity-', ''));
                    if (lecId === Number(newId)) inp.value = '0';
                    else if (inp.value === '0' && inp.dataset.defaultCap) inp.value = inp.dataset.defaultCap;
                });
            };
            picker.addEventListener('change', () => syncAbsent(Number(picker.value)));
            idField.addEventListener('change', () => {
                picker.value = idField.value;
                syncAbsent(Number(idField.value));
            });
            searchIn.addEventListener('input', () => {
                const t = searchIn.value.trim().toLowerCase();
                grid.querySelectorAll('[data-sim-lec-card]').forEach(c => {
                    c.classList.toggle('hidden', Boolean(t && !c.textContent.toLowerCase().includes(t)));
                });
            });
        }

        if (kind === 'quota') {
            const lecs = this.workload?.lecturers || [];
            // Bulk-Apply Helper Bar
            const bulkBox = this.node('div', undefined, 'p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200/70 space-y-3');
            bulkBox.append(this.node('p', 'Áp dụng nhanh định mức đồng loạt cho toàn bộ giảng viên', 'text-xs font-black text-indigo-900'));
            const bulkControls = this.node('div', undefined, 'grid grid-cols-2 sm:grid-cols-4 gap-2.5 items-end');
            const makeBulk = (id, lbl, def) => {
                const wrap = this.node('div', undefined, 'space-y-1');
                const l = this.node('label', lbl, 'text-[10px] font-black uppercase tracking-wider text-indigo-700 block');
                l.htmlFor = id;
                const inp = this.node('input');
                inp.id = id;
                inp.type = 'number';
                inp.min = '0';
                inp.value = def;
                inp.className = 'w-full border border-indigo-200 rounded-xl p-2 text-xs font-bold tabular-nums bg-white';
                wrap.append(l, inp);
                return { wrap, inp };
            };
            const bThesis = makeBulk('bulkQuotaThesis', 'Khóa luận', '10');
            const bIntern = makeBulk('bulkQuotaIntern', 'Thực tập', '10');
            const bCouncil = makeBulk('bulkQuotaCouncil', 'Hội đồng', '12');
            const applyBtn = this.node('button', 'Áp dụng tất cả', 'px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black cursor-pointer border-none outline-none h-[34px]');
            applyBtn.type = 'button';
            bulkControls.append(bThesis.wrap, bIntern.wrap, bCouncil.wrap, applyBtn);
            bulkBox.append(bulkControls);
            fields.append(bulkBox);

            const searchRow = this.node('div', undefined, 'flex flex-wrap items-center justify-between gap-3 pt-1');
            const searchIn = this.node('input');
            searchIn.type = 'search';
            searchIn.placeholder = 'Tìm nhanh giảng viên…';
            searchIn.className = 'border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium w-full sm:w-64 bg-slate-50';
            searchRow.append(this.node('span', `Định mức riêng từng giảng viên (${lecs.length} GV):`, 'text-xs font-bold text-slate-600'), searchIn);
            fields.append(searchRow);

            const grid = this.node('div', undefined, 'ddss-sim-quota-grid');
            for (const l of lecs) {
                const card = this.node('div', undefined, 'p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5');
                card.dataset.simLecCard = String(l.lecturer_id);
                card.append(this.node('span', this.lecturerDisplay(l.lecturer_id), 'text-xs font-black text-slate-900 block pb-1 border-b border-slate-200/60'));
                const trackMap = { thesis: 'Khóa luận', internship: 'Thực tập', council: 'Hội đồng' };
                ['thesis', 'internship', 'council'].forEach(k => {
                    this.input(card, `quota-${l.lecturer_id}-${k}`, trackMap[k], l.quotas?.[k] ?? '');
                });
                grid.append(card);
            }
            fields.append(grid);

            applyBtn.addEventListener('click', () => {
                lecs.forEach(l => {
                    const qT = document.getElementById(`quota-${l.lecturer_id}-thesis`);
                    const qI = document.getElementById(`quota-${l.lecturer_id}-internship`);
                    const qC = document.getElementById(`quota-${l.lecturer_id}-council`);
                    if (qT && bThesis.inp.value !== '') qT.value = bThesis.inp.value;
                    if (qI && bIntern.inp.value !== '') qI.value = bIntern.inp.value;
                    if (qC && bCouncil.inp.value !== '') qC.value = bCouncil.inp.value;
                });
            });
            searchIn.addEventListener('input', () => {
                const t = searchIn.value.trim().toLowerCase();
                grid.querySelectorAll('[data-sim-lec-card]').forEach(c => {
                    c.classList.toggle('hidden', Boolean(t && !c.textContent.toLowerCase().includes(t)));
                });
            });
        }

        if (['quota', 'redistribution'].includes(kind) && !this.workload?.policy_complete) {
            fields.append(this.node('p', 'Cần cấu hình định mức và trọng số có nguồn hợp lệ để đối chiếu với hiện trạng.', 'text-xs text-amber-700 font-bold p-2'));
        }
    },

    ids(value) {
        const parts = value.split(',').map(v => v.trim());
        if (parts.some(v => !/^[1-9][0-9]*$/.test(v))) {
            throw new Error('INVALID_INPUT');
        }
        const ids = parts.map(Number);
        if (ids.length > 50 || ids.some(id => !Number.isSafeInteger(id))) throw new Error('INVALID_INPUT');
        return ids;
    },

    numeric(id) {
        const field = document.getElementById(id);
        if (!field || field.value.trim() === '' || !field.checkValidity() || !Number.isFinite(field.valueAsNumber)) {
            throw new Error('INVALID_INPUT');
        }
        return field.valueAsNumber;
    },

    async loadCouncil() {
        const generation = this.generation;
        const button = document.getElementById('councilRecommend');
        button.disabled = true;
        try {
            const r = await this.request('council', {
                registration_ids: this.ids(document.getElementById('councilRegistrationIds').value)
            });
            if (generation !== this.generation || this.activeTab !== 'workload') return;
            this.provenance(r);
            this.renderCouncil(r);
        } catch (e) {
            if (generation === this.generation && this.activeTab === 'workload') {
                const reason = this.translateCode(e.message);
                document.getElementById('councilCandidatesList').replaceChildren(
                    this.note(`Không thể tạo đề xuất: ${reason}`, 'ddss-note-warn')
                );
                this.status(`Không thể tạo đề xuất hội đồng: ${reason}`);
            }
        } finally {
            button.disabled = false;
        }
    },

    async executeSimulation() {
        const generation = this.generation;
        const sequence = ++this.simulationSequence;
        const button = document.getElementById('btnRunSimulation');
        button.disabled = true;
        try {
            if (!this.context) throw new Error('SCOPE_NOT_CONFIGURED');
            const context = this.context;
            const kind = document.getElementById('simScenarioType').value;
            let parameters;
            if (kind === 'eligibility') parameters = { minimum_gpa: this.numeric('simProposedGpa') };
            if (kind === 'council_structure') parameters = { registration_ids: this.ids(document.getElementById('simRegistrationIds').value) };
            if (kind === 'quota') {
                const quotas = {};
                for (const l of this.workload?.lecturers || []) {
                    quotas[l.lecturer_id] = {};
                    for (const track of ['thesis', 'internship', 'council']) {
                        quotas[l.lecturer_id][track] = this.numeric(`quota-${l.lecturer_id}-${track}`);
                    }
                }
                parameters = { quotas };
            }
            if (kind === 'redistribution') {
                const quotas = {};
                for (const l of this.workload?.lecturers || []) {
                    quotas[l.lecturer_id] = this.numeric(`capacity-${l.lecturer_id}`);
                }
                parameters = { from_lecturer_id: this.numeric('simFromLecturer'), quotas };
            }

            const response = await fetch(`${BASE_URL}/api/dean/ddss_simulate.php`, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.csrfToken
                },
                body: JSON.stringify({
                    faculty_id: context.faculty_id,
                    round_id: context.round_id,
                    scenario_type: kind,
                    parameters
                })
            });
            const r = await response.json();
            if (generation !== this.generation || sequence !== this.simulationSequence || this.activeTab !== 'simulation') return;
            if (!response.ok || !r.success) throw new Error(r.code || 'DDSS_UNAVAILABLE');
            if (r.is_simulation !== true || r.official_data_modified !== false || r.advisory_only !== true) {
                throw new Error('INVALID_SIMULATION_RESPONSE');
            }
            if (r.snapshot?.faculty_id !== context.faculty_id || r.snapshot?.round_id !== context.round_id) {
                throw new Error('SCOPE_RESPONSE_MISMATCH');
            }
            this.provenance(r);
            this.renderSimulation(r);

            const scenarioLabels = {
                eligibility: 'Thay đổi ngưỡng GPA tối thiểu',
                quota: 'Điều chỉnh định mức giảng viên',
                council_structure: 'Thử nghiệm xếp hội đồng',
                redistribution: 'Điều chuyển khi GV vắng mặt'
            };
            this.simulationHistory.unshift({
                id: r.data?.scenario_id || String(Date.now()),
                timestamp: this.formatDateTime(new Date().toISOString()),
                scenarioType: kind,
                scenarioLabel: scenarioLabels[kind] || kind,
                parameters,
                response: r
            });
            if (this.simulationHistory.length > 10) this.simulationHistory.length = 10;
            this.renderSimulationHistory();
        } catch (e) {
            if (generation === this.generation && sequence === this.simulationSequence) {
                const reason = this.translateCode(e.message);
                this.status(`Không thể chạy mô phỏng: ${reason}`);
                document.getElementById('simulationResultContainer').replaceChildren(
                    this.note(`Lỗi chạy mô phỏng: ${reason}`, 'ddss-note-danger')
                );
            }
        } finally {
            if (sequence === this.simulationSequence) button.disabled = false;
        }
    }
};
window.DDSSDashboard = DDSSDashboard;
})();
