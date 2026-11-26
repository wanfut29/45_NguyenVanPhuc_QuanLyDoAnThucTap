#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis Canonical Class Diagram Multi-Format Builder (OMG UML 2.5.1)
Single Source of Truth: docs/diagrams/class/model/class_model.json
Outputs:
  1. Shared PlantUML style (_style.puml) + 14 editable CL*.puml files (UTF-8 NFC)
  2. Publication-grade Monochrome Vector SVG (Noto Sans, ZERO footer watermark)
  3. Headless Chromium Vector PDF (docs/diagrams/class/pdf/ + latex_studio/images/r21/class/) & PNG
  4. Editable StarUML (.mdj): SmartThesis_Final_Classes.mdj & Classes.mdj
  5. Geometry dump (docs/diagrams/class/model/geometry_all.json)
"""

import hashlib
import html
import json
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
    return unicodedata.normalize("NFC", str(s))


def uid_hash(seed: str) -> str:
    return "STCL_" + hashlib.sha1(seed.encode("utf-8")).hexdigest()[:16].upper()


def est_text_w(text: str, font_size: float) -> float:
    w = 0.0
    for ch in text:
        if ch in " ilI1.,:;!'|()[]<>":
            w += 0.35
        elif ch in "mwMW@%_":
            w += 0.85
        elif ch.isupper():
            w += 0.67
        else:
            w += 0.55
    return w * font_size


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
        '    <marker id="hollow-tri" viewBox="0 0 14 14" refX="13" refY="7" markerWidth="11" markerHeight="11" orient="auto-start-reverse">',
        '      <polygon points="1,1 13,7 1,13" fill="#FFFFFF" stroke="#111827" stroke-width="1.4" stroke-linejoin="round"/>',
        "    </marker>",
        "  </defs>",
        f'  <rect x="0" y="0" width="{vw}" height="{vh}" fill="#FFFFFF"/>',
    ]


# ---------------------------------------------------------------------------
# RENDERER 1: CL00_Domain (Bounded Contexts Overview — Zero-Collision Routing)
# ---------------------------------------------------------------------------
def build_cl00_svg(dgm: Dict[str, Any]) -> Tuple[str, int, int, Dict[str, Any]]:
    # Organize explicitly into clean grid coordinates
    outer_l = 24.0
    card_w = 248.0
    col_gap = 18.0
    grid_w = 4 * card_w + 3 * col_gap  # 1046 px
    tier_pad_x = 18.0
    tier_l = outer_l
    tier_r = tier_l + tier_pad_x * 2 + grid_w  # 1106 px
    right_corridor_pad = 112.0  # Reserve generous open right corridor for Legacy -> RegistrationBridge arrows
    vw = int(tier_r + right_corridor_pad + 20)

    geom: Dict[str, Any] = {"width": vw, "height": 0, "nodes": {}, "edges": [], "labels": [], "title_box": {}}
    svg_body: List[str] = []

    title_txt = dgm["title"]
    tw_box = {"x1": outer_l, "y1": 12.0, "x2": tier_r, "y2": 40.0}
    geom["title_box"] = tw_box
    svg_body.append(
        f'  <text x="{(tier_l + tier_r) / 2:.1f}" y="31.0" text-anchor="middle" '
        f'font-size="14.2" font-weight="700">{html.escape(title_txt)}</text>'
    )

    def mod_card_h(bridges: List[str]) -> float:
        return 42.0 + len(bridges) * 25.0 + 10.0

    tiers_by_id = {t["id"]: t for t in dgm["tiers"]}
    mod_boxes: Dict[str, Dict[str, float]] = {}
    bridge_boxes: Dict[str, Dict[str, float]] = {}

    def draw_mod_card(m: Dict[str, Any], x1: float, y1: float, w: float, h: float, is_legacy: bool = False) -> None:
        mname = m["module"]
        border = ' stroke-dasharray="5,3"' if is_legacy else ""
        fill = "#F8FAFC" if is_legacy else "#FFFFFF"
        svg_body.append(f'  <rect x="{x1:.1f}" y="{y1:.1f}" width="{w:.1f}" height="{h:.1f}" rx="4" fill="{fill}" stroke="#111827" stroke-width="1.35"{border}/>')
        hdr = f"{mname} ({m['decls']})" if not is_legacy else f"{mname} ({m['decls']} lớp)"
        svg_body.append(f'  <text x="{x1 + w/2:.1f}" y="{y1 + 19:.1f}" text-anchor="middle" font-size="11.2" font-weight="700">{html.escape(hdr)}</text>')
        svg_body.append(f'  <line x1="{x1:.1f}" y1="{y1 + 27:.1f}" x2="{x1 + w:.1f}" y2="{y1 + 27:.1f}" stroke="#CBD5E1" stroke-width="0.9"/>')
        py = y1 + 35.0
        for b in m["bridges"]:
            pw = w - 16.0
            px = x1 + 8.0
            ph = 21.0
            svg_body.append(f'  <rect x="{px:.1f}" y="{py:.1f}" width="{pw:.1f}" height="{ph:.1f}" rx="2.5" fill="#FFFFFF" stroke="#475569" stroke-width="1.0"/>')
            svg_body.append(f'  <text x="{px + pw/2:.1f}" y="{py + 14.0:.1f}" text-anchor="middle" font-size="9.8" font-weight="600">{html.escape(b)}</text>')
            bridge_boxes[b] = {"x1": px, "y1": py, "x2": px + pw, "y2": py + ph}
            py += 25.0
        mod_boxes[mname] = {"x1": x1, "y1": y1, "x2": x1 + w, "y2": y1 + h}
        geom["nodes"][mname] = mod_boxes[mname]

    cur_y = 54.0

    # --- TIER 1: CORE (8 modules arranged in 4 cols x 2 rows) ---
    # Row 0: Identity, Academic, Topics, SupervisionSupport
    # Row 1: Submission, Defense, Evaluation, Registration (rightmost so LEGACY arrows hit it cleanly!)
    core = tiers_by_id["CORE"]
    core_by_name = {m["module"]: m for m in core["modules"]}
    row0_mods = [core_by_name[n] for n in ("Identity", "Academic", "Topics", "SupervisionSupport")]
    row1_mods = [core_by_name[n] for n in ("Submission", "Defense", "Evaluation", "Registration")]
    h_r0 = max(mod_card_h(m["bridges"]) for m in row0_mods)
    h_r1 = max(mod_card_h(m["bridges"]) for m in row1_mods)
    core_top = cur_y
    core_h = 34.0 + h_r0 + 14.0 + h_r1 + 14.0
    svg_body.append(f'  <rect x="{tier_l:.1f}" y="{core_top:.1f}" width="{tier_r - tier_l:.1f}" height="{core_h:.1f}" rx="6" fill="#FFFFFF" stroke="#111827" stroke-width="1.45"/>')
    svg_body.append(f'  <text x="{tier_l + 14:.1f}" y="{core_top + 21:.1f}" font-size="11.5" font-weight="700">{html.escape(core["title"])}</text>')
    for c_idx, m in enumerate(row0_mods):
        cx1 = tier_l + tier_pad_x + c_idx * (card_w + col_gap)
        draw_mod_card(m, cx1, core_top + 32.0, card_w, h_r0)
    for c_idx, m in enumerate(row1_mods):
        cx1 = tier_l + tier_pad_x + c_idx * (card_w + col_gap)
        draw_mod_card(m, cx1, core_top + 32.0 + h_r0 + 14.0, card_w, h_r1)
    geom["nodes"]["TIER_CORE_HDR"] = {"x1": tier_l + 10, "y1": core_top + 4, "x2": tier_l + 520, "y2": core_top + 28}
    cur_y = core_top + core_h + 18.0

    # --- TIER 2 (Side by Side): PROFILE (Left 2 cols) & TRUST (Right 2 cols) ---
    prof = tiers_by_id["PROFILE"]
    trust = tiers_by_id["TRUST"]
    half_gap = 68.0
    half_w = (tier_r - tier_l - half_gap) / 2.0
    h_pt = max(mod_card_h(prof["modules"][0]["bridges"]), mod_card_h(trust["modules"][0]["bridges"])) + 46.0

    # Left: Profile
    svg_body.append(f'  <rect x="{tier_l:.1f}" y="{cur_y:.1f}" width="{half_w:.1f}" height="{h_pt:.1f}" rx="6" fill="#FFFFFF" stroke="#111827" stroke-width="1.4"/>')
    svg_body.append(f'  <text x="{tier_l + 14:.1f}" y="{cur_y + 20:.1f}" font-size="11.0" font-weight="700">{html.escape(prof["title"])}</text>')
    draw_mod_card(prof["modules"][0], tier_l + 16.0, cur_y + 30.0, half_w - 32.0, h_pt - 42.0)

    # Right: Trust
    tr_x1 = tier_l + half_w + half_gap
    svg_body.append(f'  <rect x="{tr_x1:.1f}" y="{cur_y:.1f}" width="{half_w:.1f}" height="{h_pt:.1f}" rx="6" fill="#FFFFFF" stroke="#111827" stroke-width="1.4"/>')
    svg_body.append(f'  <text x="{tr_x1 + 14:.1f}" y="{cur_y + 20:.1f}" font-size="11.0" font-weight="700">{html.escape(trust["title"])}</text>')
    draw_mod_card(trust["modules"][0], tr_x1 + 16.0, cur_y + 30.0, half_w - 32.0, h_pt - 42.0)
    cur_y += h_pt + 18.0

    # --- TIER 3: ADVISORY (Intelligence left + Ddss right) ---
    adv = tiers_by_id["ADVISORY"]
    intel_m, ddss_m = adv["modules"][0], adv["modules"][1]
    h_adv_card = max(mod_card_h(intel_m["bridges"]), mod_card_h(ddss_m["bridges"]))
    adv_h = 34.0 + h_adv_card + 12.0
    adv_w_card = (grid_w - col_gap) / 2.0
    svg_body.append(f'  <rect x="{tier_l:.1f}" y="{cur_y:.1f}" width="{tier_r - tier_l:.1f}" height="{adv_h:.1f}" rx="6" fill="#FFFFFF" stroke="#111827" stroke-width="1.4"/>')
    svg_body.append(f'  <text x="{tier_l + 14:.1f}" y="{cur_y + 21:.1f}" font-size="11.2" font-weight="700">{html.escape(adv["title"])}</text>')
    draw_mod_card(intel_m, tier_l + tier_pad_x, cur_y + 32.0, adv_w_card, h_adv_card)
    draw_mod_card(ddss_m, tier_l + tier_pad_x + adv_w_card + col_gap, cur_y + 32.0, adv_w_card, h_adv_card)
    cur_y += adv_h + 18.0

    # --- TIER 4: LEGACY (Enterprise B2B, 2-column inner grid so compact height & clean exit right) ---
    leg = tiers_by_id["LEGACY"]
    leg_m = leg["modules"][0]
    leg_bridges = leg_m["bridges"]
    # Render as a wide 4-col or 2-row box
    leg_inner_h = 40.0 + 2 * 26.0 + 24.0
    leg_h = 34.0 + leg_inner_h + 12.0
    svg_body.append(f'  <rect x="{tier_l:.1f}" y="{cur_y:.1f}" width="{tier_r - tier_l:.1f}" height="{leg_h:.1f}" rx="6" fill="#F8FAFC" stroke="#111827" stroke-width="1.35" stroke-dasharray="6,4"/>')
    svg_body.append(f'  <text x="{tier_l + 14:.1f}" y="{cur_y + 21:.1f}" font-size="11.2" font-weight="700">{html.escape(leg["title"])}</text>')
    lx1, ly1, lw, lh = tier_l + tier_pad_x, cur_y + 32.0, grid_w, leg_inner_h
    svg_body.append(f'  <rect x="{lx1:.1f}" y="{ly1:.1f}" width="{lw:.1f}" height="{lh:.1f}" rx="4" fill="#FFFFFF" stroke="#111827" stroke-width="1.2" stroke-dasharray="4,3"/>')
    svg_body.append(f'  <text x="{lx1 + lw/2:.1f}" y="{ly1 + 18:.1f}" text-anchor="middle" font-size="10.8" font-weight="700">Enterprise B2B Controllers &amp; Services (LEGACY_ACTIVE — 7 lớp hiện hành)</text>')
    # 4 cols x 2 rows of legacy class pills; place InternshipTransitionService & LetterService at right col 3!
    ordered_leg = [
        "EnterpriseController", "EnterpriseTopicController", "B2BPortalService", "InternshipTransitionService",
        "AITalentHunterService", "EnterpriseResourceAuthorization", "LetterService",
    ]
    pw = (lw - 5 * 12.0) / 4.0
    for idx, bname in enumerate(ordered_leg):
        rr, cc = divmod(idx, 4)
        if rr == 1 and cc == 2:
            cc = 3  # Put LetterService on rightmost col 3 directly under InternshipTransitionService!
        px = lx1 + 12.0 + cc * (pw + 12.0)
        py = ly1 + 28.0 + rr * 26.0
        svg_body.append(f'  <rect x="{px:.1f}" y="{py:.1f}" width="{pw:.1f}" height="20.0" rx="2.5" fill="#F8FAFC" stroke="#475569" stroke-width="1.0"/>')
        svg_body.append(f'  <text x="{px + pw/2:.1f}" y="{py + 13.5:.1f}" text-anchor="middle" font-size="9.5" font-weight="600">{html.escape(bname)}</text>')
        bridge_boxes[bname] = {"x1": px, "y1": py, "x2": px + pw, "y2": py + 20.0}
    svg_body.append(f'  <text x="{lx1 + lw/2:.1f}" y="{ly1 + lh - 7:.1f}" text-anchor="middle" font-size="9.2" font-style="italic" fill="#334155">{html.escape(dgm["note"])}</text>')
    mod_boxes[leg_m["module"]] = {"x1": lx1, "y1": ly1, "x2": lx1 + lw, "y2": ly1 + lh}
    geom["nodes"][leg_m["module"]] = mod_boxes[leg_m["module"]]

    vh = int(cur_y + leg_h + 18.0)
    geom["height"] = vh

    # --- Route Verified Cross-Links Cleanly ---
    # 1. AcademicCredentialBridge -> TrustBridge (straight across middle gap between Profile & Trust!)
    b_ac = bridge_boxes["AcademicCredentialBridge"]
    b_tr = bridge_boxes["TrustBridge"]
    y_mid_at = (b_ac["y1"] + b_ac["y2"]) / 2.0
    y_tr = (b_tr["y1"] + b_tr["y2"]) / 2.0
    pts1 = [
        (b_ac["x2"], y_mid_at),
        (b_ac["x2"] + 30.0, y_mid_at),
        (b_ac["x2"] + 30.0, y_tr),
        (b_tr["x1"], y_tr),
    ]
    pstr1 = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts1)
    svg_body.append(f'  <polyline points="{pstr1}" fill="none" stroke="#1F2937" stroke-width="1.25" stroke-dasharray="5,4" marker-end="url(#open-arrow)"/>')
    geom["edges"].append({"from": "Profile", "to": "Trust", "kind": "dependency", "points": pts1})

    # 2 & 3: InternshipTransitionService & LetterService -> RegistrationBridge (via completely clear Right Corridor!)
    reg_b = bridge_boxes["RegistrationBridge"]
    reg_y = (reg_b["y1"] + reg_b["y2"]) / 2.0
    for idx, src_name in enumerate(["InternshipTransitionService", "LetterService"]):
        sb = bridge_boxes[src_name]
        sy = (sb["y1"] + sb["y2"]) / 2.0
        chan_x = tier_r + 24.0 + idx * 24.0
        dst_y = reg_y - 6.0 + idx * 12.0
        pts = [
            (sb["x2"], sy),
            (chan_x, sy),
            (chan_x, dst_y),
            (reg_b["x2"], dst_y),
        ]
        pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
        svg_body.append(f'  <polyline points="{pstr}" fill="none" stroke="#1F2937" stroke-width="1.25" stroke-dasharray="5,4" marker-end="url(#open-arrow)"/>')
        geom["edges"].append({"from": leg_m["module"], "to": "Registration", "kind": "dependency", "points": pts})

    # Right-corridor annotation next to vertical channel
    lbl_x = tier_r + 74.0
    lbl_y = core_top + core_h + 90.0
    svg_body.append(
        f'  <text x="{lbl_x:.1f}" y="{lbl_y:.1f}" text-anchor="middle" font-size="9.2" '
        f'font-style="italic" transform="rotate(-90 {lbl_x:.1f} {lbl_y:.1f})">Ủy quyền sang RegistrationBridge</text>'
    )

    full_svg = svg_header(vw, vh) + svg_body + ["</svg>"]
    return nfc("\n".join(full_svg)), vw, vh, geom


# ---------------------------------------------------------------------------
# RENDERER 2: MODULE CLASS DIAGRAMS (CL01–CL13) WITH OBSTACLE-FREE ROUTER
# ---------------------------------------------------------------------------
LAYER_TITLES = {
    "Presentation": "Tầng Trình diễn (Presentation)",
    "Application": "Tầng Ứng dụng (Application)",
    "Domain": "Tầng Miền & Cổng (Domain)",
    "Infrastructure": "Tầng Hạ tầng (Infrastructure)",
    "LegacyController": "Tầng Điều khiển Kế thừa (src/controllers/)",
    "LegacyService": "Tầng Dịch vụ Kế thừa (src/services/)",
}

LAYER_ORDER = [
    "Presentation",
    "LegacyController",
    "Application",
    "Domain",
    "LegacyService",
    "Infrastructure",
]


def split_layer_rows(layer: str, items: List[Dict[str, Any]], dgm_id: str) -> List[List[Dict[str, Any]]]:
    """Ensure rows fit cleanly in landscape (max 5 cols per row; split >5 smartly by UML role)."""
    if len(items) <= 5:
        return [items]
    if dgm_id == "CL08":
        # 6 LegacyServices -> 2 rows of 3
        return [items[:3], items[3:]]
    if dgm_id == "CL11" and layer == "Domain":
        # 4 domain calculators/simulator on top sub-row, 2 interfaces directly below above Infrastructure
        ifaces = [c for c in items if c["stereotype"] == "interface"]
        non_if = [c for c in items if c["stereotype"] != "interface"]
        if non_if and ifaces:
            return [non_if, ifaces]
    if dgm_id == "CL12" and layer == "Domain":
        # Top sub-row: MerkleTree + parent port BlockchainAnchorPortInterface
        # Bottom sub-row: remaining ports aligned neatly above their adapters!
        top_names = {"MerkleTree", "BlockchainAnchorPortInterface"}
        top = [c for c in items if c["name"] in top_names]
        bot = [c for c in items if c["name"] not in top_names]
        if top and bot:
            return [top, bot]
    mid = (len(items) + 1) // 2
    return [items[:mid], items[mid:]]


def build_class_diagram_svg(dgm: Dict[str, Any]) -> Tuple[str, int, int, Dict[str, Any]]:
    classes = dgm["classes"]
    rels = dgm["relations"]
    dgm_id = dgm["id"]

    # Group classes into ordered visual bands (sub-rows) while retaining enclosing Layer frame
    present_layers = [ly for ly in LAYER_ORDER if any(c["layer"] == ly for c in classes)]
    layer_bands: List[Tuple[str, List[List[Dict[str, Any]]]]] = []
    visual_rows: List[List[Dict[str, Any]]] = []
    layer_of_row: List[str] = []

    for ly in present_layers:
        ly_classes = [c for c in classes if c["layer"] == ly]
        sub_rows = split_layer_rows(ly, ly_classes, dgm_id)
        layer_bands.append((ly, sub_rows))
        for sr in sub_rows:
            visual_rows.append(sr)
            layer_of_row.append(ly)

    # Optimize horizontal alignment for CL12 Domain sub-row & Infrastructure
    if dgm_id == "CL12":
        # Ensure Rfc8785Canonicalizer, ConfiguredEd25519CredentialSigner, EvmBlockchainAdapter, SepoliaBlockchainAdapter, OpenSslRfc3161Provider align neatly under ports
        order_inf = ["Rfc8785Canonicalizer", "ConfiguredEd25519CredentialSigner", "EvmBlockchainAdapter", "SepoliaBlockchainAdapter", "OpenSslRfc3161Provider"]
        by_n = {c["name"]: c for c in visual_rows[-1]}
        visual_rows[-1] = [by_n[n] for n in order_inf if n in by_n]
        layer_bands[-1] = (layer_bands[-1][0], [visual_rows[-1]])

    # Compute exact box width/height for every class
    box_dims: Dict[str, Tuple[float, float]] = {}
    for c in classes:
        st_lbl = f"«{c['stereotype']}»"
        w_st = est_text_w(st_lbl, 9.0)
        w_nm = est_text_w(c["name"], 11.2)
        w_ms = max((est_text_w(f"+ {m}()", 9.4) for m in c["methods"]), default=0.0)
        bw = max(188.0, w_st + 24.0, w_nm + 26.0, w_ms + 24.0)
        header_h = 38.0
        meth_h = max(24.0, len(c["methods"]) * 14.2 + 10.0)
        box_dims[c["name"]] = (bw, header_h + meth_h)

    col_gap = 38.0
    pad_in = 28.0
    min_canvas_w = 1040.0 if len(classes) >= 6 else 760.0
    max_row_content_w = 0.0
    for sr in visual_rows:
        rw = sum(box_dims[c["name"]][0] for c in sr) + max(0, len(sr) - 1) * col_gap
        max_row_content_w = max(max_row_content_w, rw)

    title_w = est_text_w(dgm["title"], 14.0) + 40.0
    pkg_w = max(min_canvas_w, max_row_content_w + pad_in * 2, title_w + 40.0)

    # Outer bypass gutters (left & right outside layer boxes, inside SVG canvas)
    side_bypass = 64.0
    pkg_l = side_bypass
    pkg_r = pkg_l + pkg_w
    vw = int(pkg_r + side_bypass)

    # Pre-count relations between each visual row pair to size vertical corridor gaps accurately!
    row_of_cls: Dict[str, int] = {}
    for r_idx, sr in enumerate(visual_rows):
        for c in sr:
            row_of_cls[c["name"]] = r_idx

    corridor_load = [0] * len(visual_rows)  # corridor k is immediately BELOW visual_rows[k]
    same_row_nonadj = 0
    for r in rels:
        ra, rb = row_of_cls[r["from"]], row_of_cls[r["to"]]
        if ra == rb:
            sr = visual_rows[ra]
            names = [x["name"] for x in sr]
            ia, ib = names.index(r["from"]), names.index(r["to"])
            if abs(ia - ib) != 1:
                same_row_nonadj += 1
        else:
            lo, hi = min(ra, rb), max(ra, rb)
            corridor_load[lo] += 1
            if hi - lo > 1:
                corridor_load[hi - 1] += 1

    # Assign Y coordinates layer by layer
    cur_y = 48.0
    title_box = {"x1": pkg_l, "y1": 10.0, "x2": pkg_r, "y2": 38.0}

    row_y: List[Tuple[float, float]] = []
    layer_rects: List[Tuple[str, float, float]] = []

    row_cursor = 0
    for ly_idx, (ly, sub_rows) in enumerate(layer_bands):
        ly_top = cur_y
        y_in = ly_top + 32.0
        for sr_idx, sr in enumerate(sub_rows):
            rh = max(box_dims[c["name"]][1] for c in sr)
            row_y.append((y_in, y_in + rh))
            # Gap below this row
            if sr_idx < len(sub_rows) - 1:
                # Intra-layer gap between sub-rows
                gap = max(52.0, 26.0 + corridor_load[row_cursor] * 11.0)
                y_in += rh + gap
            else:
                # Reserve clean bottom margin for same-row hops (so hops NEVER cross top layer title!)
                has_hop = any(
                    row_of_cls[r["from"]] == row_of_cls[r["to"]] == row_cursor
                    and abs(
                        [x["name"] for x in sr].index(r["from"])
                        - [x["name"] for x in sr].index(r["to"])
                    ) != 1
                    for r in rels
                )
                y_in += rh + (26.0 if has_hop else 16.0)
            row_cursor += 1
        ly_bot = y_in
        layer_rects.append((ly, ly_top, ly_bot))
        # Inter-layer corridor below this layer
        if ly_idx < len(layer_bands) - 1:
            last_row_in_layer = row_cursor - 1
            gap_ext = max(58.0, 30.0 + corridor_load[last_row_in_layer] * 11.0)
            cur_y = ly_bot + gap_ext
        else:
            cur_y = ly_bot

    note_h = 26.0 if dgm.get("note") else 0.0
    vh = int(cur_y + note_h + 22.0)

    # Center boxes horizontally inside each row
    node_boxes: Dict[str, Dict[str, float]] = {}
    for r_idx, sr in enumerate(visual_rows):
        rw = sum(box_dims[c["name"]][0] for c in sr) + max(0, len(sr) - 1) * col_gap
        sx = pkg_l + (pkg_w - rw) / 2.0
        ry1, ry2 = row_y[r_idx]
        for c in sr:
            bw, bh = box_dims[c["name"]]
            cy1 = ry1 + (ry2 - ry1 - bh) / 2.0
            node_boxes[c["name"]] = {"x1": sx, "y1": cy1, "x2": sx + bw, "y2": cy1 + bh}
            sx += bw + col_gap

    # -----------------------------------------------------------------------
    # OBSTACLE-AWARE ORTHOGONAL MANHATTAN ROUTER
    # -----------------------------------------------------------------------
    # Track horizontal lanes in each corridor below visual_row k: y in [corridor_y1[k], corridor_y2[k]]
    corridor_bounds: List[Tuple[float, float]] = []
    for k in range(len(visual_rows) - 1):
        # Corridor below row k lies between row_y[k][1] and row_y[k+1][0]
        # Avoid layer header bar just above row_y[k+1][0] when crossing layer boundary
        c_top = row_y[k][1] + 10.0
        same_layer = (layer_of_row[k] == layer_of_row[k + 1])
        c_bot = row_y[k + 1][0] - (10.0 if same_layer else 36.0)
        if c_bot <= c_top + 6.0:
            c_bot = c_top + 14.0
        corridor_bounds.append((c_top, c_bot))

    # Port staggering on top and bottom edges of each box
    top_ports_list: Dict[str, List[Tuple[float, str, int]]] = {c["name"]: [] for c in classes}
    bot_ports_list: Dict[str, List[Tuple[float, str, int]]] = {c["name"]: [] for c in classes}

    def box_cx(name: str) -> float:
        b = node_boxes[name]
        return (b["x1"] + b["x2"]) / 2.0

    for idx, r in enumerate(rels):
        ra, rb = row_of_cls[r["from"]], row_of_cls[r["to"]]
        if ra < rb:
            bot_ports_list[r["from"]].append((box_cx(r["to"]), r["to"], idx))
            top_ports_list[r["to"]].append((box_cx(r["from"]), r["from"], idx))
        elif ra > rb:
            top_ports_list[r["from"]].append((box_cx(r["to"]), r["to"], idx))
            bot_ports_list[r["to"]].append((box_cx(r["from"]), r["from"], idx))

    port_coords: Dict[Tuple[int, str], float] = {}
    for cname, lst in bot_ports_list.items():
        lst.sort(key=lambda t: (t[0], t[2]))
        b = node_boxes[cname]
        usable = max(10.0, (b["x2"] - b["x1"]) - 32.0)
        n = len(lst)
        for pos, (_, _, ridx) in enumerate(lst):
            x = (b["x1"] + b["x2"]) / 2.0 if n == 1 else (b["x1"] + 16.0 + usable * (pos / (n - 1)))
            port_coords[(ridx, cname + "_from" if row_of_cls[rels[ridx]["from"]] < row_of_cls[rels[ridx]["to"]] else cname + "_to")] = x
    for cname, lst in top_ports_list.items():
        lst.sort(key=lambda t: (t[0], t[2]))
        b = node_boxes[cname]
        usable = max(10.0, (b["x2"] - b["x1"]) - 32.0)
        n = len(lst)
        for pos, (_, _, ridx) in enumerate(lst):
            x = (b["x1"] + b["x2"]) / 2.0 if n == 1 else (b["x1"] + 16.0 + usable * (pos / (n - 1)))
            port_coords[(ridx, cname + "_from" if row_of_cls[rels[ridx]["from"]] > row_of_cls[rels[ridx]["to"]] else cname + "_to")] = x

    # Find obstacle-free vertical channels across given range of intervening rows
    def find_clear_vertical_x(inter_rows: List[int], pref_x: float, used_xs: List[float]) -> float:
        obstacles = []
        for ir in inter_rows:
            for c in visual_rows[ir]:
                b = node_boxes[c["name"]]
                obstacles.append((b["x1"] - 10.0, b["x2"] + 10.0))

        def is_clear(x: float) -> bool:
            for ox1, ox2 in obstacles:
                if ox1 <= x <= ox2:
                    return False
            for ux in used_xs:
                if abs(x - ux) < 8.5:
                    return False
            return True

        # Generate candidate Xs: pref_x, shifts, gap midpoints, outer margins
        cands: List[float] = [pref_x]
        for off in (10, -10, 20, -20, 32, -32):
            cands.append(pref_x + off)
        for ir in inter_rows:
            sr = visual_rows[ir]
            for i in range(len(sr) - 1):
                b1 = node_boxes[sr[i]["name"]]
                b2 = node_boxes[sr[i + 1]["name"]]
                gx = (b1["x2"] + b2["x1"]) / 2.0
                cands.extend([gx, gx - 9.0, gx + 9.0])
        # Sort interior candidates by proximity to pref_x first
        interior = sorted(set(x for x in cands if pkg_l + 8.0 <= x <= pkg_r - 8.0), key=lambda x: abs(x - pref_x))
        for x in interior:
            if is_clear(x):
                return x
        # Fallback: guaranteed clear outer right & outer left vertical bypass corridors
        for k in range(12):
            rx = pkg_r + 16.0 + k * 11.0
            lx = pkg_l - 16.0 - k * 11.0
            for x in ((rx, lx) if pref_x >= (pkg_l + pkg_r) / 2.0 else (lx, rx)):
                if is_clear(x):
                    return x
        return pkg_r + 18.0

    corridor_lane_idx = [0] * max(1, len(corridor_bounds))
    used_vert_xs: List[float] = []
    routed_edges: List[Dict[str, Any]] = []

    def alloc_y_lane(corr_k: int) -> float:
        c_top, c_bot = corridor_bounds[corr_k]
        span = max(8.0, c_bot - c_top)
        cnt = corridor_load[corr_k]
        idx = corridor_lane_idx[corr_k]
        corridor_lane_idx[corr_k] += 1
        if cnt <= 1:
            return (c_top + c_bot) / 2.0
        return c_top + span * ((idx + 0.5) / max(1, cnt))

    # Order relations so adjacent-row direct drops reserve shortest horizontal spans first, skip-layer next
    indexed_rels = sorted(
        enumerate(rels),
        key=lambda t: (abs(row_of_cls[t[1]["from"]] - row_of_cls[t[1]["to"]]), box_cx(t[1]["from"])),
    )

    for ridx, r in indexed_rels:
        u_from, u_to, rtype = r["from"], r["to"], r["kind"]
        bf, bt = node_boxes[u_from], node_boxes[u_to]
        rf, rt = row_of_cls[u_from], row_of_cls[u_to]

        if rf == rt:
            sr = visual_rows[rf]
            names = [x["name"] for x in sr]
            ia, ib = names.index(u_from), names.index(u_to)
            if ib == ia + 1:
                pts = [(bf["x2"], (bf["y1"] + bf["y2"]) / 2.0), (bt["x1"], (bt["y1"] + bt["y2"]) / 2.0)]
            elif ia == ib + 1:
                pts = [(bf["x1"], (bf["y1"] + bf["y2"]) / 2.0), (bt["x2"], (bt["y1"] + bt["y2"]) / 2.0)]
            else:
                # Route same-row non-adjacent hop STRICTLY BELOW the row inside layer bottom margin!
                x_s = (bf["x1"] + bf["x2"]) / 2.0
                x_d = (bt["x1"] + bt["x2"]) / 2.0
                y_hop = max(bf["y2"], bt["y2"]) + 14.0
                pts = [(x_s, bf["y2"]), (x_s, y_hop), (x_d, y_hop), (x_d, bt["y2"])]
            routed_edges.append({"from": u_from, "to": u_to, "kind": rtype, "points": pts})
            continue

        x_s = port_coords.get((ridx, u_from + "_from"), box_cx(u_from))
        x_d = port_coords.get((ridx, u_to + "_to"), box_cx(u_to))
        y_s = bf["y2"] if rf < rt else bf["y1"]
        y_d = bt["y1"] if rf < rt else bt["y2"]

        if abs(rf - rt) == 1:
            corr_k = min(rf, rt)
            yl = alloc_y_lane(corr_k)
            if abs(x_s - x_d) < 3.0:
                x_align = (x_s + x_d) / 2.0
                pts = [(x_align, y_s), (x_align, y_d)]
            else:
                pts = [(x_s, y_s), (x_s, yl), (x_d, yl), (x_d, y_d)]
        else:
            lo, hi = min(rf, rt), max(rf, rt)
            inter_rows = list(range(lo + 1, hi))
            yl_top = alloc_y_lane(lo)
            yl_bot = alloc_y_lane(hi - 1)
            yl_src = yl_top if rf < rt else yl_bot
            yl_dst = yl_bot if rf < rt else yl_top
            xc = find_clear_vertical_x(inter_rows, (x_s + x_d) / 2.0, used_vert_xs)
            used_vert_xs.append(xc)
            pts = [
                (x_s, y_s),
                (x_s, yl_src),
                (xc, yl_src),
                (xc, yl_dst),
                (x_d, yl_dst),
                (x_d, y_d),
            ]
        routed_edges.append({"from": u_from, "to": u_to, "kind": rtype, "points": pts})

    # -----------------------------------------------------------------------
    # RENDER SVG ELEMENTS
    # -----------------------------------------------------------------------
    svg = svg_header(vw, vh)
    svg.append(
        f'  <text x="{(pkg_l + pkg_r)/2:.1f}" y="29.0" text-anchor="middle" '
        f'font-size="14.2" font-weight="700">{html.escape(dgm["title"])}</text>'
    )

    # Layer frames with automatic edge-free Layer Title X-placement!
    layer_title_boxes: List[Dict[str, float]] = []
    for ly, ltop, lbot in layer_rects:
        lh = lbot - ltop
        fill = "#F8FAFC" if ly.startswith("Legacy") else "#FFFFFF"
        dash = ' stroke-dasharray="6,4"' if ly.startswith("Legacy") else ""
        svg.append(f'  <rect x="{pkg_l:.1f}" y="{ltop:.1f}" width="{pkg_w:.1f}" height="{lh:.1f}" rx="5" fill="{fill}" stroke="#64748B" stroke-width="1.15"{dash}/>')

        lbl_txt = LAYER_TITLES[ly]
        lw = est_text_w(lbl_txt, 10.4) + 12.0
        # Find all vertical edge segments crossing the header strip [ltop - 4, ltop + 28]
        cross_xs: List[float] = []
        for re_edge in routed_edges:
            pts = re_edge["points"]
            for k in range(len(pts) - 1):
                x1, y1 = pts[k]
                x2, y2 = pts[k + 1]
                lo_y, hi_y = min(y1, y2), max(y1, y2)
                if hi_y >= ltop - 4.0 and lo_y <= ltop + 28.0:
                    if abs(x1 - x2) < 1e-3:
                        cross_xs.append(x1)
                    else:
                        # Horizontal segment inside header strip
                        cross_xs.extend([min(x1, x2), (x1 + x2) / 2.0, max(x1, x2)])
        # Build clear X intervals inside [pkg_l + 8, pkg_r - 8] avoiding cross_xs (+/- 10px)
        blocked = sorted((max(pkg_l + 8.0, cx - 12.0), min(pkg_r - 8.0, cx + 12.0)) for cx in cross_xs)
        merged: List[Tuple[float, float]] = []
        for bx1, bx2 in blocked:
            if merged and bx1 <= merged[-1][1]:
                merged[-1] = (merged[-1][0], max(merged[-1][1], bx2))
            else:
                merged.append((bx1, bx2))
        free_spans: List[Tuple[float, float]] = []
        cursor = pkg_l + 10.0
        for bx1, bx2 in merged:
            if bx1 > cursor:
                free_spans.append((cursor, bx1))
            cursor = max(cursor, bx2)
        if pkg_r - 10.0 > cursor:
            free_spans.append((cursor, pkg_r - 10.0))

        # Pick first span wide enough for lw (leftmost if possible, else widest)
        valid_spans = [sp for sp in free_spans if (sp[1] - sp[0]) >= lw]
        if valid_spans:
            chosen = valid_spans[0]
            tx = chosen[0] + 4.0 if chosen[0] <= pkg_l + 20.0 else (chosen[1] - lw + 2.0 if chosen[1] >= pkg_r - 20.0 else (chosen[0] + chosen[1] - lw) / 2.0)
        elif free_spans:
            chosen = max(free_spans, key=lambda sp: sp[1] - sp[0])
            tx = chosen[0] + 2.0
        else:
            tx = pkg_l + 12.0

        svg.append(f'  <text x="{tx:.1f}" y="{ltop + 18:.1f}" font-size="10.4" font-weight="700" fill="#334155">{html.escape(lbl_txt)}</text>')
        layer_title_boxes.append({"name": ly, "x1": tx - 4.0, "y1": ltop + 4.0, "x2": tx + lw - 4.0, "y2": ltop + 24.0})

    # Class / Interface / Enum Boxes
    for c in classes:
        b = node_boxes[c["name"]]
        bw, bh = b["x2"] - b["x1"], b["y2"] - b["y1"]
        is_iface = c["stereotype"] == "interface"
        fill = "#F8FAFC" if is_iface else "#FFFFFF"
        svg.append(f'  <rect x="{b["x1"]:.1f}" y="{b["y1"]:.1f}" width="{bw:.1f}" height="{bh:.1f}" rx="3" fill="{fill}" stroke="#111827" stroke-width="1.4"/>')
        cx = (b["x1"] + b["x2"]) / 2.0
        st_lbl = f"«{c['stereotype']}»"
        svg.append(f'  <text x="{cx:.1f}" y="{b["y1"] + 13.5:.1f}" text-anchor="middle" font-size="9.0" font-style="italic" fill="#334155">{html.escape(st_lbl)}</text>')
        nm_style = ' font-style="italic"' if is_iface else ""
        svg.append(f'  <text x="{cx:.1f}" y="{b["y1"] + 29.5:.1f}" text-anchor="middle" font-size="11.2" font-weight="700"{nm_style}>{html.escape(c["name"])}</text>')
        svg.append(f'  <line x1="{b["x1"]:.1f}" y1="{b["y1"] + 37.5:.1f}" x2="{b["x2"]:.1f}" y2="{b["y1"] + 37.5:.1f}" stroke="#111827" stroke-width="1.05"/>')
        my = b["y1"] + 52.0
        for m in c["methods"]:
            svg.append(f'  <text x="{b["x1"] + 10:.1f}" y="{my:.1f}" font-size="9.4" fill="#1E293B">+ {html.escape(m)}()</text>')
            my += 14.2

    # Orthogonal UML 2.5.1 Relations
    for re_edge in routed_edges:
        kind = re_edge["kind"]
        pts = re_edge["points"]
        pstr = " ".join(f"{x:.1f},{y:.1f}" for x, y in pts)
        if kind == "realization":
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#111827" stroke-width="1.35" stroke-dasharray="5,4" marker-end="url(#hollow-tri)"/>')
        elif kind == "generalization":
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#111827" stroke-width="1.45" marker-end="url(#hollow-tri)"/>')
        elif kind == "association":
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#1F2937" stroke-width="1.3" marker-end="url(#open-arrow)"/>')
        else:  # dependency
            svg.append(f'  <polyline points="{pstr}" fill="none" stroke="#1F2937" stroke-width="1.25" stroke-dasharray="5,4" marker-end="url(#open-arrow)"/>')

    if dgm.get("note"):
        ny = cur_y + 18.0
        svg.append(f'  <text x="{(pkg_l + pkg_r)/2:.1f}" y="{ny:.1f}" text-anchor="middle" font-size="9.5" font-style="italic" fill="#334155">{html.escape(dgm["note"])}</text>')

    svg.append("</svg>")

    geom = {
        "width": vw,
        "height": vh,
        "nodes": node_boxes,
        "edges": routed_edges,
        "labels": [],
        "title_box": title_box,
        "layer_title_boxes": layer_title_boxes,
    }
    return nfc("\n".join(svg)), vw, vh, geom


# ---------------------------------------------------------------------------
# PLANTUML GENERATOR (Editable .puml using shared _style.puml)
# ---------------------------------------------------------------------------
def write_style_puml(puml_dir: pathlib.Path) -> None:
    content = """' Shared Monochrome Style for Smart-Thesis Class Diagrams (OMG UML 2.5.1)
skinparam monochrome true
skinparam shadowing false
skinparam backgroundColor #FFFFFF
skinparam defaultFontName "Liberation Sans"
skinparam defaultFontSize 12
skinparam classAttributeIconSize 0
skinparam packageStyle rectangle
skinparam roundcorner 6
hide circle
hide empty fields
skinparam class {
  BackgroundColor #FFFFFF
  BorderColor #111827
  FontColor #111827
  AttributeFontSize 11
  StereotypeFontSize 10
}
"""
    (puml_dir / "_style.puml").write_text(nfc(content), encoding="utf-8")


def build_plantuml(dgm: Dict[str, Any]) -> str:
    lines = [
        "@startuml",
        "!include _style.puml",
        f'title {dgm["title"]}',
        "",
    ]
    if dgm.get("overview"):
        for t in dgm["tiers"]:
            lines.append(f'package "{t["title"]}" {{')
            for m in t["modules"]:
                safe = m["module"].replace(" ", "_").replace("(", "").replace(")", "")
                lines.append(f'  package "{m["module"]} ({m["decls"]})" as PKG_{safe} {{')
                for b in m["bridges"]:
                    st = "legacy-service" if t["id"] == "LEGACY" else "bridge"
                    lines.append(f'    class "{b}" as {b} <<{st}>>')
                lines.append("  }")
            lines.append("}")
        lines.append("")
        for lk in dgm["cross_links"]:
            lines.append(f'{lk["from"]} ..> {lk["to"]} : {lk["label"]}')
        if dgm.get("note"):
            lines.append("")
            lines.append("note bottom")
            lines.append(dgm["note"])
            lines.append("end note")
        lines.append("@enduml")
        return nfc("\n".join(lines) + "\n")

    arrow_map = {
        "realization": "..|>",
        "generalization": "--|>",
        "dependency": "..>",
        "association": "-->",
    }
    by_layer: Dict[str, List[Dict[str, Any]]] = {}
    for c in dgm["classes"]:
        by_layer.setdefault(c["layer"], []).append(c)

    for ly in [l for l in LAYER_ORDER if l in by_layer]:
        lines.append(f'package "{LAYER_TITLES[ly]}" {{')
        for c in by_layer[ly]:
            decl = "interface" if c["stereotype"] == "interface" else ("enum" if c["php_kind"] == "enum" else "class")
            lines.append(f'  {decl} "{c["name"]}" as {c["name"]} <<{c["stereotype"]}>> {{')
            for m in c["methods"]:
                lines.append(f"    + {m}()")
            lines.append("  }")
        lines.append("}")
    lines.append("")
    for r in dgm["relations"]:
        arr = arrow_map[r["kind"]]
        lines.append(f'{r["from"]} {arr} {r["to"]}')
    if dgm.get("note"):
        lines.append("")
        lines.append("note bottom")
        lines.append(dgm["note"])
        lines.append("end note")
    lines.append("@enduml")
    return nfc("\n".join(lines) + "\n")


# ---------------------------------------------------------------------------
# STARUML .MDJ GENERATOR (SmartThesis_Final_Classes.mdj & Classes.mdj)
# ---------------------------------------------------------------------------
def build_staruml_mdj(model: Dict[str, Any], geom_by_dgm: Dict[str, Dict[str, Any]]) -> Dict[str, Any]:
    proj_id = uid_hash("STARUML_CLASS_PROJECT")
    umodel_id = uid_hash("STARUML_CLASS_MODEL")

    owned_elements: List[Dict[str, Any]] = []
    elem_id_by_name: Dict[str, str] = {}

    # Build one UMLPackage per module diagram containing real UMLClass/UMLInterface/UMLEnumeration
    for dgm in model["diagrams"]:
        if dgm.get("overview"):
            continue
        did = dgm["id"]
        pkg_id = uid_hash(f"PKG_{did}")
        pkg_owned: List[Dict[str, Any]] = []

        # Create elements first so relation target IDs exist
        for c in dgm["classes"]:
            eid = uid_hash(f"ELEM_{did}_{c['name']}")
            elem_id_by_name[c["name"]] = eid

        rels_by_src: Dict[str, List[Dict[str, Any]]] = {}
        for r in dgm["relations"]:
            rels_by_src.setdefault(r["from"], []).append(r)

        for c in dgm["classes"]:
            cname = c["name"]
            eid = elem_id_by_name[cname]
            c_owned: List[Dict[str, Any]] = []
            for r in rels_by_src.get(cname, []):
                rid = uid_hash(f"CREL_{did}_{r['from']}_{r['to']}_{r['kind']}")
                tgt_id = elem_id_by_name.get(r["to"])
                if not tgt_id:
                    continue
                if r["kind"] == "realization":
                    c_owned.append({
                        "_type": "UMLInterfaceRealization", "_id": rid, "_parent": {"$ref": eid},
                        "source": {"$ref": eid}, "target": {"$ref": tgt_id},
                    })
                elif r["kind"] == "generalization":
                    c_owned.append({
                        "_type": "UMLGeneralization", "_id": rid, "_parent": {"$ref": eid},
                        "source": {"$ref": eid}, "target": {"$ref": tgt_id},
                    })
                elif r["kind"] == "association":
                    c_owned.append({
                        "_type": "UMLAssociation", "_id": rid, "_parent": {"$ref": eid},
                        "end1": {"_type": "UMLAssociationEnd", "_id": rid + "_E1", "_parent": {"$ref": rid}, "reference": {"$ref": eid}},
                        "end2": {"_type": "UMLAssociationEnd", "_id": rid + "_E2", "_parent": {"$ref": rid}, "reference": {"$ref": tgt_id}, "navigable": True},
                    })
                else:
                    c_owned.append({
                        "_type": "UMLDependency", "_id": rid, "_parent": {"$ref": eid},
                        "source": {"$ref": eid}, "target": {"$ref": tgt_id},
                    })

            ops = [
                {
                    "_type": "UMLOperation",
                    "_id": uid_hash(f"OP_{did}_{cname}_{m}"),
                    "_parent": {"$ref": eid},
                    "name": m,
                    "visibility": "public",
                }
                for m in c["methods"]
            ]
            utype = "UMLInterface" if c["stereotype"] == "interface" else ("UMLEnumeration" if c.get("php_kind") == "enum" else "UMLClass")
            pkg_owned.append({
                "_type": utype,
                "_id": eid,
                "_parent": {"$ref": pkg_id},
                "name": cname,
                "stereotype": c["stereotype"],
                "documentation": c.get("file", ""),
                "operations": ops,
                "ownedElements": c_owned,
            })

        owned_elements.append({
            "_type": "UMLPackage",
            "_id": pkg_id,
            "_parent": {"$ref": umodel_id},
            "name": f"{did}: {dgm['module']}",
            "ownedElements": pkg_owned,
        })

    # Add UMLClassDiagram views for all 14 diagrams (CL00 reusing bridge elements + CL01..CL13)
    for dgm in model["diagrams"]:
        did = dgm["id"]
        d_id = uid_hash(f"CDGM_{did}")
        g = geom_by_dgm[did]
        views: List[Dict[str, Any]] = []
        if dgm.get("overview"):
            # CL00 package views for each module
            for t in dgm["tiers"]:
                for m in t["modules"]:
                    mname = m["module"]
                    nb = g["nodes"].get(mname)
                    if not nb:
                        continue
                    # Point to module package if exists, else standalone CL08 or first bridge
                    ref_id = uid_hash(f"PKG_CL{model['diagrams'].index(next((x for x in model['diagrams'] if x.get('module') == mname), dgm)):02d}") if any(x.get("module") == mname for x in model["diagrams"] if not x.get("overview")) else uid_hash("PKG_CL08")
                    views.append({
                        "_type": "UMLPackageView",
                        "_id": uid_hash(f"V_PKG_{did}_{mname}"),
                        "_parent": {"$ref": d_id},
                        "model": {"$ref": ref_id},
                        "left": int(nb["x1"]), "top": int(nb["y1"]),
                        "width": int(nb["x2"] - nb["x1"]), "height": int(nb["y2"] - nb["y1"]),
                    })
        else:
            for c in dgm["classes"]:
                nb = g["nodes"][c["name"]]
                vtype = "UMLInterfaceView" if c["stereotype"] == "interface" else ("UMLEnumerationView" if c.get("php_kind") == "enum" else "UMLClassView")
                views.append({
                    "_type": vtype,
                    "_id": uid_hash(f"V_CLS_{did}_{c['name']}"),
                    "_parent": {"$ref": d_id},
                    "model": {"$ref": elem_id_by_name[c["name"]]},
                    "left": int(nb["x1"]), "top": int(nb["y1"]),
                    "width": int(nb["x2"] - nb["x1"]), "height": int(nb["y2"] - nb["y1"]),
                })
        owned_elements.append({
            "_type": "UMLClassDiagram",
            "_id": d_id,
            "_parent": {"$ref": umodel_id},
            "name": f"{did}: {dgm['title']}",
            "ownedViews": views,
        })

    s = model["metadata"]["summary"]
    return {
        "_type": "Project",
        "_id": proj_id,
        "name": "Smart-Thesis Canonical Class Model (OMG UML 2.5.1)",
        "ownedElements": [{
            "_type": "UMLModel",
            "_id": umodel_id,
            "_parent": {"$ref": proj_id},
            "name": f"Class Model ({s['diagrams_total']} Diagrams · {s['modules_covered']}/12 Bounded Contexts · {s['unique_elements_drawn']} Verified Elements)",
            "ownedElements": owned_elements,
        }],
    }


def render_svg_to_pdf_and_png(svg_str: str, vw: int, vh: int, pdf_path: pathlib.Path, png_path: pathlib.Path) -> None:
    html_path = pathlib.Path(f"/tmp/{pdf_path.stem}_cls_render.html")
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
    model_path = ROOT / "docs/diagrams/class/model/class_model.json"
    model = json.loads(model_path.read_text(encoding="utf-8"))

    puml_dir = ROOT / "docs/diagrams/class"
    svg_dir = puml_dir / "svg"
    pdf_dir = puml_dir / "pdf"
    png_dir = puml_dir / "png"
    latex_pdf_dir = ROOT / "docs/report/latex_studio/images/r21/class"
    for d in (svg_dir, pdf_dir, png_dir, latex_pdf_dir):
        d.mkdir(parents=True, exist_ok=True)

    write_style_puml(puml_dir)

    geom_by_dgm: Dict[str, Dict[str, Any]] = {}
    for dgm in model["diagrams"]:
        slug = dgm["slug"]
        (puml_dir / f"{slug}.puml").write_text(build_plantuml(dgm), encoding="utf-8")

        if dgm.get("overview"):
            svg_str, vw, vh, geom = build_cl00_svg(dgm)
        else:
            svg_str, vw, vh, geom = build_class_diagram_svg(dgm)

        geom_by_dgm[dgm["id"]] = geom
        svg_path = svg_dir / f"{slug}.svg"
        pdf_path = pdf_dir / f"{slug}.pdf"
        png_path = png_dir / f"{slug}.png"
        svg_path.write_text(svg_str, encoding="utf-8")

        render_svg_to_pdf_and_png(svg_str, vw, vh, pdf_path, png_path)
        (latex_pdf_dir / f"{slug}.pdf").write_bytes(pdf_path.read_bytes())

        ar = vw / vh
        print(f"Built {dgm['id']:5s} ({slug:25s}) | {vw:4d}x{vh:4d} (AR={ar:.2f}) | SVG={svg_path.stat().st_size:6d}B PDF={pdf_path.stat().st_size:7d}B")

    geom_out = ROOT / "docs/diagrams/class/model/geometry_all.json"
    geom_out.write_text(json.dumps(geom_by_dgm, ensure_ascii=False, indent=2), encoding="utf-8")

    mdj = build_staruml_mdj(model, geom_by_dgm)
    mdj_txt = nfc(json.dumps(mdj, ensure_ascii=False, indent=2))
    for target in ("SmartThesis_Final_Classes.mdj", "Classes.mdj"):
        out = ROOT / "docs/architecture/uml/current" / target
        out.write_text(mdj_txt, encoding="utf-8")
        print(f"Updated StarUML class model: {out} ({len(mdj_txt):,} bytes)")


if __name__ == "__main__":
    main()
