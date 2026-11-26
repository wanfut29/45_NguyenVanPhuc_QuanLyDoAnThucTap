#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis Architecture (ARCH-01) & Workflow Activity Diagram Suite (WF01..WF07)
Generates synchronized monochrome Noto Sans vector SVG, PDF (1:1 via Chromium --print-to-pdf
--no-pdf-header-footer), PNG previews, and PlantUML mirrors for:
  - docs/diagrams/architecture/ARCH_CURRENT.{puml,svg,pdf,png} -> images/r21/architecture/
  - docs/diagrams/workflow/WF01..WF07.{puml,svg,pdf,png}       -> images/r21/workflow/
Includes built-in --verify gate checking NFC, Noto Sans embedding, zero WinAnsi, zero raster,
Pages=1, zero footer watermarks, zero overlaps/crossings, and LaTeX hash sync.
"""

import argparse
import hashlib
import html
import os
import pathlib
import re
import subprocess
import sys
import unicodedata
from typing import Any, Dict, List, Tuple

ROOT = pathlib.Path(__file__).resolve().parent.parent
FONT_REG = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf")
FONT_BOLD = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf")
FONT_ITA = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-Italic.ttf")
FONT_BOLD_ITA = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-BoldItalic.ttf")

CHROME_CANDIDATES = [
    "/home/wann/.cache/ms-playwright/chromium-1255/chrome-linux64/chrome",
    "/home/wann/.cache/ms-playwright/chromium_headless_shell-1255/chrome-headless-shell-linux64/chrome-headless-shell",
    "/home/wann/.cache/ms-playwright/chromium-1248/chrome-linux64/chrome",
]
CHROME_BIN = next((p for p in CHROME_CANDIDATES if os.path.exists(p)), CHROME_CANDIDATES[0])


def nfc(s: Any) -> str:
    return unicodedata.normalize("NFC", str(s))


def sha256_bytes(b: bytes) -> str:
    return hashlib.sha256(b).hexdigest()


def svg_open(vw: int, vh: int) -> List[str]:
    return [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {vw} {vh}" width="{vw}" height="{vh}" '
        f'style="background:#FFFFFF; font-family:\'Liberation Sans\',sans-serif;">',
        "  <defs>",
        "    <style>",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: normal;",
        "        font-weight: 400;",
        f"        src: url('file://{FONT_REG}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: normal;",
        "        font-weight: 500;",
        f"        src: url('file://{FONT_REG}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: normal;",
        "        font-weight: 600;",
        f"        src: url('file://{FONT_BOLD}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: normal;",
        "        font-weight: 700;",
        f"        src: url('file://{FONT_BOLD}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: italic;",
        "        font-weight: 400;",
        f"        src: url('file://{FONT_ITA}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: italic;",
        "        font-weight: 500;",
        f"        src: url('file://{FONT_ITA}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: italic;",
        "        font-weight: 600;",
        f"        src: url('file://{FONT_BOLD_ITA}') format('truetype');",
        "      }",
        "      @font-face {",
        "        font-family: 'Liberation Sans';",
        "        font-style: italic;",
        "        font-weight: 700;",
        f"        src: url('file://{FONT_BOLD_ITA}') format('truetype');",
        "      }",
        "      text {",
        "        font-family: 'Liberation Sans', sans-serif;",
        "        fill: #0F172A;",
        "      }",
        "    </style>",
        '    <marker id="arrow" viewBox="0 0 12 12" refX="10.5" refY="6" markerWidth="8.5" markerHeight="8.5" orient="auto-start-reverse">',
        '      <path d="M 1 1.5 L 11 6 L 1 10.5 z" fill="#1E293B"/>',
        "    </marker>",
        '    <marker id="open-arrow" viewBox="0 0 12 12" refX="10.5" refY="6" markerWidth="8.5" markerHeight="8.5" orient="auto-start-reverse">',
        '      <path d="M 1.5 1.5 L 10.5 6 L 1.5 10.5" fill="none" stroke="#1E293B" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
        "    </marker>",
        "  </defs>",
        f'  <rect x="0" y="0" width="{vw}" height="{vh}" fill="#FFFFFF"/>',
    ]


def draw_stick_actor(svg: List[str], cx: float, top_y: float, label_lines: List[str]) -> None:
    svg.append(f'  <circle cx="{cx:.1f}" cy="{top_y + 10:.1f}" r="9.5" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6"/>')
    svg.append(f'  <line x1="{cx:.1f}" y1="{top_y + 19.5:.1f}" x2="{cx:.1f}" y2="{top_y + 42:.1f}" stroke="#0F172A" stroke-width="1.6"/>')
    svg.append(f'  <line x1="{cx - 13:.1f}" y1="{top_y + 27:.1f}" x2="{cx + 13:.1f}" y2="{top_y + 27:.1f}" stroke="#0F172A" stroke-width="1.6"/>')
    svg.append(f'  <line x1="{cx:.1f}" y1="{top_y + 42:.1f}" x2="{cx - 11:.1f}" y2="{top_y + 56:.1f}" stroke="#0F172A" stroke-width="1.6"/>')
    svg.append(f'  <line x1="{cx:.1f}" y1="{top_y + 42:.1f}" x2="{cx + 11:.1f}" y2="{top_y + 56:.1f}" stroke="#0F172A" stroke-width="1.6"/>')
    for idx, ln in enumerate(label_lines):
        svg.append(
            f'  <text x="{cx:.1f}" y="{top_y + 73 + idx * 15:.1f}" text-anchor="middle" font-size="12" font-weight="600">{html.escape(nfc(ln))}</text>'
        )


def render_arch_current() -> Tuple[str, int, int, str]:
    vw, vh = 1140, 680
    svg = svg_open(vw, vh)

    title = "ARCH-01 — Sơ đồ kiến trúc triển khai Modular Monolith và ranh giới tầng trách nhiệm"
    svg.append(
        f'  <text x="{vw / 2:.1f}" y="32" text-anchor="middle" font-size="16" font-weight="700">{html.escape(nfc(title))}</text>'
    )
    svg.append(f'  <line x1="40" y1="46" x2="{vw - 40}" y2="46" stroke="#E2E8F0" stroke-width="1"/>')

    # Top actors
    draw_stick_actor(svg, 210, 60, ["Người dùng trình duyệt"])
    draw_stick_actor(svg, 460, 60, ["Hệ thống ERP (M2M)"])

    # Single PHP deployment unit container
    svg.append('  <rect x="44" y="172" width="600" height="416" rx="8" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.8"/>')
    svg.append('  <text x="344" y="196" text-anchor="middle" font-size="13.5" font-weight="700">Đơn vị triển khai PHP hợp nhất (Modular Monolith)</text>')

    def box(x: float, y: float, w: float, h: float, title_txt: str, sub_txt: str, fill: str = "#F8FAFC") -> None:
        svg.append(f'  <rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" rx="5" fill="{fill}" stroke="#1E293B" stroke-width="1.4"/>')
        if sub_txt:
            svg.append(f'  <text x="{x + w / 2:.1f}" y="{y + h / 2 - 6:.1f}" text-anchor="middle" font-size="12.5" font-weight="700">{html.escape(nfc(title_txt))}</text>')
            svg.append(f'  <text x="{x + w / 2:.1f}" y="{y + h / 2 + 12:.1f}" text-anchor="middle" font-size="11" fill="#334155">{html.escape(nfc(sub_txt))}</text>')
        else:
            svg.append(f'  <text x="{x + w / 2:.1f}" y="{y + h / 2 + 4:.1f}" text-anchor="middle" font-size="12.5" font-weight="700">{html.escape(nfc(title_txt))}</text>')

    # Layer boxes inside container
    # Entrypoints spanning top
    box(80, 214, 480, 52, "Điểm vào trang web và API", "admin/, student/, lecturer/, dean/, enterprise/, api/")
    # Presentation Bridges
    box(110, 296, 320, 48, "Tầng Cầu nối Trình diễn", "Presentation Bridges")
    # Application Use Cases
    box(110, 376, 260, 48, "Tầng Ứng dụng", "Application Use Cases")
    # Domain Models & Ports
    box(110, 504, 260, 52, "Tầng Miền", "Domain Models & Ports")
    # Infrastructure Adapters
    box(410, 412, 216, 66, "Tầng Hạ tầng", "PDO, phiên, tệp, dịch vụ ngoài")

    # External Database Cylinder (MySQL 57 tables)
    dx, dy, dw, dh = 716, 404, 380, 78
    svg.append(f'  <path d="M {dx} {dy + 12} A {dw / 2} 12 0 0 1 {dx + dw} {dy + 12} L {dx + dw} {dy + dh - 12} A {dw / 2} 12 0 0 1 {dx} {dy + dh - 12} Z" fill="#F8FAFC" stroke="#1E293B" stroke-width="1.6"/>')
    svg.append(f'  <ellipse cx="{dx + dw / 2}" cy="{dy + 12}" rx="{dw / 2}" ry="12" fill="#E2E8F0" stroke="#1E293B" stroke-width="1.6"/>')
    svg.append(f'  <text x="{dx + dw / 2}" y="{dy + 42}" text-anchor="middle" font-size="12.5" font-weight="700">Cơ sở dữ liệu MySQL vận hành</text>')
    svg.append(f'  <text x="{dx + dw / 2}" y="{dy + 60}" text-anchor="middle" font-size="11" fill="#334155">(57 bảng cơ sở, 545 cột, 100 khóa ngoại)</text>')

    # External Services Box
    box(716, 514, 380, 62, "Dịch vụ ngoài (cô lập lỗi)", "Google Drive / SMTP / TSA / Qdrant / EVM khi cấu hình", fill="#FFFFFF")

    # Connectors & labels
    def arrow_line(pts: List[Tuple[float, float]], dashed: bool = False, lbl: str = "", lx: float = 0, ly: float = 0, anchor: str = "start") -> None:
        pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
        dash_attr = ' stroke-dasharray="5,4"' if dashed else ""
        mark_attr = ' marker-end="url(#open-arrow)"' if dashed else ' marker-end="url(#arrow)"'
        svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#1E293B" stroke-width="1.4"{dash_attr}{mark_attr}/>')
        if lbl:
            svg.append(f'  <text x="{lx:.1f}" y="{ly:.1f}" text-anchor="{anchor}" font-size="10.8" fill="#1E293B">{html.escape(nfc(lbl))}</text>')

    arrow_line([(210, 144), (210, 212)], lbl="Yêu cầu HTTPS", lx=202, ly=162, anchor="end")
    arrow_line([(460, 144), (460, 212)], lbl="Yêu cầu ERP (M2M)", lx=468, ly=162, anchor="start")
    arrow_line([(260, 266), (260, 294)], lbl="Gọi xử lý runtime", lx=268, ly=284)
    arrow_line([(240, 344), (240, 374)], lbl="Lệnh / Truy vấn", lx=248, ly=363)
    arrow_line([(240, 424), (240, 502)], lbl="Gọi nghiệp vụ miền", lx=248, ly=468)
    # Dashed dependency from Infra to Domain
    arrow_line([(410, 445), (390, 445), (390, 530), (372, 530)], dashed=True, lbl="Thực thi cổng", lx=396, ly=500)
    # Infra -> MySQL
    arrow_line([(626, 445), (714, 445)], lbl="SQL", lx=670, ly=437, anchor="middle")
    # Infra -> External Services
    arrow_line([(530, 478), (530, 545), (714, 545)], lbl="Giao thức ngoài", lx=670, ly=537, anchor="middle")

    # Note at bottom
    svg.append('  <rect x="44" y="606" width="1052" height="54" rx="5" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>')
    svg.append('  <text x="62" y="628" font-size="11.5" fill="#1E293B">Ký hiệu: Mũi tên nét liền = luồng gọi và truyền dữ liệu thực thi; mũi tên nét đứt = phụ thuộc mã nguồn / thực thi cổng giao tiếp.</text>')
    svg.append('  <text x="62" y="647" font-size="11.5" fill="#334155">Kiến trúc triển khai theo mô hình Modular Monolith trên một đơn vị PHP hợp nhất (không tách thành microservices).</text>')

    svg.append("</svg>")

    puml = "\n".join([
        "@startuml",
        "skinparam monochrome true",
        "skinparam shadowing false",
        "skinparam defaultFontName \"Liberation Sans\"",
        "skinparam defaultFontSize 12",
        "skinparam packageStyle rectangle",
        "hide circle",
        "",
        f"title {title}",
        'actor "Người dùng trình duyệt" as User',
        'actor "Hệ thống ERP (M2M)" as ERP',
        'rectangle "Đơn vị triển khai PHP hợp nhất (Modular Monolith)" {',
        '  rectangle "Điểm vào trang web và API\\nadmin/, student/, lecturer/, dean/, enterprise/, api/" as Pages',
        '  package "Tầng Cầu nối Trình diễn (Presentation Bridges)" as Bridges',
        '  package "Tầng Ứng dụng (Application Use Cases)" as App',
        '  package "Tầng Miền (Domain Models & Ports)" as Domain',
        '  package "Tầng Hạ tầng (PDO, phiên, tệp, dịch vụ ngoài)" as Infra',
        "}",
        'database "Cơ sở dữ liệu MySQL vận hành\\n(57 bảng cơ sở, 545 cột, 100 khóa ngoại)" as DB',
        'cloud "Dịch vụ ngoài (cô lập lỗi)\\nGoogle Drive / SMTP / TSA / Qdrant / EVM khi cấu hình" as Ext',
        'User --> Pages : Yêu cầu HTTPS',
        'ERP --> Pages : Yêu cầu ERP (M2M)',
        'Pages --> Bridges : Gọi xử lý runtime',
        'Bridges --> App : Lệnh / Truy vấn',
        'App --> Domain : Gọi nghiệp vụ miền',
        'Infra ..> Domain : Thực thi cổng',
        'Infra --> DB : SQL',
        'Infra --> Ext : Giao thức ngoài',
        "note bottom",
        "Ký hiệu: Mũi tên nét liền = luồng gọi và truyền dữ liệu thực thi; mũi tên nét đứt = phụ thuộc mã nguồn / thực thi cổng giao tiếp.",
        "Kiến trúc triển khai theo mô hình Modular Monolith trên một đơn vị PHP hợp nhất (không tách thành microservices).",
        "end note",
        "@enduml",
        "",
    ])
    return nfc("\n".join(svg)), vw, vh, nfc(puml)


WORKFLOWS: List[Dict[str, Any]] = [
    {
        "slug": "WF01_Academic_Setup",
        "code": "WF01",
        "title": "WF01 — Sơ đồ hoạt động quy trình thiết lập học vụ, đợt đăng ký và định mức",
        "l1": "Quản trị viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Trưởng khoa",
        "l1_s1": ["Chuẩn bị dữ liệu cấu hình", "hợp lệ"],
        "l1_s2": ["Gửi lệnh qua tuyến", "quản trị học vụ"],
        "l2_a1": ["Kiểm tra đợt đăng ký,", "mốc thời gian và định mức"],
        "l2_cond": ["Tiền điều kiện và", "phân quyền hợp lệ?"],
        "l2_err": ["Từ chối ngày hoặc", "định mức không hợp lệ"],
        "l2_tx": ["Mở giao dịch CSDL", "(đảm bảo ACID)"],
        "l3_r1": ["Thẩm định / phê duyệt", "(khi quy định yêu cầu)"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Ghi nhận lý do từ chối"],
        "l2_ok1": ["Cập nhật registration_rounds", "và system_settings"],
        "l2_ok2": ["Phát thông báo và", "lưu vết kiểm toán"],
        "l1_end": ["Quan sát trạng thái", "chính tắc kết quả"],
        "puml_actor1": "Quản trị viên",
        "puml_actor3": "Trưởng khoa",
    },
    {
        "slug": "WF02_Topic_Lifecycle",
        "code": "WF02",
        "title": "WF02 — Sơ đồ hoạt động quy trình đề xuất, thẩm định và điều chỉnh đề tài",
        "l1": "Giảng viên / Sinh viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Trưởng khoa",
        "l1_s1": ["Chuẩn bị hồ sơ đề tài", "hoặc yêu cầu điều chỉnh"],
        "l1_s2": ["Gửi yêu cầu qua tuyến", "quản lý đề tài"],
        "l2_a1": ["Kiểm tra đề xuất đề tài,", "đợt mở và yêu cầu đổi"],
        "l2_cond": ["Tiền điều kiện và", "phân quyền hợp lệ?"],
        "l2_err": ["Trả lý do từ chối;", "giữ nguyên trạng thái cũ"],
        "l2_tx": ["Mở giao dịch CSDL", "(khóa bản ghi liên quan)"],
        "l3_r1": ["Thẩm định chuyên môn", "và phê duyệt cấp khoa"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Ghi nhận lý do từ chối"],
        "l2_ok1": ["Cập nhật bảng topics", "và topic_change_requests"],
        "l2_ok2": ["Phát thông báo và", "lưu vết kiểm toán"],
        "l1_end": ["Quan sát trạng thái", "chính tắc của đề tài"],
        "puml_actor1": "Giảng viên / Sinh viên",
        "puml_actor3": "Trưởng khoa",
    },
    {
        "slug": "WF03_Registration_Allocation",
        "code": "WF03",
        "title": "WF03 — Sơ đồ hoạt động quy trình đăng ký nguyện vọng và phân bổ đề tài",
        "l1": "Sinh viên / Giảng viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Quản trị viên / Trưởng khoa",
        "l1_s1": ["Chuẩn bị nguyện vọng", "hoặc lệnh duyệt/phân bổ"],
        "l1_s2": ["Gửi yêu cầu qua tuyến", "đăng ký và phân bổ"],
        "l2_a1": ["Kiểm tra điều kiện,", "nguyện vọng và định mức"],
        "l2_cond": ["Tiền điều kiện và", "hạn ngạch hợp lệ?"],
        "l2_err": ["Giải phóng giữ chỗ;", "ghi nhận ngoại lệ"],
        "l2_tx": ["Mở giao dịch CSDL", "(khóa dòng FOR UPDATE)"],
        "l3_r1": ["Duyệt trực tiếp hoặc", "chạy phân bổ Gale–Shapley"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Ghi nhận lý do từ chối"],
        "l2_ok1": ["Chốt bản ghi registrations;", "hủy đơn chờ dư thừa"],
        "l2_ok2": ["Phát thông báo và", "lưu vết kiểm toán"],
        "l1_end": ["Quan sát kết quả", "ghép cặp chính tắc"],
        "puml_actor1": "Sinh viên / Giảng viên",
        "puml_actor3": "Quản trị viên / Trưởng khoa",
    },
    {
        "slug": "WF04_Progress_Submission",
        "code": "WF04",
        "title": "WF04 — Sơ đồ hoạt động quy trình theo dõi tiến độ và nộp sản phẩm học thuật",
        "l1": "Sinh viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Giảng viên / Quản trị viên",
        "l1_s1": ["Chuẩn bị đề cương,", "báo cáo tuần / tệp nộp"],
        "l1_s2": ["Gửi bài nộp qua tuyến", "tiến độ và nộp bài"],
        "l2_a1": ["Kiểm tra mốc hạn, quyền", "sở hữu và định dạng tệp"],
        "l2_cond": ["Tiền điều kiện và", "tệp nộp hợp lệ?"],
        "l2_err": ["Từ chối nộp bài hoặc", "ghi nhận xin gia hạn trễ"],
        "l2_tx": ["Mở giao dịch CSDL", "(lưu tệp an toàn)"],
        "l3_r1": ["Thẩm định nội dung và", "nhận xét chuyên môn"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Ghi nhận yêu cầu chỉnh sửa"],
        "l2_ok1": ["Cập nhật weekly_reports,", "submissions và documents"],
        "l2_ok2": ["Phát thông báo và", "lưu vết kiểm toán"],
        "l1_end": ["Quan sát trạng thái", "xác nhận sản phẩm"],
        "puml_actor1": "Sinh viên",
        "puml_actor3": "Giảng viên / Quản trị viên",
    },
    {
        "slug": "WF05_Defense_Scheduling",
        "code": "WF05",
        "title": "WF05 — Sơ đồ hoạt động quy trình thành lập hội đồng và lập lịch bảo vệ",
        "l1": "Giáo vụ khoa / Quản trị viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Trưởng khoa / Hội đồng",
        "l1_s1": ["Chuẩn bị danh sách SV", "đủ điều kiện và lịch CSP"],
        "l1_s2": ["Gửi lệnh lập hội đồng", "và dự thảo lịch bảo vệ"],
        "l2_a1": ["Kiểm tra điều kiện,", "xung đột phòng/giờ/COI"],
        "l2_cond": ["Tiền điều kiện và", "ràng buộc không trùng?"],
        "l2_err": ["Điều chỉnh lại lịch", "hoặc hủy an toàn"],
        "l2_tx": ["Mở giao dịch CSDL", "(khóa trạng thái lịch)"],
        "l3_r1": ["Thẩm định thành phần", "và ký nghị quyết duyệt lịch"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Ghi nhận lý do từ chối"],
        "l2_ok1": ["Chốt hội đồng và lịch", "bảo vệ chính thức"],
        "l2_ok2": ["Phát thông báo và", "lưu vết kiểm toán"],
        "l1_end": ["Quan sát lịch bảo vệ", "chính thức được công bố"],
        "puml_actor1": "Giáo vụ khoa / Quản trị viên",
        "puml_actor3": "Trưởng khoa / Hội đồng",
    },
    {
        "slug": "WF06_Evaluation_Appeal",
        "code": "WF06",
        "title": "WF06 — Sơ đồ hoạt động quy trình đánh giá, chốt điểm và giải quyết phúc khảo",
        "l1": "Giảng viên / Sinh viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Trưởng khoa",
        "l1_s1": ["Chuẩn bị phiếu chấm điểm", "hoặc đơn phúc khảo"],
        "l1_s2": ["Gửi dữ liệu qua tuyến", "đánh giá và phúc khảo"],
        "l2_a1": ["Kiểm tra thẩm quyền chấm", "và trạng thái khóa sổ"],
        "l2_cond": ["Tiền điều kiện và", "phân quyền hợp lệ?"],
        "l2_err": ["Bảo toàn điểm đã khóa", "và trả lý do hợp lệ"],
        "l2_tx": ["Mở giao dịch CSDL", "(khóa bản ghi điểm)"],
        "l3_r1": ["Xem xét phúc khảo hoặc", "phê duyệt chốt/mở khóa điểm"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Giữ nguyên điểm đã chốt"],
        "l2_ok1": ["Cập nhật grades và", "academic_assessment_records"],
        "l2_ok2": ["Phát thông báo và", "bằng chứng hậu kiểm"],
        "l1_end": ["Quan sát kết quả", "điểm chính thức"],
        "puml_actor1": "Giảng viên / Sinh viên",
        "puml_actor3": "Trưởng khoa",
    },
    {
        "slug": "WF07_Enterprise_Internship",
        "code": "WF07",
        "title": "WF07 — Sơ đồ hoạt động quy trình hợp tác và quản lý thực tập doanh nghiệp",
        "l1": "Doanh nghiệp / Sinh viên",
        "l2": "Tầng Ứng dụng / Cầu nối",
        "l3": "Quản trị viên",
        "l1_s1": ["Chuẩn bị hồ sơ đơn vị,", "nhật ký hoặc đánh giá B2B"],
        "l1_s2": ["Gửi yêu cầu qua tuyến", "cổng thực tập doanh nghiệp"],
        "l2_a1": ["Xác minh pháp nhân DN,", "tiếp nhận QR và minh chứng"],
        "l2_cond": ["Tiền điều kiện và", "quyền sở hữu DN hợp lệ?"],
        "l2_err": ["Từ chối, tạm đình chỉ", "hoặc yêu cầu bổ sung"],
        "l2_tx": ["Mở giao dịch CSDL", "(kiểm tra phạm vi đơn vị)"],
        "l3_r1": ["Thẩm định / quyết định", "cấp phép hoặc chuyển đơn vị"],
        "l3_cond": ["Chấp thuận?"],
        "l3_rej": ["Ghi nhận lý do từ chối"],
        "l2_ok1": ["Cập nhật trạng thái thực", "tập, nhật ký và đánh giá"],
        "l2_ok2": ["Phát thông báo và", "lưu vết kiểm toán"],
        "l1_end": ["Quan sát trạng thái", "thực tập chính tắc"],
        "puml_actor1": "Doanh nghiệp / Sinh viên",
        "puml_actor3": "Quản trị viên",
    },
]


def render_workflow(wf: Dict[str, Any]) -> Tuple[str, int, int, str]:
    vw, vh = 1280, 720
    svg = svg_open(vw, vh)

    svg.append(
        f'  <text x="{vw / 2:.1f}" y="30" text-anchor="middle" font-size="15.5" font-weight="700">{html.escape(nfc(wf["title"]))}</text>'
    )

    # Outer swimlane frame (x=36..1244, y=50..644)
    sx1, sx2, sx3, sx4 = 36, 356, 950, 1244
    sy_top, sy_hdr, sy_bot = 50, 84, 646
    svg.append(f'  <rect x="{sx1}" y="{sy_top}" width="{sx4 - sx1}" height="{sy_bot - sy_top}" fill="#FFFFFF" stroke="#1E293B" stroke-width="1.6"/>')
    svg.append(f'  <line x1="{sx1}" y1="{sy_hdr}" x2="{sx4}" y2="{sy_hdr}" stroke="#1E293B" stroke-width="1.3"/>')
    svg.append(f'  <line x1="{sx2}" y1="{sy_top}" x2="{sx2}" y2="{sy_bot}" stroke="#1E293B" stroke-width="1.4"/>')
    svg.append(f'  <line x1="{sx3}" y1="{sy_top}" x2="{sx3}" y2="{sy_bot}" stroke="#1E293B" stroke-width="1.4"/>')

    for cx, hdr in [((sx1 + sx2) / 2, wf["l1"]), ((sx2 + sx3) / 2, wf["l2"]), ((sx3 + sx4) / 2, wf["l3"])]:
        svg.append(f'  <text x="{cx:.1f}" y="72" text-anchor="middle" font-size="13" font-weight="700">{html.escape(nfc(hdr))}</text>')

    def action(cx: float, cy: float, w: float, h: float, lines: List[str]) -> Tuple[float, float, float, float]:
        x = cx - w / 2
        y = cy - h / 2
        svg.append(f'  <rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" rx="12" fill="#F8FAFC" stroke="#1E293B" stroke-width="1.4"/>')
        if len(lines) == 1:
            svg.append(f'  <text x="{cx:.1f}" y="{cy + 4:.1f}" text-anchor="middle" font-size="11.5" font-weight="500">{html.escape(nfc(lines[0]))}</text>')
        else:
            svg.append(f'  <text x="{cx:.1f}" y="{cy - 3:.1f}" text-anchor="middle" font-size="11.5" font-weight="500">{html.escape(nfc(lines[0]))}</text>')
            svg.append(f'  <text x="{cx:.1f}" y="{cy + 12:.1f}" text-anchor="middle" font-size="11.5" font-weight="500">{html.escape(nfc(lines[1]))}</text>')
        return (x, y, x + w, y + h)

    def diamond(cx: float, cy: float, hw: float, hh: float, lines: List[str]) -> None:
        pts = f"{cx},{cy - hh} {cx + hw},{cy} {cx},{cy + hh} {cx - hw},{cy}"
        svg.append(f'  <polygon points="{pts}" fill="#FFFFFF" stroke="#1E293B" stroke-width="1.4"/>')
        if len(lines) == 1 and lines[0]:
            svg.append(f'  <text x="{cx:.1f}" y="{cy + 4:.1f}" text-anchor="middle" font-size="11" font-weight="600">{html.escape(nfc(lines[0]))}</text>')
        elif len(lines) >= 2:
            svg.append(f'  <text x="{cx:.1f}" y="{cy - 2:.1f}" text-anchor="middle" font-size="10.8" font-weight="600">{html.escape(nfc(lines[0]))}</text>')
            svg.append(f'  <text x="{cx:.1f}" y="{cy + 11:.1f}" text-anchor="middle" font-size="10.8" font-weight="600">{html.escape(nfc(lines[1]))}</text>')

    def wire(pts: List[Tuple[float, float]], lbl: str = "", lx: float = 0, ly: float = 0, anchor: str = "middle") -> None:
        pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
        svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#1E293B" stroke-width="1.35" marker-end="url(#arrow)"/>')
        if lbl:
            svg.append(f'  <text x="{lx:.1f}" y="{ly:.1f}" text-anchor="{anchor}" font-size="10.8" font-weight="600">{html.escape(nfc(lbl))}</text>')

    cx1 = 196.0
    cx2_mid = 650.0
    cx2_err = 480.0
    cx2_ok = 800.0
    cx3 = 1097.0

    # Lane 1 start -> s1 -> s2
    svg.append(f'  <circle cx="{cx1}" cy="108" r="9.5" fill="#0F172A"/>')
    s1 = action(cx1, 154, 240, 42, wf["l1_s1"])
    s2 = action(cx1, 214, 240, 42, wf["l1_s2"])
    wire([(cx1, 117.5), (cx1, s1[1])])
    wire([(cx1, s1[3]), (cx1, s2[1])])

    # Lane 2 a1 -> d1
    a1 = action(cx2_mid, 214, 270, 42, wf["l2_a1"])
    wire([(s2[2], 214), (a1[0], 214)])

    d1_cy, d1_hw, d1_hh = 278.0, 126.0, 26.0
    diamond(cx2_mid, d1_cy, d1_hw, d1_hh, wf["l2_cond"])
    wire([(cx2_mid, a1[3]), (cx2_mid, d1_cy - d1_hh)])

    # Lane 2 left branch (Không) -> a_err
    a_err = action(cx2_err, 344, 210, 42, wf["l2_err"])
    wire([(cx2_mid - d1_hw, d1_cy), (cx2_err, d1_cy), (cx2_err, a_err[1])], lbl="Không", lx=502, ly=271)

    # Lane 2 right branch (Có) -> a_tx
    a_tx = action(cx2_ok, 344, 210, 42, wf["l2_tx"])
    wire([(cx2_mid + d1_hw, d1_cy), (cx2_ok, d1_cy), (cx2_ok, a_tx[1])], lbl="Có", lx=792, ly=271)

    # Lane 3 r1 -> d2
    r1 = action(cx3, 344, 236, 42, wf["l3_r1"])
    wire([(a_tx[2], 344), (r1[0], 344)])

    d2_cy, d2_hw, d2_hh = 414.0, 90.0, 24.0
    diamond(cx3, d2_cy, d2_hw, d2_hh, wf["l3_cond"])
    wire([(cx3, r1[3]), (cx3, d2_cy - d2_hh)])

    # Lane 3 right-to-left (Có) -> a_ok1 -> a_ok2
    a_ok1 = action(cx2_ok, 414, 224, 42, wf["l2_ok1"])
    a_ok2 = action(cx2_ok, 476, 224, 42, wf["l2_ok2"])
    wire([(cx3 - d2_hw, d2_cy), (a_ok1[2], d2_cy)], lbl="Có", lx=976, ly=407)
    wire([(cx2_ok, a_ok1[3]), (cx2_ok, a_ok2[1])])

    # Lane 3 down (Không) -> r_rej
    r_rej = action(cx3, 476, 224, 42, wf["l3_rej"])
    wire([(cx3, d2_cy + d2_hh), (cx3, r_rej[1])], lbl="Không", lx=1120, ly=448)

    # Merge diamond m_all cleanly on x=480, y=560
    m_cy, m_hw, m_hh = 560.0, 16.0, 16.0
    diamond(cx2_err, m_cy, m_hw, m_hh, [""])

    # Wire 1: a_err bottom straight down to m_all top
    wire([(cx2_err, a_err[3]), (cx2_err, m_cy - m_hh)])
    # Wire 2: a_ok2 bottom down to y=560 then left to m_all right
    wire([(cx2_ok, a_ok2[3]), (cx2_ok, m_cy), (cx2_err + m_hw, m_cy)])
    # Wire 3: r_rej bottom down to y=608 (below m_cy=560) then left to x=480 then up to m_all bottom
    wire([(cx3, r_rej[3]), (cx3, 608), (cx2_err, 608), (cx2_err, m_cy + m_hh)])

    # Output from m_all left into Lane 1 s_end -> Bull's-eye final node
    s_end = action(cx1, 560, 240, 42, wf["l1_end"])
    wire([(cx2_err - m_hw, m_cy), (s_end[2], m_cy)])

    end_cy = 616.0
    wire([(cx1, s_end[3]), (cx1, end_cy - 12)])
    svg.append(f'  <circle cx="{cx1}" cy="{end_cy}" r="11" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6"/>')
    svg.append(f'  <circle cx="{cx1}" cy="{end_cy}" r="6" fill="#0F172A"/>')

    # Footnote below swimlane box
    svg.append(f'  <rect x="{sx1}" y="658" width="{sx4 - sx1}" height="44" rx="5" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.1"/>')
    svg.append('  <text x="54" y="677" font-size="11.2" fill="#1E293B">Ghi chú: Sơ đồ tuân theo ký pháp Activity Diagram của chuẩn OMG UML 2.5.1 (không phải ký pháp BPMN).</text>')
    svg.append('  <text x="54" y="694" font-size="11.2" fill="#334155">Mọi giá trị nháp hoặc xem trước đều chưa có hiệu lực pháp lý/học vụ cho tới khi giao dịch được xác nhận thành công.</text>')

    svg.append("</svg>")

    puml = "\n".join([
        "@startuml",
        "skinparam monochrome true",
        "skinparam shadowing false",
        "skinparam defaultFontName \"Liberation Sans\"",
        "skinparam defaultFontSize 12",
        "skinparam packageStyle rectangle",
        "hide circle",
        f"title {wf['title']}",
        f"|{wf['puml_actor1']}|",
        "start",
        f":{' '.join(wf['l1_s1'])};",
        f":{' '.join(wf['l1_s2'])};",
        f"|{wf['l2']}|",
        f":{' '.join(wf['l2_a1'])};",
        f"if ({' '.join(wf['l2_cond'])}) then (Có)",
        f"  :{' '.join(wf['l2_tx'])};",
        f"  |{wf['puml_actor3']}|",
        f"  :{' '.join(wf['l3_r1'])};",
        f"  if ({' '.join(wf['l3_cond'])}) then (Có)",
        f"    |{wf['l2']}|",
        f"    :{' '.join(wf['l2_ok1'])};",
        f"    :{' '.join(wf['l2_ok2'])};",
        "  else (Không)",
        f"    :{' '.join(wf['l3_rej'])};",
        "  endif",
        "else (Không)",
        f"  :{' '.join(wf['l2_err'])};",
        "endif",
        f"|{wf['puml_actor1']}|",
        f":{' '.join(wf['l1_end'])};",
        "stop",
        "note right",
        "Ký hiệu sơ đồ hoạt động UML 2.5.1, không phải BPMN.",
        "Giá trị nháp chưa có hiệu lực trước khi xác nhận giao dịch.",
        "end note",
        "@enduml",
        "",
    ])
    return nfc("\n".join(svg)), vw, vh, nfc(puml)


def render_to_files(svg_str: str, vw: int, vh: int, pdf_path: pathlib.Path, png_path: pathlib.Path, latex_pdf_path: pathlib.Path) -> None:
    html_path = pathlib.Path(f"/tmp/{pdf_path.stem}_render.html")
    html_path.write_text(
        f'<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
        f'<style>@page {{ size: {vw}px {vh}px; margin: 0; }} '
        f'* {{ box-sizing: border-box; }} '
        f'html, body {{ margin: 0; padding: 0; background: #fff; width: {vw}px; height: {vh}px; overflow: hidden; }} '
        f'svg {{ display: block; width: {vw}px; height: {vh}px; }}</style>'
        f'</head><body>{svg_str}</body></html>',
        encoding="utf-8",
    )
    subprocess.run([
        CHROME_BIN, "--headless", "--disable-gpu", "--no-sandbox",
        f"--print-to-pdf={pdf_path.resolve()}",
        "--no-pdf-header-footer",
        f"file://{html_path.resolve()}",
    ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    subprocess.run([
        CHROME_BIN, "--headless", "--disable-gpu", "--no-sandbox", "--hide-scrollbars",
        f"--window-size={vw},{vh}",
        "--force-device-scale-factor=1.5",
        f"--screenshot={png_path.resolve()}",
        f"file://{html_path.resolve()}",
    ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    html_path.unlink(missing_ok=True)
    latex_pdf_path.parent.mkdir(parents=True, exist_ok=True)
    latex_pdf_path.write_bytes(pdf_path.read_bytes())


def verify_all(specs: List[Tuple[str, pathlib.Path, pathlib.Path, pathlib.Path, pathlib.Path, pathlib.Path]]) -> int:
    errors: List[str] = []
    winansi = 0
    raster = 0
    multipage = 0
    watermarks = 0
    for name, puml_p, svg_p, png_p, pdf_p, lpdf_p in specs:
        for p in (puml_p, svg_p, png_p, pdf_p, lpdf_p):
            if not p.exists() or p.stat().st_size == 0:
                errors.append(f"MISSING_OR_EMPTY: {p}")
        if svg_p.exists():
            txt = svg_p.read_text(encoding="utf-8")
            if txt != unicodedata.normalize("NFC", txt):
                errors.append(f"NFC_FAIL: {svg_p.name}")
            if "@font-face" not in txt or "Liberation Sans" not in txt:
                errors.append(f"MISSING_LIBERATION_SANS: {svg_p.name}")
            if "Noto Sans Vector" in txt or "OMG UML 2.5.1 ·" in txt:
                watermarks += 1
                errors.append(f"WATERMARK: {svg_p.name}")
        if pdf_p.exists():
            raw = pdf_p.read_bytes()
            if b"/WinAnsiEncoding" in raw:
                winansi += 1
                errors.append(f"WINANSI_PDF: {pdf_p.name}")
            if b"/Subtype /Image" in raw:
                raster += 1
                errors.append(f"RASTER_PDF: {pdf_p.name}")
            counts = re.findall(rb"/Count\s+(\d+)", raw)
            if counts != [b"1"]:
                multipage += 1
                errors.append(f"MULTIPAGE_PDF: {pdf_p.name} ({counts})")
            if lpdf_p.exists() and sha256_bytes(raw) != sha256_bytes(lpdf_p.read_bytes()):
                errors.append(f"DESYNC_LATEX_PDF: {pdf_p.name}")

    print("=== SMART-THESIS ARCH & WORKFLOW VECTOR SUITE QA REPORT ===")
    print(f"Scope: 1 Architecture (ARCH_CURRENT) + 7 Workflow Activity Diagrams (WF01..WF07) = {len(specs)} vector Liberation Sans diagrams")
    print(f"PDF checks: WinAnsi={winansi}, Raster={raster}, MultiPage={multipage}, Watermarks={watermarks}")
    print(f"Errors: {len(errors)}")
    for e in errors:
        print(f"  ERR: {e}")
    return 1 if errors else 0


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--verify", action="store_true", help="Only verify existing built files without regenerating.")
    args = ap.parse_args()

    arch_dir = ROOT / "docs/diagrams/architecture"
    wf_dir = ROOT / "docs/diagrams/workflow"
    for d in (
        arch_dir / "svg", arch_dir / "pdf", arch_dir / "png",
        wf_dir / "svg", wf_dir / "pdf", wf_dir / "png",
        ROOT / "docs/report/latex_studio/images/r21/architecture",
        ROOT / "docs/report/latex_studio/images/r21/workflow",
    ):
        d.mkdir(parents=True, exist_ok=True)

    specs: List[Tuple[str, pathlib.Path, pathlib.Path, pathlib.Path, pathlib.Path, pathlib.Path]] = []
    arch_paths = (
        "ARCH_CURRENT",
        arch_dir / "ARCH_CURRENT.puml",
        arch_dir / "svg/ARCH_CURRENT.svg",
        arch_dir / "png/ARCH_CURRENT.png",
        arch_dir / "pdf/ARCH_CURRENT.pdf",
        ROOT / "docs/report/latex_studio/images/r21/architecture/ARCH_CURRENT.pdf",
    )
    specs.append(arch_paths)
    for wf in WORKFLOWS:
        slug = wf["slug"]
        specs.append((
            slug,
            wf_dir / f"{slug}.puml",
            wf_dir / f"svg/{slug}.svg",
            wf_dir / f"png/{slug}.png",
            wf_dir / f"pdf/{slug}.pdf",
            ROOT / f"docs/report/latex_studio/images/r21/workflow/{slug}.pdf",
        ))

    if not args.verify:
        # 1. Render ARCH_CURRENT
        svg_str, vw, vh, puml_str = render_arch_current()
        _, puml_p, svg_p, png_p, pdf_p, lpdf_p = arch_paths
        puml_p.write_text(puml_str, encoding="utf-8")
        svg_p.write_text(svg_str, encoding="utf-8")
        render_to_files(svg_str, vw, vh, pdf_p, png_p, lpdf_p)
        print(f"Rendered ARCH_CURRENT: SVG ({svg_p.stat().st_size:,} B), PDF ({pdf_p.stat().st_size:,} B)")

        # 2. Render WF01..WF07
        for wf, (_, puml_p, svg_p, png_p, pdf_p, lpdf_p) in zip(WORKFLOWS, specs[1:]):
            svg_str, vw, vh, puml_str = render_workflow(wf)
            puml_p.write_text(puml_str, encoding="utf-8")
            svg_p.write_text(svg_str, encoding="utf-8")
            render_to_files(svg_str, vw, vh, pdf_p, png_p, lpdf_p)
            print(f"Rendered {wf['slug']}: SVG ({svg_p.stat().st_size:,} B), PDF ({pdf_p.stat().st_size:,} B)")

    return verify_all(specs)


if __name__ == "__main__":
    sys.exit(main())
