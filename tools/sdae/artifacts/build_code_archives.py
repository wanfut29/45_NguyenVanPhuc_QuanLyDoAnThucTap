#!/usr/bin/env python3
"""
ST-SDAE V1.1 — Component 3B: Deterministic Source Code .zip & Semester .tar.gz Builder
Builds blueprint.json["zip_jobs"] into /twin-storage/<rel_path> with:
- Real syntax validation (php -l, python3 -m py_compile, node --check, json.loads)
- Strictly compiler-verified extensions (.php, .py, .js, .sql, .json, .html, .css, .md) — ZERO .java/.cs
- Embedded valid %PDF-1.4 report (bao_cao_do_an.pdf) for ZipSubmissionValidator::validate()
- Controlled Winnowing cohorts (W1 unique, W2 ~40-50% shared, W3 ~80-95% shared with distinct ZIP SHA-256)
- Canonical ZipInfo.date_time = (2026, 10, 6, 0, 0, 0) and UNIX regular-file attributes (0o100644 << 16)
"""

from __future__ import annotations

import argparse
import gzip
import hashlib
import io
import json
import os
from pathlib import Path
import subprocess
import sys
import tarfile
import tempfile
import time
import unicodedata
import zipfile


EVIDENCE_ROOT = Path("/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence")
ZIP_DATE_TIME = (2026, 10, 6, 0, 0, 0)
FIXED_EPOCH = 1791244800


def nfc(text: str) -> str:
    return unicodedata.normalize("NFC", str(text).strip())


def detect_storage_root(override: str | None = None) -> Path:
    if override:
        return Path(override).resolve()
    host_path = Path("/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin/private/storage")
    if host_path.is_dir():
        return host_path
    return Path("/twin-storage")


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


def clean_rel_path(rel_path: str) -> str:
    p = rel_path.strip()
    if p.startswith("local://"):
        p = p[8:]
    return p.lstrip("/")


def build_minimal_deterministic_pdf(job_id: str, title: str, student_code: str, student_name: str) -> bytes:
    """
    Constructs a 100% spec-compliant, deterministic %PDF-1.4 document with valid xref offsets
    and CreationDate (D:20261006000000Z) so ZipSubmissionValidator::validate() always passes.
    """
    ascii_title = unicodedata.normalize("NFKD", title).encode("ascii", "ignore").decode("ascii")[:70]
    ascii_stu = unicodedata.normalize("NFKD", student_name).encode("ascii", "ignore").decode("ascii")[:40]
    text_line1 = f"CTUT FIT CAPSTONE SUMMARY REPORT - JOB {job_id} - {student_code}"
    text_line2 = f"Student: {ascii_stu} | Project: {ascii_title}"
    stream_body = (
        "BT\n"
        "/F1 11 Tf\n"
        "50 760 Td\n"
        f"({text_line1}) Tj\n"
        "0 -20 Td\n"
        f"({text_line2}) Tj\n"
        "ET\n"
    ).encode("ascii")

    objs: list[bytes] = [
        b"1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        b"2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        b"3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
        f"4 0 obj\n<< /Length {len(stream_body)} >>\nstream\n".encode("ascii") + stream_body + b"endstream\nendobj\n",
        b"5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        b"6 0 obj\n<< /Producer (ST-SDAE-V1.1) /CreationDate (D:20261006000000Z) /ModDate (D:20261006000000Z) >>\nendobj\n",
    ]

    buf = bytearray(b"%PDF-1.4\n%\xe2\xe3\xcf\xd3\n")
    offsets: list[int] = []
    for obj in objs:
        offsets.append(len(buf))
        buf.extend(obj)

    xref_pos = len(buf)
    buf.extend(f"xref\n0 {len(objs) + 1}\n".encode("ascii"))
    buf.extend(b"0000000000 65535 f \n")
    for off in offsets:
        buf.extend(f"{off:010d} 00000 n \n".encode("ascii"))

    id_hex = hashlib.sha256(bytes(buf)).hexdigest()[:32]
    trailer = (
        f"trailer\n<< /Size {len(objs) + 1} /Root 1 0 R /Info 6 0 R /ID [<{id_hex}><{id_hex}>] >>\n"
        f"startxref\n{xref_pos}\n%%EOF\n"
    ).encode("ascii")
    buf.extend(trailer)
    return bytes(buf)


def unique_token_stream(seed_tag: str, count: int = 36) -> list[str]:
    """Generates deterministic unique identifier tokens so W1 submissions have 0 k-gram collisions."""
    digest = hashlib.sha256(seed_tag.encode("utf-8")).hexdigest()
    tokens = []
    for i in range(count):
        sub = hashlib.sha256(f"{seed_tag}:{digest}:{i}".encode("utf-8")).hexdigest()[:10]
        tokens.append(f"tok_{sub}_{i}")
    return tokens


def generate_project_files(job: dict, idx: int) -> dict[str, bytes]:
    job_id = str(job.get("job_id", job.get("id", f"ZIP-{idx:04d}")))
    reg_id = int(job.get("registration_id", idx + 1))
    slug = nfc(job.get("project_slug", f"ctut_project_{reg_id:04d}"))
    title = nfc(job.get("title", f"Hệ thống quản lý học thuật số đề tài {reg_id}"))
    student_name = nfc(job.get("student_name", "Nguyễn Hoàng Khang"))
    student_code = nfc(job.get("student_code", "KTPM2311006"))
    cluster_id = nfc(job.get("cluster_id", "CLU-SE-MICRO"))
    cohort = str(job.get("winnowing_cohort") or "W1").upper()

    toks = unique_token_stream(f"W1|{job_id}|{reg_id}|{slug}|{student_code}", 48)
    u_prefix = f"Reg{reg_id:04d}_{toks[0]}"

    # 1. README.md (Always unique per submission so whole-ZIP SHA-256 is distinct even for W3 pairs!)
    readme_md = nfc(f"""# {title}

- **Mã hồ sơ đăng ký (`registration_id`)**: `{reg_id}`
- **Mã gói hiện vật (`job_id`)**: `{job_id}`
- **Sinh viên thực hiện**: {student_name} (`{student_code}`)
- **Cụm chuyên ngành**: `{cluster_id}`
- **Định danh dự án**: `{slug}` (`{u_prefix}`)
- **Nhóm kiểm định Winnowing**: `{cohort}`

## Kiến trúc & Hướng dẫn Triển khai
Kho mã nguồn đồ án/khóa luận tốt nghiệp tại Khoa Công nghệ Thông tin — Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT).
Toàn bộ văn bản được chuẩn hóa theo Unicode Normalization Form C (NFC) và đóng gói tất định tại mốc `2026-10-06T00:00:00Z`.
""") + "\n"

    # 2. composer.json / config.json
    config_json = json.dumps(
        {
            "name": f"ctut-fit/{slug.lower().replace('_', '-')}",
            "description": title,
            "version": "1.1.0",
            "registration_id": reg_id,
            "student_code": student_code,
            "cluster_id": cluster_id,
            "winnowing_cohort": cohort,
            "deterministic_as_of": "2026-10-06T00:00:00Z",
        },
        indent=2,
        ensure_ascii=False,
    ) + "\n"

    # 3. database/schema.sql (Unique table/column names per submission for W1)
    tbl_prefix = f"t_{reg_id:04d}_{toks[1][:6]}"
    schema_sql = f"""CREATE TABLE {tbl_prefix}_entities (
    {tbl_prefix}_id INT AUTO_INCREMENT PRIMARY KEY,
    {tbl_prefix}_code VARCHAR(64) NOT NULL UNIQUE,
    {tbl_prefix}_title VARCHAR(255) NOT NULL,
    {tbl_prefix}_state VARCHAR(32) NOT NULL DEFAULT '{toks[2]}',
    {tbl_prefix}_hash CHAR(64) NOT NULL,
    {tbl_prefix}_created_at DATETIME NOT NULL DEFAULT '2026-10-06 00:00:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE {tbl_prefix}_audits (
    {tbl_prefix}_audit_id INT AUTO_INCREMENT PRIMARY KEY,
    {tbl_prefix}_entity_id INT NOT NULL,
    {tbl_prefix}_actor VARCHAR(64) NOT NULL DEFAULT '{toks[3]}',
    {tbl_prefix}_digest VARCHAR(128) NOT NULL,
    CONSTRAINT fk_{tbl_prefix}_entity FOREIGN KEY ({tbl_prefix}_entity_id) REFERENCES {tbl_prefix}_entities({tbl_prefix}_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""

    # 4. Unique PHP Domain Entity (Interleaved with submission-specific tokens so 20-char k-grams never collide in W1)
    php_unique = f"""<?php
declare(strict_types=1);

namespace Ctut\\Capstone\\{u_prefix}\\Domain;

final class Entity_{u_prefix}
{{
    private string $p_{toks[4]} = '{toks[5]}';
    private string $p_{toks[6]} = '{toks[7]}';
    private int $n_{toks[8]} = {reg_id};

    public function __construct(string $a_{toks[9]}, string $b_{toks[10]})
    {{
        $this->p_{toks[4]} = $a_{toks[9]} . '_{toks[11]}';
        $this->p_{toks[6]} = $b_{toks[10]} . '_{toks[12]}';
    }}

    public function compute_{toks[13]}(string $in_{toks[14]}): string
    {{
        $step_{toks[15]} = hash('sha256', $this->p_{toks[4]} . '|' . $in_{toks[14]} . '|{toks[16]}');
        $step_{toks[17]} = substr($step_{toks[15]}, 0, 24) . '_{toks[18]}_' . (string)$this->n_{toks[8]};
        return $step_{toks[17]} . ':' . $this->p_{toks[6]};
    }}

    public function export_{toks[19]}(): array
    {{
        return [
            'k_{toks[20]}' => $this->p_{toks[4]},
            'k_{toks[21]}' => $this->p_{toks[6]},
            'k_{toks[22]}' => $this->compute_{toks[13]}('{toks[23]}'),
        ];
    }}
}}
"""

    # 5. Unique Python Application Service
    py_unique = f"""from __future__ import annotations
import hashlib


class Service_{u_prefix}:
    def __init__(self, seed_{toks[24]}: str = "{toks[25]}") -> None:
        self.attr_{toks[26]} = seed_{toks[24]} + "_{toks[27]}"
        self.reg_{toks[28]} = {reg_id}

    def execute_{toks[29]}(self, payload_{toks[30]}: str) -> dict[str, str]:
        raw_{toks[31]} = f"{{self.attr_{toks[26]}}}|{{payload_{toks[30]}}}|{toks[32]}|{{self.reg_{toks[28]}}}"
        dig_{toks[33]} = hashlib.sha256(raw_{toks[31]}.encode("utf-8")).hexdigest()
        return {{
            "id_{toks[34]}": "{toks[35]}",
            "sig_{toks[36]}": dig_{toks[33]}[:28],
            "tag_{toks[37]}": "{toks[38]}",
        }}
"""

    # 6. Unique JS Client Module
    js_unique = f"""'use strict';

function buildClient_{u_prefix}(cfg_{toks[39]}) {{
    const key_{toks[40]} = String(cfg_{toks[39]} || '{toks[41]}') + '_{toks[42]}';
    const tag_{toks[43]} = '{toks[44]}_' + String({reg_id});
    return {{
         resolve_{toks[45]}: function(input_{toks[46]}) {{
            return key_{toks[40]} + ':' + tag_{toks[43]} + ':' + String(input_{toks[46]} || '{toks[47]}');
        }}
    }};
}}
module.exports = {{ buildClient_{u_prefix} }};
"""

    # Shared blocks for W2 (~40-50% shared fingerprints) and W3 (~85-95% shared fingerprints)
    shared_php_core = """<?php
declare(strict_types=1);

namespace Ctut\\Capstone\\Shared\\Algorithm;

final class SharedConsensusWinnowingEngine
{
    public static function evaluateCanonicalLedgerWindow(array $records, int $thresholdScore = 75): array
    {
        $accumulator = [];
        $runningTotal = 0;
        foreach ($records as $indexKey => $itemPayload) {
            $normalizedItem = strtolower(trim((string)$itemPayload));
            $checksumValue = crc32($normalizedItem . '|ctut_shared_consensus_v11');
            $runningTotal += ($checksumValue & 0x7FFF);
            $accumulator[$indexKey] = [
                'normalized' => $normalizedItem,
                'checksum' => $checksumValue,
                'qualified' => (($checksumValue % 100) >= $thresholdScore),
            ];
        }
        return [
            'count' => count($accumulator),
            'running_total' => $runningTotal,
            'items' => $accumulator,
        ];
    }
}
"""

    shared_py_core = """from __future__ import annotations
import hashlib


class SharedMerkleVerificationPipeline:
    def __init__(self, domain_separator: str = "smart-thesis-shared-v11-pipeline") -> None:
        self.domain_separator = domain_separator

    def compute_merkle_root_digest(self, leaves: list[str]) -> str:
        if not leaves:
            return hashlib.sha256(self.domain_separator.encode("utf-8")).hexdigest()
        current_layer = [
            hashlib.sha256(f"leaf:{self.domain_separator}:{item}".encode("utf-8")).hexdigest()
            for item in leaves
        ]
        while len(current_layer) > 1:
            if len(current_layer) % 2 == 1:
                current_layer.append(current_layer[-1])
            next_layer = []
            for idx in range(0, len(current_layer), 2):
                combined = f"node:{current_layer[idx]}:{current_layer[idx + 1]}"
                next_layer.append(hashlib.sha256(combined.encode("utf-8")).hexdigest())
            current_layer = next_layer
        return current_layer[0]
"""

    shared_js_core = """'use strict';

function verifySharedCanonicalTranscript(transcriptItems, expectedRootHash) {
    const normalizedList = Array.isArray(transcriptItems) ? transcriptItems.slice() : [];
    const joinedPayload = normalizedList.map(function(entry, position) {
        return String(position) + ':' + String(entry || '').trim().toLowerCase();
    }).join('|');
    return {
        itemCount: normalizedList.length,
        expectedRoot: String(expectedRootHash || ''),
        canonicalSummary: joinedPayload.slice(0, 256),
        verifiedAtUtc: '2026-10-06T00:00:00Z'
    };
}
module.exports = { verifySharedCanonicalTranscript };
"""

    pdf_bytes = build_minimal_deterministic_pdf(job_id, title, student_code, student_name)

    files: dict[str, bytes] = {
        "bao_cao_do_an.pdf": pdf_bytes,
        "README.md": readme_md.encode("utf-8"),
        "config.json": config_json.encode("utf-8"),
        "database/schema.sql": schema_sql.encode("utf-8"),
    }

    if cohort == "W3":
        # W3: Near-100% source code clone pair (distinct README.md + distinct bao_cao_do_an.pdf so ZIP SHA-256 differs,
        # while 90%+ of source code files in src/ are identical across W3 pairs!)
        files["src/Shared/SharedConsensusWinnowingEngine.php"] = shared_php_core.encode("utf-8")
        files["src/Application/SharedMerkleVerificationPipeline.py"] = shared_py_core.encode("utf-8")
        files["src/Infrastructure/SharedTranscriptVerifier.js"] = shared_js_core.encode("utf-8")
    elif cohort == "W2":
        # W2: Partial (~40-50%) code overlap (shares SharedConsensusWinnowingEngine.php + SharedMerkleVerificationPipeline.py,
        # combined with unique Entity + unique Service + unique schema)
        files["src/Domain/ProjectEntity.php"] = php_unique.encode("utf-8")
        files["src/Shared/SharedConsensusWinnowingEngine.php"] = shared_php_core.encode("utf-8")
        files["src/Application/WorkflowService.py"] = py_unique.encode("utf-8")
        files["src/Application/SharedMerkleVerificationPipeline.py"] = shared_py_core.encode("utf-8")
        files["src/Infrastructure/ApiClient.js"] = js_unique.encode("utf-8")
    else:
        # W1: 100% independent clean submission
        files["src/Domain/ProjectEntity.php"] = php_unique.encode("utf-8")
        files["src/Application/WorkflowService.py"] = py_unique.encode("utf-8")
        files["src/Infrastructure/ApiClient.js"] = js_unique.encode("utf-8")

    return files


def validate_syntax_samples(sample_files: dict[str, bytes]) -> None:
    """Runs real syntax checks (php -l, python3 -m py_compile, node --check, json.loads) on generated templates."""
    with tempfile.TemporaryDirectory(prefix="sdae_syntax_") as tmpdir:
        tpath = Path(tmpdir)
        for rel_name, content in sample_files.items():
            ext = Path(rel_name).suffix.lower()
            assert ext not in (".java", ".cs"), f"Forbidden extension {ext} in {rel_name}"
            f_out = tpath / Path(rel_name).name
            f_out.write_bytes(content)
            if ext == ".php":
                subprocess.run(["php", "-l", str(f_out)], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
            elif ext == ".py":
                subprocess.run(["python3", "-m", "py_compile", str(f_out)], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
            elif ext == ".js":
                subprocess.run(["node", "--check", str(f_out)], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
            elif ext == ".json":
                json.loads(content.decode("utf-8"))


def write_deterministic_zip(abs_path: Path, files: dict[str, bytes]) -> tuple[int, str]:
    abs_path.parent.mkdir(parents=True, exist_ok=True)
    buf = io.BytesIO()
    with zipfile.ZipFile(buf, mode="w", compression=zipfile.ZIP_DEFLATED, compresslevel=6) as zf:
        for entry_name in sorted(files.keys()):
            ext = Path(entry_name).suffix.lower()
            if ext in (".java", ".cs"):
                raise ValueError(f"Forbidden language extension in ZIP: {entry_name}")
            info = zipfile.ZipInfo(filename=entry_name, date_time=ZIP_DATE_TIME)
            info.compress_type = zipfile.ZIP_DEFLATED
            info.create_system = 3  # UNIX
            info.external_attr = (0o100644 << 16)  # Regular file 0100000
            zf.writestr(info, files[entry_name])

    raw_bytes = buf.getvalue()
    abs_path.write_bytes(raw_bytes)
    os.utime(abs_path, (FIXED_EPOCH, FIXED_EPOCH))
    return len(raw_bytes), hashlib.sha256(raw_bytes).hexdigest()


def build_semester_tar_gz_archives(
    storage_root: Path,
    storage_prefix: str,
    profile: str,
    rounds: list[dict],
) -> dict[str, dict]:
    """
    Deterministically builds the required 1 (LITE), 2 (STANDARD), or 3 (FULL)
    semester archive .tar.gz packages with TarInfo.mtime = 0 and GzipFile(mtime = 0).
    """
    tar_counts = {"LITE": 1, "STANDARD": 2, "FULL": 3}
    target_count = tar_counts.get(profile.upper(), 1)
    manifest_entries: dict[str, dict] = {}

    for i in range(target_count):
        round_info = rounds[i] if i < len(rounds) else {"id": i + 1, "name": f"HK{i + 1} 2025-2026"}
        r_id = round_info.get("id", i + 1)
        rel_path = f"{storage_prefix}/exports/semester_archives/semester_archive_round_{r_id:02d}.tar.gz"
        abs_path = storage_root / rel_path
        abs_path.parent.mkdir(parents=True, exist_ok=True)

        summary_json = json.dumps(
            {
                "archive_id": f"SEM-ARCHIVE-{profile.upper()}-{r_id:02d}",
                "profile": profile.upper(),
                "round": round_info,
                "as_of_utc": "2026-10-06T00:00:00Z",
                "determinism_epoch": FIXED_EPOCH,
            },
            indent=2,
            ensure_ascii=False,
        ).encode("utf-8")

        readme_bytes = nfc(
            f"# Gói Lưu trữ Học kỳ Tất định #{r_id} ({profile.upper()})\n"
            f"Đóng gói hồ sơ học vụ tại mốc chuẩn `2026-10-06T00:00:00Z`.\n"
        ).encode("utf-8")

        raw_buf = io.BytesIO()
        with gzip.GzipFile(filename="", mode="wb", fileobj=raw_buf, compresslevel=6, mtime=0) as gz:
            with tarfile.open(mode="w", fileobj=gz, format=tarfile.USTAR_FORMAT) as tf:
                for name, data in sorted([("archive_manifest.json", summary_json), ("README.md", readme_bytes)]):
                    ti = tarfile.TarInfo(name=name)
                    ti.size = len(data)
                    ti.mtime = 0
                    ti.mode = 0o644
                    ti.type = tarfile.REGTYPE
                    ti.uid = 0
                    ti.gid = 0
                    ti.uname = "root"
                    ti.gname = "root"
                    tf.addfile(ti, io.BytesIO(data))

        tar_bytes = raw_buf.getvalue()
        abs_path.write_bytes(tar_bytes)
        os.utime(abs_path, (FIXED_EPOCH, FIXED_EPOCH))

        manifest_entries[rel_path] = {
            "rel_path": rel_path,
            "abs_container_path": f"/twin-storage/{rel_path}",
            "bytes": len(tar_bytes),
            "sha256": hashlib.sha256(tar_bytes).hexdigest(),
            "kind": "tar.gz",
        }

    return manifest_entries


def main() -> int:
    parser = argparse.ArgumentParser(description="Deterministic Source Code .zip & .tar.gz Archive Generator")
    parser.add_argument("--blueprint", help="Path to blueprint.json")
    parser.add_argument("--run-dir", "--out-dir", dest="run_dir", help="Run directory containing private/blueprint.json")
    parser.add_argument("--profile", default="LITE", help="Profile name (LITE|STANDARD|FULL)")
    parser.add_argument("--mode", default="full_lifecycle", help="Operational mode")
    parser.add_argument("--storage-root", help="Override storage root directory")
    ns = parser.parse_args()

    t0 = time.time()
    bp_path = resolve_blueprint_path(ns)
    if not bp_path.is_file():
        print(f"[build_code_archives] ERROR: Blueprint not found at {bp_path}", file=sys.stderr)
        return 1

    bp = json.loads(bp_path.read_text(encoding="utf-8"))
    meta = bp.get("meta", {})
    profile = str(meta.get("profile", ns.profile)).upper()
    mode = str(meta.get("mode", ns.mode)).lower()
    storage_prefix = str(meta.get("storage_prefix", f"sdae_{profile.lower()}_{mode}"))
    storage_root = detect_storage_root(ns.storage_root)

    zip_jobs = bp.get("zip_jobs", [])
    manifest_entries: dict[str, dict] = {}

    # Syntax-check representative W1, W2, W3 templates upfront before packaging
    for cohort_sample in ("W1", "W2", "W3"):
        sample_job = {
            "job_id": f"SYNTAX-{cohort_sample}",
            "registration_id": 9999,
            "project_slug": f"syntax_{cohort_sample.lower()}",
            "title": "Kiểm tra cú pháp mẫu gói mã nguồn",
            "student_name": "Nguyễn Hoàng Khang",
            "student_code": "KTPM2311006",
            "cluster_id": "CLU-SE-MICRO",
            "winnowing_cohort": cohort_sample,
        }
        validate_syntax_samples(generate_project_files(sample_job, 0))

    for idx, job in enumerate(zip_jobs):
        raw_rel = str(job.get("rel_path", f"{storage_prefix}/submissions/code_{idx + 1:04d}.zip"))
        rel_path = clean_rel_path(raw_rel)
        abs_path = storage_root / rel_path

        files = generate_project_files(job, idx)
        size_bytes, sha256_hex = write_deterministic_zip(abs_path, files)

        entry = {
            "rel_path": rel_path,
            "abs_container_path": f"/twin-storage/{rel_path}",
            "bytes": size_bytes,
            "sha256": sha256_hex,
            "kind": "zip",
            "winnowing_cohort": str(job.get("winnowing_cohort") or "W1").upper(),
            "registration_id": job.get("registration_id"),
            "job_id": job.get("job_id", idx),
        }
        manifest_entries[rel_path] = entry
        if raw_rel != rel_path:
            manifest_entries[raw_rel] = entry

    tar_entries = build_semester_tar_gz_archives(
        storage_root=storage_root,
        storage_prefix=storage_prefix,
        profile=profile,
        rounds=bp.get("rounds", []),
    )
    manifest_entries.update(tar_entries)

    priv_dir = bp_path.parent
    zip_manifest_path = priv_dir / "zip_manifest.json"
    zip_manifest_path.write_text(
        json.dumps({"zip_count": len(zip_jobs), "tar_gz_count": len(tar_entries), "files": manifest_entries}, indent=2, ensure_ascii=False),
        encoding="utf-8",
    )

    # Merge into private/artifacts_manifest.json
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

    art_manifest["files"].update(manifest_entries)
    for k, v in manifest_entries.items():
        art_manifest[k] = v

    art_manifest_path.write_text(
        json.dumps(art_manifest, indent=2, ensure_ascii=False),
        encoding="utf-8",
    )
    os.chmod(art_manifest_path, 0o600)

    dt = time.time() - t0
    print(
        f"[build_code_archives] Built {len(zip_jobs)} ZIPs and {len(tar_entries)} TAR.GZs "
        f"(syntax verified, 0 .java/.cs) in {dt:.2f}s -> {art_manifest_path}"
    )
    print(json.dumps({"status": "PASS", "zip_count": len(zip_jobs), "tar_gz_count": len(tar_entries), "elapsed_sec": round(dt, 2)}, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
