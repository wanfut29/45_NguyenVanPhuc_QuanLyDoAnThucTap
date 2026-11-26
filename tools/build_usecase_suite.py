#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis Canonical Use Case Multi-Format Builder (OMG UML 2.5.1)
Single Source of Truth: docs/diagrams/usecase/model/usecase_model.json
Outputs:
  1. Editable PlantUML (.puml) with shared _style.puml (UTF-8 NFC)
  2. Editable StarUML (.mdj) reusing single UMLActor & UMLUseCase model elements
  3. Publication-grade Monochrome Vector SVG (Noto Sans) -> Chromium Vector PDF & 2x PNG
  4. Geometry metadata JSON for automated collision & print-area verification
"""

import argparse
import hashlib
import html
import json
import math
import os
import pathlib
import subprocess
import unicodedata
from typing import Any, Dict, List, Optional, Tuple

ROOT = pathlib.Path(__file__).resolve().parent.parent
CHROME_CANDIDATES = [
    "/home/wann/.cache/ms-playwright/chromium-1255/chrome-linux64/chrome",
    "/home/wann/.cache/ms-playwright/chromium_headless_shell-1255/chrome-headless-shell-linux64/chrome-headless-shell",
    "/home/wann/.cache/ms-playwright/chromium-1248/chrome-linux64/chrome",
]
CHROME_BIN = next((p for p in CHROME_CANDIDATES if os.path.exists(p)), CHROME_CANDIDATES[0])

FONT_REG = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf")
FONT_BOLD = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf")
FONT_ITA = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-Italic.ttf")
FONT_BOLD_ITA = pathlib.Path("/usr/share/fonts/truetype/liberation/LiberationSans-BoldItalic.ttf")


def nfc(s: str) -> str:
    return unicodedata.normalize("NFC", s)


def uid_hash(seed: str) -> str:
    return "STUC_" + hashlib.sha1(seed.encode("utf-8")).hexdigest()[:16].upper()


def est_text_w(text: str, font_size: float) -> float:
    """Conservative Noto Sans character width estimator (Vietnamese diacritics safe)."""
    w = 0.0
    for ch in text:
        if ch in " ilI1.,:;!'|()[]":
            w += 0.34
        elif ch in "mwMW@%":
            w += 0.88
        elif ch.isupper():
            w += 0.68
        else:
            w += 0.56
    return w * font_size


def wrap_lines(text: str, max_chars: int = 28) -> List[str]:
    if "\n" in text:
        return [ln.strip() for ln in text.splitlines() if ln.strip()]
    words = text.split()
    lines: List[str] = []
    cur = ""
    for w in words:
        if not cur:
            cur = w
        elif len(cur) + 1 + len(w) <= max_chars:
            cur += " " + w
        else:
            lines.append(cur)
            cur = w
    if cur:
        lines.append(cur)
    return lines or [text]


def svg_header(vw: int, vh: int) -> List[str]:
    return [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {vw} {vh}" width="{vw}" height="{vh}">',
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
        "        fill: #111827;",
        "      }",
        "    </style>",
        '    <marker id="open-arrow" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="9" markerHeight="9" orient="auto-start-reverse">',
        '      <path d="M 1 1 L 11 6 L 1 11" fill="none" stroke="#1F2937" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        "    </marker>",
        '    <marker id="gen-arrow" viewBox="0 0 14 14" refX="13" refY="7" markerWidth="11" markerHeight="11" orient="auto-start-reverse">',
        '      <polygon points="1,1 13,7 1,13" fill="#FFFFFF" stroke="#111827" stroke-width="1.4" stroke-linejoin="round"/>',
        "    </marker>",
        "  </defs>",
        f'  <rect x="0" y="0" width="{vw}" height="{vh}" fill="#FFFFFF"/>',
    ]


def draw_actor_svg(cx: float, cy: float, label: str, is_external: bool = False, is_abstract: bool = False) -> Tuple[str, Dict[str, float]]:
    lines = [ln.strip() for ln in label.splitlines() if ln.strip()]
    parts: List[str] = []
    if is_external:
        # Clean UML <<external system>> box icon OR stick figure with stereotype
        bw, bh = 114, 52
        bx, by = cx - bw / 2, cy - bh / 2
        parts.append(f'  <rect x="{bx:.1f}" y="{by:.1f}" width="{bw}" height="{bh}" rx="3" fill="#FFFFFF" stroke="#111827" stroke-width="1.4"/>')
        parts.append(f'  <text x="{cx:.1f}" y="{by + 15:.1f}" text-anchor="middle" font-size="8.8" font-style="italic" fill="#334155">«hệ thống ngoài»</text>')
        for i, ln in enumerate(lines):
            ty = by + 30 + i * 13.5
            parts.append(f'  <text x="{cx:.1f}" y="{ty:.1f}" text-anchor="middle" font-size="10.2" font-weight="700">{html.escape(ln)}</text>')
        bbox = {"x1": bx, "y1": by, "x2": bx + bw, "y2": by + bh}
        return "\n".join(parts), bbox

    # Standard UML Stick Figure
    parts.append(f'  <g transform="translate({cx:.1f}, {cy:.1f})">')
    parts.append('    <circle cx="0" cy="-22" r="9.5" fill="#FFFFFF" stroke="#111827" stroke-width="1.45"/>')
    parts.append('    <line x1="0" y1="-12.5" x2="0" y2="12" stroke="#111827" stroke-width="1.45"/>')
    parts.append('    <line x1="-14" y1="-3" x2="14" y2="-3" stroke="#111827" stroke-width="1.45"/>')
    parts.append('    <line x1="0" y1="12" x2="-11" y2="29" stroke="#111827" stroke-width="1.45"/>')
    parts.append('    <line x1="0" y1="12" x2="11" y2="29" stroke="#111827" stroke-width="1.45"/>')
    fstyle = ' font-style="italic"' if is_abstract else ""
    max_w = 28.0
    for i, ln in enumerate(lines):
        ty = 44 + i * 14
        max_w = max(max_w, est_text_w(ln, 10.8))
        parts.append(f'    <text x="0" y="{ty}" text-anchor="middle" font-size="10.8" font-weight="700"{fstyle}>{html.escape(ln)}</text>')
    parts.append("  </g>")
    half_w = max(24.0, max_w / 2.0 + 4.0)
    bbox = {"x1": cx - half_w, "y1": cy - 33, "x2": cx + half_w, "y2": cy + 34 + len(lines) * 14}
    return "\n".join(parts), bbox


def draw_ellipse_svg(cx: float, cy: float, rx: float, ry: float, uc_id: str, short_name: str, is_included_only: bool = False) -> Tuple[str, Dict[str, float]]:
    lines = wrap_lines(short_name, 29)
    # OMG UML 2.5.1 standard: all Use Cases use a solid ellipse border
    parts = [
        f'  <ellipse cx="{cx:.1f}" cy="{cy:.1f}" rx="{rx:.1f}" ry="{ry:.1f}" fill="#FFFFFF" stroke="#111827" stroke-width="1.35"/>',
    ]
    total_lines = 1 + len(lines)
    line_h = 13.4
    start_y = cy - ((total_lines - 1) * line_h) / 2.0 + 3.5
    id_lbl = f"{uc_id} «included»" if is_included_only else uc_id
    parts.append(f'  <text x="{cx:.1f}" y="{start_y:.1f}" text-anchor="middle" font-size="9.6" font-weight="700" fill="#1E293B">{html.escape(id_lbl)}</text>')
    for i, ln in enumerate(lines):
        ty = start_y + (i + 1) * line_h
        parts.append(f'  <text x="{cx:.1f}" y="{ty:.1f}" text-anchor="middle" font-size="10.6" font-weight="500">{html.escape(ln)}</text>')
    bbox = {"x1": cx - rx, "y1": cy - ry, "x2": cx + rx, "y2": cy + ry, "cx": cx, "cy": cy, "rx": rx, "ry": ry}
    return "\n".join(parts), bbox


def ellipse_edge_point(cx: float, cy: float, rx: float, ry: float, side: str, dy_offset: float = 0.0) -> Tuple[float, float]:
    """Exact point on ellipse perimeter for a given horizontal y-offset (dy_offset clamped inside ry)."""
    dy = max(-ry * 0.65, min(ry * 0.65, dy_offset))
    dx = rx * math.sqrt(max(0.05, 1.0 - (dy / ry) ** 2))
    if side == "left":
        return (cx - dx, cy + dy)
    return (cx + dx, cy + dy)


# ---------------------------------------------------------------------------
# RENDERER 1: UC-00 SYSTEM OVERVIEW (PCB / Bus-Matrix Package Architecture)
# ---------------------------------------------------------------------------
def build_overview_svg(dgm: Dict[str, Any], model: Dict[str, Any]) -> Tuple[str, int, int, Dict[str, Any]]:
    actors_by_id = {a["id"]: a for a in model["actors"]}
    domains = model["domains"]
    links = model["domain_actor_links"]
    left_ids = dgm["left_actors"]   # 8 human actors
    right_ids = dgm["right_actors"] # 7 external systems

    # Dimensions tuned for clean A4 landscape/portrait readability
    left_actor_x = 68
    left_bus_start = 152
    bus_gap = 14
    left_bus_end = left_bus_start + (len(left_ids) - 1) * bus_gap  # 152 + 98 = 250

    sys_x = left_bus_end + 26      # 276
    sys_w = 564
    sys_r = sys_x + sys_w          # 840

    right_bus_start = sys_r + 26   # 818
    right_bus_end = right_bus_start + (len(right_ids) - 1) * bus_gap # 818 + 84 = 902
    right_actor_x = right_bus_end + 86 # 988
    vw = right_actor_x + 86        # 1074

    # 4 Authority bands inside system boundary
    bands = [
        ("Tầng Học vụ Lõi — Academic Core («SCHOOL_AUTHORITATIVE»)", ["D01", "D02", "D03", "D04", "D05", "D06", "D07", "D08", "D09", "D10"]),
        ("Tầng Trí tuệ Nhân tạo & Hỗ trợ Ra quyết định («AI_SUGGESTED»)", ["D11", "D12"]),
        ("Tầng Tin cậy, SHTT & Blockchain («VERIFICATION_ONLY» — Post-Fact Zero-PII)", ["D13"]),
        ("Tầng Điều hành, Báo cáo & Vận hành Hệ thống", ["D14"]),
    ]
    dom_by_id = {d["id"]: d for d in domains}

    sys_y = 26
    cur_y = sys_y + 52
    box_h = 44
    box_gap = 12
    band_hdr_h = 24
    band_pad_b = 12
    band_gap = 14

    dom_boxes: Dict[str, Dict[str, float]] = {}
    band_rects: List[Tuple[str, float, float, float, float]] = []

    for btitle, dids in bands:
        by1 = cur_y
        cur_y += band_hdr_h + 6
        for did in dids:
            bx1 = sys_x + 22
            bx2 = sys_r - 22
            dom_boxes[did] = {"x1": bx1, "y1": cur_y, "x2": bx2, "y2": cur_y + box_h, "cy": cur_y + box_h / 2}
            cur_y += box_h + box_gap
        cur_y = cur_y - box_gap + band_pad_b
        band_rects.append((btitle, sys_x + 12, by1, sys_w - 24, cur_y - by1))
        cur_y += band_gap

    sys_h = (cur_y - band_gap + 14) - sys_y
    vh = int(sys_y + sys_h + 34)

    # Space actors evenly along full system height
    usable_top = sys_y + 72
    usable_bot = sys_y + sys_h - 46

    def spaced_y(n: int, idx: int) -> float:
        if n == 1:
            return (usable_top + usable_bot) / 2
        return usable_top + idx * (usable_bot - usable_top) / (n - 1)

    svg = svg_header(vw, vh)
    geom = {"diagram_id": dgm["id"], "width": vw, "height": vh, "title_box": {"x1": sys_x, "y1": sys_y, "x2": sys_r, "y2": sys_y + 42}, "actors": {}, "nodes": {}, "edges": [], "labels": []}

    # System boundary
    svg.append(f'  <rect x="{sys_x}" y="{sys_y}" width="{sys_w}" height="{sys_h}" rx="4" fill="#FFFFFF" stroke="#111827" stroke-width="1.8"/>')
    svg.append(f'  <text x="{sys_x + sys_w/2:.1f}" y="{sys_y + 27}" text-anchor="middle" font-size="14" font-weight="700">{html.escape(dgm["title"])}</text>')
    svg.append(f'  <line x1="{sys_x}" y1="{sys_y + 40}" x2="{sys_r}" y2="{sys_y + 40}" stroke="#CBD5E1" stroke-width="1"/>')

    # Authority bands
    for btitle, bx, by, bw, bh in band_rects:
        svg.append(f'  <rect x="{bx}" y="{by}" width="{bw}" height="{bh}" rx="3" fill="#FFFFFF" stroke="#64748B" stroke-width="1.05" stroke-dasharray="5,3"/>')
        svg.append(f'  <rect x="{bx}" y="{by}" width="{bw}" height="{band_hdr_h}" rx="3" fill="#F8FAFC" stroke="#64748B" stroke-width="0.9"/>')
        svg.append(f'  <text x="{bx + 10}" y="{by + 16}" font-size="10.8" font-weight="700" fill="#1E293B">{html.escape(btitle)}</text>')

    # Draw Left Actors & Bus Trunks
    left_actor_ys: Dict[str, float] = {}
    left_lane_x: Dict[str, float] = {}
    for idx, aid in enumerate(left_ids):
        ay = spaced_y(len(left_ids), idx)
        left_actor_ys[aid] = ay
        lx = left_bus_start + idx * bus_gap
        left_lane_x[aid] = lx
        a = actors_by_id[aid]
        code, abox = draw_actor_svg(left_actor_x, ay, a["short_name"], is_external=False)
        svg.append(code)
        geom["actors"][aid] = abox

        # Find all connected domains for this actor
        conn_ys = [dom_boxes[did]["cy"] for did in [d["id"] for d in domains] if aid in links[did]["human"]]
        if not conn_ys:
            continue
        # Offset port slightly per actor index inside each domain box so taps never overlap
        tap_points = []
        for did in [d["id"] for d in domains]:
            if aid in links[did]["human"]:
                h_list = links[did]["human"]
                pos = h_list.index(aid)
                n_h = len(h_list)
                dy = (pos - (n_h - 1) / 2.0) * (28.0 / max(1, n_h - 1)) if n_h > 1 else 0.0
                tap_points.append((did, dom_boxes[did]["cy"] + dy))

        all_y = [ay] + [ty for _, ty in tap_points]
        y_min, y_max = min(all_y), max(all_y)
        # Stem from actor right edge to vertical bus
        stem_x1 = abox["x2"] + 4
        svg.append(f'  <line x1="{stem_x1:.1f}" y1="{ay:.1f}" x2="{lx:.1f}" y2="{ay:.1f}" stroke="#1F2937" stroke-width="1.2"/>')
        # Vertical trunk
        svg.append(f'  <line x1="{lx:.1f}" y1="{y_min:.1f}" x2="{lx:.1f}" y2="{y_max:.1f}" stroke="#1F2937" stroke-width="1.2"/>')
        svg.append(f'  <circle cx="{lx:.1f}" cy="{ay:.1f}" r="2.6" fill="#111827"/>')
        for did, ty in tap_points:
            bx1 = dom_boxes[did]["x1"]
            svg.append(f'  <line x1="{lx:.1f}" y1="{ty:.1f}" x2="{bx1:.1f}" y2="{ty:.1f}" stroke="#1F2937" stroke-width="1.05"/>')
            svg.append(f'  <circle cx="{lx:.1f}" cy="{ty:.1f}" r="2.1" fill="#1F2937"/>')
            geom["edges"].append({"from": aid, "to": did, "points": [(stem_x1, ay), (lx, ay), (lx, ty), (bx1, ty)]})

    # Draw Right External Systems & Bus Trunks
    for idx, aid in enumerate(right_ids):
        ay = spaced_y(len(right_ids), idx)
        rx = right_bus_start + idx * bus_gap
        a = actors_by_id[aid]
        code, abox = draw_actor_svg(right_actor_x, ay, a["short_name"], is_external=True)
        svg.append(code)
        geom["actors"][aid] = abox

        tap_points = []
        for did in [d["id"] for d in domains]:
            if aid in links[did]["external"]:
                e_list = links[did]["external"]
                pos = e_list.index(aid)
                n_e = len(e_list)
                dy = (pos - (n_e - 1) / 2.0) * (20.0 / max(1, n_e - 1)) if n_e > 1 else 0.0
                tap_points.append((did, dom_boxes[did]["cy"] + dy))
        if not tap_points:
            continue
        all_y = [ay] + [ty for _, ty in tap_points]
        y_min, y_max = min(all_y), max(all_y)
        stem_x2 = abox["x1"] - 4
        svg.append(f'  <line x1="{rx:.1f}" y1="{ay:.1f}" x2="{stem_x2:.1f}" y2="{ay:.1f}" stroke="#334155" stroke-width="1.2"/>')
        svg.append(f'  <line x1="{rx:.1f}" y1="{y_min:.1f}" x2="{rx:.1f}" y2="{y_max:.1f}" stroke="#334155" stroke-width="1.2"/>')
        svg.append(f'  <circle cx="{rx:.1f}" cy="{ay:.1f}" r="2.6" fill="#334155"/>')
        for did, ty in tap_points:
            bx2 = dom_boxes[did]["x2"]
            svg.append(f'  <line x1="{bx2:.1f}" y1="{ty:.1f}" x2="{rx:.1f}" y2="{ty:.1f}" stroke="#334155" stroke-width="1.05"/>')
            svg.append(f'  <circle cx="{rx:.1f}" cy="{ty:.1f}" r="2.1" fill="#334155"/>')
            geom["edges"].append({"from": did, "to": aid, "points": [(bx2, ty), (rx, ty), (rx, ay), (stem_x2, ay)]})

    # Draw 14 Subsystem Package Boxes ON TOP so clean border terminates lines crisply
    for d in domains:
        did = d["id"]
        b = dom_boxes[did]
        w = b["x2"] - b["x1"]
        h = b["y2"] - b["y1"]
        # UML package tab
        svg.append(f'  <rect x="{b["x1"]:.1f}" y="{b["y1"] - 7:.1f}" width="64" height="9" rx="1.5" fill="#F8FAFC" stroke="#111827" stroke-width="1.2"/>')
        svg.append(f'  <text x="{b["x1"] + 32:.1f}" y="{b["y1"] + 0.2:.1f}" text-anchor="middle" font-size="8.2" font-weight="700">{d["diagram_id"]}</text>')
        svg.append(f'  <rect x="{b["x1"]:.1f}" y="{b["y1"]:.1f}" width="{w:.1f}" height="{h:.1f}" rx="2.5" fill="#FFFFFF" stroke="#111827" stroke-width="1.35"/>')
        svg.append(f'  <text x="{b["x1"] + w/2:.1f}" y="{b["y1"] + 19:.1f}" text-anchor="middle" font-size="11.5" font-weight="700">{html.escape(d["name"])}</text>')
        svg.append(f'  <text x="{b["x1"] + w/2:.1f}" y="{b["y1"] + 35:.1f}" text-anchor="middle" font-size="9.8" fill="#334155">Phạm vi chuẩn hóa: {html.escape(d["uc_range"])}</text>')
        geom["nodes"][did] = b

    svg.append("</svg>")
    return nfc("\n".join(svg)), vw, vh, geom


# ---------------------------------------------------------------------------
# RENDERER 2: ACTOR & MODULE USE CASE DIAGRAMS (Zero-Overlap Orthogonal Routing)
# ---------------------------------------------------------------------------
def build_uc_diagram_svg(dgm: Dict[str, Any], model: Dict[str, Any]) -> Tuple[str, int, int, Dict[str, Any]]:
    actors_by_id = {a["id"]: a for a in model["actors"]}
    ucs_by_id = {u["id"]: u for u in model["use_cases"]}
    all_rels = model["relations"]

    left_ids = list(dgm.get("left_actors", []))
    right_ids = list(dgm.get("right_actors", []))
    groups = dgm.get("groups", [])
    actor_gens = dgm.get("actor_generalizations", [])

    # Collect all UCs present in this diagram
    dgm_uc_set = set()
    for g in groups:
        dgm_uc_set.update(g["ucs"])

    # Filter UML UC-to-UC relations whose BOTH endpoints appear in this diagram
    active_rels = [r for r in all_rels if r["from"] in dgm_uc_set and r["to"] in dgm_uc_set]
    rel_by_pair = {(r["from"], r["to"]): r for r in active_rels}

    # Decide layout columns inside each group:
    # - Large single/dual actor views (>10 UCs): 2-column grid with dedicated horizontal inter-row corridors!
    # - Module views (<=11 UCs):
    #     Place primary UCs in Col 1; place any UC that is ONLY a relation target/source paired with a Col 1 UC in Col 2 on the same row!
    #     Also if a group has >= 5 UCs and no Col 2 pair, use 2-column grid to keep ideal A4 aspect ratio!
    total_ucs = len(dgm_uc_set)
    is_actor_view = dgm["view_type"] == "actor"
    use_two_col = is_actor_view and total_ucs >= 8
    has_side_rel_col = False

    # Identify paired UCs for Col 2 in Module/Actor views
    col2_partner_of: Dict[str, str] = {} # col2_uc -> col1_uc
    if not use_two_col:
        # Place included-only UCs (UC-DDS-01, UC-TRU-01) or extending UCs into Col 2 next to their base!
        for r in active_rels:
            if r["type"] == "include":
                # Put target (included UC) in Col 2!
                col2_partner_of.setdefault(r["to"], r["from"])
                has_side_rel_col = True
            elif r["type"] == "extend":
                # Put extending UC in Col 2 next to its base!
                if r["from"] not in col2_partner_of and r["to"] not in col2_partner_of:
                    col2_partner_of[r["from"]] = r["to"]
                    has_side_rel_col = True
            elif r["type"] == "generalization":
                if r["from"] not in col2_partner_of and r["to"] not in col2_partner_of:
                    col2_partner_of[r["from"]] = r["to"]
                    has_side_rel_col = True
        # Also if a module has >= 8 UCs and few pairs, switch to 2-col for A4 ergonomics
        if total_ucs >= 9 and len(col2_partner_of) <= 1:
            use_two_col = True
            col2_partner_of = {}

    two_col_active = use_two_col or has_side_rel_col

    # Geometry constants (tuned for crisp A4 portrait/landscape proportions!)
    rx = 154.0 if two_col_active else 174.0
    ry = 25.0 if (use_two_col and total_ucs >= 18) else 27.0
    row_pitch = (74.0 if total_ucs >= 18 else 82.0) if use_two_col else 78.0
    col_gap = 166.0 if has_side_rel_col else 118.0  # generous open corridor for «include»/«extend» labels!

    left_actor_cx = 74.0
    left_bus_x0 = 154.0
    left_lane_gap = 14.0
    left_bus_end = left_bus_x0 + max(0, len(left_ids) - 1) * left_lane_gap
    sys_x = left_bus_end + 28.0 if left_ids else 36.0

    pkg_pad_x = 24.0
    min_title_w = est_text_w(dgm["title"], 14.0) + 56.0
    if two_col_active:
        col1_cx = sys_x + pkg_pad_x + 14.0 + rx
        col2_cx = col1_cx + rx + col_gap + rx
        sys_w = max(min_title_w, (col2_cx + rx + 14.0 + pkg_pad_x) - sys_x)
        # Re-center both columns if title expanded sys_w
        content_w = (col2_cx + rx) - (col1_cx - rx)
        shift_x = (sys_w - content_w) / 2.0 - (col1_cx - rx - sys_x)
        if shift_x > 0:
            col1_cx += shift_x
            col2_cx += shift_x
    else:
        natural_w = 2 * (pkg_pad_x + 26.0 + rx)
        sys_w = max(min_title_w, natural_w)
        col1_cx = sys_x + sys_w / 2.0
        col2_cx = col1_cx
    sys_r = sys_x + sys_w

    right_lane_gap = 14.0
    right_bus_x0 = sys_r + 28.0
    right_bus_end = right_bus_x0 + max(0, len(right_ids) - 1) * right_lane_gap
    right_actor_cx = right_bus_end + 86.0 if right_ids else sys_r + 36.0
    vw = int(right_actor_cx + (84.0 if right_ids else 10.0))

    # Build row placements per group
    sys_y = 26.0
    title_h = 44.0
    cur_y = sys_y + title_h + 14.0
    grp_hdr_h = 23.0
    grp_pad_top = 24.0
    grp_pad_bot = 14.0
    grp_gap = 12.0 if (use_two_col and total_ucs >= 18) else 15.0

    uc_pos: Dict[str, Tuple[float, float, int]] = {} # uc_id -> (cx, cy, col_idx 1|2)
    grp_rects: List[Tuple[str, float, float, float, float]] = []

    for g in groups:
        g_ucs = list(g["ucs"])
        gy1 = cur_y
        cur_y += grp_hdr_h + grp_pad_top

        rows: List[Tuple[Optional[str], Optional[str]]] = []
        if use_two_col:
            # First pair any intra-group related UCs on the same row!
            placed = set()
            for u in g_ucs:
                if u in placed:
                    continue
                # Check if u has an intra-group relation partner not yet placed
                partner = None
                for r in active_rels:
                    if r["from"] == u and r["to"] in g_ucs and r["to"] not in placed:
                        # Put base on Col 1, extending/included on Col 2
                        if r["type"] == "include":
                            rows.append((u, r["to"]))
                        else:
                            rows.append((r["to"], u))
                        placed.add(u)
                        placed.add(r["to"])
                        partner = r["to"]
                        break
                    elif r["to"] == u and r["from"] in g_ucs and r["from"] not in placed:
                        if r["type"] == "include":
                            rows.append((r["from"], u))
                        else:
                            rows.append((u, r["from"]))
                        placed.add(u)
                        placed.add(r["from"])
                        partner = r["from"]
                        break
                if partner is not None:
                    continue
            # Remaining unplaced UCs paired 2-per-row cleanly
            rem = [u for u in g_ucs if u not in placed]
            for i in range(0, len(rem), 2):
                u1 = rem[i]
                u2 = rem[i + 1] if i + 1 < len(rem) else None
                rows.append((u1, u2))
        else:
            # Single-column + optional Col 2 partners
            col1_list = [u for u in g_ucs if u not in col2_partner_of]
            col2_by_c1: Dict[str, List[str]] = {}
            for c2, c1 in col2_partner_of.items():
                if c2 in g_ucs:
                    col2_by_c1.setdefault(c1, []).append(c2)
            # Special clean centering for UC-DDS-01 (single included UC in its own group) or any standalone Col 2
            if not col1_list and g_ucs:
                # Center included UC on Col 2 cleanly or merge vertically beside Col 1!
                for u in g_ucs:
                    rows.append((None, u))
            else:
                for u1 in col1_list:
                    c2s = col2_by_c1.get(u1, [])
                    if not c2s:
                        rows.append((u1, None))
                    else:
                        rows.append((u1, c2s[0]))
                        for extra_c2 in c2s[1:]:
                            rows.append((None, extra_c2))

        for u1, u2 in rows:
            cy = cur_y + ry
            if u1:
                uc_pos[u1] = (col1_cx, cy, 1)
            if u2:
                uc_pos[u2] = (col2_cx, cy, 2)
            cur_y += row_pitch

        cur_y = cur_y - (row_pitch - 2 * ry) + grp_pad_bot
        grp_rects.append((g["name"], sys_x + 14.0, gy1, sys_w - 28.0, cur_y - gy1))
        cur_y += grp_gap

    # Special optimization for UC-M12 (DDSS): put UC-DDS-01 cleanly centered vertically in Col 2 right beside UC-DDS-02..05!
    if dgm["id"] == "UC-M12" and "UC-DDS-01" in uc_pos:
        ys = [uc_pos[u][1] for u in ("UC-DDS-02", "UC-DDS-03", "UC-DDS-04", "UC-DDS-05") if u in uc_pos]
        mid_y = (min(ys) + max(ys)) / 2.0
        uc_pos["UC-DDS-01"] = (col2_cx, mid_y, 2)
        # Drop the redundant second group box and expand the first group box to enclose Col 2!
        g0_name, g0_x, g0_y, g0_w, g0_h = grp_rects[0]
        grp_rects = [("Hệ Hỗ trợ Ra quyết định Cấp khoa — DDSS («AI_SUGGESTED»)", g0_x, g0_y, g0_w, g0_h)]
        cur_y = g0_y + g0_h + grp_gap

    sys_h = (cur_y - grp_gap + 14.0) - sys_y
    vh = int(sys_y + sys_h + 30.0)

    # Determine actor-to-UC associations strictly from canonical model!
    def actor_links_to_uc(aid: str, uc: Dict[str, Any]) -> bool:
        if uc.get("is_included_only"):
            return False
        linked = set(uc["primary_actors"] + uc["supporting_actors"])
        if aid in linked:
            return True
        # In pure Actor views (A01..A05), role A01..A07 inherits A00 shared UCs!
        if is_actor_view and "A00" in linked and aid in ("A01", "A02", "A03", "A04", "A05", "A06", "A07"):
            return True
        return False

    # Build actor vertical placement using EXACT per-actor top/bottom extents so ZERO actor boxes ever touch!
    def actor_extents(aid: str) -> Tuple[float, float]:
        a = actors_by_id[aid]
        if a["kind"] == "external_system":
            return (28.0, 28.0)
        nlines = len([ln for ln in a["short_name"].splitlines() if ln.strip()])
        return (35.0, 36.0 + nlines * 14.0)

    def place_actors(aids: List[str], min_top: float, max_bot: float) -> Dict[str, float]:
        if not aids:
            return {}
        pad_y = 18.0
        exts = [actor_extents(a) for a in aids]
        desired = []
        for idx, aid in enumerate(aids):
            cys = [uc_pos[uid][1] for uid in dgm_uc_set if uid in uc_pos and actor_links_to_uc(aid, ucs_by_id[uid])]
            ty = sum(cys) / len(cys) if cys else (min_top + exts[idx][0] + idx * 96.0)
            desired.append(ty)

        ys = list(desired)
        ys[0] = max(min_top + exts[0][0], ys[0])
        for i in range(1, len(aids)):
            min_sep = exts[i - 1][1] + pad_y + exts[i][0]
            ys[i] = max(ys[i], ys[i - 1] + min_sep)
        # If bottom overflows max_bot, shift upward as much as fits
        if ys[-1] + exts[-1][1] > max_bot:
            ys[-1] = max_bot - exts[-1][1]
            for i in range(len(aids) - 2, -1, -1):
                min_sep = exts[i][1] + pad_y + exts[i + 1][0]
                ys[i] = min(ys[i], ys[i + 1] - min_sep)
            # If top now overflows min_top, push downward cleanly (canvas expands below)
            if ys[0] - exts[0][0] < min_top:
                shift = (min_top + exts[0][0]) - ys[0]
                ys = [y + shift for y in ys]
        return {aids[i]: ys[i] for i in range(len(aids))}

    left_ys = place_actors(left_ids, sys_y + title_h + 12.0, sys_y + sys_h - 14.0)
    right_ys = place_actors(right_ids, sys_y + title_h + 12.0, sys_y + sys_h - 14.0)
    # Expand vh if actors needed more bottom room
    max_actor_bot = float(vh)
    for aid, y in list(left_ys.items()) + list(right_ys.items()):
        _, eb = actor_extents(aid)
        max_actor_bot = max(max_actor_bot, y + eb + 26.0)
    if max_actor_bot > vh:
        extra = math.ceil(max_actor_bot - vh)
        vh += extra
        sys_h += extra

    svg = svg_header(vw, vh)
    geom: Dict[str, Any] = {
        "diagram_id": dgm["id"],
        "width": vw,
        "height": vh,
        "title_box": {"x1": sys_x, "y1": sys_y, "x2": sys_r, "y2": sys_y + title_h},
        "actors": {},
        "nodes": {},
        "edges": [],
        "labels": [],
    }

    # 1. System boundary & Title
    svg.append(f'  <rect x="{sys_x:.1f}" y="{sys_y:.1f}" width="{sys_w:.1f}" height="{sys_h:.1f}" rx="4" fill="#FFFFFF" stroke="#111827" stroke-width="1.8"/>')
    svg.append(f'  <text x="{sys_x + sys_w/2:.1f}" y="{sys_y + 27:.1f}" text-anchor="middle" font-size="14" font-weight="700">{html.escape(dgm["title"])}</text>')
    svg.append(f'  <line x1="{sys_x:.1f}" y1="{sys_y + title_h:.1f}" x2="{sys_r:.1f}" y2="{sys_y + title_h:.1f}" stroke="#CBD5E1" stroke-width="1"/>')

    # 2. Group packages
    for gname, gx, gy, gw, gh in grp_rects:
        svg.append(f'  <rect x="{gx:.1f}" y="{gy:.1f}" width="{gw:.1f}" height="{gh:.1f}" rx="3" fill="#FFFFFF" stroke="#64748B" stroke-width="1.05"/>')
        svg.append(f'  <rect x="{gx:.1f}" y="{gy:.1f}" width="{gw:.1f}" height="{grp_hdr_h:.1f}" rx="3" fill="#F8FAFC" stroke="#64748B" stroke-width="0.9"/>')
        svg.append(f'  <text x="{gx + 10:.1f}" y="{gy + 16:.1f}" font-size="10.8" font-weight="700" fill="#1E293B">{html.escape(gname)}</text>')

    # 3. Actors (Left & Right)
    actor_boxes: Dict[str, Dict[str, float]] = {}
    for aid in left_ids:
        a = actors_by_id[aid]
        code, abox = draw_actor_svg(left_actor_cx, left_ys[aid], a["short_name"],
                                    is_external=(a["kind"] == "external_system"),
                                    is_abstract=(a["kind"] == "abstract_human"))
        svg.append(code)
        actor_boxes[aid] = abox
        geom["actors"][aid] = abox
    for aid in right_ids:
        a = actors_by_id[aid]
        code, abox = draw_actor_svg(right_actor_cx, right_ys[aid], a["short_name"],
                                    is_external=(a["kind"] == "external_system"),
                                    is_abstract=(a["kind"] == "abstract_human"))
        svg.append(code)
        actor_boxes[aid] = abox
        geom["actors"][aid] = abox

    # Actor Generalization arrows (e.g. Sinh viên —▷ Người dùng đã xác thực on left side!)
    gen_rail_x = 18.0
    for child_id, parent_id in actor_gens:
        if child_id in left_ys and parent_id in left_ys:
            cb = actor_boxes[child_id]
            pb = actor_boxes[parent_id]
            cy1 = left_ys[child_id]
            py1 = left_ys[parent_id]
            pts = [(cb["x1"] - 2, cy1), (gen_rail_x, cy1), (gen_rail_x, py1), (pb["x1"] - 4, py1)]
            pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#111827" stroke-width="1.25" marker-end="url(#gen-arrow)"/>')
            geom["edges"].append({"from": child_id, "to": parent_id, "kind": "actor_gen", "points": pts})

    # Pre-count actor attachments per UC side so multiple actors enter at distinct staggered y offsets!
    uc_left_actors: Dict[str, List[str]] = {uid: [] for uid in dgm_uc_set}
    uc_right_actors: Dict[str, List[str]] = {uid: [] for uid in dgm_uc_set}
    for aid in left_ids:
        for uid in sorted(dgm_uc_set, key=lambda u: uc_pos[u][1]):
            if actor_links_to_uc(aid, ucs_by_id[uid]):
                # In Dual-Actor A04 view (A04 left, A05 right), route left actor to left side
                uc_left_actors[uid].append(aid)
    for aid in right_ids:
        for uid in sorted(dgm_uc_set, key=lambda u: uc_pos[u][1]):
            if actor_links_to_uc(aid, ucs_by_id[uid]):
                uc_right_actors[uid].append(aid)

    # 4. Route Left Actor -> UC Associations (100% obstacle-free!)
    #    For Col 1 UCs: vertical bus outside sys_x -> horizontal straight into left perimeter of Col 1 ellipse!
    #    For Col 2 UCs: vertical bus outside sys_x -> travel along empty horizontal inter-row gutter ABOVE row -> drop into Col 2 left perimeter!
    center_drop_base = col1_cx + rx + 26.0
    for idx, aid in enumerate(left_ids):
        lx = left_bus_x0 + idx * left_lane_gap
        ay = left_ys[aid]
        abox = actor_boxes[aid]
        taps: List[Tuple[str, float, List[Tuple[float, float]]]] = []

        for uid in sorted(dgm_uc_set, key=lambda u: uc_pos[u][1]):
            if aid not in uc_left_actors[uid]:
                continue
            ux, uy, ucol = uc_pos[uid]
            a_list = uc_left_actors[uid]
            pos = a_list.index(aid)
            n_a = len(a_list)
            dy = (pos - (n_a - 1) / 2.0) * min(10.0, 24.0 / max(1, n_a - 1)) if n_a > 1 else 0.0
            ex, ey = ellipse_edge_point(ux, uy, rx, ry, "left", dy)
            if ucol == 1:
                pts = [(lx, ey), (ex, ey)]
                taps.append((uid, ey, pts))
            else:
                # Route cleanly through the empty horizontal gutter ABOVE this row (using LOCAL pos 0..k!)
                # and drop STRAIGHT DOWN onto the TOP arc of the Col 2 ellipse -> NEVER touches header or center corridor!
                gutter_y = uy - ry - 9.0 - (pos * 4.0)
                top_x_off = (pos - (n_a - 1) / 2.0) * 18.0
                tx_arc = ux - 36.0 + top_x_off
                norm_x = max(-0.85, min(0.85, (tx_arc - ux) / rx))
                ty_arc = uy - ry * math.sqrt(max(0.05, 1.0 - norm_x ** 2))
                pts = [(lx, gutter_y), (tx_arc, gutter_y), (tx_arc, ty_arc)]
                taps.append((uid, gutter_y, pts))

        if not taps:
            continue
        all_y = [ay] + [t[1] for t in taps]
        y_min, y_max = min(all_y), max(all_y)
        stem_x1 = abox["x2"] + 4.0
        svg.append(f'  <line x1="{stem_x1:.1f}" y1="{ay:.1f}" x2="{lx:.1f}" y2="{ay:.1f}" stroke="#1F2937" stroke-width="1.2"/>')
        svg.append(f'  <line x1="{lx:.1f}" y1="{y_min:.1f}" x2="{lx:.1f}" y2="{y_max:.1f}" stroke="#1F2937" stroke-width="1.2"/>')
        svg.append(f'  <circle cx="{lx:.1f}" cy="{ay:.1f}" r="2.5" fill="#111827"/>')
        for uid, tap_y, pts in taps:
            pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#1F2937" stroke-width="1.15"/>')
            svg.append(f'  <circle cx="{lx:.1f}" cy="{tap_y:.1f}" r="2.0" fill="#1F2937"/>')
            geom["edges"].append({"from": aid, "to": uid, "kind": "assoc", "points": [(stem_x1, ay), (lx, ay)] + pts})

    # 5. Route Right Actor -> UC Associations (mirror logic, 100% obstacle-free!)
    for idx, aid in enumerate(right_ids):
        r_x = right_bus_x0 + idx * right_lane_gap
        ay = right_ys[aid]
        abox = actor_boxes[aid]
        taps = []

        for uid in sorted(dgm_uc_set, key=lambda u: uc_pos[u][1]):
            if aid not in uc_right_actors[uid]:
                continue
            ux, uy, ucol = uc_pos[uid]
            a_list = uc_right_actors[uid]
            pos = a_list.index(aid)
            n_a = len(a_list)
            dy = (pos - (n_a - 1) / 2.0) * min(10.0, 24.0 / max(1, n_a - 1)) if n_a > 1 else 0.0
            ex, ey = ellipse_edge_point(ux, uy, rx, ry, "right", dy)
            if (not two_col_active) or ucol == 2:
                pts = [(ex, ey), (r_x, ey)]
                taps.append((uid, ey, pts))
            else:
                # Col 1 UC connecting to Right Actor: check if Col 2 has an ellipse on the same row!
                col2_occupied_same_row = any(
                    ucol_o == 2 and abs(uy_o - uy) < ry * 1.8
                    for uid_o, (ux_o, uy_o, ucol_o) in uc_pos.items()
                )
                if not col2_occupied_same_row:
                    pts = [(ex, ey), (r_x, ey)]
                    taps.append((uid, ey, pts))
                else:
                    # Travel cleanly through the empty horizontal gutter BELOW this row!
                    gutter_y = uy + ry + 11.0 + (idx * 4.0)
                    rise_x = col1_cx + rx + 18.0 + (idx * 6.0)
                    pts = [(ex, ey), (rise_x, ey), (rise_x, gutter_y), (r_x, gutter_y)]
                    taps.append((uid, gutter_y, pts))

        if not taps:
            continue
        all_y = [ay] + [t[1] for t in taps]
        y_min, y_max = min(all_y), max(all_y)
        stem_x2 = abox["x1"] - 4.0
        svg.append(f'  <line x1="{r_x:.1f}" y1="{ay:.1f}" x2="{stem_x2:.1f}" y2="{ay:.1f}" stroke="#334155" stroke-width="1.2"/>')
        svg.append(f'  <line x1="{r_x:.1f}" y1="{y_min:.1f}" x2="{r_x:.1f}" y2="{y_max:.1f}" stroke="#334155" stroke-width="1.2"/>')
        svg.append(f'  <circle cx="{r_x:.1f}" cy="{ay:.1f}" r="2.5" fill="#334155"/>')
        for uid, tap_y, pts in taps:
            pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#334155" stroke-width="1.15"/>')
            svg.append(f'  <circle cx="{r_x:.1f}" cy="{tap_y:.1f}" r="2.0" fill="#334155"/>')
            geom["edges"].append({"from": uid, "to": aid, "kind": "assoc", "points": pts + [(r_x, ay), (stem_x2, ay)]})

    # 6. Draw Ellipses ON TOP of association stems
    for uid, (ux, uy, ucol) in uc_pos.items():
        uc = ucs_by_id[uid]
        code, ebox = draw_ellipse_svg(ux, uy, rx, ry, uid, uc["short_name"], uc.get("is_included_only", False))
        svg.append(code)
        geom["nodes"][uid] = ebox

    # 7. Draw UML 2.5.1 UC-to-UC Relationships (<<include>>, <<extend>>, Generalization)
    #    Stagger attachment y on shared bases so outgoing <<include>> and incoming <<extend>> NEVER touch!
    rels_touching_uc: Dict[str, List[int]] = {}
    for idx_r, rel in enumerate(active_rels):
        rels_touching_uc.setdefault(rel["from"], []).append(idx_r)
        rels_touching_uc.setdefault(rel["to"], []).append(idx_r)

    def rel_port_dy(uid: str, idx_r: int) -> float:
        lst = rels_touching_uc.get(uid, [])
        if len(lst) <= 1:
            return 0.0
        pos = lst.index(idx_r)
        return (pos - (len(lst) - 1) / 2.0) * min(10.0, 22.0 / max(1, len(lst) - 1))

    for r_idx, rel in enumerate(active_rels):
        u_from, u_to = rel["from"], rel["to"]
        fx, fy, fcol = uc_pos[u_from]
        tx, ty, tcol = uc_pos[u_to]
        rtype = rel["type"]
        is_gen = (rtype == "generalization")
        marker = "url(#gen-arrow)" if is_gen else "url(#open-arrow)"
        dash = "" if is_gen else ' stroke-dasharray="5,3.5"'
        stroke_col = "#111827" if is_gen else "#1F2937"

        f_dy = rel_port_dy(u_from, r_idx)
        t_dy = rel_port_dy(u_to, r_idx)

        if fcol != tcol and abs(fy - ty) < 2.0:
            # Clean horizontal arrow directly between Col 1 and Col 2 on the same row!
            use_dy = f_dy if abs(f_dy) >= abs(t_dy) else t_dy
            if fcol < tcol:
                p1 = ellipse_edge_point(fx, fy, rx, ry, "right", use_dy)
                p2 = ellipse_edge_point(tx, ty, rx, ry, "left", use_dy)
                p2 = (p2[0] - 2.0, p2[1])
            else:
                p1 = ellipse_edge_point(fx, fy, rx, ry, "left", use_dy)
                p2 = ellipse_edge_point(tx, ty, rx, ry, "right", use_dy)
                p2 = (p2[0] + 2.0, p2[1])
            pts = [p1, p2]
            lx_mid = (p1[0] + p2[0]) / 2.0
            ly_mid = p1[1] - 8.0
        elif fcol != tcol:
            # Orthogonal Z-path in center corridor with distinct mid_x per relation!
            if fcol < tcol:
                p1 = ellipse_edge_point(fx, fy, rx, ry, "right", f_dy)
                p2 = ellipse_edge_point(tx, ty, rx, ry, "left", t_dy)
                p2 = (p2[0] - 2.0, p2[1])
                mid_x = (fx + rx + tx - rx) / 2.0 + (r_idx - (len(active_rels) - 1) / 2.0) * 11.0
            else:
                p1 = ellipse_edge_point(fx, fy, rx, ry, "left", f_dy)
                p2 = ellipse_edge_point(tx, ty, rx, ry, "right", t_dy)
                p2 = (p2[0] + 2.0, p2[1])
                mid_x = (tx + rx + fx - rx) / 2.0 + 18.0
            pts = [p1, (mid_x, p1[1]), (mid_x, p2[1]), p2]
            lx_mid = (p1[0] + mid_x) / 2.0 if abs(p1[0] - mid_x) > 52 else (mid_x + p2[0]) / 2.0
            ly_mid = p1[1] - 8.0 if abs(p1[0] - mid_x) > 52 else p2[1] + 14.0
        else:
            side_x = max(fx, tx) + rx + 26.0 + r_idx * 10.0
            p1 = (fx + rx + 1, fy)
            p2 = (tx + rx + 3, ty)
            pts = [p1, (side_x, fy), (side_x, ty), p2]
            lx_mid = side_x + 4.0
            ly_mid = (fy + ty) / 2.0

        pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
        svg.append(f'  <polyline points="{pstr}" fill="none" stroke="{stroke_col}" stroke-width="1.3"{dash} marker-end="{marker}"/>')
        geom["edges"].append({"from": u_from, "to": u_to, "kind": rtype, "points": pts})

        lbl = rel.get("label", "")
        if lbl:
            lw = est_text_w(lbl, 10.0) + 10.0
            lh = 15.0
            # White pill halo in open corridor for effortless readability
            svg.append(f'  <rect x="{lx_mid - lw/2:.1f}" y="{ly_mid - 11.0:.1f}" width="{lw:.1f}" height="{lh:.1f}" rx="2" fill="#FFFFFF" stroke="none"/>')
            svg.append(f'  <text x="{lx_mid:.1f}" y="{ly_mid:.1f}" text-anchor="middle" font-size="10" font-style="italic" font-weight="600" fill="#1E293B">{html.escape(lbl)}</text>')
            geom["labels"].append({"text": lbl, "x1": lx_mid - lw/2, "y1": ly_mid - 11.0, "x2": lx_mid + lw/2, "y2": ly_mid + 4.0})

    svg.append("</svg>")
    return nfc("\n".join(svg)), vw, vh, geom


# ---------------------------------------------------------------------------
# PLANTUML GENERATOR (Editable .puml using shared _style.puml)
# ---------------------------------------------------------------------------
def build_plantuml(dgm: Dict[str, Any], model: Dict[str, Any]) -> str:
    actors_by_id = {a["id"]: a for a in model["actors"]}
    ucs_by_id = {u["id"]: u for u in model["use_cases"]}
    lines = [
        "@startuml",
        "!include _style.puml",
        "left to right direction",
        f"title {dgm['title']}",
        "",
    ]
    if dgm["view_type"] == "overview":
        for aid in dgm["left_actors"] + dgm["right_actors"]:
            a = actors_by_id[aid]
            ster = " <<external system>>" if a["kind"] == "external_system" else ""
            lines.append(f'actor "{a["name"]}" as {aid}{ster}')
        lines.append("")
        lines.append('rectangle "Hệ thống Smart-Thesis" {')
        for d in model["domains"]:
            lines.append(f'  package "{d["diagram_id"]}: {d["name"]}\\n({d["uc_range"]})" as {d["id"]} <<{d["tier"]}>> {{')
            lines.append("  }")
        lines.append("}")
        lines.append("")
        for d in model["domains"]:
            did = d["id"]
            for aid in model["domain_actor_links"][did]["human"]:
                lines.append(f"{aid} -- {did}")
            for aid in model["domain_actor_links"][did]["external"]:
                lines.append(f"{did} -- {aid}")
    else:
        for aid in dgm.get("left_actors", []) + dgm.get("right_actors", []):
            a = actors_by_id[aid]
            ster = " <<external system>>" if a["kind"] == "external_system" else (" <<abstract>>" if a["kind"] == "abstract_human" else "")
            lines.append(f'actor "{a["name"]}" as {aid}{ster}')
        for ch, pa in dgm.get("actor_generalizations", []):
            lines.append(f"{pa} <|-- {ch}")
        lines.append("")
        lines.append(f'rectangle "{dgm["title"]}" {{')
        dgm_ucs = set()
        for idx, g in enumerate(dgm.get("groups", []), 1):
            lines.append(f'  package "{g["name"]}" as PKG_{idx} {{')
            for uid in g["ucs"]:
                u = ucs_by_id[uid]
                alias = uid.replace("-", "_")
                dgm_ucs.add(uid)
                lines.append(f'    usecase "{uid}\\n{u["name"]}" as {alias}')
            lines.append("  }")
        lines.append("}")
        lines.append("")
        is_actor_view = dgm["view_type"] == "actor"
        for aid in dgm.get("left_actors", []):
            for uid in sorted(dgm_ucs):
                u = ucs_by_id[uid]
                if u.get("is_included_only"):
                    continue
                linked = set(u["primary_actors"] + u["supporting_actors"])
                if aid in linked or (is_actor_view and "A00" in linked and aid in ("A01", "A02", "A03", "A04", "A05", "A06", "A07")):
                    lines.append(f'{aid} -- {uid.replace("-", "_")}')
        for aid in dgm.get("right_actors", []):
            for uid in sorted(dgm_ucs):
                u = ucs_by_id[uid]
                if u.get("is_included_only"):
                    continue
                if aid in set(u["primary_actors"] + u["supporting_actors"]):
                    lines.append(f'{uid.replace("-", "_")} -- {aid}')
        lines.append("")
        for r in model["relations"]:
            if r["from"] in dgm_ucs and r["to"] in dgm_ucs:
                af = r["from"].replace("-", "_")
                at = r["to"].replace("-", "_")
                if r["type"] == "include":
                    lines.append(f"{af} ..> {at} : <<include>>")
                elif r["type"] == "extend":
                    lines.append(f"{af} ..> {at} : <<extend>>")
                elif r["type"] == "generalization":
                    lines.append(f"{at} <|-- {af}")
    lines.append("@enduml")
    return nfc("\n".join(lines) + "\n")


# ---------------------------------------------------------------------------
# STARUML .MDJ GENERATOR (Single Reused UMLActor & UMLUseCase Model Elements!)
# ---------------------------------------------------------------------------
def build_staruml_mdj(model: Dict[str, Any], geom_by_dgm: Dict[str, Dict[str, Any]]) -> Dict[str, Any]:
    proj_id = uid_hash("PROJECT_SMART_THESIS_UC")
    umodel_id = uid_hash("UMLMODEL_SMART_THESIS_UC")
    subj_id = uid_hash("SUBJ_SMART_THESIS")

    actor_elem_ids = {a["id"]: uid_hash("ACTOR_" + a["id"]) for a in model["actors"]}
    uc_elem_ids = {u["id"]: uid_hash("UC_" + u["id"]) for u in model["use_cases"]}

    owned_elements: List[Dict[str, Any]] = []

    # 1. Single Subject (System Boundary)
    owned_elements.append({
        "_type": "UMLUseCaseSubject",
        "_id": subj_id,
        "_parent": {"$ref": umodel_id},
        "name": "Hệ thống Smart-Thesis",
    })

    # 2. Single Reused UMLActor Elements (+ Actor Generalizations + Associations)
    for a in model["actors"]:
        aid = a["id"]
        ae_id = actor_elem_ids[aid]
        a_owned: List[Dict[str, Any]] = []
        if a.get("generalizes_to"):
            a_owned.append({
                "_type": "UMLGeneralization",
                "_id": uid_hash(f"AGEN_{aid}_{a['generalizes_to']}"),
                "_parent": {"$ref": ae_id},
                "source": {"$ref": ae_id},
                "target": {"$ref": actor_elem_ids[a["generalizes_to"]]},
            })
        # Add UMLAssociations from this actor to each UC it participates in
        for u in model["use_cases"]:
            if u.get("is_included_only"):
                continue
            if aid in set(u["primary_actors"] + u["supporting_actors"]):
                assoc_id = uid_hash(f"ASSOC_{aid}_{u['id']}")
                a_owned.append({
                    "_type": "UMLAssociation",
                    "_id": assoc_id,
                    "_parent": {"$ref": ae_id},
                    "end1": {"_type": "UMLAssociationEnd", "_id": uid_hash(assoc_id + "_E1"), "_parent": {"$ref": assoc_id}, "reference": {"$ref": ae_id}},
                    "end2": {"_type": "UMLAssociationEnd", "_id": uid_hash(assoc_id + "_E2"), "_parent": {"$ref": assoc_id}, "reference": {"$ref": uc_elem_ids[u["id"]]}},
                })
        owned_elements.append({
            "_type": "UMLActor",
            "_id": ae_id,
            "_parent": {"$ref": umodel_id},
            "name": a["name"],
            "stereotype": "external system" if a["kind"] == "external_system" else ("abstract" if a["kind"] == "abstract_human" else ""),
            "documentation": a["description"],
            "ownedElements": a_owned,
        })

    # 3. Single Reused UMLUseCase Elements (+ UMLInclude, UMLExtend, UMLGeneralization)
    rels_by_from: Dict[str, List[Dict[str, Any]]] = {}
    for r in model["relations"]:
        rels_by_from.setdefault(r["from"], []).append(r)

    for u in model["use_cases"]:
        uid = u["id"]
        ue_id = uc_elem_ids[uid]
        u_owned: List[Dict[str, Any]] = []
        for r in rels_by_from.get(uid, []):
            rid = uid_hash(f"REL_{r['type']}_{r['from']}_{r['to']}")
            if r["type"] == "include":
                u_owned.append({
                    "_type": "UMLInclude", "_id": rid, "_parent": {"$ref": ue_id},
                    "source": {"$ref": ue_id}, "target": {"$ref": uc_elem_ids[r["to"]]},
                })
            elif r["type"] == "extend":
                u_owned.append({
                    "_type": "UMLExtend", "_id": rid, "_parent": {"$ref": ue_id},
                    "source": {"$ref": ue_id}, "target": {"$ref": uc_elem_ids[r["to"]]},
                    "condition": r.get("condition", ""),
                })
            elif r["type"] == "generalization":
                u_owned.append({
                    "_type": "UMLGeneralization", "_id": rid, "_parent": {"$ref": ue_id},
                    "source": {"$ref": ue_id}, "target": {"$ref": uc_elem_ids[r["to"]]},
                })
        owned_elements.append({
            "_type": "UMLUseCase",
            "_id": ue_id,
            "_parent": {"$ref": umodel_id},
            "name": f"[{uid}] {u['name']}",
            "documentation": u["goal"],
            "ownedElements": u_owned,
        })

    # 4. Diagrams reusing the exact model elements above
    for dgm in model["diagrams"]:
        did = dgm["id"]
        d_id = uid_hash("DGM_" + did)
        g = geom_by_dgm.get(did, {})
        views: List[Dict[str, Any]] = []
        views.append({
            "_type": "UMLUseCaseSubjectView",
            "_id": uid_hash(f"V_SUBJ_{did}"),
            "_parent": {"$ref": d_id},
            "model": {"$ref": subj_id},
            "left": 180, "top": 24,
            "width": max(500, int(g.get("width", 900)) - 340),
            "height": max(300, int(g.get("height", 600)) - 60),
        })
        for aid, abox in g.get("actors", {}).items():
            views.append({
                "_type": "UMLActorView",
                "_id": uid_hash(f"V_A_{did}_{aid}"),
                "_parent": {"$ref": d_id},
                "model": {"$ref": actor_elem_ids[aid]},
                "left": int(abox["x1"]), "top": int(abox["y1"]),
                "width": max(48, int(abox["x2"] - abox["x1"])),
                "height": max(76, int(abox["y2"] - abox["y1"])),
            })
        for nid, nbox in g.get("nodes", {}).items():
            if nid in uc_elem_ids:
                views.append({
                    "_type": "UMLUseCaseView",
                    "_id": uid_hash(f"V_UC_{did}_{nid}"),
                    "_parent": {"$ref": d_id},
                    "model": {"$ref": uc_elem_ids[nid]},
                    "left": int(nbox["x1"]), "top": int(nbox["y1"]),
                    "width": int(nbox["x2"] - nbox["x1"]),
                    "height": int(nbox["y2"] - nbox["y1"]),
                })
        owned_elements.append({
            "_type": "UMLUseCaseDiagram",
            "_id": d_id,
            "_parent": {"$ref": umodel_id},
            "name": f"{did}: {dgm['title']}",
            "ownedViews": views,
        })

    return {
        "_type": "Project",
        "_id": proj_id,
        "name": "Smart-Thesis Canonical Use Case Model (OMG UML 2.5.1)",
        "ownedElements": [{
            "_type": "UMLModel",
            "_id": umodel_id,
            "_parent": {"$ref": proj_id},
            "name": f"Use Case Model ({len(model['use_cases'])} Canonical UCs · {len(model['actors'])} Actors · {len(model['diagrams'])} Diagrams)",
            "ownedElements": owned_elements,
        }],
    }


def render_svg_to_pdf_and_png(svg_str: str, vw: int, vh: int, pdf_path: pathlib.Path, png_path: pathlib.Path) -> None:
    html_path = pathlib.Path(f"/tmp/{pdf_path.stem}_render.html")
    html_path.write_text(
        f'<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
        f'<style>@page {{ size: {vw}px {vh}px; margin: 0; }} '
        f'html, body {{ margin: 0; padding: 0; background: #fff; width: {vw}px; height: {vh}px; overflow: hidden; }}</style>'
        f'</head><body>{svg_str}</body></html>',
        encoding="utf-8",
    )
    subprocess.run([
        CHROME_BIN, "--headless", "--disable-gpu", "--no-sandbox",
        f"--print-to-pdf={pdf_path.resolve()}",
        "--no-pdf-header-footer",
        f"file://{html_path.resolve()}",
    ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    scale = 2.0 if max(vw, vh) <= 1800 else 1.5
    subprocess.run([
        CHROME_BIN, "--headless", "--disable-gpu", "--no-sandbox", "--hide-scrollbars",
        f"--window-size={vw},{vh}",
        f"--force-device-scale-factor={scale}",
        f"--screenshot={png_path.resolve()}",
        f"file://{html_path.resolve()}",
    ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    html_path.unlink(missing_ok=True)


def main() -> None:
    ap = argparse.ArgumentParser()
    ap.add_argument("--pilot", action="store_true", help="Render ONLY the pilot diagram group first (Giai đoạn 12)")
    ap.add_argument("--clean-old", action="store_true", help="Remove superseded legacy .puml/.pdf files in usecase dirs")
    args = ap.parse_args()

    model = json.loads((ROOT / "docs/diagrams/usecase/model/usecase_model.json").read_text(encoding="utf-8"))

    puml_dir = ROOT / "docs/diagrams/usecase"
    svg_dir = puml_dir / "svg"
    pdf_dir = puml_dir / "pdf"
    png_dir = puml_dir / "png"
    latex_pdf_dir = ROOT / "docs/report/latex_studio/images/r21/usecase"
    for d in (svg_dir, pdf_dir, png_dir, latex_pdf_dir):
        d.mkdir(parents=True, exist_ok=True)

    target_diagrams = [d for d in model["diagrams"] if d.get("pilot")] if args.pilot else model["diagrams"]

    if args.clean_old and not args.pilot:
        valid_slugs = {d["slug"] for d in model["diagrams"]}
        for p in list(puml_dir.glob("*.puml")):
            if p.name != "_style.puml" and p.stem not in valid_slugs:
                p.unlink()
        for p in list(latex_pdf_dir.glob("*.pdf")):
            if p.stem not in valid_slugs:
                p.unlink()

    geom_by_dgm: Dict[str, Dict[str, Any]] = {}
    for dgm in target_diagrams:
        slug = dgm["slug"]
        # 1. PlantUML
        puml_str = build_plantuml(dgm, model)
        (puml_dir / f"{slug}.puml").write_text(puml_str, encoding="utf-8")

        # 2. Vector SVG
        if dgm["view_type"] == "overview":
            svg_str, vw, vh, geom = build_overview_svg(dgm, model)
        else:
            svg_str, vw, vh, geom = build_uc_diagram_svg(dgm, model)
        geom_by_dgm[dgm["id"]] = geom

        svg_path = svg_dir / f"{slug}.svg"
        pdf_path = pdf_dir / f"{slug}.pdf"
        png_path = png_dir / f"{slug}.png"
        svg_path.write_text(svg_str, encoding="utf-8")

        # 3. Chromium Embedded-Noto-Sans Vector PDF + High-Res PNG
        render_svg_to_pdf_and_png(svg_str, vw, vh, pdf_path, png_path)
        (latex_pdf_dir / f"{slug}.pdf").write_bytes(pdf_path.read_bytes())

        ar = vw / vh
        print(f"Built {dgm['id']:6s} ({slug:36s}) | {vw:4d}x{vh:4d} (AR={ar:.2f}) | SVG={svg_path.stat().st_size:6d}B PDF={pdf_path.stat().st_size:7d}B")

    # Save geometry dump for automated geometric validator
    geom_file = ROOT / ("docs/diagrams/usecase/model/geometry_pilot.json" if args.pilot else "docs/diagrams/usecase/model/geometry_all.json")
    geom_file.write_text(json.dumps(geom_by_dgm, ensure_ascii=False, indent=2), encoding="utf-8")

    # 4. StarUML .mdj (full build)
    if not args.pilot:
        mdj = build_staruml_mdj(model, geom_by_dgm)
        mdj_txt = nfc(json.dumps(mdj, ensure_ascii=False, indent=2))
        for target in ("SmartThesis_Final_UseCases.mdj", "UseCases.mdj"):
            out = ROOT / "docs/architecture/uml/current" / target
            out.write_text(mdj_txt, encoding="utf-8")
            print(f"Updated StarUML model: {out} ({len(mdj_txt):,} bytes)")


if __name__ == "__main__":
    main()
