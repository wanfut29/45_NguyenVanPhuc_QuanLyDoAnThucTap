#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Builds the Single-Source-of-Truth Canonical Use Case Model for Smart-Thesis
(docs/diagrams/usecase/model/usecase_model.json) strictly adhering to OMG UML 2.5.1,
AGENTS.md business invariants, and verified source/schema/test evidence.
"""

import glob
import json
import pathlib
import re
import unicodedata
from typing import Any, Dict, List, Set

ROOT = pathlib.Path(__file__).resolve().parent.parent


def nfc(s: str) -> str:
    return unicodedata.normalize("NFC", s).strip()


def load_schema_tables() -> Set[str]:
    sql = (ROOT / "database/schema_canon_v3.sql").read_text(encoding="utf-8")
    return set(re.findall(r"CREATE TABLE\s+`?([a-z0-9_]+)`?", sql, re.I))


def parse_fa_specs() -> Dict[str, Dict[str, str]]:
    specs: Dict[str, Dict[str, str]] = {}
    # Prefer immutable pre-redesign FA-85 backup so regeneration is 100% idempotent
    bk_dir = pathlib.Path("/home/wann/.gemini/antigravity/brain/2700a400-07d8-40f2-99ab-5f096a1e22c3/scratch/backup_pre_uc_redesign/functional_analysis/use-cases")
    src_dir = bk_dir if bk_dir.exists() else (ROOT / "docs/report/functional-analysis/use-cases")
    for p in sorted(glob.glob(str(src_dir / "UC-*.md"))):
        txt = pathlib.Path(p).read_text(encoding="utf-8")
        blocks = re.split(r"^###\s+", txt, flags=re.M)[1:]
        for b in blocks:
            first_line = b.splitlines()[0].strip()
            m = re.match(r"^(UC-[A-Z]+-\d+):\s*(.+)$", first_line)
            if not m:
                continue
            uid = m.group(1)
            row_map: Dict[str, str] = {"_raw_name": m.group(2).strip(), "_file": pathlib.Path(p).name}
            for line in b.splitlines():
                rm = re.match(r"^\|\s*([^|]+?)\s*\|\s*(.+?)\s*\|$", line)
                if rm:
                    k, v = rm.group(1).strip(), rm.group(2).strip()
                    if k not in ("Thuộc tính", "---"):
                        row_map[k] = v
            specs[uid] = row_map
    return specs


def parse_traceability(valid_tables: Set[str]) -> Dict[str, Dict[str, Any]]:
    txt = (ROOT / "docs/report/functional-analysis/11-REQUIREMENT-TRACEABILITY.md").read_text(encoding="utf-8")
    by_fn: Dict[str, Dict[str, Any]] = {}
    for line in txt.splitlines():
        m = re.match(r"^\|\s*`?(FR-G\d+-\d+)`?\s*\|([^|]+)\|([^|]+)\|([^|]+)\|([^|]+)\|([^|]+)\|([^|]+)\|([^|]+)\|([^|]+)\|", line)
        if not m:
            continue
        fr_id = m.group(1).strip()
        fn_id = fr_id.replace("FR-", "FN-")
        raw_sources = re.findall(r"`([^`]+)`", m.group(6))
        raw_tables = [t for t in re.findall(r"`([^`]+)`", m.group(7)) if t in valid_tables]
        raw_tests = re.findall(r"`([^`]+)`", m.group(8))
        by_fn[fn_id] = {
            "fn_id": fn_id,
            "fr_id": fr_id,
            "fn_name": nfc(m.group(2)),
            "module": nfc(m.group(5)),
            "sources": raw_sources,
            "tables": sorted(set(raw_tables)),
            "tests": raw_tests if raw_tests else [nfc(m.group(8))],
            "status": nfc(m.group(9)),
        }
    return by_fn


def parse_fn_catalog_subfns() -> Dict[str, List[str]]:
    txt = (ROOT / "docs/report/functional-analysis/03-FUNCTION-CATALOG.md").read_text(encoding="utf-8")
    out: Dict[str, List[str]] = {}
    for line in txt.splitlines():
        m = re.match(r"^\|\s*`(FN-G\d+-\d+)`\s*\|([^|]+)\|([^|]+)\|", line)
        if m:
            fn_id = m.group(1)
            subs = re.findall(r"`(FN-G\d+-\d+\.\d+)`", m.group(3))
            out[fn_id] = subs
    return out


def clean_text(s: str) -> str:
    """Normalize role naming and fix stale notes verified against live src/."""
    s = nfc(s)
    s = s.replace("Thư ký khoa", "Giáo vụ khoa")
    s = s.replace("thư ký khoa", "giáo vụ khoa")
    s = s.replace("src/secretary/dashboard.php", "src/secretary/e-profile.php")
    s = re.sub(r"\(include\s+UC-[A-Z0-9-]+\)", "", s)
    s = re.sub(r"\(`<<include>>`?\s*`?UC-[A-Z0-9-]+`?\)", "", s)
    s = re.sub(r"\s{2,}", " ", s)
    return s.strip()


# ---------------------------------------------------------------------------
# 1. CANONICAL ACTORS (OMG UML 2.5.1 — 0 internal DB/module/service actors)
# ---------------------------------------------------------------------------
ACTORS = [
    {
        "id": "A00",
        "name": "Người dùng đã xác thực",
        "short_name": "Người dùng\nđã xác thực",
        "role_code": "authenticated_user (abstract)",
        "kind": "abstract_human",
        "category": "Tác nhân tổng quát",
        "description": "Tác nhân trừu tượng đại diện chung cho 7 vai trò có tài khoản đăng nhập hợp lệ (A01–A07) đối với các ca sử dụng dùng chung đồng nhất (đăng xuất, hồ sơ cá nhân, bảng điều khiển, thông báo cá nhân).",
        "authority_tier": "SHARED_AUTHENTICATED",
    },
    {
        "id": "A01",
        "name": "Sinh viên",
        "short_name": "Sinh viên",
        "role_code": "student",
        "kind": "primary_human",
        "category": "Tác nhân học vụ",
        "generalizes_to": "A00",
        "description": "Người học thực hiện khóa luận/đồ án tốt nghiệp hoặc thực tập tốt nghiệp; khởi tạo hồ sơ đăng ký, báo cáo tiến độ, sản phẩm học thuật, yêu cầu hỗ trợ, phúc khảo và quản lý kỹ năng tự khai báo.",
        "authority_tier": "SELF_SERVICE_OWN_SCOPE",
    },
    {
        "id": "A02",
        "name": "Giảng viên",
        "short_name": "Giảng viên",
        "role_code": "lecturer",
        "kind": "primary_human",
        "category": "Tác nhân học vụ",
        "generalizes_to": "A00",
        "description": "Cán bộ chuyên môn đề xuất đề tài, xét duyệt nhận sinh viên, hướng dẫn định kỳ, thẩm định đề cương/sản phẩm, phản hồi hỗ trợ SLA và chấm điểm theo phân công (HD, Phản biện, Chủ tịch/Thư ký/Ủy viên hội đồng).",
        "authority_tier": "ACADEMIC_SUPERVISION_EVALUATION",
    },
    {
        "id": "A03",
        "name": "Trưởng khoa",
        "short_name": "Trưởng khoa",
        "role_code": "dean",
        "kind": "primary_human",
        "category": "Tác nhân học vụ",
        "generalizes_to": "A00",
        "description": "Lãnh đạo đơn vị chuyên môn nắm thẩm quyền phê duyệt học vụ cao nhất cấp khoa (SCHOOL_AUTHORITATIVE): định mức, ngoại lệ học vụ, phê duyệt đề tài, điều chuyển GVHD, ca hỗ trợ leo thang, phân công hội đồng, phê duyệt lịch bảo vệ (Token), chốt điểm, giải quyết phúc khảo và điều hành DDSS.",
        "authority_tier": "SCHOOL_AUTHORITATIVE",
    },
    {
        "id": "A04",
        "name": "Giáo vụ khoa",
        "short_name": "Giáo vụ khoa",
        "role_code": "secretary",
        "kind": "primary_human",
        "category": "Tác nhân học vụ",
        "generalizes_to": "A00",
        "description": "Cán bộ hành chính cấp khoa (Role::SECRETARY = 'Giáo vụ khoa', 7 quyền trong PERMISSIONS_MAP): quản lý hồ sơ sinh viên, thẩm định điều kiện bảo vệ, lập hội đồng và lịch dự thảo, biên bản hội đồng, giấy giới thiệu và xuất biểu mẫu. Tách biệt với nhiệm vụ 'Thư ký hội đồng' của Giảng viên.",
        "authority_tier": "FACULTY_ADMIN_SUPPORT",
    },
    {
        "id": "A05",
        "name": "Quản trị viên",
        "short_name": "Quản trị viên",
        "role_code": "admin",
        "kind": "primary_human",
        "category": "Tác nhân quản trị nghiệp vụ",
        "generalizes_to": "A00",
        "description": "Quản trị nghiệp vụ đào tạo toàn hệ thống: quản trị tài khoản/RBAC, đợt đăng ký, đồng bộ ERP, chạy phân bổ tự động Gale–Shapley, thẩm định pháp nhân doanh nghiệp, giấy giới thiệu, lập lịch, mở khóa điểm, xuất báo cáo tổng hợp và kích hoạt phát hành chứng chỉ số.",
        "authority_tier": "INSTITUTIONAL_ADMIN",
    },
    {
        "id": "A06",
        "name": "Quản trị kỹ thuật",
        "short_name": "Quản trị\nkỹ thuật",
        "role_code": "it_admin",
        "kind": "primary_human",
        "category": "Tác nhân quản trị kỹ thuật",
        "generalizes_to": "A00",
        "description": "Quản trị hạ tầng CNTT: cấu hình kỹ thuật, phân quyền hệ thống, đồng bộ ERP, giám sát nhật ký kiểm toán/an ninh, vận hành chỉ mục vector Qdrant/E5, gộp lô Merkle & neo gốc Blockchain EVM Sepolia, sao lưu và khôi phục CSDL qua CLI. Không giữ thẩm quyền phê duyệt học vụ.",
        "authority_tier": "TECHNICAL_OPERATIONS",
    },
    {
        "id": "A07",
        "name": "Doanh nghiệp",
        "short_name": "Doanh nghiệp",
        "role_code": "enterprise",
        "kind": "primary_human",
        "category": "Tác nhân đối tác ngoài",
        "generalizes_to": "A00",
        "description": "Đối tác tuyển dụng và hướng dẫn thực tập B2B: tự đăng ký tài khoản, quản lý hồ sơ đơn vị, đăng vị trí thực tập, xét tuyển hồ sơ, tiếp nhận sinh viên qua mã QR, xác nhận nhật ký tuần và chấm điểm, ký xác nhận phiếu đánh giá thực tập.",
        "authority_tier": "EXTERNAL_B2B_PARTNER",
    },
    {
        "id": "A08",
        "name": "Người tra cứu công khai",
        "short_name": "Người tra cứu\ncông khai",
        "role_code": "public_unauthenticated",
        "kind": "primary_human",
        "category": "Tác nhân công khai",
        "description": "Người dùng chưa xác thực hoặc bên thứ ba kiểm định (nhà tuyển dụng, cơ quan đào tạo): thực hiện đăng nhập/khôi phục mật khẩu khi chưa có phiên; xác minh công khai không PII đối với giấy giới thiệu thực tập, E-Profile và gói bằng chứng Portable Proof V1.",
        "authority_tier": "PUBLIC_READ_ZERO_PII",
    },
    {
        "id": "S01",
        "name": "Hệ thống ERP",
        "short_name": "Hệ thống ERP\n(M2M)",
        "role_code": "external_erp",
        "kind": "external_system",
        "category": "Hệ thống bên ngoài",
        "description": "Hệ thống quản lý đào tạo ngoài trường đồng bộ danh mục sinh viên, ngành đào tạo, GPA và tín chỉ tích lũy thông qua điểm cuối máy-với-máy (M2M) có xác thực X-ERP-API-KEY.",
        "authority_tier": "EXTERNAL_DATA_FEED",
    },
    {
        "id": "S02",
        "name": "Dịch vụ xác thực ngoài",
        "short_name": "Google OAuth &\nreCAPTCHA",
        "role_code": "external_auth_provider",
        "kind": "external_system",
        "category": "Hệ thống bên ngoài",
        "description": "Dịch vụ Google OAuth 2.0 (SSO cho email tên miền trường) và Google reCAPTCHA v3 (chống truy cập tự động hóa).",
        "authority_tier": "EXTERNAL_SUPPORTING",
    },
    {
        "id": "S03",
        "name": "Dịch vụ AI & Vector",
        "short_name": "Dịch vụ AI &\nVector (Qdrant)",
        "role_code": "external_ai_vector",
        "kind": "external_system",
        "category": "Hệ thống bên ngoài",
        "description": "Cụm dịch vụ nhúng văn bản (Google Gemini Embedding / Local E5 FastAPI) và kho vector Qdrant vận hành độc lập ngoài tiến trình PHP Core, bị cô lập lỗi và chỉ nhận văn bản đã khử PII.",
        "authority_tier": "AI_SUGGESTED_SUPPORTING",
    },
    {
        "id": "S04",
        "name": "Dịch vụ dấu thời gian (TSA)",
        "short_name": "Dịch vụ TSA\n(RFC 3161)",
        "role_code": "external_tsa",
        "kind": "external_system",
        "category": "Hệ thống bên ngoài",
        "description": "Tổ chức cấp phát dấu thời gian tin cậy theo chuẩn RFC 3161 tiếp nhận mã băm SHA-256 (messageImprint) và trả về chứng thực .tsr độc lập.",
        "authority_tier": "VERIFICATION_ONLY",
    },
    {
        "id": "S05",
        "name": "Mạng Blockchain (EVM)",
        "short_name": "Mạng Blockchain\n(EVM Sepolia)",
        "role_code": "external_blockchain_evm",
        "kind": "external_system",
        "category": "Hệ thống bên ngoài",
        "description": "Mạng Ethereum Sepolia Testnet (và Ganache cục bộ khi kiểm thử) vận hành hợp đồng thông minh AcademicAnchor.sol lưu trữ bất biến gốc cây Merkle (bytes32) với nguyên tắc Zero-PII.",
        "authority_tier": "VERIFICATION_ONLY",
    },
    {
        "id": "S06",
        "name": "Dịch vụ Email & Lưu trữ ngoài",
        "short_name": "SMTP Mailer &\nGoogle Drive",
        "role_code": "external_comm_storage",
        "kind": "external_system",
        "category": "Hệ thống bên ngoài",
        "description": "Máy chủ chuyển phát thư điện tử SMTP (khôi phục mật khẩu, thông báo/nhắc nhở) và dịch vụ lưu trữ tài liệu đám mây Google Drive (khi cấu hình).",
        "authority_tier": "EXTERNAL_SUPPORTING",
    },
    {
        "id": "S07",
        "name": "Bộ lập lịch hệ thống (Cron)",
        "short_name": "Bộ lập lịch\n(Cron)",
        "role_code": "system_scheduler",
        "kind": "external_system",
        "category": "Tác nhân thời gian",
        "description": "Bộ kích hoạt định kỳ theo lịch hệ điều hành/container (check_deadline, weekly_logbook_reminder, process_mail_queue) tự động hóa các tác vụ nền theo mốc thời gian.",
        "authority_tier": "TIME_TRIGGER",
    },
]

# ---------------------------------------------------------------------------
# 2. 14 VERIFIED BUSINESS DOMAINS (Giai đoạn 5)
# ---------------------------------------------------------------------------
DOMAINS = [
    {"id": "D01", "diagram_id": "UC-M01", "name": "Định danh và Tài khoản", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-ID-01..07", "groups": ["G01", "G13(Opt-in)"]},
    {"id": "D02", "diagram_id": "UC-M02", "name": "Quản lý Học vụ", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-ACA-01..06", "groups": ["G02"]},
    {"id": "D03", "diagram_id": "UC-M03", "name": "Quản lý Đề tài", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-TOP-01..07", "groups": ["G03"]},
    {"id": "D04", "diagram_id": "UC-M04", "name": "Đăng ký và Phân bổ Đề tài", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-REG-01..05", "groups": ["G04"]},
    {"id": "D05", "diagram_id": "UC-M05", "name": "Hợp tác Doanh nghiệp và Thực tập B2B", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-ENT-01..11", "groups": ["G05", "G20(Exit)"]},
    {"id": "D06", "diagram_id": "UC-M06", "name": "Đề cương, Tiến độ và Nộp Sản phẩm", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-SUB-01..07", "groups": ["G06", "G07", "G08"]},
    {"id": "D07", "diagram_id": "UC-M07", "name": "Hỗ trợ Hướng dẫn Sinh viên", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-SUP-01..03", "groups": ["G09"]},
    {"id": "D08", "diagram_id": "UC-M08", "name": "Hội đồng và Lịch Bảo vệ", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-DEF-01..07", "groups": ["G10"]},
    {"id": "D09", "diagram_id": "UC-M09", "name": "Đánh giá, Phúc khảo và Sau Bảo vệ", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-EVA-01..09", "groups": ["G11", "G12"]},
    {"id": "D10", "diagram_id": "UC-M10", "name": "Hồ sơ Học thuật Điện tử (E-Profile)", "tier": "SCHOOL_AUTHORITATIVE", "uc_range": "UC-EPR-01..02", "groups": ["G13"]},
    {"id": "D11", "diagram_id": "UC-M11", "name": "Trí tuệ Nhân tạo – Academic Intelligence", "tier": "AI_SUGGESTED", "uc_range": "UC-AI-01..04", "groups": ["G14"]},
    {"id": "D12", "diagram_id": "UC-M12", "name": "Hệ Hỗ trợ Ra quyết định – DDSS", "tier": "AI_SUGGESTED", "uc_range": "UC-DDS-01..05", "groups": ["G15"]},
    {"id": "D13", "diagram_id": "UC-M13", "name": "Chứng nhận, SHTT và Blockchain", "tier": "VERIFICATION_ONLY", "uc_range": "UC-TRU-01..06", "groups": ["G16"]},
    {"id": "D14", "diagram_id": "UC-M14", "name": "Quản trị, Thông báo, Báo cáo và Mở rộng", "tier": "OPERATIONS", "uc_range": "UC-OPS-01..07, UC-EXT-01", "groups": ["G17", "G18", "G19", "G20"]},
]

# ---------------------------------------------------------------------------
# 3. CANONICAL 86 USE CASES DEFINITION
#    Each entry maps to verified fa_uc_id (from 85-UC specs) or custom split spec
#    + exact clean external actors + exact FNs + legacy R2.3 IDs
# ---------------------------------------------------------------------------
UC_DEFS: List[Dict[str, Any]] = [
    # === D01: Định danh và Tài khoản (7 UCs) ===
    {"id": "UC-ID-01", "domain": "D01", "fa_src": "UC-ID-01", "legacy_ids": ["UC-ID-01"],
     "name": "Đăng nhập hệ thống", "short_name": "Đăng nhập hệ thống\n(Nội bộ & Google SSO)",
     "primary": ["A08"], "supporting": ["S02"], "fns": ["FN-G01-01", "FN-G01-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ID-02", "domain": "D01", "fa_src": "UC-ID-02", "legacy_ids": ["UC-ID-02"],
     "name": "Đăng xuất và hủy phiên làm việc", "short_name": "Đăng xuất và hủy\nphiên làm việc",
     "primary": ["A00"], "supporting": [], "fns": ["FN-G01-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ID-03", "domain": "D01", "fa_src": "UC-ID-03", "legacy_ids": ["UC-ID-03", "UC-ID-04"],
     "name": "Khôi phục và đặt lại mật khẩu", "short_name": "Khôi phục và đặt lại\nmật khẩu",
     "primary": ["A08"], "supporting": ["S06"], "fns": ["FN-G01-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ID-04", "domain": "D01", "fa_src": "UC-ID-05", "legacy_ids": ["UC-ID-05"],
     "name": "Quản lý hồ sơ cá nhân và đổi mật khẩu", "short_name": "Quản lý hồ sơ cá nhân\nvà đổi mật khẩu",
     "primary": ["A00"], "supporting": [], "fns": ["FN-G01-06"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ID-05", "domain": "D01", "fa_src": "UC-EPR-03", "legacy_ids": [],
     "name": "Quản lý kỹ năng tự khai báo và chia sẻ ứng viên Opt-in", "short_name": "Quản lý kỹ năng tự khai báo\nvà chia sẻ ứng viên Opt-in",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G13-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ID-06", "domain": "D01", "fa_src": "UC-ID-06", "legacy_ids": ["UC-ID-06"],
     "name": "Đăng ký tài khoản đối tác doanh nghiệp", "short_name": "Đăng ký tài khoản\nđối tác doanh nghiệp",
     "primary": ["A07"], "supporting": [], "fns": ["FN-G01-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ID-07", "domain": "D01", "fa_src": "UC-ID-07", "legacy_ids": ["UC-ID-07"],
     "name": "Quản trị tài khoản người dùng và phân quyền RBAC", "short_name": "Quản trị tài khoản và\nphân quyền RBAC",
     "primary": ["A05", "A06", "A04"], "supporting": [], "fns": ["FN-G01-05"], "report_sec": "2.2; Phụ lục A.1"},

    # === D02: Quản lý Học vụ (6 UCs) ===
    {"id": "UC-ACA-01", "domain": "D02", "fa_src": "UC-ACA-01", "legacy_ids": ["UC-ACA-01"],
     "name": "Quản lý đợt đăng ký, học kỳ và mốc thời gian", "short_name": "Quản lý đợt đăng ký,\nhọc kỳ và mốc thời gian",
     "primary": ["A05", "A03"], "supporting": [], "fns": ["FN-G02-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ACA-02", "domain": "D02", "fa_src": "UC-ACA-02", "legacy_ids": ["UC-ACA-02"],
     "name": "Quản lý giảng viên và định mức hướng dẫn", "short_name": "Quản lý giảng viên và\nđịnh mức hướng dẫn",
     "primary": ["A03", "A05"], "supporting": [], "fns": ["FN-G02-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ACA-03", "domain": "D02", "fa_src": "UC-ACA-03", "legacy_ids": ["UC-ACA-03"],
     "name": "Quản lý hồ sơ và điều kiện học vụ sinh viên", "short_name": "Quản lý hồ sơ và điều kiện\nhọc vụ sinh viên",
     "primary": ["A05", "A04"], "supporting": [], "fns": ["FN-G02-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ACA-04", "domain": "D02", "fa_src": "UC-ACA-04", "legacy_ids": ["UC-ACA-04"],
     "name": "Gửi và phê duyệt yêu cầu ngoại lệ học vụ", "short_name": "Gửi và phê duyệt yêu cầu\nngoại lệ học vụ",
     "primary": ["A01", "A03"], "supporting": [], "fns": ["FN-G02-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ACA-05", "domain": "D02", "fa_src": "UC-ACA-05", "legacy_ids": ["UC-ACA-05", "UC-OPS-05"],
     "name": "Đồng bộ dữ liệu đào tạo từ hệ thống ERP", "short_name": "Đồng bộ dữ liệu đào tạo\ntừ hệ thống ERP",
     "primary": ["A05", "A06", "S01"], "supporting": ["S01"], "fns": ["FN-G02-06"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ACA-06", "domain": "D02", "fa_src": "UC-ACA-06", "legacy_ids": ["UC-ACA-06"],
     "name": "Quản lý biểu mẫu và văn bản hành chính học vụ", "short_name": "Quản lý biểu mẫu và\nvăn bản hành chính",
     "primary": ["A05", "A04"], "supporting": ["A02", "A01"], "fns": ["FN-G02-05"], "report_sec": "2.2; Phụ lục A.1"},

    # === D03: Quản lý Đề tài (7 UCs) ===
    {"id": "UC-TOP-01", "domain": "D03", "fa_src": "UC-TOP-01", "legacy_ids": ["UC-TOP-01", "UC-TOP-02"],
     "name": "Tra cứu, lọc và xem chi tiết danh mục đề tài", "short_name": "Tra cứu, lọc và xem\nchi tiết danh mục đề tài",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G03-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TOP-02", "domain": "D03", "fa_src": "UC-TOP-03", "legacy_ids": ["UC-TOP-03"],
     "name": "Đề xuất, quản lý đề tài và mở đợt đề tài", "short_name": "Đề xuất, quản lý đề tài\nvà mở đợt đề tài",
     "primary": ["A02", "A05"], "supporting": [], "fns": ["FN-G03-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TOP-03", "domain": "D03", "fa_src": "UC-TOP-04", "legacy_ids": ["UC-TOP-04"],
     "name": "Sinh viên đề xuất đề tài cá nhân mới", "short_name": "Sinh viên đề xuất\nđề tài cá nhân mới",
     "primary": ["A01"], "supporting": ["A02"], "fns": ["FN-G03-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TOP-04", "domain": "D03", "fa_src": "UC-TOP-05", "legacy_ids": ["UC-TOP-05"],
     "name": "Thẩm định và phê duyệt hoặc từ chối đề tài", "short_name": "Thẩm định và phê duyệt\nhoặc từ chối đề tài",
     "primary": ["A03"], "supporting": ["A04", "A05"], "fns": ["FN-G03-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TOP-05", "domain": "D03", "fa_src": "UC-TOP-08", "legacy_ids": [],
     "name": "Kiểm tra trùng lặp và phân tích chất lượng đề tài", "short_name": "Kiểm tra trùng lặp và phân\ntích chất lượng đề tài",
     "primary": ["A03", "A05"], "supporting": ["S03"], "fns": ["FN-G03-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TOP-06", "domain": "D03", "fa_src": "UC-TOP-06", "legacy_ids": ["UC-TOP-06"],
     "name": "Yêu cầu và phê duyệt chỉnh sửa nội dung đề tài", "short_name": "Yêu cầu và phê duyệt\nchỉnh sửa nội dung đề tài",
     "primary": ["A01", "A02"], "supporting": ["A03"], "fns": ["FN-G03-06"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TOP-07", "domain": "D03", "fa_src": "UC-TOP-07", "legacy_ids": ["UC-TOP-07"],
     "name": "Yêu cầu và phê duyệt chuyển đổi đề tài hoặc GVHD", "short_name": "Yêu cầu và phê duyệt chuyển\nđổi đề tài hoặc GVHD",
     "primary": ["A01", "A02", "A03"], "supporting": [], "fns": ["FN-G03-06"], "report_sec": "2.2; Phụ lục A.1"},

    # === D04: Đăng ký và Phân bổ Đề tài (5 UCs) ===
    {"id": "UC-REG-01", "domain": "D04", "fa_src": "UC-REG-01", "legacy_ids": ["UC-REG-01", "UC-REG-02"],
     "name": "Đăng ký nguyện vọng đề tài và theo dõi hồ sơ", "short_name": "Đăng ký nguyện vọng đề tài\nvà theo dõi hồ sơ",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G04-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-REG-02", "domain": "D04", "fa_src": "UC-REG-03", "legacy_ids": ["UC-REG-03"],
     "name": "Xét duyệt hoặc từ chối đăng ký trực tiếp", "short_name": "Xét duyệt hoặc từ chối\nđăng ký trực tiếp",
     "primary": ["A02"], "supporting": [], "fns": ["FN-G04-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-REG-03", "domain": "D04", "fa_src": "UC-REG-04", "legacy_ids": ["UC-REG-04"],
     "name": "Yêu cầu và phê duyệt hủy đăng ký đề tài", "short_name": "Yêu cầu và phê duyệt\nhủy đăng ký đề tài",
     "primary": ["A01", "A05"], "supporting": ["A04"], "fns": ["FN-G04-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-REG-04", "domain": "D04", "fa_src": "UC-REG-05", "legacy_ids": ["UC-REG-05"],
     "name": "Phân bổ đề tài tự động bằng thuật toán Gale–Shapley", "short_name": "Phân bổ đề tài tự động\n(Gale–Shapley)",
     "primary": ["A05", "S07"], "supporting": [], "fns": ["FN-G04-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-REG-05", "domain": "D04", "fa_src": "UC-REG-06", "legacy_ids": ["UC-REG-06"],
     "name": "Giám sát đăng ký và điều chuyển người hướng dẫn", "short_name": "Giám sát đăng ký và điều\nchuyển người hướng dẫn",
     "primary": ["A03", "A05"], "supporting": ["A04", "A02"], "fns": ["FN-G04-03"], "report_sec": "2.2; Phụ lục A.1"},

    # === D05: Hợp tác Doanh nghiệp và Thực tập B2B (11 UCs) ===
    {"id": "UC-ENT-01", "domain": "D05", "fa_src": "UC-ENT-01", "split_mode": "enterprise_profile", "legacy_ids": ["UC-ENT-01"],
     "name": "Quản lý hồ sơ đơn vị doanh nghiệp đối tác", "short_name": "Quản lý hồ sơ đơn vị\ndoanh nghiệp đối tác",
     "primary": ["A07"], "supporting": [], "fns": ["FN-G05-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-02", "domain": "D05", "fa_src": "UC-ENT-01", "split_mode": "verify_enterprise", "legacy_ids": ["UC-ENT-09"],
     "name": "Thẩm định, xác minh doanh nghiệp và gán nhân sự đại diện", "short_name": "Thẩm định, xác minh DN và\ngán nhân sự đại diện",
     "primary": ["A05", "A03"], "supporting": ["A04"], "fns": ["FN-G05-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-03", "domain": "D05", "fa_src": "UC-ENT-02", "legacy_ids": ["UC-ENT-02"],
     "name": "Đăng và quản lý vị trí thực tập doanh nghiệp", "short_name": "Đăng và quản lý vị trí\nthực tập doanh nghiệp",
     "primary": ["A07"], "supporting": ["A05", "A03"], "fns": ["FN-G05-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-04", "domain": "D05", "fa_src": "UC-ENT-03", "legacy_ids": ["UC-ENT-03"],
     "name": "Ứng tuyển và xét duyệt hồ sơ thực tập", "short_name": "Ứng tuyển và xét duyệt\nhồ sơ thực tập",
     "primary": ["A01", "A07"], "supporting": [], "fns": ["FN-G05-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-05", "domain": "D05", "fa_src": "UC-REG-08", "legacy_ids": ["UC-REG-08"],
     "name": "Cấp phát và quản lý giấy giới thiệu thực tập (QR)", "short_name": "Cấp phát và quản lý giấy\ngiới thiệu thực tập (QR)",
     "primary": ["A05", "A04", "A01"], "supporting": [], "fns": ["FN-G05-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-06", "domain": "D05", "fa_src": "UC-OPS-09", "legacy_ids": ["UC-OPS-09"],
     "name": "Xác minh giấy giới thiệu thực tập công khai (Zero-PII)", "short_name": "Xác minh giấy giới thiệu\ncông khai (Zero-PII)",
     "primary": ["A08"], "supporting": [], "fns": ["FN-G05-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-07", "domain": "D05", "fa_src": "UC-ENT-04", "legacy_ids": ["UC-ENT-04"],
     "name": "Tiếp nhận sinh viên qua mã QR và giám sát thực tập", "short_name": "Tiếp nhận SV qua mã QR\nvà giám sát thực tập",
     "primary": ["A07", "A05"], "supporting": ["A01"], "fns": ["FN-G05-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-08", "domain": "D05", "fa_src": "UC-REG-07", "legacy_ids": ["UC-REG-07"],
     "name": "Chuyển đổi hoặc đình chỉ đơn vị thực tập", "short_name": "Chuyển đổi hoặc đình chỉ\nđơn vị thực tập",
     "primary": ["A01", "A02"], "supporting": ["A05"], "fns": ["FN-G05-06", "FN-G20-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-09", "domain": "D05", "fa_src": "UC-ENT-06", "legacy_ids": ["UC-ENT-06", "UC-ENT-07"],
     "name": "Đánh giá và ký xác nhận kết quả thực tập", "short_name": "Đánh giá và ký xác nhận\nkết quả thực tập",
     "primary": ["A07"], "supporting": ["A01", "A03"], "fns": ["FN-G05-07", "FN-G11-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-10", "domain": "D05", "fa_src": "UC-ENT-08", "legacy_ids": ["UC-ENT-08"],
     "name": "Đánh giá phản hồi chất lượng đơn vị thực tập", "short_name": "Đánh giá phản hồi chất\nlượng đơn vị thực tập",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G05-07"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-ENT-11", "domain": "D05", "fa_src": "UC-ENT-10", "legacy_ids": [],
     "name": "Gợi ý ứng viên thực tập phù hợp (AI Talent Hunter)", "short_name": "Gợi ý ứng viên phù hợp\n(AI Talent Hunter)",
     "primary": ["A07"], "supporting": [], "fns": ["FN-G05-08"], "report_sec": "2.2; Phụ lục A.1"},

    # === D06: Đề cương, Tiến độ và Nộp Sản phẩm (7 UCs) ===
    {"id": "UC-SUB-01", "domain": "D06", "fa_src": "UC-SUB-01", "legacy_ids": ["UC-SUB-01"],
     "name": "Nộp đề cương chi tiết và kiểm tra tính toàn vẹn", "short_name": "Nộp đề cương chi tiết và\nkiểm tra tính toàn vẹn",
     "primary": ["A01"], "supporting": ["S06"], "fns": ["FN-G06-01", "FN-G06-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUB-02", "domain": "D06", "fa_src": "UC-SUB-03", "legacy_ids": ["UC-SUB-03"],
     "name": "Thẩm định và phê duyệt đề cương nghiên cứu", "short_name": "Thẩm định và phê duyệt\nđề cương nghiên cứu",
     "primary": ["A02", "A03"], "supporting": ["A05"], "fns": ["FN-G06-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUB-03", "domain": "D06", "fa_src": "UC-SUB-02", "legacy_ids": ["UC-SUB-02"],
     "name": "Nộp nhật ký và báo cáo tiến độ hàng tuần", "short_name": "Nộp nhật ký và báo cáo\ntiến độ hàng tuần",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G07-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUB-04", "domain": "D06", "fa_src": "UC-SUB-04", "legacy_ids": ["UC-SUB-04", "UC-ENT-05"],
     "name": "Phản hồi và xác nhận báo cáo tiến độ tuần", "short_name": "Phản hồi và xác nhận\nbáo cáo tiến độ tuần",
     "primary": ["A02", "A07"], "supporting": [], "fns": ["FN-G07-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUB-05", "domain": "D06", "fa_src": "UC-SUB-05", "legacy_ids": ["UC-SUB-05", "UC-SUB-06"],
     "name": "Nộp khóa luận hoặc hồ sơ thực tập tổng kết cuối kỳ", "short_name": "Nộp khóa luận hoặc hồ sơ\nthực tập cuối kỳ",
     "primary": ["A01"], "supporting": ["S06"], "fns": ["FN-G08-01", "FN-G08-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUB-06", "domain": "D06", "fa_src": "UC-SUB-07", "split_mode": "review_final", "legacy_ids": [],
     "name": "Thẩm định sản phẩm học thuật cuối kỳ", "short_name": "Thẩm định sản phẩm\nhọc thuật cuối kỳ",
     "primary": ["A02"], "supporting": [], "fns": ["FN-G08-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUB-07", "domain": "D06", "fa_src": "UC-SUB-07", "split_mode": "late_exception", "legacy_ids": ["UC-SUB-07"],
     "name": "Xử lý ngoại lệ gia hạn nộp muộn", "short_name": "Xử lý ngoại lệ gia hạn\nnộp muộn",
     "primary": ["A05"], "supporting": ["A04", "A03"], "fns": ["FN-G08-02"], "report_sec": "2.2; Phụ lục A.1"},

    # === D07: Hỗ trợ Hướng dẫn Sinh viên (3 UCs) ===
    {"id": "UC-SUP-01", "domain": "D07", "fa_src": "UC-SUP-01", "legacy_ids": [],
     "name": "Gửi yêu cầu hỗ trợ, đánh giá hướng dẫn và leo thang", "short_name": "Gửi yêu cầu hỗ trợ, đánh giá\nhướng dẫn và leo thang",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G09-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUP-02", "domain": "D07", "fa_src": "UC-SUP-02", "legacy_ids": [],
     "name": "Tiếp nhận yêu cầu hỗ trợ, phản hồi và giải trình SLA", "short_name": "Tiếp nhận yêu cầu hỗ trợ,\nphản hồi và giải trình SLA",
     "primary": ["A02"], "supporting": [], "fns": ["FN-G09-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-SUP-03", "domain": "D07", "fa_src": "UC-SUP-03", "legacy_ids": [],
     "name": "Điều phối và giải quyết ca hỗ trợ leo thang", "short_name": "Điều phối và giải quyết\nca hỗ trợ leo thang",
     "primary": ["A03"], "supporting": ["A01", "A02"], "fns": ["FN-G09-03"], "report_sec": "2.2; Phụ lục A.1"},

    # === D08: Hội đồng và Lịch Bảo vệ (7 UCs — PILOT #2!) ===
    {"id": "UC-DEF-01", "domain": "D08", "fa_src": "UC-DEF-01", "legacy_ids": ["UC-DEF-01"],
     "name": "Thẩm định điều kiện bảo vệ và xác nhận bản mềm", "short_name": "Thẩm định điều kiện bảo vệ\nvà xác nhận bản mềm",
     "primary": ["A04", "A05"], "supporting": ["A03"], "fns": ["FN-G10-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DEF-02", "domain": "D08", "fa_src": "UC-DEF-02", "split_mode": "create_council", "legacy_ids": ["UC-DEF-02"],
     "name": "Thành lập đợt và hội đồng bảo vệ", "short_name": "Thành lập đợt và\nhội đồng bảo vệ",
     "primary": ["A04", "A05"], "supporting": [], "fns": ["FN-G10-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DEF-03", "domain": "D08", "fa_src": "UC-DEF-02", "split_mode": "assign_committee", "legacy_ids": ["UC-DEF-03"],
     "name": "Phân công và thẩm định thành viên hội đồng", "short_name": "Phân công và thẩm định\nthành viên hội đồng",
     "primary": ["A03"], "supporting": ["A04"], "fns": ["FN-G10-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DEF-04", "domain": "D08", "fa_src": "UC-DEF-04", "legacy_ids": ["UC-DEF-04"],
     "name": "Lập lịch bảo vệ tự động (CSP) và điều phối thủ công", "short_name": "Lập lịch bảo vệ tự động (CSP)\nvà điều phối thủ công",
     "primary": ["A04", "A05"], "supporting": [], "fns": ["FN-G10-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DEF-05", "domain": "D08", "fa_src": "UC-DEF-05", "legacy_ids": ["UC-DEF-05"],
     "name": "Phê duyệt nghị quyết lịch bảo vệ (Dean Approval Token)", "short_name": "Phê duyệt nghị quyết lịch\nbảo vệ (Approval Token)",
     "primary": ["A03"], "supporting": [], "fns": ["FN-G10-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DEF-06", "domain": "D08", "fa_src": "UC-DEF-06", "split_mode": "view_schedule", "legacy_ids": ["UC-DEF-06"],
     "name": "Tra cứu lịch bảo vệ và phân công hội đồng", "short_name": "Tra cứu lịch bảo vệ và\nphân công hội đồng",
     "primary": ["A01", "A02"], "supporting": [], "fns": ["FN-G10-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DEF-07", "domain": "D08", "fa_src": "UC-DEF-06", "split_mode": "manage_minutes", "legacy_ids": ["UC-DEF-07"],
     "name": "Quản lý biên bản và tài liệu hội đồng bảo vệ", "short_name": "Quản lý biên bản và tài liệu\nhội đồng bảo vệ",
     "primary": ["A04", "A05", "A03"], "supporting": ["A02"], "fns": ["FN-G10-05"], "report_sec": "2.2; Phụ lục A.1"},

    # === D09: Đánh giá, Phúc khảo và Sau Bảo vệ (9 UCs) ===
    {"id": "UC-EVA-01", "domain": "D09", "fa_src": "UC-EVA-01", "legacy_ids": ["UC-EVA-01"],
     "name": "Nhập và lưu phiếu chấm điểm đánh giá đa nguồn", "short_name": "Nhập và lưu phiếu chấm\nđiểm đa nguồn",
     "primary": ["A02"], "supporting": [], "fns": ["FN-G11-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-02", "domain": "D09", "fa_src": "UC-EVA-02", "legacy_ids": ["UC-EVA-02"],
     "name": "Tổng hợp, chốt khóa bảng điểm và kỷ luật học thuật", "short_name": "Tổng hợp, chốt khóa bảng\nđiểm và kỷ luật học thuật",
     "primary": ["A03", "A05"], "supporting": ["A04"], "fns": ["FN-G11-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-03", "domain": "D09", "fa_src": "UC-EVA-03", "legacy_ids": ["UC-EVA-03"],
     "name": "Tra cứu kết quả điểm tổng kết và nhận xét đánh giá", "short_name": "Tra cứu kết quả điểm\nvà nhận xét đánh giá",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G11-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-04", "domain": "D09", "fa_src": "UC-EVA-04", "split_mode": "submit_appeal", "legacy_ids": ["UC-EVA-04"],
     "name": "Gửi đơn khiếu nại và phúc khảo kết quả đánh giá", "short_name": "Gửi đơn khiếu nại và\nphúc khảo kết quả",
     "primary": ["A01"], "supporting": [], "fns": ["FN-G11-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-05", "domain": "D09", "fa_src": "UC-EVA-04", "split_mode": "resolve_appeal", "legacy_ids": ["UC-EVA-05"],
     "name": "Giải quyết đơn phúc khảo kết quả đánh giá", "short_name": "Giải quyết đơn phúc khảo\nkết quả đánh giá",
     "primary": ["A03"], "supporting": ["A04", "A05"], "fns": ["FN-G11-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-06", "domain": "D09", "fa_src": "UC-EVA-07", "legacy_ids": ["UC-EVA-07"],
     "name": "Yêu cầu và phê duyệt mở khóa bảng điểm sau khi chốt", "short_name": "Yêu cầu và phê duyệt\nmở khóa bảng điểm",
     "primary": ["A02", "A03", "A05"], "supporting": ["A04"], "fns": ["FN-G11-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-07", "domain": "D09", "fa_src": "UC-EVA-06", "legacy_ids": ["UC-EVA-06"],
     "name": "Nộp và xác minh chỉnh sửa luận văn sau bảo vệ", "short_name": "Nộp và xác minh chỉnh sửa\nluận văn sau bảo vệ",
     "primary": ["A01", "A02", "A03", "A05"], "supporting": [], "fns": ["FN-G12-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-08", "domain": "D09", "fa_src": "UC-EVA-08", "legacy_ids": [],
     "name": "Nộp minh chứng hoàn thành sau bảo vệ (TP3)", "short_name": "Nộp minh chứng hoàn thành\nsau bảo vệ (TP3)",
     "primary": ["A01"], "supporting": ["A02"], "fns": ["FN-G12-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EVA-09", "domain": "D09", "fa_src": "UC-EVA-09", "legacy_ids": [],
     "name": "Xác nhận hoàn tất học vụ và kích hoạt cấp chứng nhận", "short_name": "Xác nhận hoàn tất học vụ\nvà kích hoạt chứng nhận",
     "primary": ["A03", "A05"], "supporting": ["A04", "A01"], "fns": ["FN-G12-03"], "report_sec": "2.2; Phụ lục A.1"},

    # === D10: Hồ sơ Học thuật Điện tử — E-Profile (2 UCs) ===
    {"id": "UC-EPR-01", "domain": "D10", "fa_src": "UC-EPR-01", "legacy_ids": [],
     "name": "Xem và xuất bản in Hồ sơ học thuật điện tử (E-Profile)", "short_name": "Xem và xuất bản in Hồ sơ học\nthuật điện tử (E-Profile)",
     "primary": ["A01", "A02", "A03", "A04", "A05"], "supporting": [], "fns": ["FN-G13-01", "FN-G13-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EPR-02", "domain": "D10", "fa_src": "UC-EPR-02", "legacy_ids": [],
     "name": "Xem chứng nhận hoàn tất và xác thực công khai E-Profile", "short_name": "Xem chứng nhận hoàn tất và\nxác thực công khai E-Profile",
     "primary": ["A01", "A08"], "supporting": ["S05"], "fns": ["FN-G13-03"], "report_sec": "2.2; Phụ lục A.1"},

    # === D11: Trí tuệ Nhân tạo – Academic Intelligence (4 UCs — PILOT #3A!) ===
    {"id": "UC-AI-01", "domain": "D11", "fa_src": "UC-AI-02", "legacy_ids": [],
     "name": "Tìm kiếm ngữ nghĩa và truy hồi lai đề tài (BM25–Semantic)", "short_name": "Tìm kiếm ngữ nghĩa và truy\nhồi lai (BM25–Semantic)",
     "primary": ["A01"], "supporting": ["S03"], "fns": ["FN-G14-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-AI-02", "domain": "D11", "fa_src": "UC-AI-03", "legacy_ids": [],
     "name": "Gợi ý đề tài theo kỹ năng tự khai báo và đánh giá phản hồi AI", "short_name": "Gợi ý đề tài theo năng lực\nvà phản hồi AI",
     "primary": ["A01", "A02"], "supporting": ["S03"], "fns": ["FN-G14-03", "FN-G14-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-AI-03", "domain": "D11", "fa_src": "UC-AI-04", "legacy_ids": [],
     "name": "Phân tích sức khỏe tiến độ và cảnh báo rủi ro học thuật", "short_name": "Phân tích sức khỏe tiến độ\nvà cảnh báo rủi ro",
     "primary": ["A02", "A01"], "supporting": [], "fns": ["FN-G14-04", "FN-G07-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-AI-04", "domain": "D11", "fa_src": "UC-AI-01", "legacy_ids": [],
     "name": "Khử PII, nhúng văn bản và đồng bộ chỉ mục vector Qdrant", "short_name": "Khử PII, nhúng văn bản và\nlập chỉ mục vector Qdrant",
     "primary": ["A06", "A05"], "supporting": ["S03"], "fns": ["FN-G14-01"], "report_sec": "2.2; Phụ lục A.1"},

    # === D12: Hệ Hỗ trợ Ra quyết định – DDSS (5 UCs) ===
    {"id": "UC-DDS-01", "domain": "D12", "fa_src": "UC-DDS-01", "legacy_ids": [], "is_included_only": True,
     "name": "Khởi tạo ngữ cảnh DDSS và ảnh chụp dữ liệu nhất quán", "short_name": "Khởi tạo ảnh chụp dữ liệu\nDDSS nhất quán (Snapshot)",
     "primary": [], "supporting": [], "fns": ["FN-G15-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DDS-02", "domain": "D12", "fa_src": "UC-DDS-02", "legacy_ids": [],
     "name": "Phân tích phễu tiến độ và tải hướng dẫn theo chính sách", "short_name": "Phân tích phễu tiến độ và\ntải hướng dẫn theo chính sách",
     "primary": ["A03", "A05"], "supporting": [], "fns": ["FN-G15-02", "FN-G15-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DDS-03", "domain": "D12", "fa_src": "UC-DDS-03", "legacy_ids": [],
     "name": "Gợi ý tối ưu hóa phân công hội đồng bảo vệ (DDSS)", "short_name": "Gợi ý tối ưu phân công\nhội đồng bảo vệ (DDSS)",
     "primary": ["A03"], "supporting": [], "fns": ["FN-G15-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DDS-04", "domain": "D12", "fa_src": "UC-DDS-04", "legacy_ids": [],
     "name": "Phân tích khoảng trống kỹ năng tự khai báo", "short_name": "Phân tích khoảng trống\nkỹ năng tự khai báo",
     "primary": ["A03", "A05"], "supporting": [], "fns": ["FN-G15-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-DDS-05", "domain": "D12", "fa_src": "UC-DDS-05", "legacy_ids": [],
     "name": "Mô phỏng kịch bản What-If và xuất báo cáo DDSS", "short_name": "Mô phỏng kịch bản What-If\nvà xuất báo cáo DDSS",
     "primary": ["A03"], "supporting": ["A05"], "fns": ["FN-G15-06"], "report_sec": "2.2; Phụ lục A.1"},

    # === D13: Chứng nhận, Sở hữu Trí tuệ và Blockchain (6 UCs — PILOT #3B!) ===
    {"id": "UC-TRU-01", "domain": "D13", "fa_src": "UC-TRU-01", "legacy_ids": [], "is_included_only": True,
     "name": "Chuẩn hóa JSON chính tắc RFC 8785 và ký số Ed25519", "short_name": "Chuẩn hóa RFC 8785 (JCS)\nvà ký số Ed25519",
     "primary": [], "supporting": [], "fns": ["FN-G16-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TRU-02", "domain": "D13", "fa_src": "UC-TRU-03", "split_mode": "issue_credential", "legacy_ids": [],
     "name": "Phát hành và quản trị vòng đời chứng chỉ học thuật số", "short_name": "Phát hành và quản trị vòng\nđời chứng chỉ học thuật số",
     "primary": ["A05", "A03"], "supporting": [], "fns": ["FN-G16-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TRU-03", "domain": "D13", "fa_src": "UC-TRU-03", "split_mode": "merkle_anchor", "legacy_ids": [],
     "name": "Gộp lô cây Merkle và neo gốc bằng chứng lên Blockchain EVM", "short_name": "Gộp lô Merkle và neo gốc\nlên Blockchain EVM Sepolia",
     "primary": ["A06"], "supporting": ["S05"], "fns": ["FN-G16-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TRU-04", "domain": "D13", "fa_src": "UC-TRU-02", "legacy_ids": [],
     "name": "Cấp phát và xác minh dấu thời gian tin cậy RFC 3161 (TSA)", "short_name": "Cấp phát và xác minh dấu\nthời gian RFC 3161 (TSA)",
     "primary": ["A06"], "supporting": ["S04"], "fns": ["FN-G16-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TRU-05", "domain": "D13", "fa_src": "UC-TRU-04", "legacy_ids": [],
     "name": "Xuất gói Portable Proof V1 và xác thực công khai độc lập", "short_name": "Xuất Portable Proof V1 và\nxác thực công khai độc lập",
     "primary": ["A01", "A08"], "supporting": ["S05"], "fns": ["FN-G16-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-TRU-06", "domain": "D13", "fa_src": "UC-TRU-05", "legacy_ids": [],
     "name": "Ghi nhận dấu vân tay bản quyền và sổ cái SHTT phi DRM", "short_name": "Ghi nhận dấu vân tay bản\nquyền & sổ cái SHTT phi DRM",
     "primary": ["A01", "A02"], "supporting": [], "fns": ["FN-G16-06"], "report_sec": "2.2; Phụ lục A.1"},

    # === D14: Quản trị, Thông báo, Báo cáo và Mở rộng (8 UCs) ===
    {"id": "UC-OPS-01", "domain": "D14", "fa_src": "UC-OPS-01", "split_mode": "dashboard_kpi", "legacy_ids": ["UC-OPS-01"],
     "name": "Xem bảng điều khiển tổng quan theo vai trò", "short_name": "Xem bảng điều khiển\ntổng quan theo vai trò",
     "primary": ["A00"], "supporting": [], "fns": ["FN-G18-01", "FN-G18-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-OPS-02", "domain": "D14", "fa_src": "UC-OPS-01", "split_mode": "export_reports", "legacy_ids": ["UC-OPS-01"],
     "name": "Xuất báo cáo tổng hợp, biểu mẫu BM22 và hồ sơ hàng loạt", "short_name": "Xuất báo cáo tổng hợp,\nbiểu mẫu BM22 và ZIP/PDF",
     "primary": ["A05", "A04", "A03"], "supporting": [], "fns": ["FN-G18-03", "FN-G18-04"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-OPS-03", "domain": "D14", "fa_src": "UC-OPS-02", "split_mode": "personal_notifications", "legacy_ids": ["UC-OPS-02"],
     "name": "Xem và quản lý hộp thông báo cá nhân", "short_name": "Xem và quản lý hộp\nthông báo cá nhân",
     "primary": ["A00"], "supporting": [], "fns": ["FN-G17-01"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-OPS-04", "domain": "D14", "fa_src": "UC-OPS-02", "split_mode": "broadcast_announcement", "legacy_ids": ["UC-OPS-02"],
     "name": "Phát hành thông báo chung toàn khoa và theo đợt", "short_name": "Phát hành thông báo chung\ntoàn khoa và theo đợt",
     "primary": ["A05", "A04", "A03"], "supporting": [], "fns": ["FN-G17-02"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-OPS-05", "domain": "D14", "fa_src": "UC-OPS-10", "legacy_ids": [],
     "name": "Xử lý hàng đợi email và nhắc nhở hạn mốc định kỳ", "short_name": "Xử lý hàng đợi email và\nnhắc nhở hạn mốc định kỳ",
     "primary": ["S07"], "supporting": ["S06"], "fns": ["FN-G17-03", "FN-G17-04", "FN-G07-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-OPS-06", "domain": "D14", "fa_src": "UC-OPS-03", "legacy_ids": ["UC-OPS-03"],
     "name": "Quản trị cấu hình, nhật ký kiểm toán và chẩn đoán toàn vẹn", "short_name": "Quản trị cấu hình, nhật ký\nkiểm toán & chẩn đoán CSDL",
     "primary": ["A05", "A06"], "supporting": [], "fns": ["FN-G19-01", "FN-G19-02", "FN-G19-03"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-OPS-07", "domain": "D14", "fa_src": "UC-OPS-07", "legacy_ids": ["UC-OPS-07", "UC-OPS-08"],
     "name": "Sao lưu và khôi phục cơ sở dữ liệu qua CLI", "short_name": "Sao lưu và khôi phục cơ sở\ndữ liệu qua CLI",
     "primary": ["A06"], "supporting": [], "fns": ["FN-G19-05"], "report_sec": "2.2; Phụ lục A.1"},
    {"id": "UC-EXT-01", "domain": "D14", "fa_src": "UC-EXT-01", "legacy_ids": [],
     "name": "Quản lý thành tích nghiên cứu khoa học sinh viên (TP2)", "short_name": "Quản lý thành tích nghiên\ncứu khoa học SV (TP2)",
     "primary": ["A01"], "supporting": ["A03"], "fns": ["FN-G20-01"], "report_sec": "2.2; Phụ lục A.1"},
]

# Custom unique overrides for the 6 split pairs so ZERO two UCs ever share identical spec text!
SPLIT_OVERRIDES: Dict[str, Dict[str, str]] = {
    "UC-ENT-01": {
        "goal": "Cho phép đại diện doanh nghiệp chủ động cập nhật thông tin hồ sơ pháp nhân, mô tả đơn vị, địa chỉ liên hệ và tài nguyên thương hiệu của chính doanh nghiệp mình trên cổng B2B.",
        "trigger": "Tài khoản doanh nghiệp đã đăng nhập mở trang Quản lý hồ sơ đơn vị (`src/enterprise/profile.php`).",
        "preconditions": "- Tài khoản có vai trò `enterprise` gắn liên kết thành viên hợp lệ trong `enterprise_memberships`.\n- Yêu cầu cập nhật POST kèm `csrf_token` hợp lệ.",
        "postconditions": "- **Thành công**: Thông tin hồ sơ doanh nghiệp của chính đơn vị được cập nhật trong bảng `enterprises`.\n- **Thất bại**: Từ chối HTTP 403 khi sai CSRF hoặc cố ghi chéo hồ sơ doanh nghiệp khác.",
        "main_flow": "1. [Doanh nghiệp] Truy cập `enterprise/profile.php` -> Hệ thống: Nạp dữ liệu hồ sơ đơn vị thuộc phạm vi `enterprise_memberships`.\n2. [Doanh nghiệp] Chỉnh sửa địa chỉ, điện thoại, lĩnh vực, mô tả đơn vị và gửi POST kèm CSRF -> Hệ thống: Kiểm tra quyền sở hữu đơn vị và hợp lệ định dạng.\n3. [Hệ thống] Cập nhật bảng `enterprises` trong phạm vi `enterprise_id` hiện tại -> Hệ thống: Trả thông báo cập nhật thành công.",
        "alt_flows": "A1. **Đổi mật khẩu tài khoản đại diện**: Đại diện doanh nghiệp thay đổi mật khẩu đăng nhập riêng mà không ảnh hưởng dữ liệu pháp nhân chung của doanh nghiệp.",
        "exc_flows": "E1. **Truy cập chéo IDOR hoặc thiếu CSRF**: `EnterpriseResourceAuthorization` chặn truy cập hồ sơ doanh nghiệp không thuộc quyền quản lý.",
    },
    "UC-ENT-02": {
        "goal": "Cho phép Quản trị viên và Trưởng khoa thẩm định pháp nhân doanh nghiệp mới đăng ký, phê duyệt hoặc từ chối tư cách đối tác và gán/thu hồi nhân sự đại diện doanh nghiệp.",
        "trigger": "Quản trị viên hoặc Trưởng khoa mở danh sách doanh nghiệp chờ xác minh (`admin/verify_enterprises.php`, `admin/enterprise-memberships.php`).",
        "preconditions": "- Người dùng có vai trò `admin` hoặc `dean` với phiên hợp lệ và CSRF token.\n- Bản ghi doanh nghiệp đối tác tồn tại trong bảng `enterprises`.",
        "postconditions": "- **Thành công**: Trạng thái `is_verified` của doanh nghiệp và liên kết nhân sự trong `enterprise_memberships` được cập nhật kèm nhật ký kiểm toán.\n- **Thất bại**: Giữ nguyên trạng thái chờ xác minh nếu thiếu lý do từ chối hoặc trùng liên kết thành viên.",
        "main_flow": "1. [Quản trị viên / Trưởng khoa] Mở danh sách doanh nghiệp chờ duyệt -> Hệ thống: Hiển thị mã số thuế, thông tin pháp nhân và người liên hệ.\n2. [Quản trị viên / Trưởng khoa] Thực hiện phê duyệt (`verify`) hoặc từ chối doanh nghiệp kèm lý do -> Hệ thống: Cập nhật `enterprises.is_verified` và ghi nhật ký kiểm toán.\n3. [Quản trị viên] Gán hoặc thu hồi tài khoản đại diện/mentor trong `enterprise_memberships` -> Hệ thống: Kích hoạt phạm vi truy cập cổng B2B cho tài khoản liên kết.",
        "alt_flows": "A1. **Thu hồi xác minh tạm thời**: Khi doanh nghiệp vi phạm quy chế thực tập, Quản trị viên chuyển trạng thái đình chỉ tiếp nhận sinh viên mới.",
        "exc_flows": "E1. **Doanh nghiệp chưa xác minh cố đăng tin**: Bị chặn ở lớp kiểm tra điều kiện cho tới khi hoàn tất `UC-ENT-02`.",
    },
    "UC-SUB-06": {
        "goal": "Cho phép Giảng viên hướng dẫn xem, tải xuống, kiểm tra báo cáo tuân thủ và xác nhận đạt/yêu cầu chỉnh sửa đối với báo cáo khóa luận hoặc hồ sơ thực tập cuối kỳ của sinh viên mình hướng dẫn.",
        "trigger": "Giảng viên truy cập danh sách sinh viên hướng dẫn (`src/lecturer/students.php`) sau khi sinh viên nộp sản phẩm cuối kỳ.",
        "preconditions": "- Giảng viên đang đăng nhập vai trò `lecturer` và là GVHD của đăng ký mục tiêu.\n- Sinh viên đã hoàn tất `UC-SUB-05` (có bản nộp cuối kỳ hợp lệ).",
        "postconditions": "- **Thành công**: Trạng thái thẩm định sản phẩm cuối (`final_submission_status`) và nhận xét chuyên môn được lưu vào CSDL, làm căn cứ xét điều kiện bảo vệ.\n- **Thất bại**: Từ chối nếu giảng viên không phải GVHD của sinh viên đó.",
        "main_flow": "1. [Giảng viên] Mở hồ sơ sinh viên hướng dẫn và tải tệp báo cáo cuối kỳ qua proxy phân quyền -> Hệ thống: Kiểm tra quyền sở hữu hướng dẫn và trả tệp an toàn.\n2. [Giảng viên] Xem kết quả quét tuân thủ/trùng lặp đính kèm và nhập nhận xét chuyên môn -> Hệ thống: Kiểm tra CSRF và hợp lệ dữ liệu.\n3. [Giảng viên] Chốt kết luận duyệt cho bảo vệ hoặc yêu cầu sinh viên chỉnh sửa bổ sung -> Hệ thống: Lưu trạng thái vào `registrations`/`submissions` và phát thông báo tới sinh viên.",
        "alt_flows": "A1. **Yêu cầu bổ sung trước bảo vệ**: Giảng viên trả trạng thái cần chỉnh sửa kèm ghi chú cụ thể để sinh viên nộp lại bản cập nhật trong hạn.",
        "exc_flows": "E1. **Truy cập chéo IDOR**: Giảng viên không được thẩm định sản phẩm của sinh viên không do mình hướng dẫn.",
    },
    "UC-SUB-07": {
        "goal": "Cho phép Quản trị viên xét duyệt ngoại lệ gia hạn nộp muộn cho sinh viên có lý do chính đáng sau khi hết hạn nộp đề cương hoặc sản phẩm cuối kỳ.",
        "trigger": "Quản trị viên mở màn hình xử lý ngoại lệ nộp muộn (`src/admin/late_submissions.php`) khi nhận yêu cầu gia hạn.",
        "preconditions": "- Phiên đăng nhập thuộc quyền quản trị (`admin`), thao tác POST có `csrf_token` hợp lệ.\n- Đăng ký của sinh viên đã quá hạn nộp chuẩn của đợt học vụ.",
        "postconditions": "- **Thành công**: Cửa sổ ngoại lệ nộp muộn được ghi nhận vào cấu hình `system_settings` / bản ghi đăng ký, cho phép sinh viên nộp bổ sung trong thời hạn cấp phép.\n- **Thất bại**: Giữ nguyên trạng thái khóa nộp bài nếu yêu cầu bị từ chối hoặc thiếu mốc thời hạn hợp lệ.",
        "main_flow": "1. [Quản trị viên] Mở danh sách sinh viên quá hạn nộp tại `admin/late_submissions.php` -> Hệ thống: Liệt kê các hồ sơ quá hạn và lý do xin gia hạn.\n2. [Quản trị viên] Nhập thời hạn gia hạn mới và xác nhận phê duyệt ngoại lệ -> Hệ thống: Xác thực CSRF và lưu khóa gia hạn tương thích lược đồ `schema_canon_v3`.\n3. [Hệ thống] Mở khóa tạm thời biểu mẫu nộp bài cho sinh viên tương ứng đến hết mốc gia hạn.",
        "alt_flows": "A1. **Từ chối gia hạn**: Quản trị viên ghi lý do từ chối; hồ sơ giữ nguyên trạng thái không đủ điều kiện bảo vệ.",
        "exc_flows": "E1. **Giới hạn phạm vi B2B**: Ngoại lệ nộp muộn hiện xử lý thủ công cho nhánh khóa luận nội bộ và chưa bao phủ tự động toàn bộ nhánh thực tập B2B (ghi nhận hạn chế mã nguồn).",
    },
    "UC-DEF-02": {
        "goal": "Cho phép Giáo vụ khoa và Quản trị viên khởi tạo đợt bảo vệ, thiết lập danh sách hội đồng, gán phòng bảo vệ và phân bổ danh sách sinh viên đủ điều kiện vào từng hội đồng.",
        "trigger": "Giáo vụ khoa hoặc Quản trị viên truy cập trang quản lý hội đồng bảo vệ (`src/admin/defense.php`) sau khi đã hoàn tất rà soát điều kiện bảo vệ.",
        "preconditions": "- Phiên có vai trò `secretary` hoặc `admin` (lưu ý kiểm định: route hiện còn liệt kê `it_admin`, cần thu hẹp về đúng ranh giới hành chính học vụ).\n- Đợt đăng ký đang hoạt động và có danh sách sinh viên đạt điều kiện bảo vệ (`UC-DEF-01`).",
        "postconditions": "- **Thành công**: Bản ghi đợt và hội đồng bảo vệ được tạo trong `defense_councils`/`councils` với tên hội đồng, phòng, ngày dự kiến và nhóm sinh viên liên kết.\n- **Thất bại**: Từ chối nếu trùng tên hội đồng trong cùng đợt hoặc thiếu thông tin phòng/đợt bắt buộc.",
        "main_flow": "1. [Giáo vụ khoa / Quản trị viên] Truy cập `admin/defense.php` và chọn đợt học vụ -> Hệ thống: Hiển thị các hội đồng hiện có và số sinh viên đủ điều kiện chưa phân hội đồng.\n2. [Giáo vụ khoa / Quản trị viên] Nhập tên hội đồng, chuyên ngành, phòng và khung ngày bảo vệ -> Hệ thống: Xác thực CSRF và tạo bản ghi hội đồng.\n3. [Giáo vụ khoa / Quản trị viên] Ghép danh sách sinh viên đạt điều kiện vào hội đồng tương ứng -> Hệ thống: Lưu ánh xạ tại `council_assignments`.",
        "alt_flows": "A1. **Cập nhật hoặc giải tán hội đồng dự thảo**: Trước khi Trưởng khoa ban hành nghị quyết lịch bảo vệ, Giáo vụ khoa có thể điều chỉnh phòng hoặc chuyển sinh viên giữa các hội đồng.",
        "exc_flows": "E1. **Xóa hội đồng đã có lịch phê duyệt hoặc điểm chấm**: Hệ thống chặn xóa để bảo vệ toàn vẹn khóa ngoại và dữ liệu đánh giá.",
    },
    "UC-DEF-03": {
        "goal": "Cho phép Trưởng khoa phân công và thẩm định thành phần chuyên môn của từng hội đồng bảo vệ (Chủ tịch, Thư ký hội đồng, Phản biện, Ủy viên) bảo đảm không xung đột lợi ích với giảng viên hướng dẫn.",
        "trigger": "Trưởng khoa truy cập trang phân công thành viên hội đồng (`src/dean/committees.php`).",
        "preconditions": "- Phiên đăng nhập có vai trò duy nhất `dean` (`checkRole('dean')`).\n- Hội đồng bảo vệ đã được khởi tạo (`UC-DEF-02`) và có danh sách sinh viên dự kiến.",
        "postconditions": "- **Thành công**: Danh sách thành viên hội đồng và vai trò chuyên môn được lưu vào `council_members`/`defense_council_members` thỏa mãn ràng buộc không xung đột GVHD.\n- **Thất bại**: Từ chối phân công nếu phát hiện giảng viên ngồi chấm chính sinh viên mình hướng dẫn hoặc trùng vai trò bất hợp lệ.",
        "main_flow": "1. [Trưởng khoa] Mở `dean/committees.php` và chọn hội đồng cần phân công -> Hệ thống: Nạp danh sách giảng viên khả dụng, chuyên môn và danh sách GVHD của các sinh viên trong hội đồng.\n2. [Trưởng khoa] Chỉ định Chủ tịch, Thư ký hội đồng (Giảng viên), Phản biện và Ủy viên (có thể mở rộng gọi gợi ý tối ưu DDSS `UC-DDS-03`) -> Hệ thống: Kiểm tra quy tắc chống xung đột lợi ích.\n3. [Trưởng khoa] Lưu quyết định phân công thành phần hội đồng -> Hệ thống: Ghi vào `council_members` và chốt sẵn sàng cho bước lập lịch.",
        "alt_flows": "A1. **Áp dụng gợi ý tối ưu từ DDSS (`UC-DDS-03 <<extend>> UC-DEF-03`)**: Trưởng khoa xem phương án gợi ý cân bằng tải và chuyên môn từ DDSS (nhãn `AI_SUGGESTED`) trước khi tự tay xác nhận phân công chính thức.",
        "exc_flows": "E1. **Xung đột lợi ích hướng dẫn – phản biện**: Hệ thống cảnh báo và chặn gán GVHD làm thành viên phản biện/chấm chéo trái quy chế.",
    },
    "UC-DEF-06": {
        "goal": "Cho phép Sinh viên và Giảng viên tra cứu lịch bảo vệ chính thức đã được Trưởng khoa phê duyệt (thời gian, phòng, thứ tự trình bày và danh sách thành viên hội đồng).",
        "trigger": "Sinh viên mở `src/student/defense-schedule.php` hoặc Giảng viên mở `src/lecturer/council.php` sau khi lịch bảo vệ được công bố.",
        "preconditions": "- Người dùng đăng nhập hợp lệ với vai trò `student` hoặc `lecturer`.\n- Lịch bảo vệ của đợt đã được Trưởng khoa phê duyệt chính thức (`UC-DEF-05`).",
        "postconditions": "- **Thành công**: Hiển thị lịch bảo vệ chính xác theo phạm vi cá nhân (sinh viên chỉ thấy ca của mình; giảng viên thấy các hội đồng được phân công), không thay đổi CSDL.\n- **Thất bại**: Hiển thị trạng thái chưa công bố lịch nếu đợt chưa hoàn tất phê duyệt.",
        "main_flow": "1. [Sinh viên / Giảng viên] Truy cập cổng xem lịch bảo vệ -> Hệ thống: Xác định mã người dùng từ phiên làm việc.\n2. [Hệ thống] Truy vấn `defense_schedules`, `defense_councils` và `council_members` thuộc phạm vi người dùng và trạng thái đã công bố -> Hệ thống: Trả danh sách ca bảo vệ, phòng, giờ và vai trò hội đồng.\n3. [Sinh viên / Giảng viên] Xem chi tiết thông tin hội đồng và tài liệu hướng dẫn buổi bảo vệ.",
        "alt_flows": "A1. **Lịch chưa có Dean Approval Token**: Hệ thống hiển thị thông báo trung thực lịch đang chờ phê duyệt, không để lộ bản nháp lịch nội bộ.",
        "exc_flows": "E1. **Sinh viên chưa đủ điều kiện bảo vệ**: Hiển thị rõ lý do chưa có tên trong lịch bảo vệ.",
    },
    "UC-DEF-07": {
        "goal": "Cho phép Giáo vụ khoa, Quản trị viên và Trưởng khoa khởi tạo, cập nhật, lưu trữ và kiểm soát biên bản họp hội đồng cùng bộ tài liệu tổ chức bảo vệ.",
        "trigger": "Giáo vụ khoa, Quản trị viên hoặc Trưởng khoa truy cập `src/admin/minutes_management.php` trước, trong hoặc sau phiên bảo vệ.",
        "preconditions": "- Phiên thuộc nhóm `checkRoles(['dean', 'secretary', 'admin'])` (chặn `it_admin`, `student`, `enterprise`).\n- Hội đồng bảo vệ đã được thành lập và có lịch bảo vệ hợp lệ.",
        "postconditions": "- **Thành công**: Biên bản hội đồng và tài liệu đính kèm được lưu trữ chuẩn hóa, thoát mã XSS an toàn và sẵn sàng phục vụ đối soát/chốt điểm.\n- **Thất bại**: Từ chối tệp sai định dạng/quá dung lượng hoặc yêu cầu thiếu CSRF.",
        "main_flow": "1. [Giáo vụ khoa / Quản trị viên / Trưởng khoa] Mở `admin/minutes_management.php` chọn hội đồng bảo vệ -> Hệ thống: Hiển thị danh sách phiên bảo vệ và tình trạng biên bản.\n2. [Giáo vụ khoa / Quản trị viên] Soạn thảo nội dung biên bản hoặc tải lên bản biên bản đã ký của hội đồng -> Hệ thống: Kiểm tra CSRF, lọc XSS và lưu bản ghi tài liệu.\n3. [Trưởng khoa / Giáo vụ khoa] Đối chiếu, xác nhận hoàn thiện hồ sơ biên bản và xuất bản in khi cần.",
        "alt_flows": "A1. **Cập nhật ghi chú hỏi đáp hội đồng**: Giảng viên đảm nhiệm vai trò Thư ký hội đồng phối hợp cung cấp nội dung nhận xét để đưa vào biên bản chính thức.",
        "exc_flows": "E1. **Chặn truy cập sai vai trò**: Vai trò `it_admin`, `student` và `enterprise` bị từ chối truy cập HTTP 403 tại route.",
    },
    "UC-EVA-04": {
        "goal": "Cho phép Sinh viên gửi đơn khiếu nại hoặc đề nghị phúc khảo điểm đánh giá khóa luận/thực tập trong thời hạn quy định sau khi công bố kết quả.",
        "trigger": "Sinh viên chọn chức năng gửi đơn phúc khảo tại `src/student/appeal_grade.php` từ màn hình kết quả đánh giá.",
        "preconditions": "- Sinh viên đăng nhập vai trò `student` và sở hữu đăng ký đã có kết quả điểm công bố.\n- Đang trong thời hạn cho phép nộp đơn phúc khảo và chưa có đơn đang chờ xử lý trùng lặp.",
        "postconditions": "- **Thành công**: Đơn phúc khảo được lưu vào bảng `grade_appeals` ở trạng thái `pending` kèm lý do và minh chứng (nếu có), đồng thời tạm chặn cấp chứng chỉ hoàn tất cho tới khi giải quyết.\n- **Thất bại**: Từ chối nếu quá hạn phúc khảo, thiếu lý do hoặc vi phạm quyền sở hữu bản ghi.",
        "main_flow": "1. [Sinh viên] Truy cập `student/appeal_grade.php` -> Hệ thống: Kiểm tra quyền sở hữu bản ghi điểm và điều kiện thời hạn phúc khảo.\n2. [Sinh viên] Nhập nội dung khiếu nại, điểm thành phần cần xem xét lại và gửi biểu mẫu kèm CSRF -> Hệ thống: Xác thực dữ liệu đầu vào.\n3. [Hệ thống] Ghi bản ghi mới vào `grade_appeals` với trạng thái chờ xử lý và gửi thông báo tới Trưởng khoa/Giáo vụ khoa.",
        "alt_flows": "A1. **Theo dõi tiến độ xử lý đơn**: Sinh viên xem lại trạng thái đơn phúc khảo (`pending`, `approved`, `rejected`) và kết luận giải quyết của Trưởng khoa.",
        "exc_flows": "E1. **Gửi đơn trùng lặp hoặc giả mạo mã đăng ký**: Hệ thống chặn gửi trùng và kiểm tra chặt `student_id = currentUser()` chống IDOR.",
    },
    "UC-EVA-05": {
        "goal": "Cho phép Trưởng khoa xem xét, thẩm định và ra quyết định chính thức (`SCHOOL_AUTHORITATIVE`) chấp thuận hoặc từ chối đơn phúc khảo điểm của sinh viên.",
        "trigger": "Trưởng khoa truy cập danh sách đơn phúc khảo chờ giải quyết tại `src/dean/appeals.php`.",
        "preconditions": "- Phiên đăng nhập có vai trò `dean` cho hành động ra quyết định cuối (Giáo vụ khoa và Quản trị viên chỉ được theo dõi hàng đợi tại `admin/appeals_management.php`).\n- Tồn tại đơn phúc khảo ở trạng thái `pending` trong bảng `grade_appeals`.",
        "postconditions": "- **Thành công**: Quyết định phúc khảo, điểm điều chỉnh (nếu chấp thuận) và biên bản giải quyết được lưu chính tắc; nhật ký kiểm toán được ghi nhận và sinh viên nhận thông báo.\n- **Thất bại**: Giữ nguyên trạng thái đơn nếu thiếu nội dung kết luận hoặc vượt thẩm quyền route.",
        "main_flow": "1. [Trưởng khoa] Mở `dean/appeals.php` xem hồ sơ bài nộp, phiếu chấm gốc và nội dung đơn phúc khảo -> Hệ thống: Tải đầy đủ ngữ cảnh đánh giá của sinh viên.\n2. [Trưởng khoa] Nhập kết luận thẩm định, quyết định giữ nguyên hay điều chỉnh điểm và xác nhận kèm CSRF -> Hệ thống: Kiểm tra thẩm quyền `dean` và tính hợp lệ thang điểm.\n3. [Hệ thống] Cập nhật trạng thái `grade_appeals`, đồng bộ bảng điểm trong giao dịch nguyên tử nếu có điều chỉnh và ghi nhật ký kiểm toán.",
        "alt_flows": "A1. **Theo dõi hàng đợi hành chính**: Giáo vụ khoa và Quản trị viên theo dõi danh sách đơn phúc khảo tại `admin/appeals_management.php` nhưng bị chặn thực hiện quyết định thay Trưởng khoa.",
        "exc_flows": "E1. **Từ chối vai trò không có thẩm quyền phê duyệt**: Các yêu cầu ra quyết định phúc khảo từ `secretary`, `it_admin`, `lecturer` bị chặn ở tầng kiểm soát truy cập.",
    },
    "UC-TRU-02": {
        "goal": "Cho phép Quản trị viên và Trưởng khoa phát hành, kích hoạt công khai hoặc thu hồi chứng chỉ học thuật số cho hồ sơ đã hoàn tất học vụ; luôn bao hàm bước chuẩn hóa RFC 8785 (JCS) và ký số Ed25519 (`<<include>> UC-TRU-01`).",
        "trigger": "Quản trị viên hoặc Trưởng khoa kích hoạt phát hành chứng chỉ sau khi hoàn tất học vụ (`UC-EVA-09`) hoặc quản trị vòng đời chứng chỉ đã cấp.",
        "preconditions": "- Hồ sơ sinh viên đã đạt trạng thái hoàn tất học vụ (`finalized`, không còn phúc khảo chờ xử lý).\n- Khóa ký số tổ chức Ed25519 được cấu hình hợp lệ trong môi trường máy chủ.",
        "postconditions": "- **Thành công**: Bản ghi chứng chỉ số được tạo trong `academic_credentials` kèm `canonical_payload_json`, `payload_sha256`, chữ ký số Ed25519 và token xác thực công khai 64 ký tự hex (trạng thái `ACTIVE`).\n- **Thất bại**: Lỗi hạ tầng chứng thực được cô lập hoàn toàn, không làm hoàn tác kết quả điểm học vụ đã chốt.",
        "main_flow": "1. [Quản trị viên / Trưởng khoa] Chọn hồ sơ đủ điều kiện phát hành chứng chỉ số -> Hệ thống: Kiểm tra lại bất biến hoàn tất học vụ và trích xuất tập thuộc tính Zero-PII.\n2. [Hệ thống] Thực thi bắt buộc `UC-TRU-01` để chuẩn hóa JSON chính tắc theo RFC 8785 (JCS), tính `payload_sha256` và ký số Ed25519 -> Hệ thống: Nhận cặp mã băm và chữ ký hợp lệ.\n3. [Hệ thống] Lưu chứng chỉ số vào `academic_credentials` và kích hoạt mã tra cứu công khai (có thể mở rộng gắn dấu thời gian TSA qua `UC-TRU-04`).",
        "alt_flows": "A1. **Thu hồi hoặc tái cấp chứng chỉ**: Khi có quyết định đính chính học vụ sau mở khóa điểm, Quản trị viên thu hồi phiên bản chứng chỉ cũ (`REVOKED`) và phát hành phiên bản mới có truy vết.",
        "exc_flows": "E1. **Thiếu khóa ký hoặc hồ sơ chưa đủ điều kiện**: Từ chối phát hành chứng chỉ và ghi rõ hạng mục học vụ còn thiếu (`NOT_ELIGIBLE`).",
    },
    "UC-TRU-03": {
        "goal": "Cho phép Quản trị kỹ thuật gộp lô các mã băm chứng chỉ số thành cây nhị phân Merkle và gửi giao dịch neo gốc Merkle (`bytes32`) lên hợp đồng thông minh `AcademicAnchor.sol` trên mạng EVM (Ethereum Sepolia / Ganache cục bộ) theo nguyên tắc hậu kiểm Zero-PII.",
        "trigger": "Quản trị kỹ thuật chạy lệnh gộp lô và neo gốc Merkle qua CLI hoặc công cụ quản trị vận hành (`MerkleBatchService` / `scripts/`).",
        "preconditions": "- Có ít nhất một chứng chỉ số đã phát hành (`UC-TRU-02`) có `payload_sha256` chưa được neo lô.\n- Điểm cuối EVM RPC (Sepolia/Ganache), địa chỉ hợp đồng `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da` và ví owner hợp lệ được cấu hình.",
        "postconditions": "- **Thành công**: Gốc cây Merkle được neo bất biến on-chain với độ phức tạp $O(1)$ giao dịch mỗi lô; `merkle_root`, `merkle_proof_json` và `anchor_tx_hash` được cập nhật vào `academic_credentials`.\n- **Thất bại**: Nếu mạng RPC gián đoạn hoặc hết gas, giao dịch được đánh dấu chờ thử lại mà không ảnh hưởng dữ liệu học vụ hay chữ ký Ed25519 cục bộ.",
        "main_flow": "1. [Quản trị kỹ thuật] Khởi chạy tác vụ gom lô Merkle cho các chứng chỉ chờ neo -> Hệ thống: Tập hợp danh sách `payload_sha256` theo thứ tự xác định.\n2. [Hệ thống] Xây dựng cây nhị phân Merkle tính gốc `merkleRoot` (`CHAR(64) ASCII`) và đường dẫn chứng minh `merkle_proof_json` cho từng lá -> Hệ thống: Xác minh cục bộ toàn bộ nhánh chứng minh.\n3. [Hệ thống] Gửi giao dịch `anchorBatch`/`anchorRoot` chứa duy nhất gốc `bytes32` (0 byte PII) tới `Mạng Blockchain (EVM)` -> Mạng Blockchain: Khớp quyền `onlyOwner`, chống neo trùng gốc và trả về `anchor_tx_hash`.\n4. [Hệ thống] Lưu `merkle_root`, `merkle_proof_json` và `anchor_tx_hash` vào `academic_credentials`.",
        "alt_flows": "A1. **Chế độ kiểm thử EVM cục bộ (Ganache chain 1337)**: Cho phép đo chính xác chi phí gas (115.898 gas/lô) và kiểm định kịch bản giả mạo trước khi neo lên Ethereum Sepolia (chain 11155111).",
        "exc_flows": "E1. **Lỗi kết nối RPC hoặc gốc đã neo trước đó**: Hợp đồng `AcademicAnchor.sol` hoàn tác giao dịch trùng lặp; hệ thống giữ nguyên bằng chứng cục bộ và ghi nhật ký vận hành.",
    },
    "UC-OPS-01": {
        "goal": "Cho phép mọi người dùng đã xác thực xem bảng điều khiển tổng quan và các chỉ số KPI học vụ phù hợp với phạm vi quyền hạn của từng vai trò.",
        "trigger": "Người dùng đã đăng nhập truy cập trang chủ cổng vai trò (`student/dashboard.php`, `lecturer/dashboard.php`, `dean/dashboard.php`, `admin/dashboard.php`, `enterprise/dashboard.php`).",
        "preconditions": "- Phiên làm việc hợp lệ thuộc một trong 7 vai trò hệ thống (`A00`).",
        "postconditions": "- **Thành công**: Hiển thị trung thực các chỉ số tiến độ, thống kê trạng thái đăng ký/nộp bài/đánh giá thuộc phạm vi vai trò mà không làm thay đổi dữ liệu nền.\n- **Thất bại**: Từ chối truy cập cổng không đúng vai trò (HTTP 403) và hiển thị trung thực trạng thái rỗng/không khả dụng thay vì bịa số `0`.",
        "main_flow": "1. [Người dùng đã xác thực] Mở trang bảng điều khiển cổng làm việc -> Hệ thống: Xác định vai trò, mã người dùng và đợt học vụ hiện hành.\n2. [Hệ thống] Tổng hợp các chỉ số KPI theo đúng phạm vi dữ liệu được phép (cá nhân với SV/GV/DN; cấp khoa/trường với Trưởng khoa/Giáo vụ/Quản trị viên) -> Hệ thống: Tính tỷ lệ hoàn thành, cảnh báo mốc sắp đến hạn.\n3. [Hệ thống] Kết xuất bảng điều khiển thích ứng đa thiết bị (Executive Bento) và hỗ trợ làm mới số liệu.",
        "alt_flows": "A1. **Lọc theo đợt học vụ**: Cán bộ quản lý chuyển đổi giữa các học kỳ/đợt đăng ký để so sánh tỷ lệ hoàn thành và phân bố trạng thái.",
        "exc_flows": "E1. **Đợt học vụ chưa có dữ liệu**: Hiển thị thông báo trạng thái chưa có bản ghi thay vì giả lập số liệu.",
    },
    "UC-OPS-02": {
        "goal": "Cho phép Quản trị viên, Giáo vụ khoa và Trưởng khoa xuất báo cáo tổng hợp Excel/CSV, biểu mẫu quy chế BM22, bảng điểm và gói hồ sơ nén ZIP/PDF hàng loạt phục vụ lưu trữ và báo cáo đào tạo.",
        "trigger": "Quản trị viên, Giáo vụ khoa hoặc Trưởng khoa truy cập Trung tâm xuất báo cáo (`src/admin/export_center.php`, `src/admin/export_results.php`, `src/api/export_bm22.php`).",
        "preconditions": "- Phiên đăng nhập thuộc nhóm `admin`, `secretary` hoặc `dean` có quyền `REPORT_EXPORT`.\n- Tồn tại dữ liệu học vụ hợp lệ trong đợt được chọn.",
        "postconditions": "- **Thành công**: Tệp Excel/CSV, biểu mẫu BM22 hoặc tệp nén ZIP/PDF được kết xuất chính xác theo bộ lọc đợt/ngành/hội đồng và tải về máy người dùng.\n- **Thất bại**: Báo lỗi thân thiện khi tập lọc rỗng hoặc từ chối HTTP 403 với vai trò không được phép.",
        "main_flow": "1. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Mở `admin/export_center.php`, chọn loại báo cáo (danh sách ĐK, phân công hội đồng, bảng điểm tổng hợp, BM22, gói hồ sơ) và tiêu chí lọc -> Hệ thống: Xác thực vai trò và tham số lọc.\n2. [Hệ thống] Truy vấn dữ liệu tổng hợp từ CSDL chuẩn hóa và định dạng đúng mẫu bảng biểu quy chế -> Hệ thống: Sinh luồng tệp Excel/CSV/PDF/ZIP.\n3. [Hệ thống] Thiết lập header tải tệp an toàn và gửi tệp kết quả về trình duyệt người dùng.",
        "alt_flows": "A1. **Xuất biểu mẫu BM22 riêng theo hội đồng**: Chọn mã hội đồng cụ thể để kết xuất trực tiếp bảng tổng hợp điểm chuẩn quy chế.",
        "exc_flows": "E1. **Lưu ý bảo mật CSRF trên `api/export_bulk.php`**: Báo cáo kiểm định ghi nhận biểu mẫu POST sang `api/export_bulk.php` còn cần bổ sung kiểm tra CSRF đồng nhất ở đợt nâng cấp phần mềm kế tiếp.",
    },
    "UC-OPS-03": {
        "goal": "Cho phép mọi người dùng đã xác thực xem danh sách thông báo cá nhân trong ứng dụng, lọc thông báo chưa đọc và đánh dấu đã đọc đối với các thông báo gửi tới chính tài khoản của mình.",
        "trigger": "Người dùng đã đăng nhập mở biểu tượng chuông thông báo hoặc trang thông báo trên cổng vai trò (`*/notifications.php`).",
        "preconditions": "- Phiên làm việc hợp lệ thuộc một trong 7 vai trò hệ thống (`A00`).",
        "postconditions": "- **Thành công**: Trạng thái đã đọc (`is_read`) của thông báo thuộc quyền sở hữu người dùng được cập nhật trong bảng `notifications`.\n- **Thất bại**: Từ chối thao tác chéo IDOR lên thông báo của tài khoản khác.",
        "main_flow": "1. [Người dùng đã xác thực] Mở trung tâm thông báo cá nhân -> Hệ thống: Truy vấn bảng `notifications` theo `user_id = currentUser()` sắp xếp mới nhất trước.\n2. [Người dùng đã xác thực] Đọc chi tiết thông báo hoặc chọn đánh dấu đã đọc -> Hệ thống: Xác thực quyền sở hữu bản ghi và cập nhật `is_read = 1`.",
        "alt_flows": "A1. **Đánh dấu đã đọc tất cả**: Người dùng chọn đánh dấu toàn bộ thông báo chưa đọc của riêng mình trong một thao tác.",
        "exc_flows": "E1. **Chặn truy cập chéo IDOR**: Không cho phép đọc hoặc đánh dấu thông báo thuộc `user_id` khác.",
    },
    "UC-OPS-04": {
        "goal": "Cho phép Quản trị viên, Giáo vụ khoa và Trưởng khoa soạn thảo, phân nhóm đối tượng nhận và phát hành thông báo học vụ chung toàn khoa hoặc theo đợt đăng ký.",
        "trigger": "Quản trị viên, Giáo vụ khoa hoặc Trưởng khoa truy cập trang quản lý thông báo chung (`src/admin/announcements.php`).",
        "preconditions": "- Phiên đăng nhập thuộc nhóm quản lý (`admin`, `secretary`, `dean`); thao tác POST kèm `csrf_token` hợp lệ (tuyệt đối chặn `student`, `lecturer`, `enterprise`).",
        "postconditions": "- **Thành công**: Bản ghi thông báo chung được lưu vào `announcements` và phát tới danh sách người nhận mục tiêu trong `notifications`.\n- **Thất bại**: Từ chối HTTP 403 khi sai vai trò hoặc thiếu `csrf_token`.",
        "main_flow": "1. [Quản trị viên / Giáo vụ khoa / Trưởng khoa] Mở `admin/announcements.php` và nhập tiêu đề, nội dung, nhóm đối tượng nhận -> Hệ thống: Kiểm tra vai trò và `csrf_token`.\n2. [Hệ thống] Lưu bản ghi vào `announcements` và đồng bộ phát thông báo tới các tài khoản thuộc phạm vi đợt/nhóm nhận -> Hệ thống: Trả xác nhận phát hành thành công.",
        "alt_flows": "A1. **Thu hồi hoặc xóa thông báo**: Cán bộ quản lý gửi yêu cầu POST kèm CSRF để gỡ thông báo đã hết hiệu lực.",
        "exc_flows": "E1. **Chặn leo thang quyền**: Sinh viên, Giảng viên và Doanh nghiệp không có quyền truy cập `admin/announcements.php`.",
    },
}
# ---------------------------------------------------------------------------
RELATIONS = [
    # 5 Textbook <<include>> relations (mandatory factored-out sub-behavior)
    {"type": "include", "from": "UC-DDS-02", "to": "UC-DDS-01", "label": "«include»",
     "rationale": "Phân tích phễu tiến độ và tải hướng dẫn luôn bắt buộc khởi tạo ảnh chụp dữ liệu DDSS cô lập nhất quán (UC-DDS-01) để bảo đảm tính toàn vẹn số liệu."},
    {"type": "include", "from": "UC-DDS-03", "to": "UC-DDS-01", "label": "«include»",
     "rationale": "Tối ưu hóa phân công hội đồng DDSS luôn bắt buộc đọc dữ liệu đầu vào từ ảnh chụp DDSS nhất quán (UC-DDS-01)."},
    {"type": "include", "from": "UC-DDS-04", "to": "UC-DDS-01", "label": "«include»",
     "rationale": "Phân tích khoảng trống kỹ năng tự khai báo luôn bắt buộc khởi tạo ngữ cảnh và ảnh chụp DDSS (UC-DDS-01)."},
    {"type": "include", "from": "UC-DDS-05", "to": "UC-DDS-01", "label": "«include»",
     "rationale": "Mô phỏng kịch bản What-If và xuất báo cáo DDSS luôn bắt buộc chạy trên ảnh chụp dữ liệu nhất quán (UC-DDS-01)."},
    {"type": "include", "from": "UC-TRU-02", "to": "UC-TRU-01", "label": "«include»",
     "rationale": "Mọi quy trình phát hành chứng chỉ học thuật số (UC-TRU-02) đều bắt buộc thực thi chuẩn hóa JSON chính tắc RFC 8785 (JCS) và ký số Ed25519 (UC-TRU-01)."},

    # 8 Textbook <<extend>> relations (FROM extending UC -> TO standalone base UC, explicit EP + condition)
    {"type": "extend", "from": "UC-ID-03", "to": "UC-ID-01", "label": "«extend»",
     "extension_point": "Quên mật khẩu tại màn hình đăng nhập",
     "condition": "Người dùng chưa xác thực quên mật khẩu và chọn khôi phục qua email",
     "rationale": "Đăng nhập (UC-ID-01) hoàn toàn có ý nghĩa độc lập; khôi phục mật khẩu (UC-ID-03) chỉ mở rộng khi người dùng không nhớ mật khẩu."},
    {"type": "extend", "from": "UC-AI-01", "to": "UC-TOP-01", "label": "«extend»",
     "extension_point": "Tìm kiếm ngữ nghĩa nâng cao",
     "condition": "Sinh viên bật chế độ truy hồi lai BM25–Semantic và dịch vụ AI/Vector khả dụng",
     "rationale": "Tra cứu danh mục đề tài (UC-TOP-01) hoạt động đầy đủ độc lập bằng bộ lọc/từ khóa; tìm kiếm ngữ nghĩa AI (UC-AI-01) là hành vi mở rộng tùy chọn và có hạ cấp an toàn."},
    {"type": "extend", "from": "UC-TOP-05", "to": "UC-TOP-04", "label": "«extend»",
     "extension_point": "Rà soát trùng lặp trước khi phê duyệt",
     "condition": "Trưởng khoa kích hoạt kiểm tra trùng lặp/chất lượng đề tài trước khi quyết định",
     "rationale": "Thẩm định và phê duyệt đề tài (UC-TOP-04) hoạt động độc lập; kiểm tra trùng lặp (UC-TOP-05) mở rộng hỗ trợ quyết định khi cần rà soát sâu."},
    {"type": "extend", "from": "UC-ENT-11", "to": "UC-ENT-04", "label": "«extend»",
     "extension_point": "Gợi ý ứng viên Opt-in",
     "condition": "Doanh nghiệp kích hoạt bộ gợi ý AI Talent Hunter khi tuyển thực tập sinh",
     "rationale": "Xét duyệt hồ sơ thực tập (UC-ENT-04) vận hành độc lập trên đơn ứng tuyển; AI Talent Hunter (UC-ENT-11) mở rộng tìm kiếm thêm sinh viên đã Opt-in."},
    {"type": "extend", "from": "UC-TRU-06", "to": "UC-SUB-05", "label": "«extend»",
     "extension_point": "Công chứng dấu vân tay SHTT",
     "condition": "Bản nộp cuối kỳ kèm mã nguồn hoặc luận văn đủ điều kiện ghi sổ cái bản quyền phi DRM",
     "rationale": "Nộp khóa luận cuối kỳ (UC-SUB-05) hoàn tất độc lập; ghi nhận dấu vân tay bản quyền (UC-TRU-06) mở rộng công chứng Proof of Existence không chặn quy trình nộp bài."},
    {"type": "extend", "from": "UC-DDS-03", "to": "UC-DEF-03", "label": "«extend»",
     "extension_point": "Gợi ý tối ưu hóa thành phần hội đồng",
     "condition": "Trưởng khoa kích hoạt gợi ý phân công hội đồng từ phân hệ DDSS",
     "rationale": "Phân công thành viên hội đồng (UC-DEF-03) là quyết định độc lập của Trưởng khoa; DDSS (UC-DDS-03) chỉ mở rộng cung cấp phương án gợi ý tham khảo (AI_SUGGESTED)."},
    {"type": "extend", "from": "UC-TRU-04", "to": "UC-TRU-02", "label": "«extend»",
     "extension_point": "Gắn dấu thời gian độc lập RFC 3161",
     "condition": "Dịch vụ TSA được bật và phản hồi hợp lệ (cô lập lỗi)",
     "rationale": "Phát hành chứng chỉ số với chữ ký Ed25519 (UC-TRU-02) vẫn hợp lệ độc lập; dấu thời gian RFC 3161 (UC-TRU-04) là phần mở rộng hậu kiểm không chặn cấp chứng chỉ nếu TSA gián đoạn."},
    {"type": "extend", "from": "UC-TRU-02", "to": "UC-EVA-09", "label": "«extend»",
     "extension_point": "Kích hoạt phát hành chứng chỉ hậu kiểm",
     "condition": "Hồ sơ hoàn tất học vụ được xác nhận hợp lệ và cơ chế hậu kiểm được kích hoạt",
     "rationale": "Hoàn tất đánh giá học vụ (UC-EVA-09) thuộc Academic Core phải hoàn thành độc lập; phát hành chứng chỉ số (UC-TRU-02) mở rộng hậu kiểm theo nguyên tắc cô lập lỗi (Post-Fact)."},

    # 1 Textbook UC Generalization (Liskov substitutability)
    {"type": "generalization", "from": "UC-ID-05", "to": "UC-ID-04", "label": "",
     "rationale": "Quản lý kỹ năng tự khai báo và tùy chọn chia sẻ ứng viên Opt-in (UC-ID-05, dành riêng cho Sinh viên tại src/student/profile.php) là trường hợp chuyên biệt hóa của Quản lý hồ sơ cá nhân (UC-ID-04), tách biệt tuyệt đối khỏi Hồ sơ học thuật điện tử E-Profile (UC-EPR-01)."},
]

# ---------------------------------------------------------------------------
# 5. 5 NON-UC TECHNICAL / UI / DEV FUNCTIONS (Preserving 97/97 FN = 100% Scope)
# ---------------------------------------------------------------------------
NON_UC_FUNCTIONS = [
    {"fn_id": "FN-G08-03", "old_uc_id": "UC-SUB-09", "classification": "Hạ tầng kỹ thuật dùng chung (Infrastructure Capability)",
     "reason": "Tải và lưu trữ tệp qua Proxy phân quyền (`src/download.php`, `GoogleDriveService`) là cơ chế bảo mật/lưu trữ hạ tầng phục vụ chung cho UC-SUB-01, UC-SUB-03, UC-SUB-05, UC-SUB-06, không phải mục tiêu nghiệp vụ độc lập (OMG UML 2.5.1).",
     "supported_ucs": ["UC-SUB-01", "UC-SUB-03", "UC-SUB-05", "UC-SUB-06"]},
    {"fn_id": "FN-G19-04", "old_uc_id": "UC-OPS-06", "classification": "Điểm kiểm tra hạ tầng vận hành (DevOps Health Probe)",
     "reason": "Endpoint `api/health.php` phục vụ Docker/trình giám sát hạ tầng kiểm tra liveness/readiness, không phải Use Case nghiệp vụ của tác nhân người dùng.",
     "supported_ucs": ["UC-OPS-06"]},
    {"fn_id": "FN-G20-03", "old_uc_id": "UC-EXT-03", "classification": "Trang giới thiệu tĩnh (Public Landing Page)",
     "reason": "Trang giới thiệu công khai `src/index.php` chỉ cung cấp thông tin tổng quan và điều hướng đăng nhập, không có giao dịch nghiệp vụ cốt lõi.",
     "supported_ucs": ["UC-ID-01"]},
    {"fn_id": "FN-G20-04", "old_uc_id": "UC-OPS-04", "classification": "Tiện ích điều hướng giao diện (Cross-cutting UI Utility)",
     "reason": "Thanh tìm kiếm toàn cục `api/global_search.php` và điều hướng SPA là tiện ích hỗ trợ giao diện dùng chung, không phải Use Case nghiệp vụ độc lập.",
     "supported_ucs": ["UC-OPS-01"]},
    {"fn_id": "FN-G20-05", "old_uc_id": "UC-EXT-03", "classification": "Công cụ phát triển và kiểm thử nội bộ (Non-Production Dev/Mock Tools)",
     "reason": "Bộ mô phỏng ERP (`api_mock/erp_api.php`), kịch bản gieo dữ liệu (`dev_tools/`, `scripts/`) chỉ phục vụ phát triển/kiểm thử kỹ thuật, bị loại khỏi mô hình nghiệp vụ vận hành.",
     "supported_ucs": ["UC-ACA-05"]},
]

# ---------------------------------------------------------------------------
# 6. 21 DIAGRAM ARCHITECTURES (1 Overview + 6 Actor Views + 14 Module Views)
#    Placement: Key views in Chapter 2 Section 2.2; Remaining detailed views in Appendix A.1
# ---------------------------------------------------------------------------
DIAGRAMS = [
    # 1. System Overview (Package/Subsystem Overview — ZERO fake UC-SYS-* ovals!)
    {
        "id": "UC-00",
        "slug": "UC-00_System_Overview",
        "view_type": "overview",
        "placement": "chapter2",
        "label": "fig:uc_00_overview",
        "title": "Tổng quan Use Case hệ thống Smart-Thesis (14 phân hệ)",
        "caption": "Sơ đồ Use Case tổng quan hệ thống Smart-Thesis theo 14 phân hệ nghiệp vụ và 15 tác nhân ngoài (UC-00)",
        "description": "Biểu diễn ranh giới hệ thống Smart-Thesis với 14 phân hệ nghiệp vụ phân theo ba tầng thẩm quyền (Academic Core, Academic Intelligence/DDSS, Trust/Blockchain) cùng quản trị vận hành, ánh xạ đầy đủ 8 tác nhân người dùng/công khai và 7 tác nhân hệ thống ngoài mà không phát sinh Use Case tổng hợp giả.",
        "left_actors": ["A01", "A02", "A03", "A04", "A05", "A06", "A07", "A08"],
        "right_actors": ["S01", "S02", "S03", "S04", "S05", "S06", "S07"],
        "domains": [d["id"] for d in DOMAINS],
    },
    # 2. 6 Actor Views (A01, A02, A03, A04, A05, A06)
    {
        "id": "UC-A01",
        "slug": "UC-A01_Student",
        "view_type": "actor",
        "pilot": True,
        "placement": "chapter2",
        "label": "fig:uc_a01_student",
        "title": "Góc nhìn tác nhân: Sinh viên",
        "caption": "Sơ đồ Use Case góc nhìn tác nhân Sinh viên (UC-A01)",
        "description": "Tổng hợp đầy đủ các mục tiêu nghiệp vụ của tác nhân Sinh viên trên 6 nhóm giai đoạn: Hồ sơ cá nhân & tự khai báo, Đề tài & Đăng ký (kèm mở rộng tìm kiếm ngữ nghĩa AI), Thực tập doanh nghiệp B2B, Tiến độ & Sản phẩm (kèm mở rộng SHTT phi DRM), Hỗ trợ hướng dẫn & Bảo vệ/Phúc khảo, và E-Profile/Chứng nhận số/NCKH TP2.",
        "left_actors": ["A01"],
        "right_actors": [],
        "groups": [
            {"name": "1. Tài khoản & Hồ sơ cá nhân (SELF_DECLARED)", "ucs": ["UC-ID-02", "UC-ID-04", "UC-ID-05", "UC-ACA-04"]},
            {"name": "2. Đề tài, AI gợi ý & Đăng ký", "ucs": ["UC-TOP-01", "UC-AI-01", "UC-AI-02", "UC-TOP-03", "UC-TOP-06", "UC-TOP-07", "UC-REG-01", "UC-REG-03"]},
            {"name": "3. Thực tập Doanh nghiệp B2B", "ucs": ["UC-ENT-04", "UC-ENT-05", "UC-ENT-08", "UC-ENT-10"]},
            {"name": "4. Đề cương, Tiến độ, Sản phẩm & Hỗ trợ", "ucs": ["UC-SUB-01", "UC-SUB-03", "UC-SUB-05", "UC-TRU-06", "UC-SUP-01", "UC-AI-03"]},
            {"name": "5. Bảo vệ, Kết quả & Sau bảo vệ", "ucs": ["UC-DEF-06", "UC-EVA-03", "UC-EVA-04", "UC-EVA-07", "UC-EVA-08"]},
            {"name": "6. E-Profile, Chứng nhận số & NCKH", "ucs": ["UC-EPR-01", "UC-EPR-02", "UC-TRU-05", "UC-EXT-01", "UC-OPS-01", "UC-OPS-03"]},
        ],
    },
    {
        "id": "UC-A02",
        "slug": "UC-A02_Lecturer",
        "view_type": "actor",
        "placement": "chapter2",
        "label": "fig:uc_a02_lecturer",
        "title": "Góc nhìn tác nhân: Giảng viên",
        "caption": "Sơ đồ Use Case góc nhìn tác nhân Giảng viên (UC-A02)",
        "description": "Thể hiện đầy đủ nghiệp vụ chuyên môn của Giảng viên gồm quản lý đề tài, xét duyệt đăng ký trực tiếp, thẩm định đề cương/nhật ký tuần/sản phẩm cuối, phản hồi hỗ trợ SLA, tham gia hội đồng bảo vệ, chấm điểm đa nguồn, yêu cầu mở khóa điểm, xem E-Profile sinh viên hướng dẫn và sử dụng cảnh báo sức khỏe tiến độ AI.",
        "left_actors": ["A02"],
        "right_actors": [],
        "groups": [
            {"name": "1. Tài khoản, Thông báo & KPI", "ucs": ["UC-ID-02", "UC-ID-04", "UC-OPS-01", "UC-OPS-03"]},
            {"name": "2. Đề tài & Xét duyệt Đăng ký", "ucs": ["UC-TOP-02", "UC-TOP-06", "UC-TOP-07", "UC-REG-02", "UC-AI-02"]},
            {"name": "3. Hướng dẫn, Tiến độ, Hỗ trợ & Thực tập", "ucs": ["UC-SUB-02", "UC-SUB-04", "UC-SUB-06", "UC-SUP-02", "UC-ENT-08", "UC-AI-03"]},
            {"name": "4. Hội đồng, Chấm điểm, Sau bảo vệ & SHTT", "ucs": ["UC-DEF-06", "UC-EVA-01", "UC-EVA-06", "UC-EVA-07", "UC-EPR-01", "UC-TRU-06"]},
        ],
    },
    {
        "id": "UC-A03",
        "slug": "UC-A03_Dean",
        "view_type": "actor",
        "placement": "chapter2",
        "label": "fig:uc_a03_dean",
        "title": "Góc nhìn tác nhân: Trưởng khoa",
        "caption": "Sơ đồ Use Case góc nhìn tác nhân Trưởng khoa (UC-A03)",
        "description": "Thể hiện rõ thẩm quyền quyết định học vụ cao nhất cấp khoa (SCHOOL_AUTHORITATIVE) của Trưởng khoa: định mức, ngoại lệ, phê duyệt đề tài, điều chuyển GVHD, xử lý ca hỗ trợ leo thang, phân công hội đồng, phê duyệt nghị quyết lịch bảo vệ (Approval Token), chốt điểm, giải quyết phúc khảo, cấp chứng nhận hoàn tất và sử dụng trọn bộ phân hệ hỗ trợ ra quyết định DDSS.",
        "left_actors": ["A03"],
        "right_actors": [],
        "groups": [
            {"name": "1. Học vụ, Định mức & Phê duyệt Đề tài", "ucs": ["UC-ACA-01", "UC-ACA-02", "UC-ACA-04", "UC-TOP-04", "UC-TOP-05", "UC-TOP-07", "UC-REG-05", "UC-ENT-02"]},
            {"name": "2. Giám sát Đề cương & Hỗ trợ Leo thang", "ucs": ["UC-SUB-02", "UC-SUP-03", "UC-EPR-01", "UC-OPS-01", "UC-OPS-02", "UC-OPS-03", "UC-OPS-04"]},
            {"name": "3. Hội đồng, Phê duyệt Lịch & Chốt Điểm/Phúc khảo", "ucs": ["UC-DEF-03", "UC-DEF-05", "UC-DEF-07", "UC-EVA-02", "UC-EVA-05", "UC-EVA-06", "UC-EVA-07", "UC-EVA-09", "UC-TRU-02"]},
            {"name": "4. Hệ Hỗ trợ Ra quyết định Cấp khoa (DDSS)", "ucs": ["UC-DDS-02", "UC-DDS-03", "UC-DDS-04", "UC-DDS-05"]},
        ],
    },
    {
        "id": "UC-A04",
        "slug": "UC-A04_Secretary_Admin",
        "view_type": "actor",
        "placement": "chapter2",
        "label": "fig:uc_a04_admin_secretary",
        "title": "Góc nhìn tác nhân: Giáo vụ khoa và Quản trị viên",
        "caption": "Sơ đồ Use Case góc nhìn tác nhân Giáo vụ khoa và Quản trị viên (UC-A04)",
        "description": "Phân định minh bạch ranh giới quyền giữa Giáo vụ khoa (hỗ trợ hành chính cấp khoa: hồ sơ SV, điều kiện bảo vệ, lập hội đồng/lịch dự thảo, biên bản, giấy giới thiệu, xuất biểu mẫu) và Quản trị viên (điều hành toàn hệ thống: tài khoản RBAC, đợt học vụ, ERP, phân bổ Gale–Shapley, kiểm duyệt doanh nghiệp, gia hạn nộp muộn, mở khóa điểm, cấp phát chứng chỉ số và cấu hình), tách biệt hoàn toàn khỏi Quản trị kỹ thuật.",
        "left_actors": ["A04", "A05"],
        "right_actors": [],
        "groups": [
            {"name": "1. Hành chính Học vụ & Tài khoản Dùng chung", "ucs": ["UC-ID-07", "UC-ACA-03", "UC-ACA-06", "UC-ENT-05", "UC-EPR-01", "UC-OPS-02", "UC-OPS-04"]},
            {"name": "2. Tổ chức Bảo vệ & Biên bản (Cấp hành chính)", "ucs": ["UC-DEF-01", "UC-DEF-02", "UC-DEF-04", "UC-DEF-07"]},
            {"name": "3. Điều hành Hệ thống & Phê duyệt Quy trình (Quản trị viên)", "ucs": ["UC-ACA-01", "UC-ACA-02", "UC-ACA-05", "UC-TOP-02", "UC-TOP-05", "UC-REG-03", "UC-REG-04", "UC-REG-05", "UC-ENT-02", "UC-ENT-07", "UC-SUB-07"]},
            {"name": "4. Hoàn tất Đánh giá, Chứng chỉ, DDSS & Quản trị", "ucs": ["UC-EVA-02", "UC-EVA-06", "UC-EVA-07", "UC-EVA-09", "UC-TRU-02", "UC-DDS-02", "UC-DDS-04", "UC-AI-04", "UC-OPS-06"]},
        ],
    },
    {
        "id": "UC-A05",
        "slug": "UC-A05_Enterprise",
        "view_type": "actor",
        "placement": "chapter2",
        "label": "fig:uc_a05_enterprise",
        "title": "Góc nhìn tác nhân: Doanh nghiệp (cổng B2B)",
        "caption": "Sơ đồ Use Case góc nhìn tác nhân Doanh nghiệp trên cổng thực tập B2B (UC-A05)",
        "description": "Bao quát toàn bộ chu kỳ hợp tác thực tập của Doanh nghiệp đối tác: tự đăng ký, quản lý hồ sơ đơn vị, đăng và quản lý vị trí thực tập, xét tuyển hồ sơ (mở rộng gợi ý ứng viên Opt-in AI Talent Hunter), tiếp nhận sinh viên qua mã QR, xác nhận nhật ký tuần và chấm điểm, ký xác nhận phiếu đánh giá thực tập.",
        "left_actors": ["A07"],
        "right_actors": [],
        "groups": [
            {"name": "1. Đăng ký, Hồ sơ đơn vị & Tin tuyển dụng", "ucs": ["UC-ID-06", "UC-ID-02", "UC-ID-04", "UC-ENT-01", "UC-ENT-03"]},
            {"name": "2. Tuyển chọn, Tiếp nhận QR, Giám sát & Đánh giá", "ucs": ["UC-ENT-04", "UC-ENT-11", "UC-ENT-07", "UC-SUB-04", "UC-ENT-09", "UC-OPS-01", "UC-OPS-03"]},
        ],
    },
    {
        "id": "UC-A06",
        "slug": "UC-A06_ITAdmin_Public",
        "view_type": "actor",
        "placement": "appendix",
        "label": "fig:uc_a06_itadmin_public",
        "title": "Góc nhìn tác nhân: Quản trị kỹ thuật và Người tra cứu công khai",
        "caption": "Sơ đồ Use Case góc nhìn tác nhân Quản trị kỹ thuật và Người tra cứu công khai (UC-A06)",
        "description": "Tách riêng phạm vi vận hành hạ tầng CNTT của Quản trị kỹ thuật (tài khoản/RBAC, ERP, chỉ mục AI/Qdrant, gộp lô Merkle & neo EVM Sepolia, TSA, cấu hình/audit, sao lưu/khôi phục CLI) và phạm vi truy cập không đăng nhập của Người tra cứu công khai (đăng nhập, khôi phục mật khẩu, xác minh giấy giới thiệu, E-Profile và Portable Proof V1 không PII).",
        "left_actors": ["A06", "A08"],
        "right_actors": ["S02", "S03", "S04", "S05", "S06"],
        "groups": [
            {"name": "1. Vận hành Hạ tầng, AI & Blockchain (Quản trị kỹ thuật)", "ucs": ["UC-ID-07", "UC-ACA-05", "UC-AI-04", "UC-TRU-03", "UC-TRU-04", "UC-OPS-06", "UC-OPS-07"]},
            {"name": "2. Truy cập & Xác thực Công khai Zero-PII (Người tra cứu công khai)", "ucs": ["UC-ID-01", "UC-ID-03", "UC-ENT-06", "UC-EPR-02", "UC-TRU-05"]},
        ],
    },

    # 3. 14 Module / Subsystem Views (Core explanatory ones in Chapter 2; remaining in Appendix A.1)
    {
        "id": "UC-M01", "slug": "UC-M01_Identity_Accounts", "view_type": "module", "placement": "appendix",
        "label": "fig:uc_m01_identity",
        "title": "Phân hệ M01: Định danh, xác thực và quản lý tài khoản",
        "caption": "Sơ đồ Use Case phân hệ M01: Định danh, xác thực và quản lý tài khoản (UC-M01)",
        "description": "Đặc tả toàn bộ luồng định danh đa phương thức, khôi phục mật khẩu (<<extend>> Đăng nhập), hồ sơ cá nhân với chuyên biệt hóa kỹ năng tự khai báo & Opt-in của Sinh viên (tách biệt với E-Profile), đăng ký đối tác doanh nghiệp và quản trị RBAC.",
        "left_actors": ["A08", "A00", "A01", "A07", "A05", "A06", "A04"],
        "right_actors": ["S02", "S06"],
        "actor_generalizations": [("A01", "A00"), ("A07", "A00")],
        "groups": [
            {"name": "Xác thực & Khôi phục truy cập", "ucs": ["UC-ID-01", "UC-ID-03", "UC-ID-02", "UC-ID-06"]},
            {"name": "Hồ sơ cá nhân (SELF_DECLARED) & Quản trị RBAC", "ucs": ["UC-ID-04", "UC-ID-05", "UC-ID-07"]},
        ],
    },
    {
        "id": "UC-M02", "slug": "UC-M02_Academic_Management", "view_type": "module", "placement": "appendix",
        "label": "fig:uc_m02_academic",
        "title": "Phân hệ M02: Quản lý học vụ, định mức và đồng bộ ERP",
        "caption": "Sơ đồ Use Case phân hệ M02: Quản lý học vụ, định mức, ngoại lệ và đồng bộ ERP (UC-M02)",
        "description": "Mô hình hóa thiết lập đợt đăng ký và mốc thời gian, định mức hướng dẫn của giảng viên, hồ sơ điều kiện sinh viên, quy trình đơn ngoại lệ học vụ giữa Sinh viên và Trưởng khoa, quản lý biểu mẫu hành chính và đồng bộ đào tạo từ ERP (thủ công lẫn M2M).",
        "left_actors": ["A05", "A03", "A04", "A01", "A06"],
        "right_actors": ["S01"],
        "groups": [
            {"name": "Thiết lập Đợt, Định mức & Hồ sơ Học vụ", "ucs": ["UC-ACA-01", "UC-ACA-02", "UC-ACA-03", "UC-ACA-06"]},
            {"name": "Ngoại lệ Học vụ & Tích hợp ERP", "ucs": ["UC-ACA-04", "UC-ACA-05"]},
        ],
    },
    {
        "id": "UC-M03", "slug": "UC-M03_Topic_Management", "view_type": "module", "placement": "chapter2",
        "label": "fig:uc_m03_topics",
        "title": "Phân hệ M03: Quản lý, đề xuất và thẩm định đề tài",
        "caption": "Sơ đồ Use Case phân hệ M03: Quản lý, đề xuất, thẩm định và điều chỉnh đề tài (UC-M03)",
        "description": "Thể hiện vòng đời đề tài từ khởi tạo của Giảng viên/Sinh viên, tra cứu danh mục (có nhánh mở rộng tìm kiếm ngữ nghĩa AI UC-AI-01), thẩm định phê duyệt cấp khoa của Trưởng khoa (mở rộng kiểm tra trùng lặp UC-TOP-05) đến quy trình xin chỉnh sửa và chuyển đổi đề tài/GVHD.",
        "left_actors": ["A01", "A02", "A03", "A05"],
        "right_actors": ["S03"],
        "groups": [
            {"name": "Tra cứu & Đề xuất Đề tài", "ucs": ["UC-TOP-01", "UC-AI-01", "UC-TOP-02", "UC-TOP-03"]},
            {"name": "Thẩm định, Kiểm tra Trùng lặp & Điều chỉnh", "ucs": ["UC-TOP-04", "UC-TOP-05", "UC-TOP-06", "UC-TOP-07"]},
        ],
    },
    {
        "id": "UC-M04", "slug": "UC-M04_Registration_Allocation", "view_type": "module", "placement": "chapter2",
        "label": "fig:uc_m04_registration",
        "title": "Phân hệ M04: Đăng ký nguyện vọng và phân bổ đề tài",
        "caption": "Sơ đồ Use Case phân hệ M04: Đăng ký nguyện vọng, xét duyệt trực tiếp và phân bổ Gale–Shapley (UC-M04)",
        "description": "Phân tách rạch ròi giữa hai luồng ghép cặp: xét duyệt trực tiếp theo hạn ngạch đề tài/giảng viên (UC-REG-02) và phân bổ tự động theo lô Gale–Shapley do Quản trị viên hoặc Bộ lập lịch Cron kích hoạt (UC-REG-04), cùng hủy đăng ký và điều chuyển người hướng dẫn.",
        "left_actors": ["A01", "A02", "A03", "A05"],
        "right_actors": ["S07"],
        "groups": [
            {"name": "Đăng ký Nguyện vọng, Duyệt trực tiếp & Hủy đăng ký", "ucs": ["UC-REG-01", "UC-REG-02", "UC-REG-03"]},
            {"name": "Phân bổ tự động Gale–Shapley & Điều chuyển GVHD", "ucs": ["UC-REG-04", "UC-REG-05"]},
        ],
    },
    {
        "id": "UC-M05", "slug": "UC-M05_Enterprise_Internship", "view_type": "module", "placement": "chapter2",
        "label": "fig:uc_m05_enterprise",
        "title": "Phân hệ M05: Hợp tác doanh nghiệp và thực tập B2B",
        "caption": "Sơ đồ Use Case phân hệ M05: Hợp tác doanh nghiệp, giấy giới thiệu QR và thực tập B2B (UC-M05)",
        "description": "Trình bày đầy đủ hệ sinh thái thực tập B2B: quản lý hồ sơ đơn vị tách biệt với thẩm định pháp nhân doanh nghiệp, tin thực tập, ứng tuyển & xét duyệt (mở rộng AI Talent Hunter UC-ENT-11), cấp phát & xác minh giấy giới thiệu QR không PII, tiếp nhận QR, chuyển/đình chỉ đơn vị (tích hợp khảo sát rời đơn vị) và đánh giá hai chiều.",
        "left_actors": ["A07", "A01", "A02", "A05", "A03", "A04"],
        "right_actors": ["A08"],
        "groups": [
            {"name": "Pháp nhân Doanh nghiệp & Tuyển dụng Thực tập", "ucs": ["UC-ENT-01", "UC-ENT-02", "UC-ENT-03", "UC-ENT-04", "UC-ENT-11"]},
            {"name": "Giấy giới thiệu QR, Tiếp nhận, Chuyển đơn vị & Đánh giá", "ucs": ["UC-ENT-05", "UC-ENT-06", "UC-ENT-07", "UC-ENT-08", "UC-ENT-09", "UC-ENT-10"]},
        ],
    },
    {
        "id": "UC-M06", "slug": "UC-M06_Outline_Progress_Submission", "view_type": "module", "placement": "appendix",
        "label": "fig:uc_m06_submission",
        "title": "Phân hệ M06: Đề cương, tiến độ tuần và nộp sản phẩm",
        "caption": "Sơ đồ Use Case phân hệ M06: Quản lý đề cương, nhật ký tiến độ tuần và nộp sản phẩm cuối kỳ (UC-M06)",
        "description": "Thể hiện quá trình thực hiện học thuật từ nộp và thẩm định đề cương, nhật ký tiến độ hàng tuần (đồ án nội bộ và thực tập B2B), nộp khóa luận/hồ sơ thực tập cuối kỳ (có nhánh mở rộng ghi nhận dấu vân tay bản quyền SHTT UC-TRU-06), thẩm định sản phẩm cuối và gia hạn nộp muộn.",
        "left_actors": ["A01", "A02", "A03", "A05", "A07"],
        "right_actors": ["S06"],
        "groups": [
            {"name": "Đề cương & Nhật ký Tiến độ Tuần", "ucs": ["UC-SUB-01", "UC-SUB-02", "UC-SUB-03", "UC-SUB-04"]},
            {"name": "Sản phẩm Cuối kỳ, SHTT & Ngoại lệ Nộp muộn", "ucs": ["UC-SUB-05", "UC-TRU-06", "UC-SUB-06", "UC-SUB-07"]},
        ],
    },
    {
        "id": "UC-M07", "slug": "UC-M07_Supervision_Support", "view_type": "module", "placement": "appendix",
        "label": "fig:uc_m07_support",
        "title": "Phân hệ M07: Hỗ trợ hướng dẫn sinh viên và cam kết SLA",
        "caption": "Sơ đồ Use Case phân hệ M07: Hỗ trợ hướng dẫn sinh viên, cam kết SLA và điều phối leo thang (UC-M07)",
        "description": "Mô hình hóa luồng tương tác 3 tầng bảo đảm chất lượng hướng dẫn: Sinh viên gửi yêu cầu hỗ trợ, đánh giá chất lượng và leo thang khi quá SLA; Giảng viên tiếp nhận, phản hồi và giải trình; Trưởng khoa điều phối giải quyết các ca leo thang cấp khoa.",
        "left_actors": ["A01", "A02", "A03"],
        "right_actors": [],
        "groups": [
            {"name": "Hỗ trợ Hướng dẫn, Theo dõi SLA & Xử lý Leo thang", "ucs": ["UC-SUP-01", "UC-SUP-02", "UC-SUP-03"]},
        ],
    },
    {
        "id": "UC-M08", "slug": "UC-M08_Defense_Council_Scheduling", "view_type": "module", "pilot": True, "placement": "chapter2",
        "label": "fig:uc_m08_defense",
        "title": "Phân hệ M08: Quản lý hội đồng và lập lịch bảo vệ",
        "caption": "Sơ đồ Use Case phân hệ M08: Quản lý hội đồng, lập lịch CSP và phê duyệt nghị quyết bảo vệ (UC-M08)",
        "description": "Khắc phục triệt để lỗi phân quyền và lỗi hiển thị tiếng Việt ở phiên bản cũ: loại bỏ Quản trị kỹ thuật khỏi nghiệp vụ hội đồng, tách rạch ròi vai trò chuẩn bị hành chính của Giáo vụ khoa/Quản trị viên (thẩm định điều kiện, lập hội đồng, xếp lịch CSP, biên bản) với thẩm quyền học vụ độc lập của Trưởng khoa (phân công thành viên có mở rộng DDSS UC-DDS-03 và ban hành Dean Approval Token).",
        "left_actors": ["A04", "A05", "A03"],
        "right_actors": ["A01", "A02"],
        "groups": [
            {"name": "Điều kiện Bảo vệ & Thành lập Hội đồng", "ucs": ["UC-DEF-01", "UC-DEF-02", "UC-DEF-03", "UC-DDS-03"]},
            {"name": "Lập lịch CSP, Phê duyệt Token, Công bố & Biên bản", "ucs": ["UC-DEF-04", "UC-DEF-05", "UC-DEF-06", "UC-DEF-07"]},
        ],
    },
    {
        "id": "UC-M09", "slug": "UC-M09_Evaluation_PostDefense", "view_type": "module", "placement": "chapter2",
        "label": "fig:uc_m09_evaluation",
        "title": "Phân hệ M09: Đánh giá, phúc khảo và hậu bảo vệ",
        "caption": "Sơ đồ Use Case phân hệ M09: Chấm điểm, chốt điểm, phúc khảo, mở khóa và hậu bảo vệ (UC-M09)",
        "description": "Biểu diễn toàn bộ quy trình đánh giá học thuật từ chấm điểm đa nguồn của Giảng viên, tổng hợp/chốt khóa bảng điểm, tra cứu điểm, tách riêng gửi phúc khảo (Sinh viên) với giải quyết phúc khảo (Trưởng khoa), yêu cầu/phê duyệt mở khóa điểm, chỉnh sửa sau bảo vệ/TP3 và xác nhận hoàn tất học vụ (mở rộng kích hoạt hậu kiểm phát hành chứng chỉ số UC-TRU-02).",
        "left_actors": ["A02", "A03", "A05", "A04"],
        "right_actors": ["A01"],
        "groups": [
            {"name": "Chấm điểm, Chốt khóa & Mở khóa Bảng điểm", "ucs": ["UC-EVA-01", "UC-EVA-02", "UC-EVA-06"]},
            {"name": "Tra cứu Kết quả & Quy trình Phúc khảo", "ucs": ["UC-EVA-03", "UC-EVA-04", "UC-EVA-05"]},
            {"name": "Chỉnh sửa Sau bảo vệ, TP3 & Xác nhận Hoàn tất", "ucs": ["UC-EVA-07", "UC-EVA-08", "UC-EVA-09", "UC-TRU-02"]},
        ],
    },
    {
        "id": "UC-M10", "slug": "UC-M10_Electronic_Profile", "view_type": "module", "placement": "chapter2",
        "label": "fig:uc_m10_eprofile",
        "title": "Phân hệ M10: Hồ sơ học thuật điện tử (E-Profile)",
        "caption": "Sơ đồ Use Case phân hệ M10: Hồ sơ học thuật điện tử chỉ đọc và xác thực công khai (UC-M10)",
        "description": "Khẳng định bất biến kiến trúc phân tách tuyệt đối E-Profile (SCHOOL_AUTHORITATIVE, chỉ đọc sự kiện đã chốt, phục vụ 5 vai trò học vụ và chặn it_admin/enterprise) khỏi Hồ sơ cá nhân tự khai báo (UC-ID-04/05), đồng thời hỗ trợ chứng nhận hoàn tất và xác thực công khai không PII.",
        "left_actors": ["A01", "A02", "A03", "A04", "A05"],
        "right_actors": ["A08", "S05"],
        "groups": [
            {"name": "Hồ sơ Học thuật Điện tử (Chỉ đọc — SCHOOL_AUTHORITATIVE)", "ucs": ["UC-EPR-01", "UC-EPR-02"]},
        ],
    },
    {
        "id": "UC-M11", "slug": "UC-M11_Academic_Intelligence", "view_type": "module", "pilot": True, "placement": "chapter2",
        "label": "fig:uc_m11_ai",
        "title": "Phân hệ M11: Trí tuệ nhân tạo học thuật (gợi ý tham khảo)",
        "caption": "Sơ đồ Use Case phân hệ M11: Trí tuệ nhân tạo học thuật, truy hồi lai và cảnh báo rủi ro (UC-M11)",
        "description": "Mô hình hóa rõ vai trò hỗ trợ tư vấn phi thẩm quyền (AI_SUGGESTED) của phân hệ AI: tìm kiếm ngữ nghĩa/truy hồi lai mở rộng cho tra cứu đề tài (UC-AI-01 <<extend>> UC-TOP-01), gợi ý đề tài và thu thập phản hồi, phân tích sức khỏe tiến độ cho Giảng viên/Sinh viên, và pipeline khử PII/nhúng văn bản/lập chỉ mục Qdrant do Quản trị kỹ thuật vận hành, kết nối cô lập lỗi tới Dịch vụ AI & Vector ngoài.",
        "left_actors": ["A01", "A02", "A06", "A05"],
        "right_actors": ["S03"],
        "groups": [
            {"name": "Tư vấn & Tìm kiếm Thông minh (AI_SUGGESTED — Phi thẩm quyền)", "ucs": ["UC-TOP-01", "UC-AI-01", "UC-AI-02", "UC-AI-03"]},
            {"name": "Vận hành Pipeline Khử PII & Chỉ mục Vector", "ucs": ["UC-AI-04"]},
        ],
    },
    {
        "id": "UC-M12", "slug": "UC-M12_DDSS", "view_type": "module", "placement": "chapter2",
        "label": "fig:uc_m12_ddss",
        "title": "Phân hệ M12: Hệ hỗ trợ ra quyết định cấp khoa (DDSS)",
        "caption": "Sơ đồ Use Case phân hệ M12: Hệ hỗ trợ ra quyết định cấp khoa DDSS (UC-M12)",
        "description": "Áp dụng chuẩn mực quan hệ <<include>> của OMG UML 2.5.1: cả 4 ca sử dụng phân tích điều hành (phễu tiến độ & tải hướng dẫn, tối ưu phân công hội đồng, khoảng trống kỹ năng tự khai báo, mô phỏng What-If) đều bắt buộc bao hàm khởi tạo ảnh chụp dữ liệu nhất quán (UC-DDS-01) nhằm ngăn sai lệch số liệu khi đọc đồng thời.",
        "left_actors": ["A03", "A05"],
        "right_actors": [],
        "groups": [
            {"name": "Phân tích Điều hành & Hỗ trợ Ra quyết định (AI_SUGGESTED)", "ucs": ["UC-DDS-02", "UC-DDS-03", "UC-DDS-04", "UC-DDS-05"]},
            {"name": "Ảnh chụp Dữ liệu Cô lập (Bao hàm bắt buộc)", "ucs": ["UC-DDS-01"]},
        ],
    },
    {
        "id": "UC-M13", "slug": "UC-M13_Trust_Blockchain_IP", "view_type": "module", "pilot": True, "placement": "chapter2",
        "label": "fig:uc_m13_trust_blockchain",
        "title": "Phân hệ M13: Chứng nhận số, chuỗi khối và sở hữu trí tuệ",
        "caption": "Sơ đồ Use Case phân hệ M13: Chứng nhận số Ed25519, dấu thời gian TSA, cây Merkle, chuỗi khối EVM và sở hữu trí tuệ (UC-M13)",
        "description": "Chuẩn hóa toàn bộ chuỗi tin cậy hậu kiểm (VERIFICATION_ONLY, Zero-PII): phát hành chứng chỉ số (UC-TRU-02) bắt buộc <<include>> chuẩn hóa RFC 8785 + ký Ed25519 (UC-TRU-01) và có thể được mở rộng bởi dấu thời gian RFC 3161 TSA (UC-TRU-04 <<extend>> UC-TRU-02 — đã sửa đúng chiều mũi tên UML 2.5.1); gộp lô Merkle & neo gốc trên Ethereum Sepolia do Quản trị kỹ thuật vận hành; xác thực công khai độc lập qua gói Portable Proof V1; và sổ cái sở hữu trí tuệ phi DRM.",
        "left_actors": ["A05", "A03", "A06", "A01", "A02"],
        "right_actors": ["A08", "S04", "S05"],
        "groups": [
            {"name": "Phát hành Chứng chỉ, Chuẩn hóa JCS/Ed25519 & Dấu thời gian TSA", "ucs": ["UC-TRU-02", "UC-TRU-01", "UC-TRU-04"]},
            {"name": "Gộp lô Merkle, Neo EVM Sepolia, Xác thực Độc lập & SHTT phi DRM", "ucs": ["UC-TRU-03", "UC-TRU-05", "UC-TRU-06"]},
        ],
    },
    {
        "id": "UC-M14", "slug": "UC-M14_Reporting_Operations", "view_type": "module", "placement": "appendix",
        "label": "fig:uc_m14_operations",
        "title": "Phân hệ M14: Bảng điều khiển, báo cáo, vận hành và NCKH",
        "caption": "Sơ đồ Use Case phân hệ M14: Bảng điều khiển, báo cáo BM22, thông báo, vận hành và thành tích NCKH (UC-M14)",
        "description": "Tổng hợp các dịch vụ điều hành xuyên suốt: bảng điều khiển theo vai trò tách khỏi xuất báo cáo tổng hợp/BM22, tách rạch ròi hộp thông báo cá nhân (A00) khỏi phát hành thông báo toàn khoa (chỉ Quản trị viên/Giáo vụ khoa/Trưởng khoa), xử lý hàng đợi email & nhắc hạn định kỳ do Cron kích hoạt, quản trị cấu hình/audit/chẩn đoán CSDL, sao lưu/khôi phục CLI và quản lý thành tích NCKH sinh viên TP2.",
        "left_actors": ["A00", "A01", "A03", "A04", "A05", "A06"],
        "right_actors": ["S07", "S06"],
        "actor_generalizations": [("A01", "A00"), ("A03", "A00"), ("A04", "A00"), ("A05", "A00"), ("A06", "A00")],
        "groups": [
            {"name": "Bảng điều khiển, Báo cáo BM22 & Thông báo", "ucs": ["UC-OPS-01", "UC-OPS-02", "UC-OPS-03", "UC-OPS-04", "UC-OPS-05"]},
            {"name": "Quản trị Hệ thống, Sao lưu CLI & NCKH (TP2)", "ucs": ["UC-OPS-06", "UC-OPS-07", "UC-EXT-01"]},
        ],
    },
]

# Legacy 67-UC -> Canonical Mapping (100% explicit!)
LEGACY_67_MAP = [
    ("UC-ID-01", "UC-ID-01", "Giữ nguyên (hợp nhất đăng nhập nội bộ + Google SSO + quản lý phiên)"),
    ("UC-ID-02", "UC-ID-02", "Giữ nguyên (tách rõ quyền chung qua tác nhân tổng quát Người dùng đã xác thực)"),
    ("UC-ID-03", "UC-ID-03", "Hợp nhất với UC-ID-04 cũ thành 1 mục tiêu khôi phục & đặt lại mật khẩu; sửa chiều <<extend>>"),
    ("UC-ID-04", "UC-ID-03", "Hợp nhất vào UC-ID-03 mới (bước đặt lại mật khẩu thuộc cùng mục tiêu khôi phục truy cập)"),
    ("UC-ID-05", "UC-ID-04", "Đổi mã liên tục sang UC-ID-04; bổ sung chuyên biệt hóa UC-ID-05 cho kỹ năng tự khai báo & Opt-in"),
    ("UC-ID-06", "UC-ID-06", "Giữ nguyên mã và mục tiêu; chuẩn hóa tác nhân Doanh nghiệp"),
    ("UC-ID-07", "UC-ID-07", "Giữ nguyên; loại bỏ <<include>> audit log sai ngữ nghĩa, ghi rõ ranh giới RBAC"),
    ("UC-ACA-01", "UC-ACA-01", "Giữ nguyên; loại bỏ <<extend>> thông báo sai ngữ nghĩa"),
    ("UC-ACA-02", "UC-ACA-02", "Giữ nguyên"),
    ("UC-ACA-03", "UC-ACA-03", "Giữ nguyên; loại bỏ việc bị <<include>> từ phía Sinh viên"),
    ("UC-ACA-04", "UC-ACA-04", "Giữ nguyên; bổ sung rõ tác nhân gửi yêu cầu (Sinh viên) và phê duyệt (Trưởng khoa)"),
    ("UC-ACA-05", "UC-ACA-05", "Hợp nhất với UC-OPS-05 cũ thành luồng đồng bộ ERP thống nhất (thủ công & M2M)"),
    ("UC-ACA-06", "UC-ACA-06", "Chuẩn hóa phạm vi quản lý biểu mẫu, văn bản hành chính và chữ ký tài liệu học vụ"),
    ("UC-TOP-01", "UC-TOP-01", "Hợp nhất thao tác UI Xem chi tiết đề tài (UC-TOP-02 cũ) vào UC-TOP-01"),
    ("UC-TOP-02", "UC-TOP-01", "Loại bỏ UC thao tác giao diện nhỏ; gộp vào luồng chính của UC-TOP-01"),
    ("UC-TOP-03", "UC-TOP-02", "Đổi mã liên tục sang UC-TOP-02 (Đề xuất, quản lý đề tài và mở đợt đề tài)"),
    ("UC-TOP-04", "UC-TOP-03", "Đổi mã liên tục sang UC-TOP-03; loại bỏ is-a và <<include>> sai ngữ nghĩa"),
    ("UC-TOP-05", "UC-TOP-04", "Đổi mã liên tục sang UC-TOP-04; gắn mở rộng <<extend>> từ UC-TOP-05 (kiểm tra trùng lặp)"),
    ("UC-TOP-06", "UC-TOP-06", "Giữ nguyên; tách khỏi ellipse gộp trên sơ đồ Sinh viên cũ"),
    ("UC-TOP-07", "UC-TOP-07", "Giữ nguyên; tách khỏi ellipse gộp trên sơ đồ Sinh viên cũ"),
    ("UC-REG-01", "UC-REG-01", "Hợp nhất Theo dõi trạng thái đăng ký (UC-REG-02 cũ) vào UC-REG-01"),
    ("UC-REG-02", "UC-REG-01", "Hợp nhất vào UC-REG-01 (xem trạng thái là bước kiểm tra trong cùng mục tiêu quản lý đăng ký)"),
    ("UC-REG-03", "UC-REG-02", "Đổi mã liên tục sang UC-REG-02; loại bỏ <<include>> thông báo"),
    ("UC-REG-04", "UC-REG-03", "Đổi mã liên tục sang UC-REG-03; tách rõ tác nhân Sinh viên (yêu cầu) và Quản trị viên (duyệt)"),
    ("UC-REG-05", "UC-REG-04", "Đổi mã liên tục sang UC-REG-04; bổ sung tác nhân Bộ lập lịch Cron, loại bỏ <<include>> UC-ACA-02"),
    ("UC-REG-06", "UC-REG-05", "Đổi mã liên tục sang UC-REG-05; bao phủ giám sát đăng ký và điều chuyển GVHD"),
    ("UC-REG-07", "UC-ENT-08", "Chuyển về đúng miền Thực tập B2B (UC-ENT-08), tích hợp khảo sát rời đơn vị (FN-G20-02)"),
    ("UC-REG-08", "UC-ENT-05", "Chuyển về đúng miền Thực tập B2B (UC-ENT-05) kèm mã QR ngoại tuyến"),
    ("UC-SUB-01", "UC-SUB-01", "Giữ nguyên; tích hợp kiểm tra tính toàn vẹn đề cương, loại bỏ <<include>> audit log"),
    ("UC-SUB-02", "UC-SUB-03", "Sắp xếp lại theo tiến trình (Đề cương 01–02 -> Tiến độ 03–04 -> Cuối kỳ 05–07)"),
    ("UC-SUB-03", "UC-SUB-02", "Đổi mã sang UC-SUB-02 (Thẩm định và phê duyệt đề cương)"),
    ("UC-SUB-04", "UC-SUB-04", "Hợp nhất với UC-ENT-05 cũ (cả Giảng viên lẫn Doanh nghiệp phản hồi nhật ký tuần)"),
    ("UC-SUB-05", "UC-SUB-05", "Hợp nhất với UC-SUB-06 cũ (cùng mục tiêu nộp sản phẩm tổng kết cuối kỳ)"),
    ("UC-SUB-06", "UC-SUB-05", "Hợp nhất vào UC-SUB-05 (lộ trình hồ sơ thực tập cuối là luồng thay thế của nộp cuối kỳ)"),
    ("UC-SUB-07", "UC-SUB-07", "Giữ nguyên cho xử lý ngoại lệ nộp muộn; tách riêng thẩm định sản phẩm cuối sang UC-SUB-06"),
    ("UC-DEF-01", "UC-DEF-01", "Giữ nguyên; loại bỏ Quản trị kỹ thuật và <<include>> audit log"),
    ("UC-DEF-02", "UC-DEF-02", "Chuẩn hóa riêng thành Thành lập đợt và hội đồng bảo vệ (tách khỏi lập lịch)"),
    ("UC-DEF-03", "UC-DEF-03", "Giữ nguyên cho Trưởng khoa phân công hội đồng; gắn <<extend>> từ UC-DDS-03"),
    ("UC-DEF-04", "UC-DEF-04", "Giữ nguyên cho lập lịch tự động CSP và điều phối thủ công (Giáo vụ/Quản trị viên)"),
    ("UC-DEF-05", "UC-DEF-05", "Giữ nguyên cho Trưởng khoa phê duyệt nghị quyết lịch bảo vệ (Dean Approval Token)"),
    ("UC-DEF-06", "UC-DEF-06", "Giữ nguyên riêng cho Sinh viên & Giảng viên tra cứu lịch bảo vệ công bố"),
    ("UC-DEF-07", "UC-DEF-07", "Giữ nguyên riêng cho quản lý biên bản hội đồng; loại bỏ Quản trị kỹ thuật"),
    ("UC-EVA-01", "UC-EVA-01", "Giữ nguyên; sửa lỗi nghiêm trọng cũ (loại bỏ <<include>> lập lịch bảo vệ)"),
    ("UC-EVA-02", "UC-EVA-02", "Giữ nguyên; bao gồm tổng hợp, chốt khóa bảng điểm và kỷ luật học thuật"),
    ("UC-EVA-03", "UC-EVA-03", "Giữ nguyên"),
    ("UC-EVA-04", "UC-EVA-04", "Giữ nguyên riêng cho Sinh viên gửi đơn khiếu nại/phúc khảo"),
    ("UC-EVA-05", "UC-EVA-05", "Giữ nguyên riêng cho Trưởng khoa giải quyết đơn phúc khảo (SCHOOL_AUTHORITATIVE)"),
    ("UC-EVA-06", "UC-EVA-07", "Đổi mã sang UC-EVA-07; loại bỏ <<include>> chốt điểm sai ngữ nghĩa"),
    ("UC-EVA-07", "UC-EVA-06", "Đổi mã sang UC-EVA-06 (Yêu cầu và phê duyệt mở khóa bảng điểm)"),
    ("UC-ENT-01", "UC-ENT-01", "Giữ nguyên riêng cho Doanh nghiệp quản lý hồ sơ đơn vị của mình"),
    ("UC-ENT-02", "UC-ENT-03", "Đổi mã sang UC-ENT-03 sau khi chèn UC-ENT-02 (Thẩm định & xác minh DN)"),
    ("UC-ENT-03", "UC-ENT-04", "Đổi mã sang UC-ENT-04 (Ứng tuyển và xét duyệt hồ sơ thực tập)"),
    ("UC-ENT-04", "UC-ENT-07", "Đổi mã sang UC-ENT-07 (Tiếp nhận sinh viên qua mã QR và giám sát thực tập)"),
    ("UC-ENT-05", "UC-SUB-04", "Hợp nhất với phản hồi nhật ký tiến độ tuần UC-SUB-04 (đa tác nhân Giảng viên/Doanh nghiệp)"),
    ("UC-ENT-06", "UC-ENT-09", "Đổi mã sang UC-ENT-09 (Đánh giá và ký xác nhận kết quả thực tập, bao gồm xem phiếu UC-ENT-07 cũ)"),
    ("UC-ENT-07", "UC-ENT-09", "Hợp nhất thao tác Sinh viên xem phiếu đánh giá vào UC-ENT-09"),
    ("UC-ENT-08", "UC-ENT-10", "Đổi mã sang UC-ENT-10 (Sinh viên đánh giá chất lượng đơn vị thực tập)"),
    ("UC-ENT-09", "UC-ENT-02", "Đổi mã sang UC-ENT-02 (Thẩm định, xác minh doanh nghiệp và gán nhân sự đại diện)"),
    ("UC-OPS-01", "UC-OPS-01, UC-OPS-02", "Tách rạch ròi theo mục tiêu và quyền hạn: UC-OPS-01 (Bảng điều khiển tổng quan theo vai trò) và UC-OPS-02 (Xuất báo cáo/BM22 quản trị)"),
    ("UC-OPS-02", "UC-OPS-03, UC-OPS-04", "Tách rạch ròi theo quyền hạn RBAC: UC-OPS-03 (Xem hộp thông báo cá nhân cho A00) và UC-OPS-04 (Phát hành thông báo toàn khoa chỉ cho Quản trị viên/Giáo vụ/Trưởng khoa)"),
    ("UC-OPS-03", "UC-OPS-06", "Đổi mã sang UC-OPS-06 (Quản trị cấu hình, nhật ký kiểm toán và chẩn đoán toàn vẹn)"),
    ("UC-OPS-04", "NON-UC (FN-G20-04)", "Hạ bậc khỏi danh mục UC nghiệp vụ thành Tiện ích tìm kiếm giao diện dùng chung (giữ truy vết 100%)"),
    ("UC-OPS-05", "UC-ACA-05", "Hợp nhất vào UC-ACA-05 (Đồng bộ dữ liệu đào tạo từ ERP — thủ công và M2M)"),
    ("UC-OPS-06", "NON-UC (FN-G19-04)", "Hạ bậc khỏi danh mục UC nghiệp vụ thành Điểm kiểm tra sức khỏe hạ tầng DevOps (api/health.php)"),
    ("UC-OPS-07", "UC-OPS-07", "Hợp nhất với UC-OPS-08 cũ thành UC-OPS-07 (Sao lưu và khôi phục CSDL qua CLI)"),
    ("UC-OPS-08", "UC-OPS-07", "Hợp nhất vào UC-OPS-07 (Sao lưu và khôi phục CSDL qua CLI)"),
    ("UC-OPS-09", "UC-ENT-06", "Chuyển về đúng miền Thực tập B2B (UC-ENT-06: Xác minh giấy giới thiệu công khai Zero-PII); tách biệt với xác thực chứng chỉ Portable Proof V1 (UC-TRU-05)"),
]

FA_85_EXTRA_MAP = [
    ("UC-TOP-08", "UC-TOP-05", "Đổi mã liên tục sang UC-TOP-05; gắn <<extend>> tới UC-TOP-04"),
    ("UC-ENT-10", "UC-ENT-11", "Đổi mã sang UC-ENT-11; gắn <<extend>> tới UC-ENT-04"),
    ("UC-SUB-08", "UC-OPS-05", "Loại bỏ trùng lặp với UC-OPS-10 cũ; hợp nhất vào UC-OPS-05 (Cron nhắc nhở & hàng đợi email)"),
    ("UC-SUB-09", "NON-UC (FN-G08-03)", "Hạ bậc thao tác kỹ thuật tải tệp qua Proxy (download.php) thành Hạ tầng kỹ thuật dùng chung"),
    ("UC-SUP-01", "UC-SUP-01", "Giữ nguyên (bổ sung vào mô hình báo cáo chính thức)"),
    ("UC-SUP-02", "UC-SUP-02", "Giữ nguyên (bổ sung vào mô hình báo cáo chính thức)"),
    ("UC-SUP-03", "UC-SUP-03", "Giữ nguyên; loại bỏ <<extend>> sai ngữ nghĩa tới UC-SUP-02"),
    ("UC-EVA-08", "UC-EVA-08", "Giữ nguyên (minh chứng TP3)"),
    ("UC-EVA-09", "UC-EVA-09", "Giữ nguyên; sửa quan hệ sang UC-TRU-02 <<extend>> UC-EVA-09 (cô lập lỗi hậu kiểm)"),
    ("UC-EPR-01", "UC-EPR-01", "Giữ nguyên; chuẩn hóa tên và loại bỏ tác nhân phụ nội bộ"),
    ("UC-EPR-02", "UC-EPR-02", "Giữ nguyên; loại bỏ tác nhân phụ Phân hệ Trust nội bộ"),
    ("UC-EPR-03", "UC-ID-05", "Chuyển sang Phân hệ M01 (UC-ID-05 — chuyên biệt hóa UC-ID-04) để giữ E-Profile thuần SCHOOL_AUTHORITATIVE"),
    ("UC-AI-01", "UC-AI-04", "Đổi mã sang UC-AI-04 (vận hành pipeline chỉ mục Qdrant); loại bỏ bị <<include>> bởi sinh viên"),
    ("UC-AI-02", "UC-AI-01", "Đổi mã sang UC-AI-01; chuẩn hóa <<extend>> tới UC-TOP-01"),
    ("UC-AI-03", "UC-AI-02", "Đổi mã sang UC-AI-02; loại bỏ <<include>> UC-AI-02 sai bản chất"),
    ("UC-AI-04", "UC-AI-03", "Đổi mã sang UC-AI-03; loại bỏ tác nhân phụ nội bộ"),
    ("UC-DDS-01", "UC-DDS-01", "Giữ nguyên làm UC bao hàm bắt buộc (không nối trực tiếp tác nhân người dùng)"),
    ("UC-DDS-02", "UC-DDS-02", "Giữ nguyên; <<include>> UC-DDS-01"),
    ("UC-DDS-03", "UC-DDS-03", "Giữ nguyên; <<include>> UC-DDS-01 và <<extend>> UC-DEF-03"),
    ("UC-DDS-04", "UC-DDS-04", "Giữ nguyên; <<include>> UC-DDS-01"),
    ("UC-DDS-05", "UC-DDS-05", "Giữ nguyên; <<include>> UC-DDS-01"),
    ("UC-TRU-01", "UC-TRU-01", "Giữ nguyên làm UC bao hàm bắt buộc của UC-TRU-02"),
    ("UC-TRU-02", "UC-TRU-04", "Đổi mã sang UC-TRU-04; sửa đúng chiều mũi tên <<extend>> UC-TRU-02"),
    ("UC-TRU-03", "UC-TRU-02, UC-TRU-03", "Tách rạch ròi theo tác nhân & chu kỳ: UC-TRU-02 (Phát hành chứng chỉ số) và UC-TRU-03 (Gộp lô Merkle & neo EVM Sepolia)"),
    ("UC-TRU-04", "UC-TRU-05", "Đổi mã sang UC-TRU-05; loại bỏ Generalization sai tới UC-OPS-09"),
    ("UC-TRU-05", "UC-TRU-06", "Đổi mã sang UC-TRU-06; chuẩn hóa <<extend>> UC-SUB-05"),
    ("UC-OPS-10", "UC-OPS-05", "Đổi mã sang UC-OPS-05 (hợp nhất với UC-SUB-08 cũ)"),
    ("UC-EXT-01", "UC-EXT-01", "Giữ nguyên (thành tích NCKH TP2)"),
    ("UC-EXT-02", "UC-ENT-08", "Hợp nhất bước lưu exit_interviews vào UC-ENT-08 (Chuyển đổi/đình chỉ đơn vị thực tập)"),
    ("UC-EXT-03", "NON-UC (FN-G20-03, FN-G20-05)", "Loại bỏ trang giới thiệu tĩnh và công cụ phát triển/mock khỏi mô hình Use Case nghiệp vụ (giữ truy vết 100%)"),
]


def main() -> None:
    valid_tables = load_schema_tables()
    fa_specs = parse_fa_specs()
    trace_by_fn = parse_traceability(valid_tables)
    subfns_by_fn = parse_fn_catalog_subfns()

    actor_by_id = {a["id"]: a for a in ACTORS}
    domain_by_id = {d["id"]: d for d in DOMAINS}

    use_cases: List[Dict[str, Any]] = []
    for u in UC_DEFS:
        fa = fa_specs.get(u["fa_src"], {})
        ov = SPLIT_OVERRIDES.get(u["id"], {})

        # Aggregate verified source evidence, tables, tests, statuses from linked FNs
        sources: List[str] = []
        tables: List[str] = []
        tests: List[str] = []
        statuses: List[str] = []
        subfns: List[str] = []
        for fn in u["fns"]:
            tr = trace_by_fn.get(fn)
            if tr:
                sources.extend(tr["sources"])
                tables.extend(tr["tables"])
                tests.extend(tr["tests"])
                statuses.append(tr["status"])
            subfns.extend(subfns_by_fn.get(fn, []))

        sources = sorted(set(sources))
        tables = sorted(set(tables))
        tests = sorted(set(t for t in tests if t))
        # Determine most conservative / representative verified status
        uniq_status = list(dict.fromkeys(statuses))
        impl_status = "; ".join(uniq_status) if uniq_status else "Đã triển khai nhưng còn hạn chế"

        # Extract business rules cleanly
        br_raw = fa.get("Quy tắc nghiệp vụ", "")
        br_ids = sorted(set(re.findall(r"BR-G\d+-\d+", br_raw)))

        def sanitize_prose(text: str, uid: str) -> str:
            t = clean_text(text)
            # Clean legacy FA-85 invalid UML stereotype prose relics
            t = t.replace("(`<<extend>> UC-AI-02`)", "(có thể mở rộng tìm kiếm ngữ nghĩa AI qua `UC-AI-01`)")
            t = t.replace("(`<<extend>> UC-DEF-05`)", "(chuyển Trưởng khoa phê duyệt nghị quyết ở `UC-DEF-05`)")
            t = t.replace("kèm dấu vết kiểm toán `<<include>> UC-OPS-03`", "kèm dấu vết kiểm toán hệ thống")
            t = t.replace("(`<<include>> UC-TRU-02`, `UC-TRU-03`)", "(mở rộng hậu kiểm phát hành chứng chỉ số qua `UC-TRU-02 <<extend>> UC-EVA-09` theo nguyên tắc cô lập lỗi)")
            t = t.replace(" `<<include>> UC-AI-01`", " qua chỉ mục vector Qdrant")
            # Normalize legacy role alias 'Thư ký' -> 'Giáo vụ khoa' except council secretary roles
            if uid != "UC-DDS-03":
                t = re.sub(r"Thư ký(?!\s+(?:hội đồng|Hội đồng|Ban chấm))", "Giáo vụ khoa", t)
            return t

        # Build unique 14-attribute spec
        goal = sanitize_prose(ov.get("goal") or fa.get("Mô tả", f"Thực hiện nghiệp vụ {u['name']}."), u["id"])
        trigger = sanitize_prose(ov.get("trigger") or fa.get("Sự kiện kích hoạt", ""), u["id"])
        pre = sanitize_prose(ov.get("preconditions") or fa.get("Tiền điều kiện", ""), u["id"])
        post = sanitize_prose(ov.get("postconditions") or fa.get("Hậu điều kiện", ""), u["id"])
        main_flow = sanitize_prose(ov.get("main_flow") or fa.get("Luồng chính", ""), u["id"])
        alt_flows = sanitize_prose(ov.get("alt_flows") or fa.get("Luồng thay thế", ""), u["id"])
        exc_flows = sanitize_prose(ov.get("exc_flows") or fa.get("Luồng ngoại lệ", ""), u["id"])

        # Collect diagrams containing this UC
        in_diagrams = []
        for dgm in DIAGRAMS:
            if dgm["view_type"] == "overview":
                continue
            for grp in dgm.get("groups", []):
                if u["id"] in grp["ucs"]:
                    in_diagrams.append(dgm["id"])
                    break

        use_cases.append({
            "id": u["id"],
            "domain_id": u["domain"],
            "domain_name": domain_by_id[u["domain"]]["name"],
            "authority_tier": domain_by_id[u["domain"]]["tier"],
            "name": nfc(u["name"]),
            "short_name": nfc(u["short_name"]),
            "is_included_only": bool(u.get("is_included_only", False)),
            "goal": goal,
            "primary_actors": u["primary"],
            "supporting_actors": u["supporting"],
            "primary_actor_names": [actor_by_id[a]["name"] for a in u["primary"]],
            "supporting_actor_names": [actor_by_id[a]["name"] for a in u["supporting"]],
            "trigger": trigger,
            "preconditions": pre,
            "postconditions": post,
            "main_flow": main_flow,
            "alt_flows": alt_flows,
            "exc_flows": exc_flows,
            "business_rules": br_ids,
            "functions": u["fns"],
            "sub_functions": sorted(set(subfns)),
            "source_files": sources,
            "db_tables": tables,
            "test_files": tests,
            "implementation_evidence": (
                f"Mã nguồn: {', '.join(sources[:5])}{' (+' + str(len(sources)-5) + ')' if len(sources)>5 else ''}; "
                f"Bảng CSDL: {', '.join(tables[:6]) if tables else 'Xem sơ đồ dữ liệu liên quan'}; "
                f"Kiểm thử: {', '.join(tests[:3])}"
            ),
            "implementation_status": impl_status,
            "diagrams": in_diagrams,
            "report_section": u["report_sec"],
            "legacy_ids": u["legacy_ids"],
            "fa_85_source_id": u["fa_src"],
        })

    # Verify 97/97 FN coverage!
    covered_fns = set()
    for uc in use_cases:
        covered_fns.update(uc["functions"])
    non_uc_fns = {x["fn_id"] for x in NON_UC_FUNCTIONS}
    all_fns = set(trace_by_fn.keys())
    missing_fns = sorted(all_fns - covered_fns - non_uc_fns)
    assert not missing_fns, f"MISSING FNs in model: {missing_fns}"

    # Verify all 86 UCs appear in their authoritative Module diagram
    uc_ids = {u["id"] for u in use_cases}
    mod_covered = set()
    for dgm in DIAGRAMS:
        if dgm["view_type"] == "module":
            for g in dgm["groups"]:
                mod_covered.update(g["ucs"])
    missing_mod_ucs = sorted(uc_ids - mod_covered)
    assert not missing_mod_ucs, f"MISSING UCs in module diagrams: {missing_mod_ucs}"

    # Verify all relation endpoints exist
    for rel in RELATIONS:
        assert rel["from"] in uc_ids and rel["to"] in uc_ids, f"Bad relation: {rel}"

    # Compute domain -> actor links for UC-00 Overview directly from canonical UCs!
    domain_actor_links = {}
    for d in DOMAINS:
        did = d["id"]
        hum: Set[str] = set()
        ext: Set[str] = set()
        for uc in use_cases:
            if uc["domain_id"] != did:
                continue
            for aid in uc["primary_actors"] + uc["supporting_actors"]:
                a = actor_by_id[aid]
                if aid == "A00":
                    hum.update(["A01", "A02", "A03", "A04", "A05", "A06", "A07"])
                elif a["kind"] in ("primary_human",):
                    hum.add(aid)
                elif a["kind"] == "external_system":
                    ext.add(aid)
        domain_actor_links[did] = {"human": sorted(hum), "external": sorted(ext)}

    model = {
        "metadata": {
            "system": "Smart-Thesis",
            "thesis_title": "Ứng dụng Trí tuệ Nhân tạo và công nghệ Blockchain trong quản lý, xác thực đồ án và thực tập đại học",
            "uml_standard": "OMG UML 2.5.1",
            "schema_canon": "database/schema_canon_v3.sql (57 tables, 545 columns, 100 FKs)",
            "counts": {
                "actors_total": len(ACTORS),
                "actors_human_and_public": sum(1 for a in ACTORS if a["kind"] == "primary_human"),
                "actors_abstract": sum(1 for a in ACTORS if a["kind"] == "abstract_human"),
                "actors_external_systems": sum(1 for a in ACTORS if a["kind"] == "external_system"),
                "domains": len(DOMAINS),
                "use_cases": len(use_cases),
                "use_cases_included_only": sum(1 for u in use_cases if u["is_included_only"]),
                "uml_uc_relations": len(RELATIONS),
                "include_relations": sum(1 for r in RELATIONS if r["type"] == "include"),
                "extend_relations": sum(1 for r in RELATIONS if r["type"] == "extend"),
                "generalization_relations": sum(1 for r in RELATIONS if r["type"] == "generalization"),
                "diagrams": len(DIAGRAMS),
                "diagrams_chapter2": sum(1 for d in DIAGRAMS if d["placement"] == "chapter2"),
                "diagrams_appendix": sum(1 for d in DIAGRAMS if d["placement"] == "appendix"),
                "functions_total": len(all_fns),
                "functions_mapped_to_uc": len(covered_fns),
                "functions_classified_non_uc": len(non_uc_fns),
            },
        },
        "actors": ACTORS,
        "domains": DOMAINS,
        "domain_actor_links": domain_actor_links,
        "use_cases": use_cases,
        "relations": RELATIONS,
        "non_uc_functions": NON_UC_FUNCTIONS,
        "diagrams": DIAGRAMS,
        "legacy_67_mapping": [{"old_id": o, "new_id": n, "note": nfc(note)} for o, n, note in LEGACY_67_MAP],
        "fa_85_delta_mapping": [{"fa85_id": o, "new_id": n, "note": nfc(note)} for o, n, note in FA_85_EXTRA_MAP],
    }

    out_path = ROOT / "docs/diagrams/usecase/model/usecase_model.json"
    out_path.write_text(json.dumps(model, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"Wrote canonical model: {out_path}")
    print(json.dumps(model["metadata"]["counts"], ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
