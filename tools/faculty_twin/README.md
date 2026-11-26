# Faculty Digital Twin engineering toolkit

Application source remains Final d5c7461a3b6ab012f4cc8f9c4432b6f1304f3890. This directory adds isolated factories, actual-use-case personas and evidence collectors. It does not seed official grades, approvals, defense outcomes or Trust issuance.

Run from WSL using native /usr/bin/docker. A login-shell wrapper on this host discards stdin; runtime.py explicitly avoids it. Private configuration is external, mode 0600. No production keys or paid provider calls.

Fresh lab: `python3 tools/faculty_twin/bootstrap.py` creates a fixed owned namespace and refuses existing workspace. Current lab already exists: do not run bootstrap again. Use new_db.py only for a NEW exact-allowlisted database. master import requires empty users. Successful workflow actions are journaled per database; do not remove journals to conceal a retry. Failed operations remain evidence.

Stages: factory.py PROFILE, run.py PROFILE, author_documents.ps1 PROFILE on Windows, pilot_docs.py, acceptance.py, validate.py. Profiles PILOT/FACULTY_MINI/FACULTY_FULL. Inspect prior critical validation before advancing. Browser requires activate.py after switching state DB. Never recreate web while another operation is using it.

The CLI storage port deterministically names actual file bytes, keeping production validators/repositories/scanner/transactions intact. The web factory is unchanged. Academic fixture clock is slowed to stay within one second, SQL time fixed; this clock MUST NOT be used for cryptographic signing or verification. PKI tests use normal real time in the independent QA fixture runtime.

Output QA is E3 synthetic evidence. Prototype runs before the toolkit commit retain original identities. run_identity records current HEAD, src tree, dirty status and content hashes. A source SHA alone is not a claim about uncommitted generator code.

Known domain gates: outline integrity pending; grading policy pending; enterprise topic creation fail-closed B2B identity mapping. Empty downstream tables are explained rather than populated by bypass.

snapshot.py saves every table/column in private storage and publishes only per-table digests. Never export private snapshots, env, password hashes, login password, session files or signing keys. Portable exports must disable original login hashes and restore with fresh local-only credentials.
