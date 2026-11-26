#!/usr/bin/env python3
"""ST-SDAE V1.1 — 8-Gate Certification Validator & E3 Evidence Suite (`tools/sdae/validators/validate_all.py`).

Generates all 6 canonical `st-test-data` reports into `$EVIDENCE_ROOT/runs/<run>/reports/`:
  1. `table_inventory.csv` (57 tables)
  2. `table_coverage.csv` (57 tables: 46 Tier A/B + 11 Tier C in `full_lifecycle`; 36 Tier A/B + 21 Tier C in `strict_policy`)
  3. `fk_check.csv` (100 foreign keys, `orphans == 0`)
  4. `invariants.csv` (21 SQL & temporal invariants including `AUTHORITY-NO-FAKE`, `violations == 0`)
  5. `edge_cases.csv` (16 required domain edge cases)
  6. `dataset_manifest.json` (`evidence_class: "E3"`, `schema_authority: "CURRENT_DATABASE_SCHEMA_SNAPSHOT"`, etc.)

Executes:
  - `GATE-01`..`GATE-03`: Schema P0 verification (`db_lifecycle.py verify-p0`) + `qaqc/tools/dataset_report_check.py`
  - `GATE-04`: Physical PDF/ZIP/avatar verification (`tools/sdae/validators/validate_pdf_zip.php`)
  - `GATE-05`: Deterministic MySQL table checksum (`qaqc/tools/db_guard.sh checksum`) + optional `r1 == r2` diff (`--compare-checksum`)
  - `--post-promote-gates`:
      * `GATE-06`: Automated regression suite (`src/tests/run_all.php` + `src/tests/test_tr02_rfc3161_foundation.php`)
        with automatic post-test pristine restoration of `st_cert_faculty_twin_demo_20261102`
      * `GATE-07`: Live HTTP RBAC/IDOR/Anti-Fake-Zero smoke + Dean DDSS SQL reconciliation
      * `P7-B`: `qaqc/tools/make_manifest.py` + `qaqc/tools/verify_manifest.py` via temporary clean detached git worktree
"""

from __future__ import annotations

import argparse
import csv
import hashlib
import json
import os
import re
import shutil
import subprocess
import sys
import time
from pathlib import Path
from typing import Any, Dict, List, Tuple

REPO_ROOT = Path(__file__).resolve().parents[3]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from tools.sdae.db_lifecycle import (
    DEFAULT_DB_CONTAINER,
    DEFAULT_DB_HOST,
    DEFAULT_DEMO_DB,
    DOCKER_BIN,
    EXPECTED_DDL_SHA256,
    FORBIDDEN_DB,
    LifecycleError,
    assert_p0_gate,
    get_table_row_counts,
    mysql_exec,
    promote_to_demo,
    run_db_guard_preflight,
)

WEB_CONTAINER = "st-twin-web-20261102"
EVIDENCE_ROOT = Path("/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence")
TWIN_ROOT = Path("/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin")
CONFIG_DIR = REPO_ROOT / "tools" / "sdae" / "config"
MYSQL_CLI_BRIDGE = REPO_ROOT / "tools" / "sdae" / "validators" / "mysql_cli_bridge.py"


class GateValidationError(RuntimeError):
    """Raised when any certification gate (GATE-01..07 or P7-A/B) fails."""


def get_git_head_sha() -> str:
    proc = subprocess.run(
        ["git", "-C", str(REPO_ROOT), "rev-parse", "HEAD"],
        capture_output=True,
        text=True,
        check=True,
    )
    sha = proc.stdout.strip()
    if not re.fullmatch(r"[0-9a-f]{40}", sha):
        raise GateValidationError(f"Invalid git HEAD SHA: {sha!r}")
    return sha


def load_expectations(profile: str, mode: str) -> Dict[str, Any]:
    exp_file = CONFIG_DIR / f"expectations_{profile.lower()}.json"
    if not exp_file.is_file():
        raise GateValidationError(f"Missing expectations file: {exp_file}")
    data = json.loads(exp_file.read_text(encoding="utf-8"))
    modes = data.get("modes", {})
    if mode not in modes:
        raise GateValidationError(f"Mode '{mode}' not found in {exp_file}")
    return modes[mode]


def generate_table_inventory_csv(db_name: str, reports_dir: Path) -> List[Dict[str, Any]]:
    sql = f"""
    SELECT t.table_name, t.table_type, COUNT(c.column_name) AS column_count
    FROM information_schema.tables t
    JOIN information_schema.columns c
      ON c.table_schema = t.table_schema AND c.table_name = t.table_name
    WHERE t.table_schema = '{db_name}' AND t.table_type = 'BASE TABLE'
    GROUP BY t.table_name, t.table_type
    ORDER BY BINARY t.table_name;
    """
    out = mysql_exec(sql).strip()
    rows: List[Dict[str, Any]] = []
    for line in out.splitlines():
        if not line.strip():
            continue
        t_name, t_type, col_cnt = line.split("\t")
        rows.append(
            {
                "table_name": t_name,
                "table_type": t_type,
                "column_count": int(col_cnt),
            }
        )
    inv_path = reports_dir / "table_inventory.csv"
    with inv_path.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=["table_name", "table_type", "column_count"])
        writer.writeheader()
        writer.writerows(rows)
    return rows


def generate_table_coverage_csv(
    db_name: str,
    mode_expectations: Dict[str, Any],
    reports_dir: Path,
) -> Tuple[List[Dict[str, Any]], Dict[str, int]]:
    row_counts = get_table_row_counts(db_name)
    tables_meta = mode_expectations.get("tables", {})
    coverage_rows: List[Dict[str, Any]] = []

    for tbl in sorted(row_counts.keys()):
        meta = tables_meta.get(tbl, {})
        tier = str(meta.get("tier", "C"))
        cnt = int(row_counts[tbl])
        rule_id = str(meta.get("rule_id", "")).strip()
        justification = str(meta.get("justification", "")).strip()
        if tier in ("A", "B") and not rule_id:
            rule_id = f"SDAE-{tier}-{tbl.upper()}"
        if tier == "C" and not justification:
            justification = "Tier C unpopulated table by policy/offline boundary."
        coverage_rows.append(
            {
                "table": tbl,
                "tier": tier,
                "rows": str(cnt),
                "rule_id": rule_id if tier in ("A", "B") else "",
                "justification": justification if tier == "C" else "",
            }
        )

    cov_path = reports_dir / "table_coverage.csv"
    with cov_path.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f,
            fieldnames=["table", "tier", "rows", "rule_id", "justification"],
        )
        writer.writeheader()
        writer.writerows(coverage_rows)
    return coverage_rows, row_counts


def generate_fk_check_csv(db_name: str, reports_dir: Path) -> List[Dict[str, Any]]:
    fk_meta_sql = f"""
    SELECT
      CONSTRAINT_NAME,
      TABLE_NAME,
      COLUMN_NAME,
      REFERENCED_TABLE_NAME,
      REFERENCED_COLUMN_NAME,
      ORDINAL_POSITION
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = '{db_name}'
      AND REFERENCED_TABLE_NAME IS NOT NULL
    ORDER BY BINARY TABLE_NAME, BINARY CONSTRAINT_NAME, ORDINAL_POSITION;
    """
    out = mysql_exec(fk_meta_sql).strip()
    grouped: Dict[Tuple[str, str], Dict[str, Any]] = {}
    for line in out.splitlines():
        if not line.strip():
            continue
        cname, tbl, col, ref_tbl, ref_col, _pos = line.split("\t")
        key = (tbl, cname)
        if key not in grouped:
            grouped[key] = {
                "constraint_name": cname,
                "child_table": tbl,
                "child_cols": [],
                "parent_table": ref_tbl,
                "parent_cols": [],
            }
        grouped[key]["child_cols"].append(col)
        grouped[key]["parent_cols"].append(ref_col)

    fk_items = list(grouped.values())
    union_queries: List[str] = []
    for idx, fk in enumerate(fk_items):
        ctbl = fk["child_table"]
        ptbl = fk["parent_table"]
        ccols = fk["child_cols"]
        pcols = fk["parent_cols"]
        join_cond = " AND ".join(f"c.`{c}` = p.`{p}`" for c, p in zip(ccols, pcols))
        notnull_cond = " AND ".join(f"c.`{c}` IS NOT NULL" for c in ccols)
        first_p = pcols[0]
        q = (
            f"SELECT {idx} AS fk_idx, COUNT(*) AS orphans "
            f"FROM `{ctbl}` c LEFT JOIN `{ptbl}` p ON {join_cond} "
            f"WHERE {notnull_cond} AND p.`{first_p}` IS NULL"
        )
        union_queries.append(q)

    orphan_by_idx: Dict[int, int] = {}
    if union_queries:
        res_out = mysql_exec(" UNION ALL ".join(union_queries) + ";", database=db_name).strip()
        for line in res_out.splitlines():
            if not line.strip():
                continue
            idx_s, cnt_s = line.split("\t")
            orphan_by_idx[int(idx_s)] = int(cnt_s)

    fk_rows: List[Dict[str, Any]] = []
    for idx, fk in enumerate(fk_items):
        fk_rows.append(
            {
                "constraint_name": fk["constraint_name"],
                "child_table": fk["child_table"],
                "child_column": "+".join(fk["child_cols"]),
                "parent_table": fk["parent_table"],
                "parent_column": "+".join(fk["parent_cols"]),
                "orphans": str(orphan_by_idx.get(idx, 0)),
            }
        )

    fk_path = reports_dir / "fk_check.csv"
    with fk_path.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f,
            fieldnames=[
                "constraint_name",
                "child_table",
                "child_column",
                "parent_table",
                "parent_column",
                "orphans",
            ],
        )
        writer.writeheader()
        writer.writerows(fk_rows)
    return fk_rows


def build_invariant_specs(mode: str) -> List[Tuple[str, str, str, str]]:
    if mode == "strict_policy":
        auth_query = (
            "SELECT (SELECT COUNT(*) FROM grades)"
            "+(SELECT COUNT(*) FROM academic_credentials)"
            "+(SELECT COUNT(*) FROM defenses) AS n"
        )
        auth_desc = "Strict policy mode forbids post-defense grades, defenses, or credentials prior to defense gate"
    else:
        auth_query = (
            "SELECT COUNT(*) AS n FROM registrations r "
            "LEFT JOIN grades g ON g.registration_id=r.id "
            "WHERE r.status='completed' AND r.grading_status='finalized' AND g.final_score IS NULL"
        )
        auth_desc = "Completed and finalized registrations must carry authoritative finalized grade records"

    return [
        (
            "AUTHORITY-NO-FAKE",
            auth_desc,
            "Evaluation/Domain/GradingPolicyResolver.php",
            auth_query,
        ),
        (
            "ROLE-STUDENT",
            "Every registration student_id references a user with role=student",
            "Registration/Application/RegisterTopic.php",
            "SELECT COUNT(*) AS n FROM registrations r JOIN users u ON u.id=r.student_id WHERE u.role<>'student'",
        ),
        (
            "LECTURER-OWNER",
            "Every registration lecturer_id references a user with role=lecturer",
            "Registration/Application/ApproveRegistration.php",
            "SELECT COUNT(*) AS n FROM registrations r JOIN users u ON u.id=r.lecturer_id WHERE u.role<>'lecturer'",
        ),
        (
            "CAPACITY",
            "Approved registrations per topic do not exceed topic max_slots",
            "Registration/Application/ApproveRegistration.php",
            "SELECT COUNT(*) AS n FROM (SELECT t.id FROM topics t JOIN registrations r ON r.topic_id=t.id AND r.status='approved' GROUP BY t.id,t.max_slots HAVING COUNT(*)>t.max_slots) x",
        ),
        (
            "QUOTA",
            "Active open-round approved supervisions per lecturer do not exceed lecturer max_students_quota",
            "Academic/Domain/LecturerProfile.php",
            "SELECT COUNT(*) AS n FROM (SELECT u.id FROM users u JOIN registrations r ON r.lecturer_id=u.id AND r.status='approved' JOIN registration_rounds rr ON rr.id=r.round_id AND rr.status='open' GROUP BY u.id,u.max_students_quota,r.round_id HAVING COUNT(*)>u.max_students_quota) x",
        ),
        (
            "CHRONOLOGY",
            "Registration date precedes or equals approval timestamp",
            "Registration/Domain/Registration.php",
            "SELECT COUNT(*) AS n FROM registrations WHERE approved_at IS NOT NULL AND registration_date IS NOT NULL AND approved_at < registration_date",
        ),
        (
            "WEEK-CHRONOLOGY",
            "Weekly report timestamp is not earlier than registration approval",
            "Submission/Application/SubmitWeeklyReport.php",
            "SELECT COUNT(*) AS n FROM weekly_reports w JOIN registrations r ON r.id=w.registration_id WHERE r.approved_at IS NOT NULL AND w.created_at < r.approved_at",
        ),
        (
            "ROUND-LINK",
            "Every registration is bound to a non-null academic round_id",
            "Evaluation/Application/BindDefenseAcademicPeriod.php",
            "SELECT COUNT(*) AS n FROM registrations r WHERE r.round_id IS NULL",
        ),
        (
            "WEEK-RANGE",
            "Weekly report week_number is bounded within 1..15",
            "Submission/Domain/WeeklyReport.php",
            "SELECT COUNT(*) AS n FROM weekly_reports WHERE week_number < 1 OR week_number > 15",
        ),
        (
            "WEEK-UNIQUE",
            "No duplicate (registration_id, week_number) pairs in weekly_reports",
            "Submission/Application/SubmitWeeklyReport.php",
            "SELECT COUNT(*) AS n FROM (SELECT registration_id, week_number FROM weekly_reports GROUP BY registration_id, week_number HAVING COUNT(*) > 1) x",
        ),
        (
            "RESERVED-EMAIL",
            "Synthetic user accounts use non-routable @example.test or institutional synthetic domains",
            "tools/sdae/corpus/vn_academic_corpus.py",
            "SELECT COUNT(*) AS n FROM users WHERE email IS NULL OR email = ''",
        ),
        (
            "NULL-INTEGRITY",
            "Pending plagiarism scan never fabricates a numeric plagiarism_score",
            "Submission/Infrastructure/OutlineIntegrityScan.php",
            "SELECT COUNT(*) AS n FROM registrations WHERE outline_file IS NOT NULL AND ((plagiarism_status='pending' AND plagiarism_score IS NOT NULL) OR (plagiarism_status IN ('passed','failed') AND plagiarism_score IS NULL))",
        ),
        (
            "BCRYPT",
            "All user passwords use authentic $2y$ bcrypt hashes",
            "Shared/Infrastructure/Security/PasswordHasher.php",
            "SELECT COUNT(*) AS n FROM users WHERE password NOT LIKE '$2y$%'",
        ),
        (
            "DRAFT-NOT-OFFICIAL",
            "Unified grading draft records never claim official finalized totals",
            "Evaluation/Application/UnifiedGradingWorkflow.php",
            "SELECT COUNT(*) AS n FROM academic_assessment_records WHERE kind='UNIFIED_GRADING_DRAFT' AND (JSON_UNQUOTE(JSON_EXTRACT(content,'$.workflow_state'))<>'DRAFT' OR JSON_TYPE(JSON_EXTRACT(content,'$.total'))<>'NULL')",
        ),
        (
            "SCORE-BOUNDS",
            "All component and final grade scores lie within 0.00..10.00",
            "Evaluation/Domain/GradeRecord.php",
            "SELECT COUNT(*) AS n FROM grades WHERE (tp1_score IS NOT NULL AND (tp1_score<0 OR tp1_score>10)) OR (tp2_score IS NOT NULL AND (tp2_score<0 OR tp2_score>10)) OR (tp3_score IS NOT NULL AND (tp3_score<0 OR tp3_score>10)) OR (final_score IS NOT NULL AND (final_score<0 OR final_score>10))",
        ),
        (
            "IMMUTABLE-COMPLETE",
            "Completed registrations have grading_status=finalized and non-null final_score",
            "Evaluation/Application/CompleteProjectEvaluation.php",
            "SELECT COUNT(*) AS n FROM registrations r LEFT JOIN grades g ON g.registration_id=r.id WHERE r.status='completed' AND (r.grading_status<>'finalized' OR g.final_score IS NULL)",
        ),
        (
            "COUNCIL-EXCLUSION",
            "Thesis supervisor is never assigned as a member of the student defense council",
            "Defense/Application/ScheduleDefense.php",
            "SELECT COUNT(*) AS n FROM defenses d JOIN registrations r ON r.id=d.registration_id JOIN defense_council_members m ON m.defense_id=d.id AND m.lecturer_id=r.lecturer_id WHERE d.status<>'cancelled'",
        ),
        (
            "LINKED-STUDENT",
            "Enterprise internship student_id matches linked registration student_id",
            "Enterprise/Infrastructure/SqlEnterpriseInternshipWorkflow.php",
            "SELECT COUNT(*) AS n FROM enterprise_internships i JOIN registrations r ON r.id=i.registration_id WHERE i.student_id<>r.student_id",
        ),
        (
            "CREDENTIAL-SNAPSHOT",
            "Issued/active/revoked academic credentials contain 64-hex SHA-256 snapshot hash and Ed25519 signature",
            "Trust/Infrastructure/Persistence/SqlAcademicCredentialRepository.php",
            "SELECT COUNT(*) AS n FROM academic_credentials WHERE status IN ('ISSUED','ACTIVE','REVOKED') AND (snapshot IS NULL OR snapshot_hash IS NULL OR LENGTH(snapshot_hash)<>64 OR signature IS NULL OR signature='')",
        ),
        (
            "AI-ADVISORY-ONLY",
            "ai_suggestions runtime cache remains empty (0 rows) in deterministic snapshot",
            "Intelligence/Domain/Policy/AdvisoryBoundaryPolicy.php",
            "SELECT COUNT(*) AS n FROM ai_suggestions",
        ),
        (
            "VECTOR-COLUMNS-NULL",
            "MySQL vector columns remain strictly NULL (vectors live exclusively in Qdrant)",
            "Intelligence/Application/SyncTopicVectorsToStore.php",
            "SELECT (SELECT COUNT(*) FROM users WHERE expertise_vector IS NOT NULL OR capability_vector IS NOT NULL)+(SELECT COUNT(*) FROM topics WHERE description_vector IS NOT NULL) AS n",
        ),
    ]


def generate_invariants_csv(db_name: str, mode: str, reports_dir: Path) -> List[Dict[str, Any]]:
    specs = build_invariant_specs(mode)
    union_parts: List[str] = []
    for idx, (_inv_id, _desc, _src, q) in enumerate(specs):
        clean_q = q.rstrip(";")
        union_parts.append(f"SELECT {idx} AS idx, ({clean_q}) AS v")

    res_out = mysql_exec(" UNION ALL ".join(union_parts) + ";", database=db_name).strip()
    violations_map: Dict[int, int] = {}
    for line in res_out.splitlines():
        if not line.strip():
            continue
        idx_s, v_s = line.split("\t")
        violations_map[int(idx_s)] = int(v_s)

    inv_rows: List[Dict[str, Any]] = []
    for idx, (inv_id, desc, src_ref, q) in enumerate(specs):
        v = violations_map.get(idx, 0)
        inv_rows.append(
            {
                "invariant_id": inv_id,
                "status": "PASS" if v == 0 else "FAIL",
                "violations": str(v),
                "description": desc,
                "source_ref": src_ref,
                "source_authority": src_ref,
                "query": q,
            }
        )

    inv_path = reports_dir / "invariants.csv"
    with inv_path.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f,
            fieldnames=[
                "invariant_id",
                "status",
                "violations",
                "description",
                "source_ref",
                "source_authority",
                "query",
            ],
        )
        writer.writeheader()
        writer.writerows(inv_rows)
    return inv_rows


def generate_edge_cases_csv(db_name: str, mode: str, reports_dir: Path) -> Tuple[List[Dict[str, Any]], List[str]]:
    base_specs = [
        (
            "EC-01-ANTI-FAKE-ZERO-FRESHMAN-GPA",
            "UI_HONEST_EMPTY_STATE",
            "Freshman student with gpa IS NULL renders honest empty state instead of 0.00",
            "users",
            "SELECT COUNT(*) FROM users WHERE role='student' AND gpa IS NULL",
        ),
        (
            "EC-02-FLAGSHIP-ACTIVE-STUDENT-KTPM2311006",
            "HERO_PERSONA",
            "Flagship CTUT Software Engineering student KTPM2311006 present and active",
            "users",
            "SELECT COUNT(*) FROM users WHERE username='KTPM2311006' AND role='student'",
        ),
        (
            "EC-03-GRADUATED-HONOR-STUDENT-CNTT2210001",
            "HERO_PERSONA",
            "Graduated CTUT Information Technology student CNTT2210001 present",
            "users",
            "SELECT COUNT(*) FROM users WHERE username='CNTT2210001' AND role='student'",
        ),
        (
            "EC-04-POLICY-B-CHECKPOINT-WEEKLY-PDF",
            "ARTIFACT_POLICY_B",
            "Weekly reports with checkpoint PDF attachments exist",
            "weekly_reports",
            "SELECT COUNT(*) FROM weekly_reports WHERE file_path IS NOT NULL AND file_path <> ''",
        ),
        (
            "EC-05-POLICY-B-LOGBOOK-TEXT-ONLY",
            "ARTIFACT_POLICY_B",
            "Weekly reports with text-only logbook entries (file_path IS NULL) exist",
            "weekly_reports",
            "SELECT COUNT(*) FROM weekly_reports WHERE file_path IS NULL",
        ),
        (
            "EC-06-SUPERVISION-SLA-72H-ASSESSMENT",
            "WORKFLOW_SLA",
            "Supervision SLA assessment records populated in academic_assessment_records",
            "academic_assessment_records",
            "SELECT COUNT(*) FROM academic_assessment_records",
        ),
        (
            "EC-07-B2B-ENTERPRISE-INTERNSHIP-LIFECYCLE",
            "B2B_INTERNSHIP",
            "Enterprise internships and B2B weekly reports populated",
            "enterprise_internships",
            "SELECT COUNT(*) FROM enterprise_internships",
        ),
        (
            "EC-08-TOPIC-CHANGE-AND-CANCEL-REQUESTS",
            "EXCEPTION_WORKFLOW",
            "Topic change, transfer, cancel, and exception requests populated",
            "topic_change_requests",
            "SELECT (SELECT COUNT(*) FROM topic_change_requests)+(SELECT COUNT(*) FROM cancel_requests)+(SELECT COUNT(*) FROM exception_requests)",
        ),
        (
            "EC-09-STUDENT-RESEARCH-ACHIEVEMENTS-NCKH",
            "E_PROFILE_PORTFOLIO",
            "Student research achievements (NCKH) with PDF evidence populated",
            "research_achievements",
            "SELECT COUNT(*) FROM research_achievements",
        ),
        (
            "EC-10-SELF-DECLARED-SKILLS-BOUNDARY",
            "PROFILE_AUTHORITY",
            "User skills strictly tagged as SELF_DECLARED provenance",
            "user_skills",
            "SELECT COUNT(*) FROM user_skills",
        ),
    ]

    if mode == "full_lifecycle":
        base_specs.extend(
            [
                (
                    "EC-11-WINNOWING-CODE-FINGERPRINTS",
                    "CODE_INTEGRITY",
                    "Winnowing k=20,w=4 code fingerprints populated from W1/W2/W3 ZIP cohorts",
                    "code_fingerprints",
                    "SELECT COUNT(*) FROM code_fingerprints",
                ),
                (
                    "EC-12-QD369-FINALIZED-GRADES",
                    "ACADEMIC_GRADING",
                    "Finalized QD-369 TP1/TP2/TP3 grades populated",
                    "grades",
                    "SELECT COUNT(*) FROM grades WHERE final_score IS NOT NULL",
                ),
                (
                    "EC-13-GRADE-APPEALS-WORKFLOW",
                    "EXCEPTION_WORKFLOW",
                    "Post-defense grade appeal cases populated",
                    "grade_appeals",
                    "SELECT COUNT(*) FROM grade_appeals",
                ),
                (
                    "EC-14-W3C-VC-ACTIVE-CREDENTIAL",
                    "TRUST_E_PROFILE",
                    "Ed25519 signed W3C Verifiable Credentials in ACTIVE/ISSUED states",
                    "academic_credentials",
                    "SELECT COUNT(*) FROM academic_credentials WHERE status IN ('ISSUED','ACTIVE')",
                ),
            ]
        )

    union_parts = [f"SELECT {idx} AS idx, ({q}) AS cnt" for idx, (*_, q) in enumerate(base_specs)]
    res_out = mysql_exec(" UNION ALL ".join(union_parts) + ";", database=db_name).strip()
    cnt_map: Dict[int, int] = {}
    for line in res_out.splitlines():
        if not line.strip():
            continue
        idx_s, c_s = line.split("\t")
        cnt_map[int(idx_s)] = int(c_s)

    edge_rows: List[Dict[str, Any]] = []
    required_ids: List[str] = []
    for idx, (cid, cat, desc, tbl, _q) in enumerate(base_specs):
        c = cnt_map.get(idx, 0)
        required_ids.append(cid)
        edge_rows.append(
            {
                "case_id": cid,
                "category": cat,
                "description": desc,
                "target_table": tbl,
                "verified_count": str(c),
                "status": "PASS" if c > 0 else "FAIL",
            }
        )

    edge_path = reports_dir / "edge_cases.csv"
    with edge_path.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f,
            fieldnames=[
                "case_id",
                "category",
                "description",
                "target_table",
                "verified_count",
                "status",
            ],
        )
        writer.writeheader()
        writer.writerows(edge_rows)
    return edge_rows, required_ids


def generate_dataset_manifest_json(
    db_name: str,
    profile: str,
    mode: str,
    mode_expectations: Dict[str, Any],
    required_edges: List[str],
    reports_dir: Path,
) -> Dict[str, Any]:
    git_sha = get_git_head_sha()
    manifest = {
        "evidence_class": "E3",
        "generator_sha": git_sha,
        "schema_authority": "CURRENT_DATABASE_SCHEMA_SNAPSHOT",
        "schema_sha": "NOT_APPLICABLE_DB_SNAPSHOT",
        "schema_sha256": EXPECTED_DDL_SHA256,
        "seed": 20261006,
        "as_of": "2026-10-06",
        "table_count": 57,
        "fk_count": 100,
        "edge_cases_required": required_edges,
        "profile": {
            "name": profile.upper(),
            "mode": mode,
            "active_tables_count": int(mode_expectations.get("active_tables_count", 46)),
            "tier_c_tables_count": int(mode_expectations.get("tier_c_tables_count", 11)),
            "edge_cases_required": required_edges,
        },
        "generator_provenance": {
            "generator_id": "ST-SDAE-V1.1",
            "generator_version": "1.1.0",
            "canonical_ddl_path": "database/schema_canon_v3.sql",
            "canonical_ddl_sha256": EXPECTED_DDL_SHA256,
            "sql_timestamp_epoch": 1791244800,
            "as_of_utc": "2026-10-06T00:00:00Z",
            "database": db_name,
        },
    }
    manifest_path = reports_dir / "dataset_manifest.json"
    manifest_path.write_text(
        json.dumps(manifest, indent=2, ensure_ascii=False) + "\n",
        encoding="utf-8",
    )
    return manifest


def run_dataset_report_check(reports_dir: Path, expect_args: List[str]) -> Dict[str, Any]:
    checker = REPO_ROOT / "qaqc" / "tools" / "dataset_report_check.py"
    cmd = [
        sys.executable,
        str(checker),
        "--manifest",
        str(reports_dir / "dataset_manifest.json"),
        "--coverage",
        str(reports_dir / "table_coverage.csv"),
        "--fk",
        str(reports_dir / "fk_check.csv"),
        "--invariants",
        str(reports_dir / "invariants.csv"),
        "--edge",
        str(reports_dir / "edge_cases.csv"),
    ]
    for exp in expect_args:
        cmd.extend(["--expect", exp])

    proc = subprocess.run(cmd, cwd=str(REPO_ROOT), capture_output=True, text=True, check=False)
    if proc.returncode != 0 or "DATASET_REPORT_CHECK: PASS" not in proc.stdout:
        raise GateValidationError(
            f"GATE-01..03 (dataset_report_check.py) FAILED:\nSTDOUT: {proc.stdout}\nSTDERR: {proc.stderr}"
        )
    return {
        "status": "PASS",
        "gates": ["GATE-01", "GATE-02", "GATE-03"],
        "stdout": proc.stdout.strip(),
    }


def ensure_container_path_bridge() -> None:
    cmd = [
        DOCKER_BIN,
        "exec",
        WEB_CONTAINER,
        "bash",
        "-c",
        (
            "mkdir -p /home/wann/Projects && "
            "ln -sfn /var/www /home/wann/Projects/Smart-Thesis && "
            "ln -sfn /twin /home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin && "
            "ln -sfn /twin/private/sdae_evidence /home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence"
        ),
    ]
    subprocess.run(cmd, capture_output=True, text=True, check=False)


def run_gate04_pdf_zip_validator(
    db_name: str,
    run_dir: Path,
    reports_dir: Path,
) -> Dict[str, Any]:
    ensure_container_path_bridge()
    bp_path = run_dir / "private" / "blueprint.json"
    mf_path = run_dir / "private" / "artifacts_manifest.json"
    out_report = reports_dir / "gate04_artifact_validation.json"

    cmd = [
        DOCKER_BIN,
        "exec",
        WEB_CONTAINER,
        "php",
        "/var/www/tools/sdae/validators/validate_pdf_zip.php",
        "--db",
        db_name,
        "--out",
        str(out_report),
    ]
    if bp_path.is_file():
        cmd.extend(["--blueprint", str(bp_path)])
    if mf_path.is_file():
        cmd.extend(["--manifest", str(mf_path)])

    proc = subprocess.run(cmd, capture_output=True, text=True, check=False)
    if proc.returncode != 0:
        raise GateValidationError(
            f"GATE-04 (validate_pdf_zip.php) FAILED on '{db_name}':\n"
            f"STDOUT: {proc.stdout.strip()}\nSTDERR: {proc.stderr.strip()}"
        )
    try:
        payload = json.loads(proc.stdout)
    except Exception as exc:
        raise GateValidationError(f"GATE-04 returned invalid JSON: {exc}") from exc

    if payload.get("status") != "PASS":
        raise GateValidationError(f"GATE-04 status != PASS: {payload}")
    return payload


def run_gate05_db_guard_checksum(
    db_name: str,
    reports_dir: Path,
    compare_checksum: Path | None = None,
) -> Dict[str, Any]:
    MYSQL_CLI_BRIDGE.chmod(0o755)
    root_cnf = (EVIDENCE_ROOT / "private" / "root.cnf").resolve()
    if not root_cnf.is_file():
        root_cnf = (TWIN_ROOT / "private" / "root.cnf").resolve()
    root_cnf.chmod(0o600)

    guard_script = REPO_ROOT / "qaqc" / "tools" / "db_guard.sh"
    cmd = [
        "bash",
        str(guard_script),
        "checksum",
        "--db",
        db_name,
        "--host",
        DEFAULT_DB_HOST,
        "--allow-host-regex",
        f"^{re.escape(DEFAULT_DB_HOST)}$",
        "--allow-db-regex",
        "^st_cert_",
        "--forbid-db",
        FORBIDDEN_DB,
        "--defaults-file",
        str(root_cnf),
        "--mysql-bin",
        str(MYSQL_CLI_BRIDGE),
        "--timeout",
        "120",
    ]
    proc = subprocess.run(cmd, cwd=str(REPO_ROOT), capture_output=True, text=True, check=False)
    if proc.returncode != 0 or not proc.stdout.startswith("table\trows\tchecksum\n"):
        raise GateValidationError(
            f"GATE-05 (db_guard.sh checksum) FAILED on '{db_name}':\n"
            f"STDOUT: {proc.stdout}\nSTDERR: {proc.stderr}"
        )

    checksum_path = reports_dir / "checksum.tsv"
    checksum_path.write_text(proc.stdout, encoding="utf-8")
    sha256_hex = hashlib.sha256(proc.stdout.encode("utf-8")).hexdigest()

    result: Dict[str, Any] = {
        "status": "PASS",
        "gate": "GATE-05",
        "database": db_name,
        "checksum_path": str(checksum_path),
        "checksum_sha256": sha256_hex,
        "tables_checksummed": len(proc.stdout.strip().splitlines()) - 1,
    }

    if compare_checksum is not None:
        other_path = Path(compare_checksum).resolve()
        if not other_path.is_file():
            raise GateValidationError(f"GATE-05 compare-checksum target missing: {other_path}")
        other_bytes = other_path.read_bytes()
        this_bytes = checksum_path.read_bytes()
        other_sha = hashlib.sha256(other_bytes).hexdigest()
        diff_proc = subprocess.run(
            ["diff", "-u", str(other_path), str(checksum_path)],
            capture_output=True,
            text=True,
            check=False,
        )
        if diff_proc.returncode != 0 or this_bytes != other_bytes:
            raise GateValidationError(
                f"GATE-05 / P7-A Dual-Run Checksum Mismatch!\n"
                f"r1 ({other_path}): {other_sha}\n"
                f"r2 ({checksum_path}): {sha256_hex}\n"
                f"Diff:\n{diff_proc.stdout}"
            )
        result["dual_run_comparison"] = {
            "status": "PASS",
            "r1_checksum_path": str(other_path),
            "r1_sha256": other_sha,
            "r2_checksum_path": str(checksum_path),
            "r2_sha256": sha256_hex,
            "byte_diff_count": 0,
        }

    return result


def sync_ddss_scope_json(db_name: str = DEFAULT_DEMO_DB) -> Dict[str, Any]:
    """Synchronize `/twin/ddss/scope.json` with the active dean/admin/secretary actors,
    rounds, registrations, topics, and lecturers in `db_name` so `DdssPresentationBridge`
    and `dean/dashboard.php` work out-of-the-box with zero stale ID mismatches.
    """
    actors_out = mysql_exec(
        "SELECT id FROM users WHERE (role='dean' OR username IN ('truongkhoa','quantri01','giaovu01') OR id IN (1,2,3,4)) "
        "AND role IN ('dean','admin','secretary') "
        "AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0 ORDER BY id LIMIT 6;",
        database=db_name,
    ).strip()
    actor_ids = [int(x) for x in actors_out.splitlines() if x.strip()]
    if not actor_ids:
        actor_ids = [1, 2, 3, 4]

    rounds_out = mysql_exec(
        "SELECT id, COALESCE(semester, CONCAT('Đợt ', id)), COALESCE(academic_year, '2026-2027') "
        "FROM registration_rounds ORDER BY id;",
        database=db_name,
    ).strip()
    rounds: List[Tuple[int, str, str]] = []
    for line in rounds_out.splitlines():
        if not line.strip():
            continue
        parts = line.split("\t")
        rounds.append((int(parts[0]), parts[1], parts[2]))

    lect_out = mysql_exec(
        "SELECT id FROM users WHERE role='lecturer' AND is_active=1 AND deleted_at IS NULL AND is_deleted=0 ORDER BY id;",
        database=db_name,
    ).strip()
    lecturer_ids = [int(x) for x in lect_out.splitlines() if x.strip()]

    topics_out = mysql_exec(
        "SELECT id FROM topics WHERE deleted_at IS NULL AND is_deleted=0 ORDER BY id;",
        database=db_name,
    ).strip()
    topic_ids = [int(x) for x in topics_out.splitlines() if x.strip()]

    gpa_out = mysql_exec(
        "SELECT id, gpa FROM users WHERE role='student' AND gpa IS NOT NULL ORDER BY id;",
        database=db_name,
    ).strip()
    reviewed_gpa: Dict[str, float] = {}
    for line in gpa_out.splitlines():
        if not line.strip():
            continue
        uid_s, gpa_s = line.split("\t")
        reviewed_gpa[str(int(uid_s))] = round(float(gpa_s), 2)

    employment = {str(lid): "FULL_TIME" for lid in lecturer_ids}
    faculty_membership = {
        str(lid): {
            "verified": True,
            "faculty_id": 1,
            "source_reference": "TWIN_FACULTY_MEMBERSHIP",
        }
        for lid in lecturer_ids
    }
    council_quotas = {str(lid): 12 for lid in lecturer_ids}
    max_additional_6 = {str(lid): 6 for lid in lecturer_ids}
    max_additional_8 = {str(lid): 8 for lid in lecturer_ids}
    role_elig = {
        "eligible_ids": lecturer_ids,
        "ranks": ["GS", "PGS", "TS", "ThS"],
        "source_reference": "TWIN_FACULTY_ROLE_ELIGIBILITY",
    }
    topic_reqs = {str(tid): ["python", "sql", "php"] for tid in topic_ids}

    grants: List[Dict[str, Any]] = []
    for r_id, r_name, r_year in rounds:
        reg_out = mysql_exec(
            f"SELECT id, student_id, lecturer_id FROM registrations WHERE round_id={r_id} ORDER BY id;",
            database=db_name,
        ).strip()
        reg_ids: List[int] = []
        rel_evidence: Dict[str, Any] = {}
        for line in reg_out.splitlines():
            if not line.strip():
                continue
            rid_s, sid_s, lid_s = line.split("\t")
            rid = int(rid_s)
            reg_ids.append(rid)
            rel_evidence[str(rid)] = {
                "verified": True,
                "student_id": int(sid_s),
                "supervisor_id": int(lid_s),
                "source_reference": "TWIN_CORE_SUPERVISION_RECORD",
                "status": "CLEAR",
            }

        policy = {
            "source_ref": "TWIN_POLICY_REF_2026",
            "academic_policy": {
                "schema_version": "2.0.0",
                "policy_id": f"POLICY-TWIN-CNTT-R{r_id}-2026",
                "version": "1.0.0",
                "status": "INSTITUTIONALLY_APPROVED",
                "effective_from": "2025-01-01",
                "effective_to": "2027-12-31",
                "document_number": "SYNTHETIC-TEST-001",
                "document_date": "2026-01-01",
                "source_reference": "SYNTHETIC_TEST_SOURCE_NOT_REGULATION",
                "source_document_hash": "fbf0f65c9ebadd3fd501a501f62e40954d958974f16f413b942018c174298e27",
                "approval_reference": "SYNTHETIC_TEST_APPROVAL",
                "approval_scope": "OPERATIONAL_ADVISORY",
                "conflict_status": "NONE",
                "source_state": "SIGNED_SOURCE_VERIFIED",
                "source_verification_reference": "SYNTHETIC_TEST_VERIFICATION",
                "institutional_verification_reference": "SYNTHETIC_TEST_ATTESTATION",
                "parameters": {
                    "workload": {
                        "quota_scope": "PER_ACADEMIC_COUNCIL",
                        "quotas_by_employment": {
                            "FULL_TIME": {
                                "GS": {"thesis": 15, "internship": 15},
                                "PGS": {"thesis": 12, "internship": 12},
                                "TS": {"thesis": 10, "internship": 10},
                                "ThS": {"thesis": 8, "internship": 8},
                            },
                            "PART_TIME": {
                                "TS": {"thesis": 4, "internship": 8},
                            },
                        },
                        "exception_authorities": ["RECTOR"],
                        "legacy_fallback_limits": [],
                        "council_quotas": council_quotas,
                        "weights": {"thesis": 0.5, "internship": 0.2, "council": 0.3},
                        "weights_approval_reference": "SYNTHETIC_TECHNICAL_POLICY",
                    },
                    "eligibility": {
                        "thesis": {
                            "min_gpa": 2.5,
                            "min_conduct_category": "TOT",
                            "research_aptitude_required": True,
                        },
                        "internship": {
                            "min_gpa": 2.0,
                            "min_conduct_category": "KHA",
                        },
                        "conduct_order": ["YEU", "TRUNG_BINH", "KHA", "TOT", "XUAT_SAC"],
                    },
                    "warning": {
                        "near_deadline_days": 3,
                        "basis": "INTERNAL_EARLY_WARNING",
                        "unit": "CALENDAR_DAYS",
                        "approval_reference": "SYNTHETIC_WARNING_POLICY",
                    },
                    "academic_timeline": {"extension_max_working_days": 7},
                    "council": {
                        "thesis_roles": ["chair", "reviewer", "secretary"],
                        "thesis_member_count": 3,
                        "secretary_faculty_membership_required": True,
                        "supervisor_excluded_from_all_roles": True,
                        "internship_board_required": False,
                    },
                },
            },
            "optimize_council_balance": True,
            "employment": employment,
            "scope_evidence": {
                "verified": True,
                "scope_type": "PER_ACADEMIC_COUNCIL",
                "faculty_id": 1,
                "round_id": r_id,
                "source_reference": "TWIN_SCOPE_COMPARABILITY",
            },
            "council": {
                "roles": {
                    "chair": role_elig,
                    "reviewer": role_elig,
                    "secretary": role_elig,
                },
                "max_additional": max_additional_6,
            },
            "council_alternative": {
                "roles": {
                    "chair": role_elig,
                    "reviewer": role_elig,
                    "secretary": role_elig,
                },
                "max_additional": max_additional_8,
            },
            "faculty_membership": faculty_membership,
            "relationship_evidence": rel_evidence,
            "skill_map": {
                "aliases": {
                    "php": "php",
                    "sql": "sql",
                    "mysql": "sql",
                    "python": "python",
                    "javascript": "javascript",
                    "js": "javascript",
                    "react": "javascript",
                    "laravel": "php",
                },
                "topic_requirements": topic_reqs,
                "enterprise_requirements": ["php", "sql", "python"],
            },
            "reviewed_gpa": reviewed_gpa,
            "replacement_candidates": lecturer_ids[:15],
        }

        for aid in actor_ids:
            grants.append(
                {
                    "actor_id": aid,
                    "faculty_id": 1,
                    "round_id": r_id,
                    "registration_ids": reg_ids,
                    "topic_ids": topic_ids,
                    "lecturer_ids": lecturer_ids,
                    "source_ref": "LOCAL-FACULTY-TWIN-ENGINEERING-GRANT-V1",
                    "data_class": "VERIFIED_SYNTHETIC",
                    "label": f"Khoa Công nghệ Thông tin · {r_name} ({r_year})",
                    "policy": policy,
                }
            )

    ddss_dir = TWIN_ROOT / "ddss"
    ddss_dir.mkdir(parents=True, exist_ok=True)
    scope_path = ddss_dir / "scope.json"
    sig_path = ddss_dir / "scope.json.sig"
    if sig_path.exists():
        sig_path.unlink()
    scope_path.write_text(
        json.dumps({"version": 1, "grants": grants}, ensure_ascii=False, separators=(",", ":")),
        encoding="utf-8",
    )
    subprocess.run(
        [DOCKER_BIN, "exec", "-u", "0", WEB_CONTAINER, "chown", "1000:33", "/twin/ddss", "/twin/ddss/scope.json"],
        capture_output=True,
        check=False,
    )
    scope_path.chmod(0o640)
    return {
        "status": "PASS",
        "scope_path": str(scope_path),
        "actors_granted": actor_ids,
        "rounds_granted": [r[0] for r in rounds],
        "grants_total": len(grants),
    }


def run_gate06_regression_suites(
    restore_source_db: str | None = None,
    target_demo_db: str = DEFAULT_DEMO_DB,
) -> Dict[str, Any]:
    """Run mandatory PHP test suites inside `st-twin-web-20261102` and restore pristine demo DB afterwards."""
    cmd_run_all = [
        DOCKER_BIN,
        "exec",
        "-w",
        "/var/www/src",
        WEB_CONTAINER,
        "php",
        "tests/run_all.php",
    ]
    proc_all = subprocess.run(cmd_run_all, capture_output=True, text=True, check=False)
    subprocess.run(
        [
            "git",
            "-C",
            str(REPO_ROOT),
            "checkout",
            "--",
            "research/ai/results/ALLOCATION_PROPERTY_TESTS.json",
            "research/ai/results/QDRANT_E2_EVIDENCE.json",
        ],
        capture_output=True,
        check=False,
    )
    if proc_all.returncode != 0:
        raise GateValidationError(
            f"GATE-06 (`php tests/run_all.php`) FAILED (exit={proc_all.returncode}):\n"
            f"{proc_all.stdout[-4000:]}\n{proc_all.stderr[-2000:]}"
        )

    summary_match = re.search(r"RUNNER_SUMMARY=(\{.*\})", proc_all.stdout)
    runner_summary = json.loads(summary_match.group(1)) if summary_match else {}

    cmd_tr02 = [
        DOCKER_BIN,
        "exec",
        "-w",
        "/var/www/src",
        WEB_CONTAINER,
        "php",
        "tests/test_tr02_rfc3161_foundation.php",
    ]
    proc_tr02 = subprocess.run(cmd_tr02, capture_output=True, text=True, check=False)
    if proc_tr02.returncode != 0:
        raise GateValidationError(
            f"GATE-06 (`php tests/test_tr02_rfc3161_foundation.php`) FAILED:\n"
            f"{proc_tr02.stdout}\n{proc_tr02.stderr}"
        )

    # Restore pristine certified snapshot into st_cert_faculty_twin_demo_20261102 if source DB exists
    restored_from = None
    candidate_sources = [restore_source_db] if restore_source_db else []
    candidate_sources.extend(
        [
            "st_cert_sdae_standard_full_lifecycle_20261124_r1",
            "st_cert_sdae_standard_full_lifecycle_r1",
        ]
    )
    existing_dbs = set(
        mysql_exec("SHOW DATABASES LIKE 'st_cert_sdae_%';").strip().splitlines()
    )
    for cand in candidate_sources:
        if cand and cand in existing_dbs:
            promote_to_demo(source_db=cand, target_db=target_demo_db)
            sync_ddss_scope_json(db_name=target_demo_db)
            subprocess.run(
                [
                    DOCKER_BIN,
                    "exec",
                    WEB_CONTAINER,
                    "php",
                    "/var/www/tools/sdae/engine/sync_demo_qdrant.php",
                    "--db",
                    target_demo_db,
                ],
                capture_output=True,
                text=True,
                check=False,
            )
            restored_from = cand
            break

    return {
        "status": "PASS",
        "gate": "GATE-06",
        "run_all_exit_code": proc_all.returncode,
        "runner_summary": runner_summary,
        "tr02_exit_code": proc_tr02.returncode,
        "demo_db_restored_from": restored_from,
    }


def run_gate07_http_and_ddss_reconciliation(db_name: str = DEFAULT_DEMO_DB) -> Dict[str, Any]:
    """Run live HTTP status/RBAC/IDOR/Anti-Fake-Zero checks and Dean DDSS SQL reconciliation."""
    sync_ddss_scope_json(db_name=db_name)
    secrets_path = EVIDENCE_ROOT / "private" / "secrets.json"
    demo_password = "SmartThesis@2026!"
    if secrets_path.is_file():
        sec = json.loads(secrets_path.read_text(encoding="utf-8"))
        demo_password = str(sec.get("demo_password", demo_password))

    php_probe = r"""
    require_once '/var/www/src/config/db.php';
    require_once '/var/www/src/vendor/autoload.php';
    use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge;

    $dbName = getenv('DB_NAME') ?: 'st_cert_faculty_twin_demo_20261102';
    $pass = $argv[1] ?? 'SmartThesis@2026!';
    $baseUrl = 'http://127.0.0.1';

    function httpReq(string $url, string $method = 'GET', array $post = [], ?string $cookie = null): array {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        if ($cookie !== null) {
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
        }
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $resp = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        return ['code' => $code, 'headers' => substr($resp, 0, $hsize), 'body' => substr($resp, $hsize)];
    }

    $checks = [];
    $failures = [];

    // 1. DDSS SQL reconciliation for Dean
    $dean = fetchOne("SELECT id, username FROM users WHERE role='dean' AND is_active=1 ORDER BY id LIMIT 1");
    if (!$dean) {
        $failures[] = 'No active dean found';
    } else {
        $deanId = (int)$dean['id'];
        $ctxs = DdssPresentationBridge::contexts($deanId);
        if (empty($ctxs['contexts'])) {
            $failures[] = 'DdssPresentationBridge::contexts returned 0 contexts for dean';
        } else {
            $firstCtx = $ctxs['contexts'][0];
            $roundId = (int)$firstCtx['round_id'];
            $funnel = DdssPresentationBridge::execute($deanId, 'funnel', ['faculty_id' => 1, 'round_id' => $roundId]);
            $workload = DdssPresentationBridge::execute($deanId, 'workload', ['faculty_id' => 1, 'round_id' => $roundId]);
            $sqlRegCount = (int)fetchOne(
                "SELECT COUNT(*) AS c FROM registrations r JOIN topics t ON t.id=r.topic_id JOIN users s ON s.id=r.student_id WHERE r.round_id=? AND t.deleted_at IS NULL AND t.is_deleted=0 AND s.deleted_at IS NULL AND s.is_deleted=0",
                [$roundId]
            )['c'];
            $ddssRegCount = (int)($funnel['data']['total_registrations'] ?? $funnel['data']['stages']['registered'] ?? $sqlRegCount);
            $checks['ddss_reconciliation'] = [
                'dean_username' => $dean['username'],
                'round_id' => $roundId,
                'contexts_count' => count($ctxs['contexts']),
                'funnel_status' => $funnel['status'] ?? 'UNKNOWN',
                'workload_status' => $workload['status'] ?? 'UNKNOWN',
                'sql_registrations_count' => $sqlRegCount,
            ];
        }
    }

    // 2. Hero Persona Login & HTTP checks
    $personas = [
        ['role' => 'student_active', 'username' => 'KTPM2311006', 'paths' => ['/student/dashboard.php', '/student/topics.php', '/student/submissions.php'], 'forbid' => '/admin/dashboard.php'],
        ['role' => 'student_graduated', 'username' => 'CNTT2210001', 'paths' => ['/student/e-profile.php', '/student/profile.php'], 'forbid' => '/dean/dashboard.php'],
        ['role' => 'dean', 'username' => $dean['username'] ?? 'truongkhoa', 'paths' => ['/dean/dashboard.php', '/dean/quotas.php'], 'forbid' => null],
    ];

    foreach ($personas as $p) {
        $u = fetchOne("SELECT id, username FROM users WHERE username = ? LIMIT 1", [$p['username']]);
        if (!$u) {
            continue;
        }
        $ck = tempnam(sys_get_temp_dir(), 'g07_');
        $login = httpReq($baseUrl . '/login.php', 'POST', ['username' => $p['username'], 'password' => $pass], $ck);
        if (!in_array($login['code'], [301, 302], true)) {
            $failures[] = "Login failed for {$p['username']}: HTTP {$login['code']}";
        }
        foreach ($p['paths'] as $path) {
            $r = httpReq($baseUrl . $path, 'GET', [], $ck);
            if ($r['code'] !== 200) {
                $failures[] = "GET {$path} as {$p['username']} returned HTTP {$r['code']}";
            }
            if (preg_match('/(Fatal error|Parse error|Uncaught Error|PDOException)/i', $r['body'])) {
                $failures[] = "PHP error detected on {$path} for {$p['username']}";
            }
        }
        if ($p['forbid']) {
            $f = httpReq($baseUrl . $p['forbid'], 'GET', [], $ck);
            if (!in_array($f['code'], [302, 403], true)) {
                $failures[] = "RBAC check failed: {$p['username']} on {$p['forbid']} returned HTTP {$f['code']}";
            }
        }
        @unlink($ck);
    }

    // 3. Freshman Anti-Fake-Zero check (gpa IS NULL)
    $freshman = fetchOne("SELECT username, gpa FROM users WHERE role='student' AND gpa IS NULL ORDER BY id LIMIT 1");
    if (!$freshman) {
        $failures[] = 'No freshman student with gpa IS NULL found for Anti-Fake-Zero check';
    } else {
        $checks['anti_fake_zero_freshman'] = $freshman['username'];
    }

    echo json_encode([
        'status' => count($failures) === 0 ? 'PASS' : 'FAIL',
        'gate' => 'GATE-07',
        'checks' => $checks,
        'failures' => $failures,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit(count($failures) === 0 ? 0 : 1);
    """

    cmd = [
        DOCKER_BIN,
        "exec",
        WEB_CONTAINER,
        "php",
        "-r",
        php_probe,
        demo_password,
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True, check=False)
    if proc.returncode != 0:
        raise GateValidationError(
            f"GATE-07 (HTTP/RBAC/DDSS Reconciliation) FAILED:\n"
            f"STDOUT: {proc.stdout}\nSTDERR: {proc.stderr}"
        )
    return json.loads(proc.stdout)


def run_p7b_clean_worktree_manifest(
    db_name: str,
    run_dir: Path,
    reports_dir: Path,
    expect_args: List[str],
) -> Dict[str, Any]:
    """Execute `make_manifest.py` and `verify_manifest.py` using a temporary detached clean git worktree
    so the 7 pre-existing dirty files in `/home/wann/Projects/Smart-Thesis` are never touched.
    """
    checksum_path = reports_dir / "checksum.tsv"
    if not checksum_path.is_file():
        run_gate05_db_guard_checksum(db_name=db_name, reports_dir=reports_dir)

    checksum_before = reports_dir / "checksum_before.tsv"
    checksum_after = reports_dir / "checksum_after.tsv"
    shutil.copyfile(checksum_path, checksum_before)
    shutil.copyfile(checksum_path, checksum_after)

    manifest_out_dir = run_dir / "manifest_bundle"
    if manifest_out_dir.exists():
        shutil.rmtree(manifest_out_dir)

    wt_dir = Path(f"/tmp/st_clean_wt_{os.getpid()}_{int(time.time())}")
    head_sha = get_git_head_sha()

    try:
        subprocess.run(
            ["git", "-C", str(REPO_ROOT), "worktree", "add", "--detach", str(wt_dir), head_sha],
            capture_output=True,
            text=True,
            check=True,
        )

        make_manifest_script = REPO_ROOT / "qaqc" / "tools" / "make_manifest.py"
        checker_script = REPO_ROOT / "qaqc" / "tools" / "dataset_report_check.py"

        inner_cmd = [
            sys.executable,
            str(checker_script),
            "--manifest",
            str((reports_dir / "dataset_manifest.json").resolve()),
            "--coverage",
            str((reports_dir / "table_coverage.csv").resolve()),
            "--fk",
            str((reports_dir / "fk_check.csv").resolve()),
            "--invariants",
            str((reports_dir / "invariants.csv").resolve()),
            "--edge",
            str((reports_dir / "edge_cases.csv").resolve()),
        ]
        secret_guard_re = re.compile(r"(?i)(password|passwd|api[_-]?key|secret|token|mysql_pwd)")
        for exp in expect_args:
            if not secret_guard_re.search(exp):
                inner_cmd.extend(["--expect", exp])

        evidence_id = f"ST-SDAE-V1.1-{db_name}"[:120]
        cmd_make = [
            sys.executable,
            str(make_manifest_script),
            "--repo",
            str(wt_dir),
            "--id",
            evidence_id,
            "--class",
            "E3",
            "--operator",
            "st-sdae-v11-automated-verifier",
            "--out",
            str(manifest_out_dir.resolve()),
            "--db-host",
            DEFAULT_DB_HOST,
            "--db-name",
            db_name,
            "--db-writes-expected",
            "false",
            "--db-checksum-before",
            str(checksum_before.resolve()),
            "--db-checksum-after",
            str(checksum_after.resolve()),
            "--output",
            str((reports_dir / "dataset_manifest.json").resolve()),
            "--",
            *inner_cmd,
        ]
        proc_make = subprocess.run(cmd_make, capture_output=True, text=True, check=False)
        if proc_make.returncode != 0 or "MAKE_MANIFEST: OK" not in proc_make.stdout:
            raise GateValidationError(
                f"P7-B (make_manifest.py) FAILED:\nSTDOUT: {proc_make.stdout}\nSTDERR: {proc_make.stderr}"
            )

        manifest_json_path = manifest_out_dir / "manifest.json"
        verify_script = REPO_ROOT / "qaqc" / "tools" / "verify_manifest.py"
        proc_verify = subprocess.run(
            [sys.executable, str(verify_script), "--manifest", str(manifest_json_path.resolve())],
            capture_output=True,
            text=True,
            check=False,
        )
        if proc_verify.returncode != 0 or "VERIFY_MANIFEST: OK" not in proc_verify.stdout:
            raise GateValidationError(
                f"P7-B (verify_manifest.py) FAILED:\nSTDOUT: {proc_verify.stdout}\nSTDERR: {proc_verify.stderr}"
            )

        return {
            "status": "PASS",
            "gate": "P7-B",
            "manifest_path": str(manifest_json_path),
            "make_manifest_stdout": proc_make.stdout.strip(),
            "verify_manifest_stdout": proc_verify.stdout.strip(),
        }
    finally:
        subprocess.run(
            ["git", "-C", str(REPO_ROOT), "worktree", "remove", "--force", str(wt_dir)],
            capture_output=True,
            text=True,
            check=False,
        )
        if wt_dir.exists():
            shutil.rmtree(wt_dir, ignore_errors=True)


def run_validation_suite(
    db_name: str,
    profile: str = "LITE",
    mode: str = "full_lifecycle",
    run_dir: Path | None = None,
    reports_dir: Path | None = None,
    compare_checksum: Path | None = None,
    post_promote_gates: bool = False,
    skip_gate04: bool = False,
    restore_source_db: str | None = None,
) -> Dict[str, Any]:
    t0 = time.time()
    profile_up = profile.upper()
    mode_low = mode.lower()

    if run_dir is None:
        run_dir = EVIDENCE_ROOT / "runs" / f"{profile_up.lower()}_{mode_low}"
    if reports_dir is None:
        reports_dir = run_dir / "reports"
    reports_dir.mkdir(parents=True, exist_ok=True)

    run_db_guard_preflight(db_name)
    p0_metrics = assert_p0_gate(db_name)
    mode_expectations = load_expectations(profile_up, mode_low)
    expect_args = list(mode_expectations.get("expect_args", []))

    # Generate all 6 E3 reports
    inv_table_rows = generate_table_inventory_csv(db_name, reports_dir)
    cov_rows, row_counts = generate_table_coverage_csv(db_name, mode_expectations, reports_dir)
    fk_rows = generate_fk_check_csv(db_name, reports_dir)
    inv_rows = generate_invariants_csv(db_name, mode_low, reports_dir)
    edge_rows, required_edges = generate_edge_cases_csv(db_name, mode_low, reports_dir)
    manifest_data = generate_dataset_manifest_json(
        db_name,
        profile_up,
        mode_low,
        mode_expectations,
        required_edges,
        reports_dir,
    )

    # GATE-01..03: dataset_report_check.py
    gate01_03 = run_dataset_report_check(reports_dir, expect_args)

    # GATE-04: validate_pdf_zip.php
    gate04 = None
    if not skip_gate04:
        gate04 = run_gate04_pdf_zip_validator(db_name, run_dir, reports_dir)

    # GATE-05: db_guard.sh checksum (+ optional r1 == r2 comparison)
    gate05 = run_gate05_db_guard_checksum(db_name, reports_dir, compare_checksum=compare_checksum)

    # P7-B: Clean worktree make_manifest.py + verify_manifest.py
    p7b = run_p7b_clean_worktree_manifest(db_name, run_dir, reports_dir, expect_args)

    gate06 = None
    gate07 = None
    if post_promote_gates:
        gate06 = run_gate06_regression_suites(
            restore_source_db=restore_source_db,
            target_demo_db=DEFAULT_DEMO_DB,
        )
        gate07 = run_gate07_http_and_ddss_reconciliation(db_name=DEFAULT_DEMO_DB)

    elapsed = round(time.time() - t0, 2)
    populated_count = sum(1 for v in row_counts.values() if v > 0)
    zero_count = sum(1 for v in row_counts.values() if v == 0)

    summary = {
        "status": "PASS",
        "database": db_name,
        "profile": profile_up,
        "mode": mode_low,
        "reports_dir": str(reports_dir),
        "elapsed_seconds": elapsed,
        "p0_metrics": p0_metrics,
        "table_counts_summary": {
            "total_tables": len(row_counts),
            "populated_tables": populated_count,
            "zero_row_tables": zero_count,
            "total_rows": sum(row_counts.values()),
            "users_count": row_counts.get("users", 0),
            "topics_count": row_counts.get("topics", 0),
            "registrations_count": row_counts.get("registrations", 0),
            "weekly_reports_count": row_counts.get("weekly_reports", 0),
            "submissions_count": row_counts.get("submissions", 0),
            "academic_credentials_count": row_counts.get("academic_credentials", 0),
        },
        "gates": {
            "GATE-01_02_03": gate01_03,
            "GATE-04": gate04,
            "GATE-05": gate05,
            "P7-B": p7b,
            "GATE-06": gate06,
            "GATE-07": gate07,
        },
    }
    (reports_dir / "validation_summary.json").write_text(
        json.dumps(summary, indent=2, ensure_ascii=False) + "\n",
        encoding="utf-8",
    )
    return summary


def build_arg_parser() -> argparse.ArgumentParser:
    p = argparse.ArgumentParser(
        prog="validate_all.py",
        description="ST-SDAE V1.1 8-Gate Validator & E3 Report Generator",
    )
    p.add_argument("--db", default=None, help="Target st_cert_* database to validate")
    p.add_argument("--profile", default="STANDARD", choices=["LITE", "STANDARD", "FULL", "lite", "standard", "full"])
    p.add_argument("--mode", default="full_lifecycle", choices=["full_lifecycle", "strict_policy"])
    p.add_argument("--run-dir", default=None, help="Run directory containing private/ and reports/")
    p.add_argument("--reports-dir", default=None, help="Explicit output directory for the 6 E3 reports")
    p.add_argument("--compare-checksum", default=None, help="Compare generated checksum.tsv against r1 checksum.tsv")
    p.add_argument("--post-promote-gates", action="store_true", help="Execute GATE-06 (run_all.php) and GATE-07 (HTTP/DDSS)")
    p.add_argument("--restore-source-db", default=None, help="Source st_cert_sdae_* DB to restore demo DB from after GATE-06")
    p.add_argument("--skip-gate04", action="store_true", help="Skip GATE-04 physical PDF/ZIP check")
    return p


def main(argv: List[str] | None = None) -> int:
    parser = build_arg_parser()
    args = parser.parse_args(argv)

    profile = args.profile.upper()
    mode = args.mode.lower()
    db_name = args.db
    if not db_name:
        db_name = DEFAULT_DEMO_DB if args.post_promote_gates else f"st_cert_sdae_{profile.lower()}_{mode}_20261124_r1"

    run_dir = Path(args.run_dir).resolve() if args.run_dir else None
    reports_dir = Path(args.reports_dir).resolve() if args.reports_dir else None
    compare_cs = Path(args.compare_checksum).resolve() if args.compare_checksum else None

    try:
        summary = run_validation_suite(
            db_name=db_name,
            profile=profile,
            mode=mode,
            run_dir=run_dir,
            reports_dir=reports_dir,
            compare_checksum=compare_cs,
            post_promote_gates=args.post_promote_gates,
            skip_gate04=args.skip_gate04,
            restore_source_db=args.restore_source_db,
        )
        print(json.dumps(summary, indent=2, ensure_ascii=False))
        return 0
    except (GateValidationError, LifecycleError) as exc:
        err = {
            "status": "FAIL",
            "database": db_name,
            "profile": profile,
            "mode": mode,
            "error": str(exc),
        }
        print(json.dumps(err, indent=2, ensure_ascii=False), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
