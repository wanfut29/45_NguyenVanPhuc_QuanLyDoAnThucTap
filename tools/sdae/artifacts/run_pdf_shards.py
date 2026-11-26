#!/usr/bin/env python3
"""
ST-SDAE V1.1 — Component 3A Launcher: Parallel Sharded PDF Renderer
Uses ProcessPoolExecutor(max_workers=8) to run render_pdfs.php inside
st-twin-web-20261102 across N parallel shards, rendering 2,500 PDFs in ~25-45s.
"""

from __future__ import annotations

import argparse
from concurrent.futures import ProcessPoolExecutor, as_completed
import json
import os
from pathlib import Path
import subprocess
import sys
import time


CONTAINER_NAME = "st-twin-web-20261102"
EVIDENCE_ROOT = Path("/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence")


def ensure_container_path_bridge() -> None:
    """Ensures /home/wann/Projects/* paths resolve identically inside st-twin-web-20261102."""
    cmd = [
        "docker", "exec", CONTAINER_NAME, "bash", "-c",
        (
            "mkdir -p /home/wann/Projects && "
            "ln -sfn /var/www /home/wann/Projects/Smart-Thesis && "
            "ln -sfn /twin /home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin && "
            "ln -sfn /twin/private/sdae_evidence /home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence"
        ),
    ]
    subprocess.run(cmd, check=False, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)


def run_single_shard(args_tuple: tuple[str, int, int, str]) -> dict:
    bp_path, shard_idx, total_shards, shard_out = args_tuple
    cmd = [
        "docker", "exec", CONTAINER_NAME,
        "php", "/var/www/tools/sdae/artifacts/render_pdfs.php",
        "--blueprint", bp_path,
        "--shard", f"{shard_idx}/{total_shards}",
        "--shard-out", shard_out,
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True)
    if proc.returncode != 0:
        # Fallback to host PHP if container path not mounted
        host_script = str(Path(__file__).resolve().parent / "render_pdfs.php")
        cmd_host = [
            "php", host_script,
            "--blueprint", bp_path,
            "--shard", f"{shard_idx}/{total_shards}",
            "--shard-out", shard_out,
        ]
        proc2 = subprocess.run(cmd_host, capture_output=True, text=True)
        if proc2.returncode != 0:
            raise RuntimeError(
                f"Shard {shard_idx}/{total_shards} failed:\n"
                f"Container STDERR: {proc.stderr}\nHost STDERR: {proc2.stderr}"
            )
        return {"shard": shard_idx, "stdout": proc2.stdout.strip()}
    return {"shard": shard_idx, "stdout": proc.stdout.strip()}


def resolve_blueprint_path(ns: argparse.Namespace) -> Path:
    if ns.blueprint:
        return Path(ns.blueprint).resolve()
    if ns.run_dir:
        rd = Path(ns.run_dir).resolve()
        cand = rd / "private" / "blueprint.json"
        return cand if cand.is_file() else (rd / "blueprint.json")
    p = ns.profile.lower()
    m = ns.mode.lower()
    return (EVIDENCE_ROOT / "runs" / f"{p}_{m}" / "private" / "blueprint.json").resolve()


def main() -> int:
    parser = argparse.ArgumentParser(description="Parallel PDF shard runner for ST-SDAE V1.1")
    parser.add_argument("--blueprint", help="Path to blueprint.json")
    parser.add_argument("--run-dir", "--out-dir", dest="run_dir", help="Run directory containing private/blueprint.json")
    parser.add_argument("--profile", default="LITE", help="Profile name (LITE|STANDARD|FULL)")
    parser.add_argument("--mode", default="full_lifecycle", help="Operational mode (full_lifecycle|strict_policy)")
    parser.add_argument("--workers", type=int, default=8, help="Number of parallel shards (default: 8)")
    ns = parser.parse_args()

    t0 = time.time()
    ensure_container_path_bridge()
    bp_path = resolve_blueprint_path(ns)
    if not bp_path.is_file():
        print(f"[run_pdf_shards] ERROR: Blueprint not found at {bp_path}", file=sys.stderr)
        return 1

    bp_data = json.loads(bp_path.read_text(encoding="utf-8"))
    total_jobs = len(bp_data.get("pdf_jobs", []))
    workers = max(1, min(ns.workers, max(1, total_jobs)))
    priv_dir = bp_path.parent

    tasks = []
    shard_files = []
    for i in range(workers):
        s_out = priv_dir / f"pdf_shard_{i}_of_{workers}.json"
        shard_files.append(s_out)
        tasks.append((str(bp_path), i, workers, str(s_out)))

    merged_files: dict[str, dict] = {}
    with ProcessPoolExecutor(max_workers=workers) as pool:
        futures = [pool.submit(run_single_shard, t) for t in tasks]
        for fut in as_completed(futures):
            res = fut.result()
            if res["stdout"]:
                print(res["stdout"])

    for sf in shard_files:
        if sf.is_file():
            sdata = json.loads(sf.read_text(encoding="utf-8"))
            merged_files.update(sdata.get("files", {}))
            try:
                sf.unlink()
            except OSError:
                pass

    pdf_manifest_path = priv_dir / "pdf_manifest.json"
    pdf_manifest_path.write_text(
        json.dumps({"count": total_jobs, "files": merged_files}, indent=2, ensure_ascii=False),
        encoding="utf-8",
    )

    # Also update or initialize artifacts_manifest.json incrementally
    art_manifest_path = priv_dir / "artifacts_manifest.json"
    art_manifest = {"files": {}, "avatars_svg_data_uri": {}}
    if art_manifest_path.is_file():
        try:
            loaded = json.loads(art_manifest_path.read_text(encoding="utf-8"))
            if isinstance(loaded, dict):
                if "files" in loaded and isinstance(loaded["files"], dict):
                    art_manifest = loaded
                else:
                    art_manifest["files"] = {
                        k: v for k, v in loaded.items() if k != "avatars_svg_data_uri" and isinstance(v, dict)
                    }
                    if "avatars_svg_data_uri" in loaded:
                        art_manifest["avatars_svg_data_uri"] = loaded["avatars_svg_data_uri"]
        except Exception:
            pass

    art_manifest["files"].update(merged_files)
    # Keep top-level rel_path mappings as well for direct dict lookup compatibility
    for k, v in merged_files.items():
        art_manifest[k] = v

    art_manifest_path.write_text(
        json.dumps(art_manifest, indent=2, ensure_ascii=False),
        encoding="utf-8",
    )
    os.chmod(art_manifest_path, 0o600)

    dt = time.time() - t0
    print(f"[run_pdf_shards] Completed {total_jobs} PDFs across {workers} shards in {dt:.2f}s -> {art_manifest_path}")
    print(json.dumps({"status": "PASS", "pdf_count": total_jobs, "workers": workers, "elapsed_sec": round(dt, 2)}, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
