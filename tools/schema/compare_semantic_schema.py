#!/usr/bin/env python3
"""Generate BASE-003C semantic diff from historical and measured V2 manifests."""
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
HISTORICAL = ROOT / "docs/planning/evidence/base003/live_schema_manifest.json"
LIVE = ROOT / "docs/planning/evidence/base003c/live_schema_v2.json"
OUTPUT = ROOT / "docs/planning/evidence/base003c/schema_semantic_diff.json"
CATEGORIES = ("tables_added", "tables_removed", "tables_changed", "columns_added", "columns_removed",
              "columns_changed", "primary_keys_changed", "foreign_keys_added",
              "foreign_keys_removed", "foreign_keys_changed", "indexes_added",
              "indexes_removed", "indexes_changed", "constraints_added",
              "constraints_removed", "constraints_changed")

def norm(value):
    return None if value == "NULL" else value

def record(row, keys, lower=False):
    return {key.lower() if not lower else key: norm(row[key]) for key in keys}

def compare_maps(old, new, label, output, added, removed, changed):
    for key in sorted(new.keys() - old.keys()):
        output[added].append({"key": list(key), "current": new[key]})
    for key in sorted(old.keys() - new.keys()):
        output[removed].append({"key": list(key), "historical": old[key]})
    for key in sorted(old.keys() & new.keys()):
        if old[key] != new[key]:
            output[changed].append({"key": list(key), "historical": old[key],
                                    "current": new[key]})

def main():
    historical = json.loads(HISTORICAL.read_text(encoding="utf-8"))
    current = json.loads(LIVE.read_text(encoding="utf-8"))
    result = {name: [] for name in CATEGORIES}
    old_tables = {(r["TABLE_NAME"],): {"engine": r["ENGINE"],
                   "table_collation": r["TABLE_COLLATION"]} for r in historical["tables"]}
    new_tables = {(r["table_name"],): {"engine": r["engine"],
                   "table_collation": r["table_collation"]} for r in current["tables"]}
    compare_maps(old_tables, new_tables, "tables", result,
                 "tables_added", "tables_removed", "tables_changed")
    column_fields = ("ORDINAL_POSITION", "DATA_TYPE", "COLUMN_TYPE", "IS_NULLABLE",
                     "COLUMN_DEFAULT", "EXTRA", "COLLATION_NAME", "COLUMN_KEY")
    old_cols = {(r["TABLE_NAME"], r["COLUMN_NAME"]): record(r, column_fields)
                for r in historical["columns"]}
    new_cols = {(t["table_name"], c["column_name"]):
                {k.lower(): str(c[k.lower()]) if k == "ORDINAL_POSITION" else c[k.lower()]
                 for k in column_fields} for t in current["tables"] for c in t["columns"]}
    compare_maps(old_cols, new_cols, "columns", result,
                 "columns_added", "columns_removed", "columns_changed")
    old_index_rows = historical["indexes"]
    def idx_map(rows, upper):
        groups = {}
        for r in rows:
            t = r["TABLE_NAME" if upper else "table_name"]
            name = r["INDEX_NAME" if upper else "index_name"]
            seq = int(r["SEQ_IN_INDEX" if upper else "seq_in_index"])
            groups.setdefault((t, name), []).append((
                seq, r["COLUMN_NAME" if upper else "column_name"],
                int(r["NON_UNIQUE" if upper else "non_unique"]),
                r["INDEX_TYPE" if upper else "index_type"],
                None if norm(r["SUB_PART" if upper else "sub_part"]) is None else int(r["SUB_PART" if upper else "sub_part"])))
        return {key: sorted(value) for key, value in groups.items()}
    old_idx = idx_map(old_index_rows, True)
    new_idx = idx_map([r for t in current["tables"] for r in t["indexes"]], False)
    compare_maps(old_idx, new_idx, "indexes", result,
                 "indexes_added", "indexes_removed", "indexes_changed")
    for key in sorted(set(old_idx) | set(new_idx)):
        if key[1] == "PRIMARY" and old_idx.get(key) != new_idx.get(key):
            result["primary_keys_changed"].append(
                {"table": key[0], "historical": old_idx.get(key), "current": new_idx.get(key)})
    refs = {(r["TABLE_NAME"], r["CONSTRAINT_NAME"]): r
            for r in historical["referential_constraints"]}
    old_fk = {}
    for r in historical["key_column_usage"]:
        if norm(r["REFERENCED_TABLE_NAME"]) is None:
            continue
        key = (r["TABLE_NAME"], r["CONSTRAINT_NAME"])
        ref = refs[key]
        value = (int(r["ORDINAL_POSITION"]), r["COLUMN_NAME"],
                 r["REFERENCED_TABLE_NAME"], r["REFERENCED_COLUMN_NAME"],
                 ref["UPDATE_RULE"], ref["DELETE_RULE"])
        old_fk.setdefault(key, []).append(value)
    old_fk = {key: sorted(value) for key, value in old_fk.items()}
    new_fk = {}
    for t in current["tables"]:
        for r in t["foreign_keys"]:
            key = (t["table_name"], r["constraint_name"])
            value = (r["ordinal_position"], r["column_name"],
                     r["referenced_table_name"], r["referenced_column_name"],
                     r["update_rule"], r["delete_rule"])
            new_fk.setdefault(key, []).append(value)
    new_fk = {key: sorted(value) for key, value in new_fk.items()}
    compare_maps(old_fk, new_fk, "foreign_keys", result,
                 "foreign_keys_added", "foreign_keys_removed", "foreign_keys_changed")
    old_checks = {r["CONSTRAINT_NAME"]: r["CHECK_CLAUSE"]
                  for r in historical["check_constraints"]}
    new_checks = {r["constraint_name"]: r["check_clause"]
                  for t in current["tables"] for r in t["check_constraints"]}
    old_constraints = {(r["TABLE_NAME"], r["CONSTRAINT_NAME"]): r["CONSTRAINT_TYPE"]
                       for r in historical["table_constraints"]}
    new_constraints = {}
    for key, rows in new_idx.items():
        if rows[0][2] == 0:
            new_constraints[key] = "PRIMARY KEY" if key[1] == "PRIMARY" else "UNIQUE"
    for key in new_fk:
        new_constraints[key] = "FOREIGN KEY"
    for t in current["tables"]:
        for check in t["check_constraints"]:
            new_constraints[(t["table_name"], check["constraint_name"])] = "CHECK"
    compare_maps(old_constraints, new_constraints, "constraints", result,
                 "constraints_added", "constraints_removed", "constraints_changed")
    for name in set(old_checks) | set(new_checks):
        if old_checks.get(name) != new_checks.get(name):
            result["constraints_changed"].append(
                {"check": name, "historical": old_checks.get(name),
                 "current": new_checks.get(name)})
    output = {
        "version": "SCHEMA-SEMANTIC-DIFF-V2",
        "sources": {"historical": str(HISTORICAL.relative_to(ROOT)),
                    "current": str(LIVE.relative_to(ROOT))},
        "counts": {"tables": [len(old_tables), len(new_tables)],
                   "columns": [len(old_cols), len(new_cols)],
                   "foreign_key_constraints": [len(old_fk), len(new_fk)],
                   "foreign_key_columns": [sum(map(len, old_fk.values())),
                                           sum(map(len, new_fk.values()))],
                   "index_columns": [len(old_index_rows),
                                     sum(map(len, new_idx.values()))],
                   "constraints": [len(old_constraints), len(new_constraints)]},
        "differences": result,
        "semantic_diff_result": "EMPTY" if not any(result.values()) else "NON_EMPTY",
        "excluded_representation_difference": {
            "table": "weekly_reports", "field": "TABLE_COMMENT",
            "historical": "missing key", "current": "",
            "reason": "TABLE_COMMENT is excluded from SCHEMA-CANON-V2"},
    }
    OUTPUT.write_text(json.dumps(output, indent=2, sort_keys=True) + "\n",
                      encoding="utf-8")
    print(output["semantic_diff_result"], output["counts"])
    for key, value in result.items():
        if value:
            print(key, value[:3])
    return 0 if output["semantic_diff_result"] == "EMPTY" else 1

if __name__ == "__main__":
    raise SystemExit(main())
