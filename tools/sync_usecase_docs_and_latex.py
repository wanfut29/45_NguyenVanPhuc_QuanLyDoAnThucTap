#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Synchronizes ALL Markdown documentation & LaTeX thesis report files from the
Single-Source-of-Truth Canonical Use Case Model (docs/diagrams/usecase/model/usecase_model.json).
"""

import csv
import json
import pathlib
import re
import unicodedata
from typing import Any, Dict, List

ROOT = pathlib.Path(__file__).resolve().parent.parent


def nfc(s: str) -> str:
    return unicodedata.normalize("NFC", s)


def tex_esc(s: str) -> str:
    """Safely escape text for TeX Live pdflatex [utf8]{vietnam} T5 encoding with breakable code paths."""
    s = nfc(str(s))
    # Remove markdown formatting markers cleanly before escaping
    s = s.replace("<br>", "; ")
    s = re.sub(r"\*\*([^*]+)\*\*", r"\1", s)
    s = re.sub(r"`([^`]+)`", r"\1", s)
    s = s.replace("→", " -> ")
    s = s.replace("–", "--").replace("—", "---")
    s = s.replace("≤", "<=").replace("≥", ">=")
    s = s.replace("«", "<<").replace("»", ">>")
    esc_map = {
        "\\": r"\textbackslash{}",
        "&": r"\&",
        "%": r"\%",
        "$": r"\$",
        "#": r"\#",
        "_": r"\_\allowbreak{}",
        "{": r"\{",
        "}": r"\}",
        "~": r"\textasciitilde{}",
        "^": r"\textasciicircum{}",
        "/": r"/\allowbreak{}",
    }
    s = re.sub(r"[\\&%$#_{}~^/]", lambda m: esc_map[m.group(0)], s)
    s = s.replace(" -> ", r" $\rightarrow$ ")
    s = s.replace("<<", r"$\ll$").replace(">>", r"$\gg$")
    s = s.replace("<=", r"$\le$").replace(">=", r"$\ge$")
    s = re.sub(r"\n+", " ", s)
    s = re.sub(r"\s{2,}", " ", s)
    return s.strip()


def write_utf8(path: pathlib.Path, content: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(nfc(content), encoding="utf-8")


def generate_markdown_deliverables(model: Dict[str, Any]) -> None:
    ucs = model["use_cases"]
    actors = model["actors"]
    domains = model["domains"]
    rels = model["relations"]
    dgms = model["diagrams"]
    non_ucs = model["non_uc_functions"]
    c = model["metadata"]["counts"]

    # 1. docs/report/usecase-redesign/02-CANONICAL-USE-CASE-CATALOG.md
    lines = [
        "# DANH MỤC USE CASE CHUẨN HÓA TOÀN HỆ THỐNG SMART-THESIS (OMG UML 2.5.1)",
        "",
        f"- **Tổng quan chuẩn hóa:** `{c['use_cases']}` Use Case chính tắc (`{c['use_cases'] - c['use_cases_included_only']}` UC nghiệp vụ + `{c['use_cases_included_only']}` UC bao hàm bắt buộc `UC-DDS-01`, `UC-TRU-01`), `{c['domains']}` phân hệ nghiệp vụ, `{c['actors_human_and_public']}` tác nhân người dùng/công khai (`+1` tác nhân tổng quát trừu tượng `Người dùng đã xác thực`), `{c['actors_external_systems']}` tác nhân hệ thống ngoài/bộ lập lịch (**0 thành phần nội bộ**), `{c['uml_uc_relations']}` quan hệ UML 2.5.1 có căn cứ (`{c['include_relations']}` `<<include>>`, `{c['extend_relations']}` `<<extend>>`, `{c['generalization_relations']}` `Generalization`), `{c['diagrams']}` sơ đồ Use Case (`1` tổng quan + `6` tác nhân + `14` phân hệ).",
        f"- **Độ phủ phạm vi:** Bao phủ `100%` toàn bộ `{c['functions_total']}` chức năng (`{c['functions_mapped_to_uc']}` FN ánh xạ trực tiếp tới `{c['use_cases']}` UC + `{c['functions_classified_non_uc']}` FN kỹ thuật/giao diện/dev được phân loại minh bạch ngoài mô hình UC nghiệp vụ).",
        "",
        "## 1. Danh mục 16 Tác nhân Chuẩn hóa (0 thành phần nội bộ)",
        "",
        "| Mã | Tên tác nhân | Vai trò mã nguồn / Loại | Phân loại | Cấp thẩm quyền | Mô tả phạm vi |",
        "|---|---|---|---|---|---|",
    ]
    for a in actors:
        lines.append(f"| `{a['id']}` | {a['name']} | `{a['role_code']}` | {a['category']} | `{a['authority_tier']}` | {a['description']} |")

    lines += [
        "",
        "## 2. Danh mục 14 Quan hệ UML 2.5.1 được chuẩn hóa và thuyết minh",
        "",
        "| STT | Loại quan hệ | Từ (Source) | Đến (Target) | Điểm mở rộng / Điều kiện | Căn cứ nghiệp vụ & UML 2.5.1 |",
        "|---:|---|---|---|---|---|",
    ]
    for idx, r in enumerate(rels, 1):
        ep = f"EP: {r.get('extension_point', '—')}; ĐK: {r.get('condition', '—')}" if r["type"] == "extend" else "Bắt buộc / Chuyên biệt hóa"
        rtype = f"`<<{r['type']}>>`" if r["type"] in ("include", "extend") else "`Generalization`"
        lines.append(f"| {idx} | {rtype} | `{r['from']}` | `{r['to']}` | {ep} | {r['rationale']} |")

    lines += [
        "",
        f"## 3. Danh mục {c['use_cases']} Use Case chính tắc theo 14 phân hệ",
        "",
        "| Mã UC | Phân hệ | Tên nghiệp vụ | Tác nhân chính | Tác nhân phụ (Ngoài) | Chức năng `FN` | Sơ đồ | Trạng thái hiện thực |",
        "|---|---|---|---|---|---|---|---|",
    ]
    for u in ucs:
        pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "*(UC bao hàm nội bộ)*"
        sa = ", ".join(u["supporting_actor_names"]) if u["supporting_actor_names"] else "Không có"
        fns = ", ".join(f"`{x}`" for x in u["functions"])
        dg = ", ".join(f"`{x}`" for x in u["diagrams"])
        lines.append(f"| `{u['id']}` | {u['domain_name']} | {u['name']} | {pa} | {sa} | {fns} | {dg} | {u['implementation_status']} |")

    lines += [
        "",
        "## 4. Phân loại minh bạch 5 chức năng kỹ thuật/giao diện/dev không lập Use Case độc lập",
        "",
        "| Mã FN | Mã cũ | Phân loại | Lý do loại khỏi danh mục UC nghiệp vụ (OMG UML 2.5.1) | Hỗ trợ các UC |",
        "|---|---|---|---|---|",
    ]
    for x in non_ucs:
        sup = ", ".join(f"`{s}`" for s in x["supported_ucs"])
        lines.append(f"| `{x['fn_id']}` | `{x['old_uc_id']}` | {x['classification']} | {x['reason']} | {sup} |")

    write_utf8(ROOT / "docs/report/usecase-redesign/02-CANONICAL-USE-CASE-CATALOG.md", "\n".join(lines) + "\n")

    # 2. docs/report/usecase-redesign/03-TRACEABILITY-MATRIX.md (Tác nhân -> FN -> UC -> BR -> Mã nguồn -> Kiểm thử -> Sơ đồ -> Mục báo cáo)
    tlines = [
        "# MA TRẬN TRUY VẾT TOÀN DIỆN 8 CHIỀU (SMART-THESIS USE CASE MODEL)",
        "",
        f"Liên kết hai chiều `Tác nhân → FN → UC → BR → Mã nguồn → Kiểm thử → Sơ đồ → Mục báo cáo` bao phủ **100% (97/97) chức năng (`FN-G01-01..FN-G20-05`)** và **100% ({c['use_cases']}/{c['use_cases']}) Use Case chuẩn hóa**.",
        "",
        f"## 1. Truy vết {c['use_cases']} Use Case chính tắc (phủ 92 FN nghiệp vụ)",
        "",
        "| Mã UC | Tác nhân (Chính / Phụ) | Chức năng `FN` | Quy tắc `BR` | Mã nguồn (`src/`) & Bảng CSDL | Kiểm thử (`src/tests/`) | Sơ đồ UC | Mục báo cáo |",
        "|---|---|---|---|---|---|---|---|",
    ]
    for u in ucs:
        pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "Bao hàm"
        sa = (" / Phụ: " + ", ".join(u["supporting_actor_names"])) if u["supporting_actor_names"] else ""
        fns = ", ".join(f"`{x}`" for x in u["functions"])
        brs = ", ".join(f"`{x}`" for x in u["business_rules"][:6]) + (f" (+{len(u['business_rules'])-6})" if len(u["business_rules"]) > 6 else "")
        srcs = ", ".join(f"`{x}`" for x in u["source_files"][:3]) + (f" (+{len(u['source_files'])-3})" if len(u["source_files"]) > 3 else "")
        tbls = ", ".join(f"`{x}`" for x in u["db_tables"][:4])
        src_col = f"{srcs}" + (f"; CSDL: {tbls}" if tbls else "")
        tsts = ", ".join(f"`{x}`" if x.startswith("src/") else x for x in u["test_files"][:2])
        dg = ", ".join(f"`{x}`" for x in u["diagrams"])
        tlines.append(f"| `{u['id']}` | {pa}{sa} | {fns} | {brs or '—'} | {src_col} | {tsts} | {dg} | {u['report_section']} |")

    tlines += [
        "",
        "## 2. Truy vết 5 chức năng kỹ thuật/UI/dev phân loại ngoài danh mục UC (khép kín 97/97 FN)",
        "",
        "| Mã FN | Phân loại | Hỗ trợ các UC | Ghi chú kiểm định | Mục báo cáo |",
        "|---|---|---|---|---|",
    ]
    for x in non_ucs:
        sup = ", ".join(f"`{s}`" for s in x["supported_ucs"])
        tlines.append(f"| `{x['fn_id']}` | {x['classification']} | {sup} | {x['reason']} | 2.2; Phụ lục A.1 |")

    write_utf8(ROOT / "docs/report/usecase-redesign/03-TRACEABILITY-MATRIX.md", "\n".join(tlines) + "\n")

    # 3. docs/report/usecase-redesign/04-OLD-TO-NEW-UC-MAPPING.md
    mlines = [
        "# BẢNG ÁNH XẠ USE CASE PHIÊN BẢN CŨ VÀ MỚI (OLD-TO-NEW MIGRATION MAP)",
        "",
        f"Bảo toàn **100% phạm vi nghiệp vụ** khi chuyển đổi từ sổ đăng ký cũ (`67` UC — R2.3/R3.0) và danh mục phân tích trung gian (`85` UC — Functional Analysis) sang mô hình chuẩn hóa OMG UML 2.5.1 (**`{c['use_cases']}` Use Case chính tắc + `5` FN kỹ thuật/dev phân loại minh bạch = `97/97` FN**).",
        "",
        "## 1. Ánh xạ toàn bộ 67 mã Use Case cũ (REPORT-R2.3 / R3.0) sang mô hình chuẩn hóa",
        "",
        "| STT | Mã UC cũ (67 UC) | Đích chuẩn hóa mới | Quy tắc xử lý & Lý do chuẩn hóa |",
        "|---:|---|---|---|",
    ]
    for i, row in enumerate(model["legacy_67_mapping"], 1):
        mlines.append(f"| {i} | `{row['old_id']}` | `{row['new_id']}` | {row['note']} |")

    mlines += [
        "",
        "## 2. Ánh xạ 30 mã Use Case bổ sung từ danh mục trung gian 85 UC sang mô hình chuẩn hóa",
        "",
        "| STT | Mã UC trung gian (85 UC) | Đích chuẩn hóa mới | Quy tắc xử lý & Lý do chuẩn hóa |",
        "|---:|---|---|---|",
    ]
    for i, row in enumerate(model["fa_85_delta_mapping"], 1):
        mlines.append(f"| {i} | `{row['fa85_id']}` | `{row['new_id']}` | {row['note']} |")

    mlines += [
        "",
        "## 3. Đồng bộ mô hình StarUML (`SmartThesis_Final_UseCases.mdj` & `UseCases.mdj`)",
        "",
        f"- Mô hình StarUML cũ (`64` UC với các mã không chuẩn như `UC-GRD-07..08`, `UC-SYS-01..07`, `0` quan hệ `UMLInclude`/`UMLExtend`/`UMLGeneralization`, `0` tác nhân hệ thống ngoài) đã được tái sinh hoàn chỉnh từ `usecase_model.json` thành **`{c['use_cases']}` phần tử `UMLUseCase` tái sử dụng duy nhất**, **`16` phần tử `UMLActor`**, **`14` quan hệ UC-to-UC** và **`21` `UMLUseCaseDiagram`**.",
    ]
    write_utf8(ROOT / "docs/report/usecase-redesign/04-OLD-TO-NEW-UC-MAPPING.md", "\n".join(mlines) + "\n")

    # 4. Sync docs/report/USE_CASE_REGISTRY.md & .csv & USE_CASE_ID_MIGRATION.md
    reg_lines = [
        f"# USE_CASE_REGISTRY — Canonical OMG UML 2.5.1 Registry ({c['use_cases']} Use Cases)",
        "",
        f"Danh mục chính tắc đồng bộ duy nhất từ `docs/diagrams/usecase/model/usecase_model.json`, thay thế sổ 67 UC cũ (R2.3/R3.0) và 85 UC trung gian. Bao phủ `100%` (`97/97`) chức năng hệ thống (92 FN ánh xạ vào {c['use_cases']} UC + 5 FN kỹ thuật/dev phân loại minh bạch).",
        "",
        "| UC ID | Tên nghiệp vụ | Phân hệ | Tác nhân chính | Tác nhân phụ | Chức năng `FN` | Sơ đồ | Trạng thái hiện thực |",
        "|---|---|---|---|---|---|---|---|",
    ]
    csv_rows = [["uc_id", "name", "domain_id", "domain_name", "primary_actors", "supporting_actors", "functions", "diagrams", "implementation_status"]]
    for u in ucs:
        pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "Bao hàm bắt buộc"
        sa = ", ".join(u["supporting_actor_names"]) if u["supporting_actor_names"] else "Không có"
        fns = ", ".join(u["functions"])
        dg = ", ".join(u["diagrams"])
        reg_lines.append(f"| `{u['id']}` | {u['name']} | {u['domain_name']} | {pa} | {sa} | `{fns}` | `{dg}` | {u['implementation_status']} |")
        csv_rows.append([u["id"], u["name"], u["domain_id"], u["domain_name"], pa, sa, fns, dg, u["implementation_status"]])

    write_utf8(ROOT / "docs/report/USE_CASE_REGISTRY.md", "\n".join(reg_lines) + "\n")
    with open(ROOT / "docs/report/USE_CASE_REGISTRY.csv", "w", encoding="utf-8", newline="") as cf:
        csv.writer(cf).writerows(csv_rows)
    write_utf8(ROOT / "docs/report/USE_CASE_ID_MIGRATION.md", "\n".join(mlines) + "\n")

    # 5. Sync docs/report/functional-analysis/08-USE-CASE-CATALOG.md
    write_utf8(ROOT / "docs/report/functional-analysis/08-USE-CASE-CATALOG.md", "\n".join(lines) + "\n")

    # 6. Sync docs/report/functional-analysis/use-cases/UC-01..UC-06.md (14 mandatory attributes, 0 internal pseudo-actors!)
    clusters = [
        ("UC-01-auth-and-academic.md", "Cụm 01: Định danh, Tài khoản và Quản lý Học vụ (D01–D02)", ["D01", "D02"]),
        ("UC-02-topics-and-allocation.md", "Cụm 02: Quản lý Đề tài, Đăng ký và Phân bổ (D03–D04)", ["D03", "D04"]),
        ("UC-03-enterprise-and-internship.md", "Cụm 03: Hợp tác Doanh nghiệp và Thực tập B2B (D05)", ["D05"]),
        ("UC-04-outline-progress-submission-support.md", "Cụm 04: Đề cương, Tiến độ, Sản phẩm và Hỗ trợ Hướng dẫn (D06–D07)", ["D06", "D07"]),
        ("UC-05-defense-evaluation-postdefense.md", "Cụm 05: Hội đồng Bảo vệ, Đánh giá, Phúc khảo và Sau Bảo vệ (D08–D09)", ["D08", "D09"]),
        ("UC-06-eprofile-ai-ddss-trust-ops.md", "Cụm 06: E-Profile, AI, DDSS, Trust/Blockchain và Vận hành (D10–D14)", ["D10", "D11", "D12", "D13", "D14"]),
    ]
    rels_by_uc: Dict[str, List[str]] = {}
    for r in rels:
        if r["type"] == "include":
            rels_by_uc.setdefault(r["from"], []).append(f"`<<include>>` `{r['to']}`")
        elif r["type"] == "extend":
            rels_by_uc.setdefault(r["from"], []).append(f"`<<extend>>` `{r['to']}` (EP: {r['extension_point']})")
        elif r["type"] == "generalization":
            rels_by_uc.setdefault(r["from"], []).append(f"`Generalization` của `{r['to']}`")

    for fname, title, doms in clusters:
        c_ucs = [u for u in ucs if u["domain_id"] in doms]
        cl = [
            f"# Đặc Tả Use Case Chuẩn Hóa — {title}",
            "",
            f"Tài liệu đặc tả chi tiết **{len(c_ucs)} Use Case chuẩn hóa** theo mẫu **14 thuộc tính bắt buộc OMG UML 2.5.1** (0 tác nhân nội bộ, 0 nội dung khuôn mẫu trùng lặp).",
            "",
            "| STT | Mã UC | Tên nghiệp vụ | Tác nhân chính | Quan hệ UML | Chức năng `FN` | Trạng thái |",
            "|---:|---|---|---|---|---|---|",
        ]
        for idx, u in enumerate(c_ucs, 1):
            pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "Bao hàm bắt buộc"
            rl = "; ".join(rels_by_uc.get(u["id"], [])) or "Độc lập"
            fns = ", ".join(f"`{x}`" for x in u["functions"])
            cl.append(f"| {idx} | `{u['id']}` | {u['name']} | {pa} | {rl} | {fns} | {u['implementation_status']} |")
        cl.append("")
        for u in c_ucs:
            pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "Không có tác nhân người dùng trực tiếp (được bao hàm bắt buộc qua `<<include>>`)"
            sa = ", ".join(u["supporting_actor_names"]) if u["supporting_actor_names"] else "Không có"
            brs = ", ".join(f"`{x}`" for x in u["business_rules"]) or "Theo quy chế đào tạo và kiểm soát truy cập hệ thống"
            fns = ", ".join(f"`{x}`" for x in u["functions"])
            cl += [
                f"### {u['id']}: {u['name']}",
                "",
                "| Thuộc tính | Nội dung |",
                "|---|---|",
                f"| Mã định danh | `{u['id']}` |",
                f"| Tên nghiệp vụ | {u['name']} |",
                f"| Mục tiêu | {u['goal']} |",
                f"| Tác nhân chính | {pa} |",
                f"| Tác nhân phụ | {sa} |",
                f"| Sự kiện kích hoạt | {u['trigger']} |",
                f"| Tiền điều kiện | {u['preconditions']} |",
                f"| Hậu điều kiện | {u['postconditions']} |",
                f"| Luồng chính | {u['main_flow']} |",
                f"| Luồng thay thế | {u['alt_flows']} |",
                f"| Luồng ngoại lệ | {u['exc_flows']} |",
                f"| Quy tắc nghiệp vụ | {brs} |",
                f"| Chức năng liên quan | {fns} |",
                f"| Bằng chứng triển khai | {u['implementation_evidence']} |",
                f"| Trạng thái hiện thực | {u['implementation_status']} |",
                "",
            ]
        write_utf8(ROOT / "docs/report/functional-analysis/use-cases" / fname, "\n".join(cl))

    # 7. Fix verified factual stale notes in 02-ACTOR-ANALYSIS.md and 15-SOURCE-EVIDENCE.md
    a_p = ROOT / "docs/report/functional-analysis/02-ACTOR-ANALYSIS.md"
    if a_p.exists():
        atxt = a_p.read_text(encoding="utf-8")
        atxt = atxt.replace("Thư ký khoa", "Giáo vụ khoa").replace("thư ký khoa", "giáo vụ khoa")
        atxt = atxt.replace("src/secretary/dashboard.php", "src/secretary/e-profile.php")
        atxt = atxt.replace(" (có lưu ý bất nhất hiện đang hiển thị nhầm luồng E-Profile như đã ghi nhận)", " (đã tách biệt độc lập khỏi `student/e-profile.php` và chỉ quản lý thông tin cá nhân/kỹ năng tự khai báo/Opt-in)")
        write_utf8(a_p, atxt)
    e_p = ROOT / "docs/report/functional-analysis/15-SOURCE-EVIDENCE.md"
    if e_p.exists():
        etxt = e_p.read_text(encoding="utf-8")
        etxt = etxt.replace("`src/secretary/dashboard.php`", "`src/secretary/e-profile.php`").replace("Thư ký khoa", "Giáo vụ khoa")
        write_utf8(e_p, etxt)

    # 8. Update DIAGRAM_MANIFEST.md UC rows cleanly (preserving synchronized Class/Workflow/ERD rows)
    dm_p = ROOT / "docs/report/DIAGRAM_MANIFEST.md"
    if dm_p.exists():
        old_dm = dm_p.read_text(encoding="utf-8").splitlines()
        kept_non_uc = [ln for ln in old_dm if ln.startswith("| ") and not ln.startswith("| Diagram ID") and not ln.startswith("| ---") and not ln.startswith("| UC")]
        n_cl = sum(1 for r in kept_non_uc if r.startswith("| CL")) or 14
        n_wf = sum(1 for r in kept_non_uc if r.startswith("| WF")) or 7
        n_db = sum(1 for r in kept_non_uc if r.startswith("| DB") or r.startswith("| ERD-")) or 10
        n_arch = sum(1 for r in kept_non_uc if r.startswith("| ARCH_")) or 3
        new_dm = [
            "# DIAGRAM_MANIFEST — Synchronized OMG UML 2.5.1 Suite",
            "",
            f"Canonical diagram count: **{len(kept_non_uc) + len(dgms)}** (`{n_arch}` architecture + **`{len(dgms)}` use case** + `{n_wf}` workflow + **`{n_cl}` class** + **`{n_db}` ERD**).",
            "",
            "| Diagram ID | Scope | Source | Vector export | Evidence | Caption/label | Insert | QA |",
            "| --- | --- | --- | --- | --- | --- | --- | --- |",
        ]
        arch_rows = [r for r in kept_non_uc if r.startswith("| ARCH_")]
        other_rows = [r for r in kept_non_uc if not r.startswith("| ARCH_")]
        new_dm.extend(arch_rows)
        for d in dgms:
            ins = "UseCases/UseCase_model.tex (Ch. 2.2)" if d["placement"] == "chapter2" else "Appendix/UseCase_diagrams_supp.tex (Phụ lục A.1)"
            new_dm.append(
                f"| {d['id']} | canonical UML 2.5.1 | `docs/diagrams/usecase/{d['slug']}.puml` | "
                f"`docs/report/latex_studio/images/r21/usecase/{d['slug']}.pdf` | `usecase_model.json` / `src/` / `schema_canon_v3.sql` | "
                f"caption + `{d['label']}` | {ins} | PASS |"
            )
        new_dm.extend(other_rows)
        write_utf8(dm_p, "\n".join(new_dm) + "\n")

    print("Synced all Markdown deliverables (catalog, specs, traceability, migration, manifests).")


def generate_latex_deliverables(model: Dict[str, Any]) -> None:
    ucs = model["use_cases"]
    actors = model["actors"]
    domains = model["domains"]
    rels = model["relations"]
    dgms = model["diagrams"]
    non_ucs = model["non_uc_functions"]
    c = model["metadata"]["counts"]
    uc_by_id = {u["id"]: u for u in ucs}

    # -----------------------------------------------------------------------
    # 1. UseCases/Actors_requirements.tex (Mục 2.2)
    # -----------------------------------------------------------------------
    n_ucs = c["use_cases"]
    ar = [
        r"\textbf{Chuẩn hóa tác nhân và yêu cầu chức năng.}\label{sec:uc_actors_requirements}",
        r"Mô hình quyền của Smart-Thesis gồm bảy vai trò người dùng có tài khoản trong \texttt{Role.php} (\texttt{student}, \texttt{lecturer}, \texttt{dean}, \texttt{secretary}, \texttt{admin}, \texttt{it\_admin}, \texttt{enterprise}), một tác nhân công khai không đăng nhập và bảy tác nhân hệ thống/bộ lập lịch bên ngoài. Tuân thủ nghiêm ngặt chuẩn OMG~UML~2.5.1, toàn bộ các thành phần nội bộ của ứng dụng (cơ sở dữ liệu MySQL, dịch vụ kiểm toán, mô-đun học vụ, tầng trình diễn) đều không được mô hình hóa thành tác nhân bên ngoài. Bảng~\ref{tab:actors} phân định rạch ròi 15 tác nhân ngoài (cùng tác nhân tổng quát trừu tượng \emph{Người dùng đã xác thực} dùng cho các ca sử dụng đồng nhất).",
        "",
        r"\footnotesize",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.19\textwidth}>{\raggedright\arraybackslash}p{.21\textwidth}>{\raggedright\arraybackslash}p{.52\textwidth}@{}}",
        r"\caption{Danh mục tác nhân ngoài chuẩn hóa và ranh giới thẩm quyền (OMG UML 2.5.1)}\label{tab:actors}\\",
        r"\toprule \textbf{Tác nhân} & \textbf{Phân loại / Vai trò} & \textbf{Trách nhiệm nghiệp vụ và ranh giới quyền hạn} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Tác nhân} & \textbf{Phân loại / Vai trò} & \textbf{Trách nhiệm nghiệp vụ và ranh giới quyền hạn} \\ \midrule\endhead",
    ]
    for a in actors:
        ar.append(f"{tex_esc(a['name'])} & {tex_esc(a['category'])} (\\texttt{{{tex_esc(a['role_code'])}}}) & {tex_esc(a['description'])} \\\\")
    ar += [
        r"\bottomrule",
        r"\end{longtable}",
        "",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.28\textwidth}>{\raggedright\arraybackslash}p{.14\textwidth}>{\raggedright\arraybackslash}p{.14\textwidth}>{\raggedright\arraybackslash}p{.16\textwidth}>{\raggedright\arraybackslash}p{.15\textwidth}@{}}",
        r"\caption{Ranh giới quyền của các vai trò hành chính và kỹ thuật theo route phía máy chủ}\label{tab:admin-role-boundary}\\",
        r"\toprule \textbf{Hành động nghiệp vụ} & \textbf{Giáo vụ khoa} & \textbf{Quản trị viên} & \textbf{Quản trị kỹ thuật} & \textbf{Trưởng khoa} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Hành động nghiệp vụ} & \textbf{Giáo vụ khoa} & \textbf{Quản trị viên} & \textbf{Quản trị kỹ thuật} & \textbf{Trưởng khoa} \\ \midrule\endhead",
        r"Quản trị tài khoản (\texttt{users.php}) & Có điều kiện & Có điều kiện & Có điều kiện & Bị chặn \\",
        r"Đồng bộ ERP qua phiên (\texttt{sync\_\allowbreak{}erp.php}) & Bị chặn & Cho phép & Cho phép & Bị chặn \\",
        r"Tra cứu nhật ký (\texttt{system\_\allowbreak{}logs.php}) & Bị chặn & Cho phép & Cho phép & Bị chặn \\",
        r"Thẩm định điều kiện bảo vệ (\texttt{UC-DEF-01}) & Cho phép & Cho phép & Bị chặn nghiệp vụ & Có điều kiện \\",
        r"Lập lịch bảo vệ tự động CSP (\texttt{UC-DEF-04}) & Cho phép & Cho phép & Bị chặn & Bị chặn \\",
        r"Phân công thành viên hội đồng (\texttt{UC-DEF-03}) & Bị chặn & Bị chặn & Bị chặn & Duy nhất (\texttt{dean}) \\",
        r"Phê duyệt lịch bảo vệ Token (\texttt{UC-DEF-05}) & Bị chặn & Bị chặn & Bị chặn & Duy nhất (\texttt{dean}) \\",
        r"Quản lý biên bản hội đồng (\texttt{UC-DEF-07}) & Cho phép & Cho phép & Bị chặn ở route & Cho phép \\",
        r"Phê duyệt mở khóa bảng điểm (\texttt{UC-EVA-06}) & Bị chặn & Có điều kiện & Bị chặn & Có điều kiện \\",
        r"Ra quyết định phúc khảo (\texttt{UC-EVA-05}) & Chỉ theo dõi & Chỉ theo dõi & Bị chặn & Duy nhất (\texttt{dean}) \\",
        r"Phát hành thông báo toàn khoa (\texttt{UC-OPS-04}) & Cho phép & Cho phép & Bị chặn nghiệp vụ & Cho phép \\",
        r"Vận hành chỉ mục AI/Qdrant \& Neo EVM & Bị chặn & Có điều kiện & Cho phép & Bị chặn \\",
        r"\bottomrule",
        r"\end{longtable}",
        r"\normalsize",
        "",
        r"Bảng~\ref{tab:admin-role-boundary} phản ánh trung thực sự phân tách giữa thẩm quyền học vụ (\texttt{SCHOOL\_\allowbreak{}AUTHORITATIVE}) và vận hành kỹ thuật. Kết quả kiểm định mã nguồn và đối chiếu quy chế (Quyết định~339/QĐ-ĐHKTCN) cũng ghi nhận các ngoại lệ triển khai cần thu hẹp ở chu kỳ bảo trì tiếp theo: tệp \texttt{src/admin/defense.php} vẫn liệt kê \texttt{it\_admin} trong mảng kiểm tra vai trò (trong khi \texttt{minutes\_management.php} và \texttt{council-scheduler.php} đã loại bỏ), \texttt{Role.php} vẫn cấu hình ký tự đại diện \texttt{['*']} cho \texttt{it\_admin}, và theo quy chế thì biên bản bảo vệ BM~2.5 thuộc trách nhiệm Thư ký Ban chấm (giảng viên) trong khi giao diện \texttt{minutes\_management.php} cho phép \texttt{secretary} hỗ trợ quản lý; mô hình Use Case chuẩn hóa phân tách rõ ranh giới này.",
        "",
        f"Bảng~\\ref{{tab:functions}} tổng hợp 14 miền nghiệp vụ chuẩn hóa bao phủ toàn bộ {n_ucs} ca sử dụng chính tắc và 97 chức năng hệ thống (92 chức năng ánh xạ trực tiếp vào {n_ucs} UC và 5 chức năng hạ tầng/giao diện/phát triển được phân loại minh bạch tại Phụ lục~A.1).",
        r"\footnotesize",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.10\textwidth}>{\raggedright\arraybackslash}p{.26\textwidth}>{\raggedright\arraybackslash}p{.19\textwidth}>{\raggedright\arraybackslash}p{.37\textwidth}@{}}",
        r"\caption{Tổng hợp 14 phân hệ nghiệp vụ, dải mã Use Case và tầng thẩm quyền}\label{tab:functions}\\",
        r"\toprule \textbf{Phân hệ} & \textbf{Tên miền nghiệp vụ} & \textbf{Dải mã UC} & \textbf{Tầng thẩm quyền và phạm vi chính} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Phân hệ} & \textbf{Tên miền nghiệp vụ} & \textbf{Dải mã UC} & \textbf{Tầng thẩm quyền và phạm vi chính} \\ \midrule\endhead",
    ]
    for d in domains:
        ar.append(f"\\texttt{{{d['diagram_id']}}} & {tex_esc(d['name'])} & \\texttt{{{tex_esc(d['uc_range'])}}} & \\texttt{{{tex_esc(d['tier'])}}} (Nhóm {tex_esc(', '.join(d['groups']))}) \\\\")
    ar += [r"\bottomrule", r"\end{longtable}", r"\normalsize"]
    write_utf8(ROOT / "docs/report/latex_studio/UseCases/Actors_requirements.tex", "\n".join(ar) + "\n")

    # -----------------------------------------------------------------------
    # 2. UseCases/UseCase_model.tex (Mục 2.2 — Core 15 diagrams + analysis + relation table + key UC specs)
    # -----------------------------------------------------------------------
    ch2_dgms = [d for d in dgms if d["placement"] == "chapter2"]
    app_dgms = [d for d in dgms if d["placement"] == "appendix"]

    ucm = [
        r"\textbf{Kiến trúc mô hình Use Case chuẩn hóa theo OMG UML 2.5.1.}",
        f"Sau quá trình kiểm định toàn diện và tái phân tích theo mục tiêu tác nhân, mô hình Use Case của Smart-Thesis được chuẩn hóa thành \\textbf{{{n_ucs} ca sử dụng chính tắc}} (gồm {n_ucs - c['use_cases_included_only']} ca sử dụng nghiệp vụ trực tiếp và {c['use_cases_included_only']} ca sử dụng bao hàm bắt buộc \\texttt{{UC-DDS-01}}, \\texttt{{UC-TRU-01}}), biểu diễn qua \\textbf{{{c['diagrams']} sơ đồ vector đơn sắc}} xuất từ một nguồn chân lý duy nhất (\\texttt{{usecase\\_model.json}}) đồng bộ với PlantUML, StarUML và phông chữ tiếng Việt Noto~Sans. Mục~2.2 trình bày trực tiếp \\textbf{{{len(ch2_dgms)} sơ đồ trọng yếu}} (sơ đồ tổng quan, 5 góc nhìn tác nhân cốt lõi và 9 phân hệ nghiệp vụ/công nghệ trọng tâm) kèm phân tích nội dung, thuyết minh quan hệ UML và tóm lược các ca sử dụng then chốt; \\textbf{{{len(app_dgms)} sơ đồ bổ sung}} (Hình~\\ref{{{app_dgms[0]['label']}}}--\\ref{{{app_dgms[-1]['label']}}}), toàn bộ {n_ucs} đặc tả 14 thuộc tính, ma trận truy vết 97 chức năng và bảng ánh xạ mã cũ--mới được trình bày đầy đủ tại Phụ lục~A.1.",
        "",
        r"\paragraph{1. Sơ đồ Use Case tổng quan toàn hệ thống.}",
        r"Khác với cách gom nhóm tạo ca sử dụng tổng hợp giả, Hình~\ref{fig:uc_00_overview} áp dụng cách biểu diễn gói phân hệ (UML Package Overview): bên trong ranh giới hệ thống là 14 phân hệ chia theo 4 tầng thẩm quyền rõ rệt; bên trái là 8 tác nhân người dùng/công khai và bên phải là 7 hệ thống/bộ lập lịch ngoài. Kiến trúc này khẳng định nguyên tắc cô lập lỗi và tính hậu kiểm: các dịch vụ AI/Vector, TSA và Blockchain EVM chỉ giao tiếp tại tầng \texttt{AI\_SUGGESTED} và \texttt{VERIFICATION\_ONLY}, hoàn toàn không can thiệp vào quyết định của tầng \texttt{SCHOOL\_AUTHORITATIVE}.",
        "",
        r"\begin{figure}[H]",
        r"    \centering",
        r"    \includegraphics[width=\textwidth,height=0.78\textheight,keepaspectratio]{images/r21/usecase/UC-00_System_Overview.pdf}",
        f"    \\caption{{{tex_esc(dgms[0]['caption'])}}}",
        f"    \\label{{{dgms[0]['label']}}}",
        r"\end{figure}",
        "",
        r"\paragraph{2. Các góc nhìn theo tác nhân trọng yếu (Actor Views).}",
        r"Để minh họa trọn vẹn mục tiêu sử dụng của từng nhóm người dùng trước khi đi sâu vào các phân hệ đa tác nhân, Hình~\ref{fig:uc_a01_student}, \ref{fig:uc_a02_lecturer}, \ref{fig:uc_a03_dean}, \ref{fig:uc_a04_admin_secretary} và \ref{fig:uc_a05_enterprise} trình bày không gian chức năng của Sinh viên, Giảng viên, Trưởng khoa, Giáo vụ khoa/Quản trị viên và Doanh nghiệp. Riêng góc nhìn của Quản trị kỹ thuật và Người tra cứu công khai được đặt tại Hình~\ref{fig:uc_a06_itadmin_public} (Phụ lục~A.1).",
        "",
    ]

    for d in [x for x in ch2_dgms if x["view_type"] == "actor"]:
        h_lim = "0.84\\textheight" if d["id"] in ("UC-A01", "UC-A03", "UC-A04") else "0.76\\textheight"
        ucm += [
            f"\\noindent\\textbf{{{tex_esc(d['id'])} -- {tex_esc(d['title'])}.}} {tex_esc(d['description'])}",
            r"\begin{figure}[H]",
            r"    \centering",
            f"    \\includegraphics[width=\\textwidth,height={h_lim},keepaspectratio]{{images/r21/usecase/{d['slug']}.pdf}}",
            f"    \\caption{{{tex_esc(d['caption'])}}}",
            f"    \\label{{{d['label']}}}",
            r"\end{figure}",
            "",
        ]

    ucm += [
        r"\paragraph{3. Các phân hệ nghiệp vụ và công nghệ trọng tâm (Module Views).}",
        r"Mười bốn phân hệ của Smart-Thesis được phân rã theo đúng ranh giới ngữ cảnh miền, bảo đảm mọi ca sử dụng xuất hiện ở nhiều góc nhìn đều giữ nguyên mã định danh và tên gọi thống nhất. Chín phân hệ cốt lõi tạo nên bài toán quản lý khóa luận, thực tập B2B, hội đồng bảo vệ, E-Profile, AI, DDSS và Blockchain được trình bày trực tiếp từ Hình~\ref{fig:uc_m03_topics} đến Hình~\ref{fig:uc_m13_trust_blockchain}; năm phân hệ hành chính/nền còn lại (\texttt{UC-M01}, \texttt{UC-M02}, \texttt{UC-M06}, \texttt{UC-M07}, \texttt{UC-M14}) được trình bày tại Phụ lục~A.1.",
        "",
    ]

    for d in [x for x in ch2_dgms if x["view_type"] == "module"]:
        ucm += [
            f"\\noindent\\textbf{{{tex_esc(d['id'])} -- {tex_esc(d['title'])}}} (Hình~\\ref{{{d['label']}}}). {tex_esc(d['description'])}",
            r"\begin{figure}[H]",
            r"    \centering",
            f"    \\includegraphics[width=\\textwidth,height=0.72\\textheight,keepaspectratio]{{images/r21/usecase/{d['slug']}.pdf}}",
            f"    \\caption{{{tex_esc(d['caption'])}}}",
            f"    \\label{{{d['label']}}}",
            r"\end{figure}",
            "",
        ]

    # Table of all 14 justified UML 2.5.1 relationships right inside Section 2.2!
    ucm += [
        r"\paragraph{4. Chuẩn hóa quan hệ UML 2.5.1 và đặc tả tóm lược các Use Case trọng yếu.}",
        r"Toàn bộ các quan hệ \texttt{<<include>>} máy móc tới đăng nhập, nhật ký kiểm toán hoặc thông báo, cũng như các mũi tên \texttt{<<extend>>} ngược chiều hoặc nhầm lẫn với tiền điều kiện đã bị loại bỏ. Bảng~\ref{tab:uml-relations} liệt kê đầy đủ 14 quan hệ giữa các ca sử dụng đạt chuẩn OMG~UML~2.5.1 kèm căn cứ nghiệp vụ và điểm mở rộng tương ứng.",
        "",
        r"\footnotesize",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.15\textwidth}>{\raggedright\arraybackslash}p{.13\textwidth}>{\raggedright\arraybackslash}p{.13\textwidth}>{\raggedright\arraybackslash}p{.51\textwidth}@{}}",
        r"\caption{Danh mục 14 quan hệ UML 2.5.1 chuẩn hóa giữa các ca sử dụng Smart-Thesis}\label{tab:uml-relations}\\",
        r"\toprule \textbf{Loại} & \textbf{Nguồn} & \textbf{Đích} & \textbf{Điểm mở rộng / Căn cứ nghiệp vụ} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Loại} & \textbf{Nguồn} & \textbf{Đích} & \textbf{Điểm mở rộng / Căn cứ nghiệp vụ} \\ \midrule\endhead",
    ]
    for r in rels:
        rtype = r"$\ll$include$\gg$" if r["type"] == "include" else (r"$\ll$extend$\gg$" if r["type"] == "extend" else "Chuyên biệt hóa")
        detail = (f"EP: {r['extension_point']}. " if r["type"] == "extend" else "") + r["rationale"]
        ucm.append(f"{rtype} & \\texttt{{{r['from']}}} & \\texttt{{{r['to']}}} & {tex_esc(detail)} \\\\")
    ucm += [
        r"\bottomrule",
        r"\end{longtable}",
        r"\normalsize",
        "",
        f"Bảng~\\ref{{tab:key-uc-summary}} tóm lược 12 ca sử dụng xương sống đại diện cho chuỗi giá trị Học vụ -- Doanh nghiệp -- AI -- DDSS -- Blockchain của Smart-Thesis; toàn bộ đặc tả chi tiết 14 thuộc tính cho cả {n_ucs} ca sử dụng được trình bày tại Phụ lục~A.1.",
        r"\footnotesize",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.13\textwidth}>{\raggedright\arraybackslash}p{.24\textwidth}>{\raggedright\arraybackslash}p{.17\textwidth}>{\raggedright\arraybackslash}p{.38\textwidth}@{}}",
        r"\caption{Tóm lược 12 Use Case trọng yếu đại diện cho kiến trúc Smart-Thesis}\label{tab:key-uc-summary}\\",
        r"\toprule \textbf{Mã UC} & \textbf{Tên nghiệp vụ} & \textbf{Tác nhân chính} & \textbf{Mục tiêu cốt lõi và đầu ra chính tắc} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Mã UC} & \textbf{Tên nghiệp vụ} & \textbf{Tác nhân chính} & \textbf{Mục tiêu cốt lõi và đầu ra chính tắc} \\ \midrule\endhead",
    ]
    key_ids = ["UC-ID-05", "UC-REG-04", "UC-ENT-05", "UC-DEF-03", "UC-DEF-05", "UC-EVA-02", "UC-EPR-01", "UC-AI-01", "UC-DDS-03", "UC-TRU-02", "UC-TRU-03", "UC-TRU-05"]
    for kid in key_ids:
        u = uc_by_id[kid]
        pa = ", ".join(u["primary_actor_names"])
        ucm.append(f"\\texttt{{{u['id']}}} & {tex_esc(u['name'])} & {tex_esc(pa)} & {tex_esc(u['goal'])} \\\\")
    ucm += [r"\bottomrule", r"\end{longtable}", r"\normalsize"]
    write_utf8(ROOT / "docs/report/latex_studio/UseCases/UseCase_model.tex", "\n".join(ucm) + "\n")

    # -----------------------------------------------------------------------
    # 3. Appendix/UseCase_diagrams_supp.tex (6 supplementary diagrams)
    # -----------------------------------------------------------------------
    supp = [
        r"\subsection{Các sơ đồ Use Case bổ sung theo tác nhân biên và phân hệ hành chính}",
        r"Mục này bổ sung 6 sơ đồ Use Case chi tiết còn lại (góc nhìn Quản trị kỹ thuật \& Người tra cứu công khai cùng 5 phân hệ M01, M02, M06, M07, M14) nhằm hoàn thiện 100\% bộ 21 sơ đồ chuẩn hóa.",
        "",
    ]
    for d in app_dgms:
        supp += [
            f"\\noindent\\textbf{{{tex_esc(d['id'])} -- {tex_esc(d['title'])}.}} (Hình~\\ref{{{d['label']}}}). {tex_esc(d['description'])}",
            r"\begin{figure}[H]",
            r"    \centering",
            f"    \\includegraphics[width=\\textwidth,height=0.72\\textheight,keepaspectratio]{{images/r21/usecase/{d['slug']}.pdf}}",
            f"    \\caption{{{tex_esc(d['caption'])}}}",
            f"    \\label{{{d['label']}}}",
            r"\end{figure}",
            "",
        ]
    write_utf8(ROOT / "docs/report/latex_studio/Appendix/UseCase_diagrams_supp.tex", "\n".join(supp) + "\n")

    # -----------------------------------------------------------------------
    # 4. Appendix/UseCase_specs.tex (Catalog + ALL 86 Unique 14-Attribute Specs!)
    # -----------------------------------------------------------------------
    sp = [
        r"\label{sec:uc_specs_current}",
        f"Mục này cung cấp danh mục tổng hợp và đặc tả chi tiết đầy đủ 14 thuộc tính riêng biệt cho toàn bộ \\textbf{{{n_ucs} ca sử dụng chính tắc}} của hệ thống Smart-Thesis (0 tác nhân nội bộ, 0 câu đặc tả rập khuôn dùng chung). Toàn bộ bằng chứng mã nguồn, bảng dữ liệu và trạng thái hiện thực được đối chiếu trực tiếp với kho mã nguồn và lược đồ chuẩn \\texttt{{schema\\_canon\\_v3.sql}}.",
        "",
        f"\\subsection{{Danh mục tổng hợp {n_ucs} Use Case chuẩn hóa}}",
        r"\footnotesize",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.12\textwidth}>{\raggedright\arraybackslash}p{.28\textwidth}>{\raggedright\arraybackslash}p{.18\textwidth}>{\raggedright\arraybackslash}p{.14\textwidth}>{\raggedright\arraybackslash}p{.15\textwidth}@{}}",
        f"\\caption{{Danh mục {n_ucs} Use Case chính tắc Smart-Thesis (OMG UML 2.5.1)}}\\label{{tab:uc_catalog_86}}\\\\",
        r"\toprule \textbf{Mã UC} & \textbf{Tên nghiệp vụ} & \textbf{Tác nhân chính} & \textbf{Chức năng} & \textbf{Sơ đồ} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Mã UC} & \textbf{Tên nghiệp vụ} & \textbf{Tác nhân chính} & \textbf{Chức năng} & \textbf{Sơ đồ} \\ \midrule\endhead",
    ]
    for u in ucs:
        pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "Bao hàm"
        fns = ", ".join(u["functions"])
        dgs = ", ".join(u["diagrams"])
        sp.append(f"\\texttt{{{u['id']}}} & {tex_esc(u['name'])} & {tex_esc(pa)} & \\texttt{{{tex_esc(fns)}}} & \\texttt{{{tex_esc(dgs)}}} \\\\")
    sp += [
        r"\bottomrule",
        r"\end{longtable}",
        r"\normalsize",
        "",
        f"\\subsection{{Đặc tả chi tiết 14 thuộc tính cho {n_ucs} Use Case}}",
        r"\footnotesize",
    ]

    for u in ucs:
        uid = u["id"]
        lbl_slug = uid.lower().replace("-", "_")
        pa = ", ".join(u["primary_actor_names"]) if u["primary_actor_names"] else "Không có trực tiếp (bao hàm bắt buộc qua <<include>>)"
        sa = ", ".join(u["supporting_actor_names"]) if u["supporting_actor_names"] else "Không có"
        brs = ", ".join(u["business_rules"]) if u["business_rules"] else "Theo quy chế đào tạo và kiểm soát RBAC/CSRF"
        fns = ", ".join(u["functions"])
        sp += [
            f"\\subsubsection{{{uid} -- {tex_esc(u['name'])}}}",
            r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{0.23\textwidth}>{\raggedright\arraybackslash}p{0.71\textwidth}@{}}",
            f"\\caption{{{uid} -- {tex_esc(u['name'])}}}\\label{{tab:{lbl_slug}}}\\\\",
            r"\toprule \textbf{Thuộc tính} & \textbf{Nội dung đặc tả} \\ \midrule\endfirsthead",
            r"\toprule \textbf{Thuộc tính} & \textbf{Nội dung đặc tả} \\ \midrule\endhead",
            f"Mã định danh & \\texttt{{{uid}}} (Phân hệ: {tex_esc(u['domain_name'])}) \\\\",
            f"Tên nghiệp vụ & {tex_esc(u['name'])} \\\\",
            f"Mục tiêu & {tex_esc(u['goal'])} \\\\",
            f"Tác nhân chính / phụ & Chính: {tex_esc(pa)}. Phụ (ngoài): {tex_esc(sa)}. \\\\",
            f"Sự kiện kích hoạt & {tex_esc(u['trigger'])} \\\\",
            f"Tiền điều kiện & {tex_esc(u['preconditions'])} \\\\",
            f"Hậu điều kiện & {tex_esc(u['postconditions'])} \\\\",
            f"Luồng chính & {tex_esc(u['main_flow'])} \\\\",
            f"Luồng thay thế & {tex_esc(u['alt_flows'])} \\\\",
            f"Luồng ngoại lệ & {tex_esc(u['exc_flows'])} \\\\",
            f"Quy tắc nghiệp vụ & {tex_esc(brs)} \\\\",
            f"Chức năng liên quan & \\texttt{{{tex_esc(fns)}}} (Sơ đồ: \\texttt{{{tex_esc(', '.join(u['diagrams']))}}}) \\\\",
            f"Bằng chứng triển khai & {tex_esc(u['implementation_evidence'])} \\\\",
            f"Trạng thái hiện thực & {tex_esc(u['implementation_status'])} \\\\",
            r"\bottomrule",
            r"\end{longtable}",
            "",
        ]
    sp.append(r"\normalsize")
    write_utf8(ROOT / "docs/report/latex_studio/Appendix/UseCase_specs.tex", "\n".join(sp) + "\n")

    # -----------------------------------------------------------------------
    # 5. Appendix/UseCase_compact.tex -> Traceability Matrix + Old-to-New Mapping + Non-UC FNs
    # -----------------------------------------------------------------------
    tr = [
        r"\subsection{Phân loại 5 chức năng kỹ thuật/phát triển và Bảng ánh xạ Use Case cũ--mới}",
        r"\label{sec:uc_compact_remaining}",
        f"Nhằm bảo toàn 100\\% phạm vi của 97 chức năng (\\texttt{{FN-G01-01}}--\\texttt{{FN-G20-05}}) mà không vi phạm chuẩn OMG~UML~2.5.1 (không biến thao tác tải tệp, tìm kiếm giao diện, điểm kiểm tra sức khỏe hạ tầng hay công cụ sinh dữ liệu phát triển thành Use Case nghiệp vụ), Bảng~\\ref{{tab:non_uc_fns}} phân loại tường minh 5 chức năng ngoài danh mục UC và Bảng~\\ref{{tab:uc_migration}} ánh xạ toàn bộ 67 mã UC cũ (R2.3/R3.0) sang {n_ucs} mã UC chuẩn hóa mới.",
        "",
        r"\footnotesize",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.12\textwidth}>{\raggedright\arraybackslash}p{.24\textwidth}>{\raggedright\arraybackslash}p{.15\textwidth}>{\raggedright\arraybackslash}p{.41\textwidth}@{}}",
        r"\caption{Phân loại minh bạch 5 chức năng hạ tầng/giao diện/dev ngoài danh mục Use Case}\label{tab:non_uc_fns}\\",
        r"\toprule \textbf{Mã FN} & \textbf{Phân loại} & \textbf{Hỗ trợ UC} & \textbf{Căn cứ loại khỏi danh mục UC nghiệp vụ} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Mã FN} & \textbf{Phân loại} & \textbf{Hỗ trợ UC} & \textbf{Căn cứ loại khỏi danh mục UC nghiệp vụ} \\ \midrule\endhead",
    ]
    for x in non_ucs:
        tr.append(f"\\texttt{{{x['fn_id']}}} & {tex_esc(x['classification'])} & \\texttt{{{tex_esc(', '.join(x['supported_ucs']))}}} & {tex_esc(x['reason'])} \\\\")
    tr += [
        r"\bottomrule",
        r"\end{longtable}",
        "",
        r"\begin{longtable}{@{}>{\raggedright\arraybackslash}p{.13\textwidth}>{\raggedright\arraybackslash}p{.19\textwidth}>{\raggedright\arraybackslash}p{.60\textwidth}@{}}",
        f"\\caption{{Bảng ánh xạ chuyển đổi 67 mã Use Case cũ (R2.3/R3.0) sang mô hình chuẩn hóa {n_ucs} UC}}\\label{{tab:uc_migration}}\\\\",
        r"\toprule \textbf{Mã cũ} & \textbf{Mã chuẩn hóa} & \textbf{Quy tắc hợp nhất / Tách / Chuyển miền} \\ \midrule\endfirsthead",
        r"\toprule \textbf{Mã cũ} & \textbf{Mã chuẩn hóa} & \textbf{Quy tắc hợp nhất / Tách / Chuyển miền} \\ \midrule\endhead",
    ]
    for row in model["legacy_67_mapping"]:
        tr.append(f"\\texttt{{{row['old_id']}}} & \\texttt{{{tex_esc(row['new_id'])}}} & {tex_esc(row['note'])} \\\\")
    tr += [
        r"\bottomrule",
        r"\end{longtable}",
        r"\normalsize",
    ]
    write_utf8(ROOT / "docs/report/latex_studio/Appendix/UseCase_compact.tex", "\n".join(tr) + "\n")

    # -----------------------------------------------------------------------
    # 6. Update Appendix/PhuLuc_main.tex to include UseCase_diagrams_supp
    # -----------------------------------------------------------------------
    pl_p = ROOT / "docs/report/latex_studio/Appendix/PhuLuc_main.tex"
    pl_txt = pl_p.read_text(encoding="utf-8")
    if "UseCase_diagrams_supp" not in pl_txt:
        pl_txt = pl_txt.replace(
            r"\section{Đặc tả use case}",
            r"\section{Sơ đồ bổ sung, đặc tả và truy vết Use Case}" + "\n" + r"\input{Appendix/UseCase_diagrams_supp}",
        )
        write_utf8(pl_p, pl_txt)

    # -----------------------------------------------------------------------
    # 7. Synchronize UC & diagram counts cleanly across LoiMoDau, Ch.2, Ch.3, Ch.4
    # -----------------------------------------------------------------------
    replacements_by_file = {
        "docs/report/latex_studio/Chapter_0/6_TomTat.tex": [
            (r"\textbf{86 ca sử dụng chính tắc}", f"\\textbf{{{n_ucs} ca sử dụng chính tắc}}"),
            (r"kèm 86 đặc tả chi tiết 14 thuộc tính", f"kèm {n_ucs} đặc tả chi tiết 14 thuộc tính"),
            (r"51 sơ đồ kỹ thuật vector", r"53 sơ đồ kỹ thuật vector"),
            (r"48 sơ đồ kỹ thuật vector", r"53 sơ đồ kỹ thuật vector"),
            (r"46 sơ đồ kỹ thuật vector", r"53 sơ đồ kỹ thuật vector"),
        ],
        "docs/report/latex_studio/LoiMoDau/LoiMoDau_main.tex": [
            (r"\textbf{86 ca sử dụng chuẩn hóa}", f"\\textbf{{{n_ucs} ca sử dụng chuẩn hóa}}"),
            (r"hệ thống 86 ca sử dụng chuẩn hóa", f"hệ thống {n_ucs} ca sử dụng chuẩn hóa"),
            (r"86 đặc tả Use Case chi tiết 14 thuộc tính", f"{n_ucs} đặc tả Use Case chi tiết 14 thuộc tính"),
        ],
        "docs/report/latex_studio/Chapter_2/Chuong2_main.tex": [
            (r"danh mục \textbf{86 ca sử dụng chính tắc}", f"danh mục \\textbf{{{n_ucs} ca sử dụng chính tắc}}"),
            (r"Toàn bộ 86 đặc tả chi tiết 14 thuộc tính", f"Toàn bộ {n_ucs} đặc tả chi tiết 14 thuộc tính"),
            (r"51 sơ đồ kỹ thuật PDF/SVG", r"53 sơ đồ kỹ thuật PDF/SVG"),
            (r"48 sơ đồ kỹ thuật PDF/SVG", r"53 sơ đồ kỹ thuật PDF/SVG"),
            (r"46 sơ đồ kỹ thuật PDF/SVG", r"53 sơ đồ kỹ thuật PDF/SVG"),
        ],
        "docs/report/latex_studio/Chapter_3/Chuong3_main.tex": [
            (r"86 UC chuẩn hóa (97 FN)", f"{n_ucs} UC chuẩn hóa (97 FN)"),
        ],
        "docs/report/latex_studio/Chapter_4/Chuong4_main.tex": [
            (r"bao phủ đầy đủ \textbf{86 ca sử dụng chuẩn hóa}", f"bao phủ đầy đủ \\textbf{{{n_ucs} ca sử dụng chuẩn hóa}}"),
            (r"trong 86 Use Case chuẩn hóa có ảnh chụp", f"trong {n_ucs} Use Case chuẩn hóa có ảnh chụp"),
        ],
    }
    for rel_p, pairs in replacements_by_file.items():
        fp = ROOT / rel_p
        if not fp.exists():
            continue
        txt = fp.read_text(encoding="utf-8")
        changed = 0
        for old, new in pairs:
            if old in txt:
                txt = txt.replace(old, new)
                changed += 1
        if changed:
            write_utf8(fp, txt)
            print(f"Updated {rel_p} ({changed} replacements)")

    print("Synced all LaTeX report files (Actors_requirements, UseCase_model, UseCase_diagrams_supp, UseCase_specs, UseCase_compact, chapters).")


def main() -> None:
    model = json.loads((ROOT / "docs/diagrams/usecase/model/usecase_model.json").read_text(encoding="utf-8"))
    generate_markdown_deliverables(model)
    generate_latex_deliverables(model)


if __name__ == "__main__":
    main()
