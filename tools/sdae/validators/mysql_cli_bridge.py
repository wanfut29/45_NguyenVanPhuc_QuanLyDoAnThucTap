#!/usr/bin/env python3
"""ST-SDAE V1.1 — Docker MySQL CLI Bridge for `qaqc/tools/db_guard.sh checksum`."""

from __future__ import annotations

import re
import subprocess
import sys

sys.dont_write_bytecode = True

DOCKER_BIN = "/usr/bin/docker"
DB_CONTAINER = "st-twin-db-20261102"
CONTAINER_ROOT_CNF = "/tmp/twin-root.cnf"


def main() -> int:
    args = sys.argv[1:]
    db_args = [a for a in args if a.startswith("--database=")]
    if len(db_args) != 1:
        return 79
    db_name = db_args[0].split("=", 1)[1]
    if db_name.casefold() == "smart_thesis" or not re.fullmatch(r"st_cert_[A-Za-z0-9_]+", db_name):
        return 79

    kept = [
        a
        for a in args
        if not a.startswith(("--defaults-file=", "--host=", "--port="))
        and a not in ("--no-login-paths", "--protocol=TCP")
    ]
    cmd = [
        DOCKER_BIN,
        "exec",
        "-i",
        DB_CONTAINER,
        "mysql",
        f"--defaults-extra-file={CONTAINER_ROOT_CNF}",
        "--default-character-set=utf8mb4",
        *kept,
    ]
    proc = subprocess.run(cmd, capture_output=True)
    if proc.stdout:
        sys.stdout.buffer.write(proc.stdout)
    if proc.stderr:
        sys.stderr.buffer.write(proc.stderr)
    return proc.returncode


if __name__ == "__main__":
    raise SystemExit(main())
