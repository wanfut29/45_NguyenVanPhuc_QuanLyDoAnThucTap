#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis Automated ERD Verification Suite
Checks ONLY real deterministic invariants (zero phantom checks):
  1. Canonical DDL schema truth (`database/schema_canon_v3.sql`):
     57 base tables, 545 columns, 100 physical FOREIGN KEY constraints (98 entity-pair links).
  2. StarUML geometric & semantic validation (`tools/validate_erd_layout.py`):
     10/10 diagrams pass all 12 hard geometric metrics (= 0 errors), and SmartThesis_Final_ERD.mdj == ERD.mdj.
  3. Rendering & vector quality across all 10 ERDs (`ERD-00`, `ERD-01`, `ERD-02`, `DB01..DB07`):
     - SVG, PNG, PDF exist & non-empty in docs/diagrams/erd/{svg,png,pdf}/
     - LaTeX PDFs in docs/report/latex_studio/images/r21/erd/ exist and SHA-256 match docs/diagrams/erd/pdf/
     - No obsolete misnamed DB00_Physical_Overview.pdf remains in images/r21/erd/
     - Every PDF has WinAnsiEncoding=False, RasterImage=False, single-page /Count 1
     - Every SVG is Unicode NFC, embeds @font-face 'Noto Sans', and has zero footer watermarks
  4. Optional LaTeX & DIAGRAM_MANIFEST sync check (--check-latex)
"""

import argparse
import hashlib
import pathlib
import re
import sys
import unicodedata
from typing import List

ROOT = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))

from validate_erd_layout import parse_ddl_schema, validate_mdj  # noqa: E402

EXPECTED_ERDS = [
    ("ERD-00_Conceptual_Overview", "fig:erd00-conceptual", "Chapter_2/Chuong2_main.tex"),
    ("ERD-01_Global_Logical_Model", "fig:erd01-logical", "ReportR21/Diagram_catalog.tex"),
    ("ERD-02_Full_Physical_Model", "fig:erd02-physical", "ReportR21/Diagram_catalog.tex"),
    ("DB01_Identity_Academic", "fig:db01-identity-academic", "ReportR21/Diagram_catalog.tex"),
    ("DB02_Topics_Registration", "fig:db02-topics-registration", "ReportR21/Diagram_catalog.tex"),
    ("DB03_Submission", "fig:db03-submission", "ReportR21/Diagram_catalog.tex"),
    ("DB04_Defense_Evaluation", "fig:db04-defense-evaluation", "ReportR21/Diagram_catalog.tex"),
    ("DB05_Enterprise", "fig:db05-enterprise", "ReportR21/Diagram_catalog.tex"),
    ("DB06_Trust_Security", "fig:db06-trust-security", "ReportR21/Diagram_catalog.tex"),
    ("DB07_Operations_AI", "fig:db07-operations-ai", "ReportR21/Diagram_catalog.tex"),
]


def sha256_bytes(b: bytes) -> str:
    return hashlib.sha256(b).hexdigest()


def main() -> int:
    ap = argparse.ArgumentParser(description="Verify Smart-Thesis 10-diagram ERD suite & LaTeX sync.")
    ap.add_argument("--check-latex", action="store_true", help="Also verify LaTeX embeds, labels, refs, and DIAGRAM_MANIFEST.md.")
    args = ap.parse_args()

    errors: List[str] = []
    warnings: List[str] = []

    sql_path = ROOT / "database/schema_canon_v3.sql"
    mdj_path = ROOT / "docs/architecture/uml/current/SmartThesis_Final_ERD.mdj"
    mdj_alias = ROOT / "docs/architecture/uml/current/ERD.mdj"

    # 1. Canonical DDL verification
    if not sql_path.exists():
        errors.append(f"MISSING_SQL: {sql_path}")
    else:
        sql_txt = sql_path.read_text(encoding="utf-8")
        ddl_tables, ddl_rels = parse_ddl_schema(str(sql_path))
        total_cols = sum(len(cols) for cols in ddl_tables.values())
        raw_fk_count = len(re.findall(r"FOREIGN KEY\s*\(", sql_txt, re.IGNORECASE))
        if len(ddl_tables) != 57:
            errors.append(f"DDL_TABLE_COUNT: {len(ddl_tables)} != 57")
        if total_cols != 545:
            errors.append(f"DDL_COL_COUNT: {total_cols} != 545")
        if len(ddl_rels) != 98:
            errors.append(f"DDL_REL_PAIR_COUNT: {len(ddl_rels)} != 98")
        if raw_fk_count != 100:
            errors.append(f"DDL_RAW_FK_COUNT: {raw_fk_count} != 100")

    # 2. StarUML .mdj equivalence & geometric validation
    if not mdj_path.exists() or not mdj_alias.exists():
        errors.append("MISSING_MDJ: SmartThesis_Final_ERD.mdj or ERD.mdj missing")
    else:
        if sha256_bytes(mdj_path.read_bytes()) != sha256_bytes(mdj_alias.read_bytes()):
            errors.append("MDJ_DESYNC: SmartThesis_Final_ERD.mdj differs from ERD.mdj")
        val = validate_mdj(str(mdj_path), str(sql_path))
        if len(val["diagrams"]) != 10:
            errors.append(f"MDJ_DIAGRAM_COUNT: {len(val['diagrams'])} != 10")
        if not val["all_hard_metrics_zero"]:
            errors.append(f"MDJ_HARD_METRIC_FAIL: {val['totals']}")

    # 3. Rendered artifact verification (SVG, PNG, PDF, LaTeX PDF copies)
    svg_dir = ROOT / "docs/diagrams/erd/svg"
    png_dir = ROOT / "docs/diagrams/erd/png"
    pdf_dir = ROOT / "docs/diagrams/erd/pdf"
    latex_erd_dir = ROOT / "docs/report/latex_studio/images/r21/erd"

    expected_pdf_names = {f"{slug}.pdf" for slug, _, _ in EXPECTED_ERDS}
    actual_latex_pdfs = {p.name for p in latex_erd_dir.glob("*.pdf")} if latex_erd_dir.exists() else set()
    if "DB00_Physical_Overview.pdf" in actual_latex_pdfs:
        errors.append("STALE_FILE: obsolete DB00_Physical_Overview.pdf still exists in latex_studio/images/r21/erd/")
    extra_latex = sorted(actual_latex_pdfs - expected_pdf_names)
    if extra_latex:
        errors.append(f"UNEXPECTED_LATEX_ERD_PDFS: {extra_latex}")

    winansi_count = 0
    raster_count = 0
    multipage_count = 0
    watermark_count = 0

    for slug, _, _ in EXPECTED_ERDS:
        svg_p = svg_dir / f"{slug}.svg"
        png_p = png_dir / f"{slug}.png"
        pdf_p = pdf_dir / f"{slug}.pdf"
        lpdf_p = latex_erd_dir / f"{slug}.pdf"

        for p in (svg_p, png_p, pdf_p, lpdf_p):
            if not p.exists() or p.stat().st_size == 0:
                errors.append(f"MISSING_OR_EMPTY_ARTIFACT: {p}")

        if svg_p.exists():
            svg_txt = svg_p.read_text(encoding="utf-8")
            if svg_txt != unicodedata.normalize("NFC", svg_txt):
                errors.append(f"NFC_SVG: {svg_p.name}")
            if "@font-face" not in svg_txt or "Noto Sans" not in svg_txt:
                errors.append(f"SVG_MISSING_NOTO_SANS: {svg_p.name}")
            if "Noto Sans Vector" in svg_txt or "OMG UML" in svg_txt:
                watermark_count += 1
                errors.append(f"FOOTER_WATERMARK_PRESENT: {svg_p.name}")

        if pdf_p.exists():
            raw = pdf_p.read_bytes()
            if b"/WinAnsiEncoding" in raw:
                winansi_count += 1
                errors.append(f"PDF_WINANSI_ENCODING: {pdf_p.name}")
            if b"/Subtype /Image" in raw:
                raster_count += 1
                errors.append(f"PDF_RASTER_IMAGE: {pdf_p.name}")
            counts = re.findall(rb"/Count\s+(\d+)", raw)
            if counts != [b"1"]:
                multipage_count += 1
                errors.append(f"PDF_PAGE_COUNT_INVALID: {pdf_p.name} (/Count={counts})")
            if lpdf_p.exists() and sha256_bytes(raw) != sha256_bytes(lpdf_p.read_bytes()):
                errors.append(f"PDF_DESYNC_LATEX: {slug}.pdf")

    # 4. LaTeX & DIAGRAM_MANIFEST sync verification
    if args.check_latex:
        tex_root = ROOT / "docs/report/latex_studio"
        all_tex = ""
        for tp in sorted(tex_root.rglob("*.tex")):
            all_tex += "\n" + tp.read_text(encoding="utf-8")

        labels = re.findall(r"\\label\{([^}]+)\}", all_tex)
        refs = re.findall(r"\\ref\{([^}]+)\}", all_tex)
        ref_set = set(refs)

        if "DB00_Physical_Overview.pdf" in all_tex:
            errors.append("LATEX_STALE_REF: DB00_Physical_Overview.pdf still referenced in TeX")
        if "fig:db00-physical-overview" in all_tex:
            errors.append("LATEX_STALE_LABEL: fig:db00-physical-overview still present in TeX")
        if ": physical schema view" in all_tex:
            errors.append("LATEX_ENGLISH_STALE_CAPTION: ': physical schema view' still present in TeX")

        for slug, lbl, expected_rel_tex in EXPECTED_ERDS:
            if labels.count(lbl) != 1:
                errors.append(f"LATEX_LABEL_COUNT: {lbl} count={labels.count(lbl)}")
            if lbl not in ref_set:
                errors.append(f"LATEX_UNREFERENCED_FIGURE: {lbl} ({slug})")

            expected_tex_path = tex_root / expected_rel_tex
            if not expected_tex_path.exists():
                errors.append(f"MISSING_TEX_TARGET: {expected_tex_path}")
            else:
                target_txt = expected_tex_path.read_text(encoding="utf-8")
                img_ref = f"images/r21/erd/{slug}.pdf"
                if img_ref not in target_txt:
                    errors.append(f"LATEX_MISSING_EMBED_IN_TARGET: {img_ref} not in {expected_rel_tex}")
                if f"\\label{{{lbl}}}" not in target_txt:
                    errors.append(f"LATEX_MISSING_LABEL_IN_TARGET: {lbl} not in {expected_rel_tex}")

        dm_path = ROOT / "docs/report/DIAGRAM_MANIFEST.md"
        dm_txt = dm_path.read_text(encoding="utf-8")
        if "DB00_Physical_Overview.pdf" in dm_txt or "fig:db00-physical-overview" in dm_txt:
            errors.append("MANIFEST_STALE_DB00: DB00_Physical_Overview.pdf or fig:db00-physical-overview still in DIAGRAM_MANIFEST.md")
        if "Canonical diagram count: **55**" not in dm_txt:
            errors.append("MANIFEST_COUNT_MISMATCH: expected 'Canonical diagram count: **55**' in DIAGRAM_MANIFEST.md")
        for slug, lbl, expected_rel_tex in EXPECTED_ERDS:
            if slug not in dm_txt:
                errors.append(f"MANIFEST_MISSING_SLUG: {slug}")
            if lbl not in dm_txt:
                errors.append(f"MANIFEST_MISSING_LABEL: {lbl}")
            if expected_rel_tex not in dm_txt:
                errors.append(f"MANIFEST_WRONG_INSERT: {expected_rel_tex} for {slug}")

    print("=== SMART-THESIS ERD AUTOMATED QA REPORT ===")
    print("Scope: 10 vector Noto Sans ERDs (ERD-00/01/02 + DB01..DB07), 57 tables, 545 columns, 100 FKs (98 links)")
    print(f"PDF checks: WinAnsi={winansi_count}, Raster={raster_count}, MultiPage={multipage_count}, Watermarks={watermark_count}")
    print(f"Warnings: {len(warnings)} | Errors: {len(errors)}")
    for w in warnings:
        print(f"  WARN: {w}")
    for e in errors:
        print(f"  ERR : {e}")
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(main())
