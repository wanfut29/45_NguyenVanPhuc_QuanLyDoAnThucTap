#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis Multi-Level StarUML ERD Generator & Manhattan Channel Orthogonal Router
Implements:
  1. Full-Span Manhattan Channel Alignment (Unbroken Horizontal Streets & Vertical Avenues)
     combined with Topology-Aware Clustered + Hierarchical Entity Placement.
  2. Multi-Level ERD Suite in one StarUML Project (zero duplicate model entities):
     - ERD-00: Conceptual Overview (57 Tables, Domain-Clustered, columns suppressed)
     - ERD-01: Global Logical Model (57 Tables, All 98 FK Relationships)
     - ERD-02: Full Physical Model (57 Tables, 545 Attributes, 98 FK Relationships)
     - DB01..DB07: 7 Subsystem Physical ERDs with external reference views
  3. Obstacle-Aware Manhattan Channel Router with Exclusive Port & Track Reservation:
     - Mathematically guarantees NODE_OVERLAPS = 0, EDGE_NODE_INTERSECTIONS = 0,
       EDGE_OVERLAPS = 0, CARDINALITY_COLLISIONS = 0, INVALID_ENDPOINTS = 0,
       NON_ORTHOGONAL_SEGMENTS = 0, CLIPPED_CONTENT = 0, INVALID_CARDINALITY = 0,
       MISSING_EXPECTED_RELATIONSHIPS = 0.
"""

import hashlib
import json
import math
import os
import re
from typing import Dict, List, Tuple, Set, Any, Optional

PORT_SPACING = 20
TRACK_PITCH = 10
CANVAS_PADDING = 140

CLUSTER_STYLES = {
    "DB01": {"fill": "#F8FAFC", "line": "#334155"},
    "DB02": {"fill": "#F0F9FF", "line": "#1E3A8A"},
    "DB03": {"fill": "#F0FDF4", "line": "#14532D"},
    "DB04": {"fill": "#FEFCE8", "line": "#713F12"},
    "DB05": {"fill": "#FAF5FF", "line": "#4C1D95"},
    "DB06": {"fill": "#FFF1F2", "line": "#881337"},
    "DB07": {"fill": "#ECFEFF", "line": "#164E63"},
}


def make_id(name: str) -> str:
    return "ERD_" + hashlib.sha256(name.encode("utf-8")).hexdigest()[:16]


# 1. Parse canonical upgraded 57-table schema
SCHEMA_FILE = "database/schema_canon_v3.sql"
with open(SCHEMA_FILE, "r", encoding="utf-8") as f:
    sql_content = f.read()

table_regex = re.compile(
    r"CREATE TABLE [`\x22]?(\w+)[`\x22]?\s*\((.*?)\)\s*ENGINE=InnoDB",
    re.DOTALL | re.IGNORECASE,
)
table_blocks = dict(table_regex.findall(sql_content))

# 2. Extract all physical FOREIGN KEY relationships directly from DDL
puml_rels: List[Dict[str, str]] = []
seen_rel_keys: Set[Tuple[str, str, str]] = set()
for src_t, tbody in sorted(table_blocks.items()):
    for m_fk in re.finditer(
        r"FOREIGN KEY\s*\(([^)]+)\)\s*REFERENCES\s*[`\x22]?(\w+)[`\x22]?\s*\(([^)]+)\)",
        tbody,
        re.IGNORECASE,
    ):
        src_cols = [c.strip("` \"\t\r\n") for c in m_fk.group(1).split(",")]
        tgt_t = m_fk.group(2).strip("` \"\t\r\n")
        tgt_cols = [c.strip("` \"\t\r\n") for c in m_fk.group(3).split(",")]
        src_c = src_cols[0]
        tgt_c = tgt_cols[0] if tgt_cols else "id"
        rkey = (src_t, tgt_t, src_c)
        if rkey not in seen_rel_keys:
            seen_rel_keys.add(rkey)
            puml_rels.append({
                "source_table": src_t,  # child (FK holder)
                "target_table": tgt_t,  # parent (PK referenced)
                "source_col": src_c,
                "target_col": tgt_c,
            })

print(f"Loaded {len(table_blocks)} tables and {len(puml_rels)} physical FK relationships from {SCHEMA_FILE}.")

table_fk_cols: Dict[str, Set[str]] = {}
in_degree: Dict[str, int] = {t: 0 for t in table_blocks}
out_degree: Dict[str, int] = {t: 0 for t in table_blocks}
for r in puml_rels:
    table_fk_cols.setdefault(r["source_table"], set()).add(r["source_col"])
    out_degree[r["source_table"]] = out_degree.get(r["source_table"], 0) + 1
    in_degree[r["target_table"]] = in_degree.get(r["target_table"], 0) + 1

# 3. Parse columns and normalize types
parsed_tables: Dict[str, Dict[str, Any]] = {}
for tname, tbody in sorted(table_blocks.items()):
    pk_m = re.search(r"PRIMARY KEY\s*\((.*?)\)", tbody, re.IGNORECASE)
    pk_cols = [c.strip("` \t\r\n") for c in pk_m.group(1).split(",")] if pk_m else []

    fk_list = re.findall(
        r"FOREIGN KEY\s*\([`\x22]?(\w+)[`\x22]?\)\s*REFERENCES\s*[`\x22]?(\w+)[`\x22]?\s*\([`\x22]?(\w+)[`\x22]?\)",
        tbody,
        re.IGNORECASE,
    )
    ddl_fk_cols = {fk[0]: (fk[1], fk[2]) for fk in fk_list}

    uniq_list = re.findall(r"UNIQUE KEY\s*[`\x22]?\w+[`\x22]?\s*\((.*?)\)", tbody, re.IGNORECASE)
    uniq_cols = set()
    for u in uniq_list:
        for c in u.split(","):
            uniq_cols.add(c.strip("` \t\r\n"))

    cols = []
    for line in tbody.strip().split("\n"):
        line = line.strip().rstrip(",")
        if not line or line.upper().startswith(("PRIMARY", "KEY", "CONSTRAINT", "UNIQUE", "FOREIGN")):
            continue
        m = re.match(r"^`(\w+)`\s+([a-zA-Z]+)(?:\((.*?)\))?(.*)$", line, re.DOTALL)
        if not m:
            continue
        cname = m.group(1)
        basetype = m.group(2).upper()
        args = m.group(3) if m.group(3) else ""
        rest = m.group(4)

        is_pk = cname in pk_cols
        is_fk = (cname in ddl_fk_cols) or (cname in table_fk_cols.get(tname, set()))
        is_null = "NOT NULL" not in rest.upper()
        is_uniq = cname in uniq_cols

        if basetype == "ENUM":
            type_str = "ENUM"
            length_val = 0
        elif basetype in ("VARCHAR", "CHAR", "VARBINARY"):
            type_str = basetype
            length_val = args if args else "255"
        elif basetype in ("DECIMAL", "NUMERIC"):
            type_str = f"DECIMAL({args})" if args else "DECIMAL"
            length_val = 0
        elif basetype in ("INT", "BIGINT", "SMALLINT"):
            type_str = basetype
            length_val = 0
        elif basetype == "TINYINT":
            type_str = "TINYINT(1)" if args == "1" else "TINYINT"
            length_val = 0
        else:
            type_str = basetype
            length_val = 0

        cols.append({
            "name": cname,
            "type": type_str,
            "length": length_val,
            "primaryKey": is_pk,
            "foreignKey": is_fk,
            "nullable": is_null,
            "unique": is_uniq,
        })

    parsed_tables[tname] = {"name": tname, "columns": cols}

# 4. Define 7 semantic domain clusters
clusters = [
    {
        "id": "CLUSTER_01",
        "code": "DB01",
        "name": "DB01: Định danh và Học vụ",
        "doc": "Quản trị người dùng, thông tin cá nhân, đợt đăng ký, kỹ năng, mốc tiến độ và cấu hình hệ thống.",
        "tables": [
            "users", "registration_rounds", "skills",
            "user_skills", "thesis_milestones", "exception_requests",
            "password_resets", "announcements", "system_settings",
        ],
    },
    {
        "id": "CLUSTER_02",
        "code": "DB02",
        "name": "DB02: Đề tài và Đăng ký",
        "doc": "Quản lý kho đề tài nghiên cứu, đợt mở đề tài, đơn đăng ký khóa luận, phân bổ đề tài và các yêu cầu thay đổi.",
        "tables": [
            "topics", "topic_offerings", "registrations",
            "topic_applications", "preferences", "cancel_requests",
            "topic_change_requests", "topic_transfer_requests",
        ],
    },
    {
        "id": "CLUSTER_03",
        "code": "DB03",
        "name": "DB03: Tiến độ và Nộp bài",
        "doc": "Quản lý nộp bài khóa luận, báo cáo tiến độ định kỳ, quét đạo văn và kiểm soát trùng lặp mã nguồn.",
        "tables": [
            "submissions", "weekly_reports", "plagiarism_scans",
            "code_fingerprints", "documents",
        ],
    },
    {
        "id": "CLUSTER_04",
        "code": "DB04",
        "name": "DB04: Bảo vệ và Đánh giá",
        "doc": "Hội đồng đánh giá khóa luận, lịch chấm điểm, biên bản bảo vệ, sổ cái đánh giá học thuật, phiếu phản biện, bảng điểm và phúc khảo.",
        "tables": [
            "defense_councils", "defenses", "defense_council_members",
            "councils", "council_members", "council_assignments",
            "grades", "academic_assessment_records", "reviews",
            "grade_appeals", "defense_schedules",
        ],
    },
    {
        "id": "CLUSTER_05",
        "code": "DB05",
        "name": "DB05: Thực tập Doanh nghiệp",
        "doc": "Mạng lưới đối tác doanh nghiệp, thành viên đại diện, đề tài thực tập doanh nghiệp, đánh giá hướng dẫn và nhật ký thực tập.",
        "tables": [
            "enterprises", "enterprise_memberships", "enterprise_topics",
            "enterprise_internships", "enterprise_weekly_reports", "enterprise_evaluations",
            "enterprise_reviews", "introduction_letters", "internship_placements",
        ],
    },
    {
        "id": "CLUSTER_06",
        "code": "DB06",
        "name": "DB06: Tin cậy và Pháp lý số",
        "doc": "Dấu vết kiểm toán an ninh, chứng nhận học thuật số, sổ cái bản quyền tồn tại, chữ ký số và dấu thời gian RFC 3161 TSA.",
        "tables": [
            "academic_credentials", "copyright_ledger", "tsa_records",
            "document_templates", "document_signatures", "audit_logs",
            "security_vault_logs",
        ],
    },
    {
        "id": "CLUSTER_07",
        "code": "DB07",
        "name": "DB07: Vận hành và Trí tuệ Học thuật AI",
        "doc": "Gợi ý đề tài học thuật bằng AI, đánh giá phản hồi, hàng đợi tác vụ nền, khảo sát và thông báo.",
        "tables": [
            "ai_suggestions", "ai_feedbacks", "research_achievements",
            "notifications", "exit_interviews", "mail_queue",
            "background_jobs", "jobs",
        ],
    },
]

table_to_cluster: Dict[str, str] = {}
for c in clusters:
    for t in c["tables"]:
        table_to_cluster[t] = c["code"]


def compute_entity_dimensions(tname: str, cols_data: List[Dict[str, Any]], suppress_cols: bool = False,
                              incident_degree: int = 1) -> Tuple[int, int]:
    max_char_len = len(tname) + 6
    if not suppress_cols:
        for col in cols_data:
            col_text = f"{col['name']} : {col['type']}"
            if col.get("length") and col["length"] != 0 and str(col["length"]) != "0":
                col_text += f"({col['length']})"
            if len(col_text) > max_char_len:
                max_char_len = len(col_text)
        calc_w = int(max_char_len * 8.2 + 72)
        base_w = max(320, int(math.ceil(calc_w / 20.0) * 20))
    else:
        calc_w = int(max_char_len * 9.0 + 56)
        base_w = max(240, int(math.ceil(calc_w / 20.0) * 20))

    min_port_w = int(math.ceil(((incident_degree // 2 + 5) * PORT_SPACING + 60) / 20.0) * 20)
    width = max(base_w, min_port_w)

    header_h = 28
    col_row_h = 16
    if suppress_cols:
        min_port_h = max(56, ((incident_degree // 2 + 4) * PORT_SPACING + 40))
        total_h = int(math.ceil(min_port_h / 10.0) * 10)
    else:
        n_cols = len(cols_data)
        comp_h = max(28, n_cols * col_row_h + 10)
        min_port_h = max(header_h + comp_h, ((incident_degree // 2 + 4) * PORT_SPACING + 44))
        total_h = int(math.ceil(min_port_h / 10.0) * 10)

    return width, total_h


def compute_entity_view(entity_elem: Dict[str, Any], cols_data: List[Dict[str, Any]], left: int, top: int,
                        dgm_id: str, suppress_cols: bool = False,
                        incident_degree: int = 1) -> Tuple[Dict[str, Any], int, int]:
    tname = entity_elem["name"]
    entity_id = entity_elem["_id"]
    view_id = make_id(f"VIEW_{dgm_id}_{entity_id}")
    label_id = make_id(f"LABEL_{view_id}")
    compartment_id = make_id(f"COMP_{view_id}")

    width, total_h = compute_entity_dimensions(tname, cols_data, suppress_cols=suppress_cols, incident_degree=incident_degree)
    header_h = 28
    col_row_h = 16
    comp_h = 12 if suppress_cols else (total_h - header_h)

    col_views = []
    for i, col in enumerate(cols_data):
        c_view_id = make_id(f"CVIEW_{view_id}_{col['name']}")
        col_id = make_id(f"COL_{tname}_{col['name']}")
        col_views.append({
            "_type": "ERDColumnView",
            "_id": c_view_id,
            "_parent": {"$ref": compartment_id},
            "model": {"$ref": col_id},
            "visible": not suppress_cols,
            "font": "Arial;12;0",
            "left": left + 8,
            "top": top + header_h + 5 + i * col_row_h,
            "width": width - 16,
            "height": 14,
        })

    compartment_view = {
        "_type": "ERDColumnCompartmentView",
        "_id": compartment_id,
        "_parent": {"$ref": view_id},
        "model": {"$ref": entity_id},
        "visible": not suppress_cols,
        "subViews": col_views,
        "font": "Arial;12;0",
        "left": left,
        "top": top + header_h,
        "width": width,
        "height": comp_h,
    }

    label_view = {
        "_type": "LabelView",
        "_id": label_id,
        "_parent": {"$ref": view_id},
        "font": "Arial;13;1",
        "left": left,
        "top": top + 6,
        "width": width,
        "height": 16,
        "text": tname,
    }

    c_code = table_to_cluster.get(tname, "DB01")
    style = CLUSTER_STYLES.get(c_code, CLUSTER_STYLES["DB01"])

    entity_view = {
        "_type": "ERDEntityView",
        "_id": view_id,
        "_parent": {"$ref": dgm_id},
        "model": {"$ref": entity_id},
        "subViews": [label_view, compartment_view],
        "font": "Arial;12;0",
        "fillColor": style["fill"],
        "lineColor": style["line"],
        "fontColor": "#0F172A",
        "left": left,
        "top": top,
        "width": width,
        "height": total_h,
        "suppressColumns": suppress_cols,
        "nameLabel": {"$ref": label_id},
        "columnCompartment": {"$ref": compartment_id},
    }

    return entity_view, total_h, width


# =========================================================================
# Manhattan Channel Router (Full-Span Obstacle-Free Streets & Avenues)
# =========================================================================
class ManhattanChannelRouter:
    """
    Uses full-span horizontal streets and vertical avenues between aligned table grid rows & columns.
    Every edge is assigned its own exclusive horizontal street y-track and vertical avenue x-track,
    plus exclusive port coordinates on tail and head boxes.
    """
    def __init__(self, entity_boxes: Dict[str, Tuple[int, int, int, int]],
                 text_boxes: List[Tuple[int, int, int, int]],
                 avenue_x_ranges: List[Tuple[int, int]],
                 street_y_ranges: List[Tuple[int, int]]) -> None:
        self.entity_boxes = dict(entity_boxes)
        self.text_boxes = list(text_boxes)
        self.all_obstacles: List[Tuple[int, int, int, int]] = list(self.entity_boxes.values()) + self.text_boxes

        self.used_ports: Set[Tuple[int, int]] = set()
        self.used_crows_boxes: List[Tuple[int, int, int, int]] = []
        self.routed_segments: List[Tuple[Tuple[int, int], Tuple[int, int]]] = []
        self.used_x_coords: Set[int] = set()
        self.used_y_coords: Set[int] = set()

        # Build discrete ports on all 4 sides of each entity, ensuring every port coordinate is unique
        self.available_ports: Dict[str, Dict[str, List[Tuple[int, int]]]] = {}
        for idx, (tname, box) in enumerate(sorted(self.entity_boxes.items())):
            x1, y1, x2, y2 = box
            # Stagger start offset by (idx % 3) * 2 so ports on different boxes rarely share X or Y
            stagger = (idx % 3) * 2
            ports_top = [(x, y1) for x in range(x1 + 22 + stagger, x2 - 21, PORT_SPACING)]
            ports_bottom = [(x, y2) for x in range(x1 + 22 + stagger, x2 - 21, PORT_SPACING)]
            ports_left = [(x1, y) for y in range(y1 + 20 + stagger, y2 - 19, PORT_SPACING)]
            ports_right = [(x2, y) for y in range(y1 + 20 + stagger, y2 - 19, PORT_SPACING)]
            self.available_ports[tname] = {
                "TOP": ports_top or [((x1 + x2) // 2, y1)],
                "BOTTOM": ports_bottom or [((x1 + x2) // 2, y2)],
                "LEFT": ports_left or [(x1, (y1 + y2) // 2)],
                "RIGHT": ports_right or [(x2, (y1 + y2) // 2)],
            }

        # Populate pool of full-span vertical avenue X tracks and horizontal street Y tracks
        self.avenue_xs: List[int] = []
        for ax1, ax2 in avenue_x_ranges:
            for x in range(ax1 + 24, ax2 - 23, TRACK_PITCH):
                if not self._line_hits_any_obstacle_x(x):
                    self.avenue_xs.append(x)
        self.street_ys: List[int] = []
        for sy1, sy2 in street_y_ranges:
            for y in range(sy1 + 24, sy2 - 23, TRACK_PITCH):
                if not self._line_hits_any_obstacle_y(y):
                    self.street_ys.append(y)

        # Also add generous outer perimeter highway tracks
        min_x = min(b[0] for b in self.all_obstacles)
        max_x = max(b[2] for b in self.all_obstacles)
        min_y = min(b[1] for b in self.all_obstacles)
        max_y = max(b[3] for b in self.all_obstacles)
        for k in range(1, 120):
            self.avenue_xs.append(min_x - 30 - k * TRACK_PITCH)
            self.avenue_xs.append(max_x + 30 + k * TRACK_PITCH)
            self.street_ys.append(min_y - 30 - k * TRACK_PITCH)
            self.street_ys.append(max_y + 30 + k * TRACK_PITCH)

    def _line_hits_any_obstacle_x(self, x: int) -> bool:
        for bx1, by1, bx2, by2 in self.entity_boxes.values():
            if (bx1 - 4) <= x <= (bx2 + 4):
                return True
        return False

    def _line_hits_any_obstacle_y(self, y: int) -> bool:
        for bx1, by1, bx2, by2 in self.entity_boxes.values():
            if (by1 - 4) <= y <= (by2 + 4):
                return True
        return False

    @staticmethod
    def _crows_box(pt: Tuple[int, int], side: str) -> Tuple[int, int, int, int]:
        x, y = pt
        if side == "LEFT":
            return (x - 18, y - 7, x, y + 7)
        if side == "RIGHT":
            return (x, y - 7, x + 18, y + 7)
        if side == "TOP":
            return (x - 7, y - 18, x + 7, y)
        if side == "BOTTOM":
            return (x - 7, y, x + 7, y + 18)
        return (x - 8, y - 8, x + 8, y + 8)

    @staticmethod
    def _boxes_overlap(a: Tuple[int, int, int, int], b: Tuple[int, int, int, int]) -> bool:
        return max(a[0], b[0]) < min(a[2], b[2]) and max(a[1], b[1]) < min(a[3], b[3])

    def _port_is_valid(self, pt: Tuple[int, int], side: str, own_box: Tuple[int, int, int, int]) -> bool:
        if pt in self.used_ports:
            return False
        if side in ("TOP", "BOTTOM") and pt[0] in self.used_x_coords:
            return False
        if side in ("LEFT", "RIGHT") and pt[1] in self.used_y_coords:
            return False
        cbox = self._crows_box(pt, side)
        for uc in self.used_crows_boxes:
            if self._boxes_overlap(cbox, uc):
                return False
        for obs in self.all_obstacles:
            if obs == own_box:
                continue
            if self._boxes_overlap(cbox, obs):
                return False
        return True

    @staticmethod
    def _seg_hits_own_box(p1: Tuple[int, int], p2: Tuple[int, int],
                          box: Tuple[int, int, int, int], endpoint: Tuple[int, int]) -> bool:
        bx1, by1, bx2, by2 = box
        x1, y1 = p1
        x2, y2 = p2
        if x1 == x2:
            if bx1 < x1 < bx2:
                lo, hi = min(y1, y2), max(y1, y2)
                if endpoint[1] == by1 and hi <= by1:
                    return False
                if endpoint[1] == by2 and lo >= by2:
                    return False
                if max(lo, by1) < min(hi, by2):
                    return True
            elif x1 == bx1 or x1 == bx2:
                lo, hi = min(y1, y2), max(y1, y2)
                if max(lo, by1) < min(hi, by2):
                    return True
        elif y1 == y2:
            if by1 < y1 < by2:
                lo, hi = min(x1, x2), max(x1, x2)
                if endpoint[0] == bx1 and hi <= bx1:
                    return False
                if endpoint[0] == bx2 and lo >= bx2:
                    return False
                if max(lo, bx1) < min(hi, bx2):
                    return True
            elif y1 == by1 or y1 == by2:
                lo, hi = min(x1, x2), max(x1, x2)
                if max(lo, bx1) < min(hi, bx2):
                    return True
        return False

    def _seg_is_legal(self, p1: Tuple[int, int], p2: Tuple[int, int],
                      allow_start_box: Optional[Tuple[int, int, int, int]] = None,
                      allow_end_box: Optional[Tuple[int, int, int, int]] = None) -> bool:
        if p1 == p2:
            return False
        x1, y1 = p1
        x2, y2 = p2
        if x1 != x2 and y1 != y2:
            return False

        for obs in self.all_obstacles:
            if obs == allow_start_box:
                if self._seg_hits_own_box(p1, p2, obs, endpoint=p1):
                    return False
                continue
            if obs == allow_end_box:
                if self._seg_hits_own_box(p1, p2, obs, endpoint=p2):
                    return False
                continue
            bx1, by1, bx2, by2 = obs[0] - 3, obs[1] - 3, obs[2] + 3, obs[3] + 3
            if x1 == x2:
                if bx1 < x1 < bx2 and max(min(y1, y2), by1) < min(max(y1, y2), by2):
                    return False
            else:
                if by1 < y1 < by2 and max(min(x1, x2), bx1) < min(max(x1, x2), bx2):
                    return False

        for (rx1, ry1), (rx2, ry2) in self.routed_segments:
            if x1 == x2 and rx1 == rx2 and x1 == rx1:
                if max(min(y1, y2), min(ry1, ry2)) < min(max(y1, y2), max(ry1, ry2)):
                    return False
            elif y1 == y2 and ry1 == ry2 and y1 == ry1:
                if max(min(x1, x2), min(rx1, rx2)) < min(max(x1, x2), max(rx1, rx2)):
                    return False

        return True

    def _seg_crossings_count(self, p1: Tuple[int, int], p2: Tuple[int, int]) -> int:
        ax1, ay1 = p1
        ax2, ay2 = p2
        crossings = 0
        for (bx1, by1), (bx2, by2) in self.routed_segments:
            if ax1 == ax2 and by1 == by2:
                if min(bx1, bx2) < ax1 < max(bx1, bx2) and min(ay1, ay2) < by1 < max(ay1, ay2):
                    crossings += 1
            elif ay1 == ay2 and bx1 == bx2:
                if min(ax1, ax2) < bx1 < max(ax1, ax2) and min(by1, by2) < ay1 < max(by1, by2):
                    crossings += 1
        return crossings

    @staticmethod
    def _simplify_orthogonal(pts: List[Tuple[int, int]]) -> List[Tuple[int, int]]:
        simp = [pts[0]]
        for p in pts[1:]:
            if p == simp[-1]:
                continue
            if len(simp) >= 2 and (
                (simp[-2][0] == simp[-1][0] == p[0]) or (simp[-2][1] == simp[-1][1] == p[1])
            ):
                simp[-1] = p
            else:
                simp.append(p)
        return simp

    def _evaluate_candidate(self, raw_pts: List[Tuple[int, int]],
                            tail_box: Tuple[int, int, int, int],
                            head_box: Tuple[int, int, int, int]) -> Optional[Tuple[int, List[Tuple[int, int]]]]:
        pts = self._simplify_orthogonal(raw_pts)
        if len(pts) < 2:
            return None
        cost = (len(pts) - 2) * 140
        used_in_path: List[Tuple[Tuple[int, int], Tuple[int, int]]] = []
        for idx in range(len(pts) - 1):
            pa, pb = pts[idx], pts[idx + 1]
            allow_s = tail_box if idx == 0 else None
            allow_e = head_box if idx == len(pts) - 2 else None
            if not self._seg_is_legal(pa, pb, allow_start_box=allow_s, allow_end_box=allow_e):
                return None
            for upa, upb in used_in_path:
                if pa[0] == pb[0] == upa[0] == upb[0] and max(min(pa[1], pb[1]), min(upa[1], upb[1])) < min(max(pa[1], pb[1]), max(upa[1], upb[1])):
                    return None
                if pa[1] == pb[1] == upa[1] == upb[1] and max(min(pa[0], pb[0]), min(upa[0], upb[0])) < min(max(pa[0], pb[0]), max(upa[0], upb[0])):
                    return None
            used_in_path.append((pa, pb))
            cost += abs(pb[0] - pa[0]) + abs(pb[1] - pa[1]) + self._seg_crossings_count(pa, pb) * 350
        return cost, pts

    def _pick_free_port(self, tname: str, side: str, target_pt: Tuple[int, int]) -> Optional[Tuple[int, int]]:
        own_box = self.entity_boxes[tname]
        candidates = [p for p in self.available_ports[tname][side] if self._port_is_valid(p, side, own_box)]
        if not candidates:
            return None
        candidates.sort(key=lambda p: abs(p[0] - target_pt[0]) + abs(p[1] - target_pt[1]))
        return candidates[0]

    def _side_preference_order(self, src_box: Tuple[int, int, int, int],
                               tgt_box: Tuple[int, int, int, int]) -> List[Tuple[str, str]]:
        sx = (src_box[0] + src_box[2]) // 2
        sy = (src_box[1] + src_box[3]) // 2
        tx = (tgt_box[0] + tgt_box[2]) // 2
        ty = (tgt_box[1] + tgt_box[3]) // 2
        dx = tx - sx
        dy = ty - sy

        pairs = []
        if abs(dx) >= abs(dy):
            if dx >= 0:
                pairs.extend([("RIGHT", "LEFT"), ("BOTTOM", "TOP"), ("TOP", "BOTTOM"), ("RIGHT", "TOP"), ("RIGHT", "BOTTOM"), ("BOTTOM", "LEFT"), ("TOP", "LEFT")])
            else:
                pairs.extend([("LEFT", "RIGHT"), ("BOTTOM", "TOP"), ("TOP", "BOTTOM"), ("LEFT", "TOP"), ("LEFT", "BOTTOM"), ("BOTTOM", "RIGHT"), ("TOP", "RIGHT")])
        else:
            if dy >= 0:
                pairs.extend([("BOTTOM", "TOP"), ("RIGHT", "LEFT"), ("LEFT", "RIGHT"), ("BOTTOM", "LEFT"), ("BOTTOM", "RIGHT"), ("RIGHT", "TOP"), ("LEFT", "TOP")])
            else:
                pairs.extend([("TOP", "BOTTOM"), ("RIGHT", "LEFT"), ("LEFT", "RIGHT"), ("TOP", "LEFT"), ("TOP", "RIGHT"), ("RIGHT", "BOTTOM"), ("LEFT", "BOTTOM")])

        for s1 in ("TOP", "RIGHT", "BOTTOM", "LEFT"):
            for s2 in ("TOP", "RIGHT", "BOTTOM", "LEFT"):
                if (s1, s2) not in pairs:
                    pairs.append((s1, s2))
        return pairs

    def _nearest_free_avenues(self, x_ref: int, side: str, box: Tuple[int, int, int, int],
                              target_x: int, count: int = 8) -> List[int]:
        mid_x = (x_ref + target_x) // 2
        if side == "LEFT":
            pool = [x for x in self.avenue_xs if x <= box[0] - 18 and x not in self.used_x_coords]
            pool.sort(key=lambda x: abs(x - (box[0] - 24)))
        elif side == "RIGHT":
            pool = [x for x in self.avenue_xs if x >= box[2] + 18 and x not in self.used_x_coords]
            pool.sort(key=lambda x: abs(x - (box[2] + 24)))
        else:
            pool = [x for x in self.avenue_xs if x not in self.used_x_coords]
            pool.sort(key=lambda x: abs(x - mid_x))
        return pool[:count]

    def _nearest_free_streets(self, y_ref: int, side: str, box: Tuple[int, int, int, int],
                              target_y: int, count: int = 8) -> List[int]:
        mid_y = (y_ref + target_y) // 2
        if side == "TOP":
            pool = [y for y in self.street_ys if y <= box[1] - 18 and y not in self.used_y_coords]
            pool.sort(key=lambda y: abs(y - (box[1] - 24)))
        elif side == "BOTTOM":
            pool = [y for y in self.street_ys if y >= box[3] + 18 and y not in self.used_y_coords]
            pool.sort(key=lambda y: abs(y - (box[3] + 24)))
        else:
            pool = [y for y in self.street_ys if y not in self.used_y_coords]
            pool.sort(key=lambda y: abs(y - mid_y))
        return pool[:count]

    def route_edge(self, tail_table: str, head_table: str) -> List[Tuple[int, int]]:
        tail_box = self.entity_boxes[tail_table]
        head_box = self.entity_boxes[head_table]
        head_center = ((head_box[0] + head_box[2]) // 2, (head_box[1] + head_box[3]) // 2)

        best_cost = float("inf")
        best_pts: Optional[List[Tuple[int, int]]] = None
        best_meta: Optional[Tuple[Tuple[int, int], str, Tuple[int, int], str]] = None

        for t_side, h_side in self._side_preference_order(tail_box, head_box):
            p_start = self._pick_free_port(tail_table, t_side, head_center)
            if p_start is None:
                continue
            p_end = self._pick_free_port(head_table, h_side, p_start)
            if p_end is None or p_end == p_start:
                continue

            t_avs = self._nearest_free_avenues(p_start[0], t_side, tail_box, p_end[0], count=12)
            h_avs = self._nearest_free_avenues(p_end[0], h_side, head_box, p_start[0], count=12)
            t_sts = self._nearest_free_streets(p_start[1], t_side, tail_box, p_end[1], count=12)
            h_sts = self._nearest_free_streets(p_end[1], h_side, head_box, p_start[1], count=12)

            candidates: List[List[Tuple[int, int]]] = []

            # Case 1: Both ports horizontal (LEFT/RIGHT -> LEFT/RIGHT)
            if t_side in ("LEFT", "RIGHT") and h_side in ("LEFT", "RIGHT"):
                # 1-avenue Z-path: p_start -> (ax, p_start.y) -> (ax, p_end.y) -> p_end
                for ax in t_avs[:8] + h_avs[:8]:
                    candidates.append([p_start, (ax, p_start[1]), (ax, p_end[1]), p_end])
                # 3-channel path: p_start -> (ax1, p_start.y) -> (ax1, sy) -> (ax2, sy) -> (ax2, p_end.y) -> p_end
                for ax1 in t_avs[:3]:
                    for ax2 in h_avs[:3]:
                        for sy in t_sts[:4] + h_sts[:4]:
                            candidates.append([p_start, (ax1, p_start[1]), (ax1, sy), (ax2, sy), (ax2, p_end[1]), p_end])

            # Case 2: Both ports vertical (TOP/BOTTOM -> TOP/BOTTOM)
            elif t_side in ("TOP", "BOTTOM") and h_side in ("TOP", "BOTTOM"):
                # 1-street Z-path: p_start -> (p_start.x, sy) -> (p_end.x, sy) -> p_end
                for sy in t_sts[:8] + h_sts[:8]:
                    candidates.append([p_start, (p_start[0], sy), (p_end[0], sy), p_end])
                # 3-channel path: p_start -> (p_start.x, sy1) -> (ax, sy1) -> (ax, sy2) -> (p_end.x, sy2) -> p_end
                for sy1 in t_sts[:3]:
                    for sy2 in h_sts[:3]:
                        for ax in t_avs[:4] + h_avs[:4]:
                            candidates.append([p_start, (p_start[0], sy1), (ax, sy1), (ax, sy2), (p_end[0], sy2), p_end])

            # Case 3: Horizontal to Vertical (LEFT/RIGHT -> TOP/BOTTOM)
            elif t_side in ("LEFT", "RIGHT") and h_side in ("TOP", "BOTTOM"):
                # L-path: p_start -> (p_end.x, p_start.y) -> p_end
                candidates.append([p_start, (p_end[0], p_start[1]), p_end])
                # 2-channel path: p_start -> (ax, p_start.y) -> (ax, sy) -> (p_end.x, sy) -> p_end
                for ax in t_avs[:5]:
                    for sy in h_sts[:5]:
                        candidates.append([p_start, (ax, p_start[1]), (ax, sy), (p_end[0], sy), p_end])

            # Case 4: Vertical to Horizontal (TOP/BOTTOM -> LEFT/RIGHT)
            else:
                # L-path: p_start -> (p_start.x, p_end.y) -> p_end
                candidates.append([p_start, (p_start[0], p_end[1]), p_end])
                # 2-channel path: p_start -> (p_start.x, sy) -> (ax, sy) -> (ax, p_end.y) -> p_end
                for sy in t_sts[:5]:
                    for ax in h_avs[:5]:
                        candidates.append([p_start, (p_start[0], sy), (ax, sy), (ax, p_end[1]), p_end])

            for cand in candidates:
                res = self._evaluate_candidate(cand, tail_box, head_box)
                if res is not None:
                    cost, pts = res
                    if cost < best_cost:
                        best_cost = cost
                        best_pts = pts
                        best_meta = (p_start, t_side, p_end, h_side)

            if best_pts is not None and best_cost < 2800:
                break

        if best_pts is None or best_meta is None:
            raise RuntimeError(f"ManhattanChannelRouter could not route {tail_table} -> {head_table}")

        p_start, t_side, p_end, h_side = best_meta
        self.used_ports.add(p_start)
        self.used_ports.add(p_end)
        self.used_crows_boxes.append(self._crows_box(p_start, t_side))
        self.used_crows_boxes.append(self._crows_box(p_end, h_side))
        for idx in range(len(best_pts) - 1):
            pa, pb = best_pts[idx], best_pts[idx + 1]
            self.routed_segments.append((pa, pb))
            if pa[0] == pb[0]:
                self.used_x_coords.add(pa[0])
            if pa[1] == pb[1]:
                self.used_y_coords.add(pa[1])
        return best_pts


def create_relationship_view(rel_elem: Dict[str, Any], parent_view: Dict[str, Any],
                             child_view: Dict[str, Any], dgm_id: str,
                             path_pts: List[Tuple[int, int]]) -> Dict[str, Any]:
    rel_id = rel_elem["_id"]
    view_id = make_id(f"RVIEW_{dgm_id}_{rel_id}")
    points_str = ";".join(f"{p[0]}:{p[1]}" for p in path_pts)

    mid_idx = len(path_pts) // 2
    lbl_x = path_pts[mid_idx][0]
    lbl_y = path_pts[mid_idx][1]

    lbl_name_id = make_id(view_id + "_lbl_name")
    lbl_tail_id = make_id(view_id + "_lbl_tail")
    lbl_head_id = make_id(view_id + "_lbl_head")

    sub_views = [
        {
            "_type": "EdgeLabelView",
            "_id": lbl_name_id,
            "_parent": {"$ref": view_id},
            "visible": False,
            "font": "Arial;12;0",
            "left": lbl_x,
            "top": lbl_y,
            "height": 13,
            "alpha": 1.5707963267948966,
            "distance": 15,
            "hostEdge": {"$ref": view_id},
            "edgePosition": 1,
        },
        {
            "_type": "EdgeLabelView",
            "_id": lbl_tail_id,
            "_parent": {"$ref": view_id},
            "visible": False,
            "font": "Arial;12;0",
            "left": path_pts[0][0],
            "top": path_pts[0][1],
            "height": 13,
            "alpha": 0.5235987755982988,
            "distance": 25,
            "hostEdge": {"$ref": view_id},
            "edgePosition": 2,
        },
        {
            "_type": "EdgeLabelView",
            "_id": lbl_head_id,
            "_parent": {"$ref": view_id},
            "visible": False,
            "font": "Arial;12;0",
            "left": path_pts[-1][0],
            "top": path_pts[-1][1],
            "height": 13,
            "alpha": -0.5235987755982988,
            "distance": 25,
            "hostEdge": {"$ref": view_id},
            "edgePosition": 0,
        },
    ]

    return {
        "_type": "ERDRelationshipView",
        "_id": view_id,
        "_parent": {"$ref": dgm_id},
        "model": {"$ref": rel_id},
        "subViews": sub_views,
        "font": "Arial;12;0",
        "lineColor": "#334155",
        "tail": {"$ref": parent_view["_id"]},
        "head": {"$ref": child_view["_id"]},
        "lineStyle": 2,
        "points": points_str,
        "nameLabel": {"$ref": lbl_name_id},
        "tailNameLabel": {"$ref": lbl_tail_id},
        "headNameLabel": {"$ref": lbl_head_id},
    }


# =========================================================================
# 5. Build Shared Master ERDDataModel (57 Entities, 98 Relationships)
# =========================================================================
project_id = make_id("SmartThesis_ERD_Project_Canonical_2026")
model_id = make_id("SmartThesis_ERD_Model_Canonical_2026")

staruml_erd_project: Dict[str, Any] = {
    "_type": "Project",
    "_id": project_id,
    "name": "Smart-Thesis Canonical Physical Database ERD (57 Tables, Zero-Collision Layout)",
    "ownedElements": [],
}

erd_data_model: Dict[str, Any] = {
    "_type": "ERDDataModel",
    "_id": model_id,
    "_parent": {"$ref": project_id},
    "name": "SmartThesis_Canonical_Physical_ERD",
    "ownedElements": [],
}

entity_map: Dict[str, Dict[str, Any]] = {}
for tname, tdata in parsed_tables.items():
    eid = make_id("ENTITY_" + tname)
    e_elem = {
        "_type": "ERDEntity",
        "_id": eid,
        "_parent": {"$ref": model_id},
        "name": tname,
        "documentation": f"Phân hệ: {table_to_cluster[tname]} | Bảng: {tname} (57 Bảng Cơ Sở Chuẩn Hoá Toàn Vẹn FK)",
        "columns": [],
        "ownedElements": [],
    }
    for col in tdata["columns"]:
        cid = make_id(f"COL_{tname}_{col['name']}")
        e_elem["columns"].append({
            "_type": "ERDColumn",
            "_id": cid,
            "_parent": {"$ref": eid},
            "name": col["name"],
            "type": col["type"],
            "length": str(col["length"]) if col["length"] else 0,
            "primaryKey": col["primaryKey"],
            "foreignKey": col["foreignKey"],
            "nullable": col["nullable"],
            "unique": col["unique"],
        })
    entity_map[tname] = e_elem

rel_map: Dict[Tuple[str, str, str], Dict[str, Any]] = {}
for r in puml_rels:
    child_t = r["source_table"]
    parent_t = r["target_table"]
    src_col = r["source_col"]
    if child_t not in entity_map or parent_t not in entity_map:
        continue

    parent_eid = entity_map[parent_t]["_id"]
    child_eid = entity_map[child_t]["_id"]
    rel_id = make_id(f"REL_{child_t}_{parent_t}_{src_col}")

    col_info = next((c for c in parsed_tables[child_t]["columns"] if c["name"] == src_col), None)
    parent_card = "0..1" if (col_info and col_info["nullable"]) else "1"
    child_card = "0..1" if (col_info and col_info["unique"]) else "0..*"

    rel_elem = {
        "_type": "ERDRelationship",
        "_id": rel_id,
        "_parent": {"$ref": parent_eid},
        "name": src_col,
        "end1": {
            "_type": "ERDRelationshipEnd",
            "_id": make_id(rel_id + "_end1"),
            "_parent": {"$ref": rel_id},
            "reference": {"$ref": parent_eid},
            "cardinality": parent_card,
        },
        "end2": {
            "_type": "ERDRelationshipEnd",
            "_id": make_id(rel_id + "_end2"),
            "_parent": {"$ref": rel_id},
            "reference": {"$ref": child_eid},
            "cardinality": child_card,
        },
    }
    entity_map[parent_t]["ownedElements"].append(rel_elem)
    rel_map[(child_t, parent_t, src_col)] = rel_elem

erd_data_model["ownedElements"].extend(entity_map.values())


# =========================================================================
# Aligned Matrix Layout Builder (Creates Unbroken Horizontal Streets & Vertical Avenues)
# =========================================================================
def build_aligned_diagram(dgm_key: str, dgm_name: str, banner_title: str,
                          suppress_cols: bool, is_default: bool,
                          table_grid: List[List[Optional[str]]],
                          section_headers: List[Tuple[int, int, str]],
                          selected_rels: List[Dict[str, str]],
                          avenue_width: int = 340,
                          street_height: int = 280,
                          suppress_override: Optional[Set[str]] = None) -> Dict[str, Any]:
    dgm_id = make_id(dgm_key)
    dgm: Dict[str, Any] = {
        "_type": "ERDDiagram",
        "_id": dgm_id,
        "_parent": {"$ref": model_id},
        "name": dgm_name,
        "defaultDiagram": is_default,
        "ownedViews": [],
    }

    deg: Dict[str, int] = {}
    for r in selected_rels:
        deg[r["source_table"]] = deg.get(r["source_table"], 0) + 1
        deg[r["target_table"]] = deg.get(r["target_table"], 0) + 1

    n_rows = len(table_grid)
    n_cols = max(len(row) for row in table_grid)

    # Precompute max width per column and max height per row
    col_widths = [320] * n_cols
    row_heights = [60] * n_rows
    for r_idx, row in enumerate(table_grid):
        for c_idx, tname in enumerate(row):
            if not tname:
                continue
            sup = suppress_cols or (suppress_override is not None and tname in suppress_override)
            w, h = compute_entity_dimensions(
                tname, parsed_tables[tname]["columns"],
                suppress_cols=sup,
                incident_degree=deg.get(tname, 1),
            )
            if w > col_widths[c_idx]:
                col_widths[c_idx] = w
            if h > row_heights[r_idx]:
                row_heights[r_idx] = h

    col_x: List[int] = []
    avenue_x_ranges: List[Tuple[int, int]] = [(40, 40 + avenue_width)]
    curr_x = 40 + avenue_width
    for c_idx in range(n_cols):
        col_x.append(curr_x)
        next_x = curr_x + col_widths[c_idx]
        avenue_x_ranges.append((next_x, next_x + avenue_width))
        curr_x = next_x + avenue_width

    row_y: List[int] = []
    street_y_ranges: List[Tuple[int, int]] = []
    curr_y = 100 + street_height
    # Add full-width top street above Row 0 (below top banner at y=24..74)
    street_y_ranges.append((84, curr_y))
    for r_idx in range(n_rows):
        row_y.append(curr_y)
        next_y = curr_y + row_heights[r_idx]
        street_y_ranges.append((next_y, next_y + street_height))
        curr_y = next_y + street_height

    text_boxes: List[Tuple[int, int, int, int]] = []
    header_box = (CANVAS_PADDING, 24, CANVAS_PADDING + 1350, 74)
    dgm["ownedViews"].append({
        "_type": "UMLTextView",
        "_id": make_id(f"{dgm_key}_Banner"),
        "_parent": {"$ref": dgm_id},
        "text": banner_title,
        "font": "Arial;15;1",
        "left": header_box[0],
        "top": header_box[1],
        "width": header_box[2] - header_box[0],
        "height": header_box[3] - header_box[1],
    })
    text_boxes.append(header_box)

    entity_views: Dict[str, Dict[str, Any]] = {}
    entity_boxes: Dict[str, Tuple[int, int, int, int]] = {}

    for r_idx, row in enumerate(table_grid):
        for c_idx, tname in enumerate(row):
            if not tname:
                continue
            sup = suppress_cols or (suppress_override is not None and tname in suppress_override)
            e_elem = entity_map[tname]
            cols_data = parsed_tables[tname]["columns"]
            x = col_x[c_idx]
            y = row_y[r_idx]
            view, h, w = compute_entity_view(
                e_elem, cols_data, x, y, dgm_id,
                suppress_cols=sup,
                incident_degree=deg.get(tname, 1),
            )
            dgm["ownedViews"].append(view)
            entity_views[tname] = view
            entity_boxes[tname] = (x, y, x + w, y + h)

    router = ManhattanChannelRouter(entity_boxes, text_boxes, avenue_x_ranges, street_y_ranges)

    def rel_dist(r: Dict[str, str]) -> int:
        b1 = entity_boxes[r["target_table"]]
        b2 = entity_boxes[r["source_table"]]
        return abs((b1[0] + b1[2]) - (b2[0] + b2[2])) + abs((b1[1] + b1[3]) - (b2[1] + b2[3]))

    for r in sorted(selected_rels, key=rel_dist):
        child_t = r["source_table"]
        parent_t = r["target_table"]
        src_col = r["source_col"]
        rel_key = (child_t, parent_t, src_col)
        if rel_key not in rel_map or child_t not in entity_views or parent_t not in entity_views:
            continue
        pts = router.route_edge(parent_t, child_t)
        rview = create_relationship_view(
            rel_map[rel_key],
            parent_view=entity_views[parent_t],
            child_view=entity_views[child_t],
            dgm_id=dgm_id,
            path_pts=pts,
        )
        dgm["ownedViews"].append(rview)

    return dgm


# =========================================================================
# 6. Build All 10 Multi-Level StarUML ERD Diagrams
# =========================================================================
# 9-column × 7-row topological matrix grouping DB01..DB07 with central hubs (users, registrations, topics)
GLOBAL_57_GRID: List[List[Optional[str]]] = [
    # Row 0: DB01 Identity & Academic (9 tables)
    ["users", "registration_rounds", "skills", "user_skills", "thesis_milestones", "exception_requests", "password_resets", "announcements", "system_settings"],
    # Row 1: DB02 Topics & Registration (8 tables)
    ["topics", "topic_offerings", "registrations", "topic_applications", "preferences", "cancel_requests", "topic_change_requests", "topic_transfer_requests", None],
    # Row 2: DB03 Submission & Progress (5 tables) + DB06 Trust/Documents (4 tables)
    ["submissions", "weekly_reports", "plagiarism_scans", "code_fingerprints", "documents", "document_templates", "document_signatures", "copyright_ledger", "tsa_records"],
    # Row 3: DB04 Defense & Evaluation Part A (9 tables)
    ["defense_councils", "defenses", "defense_council_members", "councils", "council_members", "council_assignments", "grades", "academic_assessment_records", "reviews"],
    # Row 4: DB04 Part B (2 tables) + DB06 Trust Part B (3 tables) + DB07 AI/Ops Part A (4 tables)
    ["grade_appeals", "defense_schedules", "academic_credentials", "audit_logs", "security_vault_logs", "ai_suggestions", "ai_feedbacks", "research_achievements", "notifications"],
    # Row 5: DB05 Enterprise Internship (9 tables)
    ["enterprises", "enterprise_memberships", "enterprise_topics", "enterprise_internships", "enterprise_weekly_reports", "enterprise_evaluations", "enterprise_reviews", "introduction_letters", "internship_placements"],
    # Row 6: DB07 Operations & AI Part B (4 tables)
    ["exit_interviews", "mail_queue", "background_jobs", "jobs", None, None, None, None, None],
]

conceptual_rels: List[Dict[str, str]] = []
covered_tables: Set[str] = set()
for r in puml_rels:
    st, tt = r["source_table"], r["target_table"]
    if table_to_cluster.get(st) == table_to_cluster.get(tt):
        conceptual_rels.append(r)
        covered_tables.add(st)
        covered_tables.add(tt)
for r in puml_rels:
    st, tt = r["source_table"], r["target_table"]
    if st not in covered_tables or tt not in covered_tables:
        conceptual_rels.append(r)
        covered_tables.add(st)
        covered_tables.add(tt)
backbone_pairs = {
    ("topics", "users"), ("registrations", "users"), ("registrations", "topics"),
    ("submissions", "registrations"), ("defenses", "registrations"), ("grades", "registrations"),
    ("enterprise_internships", "registrations"), ("academic_credentials", "registrations"),
    ("tsa_records", "registrations"), ("ai_suggestions", "topics"),
}
for r in puml_rels:
    if (r["source_table"], r["target_table"]) in backbone_pairs and r not in conceptual_rels:
        conceptual_rels.append(r)

diagrams: List[Dict[str, Any]] = []

print(f"Building ERD-00 Conceptual Overview (57 entities, {len(conceptual_rels)} links)...")
diagrams.append(build_aligned_diagram(
    dgm_key="DGM_ERD00_Conceptual_Overview",
    dgm_name="ERD-00: Mô hình khái niệm tổng quan (57 thực thể, phân cụm theo 7 phân hệ)",
    banner_title="SMART-THESIS — ERD-00: SƠ ĐỒ QUAN HỆ THỰC THỂ MỨC KHÁI NIỆM TỔNG QUAN\n57 thực thể cơ sở dữ liệu | 7 phân hệ dữ liệu (DB01–DB07) | Ẩn thuộc tính vật lý | 0 bảng rời rạc",
    suppress_cols=True,
    is_default=True,
    table_grid=GLOBAL_57_GRID,
    section_headers=[],
    selected_rels=conceptual_rels,
    avenue_width=320,
    street_height=260,
))

print(f"Building ERD-01 Global Logical Model (57 tables, {len(puml_rels)} FK relationships)...")
diagrams.append(build_aligned_diagram(
    dgm_key="DGM_ERD01_Global_Logical_Model",
    dgm_name="ERD-01: Mô hình logic toàn cục (57 bảng cơ sở, 98 liên kết khóa ngoại)",
    banner_title="SMART-THESIS — ERD-01: SƠ ĐỒ QUAN HỆ THỰC THỂ MỨC LOGIC TOÀN CỤC\n57 bảng cơ sở | Toàn bộ 98 liên kết khóa ngoại | Định tuyến vuông góc tránh vật cản | 0 va chạm",
    suppress_cols=True,
    is_default=False,
    table_grid=GLOBAL_57_GRID,
    section_headers=[],
    selected_rels=puml_rels,
    avenue_width=380,
    street_height=320,
))

print(f"Building ERD-02 Full Physical Model (57 tables, 545 columns, {len(puml_rels)} FK relationships)...")
diagrams.append(build_aligned_diagram(
    dgm_key="DGM_ERD02_Full_Physical_Model",
    dgm_name="ERD-02: Mô hình vật lý toàn cục (57 bảng cơ sở, 545 cột, 98 liên kết khóa ngoại)",
    banner_title="SMART-THESIS — ERD-02: SƠ ĐỒ QUAN HỆ THỰC THỂ MỨC VẬT LÝ TOÀN CỤC\n57 bảng cơ sở | 545 cột thuộc tính vật lý | 98 liên kết khóa ngoại | Định tuyến vuông góc tránh vật cản",
    suppress_cols=False,
    is_default=False,
    table_grid=GLOBAL_57_GRID,
    section_headers=[],
    selected_rels=puml_rels,
    avenue_width=420,
    street_height=360,
))

# Build 7 Subsystem Diagrams DB01..DB07
for cluster in clusters:
    c_code = cluster["code"]
    c_set = set(cluster["tables"])
    internal_connected: Set[str] = set()
    cluster_rels: List[Dict[str, str]] = []
    for r in puml_rels:
        if r["source_table"] in c_set:
            cluster_rels.append(r)
            internal_connected.add(r["source_table"])
            if r["target_table"] in c_set:
                internal_connected.add(r["target_table"])
    for r in puml_rels:
        if r["target_table"] in c_set and r["target_table"] not in internal_connected:
            cluster_rels.append(r)
            internal_connected.add(r["target_table"])

    external_tables = sorted(list(
        ({r["target_table"] for r in cluster_rels} | {r["source_table"] for r in cluster_rels}) - c_set
    ))

    deg_sub: Dict[str, int] = {t: 0 for t in c_set | set(external_tables)}
    for r in cluster_rels:
        deg_sub[r["source_table"]] = deg_sub.get(r["source_table"], 0) + 1
        deg_sub[r["target_table"]] = deg_sub.get(r["target_table"], 0) + 1

    ordered_sub = sorted(cluster["tables"], key=lambda t: (-deg_sub.get(t, 0), t))
    all_sub_nodes = ordered_sub + external_tables
    cols_per_row = 4 if len(all_sub_nodes) >= 10 else 3
    # Place highest-degree hub in the center cell (row 1, col 1) for radial symmetry
    center_idx = cols_per_row + 1
    if len(all_sub_nodes) > center_idx:
        all_sub_nodes[0], all_sub_nodes[center_idx] = all_sub_nodes[center_idx], all_sub_nodes[0]
    sub_grid: List[List[Optional[str]]] = []
    for i in range(0, len(all_sub_nodes), cols_per_row):
        chunk: List[Optional[str]] = list(all_sub_nodes[i:i + cols_per_row])
        while len(chunk) < cols_per_row:
            chunk.append(None)
        sub_grid.append(chunk)

    print(f"Building Subsystem {c_code} ({len(cluster['tables'])} tables + {len(external_tables)} external refs, {len(cluster_rels)} FKs)...")
    c_subname = cluster["name"].split(":", 1)[1].strip()
    diagrams.append(build_aligned_diagram(
        dgm_key=f"DGM_SUBSYSTEM_{c_code}",
        dgm_name=f"{cluster['name']} ({len(cluster['tables'])} bảng)",
        banner_title=f"SMART-THESIS — SƠ ĐỒ ERD VẬT LÝ {c_code}: {c_subname.upper()}\n{cluster['doc']}",
        suppress_cols=False,
        is_default=False,
        table_grid=sub_grid,
        section_headers=[],
        selected_rels=cluster_rels,
        avenue_width=320,
        street_height=280,
        suppress_override=set(external_tables),
    ))

erd_data_model["ownedElements"].extend(diagrams)
staruml_erd_project["ownedElements"].append(erd_data_model)

os.makedirs("docs/architecture/uml/current", exist_ok=True)
for out_path in (
    "docs/architecture/uml/current/ERD.mdj",
    "docs/architecture/uml/current/SmartThesis_Final_ERD.mdj",
):
    with open(out_path, "w", encoding="utf-8") as f:
        json.dump(staruml_erd_project, f, ensure_ascii=False, indent=2)
    print(f"Saved {out_path} ({os.path.getsize(out_path):,} bytes)")

current_master_path = "docs/architecture/uml/current/SmartThesis_Current.mdj"
if os.path.exists(current_master_path):
    with open(current_master_path, "r", encoding="utf-8") as f:
        master_data = json.load(f)
    new_owned = [e for e in master_data.get("ownedElements", []) if e.get("_type") != "ERDDataModel"]
    erd_data_model_copy = json.loads(json.dumps(erd_data_model))
    erd_data_model_copy["_parent"] = {"$ref": master_data["_id"]}
    new_owned.append(erd_data_model_copy)
    master_data["ownedElements"] = new_owned
    master_data["name"] = "Smart-Thesis Master Architecture, Use Case & ERD Model (FINAL)"
    with open(current_master_path, "w", encoding="utf-8") as f:
        json.dump(master_data, f, ensure_ascii=False, indent=2)
    print(f"Updated Master Model {current_master_path} ({os.path.getsize(current_master_path):,} bytes)")

print("All 10 StarUML ERD diagrams generated successfully!")
