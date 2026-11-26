#!/usr/bin/env python3
"""ST-SDAE V1.1 Database Lifecycle Manager (`tools/sdae/db_lifecycle.py`).

Provides fail-closed database initialization (`init-db`), schema P0 gate
verification (`verify-p0`), and atomic showcase promotion (`promote-to-demo`)
inside `st-twin-db-20261102` while strictly enforcing `qaqc/tools/db_guard.sh`
and SCHEMA-CANON-V2 (`database/schema_canon_v3.sql`, 57 BASE TABLES / 545 COLUMNS /
100 FOREIGN KEYS / 0 VIEWS).
"""

from __future__ import annotations

import argparse
import hashlib
import json
import re
import subprocess
import sys
from pathlib import Path
from typing import Any, Dict

REPO_ROOT = Path(__file__).resolve().parents[2]
DOCKER_BIN = "/usr/bin/docker"
DEFAULT_DB_CONTAINER = "st-twin-db-20261102"
DEFAULT_DB_HOST = "st-twin-mysql"
DEFAULT_DEMO_DB = "st_cert_faculty_twin_demo_20261102"
FORBIDDEN_DB = "smart_thesis"
CONTAINER_ROOT_CNF = "/tmp/twin-root.cnf"
HOST_ROOT_CNF = Path("/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence/private/root.cnf")
FALLBACK_ROOT_CNF = Path("/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin/private/root.cnf")

SCHEMA_DDL_PATH = REPO_ROOT / "database" / "schema_canon_v3.sql"
EXPECTED_DDL_SHA256 = "b65cc65032d0098b3fddb80802ea25997b3a9868ce109273bd170016bc38fd24"
EXPECTED_P0_METRICS = {
    "base_tables": 57,
    "columns": 545,
    "foreign_keys": 100,
    "views": 0,
}

SCRATCH_DB_REGEX = re.compile(r"^st_cert_sdae_[a-z0-9_]+$")
CERT_DB_REGEX = re.compile(r"^st_cert_[a-z0-9_]+$")


class LifecycleError(RuntimeError):
    """Fail-closed error raised on any database lifecycle or P0 gate violation."""


def verify_ddl_sha256(ddl_path: Path = SCHEMA_DDL_PATH) -> str:
    if not ddl_path.is_file():
        raise LifecycleError(f"Canonical DDL file missing: {ddl_path}")
    digest = hashlib.sha256(ddl_path.read_bytes()).hexdigest()
    if digest != EXPECTED_DDL_SHA256:
        raise LifecycleError(
            f"Canonical DDL SHA-256 mismatch on {ddl_path}: "
            f"expected {EXPECTED_DDL_SHA256}, got {digest}"
        )
    return digest


def run_db_guard_preflight(db_name: str, db_host: str = DEFAULT_DB_HOST) -> None:
    if db_name == FORBIDDEN_DB:
        raise LifecycleError(f"FORBIDDEN database target: {db_name}")
    if not CERT_DB_REGEX.match(db_name):
        raise LifecycleError(f"Database name '{db_name}' does not match '^st_cert_[a-z0-9_]+$'")

    guard_script = REPO_ROOT / "qaqc" / "tools" / "db_guard.sh"
    if not guard_script.is_file():
        raise LifecycleError(f"db_guard.sh missing at {guard_script}")

    cmd = [
        "bash",
        str(guard_script),
        "preflight",
        "--db",
        db_name,
        "--host",
        db_host,
        "--allow-host-regex",
        f"^{re.escape(db_host)}$",
        "--allow-db-regex",
        "^st_cert_",
        "--forbid-db",
        FORBIDDEN_DB,
    ]
    proc = subprocess.run(cmd, cwd=str(REPO_ROOT), text=True, capture_output=True, check=False)
    if proc.returncode != 0:
        raise LifecycleError(
            f"db_guard.sh preflight failed for db='{db_name}': {proc.stderr.strip() or proc.stdout.strip()}"
        )


def ensure_container_root_cnf(container_db: str = DEFAULT_DB_CONTAINER) -> None:
    check_cmd = [DOCKER_BIN, "exec", container_db, "test", "-r", CONTAINER_ROOT_CNF]
    res = subprocess.run(check_cmd, capture_output=True, text=True, check=False)
    if res.returncode == 0:
        return

    src_cnf = HOST_ROOT_CNF if HOST_ROOT_CNF.is_file() else FALLBACK_ROOT_CNF
    if not src_cnf.is_file():
        raise LifecycleError(
            f"Missing root.cnf inside container ({CONTAINER_ROOT_CNF}) and on host ({HOST_ROOT_CNF})"
        )
    cp_cmd = [DOCKER_BIN, "cp", str(src_cnf), f"{container_db}:{CONTAINER_ROOT_CNF}"]
    cp_res = subprocess.run(cp_cmd, capture_output=True, text=True, check=False)
    if cp_res.returncode != 0:
        raise LifecycleError(f"Failed to provision {CONTAINER_ROOT_CNF}: {cp_res.stderr.strip()}")
    subprocess.run(
        [DOCKER_BIN, "exec", container_db, "chmod", "0600", CONTAINER_ROOT_CNF],
        capture_output=True,
        text=True,
        check=True,
    )


def mysql_exec(
    sql: str,
    database: str | None = None,
    container_db: str = DEFAULT_DB_CONTAINER,
) -> str:
    ensure_container_root_cnf(container_db)
    cmd = [
        DOCKER_BIN,
        "exec",
        "-i",
        container_db,
        "mysql",
        f"--defaults-extra-file={CONTAINER_ROOT_CNF}",
        "--default-character-set=utf8mb4",
        "--batch",
        "--raw",
        "--skip-column-names",
    ]
    if database:
        cmd.append(database)
    proc = subprocess.run(cmd, input=sql, text=True, capture_output=True, check=False)
    if proc.returncode != 0:
        raise LifecycleError(
            f"MySQL command failed (db={database}): {proc.stderr.strip() or proc.stdout.strip()}"
        )
    return proc.stdout


def query_p0_metrics(db_name: str, container_db: str = DEFAULT_DB_CONTAINER) -> Dict[str, int]:
    sql = f"""
    SELECT
      (SELECT COUNT(*) FROM information_schema.tables
        WHERE table_schema = '{db_name}' AND table_type = 'BASE TABLE') AS base_tables,
      (SELECT COUNT(*) FROM information_schema.columns
        WHERE table_schema = '{db_name}') AS columns_count,
      (SELECT COUNT(*) FROM information_schema.table_constraints
        WHERE table_schema = '{db_name}' AND constraint_type = 'FOREIGN KEY') AS foreign_keys,
      (SELECT COUNT(*) FROM information_schema.views
        WHERE table_schema = '{db_name}') AS views_count;
    """
    out = mysql_exec(sql, container_db=container_db).strip()
    parts = out.split("\t")
    if len(parts) != 4:
        raise LifecycleError(f"Unexpected P0 metrics output for '{db_name}': {out!r}")
    return {
        "base_tables": int(parts[0]),
        "columns": int(parts[1]),
        "foreign_keys": int(parts[2]),
        "views": int(parts[3]),
    }


def assert_p0_gate(db_name: str, container_db: str = DEFAULT_DB_CONTAINER) -> Dict[str, int]:
    metrics = query_p0_metrics(db_name, container_db=container_db)
    for key, expected_val in EXPECTED_P0_METRICS.items():
        actual_val = metrics.get(key)
        if actual_val != expected_val:
            raise LifecycleError(
                f"Exit Gate P0 FAILED on '{db_name}': expected {key}=={expected_val}, got {actual_val} "
                f"(full metrics: {metrics})"
            )
    return metrics


def get_table_row_counts(db_name: str, container_db: str = DEFAULT_DB_CONTAINER) -> Dict[str, int]:
    tables_out = mysql_exec(
        f"SELECT table_name FROM information_schema.tables "
        f"WHERE table_schema = '{db_name}' AND table_type = 'BASE TABLE' "
        f"ORDER BY table_name;",
        container_db=container_db,
    ).strip()
    tables = [t.strip() for t in tables_out.splitlines() if t.strip()]
    if not tables:
        return {}
    union_queries = [f"SELECT '{t}' AS tbl, COUNT(*) AS cnt FROM `{t}`" for t in tables]
    count_sql = " UNION ALL ".join(union_queries) + ";"
    rows_out = mysql_exec(count_sql, database=db_name, container_db=container_db).strip()
    counts: Dict[str, int] = {}
    for line in rows_out.splitlines():
        if not line.strip():
            continue
        tbl, cnt = line.split("\t")
        counts[tbl] = int(cnt)
    return counts


def init_db(
    db_name: str,
    container_db: str = DEFAULT_DB_CONTAINER,
    db_host: str = DEFAULT_DB_HOST,
) -> Dict[str, Any]:
    """Drop, recreate, load schema_canon_v3.sql, grant privileges, and assert Exit Gate P0."""
    if db_name in (FORBIDDEN_DB, DEFAULT_DEMO_DB):
        raise LifecycleError(
            f"init-db refuses to drop/recreate protected database '{db_name}'. "
            f"Use a scratch database matching '^st_cert_sdae_[a-z0-9_]+$'."
        )
    if not SCRATCH_DB_REGEX.match(db_name):
        raise LifecycleError(
            f"init-db target '{db_name}' must match '^st_cert_sdae_[a-z0-9_]+$'."
        )

    ddl_sha = verify_ddl_sha256(SCHEMA_DDL_PATH)
    run_db_guard_preflight(db_name, db_host=db_host)

    init_sql = (
        f"DROP DATABASE IF EXISTS `{db_name}`;\n"
        f"CREATE DATABASE `{db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
        f"GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, LOCK TABLES "
        f"ON `{db_name}`.* TO 'twin_app'@'%';\n"
        f"GRANT SELECT ON `{db_name}`.* TO 'ddss_reader'@'%';\n"
        f"FLUSH PRIVILEGES;\n"
    )
    mysql_exec(init_sql, container_db=container_db)

    ddl_sql = SCHEMA_DDL_PATH.read_text(encoding="utf-8")
    mysql_exec(ddl_sql, database=db_name, container_db=container_db)

    metrics = assert_p0_gate(db_name, container_db=container_db)
    return {
        "status": "PASS",
        "action": "init-db",
        "database": db_name,
        "container_db": container_db,
        "ddl_path": str(SCHEMA_DDL_PATH.relative_to(REPO_ROOT)),
        "ddl_sha256": ddl_sha,
        "p0_metrics": metrics,
    }


def promote_to_demo(
    source_db: str,
    target_db: str = DEFAULT_DEMO_DB,
    container_db: str = DEFAULT_DB_CONTAINER,
    db_host: str = DEFAULT_DB_HOST,
) -> Dict[str, Any]:
    """Promote a certified st_cert_sdae_* database into st_cert_faculty_twin_demo_20261102."""
    if not SCRATCH_DB_REGEX.match(source_db):
        raise LifecycleError(
            f"promote-to-demo source_db '{source_db}' must match '^st_cert_sdae_[a-z0-9_]+$'."
        )
    if target_db == FORBIDDEN_DB:
        raise LifecycleError(f"promote-to-demo refuses forbidden target '{target_db}'.")
    if not CERT_DB_REGEX.match(target_db):
        raise LifecycleError(
            f"promote-to-demo target_db '{target_db}' must match '^st_cert_[a-z0-9_]+$'."
        )
    if source_db == target_db:
        raise LifecycleError("source_db and target_db must be distinct.")

    run_db_guard_preflight(source_db, db_host=db_host)
    run_db_guard_preflight(target_db, db_host=db_host)

    source_p0 = assert_p0_gate(source_db, container_db=container_db)
    source_counts = get_table_row_counts(source_db, container_db=container_db)

    prep_sql = (
        f"CREATE DATABASE IF NOT EXISTS `{target_db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
        f"GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, LOCK TABLES "
        f"ON `{target_db}`.* TO 'twin_app'@'%';\n"
        f"GRANT SELECT ON `{target_db}`.* TO 'ddss_reader'@'%';\n"
        f"FLUSH PRIVILEGES;\n"
    )
    mysql_exec(prep_sql, container_db=container_db)

    pipe_cmd = (
        f"mysqldump --defaults-extra-file={CONTAINER_ROOT_CNF} "
        f"--default-character-set=utf8mb4 --single-transaction --routines --triggers "
        f"--no-tablespaces --add-drop-table '{source_db}' "
        f"| mysql --defaults-extra-file={CONTAINER_ROOT_CNF} --default-character-set=utf8mb4 '{target_db}'"
    )
    proc = subprocess.run(
        [DOCKER_BIN, "exec", container_db, "bash", "-c", pipe_cmd],
        text=True,
        capture_output=True,
        check=False,
    )
    if proc.returncode != 0:
        raise LifecycleError(
            f"mysqldump->mysql promotion failed ({source_db} -> {target_db}): "
            f"{proc.stderr.strip() or proc.stdout.strip()}"
        )

    target_p0 = assert_p0_gate(target_db, container_db=container_db)
    target_counts = get_table_row_counts(target_db, container_db=container_db)

    if source_counts != target_counts:
        diffs = {
            k: {"source": source_counts.get(k), "target": target_counts.get(k)}
            for k in sorted(set(source_counts) | set(target_counts))
            if source_counts.get(k) != target_counts.get(k)
        }
        raise LifecycleError(
            f"Row count mismatch after promotion ({source_db} -> {target_db}): {diffs}"
        )

    return {
        "status": "PASS",
        "action": "promote-to-demo",
        "source_db": source_db,
        "target_db": target_db,
        "container_db": container_db,
        "source_p0_metrics": source_p0,
        "target_p0_metrics": target_p0,
        "tables_verified": len(target_counts),
        "total_rows_promoted": sum(target_counts.values()),
    }


def build_arg_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(
        prog="db_lifecycle.py",
        description="ST-SDAE V1.1 Fail-Closed Database Lifecycle & Promotion Tool",
    )
    sub = parser.add_subparsers(dest="subcommand", required=True)

    p_init = sub.add_parser(
        "init-db",
        help="Initialize an isolated st_cert_sdae_* database from database/schema_canon_v3.sql and verify Exit Gate P0",
    )
    p_init.add_argument("--db", required=True, help="Target scratch DB name (must match ^st_cert_sdae_[a-z0-9_]+$)")
    p_init.add_argument("--container-db", default=DEFAULT_DB_CONTAINER, help="MySQL container name")
    p_init.add_argument("--host", default=DEFAULT_DB_HOST, help="Internal DB host for db_guard.sh")
    p_init.add_argument("--profile", default=None, help="Optional profile tag (ignored by init-db)")
    p_init.add_argument("--mode", default=None, help="Optional mode tag (ignored by init-db)")

    p_verify = sub.add_parser(
        "verify-p0",
        help="Verify Exit Gate P0 (57 BASE TABLES / 545 COLUMNS / 100 FOREIGN KEYS / 0 VIEWS) on an st_cert_* database",
    )
    p_verify.add_argument("--db", required=True, help="Database name to verify")
    p_verify.add_argument("--container-db", default=DEFAULT_DB_CONTAINER, help="MySQL container name")
    p_verify.add_argument("--host", default=DEFAULT_DB_HOST, help="Internal DB host for db_guard.sh")

    p_promo = sub.add_parser(
        "promote-to-demo",
        help="Atomically promote a certified st_cert_sdae_* database into st_cert_faculty_twin_demo_20261102",
    )
    p_promo.add_argument("--source-db", required=True, help="Verified source st_cert_sdae_* database")
    p_promo.add_argument(
        "--target-db",
        default=DEFAULT_DEMO_DB,
        help=f"Target live demo database (default: {DEFAULT_DEMO_DB})",
    )
    p_promo.add_argument("--container-db", default=DEFAULT_DB_CONTAINER, help="MySQL container name")
    p_promo.add_argument("--host", default=DEFAULT_DB_HOST, help="Internal DB host for db_guard.sh")

    return parser


def main(argv: list[str] | None = None) -> int:
    parser = build_arg_parser()
    args = parser.parse_args(argv)
    try:
        if args.subcommand == "init-db":
            result = init_db(args.db, container_db=args.container_db, db_host=args.host)
        elif args.subcommand == "verify-p0":
            run_db_guard_preflight(args.db, db_host=args.host)
            metrics = assert_p0_gate(args.db, container_db=args.container_db)
            result = {
                "status": "PASS",
                "action": "verify-p0",
                "database": args.db,
                "p0_metrics": metrics,
            }
        elif args.subcommand == "promote-to-demo":
            result = promote_to_demo(
                args.source_db,
                target_db=args.target_db,
                container_db=args.container_db,
                db_host=args.host,
            )
        else:
            parser.error(f"Unknown subcommand: {args.subcommand}")
            return 2
        print(json.dumps(result, indent=2, ensure_ascii=False))
        return 0
    except LifecycleError as exc:
        err_payload = {
            "status": "FAIL",
            "action": getattr(args, "subcommand", None),
            "error": str(exc),
        }
        print(json.dumps(err_payload, indent=2, ensure_ascii=False), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
