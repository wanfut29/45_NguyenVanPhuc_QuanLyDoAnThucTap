#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Smart-Thesis StarUML ERD Geometric & Semantic Layout Validator
Computes all 15 mandatory verification metrics across every ERDDiagram in a StarUML .mdj file.
"""

import argparse
import json
import pathlib
import re
import sys
from typing import Dict, List, Tuple, Any

VALID_CARDINALITIES = {"1", "0..1", "0..*", "1..*"}


def parse_ddl_schema(sql_path: str) -> Tuple[Dict[str, List[Tuple[str, str]]], List[Tuple[str, str, str, str]]]:
    sql = pathlib.Path(sql_path).read_text(encoding="utf-8")
    table_regex = re.compile(r"CREATE TABLE [`\x22]?(\w+)[`\x22]?\s*\((.*?)\)\s*ENGINE=InnoDB", re.DOTALL | re.IGNORECASE)
    blocks = dict(table_regex.findall(sql))
    tables: Dict[str, List[Tuple[str, str]]] = {}
    rels: List[Tuple[str, str, str, str]] = []
    seen = set()
    for tname, body in sorted(blocks.items()):
        cols = []
        for line in body.splitlines():
            line = line.strip().rstrip(",")
            m = re.match(r"^`(\w+)`\s+([a-zA-Z0-9_]+)", line)
            if m:
                cols.append((m.group(1), m.group(2).upper()))
        tables[tname] = cols
        for m_fk in re.finditer(
            r"FOREIGN KEY\s*\(([^)]+)\)\s*REFERENCES\s*[`\x22]?(\w+)[`\x22]?\s*\(([^)]+)\)",
            body,
            re.IGNORECASE,
        ):
            sc = [c.strip("` \"\t\r\n") for c in m_fk.group(1).split(",")][0]
            tt = m_fk.group(2).strip("` \"\t\r\n")
            tc = [c.strip("` \"\t\r\n") for c in m_fk.group(3).split(",")][0]
            if (tname, tt, sc) not in seen:
                seen.add((tname, tt, sc))
                rels.append((tname, tt, sc, tc))
    return tables, rels


def boxes_overlap(a: Tuple[float, float, float, float], b: Tuple[float, float, float, float], pad: float = 0.0) -> bool:
    ax1, ay1, ax2, ay2 = a[0] - pad, a[1] - pad, a[2] + pad, a[3] + pad
    bx1, by1, bx2, by2 = b
    return max(ax1, bx1) < min(ax2, bx2) and max(ay1, by1) < min(ay2, by2)


def point_on_box_perimeter(pt: Tuple[int, int], box: Tuple[int, int, int, int], tol: int = 2) -> str:
    x, y = pt
    x1, y1, x2, y2 = box
    on_left = abs(x - x1) <= tol and (y1 - tol <= y <= y2 + tol)
    on_right = abs(x - x2) <= tol and (y1 - tol <= y <= y2 + tol)
    on_top = abs(y - y1) <= tol and (x1 - tol <= x <= x2 + tol)
    on_bottom = abs(y - y2) <= tol and (x1 - tol <= x <= x2 + tol)
    if on_left:
        return "LEFT"
    if on_right:
        return "RIGHT"
    if on_top:
        return "TOP"
    if on_bottom:
        return "BOTTOM"
    return ""


def seg_intersects_box_strict(p1: Tuple[int, int], p2: Tuple[int, int], box: Tuple[int, int, int, int],
                              allow_endpoint: Tuple[int, int] = None) -> bool:
    bx1, by1, bx2, by2 = box
    x1, y1 = p1
    x2, y2 = p2
    if x1 == x2:
        x = x1
        if bx1 < x < bx2:
            lo, hi = min(y1, y2), max(y1, y2)
            if allow_endpoint is not None:
                # If endpoint is on top (by1) and segment goes up (hi <= by1), clear
                if allow_endpoint[1] == by1 and hi <= by1:
                    return False
                # If endpoint is on bottom (by2) and segment goes down (lo >= by2), clear
                if allow_endpoint[1] == by2 and lo >= by2:
                    return False
            if max(lo, by1) < min(hi, by2):
                return True
            if allow_endpoint is None and (lo <= by1 <= hi or lo <= by2 <= hi) and max(lo, by1) <= min(hi, by2):
                return True
        elif (x == bx1 or x == bx2) and allow_endpoint is None:
            lo, hi = min(y1, y2), max(y1, y2)
            if max(lo, by1) < min(hi, by2):
                return True
        return False
    elif y1 == y2:
        y = y1
        if by1 < y < by2:
            lo, hi = min(x1, x2), max(x1, x2)
            if allow_endpoint is not None:
                if allow_endpoint[0] == bx1 and hi <= bx1:
                    return False
                if allow_endpoint[0] == bx2 and lo >= bx2:
                    return False
            if max(lo, bx1) < min(hi, bx2):
                return True
            if allow_endpoint is None and (lo <= bx1 <= hi or lo <= bx2 <= hi) and max(lo, bx1) <= min(hi, bx2):
                return True
        elif (y == by1 or y == by2) and allow_endpoint is None:
            lo, hi = min(x1, x2), max(x1, x2)
            if max(lo, bx1) < min(hi, bx2):
                return True
        return False
    else:
        # Non-orthogonal bounding check
        return max(min(x1, x2), bx1) < min(max(x1, x2), bx2) and max(min(y1, y2), by1) < min(max(y1, y2), by2)


def segments_overlap_collinear(s1: Tuple[Tuple[int, int], Tuple[int, int]],
                               s2: Tuple[Tuple[int, int], Tuple[int, int]]) -> bool:
    (ax1, ay1), (ax2, ay2) = s1
    (bx1, by1), (bx2, by2) = s2
    if ax1 == ax2 and bx1 == bx2 and ax1 == bx1:
        alo, ahi = min(ay1, ay2), max(ay1, ay2)
        blo, bhi = min(by1, by2), max(by1, by2)
        return max(alo, blo) < min(ahi, bhi)
    if ay1 == ay2 and by1 == by2 and ay1 == by1:
        alo, ahi = min(ax1, ax2), max(ax1, ax2)
        blo, bhi = min(bx1, bx2), max(bx1, bx2)
        return max(alo, blo) < min(ahi, bhi)
    return False


def segments_cross_perpendicular(s1: Tuple[Tuple[int, int], Tuple[int, int]],
                                 s2: Tuple[Tuple[int, int], Tuple[int, int]]) -> bool:
    (ax1, ay1), (ax2, ay2) = s1
    (bx1, by1), (bx2, by2) = s2
    # s1 vertical, s2 horizontal
    if ax1 == ax2 and by1 == by2:
        vx, vlo, vhi = ax1, min(ay1, ay2), max(ay1, ay2)
        hy, hlo, hhi = by1, min(bx1, bx2), max(bx1, bx2)
        return (hlo < vx < hhi) and (vlo < hy < vhi)
    # s1 horizontal, s2 vertical
    if ay1 == ay2 and bx1 == bx2:
        hy, hlo, hhi = ay1, min(ax1, ax2), max(ax1, ax2)
        vx, vlo, vhi = bx1, min(by1, by2), max(by1, by2)
        return (hlo < vx < hhi) and (vlo < hy < vhi)
    return False


def crows_foot_box(pt: Tuple[int, int], side: str) -> Tuple[int, int, int, int]:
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


def validate_mdj(mdj_path: str, sql_path: str) -> Dict[str, Any]:
    data = json.loads(pathlib.Path(mdj_path).read_text(encoding="utf-8"))
    ddl_tables, ddl_rels = parse_ddl_schema(sql_path)

    erd_models = [e for e in data.get("ownedElements", []) if e.get("_type") == "ERDDataModel"]
    if not erd_models:
        raise RuntimeError(f"No ERDDataModel found in {mdj_path}")
    model = erd_models[0]

    entities: Dict[str, Dict[str, Any]] = {}
    relationships: Dict[str, Dict[str, Any]] = {}
    entity_names_seen = set()
    duplicate_model_entities = 0

    for elem in model.get("ownedElements", []):
        if elem.get("_type") == "ERDEntity":
            ename = elem.get("name", "")
            if ename in entity_names_seen:
                duplicate_model_entities += 1
            entity_names_seen.add(ename)
            entities[elem["_id"]] = elem
            for sub in elem.get("ownedElements", []):
                if sub.get("_type") == "ERDRelationship":
                    relationships[sub["_id"]] = sub

    # Check model-level cardinality validity
    model_invalid_cardinality = 0
    for rid, rel in relationships.items():
        c1 = rel.get("end1", {}).get("cardinality", "")
        c2 = rel.get("end2", {}).get("cardinality", "")
        if c1 not in VALID_CARDINALITIES or c2 not in VALID_CARDINALITIES:
            model_invalid_cardinality += 1

    diagrams = [e for e in model.get("ownedElements", []) if e.get("_type") == "ERDDiagram"]

    per_diagram: Dict[str, Dict[str, Any]] = {}
    totals = {
        "NODE_OVERLAPS": 0,
        "EDGE_NODE_INTERSECTIONS": 0,
        "EDGE_OVERLAPS": 0,
        "LABEL_NODE_COLLISIONS": 0,
        "EDGE_LABEL_COLLISIONS": 0,
        "CARDINALITY_COLLISIONS": 0,
        "INVALID_ENDPOINTS": 0,
        "NON_ORTHOGONAL_SEGMENTS": 0,
        "CLIPPED_CONTENT": 0,
        "MISSING_EXPECTED_RELATIONSHIPS": 0,
        "DUPLICATE_MODEL_ENTITIES": duplicate_model_entities,
        "INVALID_CARDINALITY": model_invalid_cardinality,
        "EDGE_CROSSINGS": 0,
        "TOTAL_EDGE_BENDS": 0,
        "TOTAL_EDGE_LENGTH": 0,
    }

    for dgm in diagrams:
        dname = dgm.get("name", "Unnamed")
        views = dgm.get("ownedViews", [])
        ent_views: Dict[str, Dict[str, Any]] = {}
        ent_boxes: Dict[str, Tuple[int, int, int, int]] = {}
        text_boxes: List[Tuple[int, int, int, int]] = []
        rel_views: List[Dict[str, Any]] = []

        for v in views:
            vtype = v.get("_type")
            if vtype == "ERDEntityView":
                ent_views[v["_id"]] = v
                ent_boxes[v["_id"]] = (
                    int(v["left"]),
                    int(v["top"]),
                    int(v["left"]) + int(v["width"]),
                    int(v["top"]) + int(v["height"]),
                )
            elif vtype == "UMLTextView" and v.get("visible", True):
                text_boxes.append((
                    int(v["left"]),
                    int(v["top"]),
                    int(v["left"]) + int(v["width"]),
                    int(v["top"]) + int(v["height"]),
                ))
            elif vtype == "ERDRelationshipView":
                rel_views.append(v)

        # 1. NODE_OVERLAPS (entity-entity and entity-text)
        node_overlaps = 0
        all_node_boxes = list(ent_boxes.values()) + text_boxes
        for i in range(len(all_node_boxes)):
            for j in range(i + 1, len(all_node_boxes)):
                if boxes_overlap(all_node_boxes[i], all_node_boxes[j]):
                    node_overlaps += 1

        # 2. CLIPPED_CONTENT
        clipped_content = 0
        for vid, v in ent_views.items():
            eid = v.get("model", {}).get("$ref", "")
            ent = entities.get(eid, {})
            ename = ent.get("name", "")
            w = int(v["width"])
            h = int(v["height"])
            suppress_cols = bool(v.get("suppressColumns", False))
            min_header_w = len(ename) * 8 + 32
            if w < min_header_w:
                clipped_content += 1
                continue
            if not suppress_cols:
                cols = ent.get("columns", [])
                comp_views = [sv for sv in v.get("subViews", []) if sv.get("_type") == "ERDColumnCompartmentView"]
                col_count = len(comp_views[0].get("subViews", [])) if comp_views else len(cols)
                min_h = 26 + col_count * 16 + 8
                if h < min_h:
                    clipped_content += 1
                    continue
                for c in cols:
                    ctext = f"{c.get('name', '')} : {c.get('type', '')}"
                    if c.get("length") and str(c.get("length")) != "0":
                        ctext += f"({c.get('length')})"
                    if w < int(len(ctext) * 7.2 + 48):
                        clipped_content += 1
                        break

        # 3. Parse polylines & check endpoints, orthogonality, intersections, cardinality
        invalid_endpoints = 0
        non_orthogonal = 0
        edge_node_intersections = 0
        invalid_cardinality = 0
        total_bends = 0
        total_length = 0

        edge_segments: List[Tuple[str, int, Tuple[Tuple[int, int], Tuple[int, int]]]] = []
        crows_boxes: List[Tuple[str, Tuple[int, int, int, int]]] = []
        visible_edge_labels: List[Tuple[str, Tuple[int, int, int, int]]] = []

        for rv in rel_views:
            rvid = rv["_id"]
            rid = rv.get("model", {}).get("$ref", "")
            rel_model = relationships.get(rid)
            tail_vid = rv.get("tail", {}).get("$ref", "")
            head_vid = rv.get("head", {}).get("$ref", "")

            if not rel_model or tail_vid not in ent_views or head_vid not in ent_views:
                invalid_endpoints += 1
                continue

            tail_ent_id = ent_views[tail_vid].get("model", {}).get("$ref", "")
            head_ent_id = ent_views[head_vid].get("model", {}).get("$ref", "")
            end1_ref = rel_model.get("end1", {}).get("reference", {}).get("$ref", "")
            end2_ref = rel_model.get("end2", {}).get("reference", {}).get("$ref", "")
            if tail_ent_id != end1_ref or head_ent_id != end2_ref:
                invalid_cardinality += 1

            pts_raw = rv.get("points", "")
            pts: List[Tuple[int, int]] = []
            for token in pts_raw.split(";"):
                if ":" in token:
                    px, py = token.split(":")
                    pts.append((int(float(px)), int(float(py))))

            if len(pts) < 2:
                invalid_endpoints += 1
                continue

            tail_box = ent_boxes[tail_vid]
            head_box = ent_boxes[head_vid]
            tail_side = point_on_box_perimeter(pts[0], tail_box)
            head_side = point_on_box_perimeter(pts[-1], head_box)
            if not tail_side or not head_side:
                invalid_endpoints += 1
            else:
                crows_boxes.append((rvid + "_tail", crows_foot_box(pts[0], tail_side)))
                crows_boxes.append((rvid + "_head", crows_foot_box(pts[-1], head_side)))

            total_bends += max(0, len(pts) - 2)

            for idx in range(len(pts) - 1):
                p1, p2 = pts[idx], pts[idx + 1]
                if (p1[0] != p2[0] and p1[1] != p2[1]) or p1 == p2:
                    non_orthogonal += 1
                total_length += abs(p2[0] - p1[0]) + abs(p2[1] - p1[1])
                edge_segments.append((rvid, idx, (p1, p2)))

                # Check intersection against all entity boxes and text boxes
                hit = False
                for b_vid, box in ent_boxes.items():
                    if b_vid == tail_vid and idx == 0:
                        if seg_intersects_box_strict(p1, p2, box, allow_endpoint=p1):
                            hit = True
                            break
                    elif b_vid == head_vid and idx == len(pts) - 2:
                        if seg_intersects_box_strict(p1, p2, box, allow_endpoint=p2):
                            hit = True
                            break
                    else:
                        if seg_intersects_box_strict(p1, p2, box, allow_endpoint=None):
                            hit = True
                            break
                if not hit:
                    for tbox in text_boxes:
                        if seg_intersects_box_strict(p1, p2, tbox, allow_endpoint=None):
                            hit = True
                            break
                if hit:
                    edge_node_intersections += 1

            for sv in rv.get("subViews", []):
                if sv.get("_type") == "EdgeLabelView" and sv.get("visible", False):
                    lx, ly = int(sv.get("left", 0)), int(sv.get("top", 0))
                    lw, lh = int(sv.get("width", 40)), int(sv.get("height", 14))
                    visible_edge_labels.append((rvid, (lx, ly, lx + lw, ly + lh)))

        # 4. EDGE_OVERLAPS & EDGE_CROSSINGS
        edge_overlaps = 0
        edge_crossings = 0
        for i in range(len(edge_segments)):
            r1, _, s1 = edge_segments[i]
            for j in range(i + 1, len(edge_segments)):
                r2, _, s2 = edge_segments[j]
                if r1 == r2:
                    continue
                if segments_overlap_collinear(s1, s2):
                    edge_overlaps += 1
                elif segments_cross_perpendicular(s1, s2):
                    edge_crossings += 1

        # 5. CARDINALITY_COLLISIONS
        cardinality_collisions = 0
        for i in range(len(crows_boxes)):
            cid1, cbox1 = crows_boxes[i]
            # Check vs other crows foot boxes
            for j in range(i + 1, len(crows_boxes)):
                cid2, cbox2 = crows_boxes[j]
                if boxes_overlap(cbox1, cbox2):
                    cardinality_collisions += 1
            # Check vs unrelated entity boxes
            for b_vid, ebox in ent_boxes.items():
                # Shrink ebox by 1px so touching perimeter doesn't trigger
                inner_ebox = (ebox[0] + 1, ebox[1] + 1, ebox[2] - 1, ebox[3] - 1)
                if boxes_overlap(cbox1, inner_ebox):
                    cardinality_collisions += 1

        # 6. LABEL_NODE_COLLISIONS & EDGE_LABEL_COLLISIONS
        label_node_collisions = 0
        edge_label_collisions = 0
        for rvid, lbox in visible_edge_labels:
            for ebox in all_node_boxes:
                if boxes_overlap(lbox, ebox):
                    label_node_collisions += 1
            for r2, _, seg in edge_segments:
                if r2 != rvid and seg_intersects_box_strict(seg[0], seg[1], lbox):
                    edge_label_collisions += 1

        # 7. MISSING_EXPECTED_RELATIONSHIPS
        shown_table_names = {
            entities[v["model"]["$ref"]]["name"]
            for v in ent_views.values()
            if v.get("model", {}).get("$ref") in entities
        }
        rendered_rel_ids = {rv.get("model", {}).get("$ref", "") for rv in rel_views}
        missing_rels = 0
        if dname.startswith(("ERD-01", "ERD-02")) or "Full Physical" in dname or "Global Logical" in dname or "57 Base Tables" in dname:
            if len(shown_table_names) < len(ddl_tables):
                missing_rels += len(ddl_tables) - len(shown_table_names)
            if len(rendered_rel_ids) < len(ddl_rels):
                missing_rels += len(ddl_rels) - len(rendered_rel_ids)
        else:
            # Check zero isolated tables in diagram
            linked_vids = set()
            for rv in rel_views:
                linked_vids.add(rv.get("tail", {}).get("$ref", ""))
                linked_vids.add(rv.get("head", {}).get("$ref", ""))
            isolated_vids = set(ent_views.keys()) - linked_vids
            missing_rels += len(isolated_vids)

        d_metrics = {
            "entities": len(ent_views),
            "relationships": len(rel_views),
            "NODE_OVERLAPS": node_overlaps,
            "EDGE_NODE_INTERSECTIONS": edge_node_intersections,
            "EDGE_OVERLAPS": edge_overlaps,
            "LABEL_NODE_COLLISIONS": label_node_collisions,
            "EDGE_LABEL_COLLISIONS": edge_label_collisions,
            "CARDINALITY_COLLISIONS": cardinality_collisions,
            "INVALID_ENDPOINTS": invalid_endpoints,
            "NON_ORTHOGONAL_SEGMENTS": non_orthogonal,
            "CLIPPED_CONTENT": clipped_content,
            "MISSING_EXPECTED_RELATIONSHIPS": missing_rels,
            "DUPLICATE_MODEL_ENTITIES": duplicate_model_entities,
            "INVALID_CARDINALITY": invalid_cardinality,
            "EDGE_CROSSINGS": edge_crossings,
            "TOTAL_EDGE_BENDS": total_bends,
            "TOTAL_EDGE_LENGTH": total_length,
        }
        per_diagram[dname] = d_metrics

        for k in [
            "NODE_OVERLAPS", "EDGE_NODE_INTERSECTIONS", "EDGE_OVERLAPS",
            "LABEL_NODE_COLLISIONS", "EDGE_LABEL_COLLISIONS", "CARDINALITY_COLLISIONS",
            "INVALID_ENDPOINTS", "NON_ORTHOGONAL_SEGMENTS", "CLIPPED_CONTENT",
            "MISSING_EXPECTED_RELATIONSHIPS", "INVALID_CARDINALITY",
            "EDGE_CROSSINGS", "TOTAL_EDGE_BENDS", "TOTAL_EDGE_LENGTH",
        ]:
            totals[k] += d_metrics[k]

    hard_zero_keys = [
        "NODE_OVERLAPS", "EDGE_NODE_INTERSECTIONS", "EDGE_OVERLAPS",
        "LABEL_NODE_COLLISIONS", "EDGE_LABEL_COLLISIONS", "CARDINALITY_COLLISIONS",
        "INVALID_ENDPOINTS", "NON_ORTHOGONAL_SEGMENTS", "CLIPPED_CONTENT",
        "MISSING_EXPECTED_RELATIONSHIPS", "DUPLICATE_MODEL_ENTITIES", "INVALID_CARDINALITY",
    ]
    all_passed = all(totals[k] == 0 for k in hard_zero_keys)

    return {
        "mdj_path": mdj_path,
        "sql_path": sql_path,
        "all_hard_metrics_zero": all_passed,
        "totals": totals,
        "diagrams": per_diagram,
    }


def main() -> int:
    parser = argparse.ArgumentParser(description="Validate StarUML ERD layout geometry and semantics.")
    parser.add_argument("--mdj", default="docs/architecture/uml/current/SmartThesis_Final_ERD.mdj")
    parser.add_argument("--sql", default="database/schema_canon_v3.sql")
    parser.add_argument("--json-out", default="")
    args = parser.parse_args()

    res = validate_mdj(args.mdj, args.sql)
    if args.json_out:
        pathlib.Path(args.json_out).write_text(json.dumps(res, indent=2, ensure_ascii=False), encoding="utf-8")

    print(f"=== ERD LAYOUT VALIDATION: {args.mdj} ===")
    for dname, dm in res["diagrams"].items():
        print(
            f"  [{dname}]\n"
            f"    entities={dm['entities']} rels={dm['relationships']} | "
            f"NODE_OVL={dm['NODE_OVERLAPS']} EDGE_NODE_HIT={dm['EDGE_NODE_INTERSECTIONS']} "
            f"EDGE_OVL={dm['EDGE_OVERLAPS']} CARD_COL={dm['CARDINALITY_COLLISIONS']} "
            f"INV_EP={dm['INVALID_ENDPOINTS']} NON_ORTHO={dm['NON_ORTHOGONAL_SEGMENTS']} "
            f"CLIP={dm['CLIPPED_CONTENT']} MISS_REL={dm['MISSING_EXPECTED_RELATIONSHIPS']} "
            f"INV_CARD={dm['INVALID_CARDINALITY']} | "
            f"CROSS={dm['EDGE_CROSSINGS']} BENDS={dm['TOTAL_EDGE_BENDS']} LEN={dm['TOTAL_EDGE_LENGTH']}"
        )
    print("--- TOTALS ---")
    for k, v in res["totals"].items():
        print(f"  {k:32s}: {v}")
    print(f"OVERALL HARD-METRIC GATE: {'PASS' if res['all_hard_metrics_zero'] else 'FAIL'}")
    return 0 if res["all_hard_metrics_zero"] else 1


if __name__ == "__main__":
    sys.exit(main())
