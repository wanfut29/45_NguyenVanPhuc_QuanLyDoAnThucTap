# Synthetic faculty dataset R3.1

Read `docs/testdata/R31_EXTENSION.md` before execution. Reused generator and QA/QC tools originate from approved R3 commit a46bdfdf8200942d3b3f6bf687be9f7d82d523b6.

The runtime is explicitly pinned to disposable `st_cert_domain_r31` / `st-domain-r31`; it never accepts a generic production DB selector. Credentials and frozen synthetic keys are obtained from the private evidence directory, never source control.

Prepare with `python3 -B tools/testdata/operational_run.py prepare --label NAME`; then `load --label NAME` replaces only this isolated fixture's synthetic rows with FK checks on. Load is destructive to that fixture and must pass db_guard before every DB operation. Preserve evidence under a fresh label and compare checksums across independent rebuilds. A successful load is E3 consistency evidence, not independent product certification or research measurement.
