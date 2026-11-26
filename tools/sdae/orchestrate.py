#!/usr/bin/env python3
"""ST-SDAE V1.1 — Master End-to-End Orchestrator (`tools/sdae/orchestrate.py`).

Coordinates the full ST-SDAE V1.1 pipeline:
  1. Phase P1: CTUT Vietnamese Academic Corpus & Blueprint Generation (`vn_academic_corpus.py`)
  2. Phase P4-Pre: Physical Artifact Generation (`run_pdf_shards.py`, `build_code_archives.py`, `render_avatars.php`)
  3. Phase P0/P2/P3/P5 (Run 1): Scratch DB init (`db_lifecycle.py init-db`), Tier A Seeder (`tier_a_seeder.php`),
     Tier B Domain Workflow Executor (`tier_b_workflows.php`), and 8-Gate Validator (`validate_all.py`)
  4. Phase P7-A (Optional `--verify-dual-run`): Independent Run 2 (`_r2`) + byte-identical checksum certification
     (`diff -u r1/reports/checksum.tsv r2/reports/checksum.tsv == 0`)
  5. Phase P6 (Optional `--promote-to-demo` & `--sync-qdrant`): Atomic promotion to
     `st_cert_faculty_twin_demo_20261102`, `/twin/ddss/scope.json` synchronization, and Qdrant 384-d vector sync
  6. Phase P6-Post (Optional `--post-promote-gates`): `GATE-06` (`src/tests/run_all.php`) & `GATE-07` (HTTP/DDSS)
"""

from __future__ import annotations

import argparse
import json
import shutil
import subprocess
import sys
import time
from pathlib import Path
from typing import Any, Dict, List

REPO_ROOT = Path(__file__).resolve().parents[2]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from tools.sdae.db_lifecycle import (
    DEFAULT_DEMO_DB,
    DOCKER_BIN,
    LifecycleError,
    init_db,
    promote_to_demo,
)
from tools.sdae.validators.validate_all import (
    EVIDENCE_ROOT,
    WEB_CONTAINER,
    GateValidationError,
    ensure_container_path_bridge,
    run_gate06_regression_suites,
    run_gate07_http_and_ddss_reconciliation,
    run_validation_suite,
    sync_ddss_scope_json,
)


class OrchestrationError(RuntimeError):
    """Fail-closed error raised if any phase in the ST-SDAE V1.1 pipeline fails."""


def run_cmd(cmd: List[str], phase_name: str, cwd: Path = REPO_ROOT) -> str:
    proc = subprocess.run(cmd, cwd=str(cwd), capture_output=True, text=True, check=False)
    if proc.returncode != 0:
        raise OrchestrationError(
            f"[{phase_name}] Command failed (exit={proc.returncode}): {' '.join(cmd)}\n"
            f"STDOUT:\n{proc.stdout[-3000:]}\nSTDERR:\n{proc.stderr[-3000:]}"
        )
    return proc.stdout.strip()


def try_parse_json(raw: str) -> Any:
    text = raw.strip()
    if not text:
        return {}
    try:
        return json.loads(text)
    except Exception:
        lines = [ln.strip() for ln in text.splitlines() if ln.strip()]
        for ln in reversed(lines):
            if ln.startswith("{") and ln.endswith("}"):
                try:
                    return json.loads(ln)
                except Exception:
                    pass
        return {"raw_output": text[-1000:]}


def execute_single_db_seed_and_validate(
    db_name: str,
    profile: str,
    mode: str,
    run_dir: Path,
    reports_dir: Path,
    bp_path: Path,
    mf_path: Path,
    secrets_path: Path,
    compare_checksum: Path | None = None,
    skip_gate04: bool = False,
) -> Dict[str, Any]:
    phase_t0 = time.time()

    # 1. P0: init-db
    t_init = time.time()
    init_res = init_db(db_name)
    dt_init = round(time.time() - t_init, 2)

    # 2. P2: tier_a_seeder.php
    t_ta = time.time()
    ta_out = run_cmd(
        [
            DOCKER_BIN,
            "exec",
            WEB_CONTAINER,
            "php",
            "/var/www/tools/sdae/engine/tier_a_seeder.php",
            "--db",
            db_name,
            "--blueprint",
            str(bp_path),
            "--artifacts-manifest",
            str(mf_path),
            "--secrets",
            str(secrets_path),
            "--run-dir",
            str(run_dir),
            "--profile",
            profile,
            "--mode",
            mode,
        ],
        phase_name=f"P2:tier_a_seeder({db_name})",
    )
    dt_ta = round(time.time() - t_ta, 2)

    # 3. P3/P5: tier_b_workflows.php
    t_tb = time.time()
    tb_out = run_cmd(
        [
            DOCKER_BIN,
            "exec",
            WEB_CONTAINER,
            "php",
            "/var/www/tools/sdae/engine/tier_b_workflows.php",
            "--db",
            db_name,
            "--blueprint",
            str(bp_path),
            "--artifacts-manifest",
            str(mf_path),
            "--secrets",
            str(secrets_path),
            "--run-dir",
            str(run_dir),
            "--profile",
            profile,
            "--mode",
            mode,
        ],
        phase_name=f"P3:tier_b_workflows({db_name})",
    )
    dt_tb = round(time.time() - t_tb, 2)

    # 4. P7-A / GATE-01..05: validate_all.py
    t_val = time.time()
    val_summary = run_validation_suite(
        db_name=db_name,
        profile=profile,
        mode=mode,
        run_dir=run_dir,
        reports_dir=reports_dir,
        compare_checksum=compare_checksum,
        post_promote_gates=False,
        skip_gate04=skip_gate04,
    )
    dt_val = round(time.time() - t_val, 2)

    return {
        "database": db_name,
        "elapsed_seconds": round(time.time() - phase_t0, 2),
        "timings": {
            "init_db_sec": dt_init,
            "tier_a_seeder_sec": dt_ta,
            "tier_b_workflows_sec": dt_tb,
            "validation_gates_sec": dt_val,
        },
        "init_db": init_res,
        "tier_a_seeder": try_parse_json(ta_out),
        "tier_b_workflows": try_parse_json(tb_out),
        "validation": val_summary,
    }


def orchestrate(
    profile: str = "LITE",
    mode: str = "full_lifecycle",
    verify_dual_run: bool = False,
    promote_demo: bool = False,
    sync_qdrant: bool = False,
    post_promote_gates: bool = False,
    workers: int = 8,
    out_dir: Path | None = None,
) -> Dict[str, Any]:
    total_t0 = time.time()
    profile_up = profile.upper()
    mode_low = mode.lower()

    run_dir = (
        Path(out_dir).resolve()
        if out_dir
        else (EVIDENCE_ROOT / "runs" / f"{profile_up.lower()}_{mode_low}")
    )
    run_dir.mkdir(parents=True, exist_ok=True)
    ensure_container_path_bridge()

    timings: Dict[str, float] = {}

    # 1. Phase P1 — Corpus & Blueprint
    t_p1 = time.time()
    corpus_script = REPO_ROOT / "tools" / "sdae" / "corpus" / "vn_academic_corpus.py"
    p1_out = run_cmd(
        [
            sys.executable,
            str(corpus_script),
            "--profile",
            profile_up,
            "--mode",
            mode_low,
            "--out-dir",
            str(run_dir),
        ],
        phase_name="P1:vn_academic_corpus",
    )
    timings["P1_corpus_blueprint_sec"] = round(time.time() - t_p1, 2)

    bp_path = run_dir / "private" / "blueprint.json"
    mf_path = run_dir / "private" / "artifacts_manifest.json"
    secrets_path = EVIDENCE_ROOT / "private" / "secrets.json"

    run_cheatsheet = run_dir / "SHOWCASE_CREDENTIALS_CHEATSHEET.md"
    top_cheatsheet = EVIDENCE_ROOT / "SHOWCASE_CREDENTIALS_CHEATSHEET.md"
    if run_cheatsheet.is_file():
        shutil.copyfile(run_cheatsheet, top_cheatsheet)

    # 2. Phase P4-Pre — Physical Artifacts (PDFs, ZIPs, Avatars)
    t_pdf = time.time()
    pdf_shards_script = REPO_ROOT / "tools" / "sdae" / "artifacts" / "run_pdf_shards.py"
    pdf_out = run_cmd(
        [
            sys.executable,
            str(pdf_shards_script),
            "--blueprint",
            str(bp_path),
            "--run-dir",
            str(run_dir),
            "--profile",
            profile_up,
            "--mode",
            mode_low,
            "--workers",
            str(workers),
        ],
        phase_name="P4-Pre:run_pdf_shards",
    )
    timings["P4_render_pdfs_sec"] = round(time.time() - t_pdf, 2)

    t_zip = time.time()
    zip_script = REPO_ROOT / "tools" / "sdae" / "artifacts" / "build_code_archives.py"
    zip_out = run_cmd(
        [
            sys.executable,
            str(zip_script),
            "--blueprint",
            str(bp_path),
            "--run-dir",
            str(run_dir),
            "--profile",
            profile_up,
            "--mode",
            mode_low,
        ],
        phase_name="P4-Pre:build_code_archives",
    )
    timings["P4_build_zips_sec"] = round(time.time() - t_zip, 2)

    t_av = time.time()
    av_out = run_cmd(
        [
            DOCKER_BIN,
            "exec",
            WEB_CONTAINER,
            "php",
            "/var/www/tools/sdae/artifacts/render_avatars.php",
            "--blueprint",
            str(bp_path),
            "--run-dir",
            str(run_dir),
            "--profile",
            profile_up,
            "--mode",
            mode_low,
        ],
        phase_name="P4-Pre:render_avatars",
    )
    timings["P4_render_avatars_sec"] = round(time.time() - t_av, 2)

    # 3. Phase P0/P2/P3/P5/P7-A — Run 1 (r1)
    db_r1 = f"st_cert_sdae_{profile_up.lower()}_{mode_low}_20261124_r1"
    r1_reports_dir = (run_dir / "r1" / "reports") if verify_dual_run else (run_dir / "reports")
    r1_reports_dir.mkdir(parents=True, exist_ok=True)

    r1_result = execute_single_db_seed_and_validate(
        db_name=db_r1,
        profile=profile_up,
        mode=mode_low,
        run_dir=run_dir,
        reports_dir=r1_reports_dir,
        bp_path=bp_path,
        mf_path=mf_path,
        secrets_path=secrets_path,
        compare_checksum=None,
        skip_gate04=False,
    )
    timings["Run1_seed_and_validate_sec"] = r1_result["elapsed_seconds"]

    # Mirror r1 reports into top-level <run_dir>/reports/ when verify_dual_run is active
    top_reports_dir = run_dir / "reports"
    if verify_dual_run:
        top_reports_dir.mkdir(parents=True, exist_ok=True)
        for item in r1_reports_dir.iterdir():
            if item.is_file():
                dst = top_reports_dir / item.name
                if dst.exists():
                    dst.unlink()
                shutil.copyfile(item, dst)

    # 4. Optional Dual-Run Determinism Certification (r2)
    r2_result = None
    if verify_dual_run:
        db_r2 = f"st_cert_sdae_{profile_up.lower()}_{mode_low}_20261124_r2"
        r2_reports_dir = run_dir / "r2" / "reports"
        r2_reports_dir.mkdir(parents=True, exist_ok=True)
        r2_result = execute_single_db_seed_and_validate(
            db_name=db_r2,
            profile=profile_up,
            mode=mode_low,
            run_dir=run_dir,
            reports_dir=r2_reports_dir,
            bp_path=bp_path,
            mf_path=mf_path,
            secrets_path=secrets_path,
            compare_checksum=r1_reports_dir / "checksum.tsv",
            skip_gate04=True,  # Physical files on disk already validated in r1
        )
        timings["Run2_seed_and_validate_sec"] = r2_result["elapsed_seconds"]

    # 5. Optional Promotion to Demo DB & DDSS Scope Sync
    promotion_result = None
    ddss_sync_result = None
    if promote_demo:
        t_promo = time.time()
        promotion_result = promote_to_demo(source_db=db_r1, target_db=DEFAULT_DEMO_DB)
        ddss_sync_result = sync_ddss_scope_json(db_name=DEFAULT_DEMO_DB)
        timings["P6_promote_to_demo_sec"] = round(time.time() - t_promo, 2)

    # 6. Optional Qdrant Vector Sync
    qdrant_result = None
    if sync_qdrant:
        t_qd = time.time()
        target_qd_db = DEFAULT_DEMO_DB if promote_demo else db_r1
        qd_out = run_cmd(
            [
                DOCKER_BIN,
                "exec",
                WEB_CONTAINER,
                "php",
                "/var/www/tools/sdae/engine/sync_demo_qdrant.php",
                "--db",
                target_qd_db,
            ],
            phase_name="P6:sync_demo_qdrant",
        )
        qdrant_result = try_parse_json(qd_out)
        timings["P6_sync_qdrant_sec"] = round(time.time() - t_qd, 2)

    # 7. Optional Post-Promote Gates (GATE-06 & GATE-07)
    gate06_result = None
    gate07_result = None
    if post_promote_gates:
        t_post = time.time()
        gate06_result = run_gate06_regression_suites(
            restore_source_db=db_r1,
            target_demo_db=DEFAULT_DEMO_DB,
        )
        gate07_result = run_gate07_http_and_ddss_reconciliation(db_name=DEFAULT_DEMO_DB)
        timings["P6_post_promote_gates_sec"] = round(time.time() - t_post, 2)

    total_elapsed = round(time.time() - total_t0, 2)
    timings["total_elapsed_sec"] = total_elapsed

    orchestration_report = {
        "status": "PASS",
        "profile": profile_up,
        "mode": mode_low,
        "verify_dual_run": verify_dual_run,
        "promoted_to_demo": promote_demo,
        "synced_qdrant": sync_qdrant,
        "run_dir": str(run_dir),
        "cheatsheet_path": str(top_cheatsheet),
        "timings": timings,
        "corpus": try_parse_json(p1_out),
        "artifacts": {
            "pdfs": try_parse_json(pdf_out),
            "zips": try_parse_json(zip_out),
            "avatars": try_parse_json(av_out),
        },
        "run1": r1_result,
        "run2": r2_result,
        "promotion": promotion_result,
        "ddss_scope_sync": ddss_sync_result,
        "qdrant_sync": qdrant_result,
        "gate06_regression": gate06_result,
        "gate07_http_ddss": gate07_result,
    }

    (run_dir / "orchestration_report.json").write_text(
        json.dumps(orchestration_report, indent=2, ensure_ascii=False) + "\n",
        encoding="utf-8",
    )
    return orchestration_report


def build_arg_parser() -> argparse.ArgumentParser:
    p = argparse.ArgumentParser(
        prog="orchestrate.py",
        description="ST-SDAE V1.1 End-to-End Synthetic Data & Artifact Ecosystem Orchestrator",
    )
    p.add_argument(
        "--profile",
        default="LITE",
        choices=["LITE", "STANDARD", "FULL", "lite", "standard", "full"],
        help="Scale profile (LITE | STANDARD | FULL)",
    )
    p.add_argument(
        "--mode",
        default="full_lifecycle",
        choices=["full_lifecycle", "strict_policy"],
        help="Operational mode (full_lifecycle | strict_policy)",
    )
    p.add_argument(
        "--verify-dual-run",
        action="store_true",
        help="Run r1 and r2 independently and assert byte-for-byte checksum identity (P7-A)",
    )
    p.add_argument(
        "--promote-to-demo",
        action="store_true",
        help=f"Atomically promote certified r1 database to {DEFAULT_DEMO_DB}",
    )
    p.add_argument(
        "--sync-qdrant",
        action="store_true",
        help="Synchronize 384-d topic vectors to Qdrant after database certification",
    )
    p.add_argument(
        "--post-promote-gates",
        action="store_true",
        help="Execute GATE-06 (run_all.php) and GATE-07 (HTTP/DDSS reconciliation) after promotion",
    )
    p.add_argument(
        "--workers",
        type=int,
        default=8,
        help="Parallel worker shards for Dompdf rendering (default: 8)",
    )
    p.add_argument(
        "--out-dir",
        default=None,
        help="Optional override for output run directory",
    )
    return p


def main(argv: List[str] | None = None) -> int:
    parser = build_arg_parser()
    args = parser.parse_args(argv)
    out_dir = Path(args.out_dir).resolve() if args.out_dir else None

    try:
        report = orchestrate(
            profile=args.profile,
            mode=args.mode,
            verify_dual_run=args.verify_dual_run,
            promote_demo=args.promote_to_demo,
            sync_qdrant=args.sync_qdrant,
            post_promote_gates=args.post_promote_gates,
            workers=args.workers,
            out_dir=out_dir,
        )
        print(json.dumps(report, indent=2, ensure_ascii=False))
        return 0
    except (OrchestrationError, GateValidationError, LifecycleError) as exc:
        err = {
            "status": "FAIL",
            "profile": args.profile.upper(),
            "mode": args.mode.lower(),
            "error": str(exc),
        }
        print(json.dumps(err, indent=2, ensure_ascii=False), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
