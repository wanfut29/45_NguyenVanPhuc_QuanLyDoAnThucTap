#!/usr/bin/env python3
"""SCHEMA-CANON-V2: read-only, deterministic MySQL schema fingerprint."""
import argparse
import copy
import hashlib
import json
import os
import subprocess
import sys
from pathlib import Path

VERSION = "SCHEMA-CANON-V2"
EXCLUDED = ("AUTO_INCREMENT_VALUE", "TABLE_ROWS", "DATA_LENGTH", "INDEX_LENGTH",
            "CREATE_TIME", "UPDATE_TIME", "CHECK_TIME", "TABLE_COMMENT",
            "DUMP_TIMESTAMP", "SERVER_PATH", "CONTAINER_ID", "CONNECTION_METADATA")
FIELDS = {
    "tables": ("TABLE_NAME", "ENGINE", "TABLE_COLLATION"),
    "columns": ("TABLE_NAME", "COLUMN_NAME", "ORDINAL_POSITION", "DATA_TYPE",
                "COLUMN_TYPE", "IS_NULLABLE", "COLUMN_DEFAULT", "EXTRA",
                "CHARACTER_SET_NAME", "COLLATION_NAME", "COLUMN_KEY"),
    "indexes": ("TABLE_NAME", "INDEX_NAME", "NON_UNIQUE", "SEQ_IN_INDEX",
                "COLUMN_NAME", "SUB_PART", "NULLABLE", "INDEX_TYPE"),
    "foreign_keys": ("TABLE_NAME", "CONSTRAINT_NAME", "ORDINAL_POSITION",
                     "COLUMN_NAME", "REFERENCED_TABLE_NAME", "REFERENCED_COLUMN_NAME",
                     "UPDATE_RULE", "DELETE_RULE"),
    "checks": ("TABLE_NAME", "CONSTRAINT_NAME", "CHECK_CLAUSE"),
}
SQL = {
    "tables": """SELECT JSON_OBJECT('TABLE_NAME',T.TABLE_NAME,'ENGINE',T.ENGINE,
        'TABLE_COLLATION',T.TABLE_COLLATION)
        FROM information_schema.TABLES T
        WHERE T.TABLE_SCHEMA=DATABASE() AND T.TABLE_TYPE='BASE TABLE'""",
    "columns": """SELECT JSON_OBJECT('TABLE_NAME',C.TABLE_NAME,'COLUMN_NAME',C.COLUMN_NAME,
        'ORDINAL_POSITION',C.ORDINAL_POSITION,'DATA_TYPE',C.DATA_TYPE,
        'COLUMN_TYPE',C.COLUMN_TYPE,'IS_NULLABLE',C.IS_NULLABLE,
        'COLUMN_DEFAULT',C.COLUMN_DEFAULT,'EXTRA',C.EXTRA,
        'CHARACTER_SET_NAME',C.CHARACTER_SET_NAME,'COLLATION_NAME',C.COLLATION_NAME,
        'COLUMN_KEY',C.COLUMN_KEY)
        FROM information_schema.COLUMNS C WHERE C.TABLE_SCHEMA=DATABASE()""",
    "indexes": """SELECT JSON_OBJECT('TABLE_NAME',S.TABLE_NAME,'INDEX_NAME',S.INDEX_NAME,
        'NON_UNIQUE',S.NON_UNIQUE,'SEQ_IN_INDEX',S.SEQ_IN_INDEX,
        'COLUMN_NAME',S.COLUMN_NAME,'SUB_PART',S.SUB_PART,'NULLABLE',S.NULLABLE,
        'INDEX_TYPE',S.INDEX_TYPE)
        FROM information_schema.STATISTICS S WHERE S.TABLE_SCHEMA=DATABASE()""",
    "foreign_keys": """SELECT JSON_OBJECT('TABLE_NAME',K.TABLE_NAME,
        'CONSTRAINT_NAME',K.CONSTRAINT_NAME,'ORDINAL_POSITION',K.ORDINAL_POSITION,
        'COLUMN_NAME',K.COLUMN_NAME,'REFERENCED_TABLE_NAME',K.REFERENCED_TABLE_NAME,
        'REFERENCED_COLUMN_NAME',K.REFERENCED_COLUMN_NAME,
        'UPDATE_RULE',R.UPDATE_RULE,'DELETE_RULE',R.DELETE_RULE)
        FROM information_schema.KEY_COLUMN_USAGE K
        JOIN information_schema.REFERENTIAL_CONSTRAINTS R
        ON R.CONSTRAINT_SCHEMA=K.CONSTRAINT_SCHEMA
        AND R.CONSTRAINT_NAME=K.CONSTRAINT_NAME
        AND R.TABLE_NAME=K.TABLE_NAME
        WHERE K.TABLE_SCHEMA=DATABASE() AND K.REFERENCED_TABLE_NAME IS NOT NULL""",
    "checks": """SELECT JSON_OBJECT('TABLE_NAME',T.TABLE_NAME,
        'CONSTRAINT_NAME',C.CONSTRAINT_NAME,'CHECK_CLAUSE',C.CHECK_CLAUSE)
        FROM information_schema.CHECK_CONSTRAINTS C
        JOIN information_schema.TABLE_CONSTRAINTS T
        ON T.CONSTRAINT_SCHEMA=C.CONSTRAINT_SCHEMA
        AND T.CONSTRAINT_NAME=C.CONSTRAINT_NAME
        AND T.CONSTRAINT_TYPE='CHECK'
        WHERE C.CONSTRAINT_SCHEMA=DATABASE()""",
}
NUMERIC = {"ORDINAL_POSITION", "NON_UNIQUE", "SEQ_IN_INDEX", "SUB_PART"}

def read_live(database: str, container: str) -> dict:
    """Only fixed SELECT statements against INFORMATION_SCHEMA; no row-data access."""
    if not database or not all(c.isalnum() or c == "_" for c in database):
        raise ValueError("Database name must contain only letters, digits, or underscore")
    raw = {}
    for group, sql in SQL.items():
        command = ["docker", "exec", container, "sh", "-c",
                   'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -u root --database="$1" '
                   '--batch --raw --skip-column-names --default-character-set=utf8mb4 '
                   '--execute="$2"', "sh", database, sql]
        result = subprocess.run(command, text=True, capture_output=True, check=True)
        raw[group] = [json.loads(line) for line in result.stdout.splitlines() if line]
    return raw

def canonicalize(raw: dict, database: str) -> dict:
    if set(raw) != set(FIELDS):
        raise ValueError("Metadata groups missing or unexpected")
    groups = {}
    for group, rows in raw.items():
        if not isinstance(rows, list):
            raise ValueError(f"{group} must be a list")
        normalized = []
        for row in rows:
            missing = set(FIELDS[group]) - set(row)
            if missing:
                raise ValueError(f"{group} required keys missing: {sorted(missing)}")
            item = {}
            for key in FIELDS[group]:
                value = row[key]
                if key in NUMERIC and value is not None:
                    value = int(value)
                elif value is not None and not isinstance(value, str):
                    raise ValueError(f"{group}.{key} must be text or null")
                item[key.lower()] = value
            normalized.append(item)
        groups[group] = normalized
    table_names = {t["table_name"] for t in groups["tables"]}
    if len(table_names) != len(groups["tables"]):
        raise ValueError("Duplicate table name")
    result_tables = []
    for table in groups["tables"]:
        name = table["table_name"]
        coll = table["table_collation"]
        if not name or not coll or not table["engine"]:
            raise ValueError("Table identity, engine, and collation are required")
        entry = {
            "table_name": name,
            "engine": table["engine"],
            "table_collation": coll,
            "table_charset": coll.split("_", 1)[0],
            "columns": sorted((r for r in groups["columns"] if r["table_name"] == name),
                              key=lambda r: (r["ordinal_position"], r["column_name"])),
            "indexes": sorted((r for r in groups["indexes"] if r["table_name"] == name),
                              key=lambda r: (r["index_name"], r["seq_in_index"], str(r["column_name"]))),
            "foreign_keys": sorted((r for r in groups["foreign_keys"] if r["table_name"] == name),
                                   key=lambda r: (r["constraint_name"], r["ordinal_position"], r["column_name"])),
            "check_constraints": sorted((r for r in groups["checks"] if r["table_name"] == name),
                                        key=lambda r: (r["constraint_name"], r["check_clause"])),
        }
        result_tables.append(entry)
    for group in ("columns", "indexes", "foreign_keys", "checks"):
        if any(r["table_name"] not in table_names for r in groups[group]):
            raise ValueError(f"{group} references an unknown table")
    return {"schema_canon_version": VERSION, "database": database,
            "tables": sorted(result_tables, key=lambda t: t["table_name"])}

def canonical_bytes(manifest: dict) -> bytes:
    clean = {k: v for k, v in manifest.items() if k != "sha256"}
    return json.dumps(clean, ensure_ascii=True, sort_keys=True,
                      separators=(",", ":"), allow_nan=False).encode("utf-8")

def digest(manifest: dict) -> str:
    return hashlib.sha256(canonical_bytes(manifest)).hexdigest()

def self_tests() -> list:
    base = {
        "tables": [
            {"TABLE_NAME": "a", "ENGINE": "InnoDB", "TABLE_COLLATION": "utf8mb4_unicode_ci"},
            {"TABLE_NAME": "b", "ENGINE": "InnoDB", "TABLE_COLLATION": "utf8mb4_unicode_ci"}],
        "columns": [
            {"TABLE_NAME": "a", "COLUMN_NAME": "id", "ORDINAL_POSITION": 1,
             "DATA_TYPE": "int", "COLUMN_TYPE": "int", "IS_NULLABLE": "NO",
             "COLUMN_DEFAULT": None, "EXTRA": "auto_increment",
             "CHARACTER_SET_NAME": None, "COLLATION_NAME": None, "COLUMN_KEY": "PRI"},
            {"TABLE_NAME": "a", "COLUMN_NAME": "label", "ORDINAL_POSITION": 2,
             "DATA_TYPE": "varchar", "COLUMN_TYPE": "varchar(20)", "IS_NULLABLE": "YES",
             "COLUMN_DEFAULT": None, "EXTRA": "", "CHARACTER_SET_NAME": "utf8mb4",
             "COLLATION_NAME": "utf8mb4_unicode_ci", "COLUMN_KEY": ""}],
        "indexes": [
            {"TABLE_NAME": "a", "INDEX_NAME": "PRIMARY", "NON_UNIQUE": 0,
             "SEQ_IN_INDEX": 1, "COLUMN_NAME": "id", "SUB_PART": None,
             "NULLABLE": "", "INDEX_TYPE": "BTREE"},
            {"TABLE_NAME": "a", "INDEX_NAME": "ix_label", "NON_UNIQUE": 1,
             "SEQ_IN_INDEX": 1, "COLUMN_NAME": "label", "SUB_PART": None,
             "NULLABLE": "YES", "INDEX_TYPE": "BTREE"}],
        "foreign_keys": [
            {"TABLE_NAME": "a", "CONSTRAINT_NAME": "fk_a_b", "ORDINAL_POSITION": 1,
             "COLUMN_NAME": "id", "REFERENCED_TABLE_NAME": "b",
             "REFERENCED_COLUMN_NAME": "id", "UPDATE_RULE": "CASCADE",
             "DELETE_RULE": "RESTRICT"}],
        "checks": [{"TABLE_NAME": "a", "CONSTRAINT_NAME": "ck_a",
                    "CHECK_CLAUSE": "(`id` > 0)"}]}
    def h(raw):
        return digest(canonicalize(raw, "fixture"))
    baseline = h(base)
    cases = []
    def same(name, mutate):
        x = copy.deepcopy(base); mutate(x)
        cases.append((name, h(x) == baseline))
    def changed(name, mutate):
        x = copy.deepcopy(base); mutate(x)
        cases.append((name, h(x) != baseline))
    same("01 same input twice", lambda x: None)
    same("02 table input order", lambda x: x["tables"].reverse())
    same("03 column input order", lambda x: x["columns"].reverse())
    same("04 index input order", lambda x: x["indexes"].reverse())
    same("05 AUTO_INCREMENT counter", lambda x: x["tables"][0].update(AUTO_INCREMENT=999))
    same("06 dump timestamp", lambda x: x["tables"][0].update(DUMP_TIMESTAMP="tomorrow"))
    same("07 TABLE_COMMENT absent versus empty", lambda x: x["tables"][0].update(TABLE_COMMENT=""))
    changed("08 column type", lambda x: x["columns"][0].update(COLUMN_TYPE="bigint"))
    changed("09 nullability", lambda x: x["columns"][0].update(IS_NULLABLE="YES"))
    changed("10 column default", lambda x: x["columns"][1].update(COLUMN_DEFAULT="x"))
    changed("11 FK rule", lambda x: x["foreign_keys"][0].update(DELETE_RULE="CASCADE"))
    changed("12 unique index", lambda x: x["indexes"][1].update(NON_UNIQUE=0))
    x = copy.deepcopy(base)
    x["indexes"][1] = dict(x["indexes"][1], SEQ_IN_INDEX=2, COLUMN_NAME="id")
    x["indexes"].append(dict(x["indexes"][1], SEQ_IN_INDEX=1, COLUMN_NAME="label"))
    y = copy.deepcopy(x)
    y["indexes"][1]["COLUMN_NAME"], y["indexes"][2]["COLUMN_NAME"] = (
        y["indexes"][2]["COLUMN_NAME"], y["indexes"][1]["COLUMN_NAME"])
    cases.append(("13 index column order", h(x) != h(y)))
    changed("14 column ordinal", lambda x: x["columns"][1].update(ORDINAL_POSITION=3))
    changed("15 null versus empty default", lambda x: x["columns"][1].update(COLUMN_DEFAULT=""))
    x = copy.deepcopy(base)
    del x["columns"][0]["COLUMN_DEFAULT"]
    try:
        canonicalize(x, "fixture")
        missing_rejected = False
    except ValueError:
        missing_rejected = True
    cases.append(("16 missing included key rejected", missing_rejected))
    return cases

def main() -> int:
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument("--database", default=os.environ.get("SCHEMA_CANON_DATABASE", "smart_thesis"))
    p.add_argument("--container", default=os.environ.get("SCHEMA_CANON_MYSQL_CONTAINER", "smart_mysql"))
    p.add_argument("--output-manifest", type=Path)
    p.add_argument("--output-sha", type=Path)
    p.add_argument("--compare", type=Path)
    p.add_argument("--self-test", action="store_true")
    args = p.parse_args()
    if args.self_test:
        cases = self_tests()
        for name, success in cases:
            print(f"{'PASS' if success else 'FAIL'} {name}")
        print(f"{sum(ok for _, ok in cases)}/{len(cases)} PASS")
        return 0 if all(ok for _, ok in cases) else 2
    manifest = canonicalize(read_live(args.database, args.container), args.database)
    sha = digest(manifest)
    if args.compare:
        previous = json.loads(args.compare.read_text(encoding="utf-8"))
        if digest(previous) != sha:
            print("DIFFERENT", file=sys.stderr)
            return 3
        print("MATCH")
    if args.output_manifest:
        args.output_manifest.write_text(
            json.dumps({**manifest, "sha256": sha}, ensure_ascii=True,
                       sort_keys=True, indent=2) + "\n", encoding="utf-8")
    if args.output_sha:
        args.output_sha.write_text(sha + "\n", encoding="ascii")
    print(sha)
    return 0

if __name__ == "__main__":
    try:
        sys.exit(main())
    except (OSError, ValueError, subprocess.CalledProcessError, json.JSONDecodeError) as exc:
        print(f"SCHEMA-CANON-V2 ERROR: {exc}", file=sys.stderr)
        sys.exit(1)
