#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis StarUML MDJ -> Publication-Grade SVG, High-Res PNG & Vector PDF Renderer
Renders exact StarUML coordinates (ERDEntityView, ERDColumnView, UMLTextView, ERDRelationshipView.points)
with Crow's Foot notation directly from SmartThesis_Final_ERD.mdj, plus a compact A4-landscape-legible
key-column physical overview specifically for ERD-02_Full_Physical_Model.
"""

import html
import json
import math
import os
import pathlib
import subprocess
import unicodedata
from typing import Dict, List, Tuple, Any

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

DIAGRAM_SLUGS = {
    "ERD-00": ("ERD-00_Conceptual_Overview", "ERD-00_Conceptual_Overview"),
    "ERD-01": ("ERD-01_Global_Logical_Model", "ERD-01_Global_Logical_Model"),
    "ERD-02": ("ERD-02_Full_Physical_Model", "ERD-02_Full_Physical_Model"),
    "DB01:": ("DB01_Identity_Academic", "DB01_Identity_Academic"),
    "DB02:": ("DB02_Topics_Registration", "DB02_Topics_Registration"),
    "DB03:": ("DB03_Submission", "DB03_Submission"),
    "DB04:": ("DB04_Defense_Evaluation", "DB04_Defense_Evaluation"),
    "DB05:": ("DB05_Enterprise", "DB05_Enterprise"),
    "DB06:": ("DB06_Trust_Security", "DB06_Trust_Security"),
    "DB07:": ("DB07_Operations_AI", "DB07_Operations_AI"),
}

ERD02_PRIORITY_COLS = (
    "phase_name",
    "status",
    "state",
    "title",
    "name",
    "full_name",
    "role",
    "type",
    "code",
    "final_score",
    "score",
    "grade_letter",
    "action",
    "queue",
    "job_type",
    "membership_role",
    "council_role",
    "week_number",
    "reason_type",
    "setting_value",
)

ERD02_SUBSYSTEM_LEGEND = [
    ("#F8FAFC", "#475569", "DB01: Định danh & Học vụ (9 bảng)"),
    ("#F0F9FF", "#0369A1", "DB02: Đề tài & Đăng ký (8 bảng)"),
    ("#F0FDF4", "#15803D", "DB03: Tiến độ & Nộp bài (5 bảng)"),
    ("#FEFCE8", "#A16207", "DB04: Bảo vệ & Đánh giá (11 bảng)"),
    ("#FAF5FF", "#7E22CE", "DB05: Thực tập Doanh nghiệp (9 bảng)"),
    ("#FFF1F2", "#BE123C", "DB06: Tin cậy & Pháp lý số (7 bảng)"),
    ("#ECFEFF", "#0E7490", "DB07: Vận hành & AI (8 bảng)"),
]


def nfc(s: Any) -> str:
    return unicodedata.normalize("NFC", str(s))


def font_face_css() -> str:
    faces = [
        ("normal", "400", FONT_REG),
        ("normal", "500", FONT_REG),
        ("normal", "600", FONT_BOLD),
        ("normal", "700", FONT_BOLD),
        ("italic", "400", FONT_ITA),
        ("italic", "500", FONT_ITA),
        ("italic", "600", FONT_BOLD_ITA),
        ("italic", "700", FONT_BOLD_ITA),
    ]
    return " ".join(
        f"@font-face {{ font-family: 'Liberation Sans'; font-style: {st}; font-weight: {wt}; "
        f"src: url('file://{fp}') format('truetype'); }}"
        for st, wt, fp in faces
    )


def draw_crows_foot_svg(
    pt: Tuple[float, float],
    next_pt: Tuple[float, float],
    card: str,
    color: str,
    stroke_w: float = 1.5,
    circle_r: float = 3.5,
    scale: float = 1.0,
) -> str:
    x, y = pt
    nx, ny = next_pt
    dx = nx - x
    dy = ny - y
    # Unit vector pointing outward from entity border along terminal segment
    if abs(dx) >= abs(dy):
        ux = 1.0 if dx >= 0 else -1.0
        uy = 0.0
    else:
        ux = 0.0
        uy = 1.0 if dy >= 0 else -1.0
    # Perpendicular vector
    px, py = -uy, ux

    parts = []
    is_many = "*" in card
    is_zero = "0" in card
    circ_sw = max(1.2, stroke_w - 0.1)

    if is_many:
        bx, by = x + 13.0 * scale * ux, y + 13.0 * scale * uy
        pr = 5.5 * scale
        parts.append(f'<line x1="{bx:.1f}" y1="{by:.1f}" x2="{x + pr*px:.1f}" y2="{y + pr*py:.1f}" stroke="{color}" stroke-width="{stroke_w}"/>')
        parts.append(f'<line x1="{bx:.1f}" y1="{by:.1f}" x2="{x - pr*px:.1f}" y2="{y - pr*py:.1f}" stroke="{color}" stroke-width="{stroke_w}"/>')
        if is_zero:
            cx, cy = x + 16.5 * scale * ux, y + 16.5 * scale * uy
            parts.append(f'<circle cx="{cx:.1f}" cy="{cy:.1f}" r="{circle_r:.1f}" fill="#FFFFFF" stroke="{color}" stroke-width="{circ_sw}"/>')
        else:
            tx, ty = x + 15.0 * scale * ux, y + 15.0 * scale * uy
            tk = 4.8 * scale
            parts.append(f'<line x1="{tx - tk*px:.1f}" y1="{ty - tk*py:.1f}" x2="{tx + tk*px:.1f}" y2="{ty + tk*py:.1f}" stroke="{color}" stroke-width="{stroke_w}"/>')
    else:
        tx, ty = x + 7.5 * scale * ux, y + 7.5 * scale * uy
        tk = 4.8 * scale
        parts.append(f'<line x1="{tx - tk*px:.1f}" y1="{ty - tk*py:.1f}" x2="{tx + tk*px:.1f}" y2="{ty + tk*py:.1f}" stroke="{color}" stroke-width="{stroke_w}"/>')
        if is_zero:
            cx, cy = x + 14.0 * scale * ux, y + 14.0 * scale * uy
            parts.append(f'<circle cx="{cx:.1f}" cy="{cy:.1f}" r="{circle_r:.1f}" fill="#FFFFFF" stroke="{color}" stroke-width="{circ_sw}"/>')
        else:
            t2x, t2y = x + 12.0 * scale * ux, y + 12.0 * scale * uy
            parts.append(f'<line x1="{t2x - tk*px:.1f}" y1="{t2y - tk*py:.1f}" x2="{t2x + tk*px:.1f}" y2="{t2y + tk*py:.1f}" stroke="{color}" stroke-width="{stroke_w}"/>')

    return "\n".join(parts)


def select_erd02_columns(cols: List[Dict[str, Any]]) -> Tuple[List[Dict[str, Any]], int]:
    """Keep all PK/FK/UQ columns plus up to 2 semantic status/title columns; summarize remaining."""
    keys = [c for c in cols if c.get("primaryKey") or c.get("foreignKey") or c.get("unique")]
    non_keys = [c for c in cols if not (c.get("primaryKey") or c.get("foreignKey") or c.get("unique"))]

    cap = min(2, max(0, 6 - len(keys)))
    extra: List[Dict[str, Any]] = []
    if cap > 0 and non_keys:
        for pname in ERD02_PRIORITY_COLS:
            for c in non_keys:
                if len(extra) >= cap:
                    break
                if c not in extra and c.get("name") == pname:
                    extra.append(c)
        for c in non_keys:
            if len(extra) >= cap:
                break
            cname = c.get("name", "")
            if c not in extra and any(k in cname for k in ("status", "title", "name", "role", "score", "state")):
                extra.append(c)
        for c in non_keys:
            if len(extra) >= cap:
                break
            if c not in extra:
                extra.append(c)

    # Preserve canonical column order within shown set
    shown_set = {id(c) for c in keys + extra}
    shown = [c for c in cols if id(c) in shown_set]
    remaining = len(cols) - len(shown)

    # If only 1 column remains, display it directly rather than spending a line on "(+1 cột)"
    if remaining == 1:
        shown = list(cols)
        remaining = 0

    return shown, remaining


def _seg_hits_rect(
    p1: Tuple[float, float],
    p2: Tuple[float, float],
    rect: Tuple[float, float, float, float],
    shrink: float = 1.5,
) -> bool:
    x1, y1 = p1
    x2, y2 = p2
    rx1, ry1, rx2, ry2 = rect[0] + shrink, rect[1] + shrink, rect[2] - shrink, rect[3] - shrink
    if rx1 >= rx2 or ry1 >= ry2:
        return False
    if abs(x1 - x2) < 1e-3:
        if rx1 < x1 < rx2:
            lo, hi = min(y1, y2), max(y1, y2)
            return hi > ry1 and lo < ry2
        return False
    if abs(y1 - y2) < 1e-3:
        if ry1 < y1 < ry2:
            lo, hi = min(x1, x2), max(x1, x2)
            return hi > rx1 and lo < rx2
        return False
    return False


def render_erd02_compact_physical_svg(
    dgm: Dict[str, Any],
    entities: Dict[str, Dict[str, Any]],
    relationships: Dict[str, Dict[str, Any]],
) -> Tuple[str, int, int]:
    """
    A4-landscape-legible physical overview renderer for ERD-02_Full_Physical_Model.
    Displays all 57 tables (PK/FK/UQ + key status/title cols + crisp summary line) and
    all 98 FK relationships via zero-overlap obstacle-free orthogonal corridor routing.
    """
    views = dgm.get("ownedViews", [])
    eviews = [v for v in views if v.get("_type") == "ERDEntityView"]
    rviews = [v for v in views if v.get("_type") == "ERDRelationshipView"]

    # Group entity views into the canonical 7 rows (sorted by original top, then left)
    rows_by_top: Dict[int, List[Dict[str, Any]]] = {}
    for v in eviews:
        rows_by_top.setdefault(int(v["top"]), []).append(v)
    sorted_tops = sorted(rows_by_top.keys())
    grid_rows: List[List[Dict[str, Any]]] = [
        sorted(rows_by_top[t], key=lambda z: int(z["left"])) for t in sorted_tops
    ]
    n_rows = len(grid_rows)
    n_cols = max(len(r) for r in grid_rows)  # 9

    # Typography & box geometry tuned for ~2.00 aspect ratio (A4 landscape 728.5pt x 362.8pt)
    margin_x = 46.0
    box_w = 346.0
    col_gap = 46.0
    row_gap = 56.0
    hdr_h = 34.0
    line_h = 20.5
    pad_b = 10.0

    banner_x = margin_x
    banner_y = 20.0
    banner_h = 72.0
    top_corridor_h = 42.0
    bot_corridor_h = 44.0

    col_x = [margin_x + c * (box_w + col_gap) for c in range(n_cols)]
    vw = int(margin_x * 2 + n_cols * box_w + (n_cols - 1) * col_gap)
    banner_w = vw - 2 * margin_x

    # Precompute visible columns & heights per entity
    ent_layout: Dict[str, Dict[str, Any]] = {}
    row_heights: List[float] = []
    for r_idx, row in enumerate(grid_rows):
        max_h = 0.0
        for c_idx, v in enumerate(row):
            vid = v["_id"]
            eid = v.get("model", {}).get("$ref", "")
            ent = entities.get(eid, {})
            cols = ent.get("columns", [])
            shown, rem = select_erd02_columns(cols)
            n_lines = len(shown) + (1 if rem > 0 else 0)
            bh = hdr_h + n_lines * line_h + pad_b
            max_h = max(max_h, bh)
            ent_layout[vid] = {
                "view": v,
                "ent": ent,
                "name": nfc(ent.get("name", "entity")),
                "fill": v.get("fillColor", "#F8FAFC"),
                "line": v.get("lineColor", "#1E293B"),
                "shown": shown,
                "rem": rem,
                "total_cols": len(cols),
                "row": r_idx,
                "col": c_idx,
                "w": box_w,
                "h": bh,
            }
        row_heights.append(max_h)

    row_y: List[float] = []
    row_y2: List[float] = []
    cur_y = banner_y + banner_h + top_corridor_h
    for r_idx in range(n_rows):
        row_y.append(cur_y)
        row_y2.append(cur_y + row_heights[r_idx])
        cur_y += row_heights[r_idx] + row_gap
    vh = int(row_y2[-1] + bot_corridor_h)

    # Assign exact coordinates to each entity box (top-aligned in row)
    for vid, info in ent_layout.items():
        x1 = col_x[info["col"]]
        y1 = row_y[info["row"]]
        info["x1"] = x1
        info["y1"] = y1
        info["x2"] = x1 + info["w"]
        info["y2"] = y1 + info["h"]

    # Legend rectangle occupies empty slots in Row 6 (cols 4..8)
    leg_x1 = col_x[4]
    leg_x2 = col_x[n_cols - 1] + box_w
    leg_y1 = row_y[-1]
    leg_y2 = row_y2[-1]
    legend_rect = (leg_x1, leg_y1, leg_x2, leg_y2)
    banner_rect = (banner_x, banner_y, banner_x + banner_w, banner_y + banner_h)

    # Open corridor bands:
    # H[0]: between banner and row 0; H[r]: between row r-1 and row r; H[n_rows]: below last row
    h_bands: List[Tuple[float, float]] = [(banner_y + banner_h + 10.0, row_y[0] - 10.0)]
    for r in range(1, n_rows):
        h_bands.append((row_y2[r - 1] + 10.0, row_y[r] - 10.0))
    h_bands.append((row_y2[-1] + 10.0, vh - 10.0))

    # V[0]: left of col 0; V[c]: between col c-1 and col c; V[n_cols]: right of last col
    v_bands: List[Tuple[float, float]] = [(10.0, margin_x - 10.0)]
    for c in range(1, n_cols):
        v_bands.append((col_x[c - 1] + box_w + 9.0, col_x[c] - 9.0))
    v_bands.append((col_x[-1] + box_w + 10.0, vw - 10.0))

    # First pass: plan attachment side & corridor choices for all 98 relationships
    edge_plans: List[Dict[str, Any]] = []
    side_buckets: Dict[Tuple[str, str], List[Tuple[float, int, str]]] = {}
    h_usage: Dict[int, List[int]] = {i: [] for i in range(len(h_bands))}
    v_usage: Dict[int, List[int]] = {i: [] for i in range(len(v_bands))}

    for idx, rv in enumerate(rviews):
        t_vid = rv.get("tail", {}).get("$ref", "")
        h_vid = rv.get("head", {}).get("$ref", "")
        if t_vid not in ent_layout or h_vid not in ent_layout:
            continue
        S = ent_layout[t_vid]
        T = ent_layout[h_vid]
        rid = rv.get("model", {}).get("$ref", "")
        rel = relationships.get(rid, {})
        c1 = rel.get("end1", {}).get("cardinality", "1")
        c2 = rel.get("end2", {}).get("cardinality", "0..*")

        r1, col1 = S["row"], S["col"]
        r2, col2 = T["row"], T["col"]
        plan: Dict[str, Any] = {
            "idx": idx,
            "t_vid": t_vid,
            "h_vid": h_vid,
            "c1": c1,
            "c2": c2,
            "is_hub": (S["name"] in ("users", "registrations") or T["name"] in ("users", "registrations")),
        }

        if r1 == r2 and abs(col1 - col2) == 1:
            plan["mode"] = "adj_h"
            s_side = "right" if col1 < col2 else "left"
            t_side = "left" if col1 < col2 else "right"
            plan["s_side"], plan["t_side"] = s_side, t_side
            side_buckets.setdefault((t_vid, s_side), []).append(((T["y1"] + T["y2"]) / 2.0, idx, "s"))
            side_buckets.setdefault((h_vid, t_side), []).append(((S["y1"] + S["y2"]) / 2.0, idx, "t"))
        elif col1 == col2 and abs(r1 - r2) == 1:
            plan["mode"] = "adj_v"
            s_side = "bottom" if r1 < r2 else "top"
            t_side = "top" if r1 < r2 else "bottom"
            plan["s_side"], plan["t_side"] = s_side, t_side
            side_buckets.setdefault((t_vid, s_side), []).append(((T["x1"] + T["x2"]) / 2.0, idx, "s"))
            side_buckets.setdefault((h_vid, t_side), []).append(((S["x1"] + S["x2"]) / 2.0, idx, "t"))
        elif abs(r1 - r2) == 1:
            plan["mode"] = "z_adj_row"
            h_cor = max(r1, r2)
            s_side = "bottom" if r1 < r2 else "top"
            t_side = "top" if r1 < r2 else "bottom"
            plan["s_side"], plan["t_side"], plan["h_cor"] = s_side, t_side, h_cor
            h_usage[h_cor].append(idx)
            side_buckets.setdefault((t_vid, s_side), []).append(((T["x1"] + T["x2"]) / 2.0, idx, "s"))
            side_buckets.setdefault((h_vid, t_side), []).append(((S["x1"] + S["x2"]) / 2.0, idx, "t"))
        elif r1 == r2:
            plan["mode"] = "u_same_row"
            # Put Row 0 intra-row edges on TOP corridor H[0] to relieve Row 0 bottom hub congestion!
            if r1 == 0:
                h_cor = 0
                s_side = t_side = "top"
            else:
                h_cor = r1 if len(h_usage[r1]) <= len(h_usage[r1 + 1]) else r1 + 1
                s_side = t_side = "top" if h_cor == r1 else "bottom"
            plan["s_side"], plan["t_side"], plan["h_cor"] = s_side, t_side, h_cor
            h_usage[h_cor].append(idx)
            side_buckets.setdefault((t_vid, s_side), []).append(((T["x1"] + T["x2"]) / 2.0, idx, "s"))
            side_buckets.setdefault((h_vid, t_side), []).append(((S["x1"] + S["x2"]) / 2.0, idx, "t"))
        else:
            plan["mode"] = "general"
            if r1 < r2:
                s_side, t_side = "bottom", "top"
                h_src, h_dst = r1 + 1, r2
            else:
                s_side, t_side = "top", "bottom"
                h_src, h_dst = r1, r2 + 1

            # Choose vertical corridor among nearby gaps minimizing distance + congestion
            cands = sorted(set([col1, col1 + 1, col2, col2 + 1]))
            # All general edges travel strictly between H[h_src] and H[h_dst] (both <= H[6]),
            # which is strictly ABOVE the Row 6 legend! So every v_cor in 0..n_cols is obstacle-free.
            mid_c = (col1 + col2 + 1) / 2.0
            best_v = min(cands, key=lambda vc: abs(vc - mid_c) * 1.4 + len(v_usage[vc]) * 0.45)
            plan["s_side"], plan["t_side"] = s_side, t_side
            plan["h_src"], plan["h_dst"], plan["v_cor"] = h_src, h_dst, best_v
            h_usage[h_src].append(idx)
            h_usage[h_dst].append(idx)
            v_usage[best_v].append(idx)
            # Order ports toward chosen vertical corridor
            vx_mid = (v_bands[best_v][0] + v_bands[best_v][1]) / 2.0
            side_buckets.setdefault((t_vid, s_side), []).append((vx_mid, idx, "s"))
            side_buckets.setdefault((h_vid, t_side), []).append((vx_mid, idx, "t"))

        edge_plans.append(plan)

    # Second pass: assign exact spread port coordinates along each side of each box
    port_coords: Dict[Tuple[int, str], Tuple[float, float]] = {}
    for (vid, side), items in side_buckets.items():
        box = ent_layout[vid]
        items.sort(key=lambda z: (z[0], z[1]))
        n = len(items)
        if side in ("top", "bottom"):
            y_edge = box["y1"] if side == "top" else box["y2"]
            span_l = box["x1"] + 16.0
            span_r = box["x2"] - 16.0
            for i, (_, eidx, end_tag) in enumerate(items):
                px = (span_l + span_r) / 2.0 if n == 1 else span_l + i * (span_r - span_l) / (n - 1)
                port_coords[(eidx, end_tag)] = (px, y_edge)
        else:
            x_edge = box["x1"] if side == "left" else box["x2"]
            span_t = box["y1"] + hdr_h + 10.0
            span_b = box["y2"] - 10.0
            for i, (_, eidx, end_tag) in enumerate(items):
                py = (span_t + span_b) / 2.0 if n == 1 else span_t + i * (span_b - span_t) / (n - 1)
                port_coords[(eidx, end_tag)] = (x_edge, py)

    # Track coordinate allocator strictly inside corridor bands (cyclic lanes so zero overflow)
    h_track_slot: Dict[Tuple[int, int], float] = {}
    for h_cor, eidxs in h_usage.items():
        lo, hi = h_bands[h_cor]
        max_lanes = 9
        for k, eidx in enumerate(eidxs):
            lane = k % max_lanes
            denom = max(1, min(len(eidxs), max_lanes) - 1)
            y_val = (lo + hi) / 2.0 if len(eidxs) == 1 else lo + lane * (hi - lo) / denom
            h_track_slot[(h_cor, eidx)] = y_val

    v_track_slot: Dict[Tuple[int, int], float] = {}
    for v_cor, eidxs in v_usage.items():
        lo, hi = v_bands[v_cor]
        max_lanes = 7
        for k, eidx in enumerate(eidxs):
            lane = k % max_lanes
            denom = max(1, min(len(eidxs), max_lanes) - 1)
            x_val = (lo + hi) / 2.0 if len(eidxs) == 1 else lo + lane * (hi - lo) / denom
            v_track_slot[(v_cor, eidx)] = x_val

    # Third pass: assemble orthogonal polylines & verify ZERO collisions against ALL boxes/legend/banner
    routed_edges: List[Dict[str, Any]] = []
    all_box_rects = {vid: (b["x1"], b["y1"], b["x2"], b["y2"]) for vid, b in ent_layout.items()}

    for plan in edge_plans:
        eidx = plan["idx"]
        p_s = port_coords[(eidx, "s")]
        p_t = port_coords[(eidx, "t")]
        mode = plan["mode"]
        if mode == "adj_h":
            # Align horizontal line cleanly inside overlap of both boxes
            S = ent_layout[plan["t_vid"]]
            T = ent_layout[plan["h_vid"]]
            y_lo = max(S["y1"], T["y1"]) + hdr_h + 8.0
            y_hi = min(S["y2"], T["y2"]) - 8.0
            ymid = max(y_lo, min(y_hi, (p_s[1] + p_t[1]) / 2.0))
            pts = [(p_s[0], ymid), (p_t[0], ymid)]
        elif mode == "adj_v":
            xmid = (p_s[0] + p_t[0]) / 2.0
            pts = [(xmid, p_s[1]), (xmid, p_t[1])]
        elif mode in ("z_adj_row", "u_same_row"):
            yt = h_track_slot[(plan["h_cor"], eidx)]
            pts = [p_s, (p_s[0], yt), (p_t[0], yt), p_t]
        else:
            ys = h_track_slot[(plan["h_src"], eidx)]
            yd = h_track_slot[(plan["h_dst"], eidx)]
            xv = v_track_slot[(plan["v_cor"], eidx)]
            pts = [p_s, (p_s[0], ys), (xv, ys), (xv, yd), (p_t[0], yd), p_t]

        # Strict geometric invariant check: ZERO edge-through-box / banner / legend crossings
        for k in range(len(pts) - 1):
            a, b = pts[k], pts[k + 1]
            if _seg_hits_rect(a, b, banner_rect, shrink=1.0):
                raise AssertionError(f"ERD-02 edge {eidx} intersects banner")
            if _seg_hits_rect(a, b, legend_rect, shrink=1.0):
                raise AssertionError(f"ERD-02 edge {eidx} intersects legend")
            for vid, rect in all_box_rects.items():
                if vid in (plan["t_vid"], plan["h_vid"]):
                    continue
                if _seg_hits_rect(a, b, rect, shrink=1.5):
                    raise AssertionError(f"ERD-02 edge {eidx} cuts through entity {ent_layout[vid]['name']}")

        plan["pts"] = pts
        routed_edges.append(plan)

    # Verify zero box-box overlaps
    vids = list(all_box_rects.keys())
    for i in range(len(vids)):
        r1 = all_box_rects[vids[i]]
        for j in range(i + 1, len(vids)):
            r2 = all_box_rects[vids[j]]
            if not (r1[2] <= r2[0] or r2[2] <= r1[0] or r1[3] <= r2[1] or r2[3] <= r1[1]):
                raise AssertionError(f"ERD-02 entity overlap: {vids[i]} vs {vids[j]}")

    # Render SVG
    ff_css = font_face_css()
    svg: List[str] = [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {vw} {vh}" width="{vw}" height="{vh}" '
        f'style="background:#FFFFFF; font-family:\'Liberation Sans\',\'Noto Sans\',sans-serif;">',
        f'<defs><style>{ff_css} text {{ font-family: \'Liberation Sans\', \'Noto Sans\', sans-serif; }}</style></defs>',
        f'<rect x="0" y="0" width="{vw}" height="{vh}" fill="#FFFFFF"/>',
    ]

    # 1. Draw FK relationships (long hub routes slightly softer so entities & text remain razor-sharp)
    for plan in sorted(routed_edges, key=lambda p: (0 if p["is_hub"] else 1)):
        pts = plan["pts"]
        p_attr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
        if plan["is_hub"]:
            lcol = "#94A3B8"
            cf_col = "#475569"
            sw = 1.25
        else:
            lcol = "#475569"
            cf_col = "#334155"
            sw = 1.45
        svg.append(f'<polyline points="{p_attr}" fill="none" stroke="{lcol}" stroke-width="{sw}" stroke-linejoin="miter"/>')
        svg.append(draw_crows_foot_svg(pts[0], pts[1], plan["c1"], cf_col, stroke_w=1.35, circle_r=3.0, scale=0.82))
        svg.append(draw_crows_foot_svg(pts[-1], pts[-2], plan["c2"], cf_col, stroke_w=1.35, circle_r=3.0, scale=0.82))

    # 2. Title banner
    svg.append(
        f'<rect x="{banner_x:.1f}" y="{banner_y:.1f}" width="{banner_w:.1f}" height="{banner_h:.1f}" '
        f'rx="6" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1.6"/>'
    )
    svg.append(
        f'<text x="{banner_x + 22:.1f}" y="{banner_y + 31:.1f}" font-size="23" font-weight="700" fill="#0F172A">'
        f'{html.escape(nfc("SMART-THESIS — ERD-02: MÔ HÌNH VẬT LÝ TOÀN CỤC (57 BẢNG · 545 CỘT · 98 LIÊN KẾT KHÓA NGOẠI)"))}</text>'
    )
    svg.append(
        f'<text x="{banner_x + 22:.1f}" y="{banner_y + 57:.1f}" font-size="16" font-weight="400" fill="#334155">'
        f'{html.escape(nfc("Hiển thị toàn bộ khóa PK/FK/UQ và thuộc tính đại diện từng bảng; danh sách đầy đủ 545 cột vật lý xem Phụ lục A.5 và 7 sơ đồ phân hệ DB01–DB07."))}</text>'
    )

    # 3. Entity boxes & key columns
    for vid, info in ent_layout.items():
        x, y, w, h = info["x1"], info["y1"], info["w"], info["h"]
        fill, line = info["fill"], info["line"]
        tname = info["name"]
        shown = info["shown"]
        rem = info["rem"]

        svg.append(f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" rx="4" fill="#FFFFFF" stroke="{line}" stroke-width="1.9"/>')
        svg.append(f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{hdr_h:.1f}" rx="4" fill="{fill}" stroke="{line}" stroke-width="1.6"/>')
        title_fs = 16.5 if len(tname) <= 24 else 15.5
        svg.append(
            f'<text x="{x + w / 2:.1f}" y="{y + 23.0:.1f}" text-anchor="middle" font-size="{title_fs}" font-weight="700" fill="#0F172A">'
            f'{html.escape(tname)}</text>'
        )

        for c_idx, col in enumerate(shown):
            cy = y + hdr_h + 17.0 + c_idx * line_h
            cname = nfc(col.get("name", ""))
            ctype = nfc(col.get("type", ""))
            clen = col.get("length", 0)
            ctype_full = f"{ctype}({clen})" if (clen and str(clen) != "0") else str(ctype)

            badges = []
            if col.get("primaryKey"):
                badges.append("PK")
            if col.get("foreignKey"):
                badges.append("FK")
            if col.get("unique") and not col.get("primaryKey"):
                badges.append("UQ")
            badge_str = ",".join(badges)
            b_color = "#B91C1C" if "PK" in badges else ("#1D4ED8" if "FK" in badges else "#64748B")

            if badge_str:
                svg.append(
                    f'<text x="{x + 8:.1f}" y="{cy:.1f}" font-size="12.5" font-weight="700" fill="{b_color}">'
                    f'{html.escape(badge_str)}</text>'
                )

            cweight = "700" if col.get("primaryKey") else "400"
            total_chars = len(cname) + len(ctype_full)
            name_fs = 14.5 if total_chars <= 27 else 13.2
            type_fs = 13.0 if total_chars <= 27 else 11.8
            name_x = x + 58.0 if badge_str else x + 12.0
            svg.append(
                f'<text x="{name_x:.1f}" y="{cy:.1f}" font-size="{name_fs}" font-weight="{cweight}" fill="#0F172A">'
                f'{html.escape(cname)}</text>'
            )
            svg.append(
                f'<text x="{x + w - 9:.1f}" y="{cy:.1f}" text-anchor="end" font-size="{type_fs}" fill="#475569">'
                f'{html.escape(ctype_full)}</text>'
            )

        if rem > 0:
            cy = y + hdr_h + 17.0 + len(shown) * line_h
            summary = nfc(f"... (+{rem} cột, xem Phụ lục A.5)")
            svg.append(
                f'<text x="{x + 12:.1f}" y="{cy:.1f}" font-size="13.5" font-style="italic" fill="#475569">'
                f'{html.escape(summary)}</text>'
            )

    # 4. Crisp Subsystem & Notation Legend in open Row 6 space (cols 4..8)
    lw = leg_x2 - leg_x1
    lh = leg_y2 - leg_y1
    svg.append(
        f'<rect x="{leg_x1:.1f}" y="{leg_y1:.1f}" width="{lw:.1f}" height="{lh:.1f}" '
        f'rx="6" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1.6"/>'
    )
    svg.append(
        f'<text x="{leg_x1 + 22:.1f}" y="{leg_y1 + 28:.1f}" font-size="17" font-weight="700" fill="#0F172A">'
        f'{html.escape(nfc("CHÚ GIẢI 7 PHÂN HỆ CƠ SỞ DỮ LIỆU (57 BẢNG LÕI) VÀ KÝ HIỆU KHÓA"))}</text>'
    )
    svg.append(
        f'<line x1="{leg_x1 + 18:.1f}" y1="{leg_y1 + 38:.1f}" x2="{leg_x2 - 18:.1f}" y2="{leg_y1 + 38:.1f}" stroke="#CBD5E1" stroke-width="1.2"/>'
    )

    # 2 rows x 4 columns of subsystem swatches + notation guide
    col_step = (lw - 44.0) / 4.0
    for idx, (sw_fill, sw_stroke, sw_lbl) in enumerate(ERD02_SUBSYSTEM_LEGEND):
        rr, cc = divmod(idx, 4)
        sx = leg_x1 + 22.0 + cc * col_step
        sy = leg_y1 + 52.0 + rr * 34.0
        svg.append(f'<rect x="{sx:.1f}" y="{sy:.1f}" width="22" height="18" rx="3" fill="{sw_fill}" stroke="{sw_stroke}" stroke-width="1.8"/>')
        svg.append(
            f'<text x="{sx + 30:.1f}" y="{sy + 14:.1f}" font-size="14.5" font-weight="600" fill="#1E293B">'
            f'{html.escape(nfc(sw_lbl))}</text>'
        )

    # 8th slot (row 1, col 3): PK / FK / UQ key legend
    kx = leg_x1 + 22.0 + 3 * col_step
    ky = leg_y1 + 52.0 + 34.0
    svg.append(f'<text x="{kx:.1f}" y="{ky + 14:.1f}" font-size="14.5" font-weight="700" fill="#B91C1C">PK</text>')
    svg.append(f'<text x="{kx + 26:.1f}" y="{ky + 14:.1f}" font-size="14" fill="#334155">Khóa chính · </text>')
    svg.append(f'<text x="{kx + 122:.1f}" y="{ky + 14:.1f}" font-size="14.5" font-weight="700" fill="#1D4ED8">FK</text>')
    svg.append(f'<text x="{kx + 146:.1f}" y="{ky + 14:.1f}" font-size="14" fill="#334155">Khóa ngoại · </text>')
    svg.append(f'<text x="{kx + 244:.1f}" y="{ky + 14:.1f}" font-size="14.5" font-weight="700" fill="#64748B">UQ</text>')
    svg.append(f'<text x="{kx + 271:.1f}" y="{ky + 14:.1f}" font-size="14" fill="#334155">Duy nhất</text>')

    svg.append(
        f'<text x="{leg_x1 + 22:.1f}" y="{leg_y2 - 14:.1f}" font-size="14" font-style="italic" fill="#475569">'
        f'{html.escape(nfc("Ký pháp Crow’s Foot chuẩn IE (1, 0..1, 1..*, 0..*); tuyến mờ biểu diễn liên kết tới bảng trung tâm users/registrations để tối ưu độ rõ nét."))}</text>'
    )

    svg.append("</svg>")
    return nfc("\n".join(svg)), vw, vh


def render_diagram_to_svg(dgm: Dict[str, Any], entities: Dict[str, Dict[str, Any]],
                          relationships: Dict[str, Dict[str, Any]]) -> Tuple[str, int, int]:
    if dgm.get("name", "").startswith("ERD-02"):
        return render_erd02_compact_physical_svg(dgm, entities, relationships)

    views = dgm.get("ownedViews", [])
    min_x, min_y = 10**9, 10**9
    max_x, max_y = 0, 0
    min_non_text_y = 10**9

    for v in views:
        vtype = v.get("_type")
        if vtype in ("ERDEntityView", "UMLTextView"):
            x1, y1 = int(v["left"]), int(v["top"])
            x2, y2 = x1 + int(v["width"]), y1 + int(v["height"])
            min_x, min_y = min(min_x, x1), min(min_y, y1)
            max_x, max_y = max(max_x, x2), max(max_y, y2)
            if vtype == "ERDEntityView":
                min_non_text_y = min(min_non_text_y, y1)
        elif vtype == "ERDRelationshipView":
            for tok in v.get("points", "").split(";"):
                if ":" in tok:
                    px, py = [int(float(c)) for c in tok.split(":")]
                    min_x, min_y = min(min_x, px), min(min_y, py)
                    max_x, max_y = max(max_x, px), max(max_y, py)
                    min_non_text_y = min(min_non_text_y, py)

    pad = 45
    vx = max(0, min_x - pad)
    vy = max(0, min_y - pad)
    vw = (max_x - vx) + pad
    vh = (max_y - vy) + pad

    is_global = vw > 4000
    line_sw = 2.0 if is_global else 1.45
    cf_sw = 2.0 if is_global else 1.5
    cf_r = 4.5 if is_global else 3.5
    box_sw = 2.2 if is_global else 1.7
    hdr_sw = 1.8 if is_global else 1.4

    ff_css = font_face_css()
    svg = [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vx} {vy} {vw} {vh}" width="{vw}" height="{vh}" '
        f'style="background:#FFFFFF; font-family:\'Liberation Sans\',\'Noto Sans\',sans-serif;">',
        f'<defs><style>{ff_css} text {{ font-family: \'Liberation Sans\', \'Noto Sans\', sans-serif; }}</style></defs>',
        f'<rect x="{vx}" y="{vy}" width="{vw}" height="{vh}" fill="#FFFFFF"/>',
    ]

    # 1. Draw relationship polylines & Crow's Foot markers first (cleanly meeting borders)
    for v in views:
        if v.get("_type") != "ERDRelationshipView":
            continue
        rid = v.get("model", {}).get("$ref", "")
        rel = relationships.get(rid, {})
        c1 = rel.get("end1", {}).get("cardinality", "1")
        c2 = rel.get("end2", {}).get("cardinality", "0..*")
        lcol = v.get("lineColor", "#334155")
        pts = []
        for tok in v.get("points", "").split(";"):
            if ":" in tok:
                px, py = [int(float(c)) for c in tok.split(":")]
                pts.append((px, py))
        if len(pts) < 2:
            continue
        p_attr = " ".join(f"{x},{y}" for x, y in pts)
        svg.append(f'<polyline points="{p_attr}" fill="none" stroke="{lcol}" stroke-width="{line_sw}" stroke-linejoin="miter"/>')
        svg.append(draw_crows_foot_svg(pts[0], pts[1], c1, lcol, stroke_w=cf_sw, circle_r=cf_r))
        svg.append(draw_crows_foot_svg(pts[-1], pts[-2], c2, lcol, stroke_w=cf_sw, circle_r=cf_r))

    # 2. Draw text banners
    for v in views:
        if v.get("_type") != "UMLTextView" or not v.get("visible", True):
            continue
        x, y, w, h = int(v["left"]), int(v["top"]), int(v["width"]), int(v["height"])
        lines = nfc(v.get("text", "")).splitlines()
        can_expand = is_global and (y + 82 < min_non_text_y - 16) and (x + max(w, 2250) <= vx + vw - pad)
        draw_w = max(w, 2250) if can_expand else w
        draw_h = max(h, 78) if can_expand else h
        svg.append(f'<rect x="{x}" y="{y}" width="{draw_w}" height="{draw_h}" rx="4" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="{1.4 if can_expand else 1}"/>')
        for idx, line in enumerate(lines):
            if can_expand:
                fsize = 26 if idx == 0 else 18
                ty = y + 32 + idx * 28
                tx = x + 20
            else:
                fsize = 15 if idx == 0 else 12
                ty = y + 20 + idx * 19
                tx = x + 14
            fweight = "700" if idx == 0 else "500"
            fcolor = "#0F172A" if idx == 0 else "#475569"
            svg.append(
                f'<text x="{tx}" y="{ty}" font-size="{fsize}" font-weight="{fweight}" fill="{fcolor}">'
                f'{html.escape(line)}</text>'
            )

    # 3. Draw entity boxes & columns
    for v in views:
        if v.get("_type") != "ERDEntityView":
            continue
        x, y, w, h = int(v["left"]), int(v["top"]), int(v["width"]), int(v["height"])
        fill = v.get("fillColor", "#F8FAFC")
        line = v.get("lineColor", "#1E293B")
        suppress = bool(v.get("suppressColumns", False))
        eid = v.get("model", {}).get("$ref", "")
        ent = entities.get(eid, {})
        tname = nfc(ent.get("name", "entity"))
        cols = ent.get("columns", [])

        svg.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="3" fill="#FFFFFF" stroke="{line}" stroke-width="{box_sw}"/>')
        hdr_h = h if suppress else 28
        svg.append(f'<rect x="{x}" y="{y}" width="{w}" height="{hdr_h}" rx="3" fill="{fill}" stroke="{line}" stroke-width="{hdr_sw}"/>')
        if suppress and is_global:
            ent_fs = min(22, max(14, int((w - 22) / (max(len(tname), 1) * 0.62))))
            ent_fs = min(ent_fs, max(14, int(h * 0.40)))
            svg.append(
                f'<text x="{x + w / 2:.1f}" y="{y + h / 2:.1f}" text-anchor="middle" dominant-baseline="central" '
                f'font-size="{ent_fs}" font-weight="700" fill="#0F172A">'
                f'{html.escape(tname)}</text>'
            )
        else:
            ty = (y + h // 2 + 5) if suppress else (y + 19)
            svg.append(
                f'<text x="{x + w // 2}" y="{ty}" text-anchor="middle" font-size="13" font-weight="700" fill="#0F172A">'
                f'{html.escape(tname)}</text>'
            )

        if not suppress:
            for idx, col in enumerate(cols):
                cy = y + 28 + 16 + idx * 16
                cname = nfc(col.get("name", ""))
                ctype = nfc(col.get("type", ""))
                clen = col.get("length", 0)
                if clen and str(clen) != "0":
                    ctype_full = f"{ctype}({clen})"
                else:
                    ctype_full = str(ctype)

                badges = []
                if col.get("primaryKey"):
                    badges.append("PK")
                if col.get("foreignKey"):
                    badges.append("FK")
                if col.get("unique") and not col.get("primaryKey"):
                    badges.append("UQ")
                badge_str = ",".join(badges)
                b_color = "#B91C1C" if "PK" in badges else ("#1D4ED8" if "FK" in badges else "#64748B")

                if badge_str:
                    svg.append(
                        f'<text x="{x + 8}" y="{cy}" font-size="10.5" font-weight="700" fill="{b_color}">'
                        f'{html.escape(badge_str)}</text>'
                    )
                cweight = "700" if col.get("primaryKey") else "400"
                svg.append(
                    f'<text x="{x + 54}" y="{cy}" font-size="11.5" font-weight="{cweight}" fill="#0F172A">'
                    f'{html.escape(cname)}</text>'
                )
                svg.append(
                    f'<text x="{x + w - 10}" y="{cy}" text-anchor="end" font-size="11" fill="#475569">'
                    f'{html.escape(ctype_full)}</text>'
                )

    svg.append("</svg>")
    return nfc("\n".join(svg)), vw, vh


def main() -> None:
    mdj_path = ROOT / "docs/architecture/uml/current/SmartThesis_Final_ERD.mdj"
    data = json.loads(mdj_path.read_text(encoding="utf-8"))
    model = [e for e in data["ownedElements"] if e.get("_type") == "ERDDataModel"][0]

    entities = {}
    relationships = {}
    for elem in model["ownedElements"]:
        if elem.get("_type") == "ERDEntity":
            entities[elem["_id"]] = elem
            for sub in elem.get("ownedElements", []):
                if sub.get("_type") == "ERDRelationship":
                    relationships[sub["_id"]] = sub

    diagrams = [e for e in model["ownedElements"] if e.get("_type") == "ERDDiagram"]

    svg_dir = ROOT / "docs/diagrams/erd/svg"
    png_dir = ROOT / "docs/diagrams/erd/png"
    pdf_dir = ROOT / "docs/diagrams/erd/pdf"
    latex_pdf_dir = ROOT / "docs/report/latex_studio/images/r21/erd"
    for d in (svg_dir, png_dir, pdf_dir, latex_pdf_dir):
        d.mkdir(parents=True, exist_ok=True)

    ff_css = font_face_css()

    for dgm in diagrams:
        dname = dgm.get("name", "")
        slug = None
        latex_slug = None
        for prefix, (s, ls) in DIAGRAM_SLUGS.items():
            if dname.startswith(prefix):
                slug = s
                latex_slug = ls
                break
        if not slug:
            continue

        svg_str, vw, vh = render_diagram_to_svg(dgm, entities, relationships)
        svg_path = svg_dir / f"{slug}.svg"
        svg_path.write_text(svg_str, encoding="utf-8")

        png_path = png_dir / f"{slug}.png"
        pdf_path = pdf_dir / f"{slug}.pdf"

        pdf_html = pathlib.Path(f"/tmp/{slug}_pdf.html")
        png_html = pathlib.Path(f"/tmp/{slug}_png.html")

        pdf_html.write_text(
            f'<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
            f'<style>{ff_css} @page {{ size: {vw}px {vh}px; margin: 0; }} '
            f'* {{ box-sizing: border-box; }} '
            f'html, body {{ margin: 0; padding: 0; background: #fff; width: {vw}px; height: {vh}px; overflow: hidden; font-family: \'Liberation Sans\', \'Noto Sans\', sans-serif; }} '
            f'svg {{ display: block; width: {vw}px; height: {vh}px; }}</style>'
            f'</head><body>{svg_str}</body></html>',
            encoding="utf-8",
        )

        if os.path.exists(CHROME_BIN):
            # 1. Exact 1:1 unscaled vector PDF render with no browser header/footer
            subprocess.run(
                [
                    CHROME_BIN, "--headless", "--disable-gpu", "--no-sandbox",
                    f"--print-to-pdf={pdf_path.resolve()}",
                    "--no-pdf-header-footer",
                    f"file://{pdf_html.resolve()}",
                ],
                check=True,
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
            )

            # 2. Capped PNG screenshot render (scale only for >3800px canvases)
            max_dim = max(vw, vh)
            scale = min(1.0, 3800.0 / max_dim) if max_dim > 3800 else 1.0
            win_w = max(800, int(math.ceil(vw * scale)))
            win_h = max(600, int(math.ceil(vh * scale)))
            if scale < 1.0:
                png_html.write_text(
                    f'<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
                    f'<style>{ff_css} html, body {{ margin: 0; padding: 0; background: #fff; width: {win_w}px; height: {win_h}px; overflow: hidden; font-family: \'Liberation Sans\', \'Noto Sans\', sans-serif; }}</style>'
                    f'</head><body><div style="transform:scale({scale:.6f});transform-origin:0 0;width:{vw}px;height:{vh}px;">'
                    f'{svg_str}</div></body></html>',
                    encoding="utf-8",
                )
                png_target = png_html
            else:
                png_target = pdf_html

            subprocess.run(
                [
                    CHROME_BIN, "--headless", "--disable-gpu", "--no-sandbox", "--hide-scrollbars",
                    f"--window-size={win_w},{win_h}",
                    f"--screenshot={png_path.resolve()}",
                    f"file://{png_target.resolve()}",
                ],
                check=True,
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
            )
            if latex_slug:
                (latex_pdf_dir / f"{latex_slug}.pdf").write_bytes(pdf_path.read_bytes())

        pdf_html.unlink(missing_ok=True)
        png_html.unlink(missing_ok=True)
        print(f"Rendered {slug}: {vw}x{vh} (AR={vw/vh:.2f}) | SVG ({svg_path.stat().st_size:,} B), PNG ({png_path.stat().st_size:,} B), PDF ({pdf_path.stat().st_size:,} B)")


if __name__ == "__main__":
    main()
