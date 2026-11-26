# Operational data dictionary

Identity OPERATIONAL_FACULTY_V3 / E3_SYNTHETIC_OPERATIONAL; seed 20261006; as-of 2026-10-06.

2800 students, 70 lecturers, 35 enterprises and enterprise accounts, 5 department string values (no invented department table), cohort counts 680/710/700/710, three academic-year snapshots. All emails use example.test, names/IDs visibly SYN, no phones or real PII.

Registration domain states: pending, approved (active), rejected, cancelled, completed. Schema in_progress is deliberately unused because current domain does not support it. Grades are derived by production ScoreCalculationRule; GradeRecord finalization simultaneously locks, so no separate unlocked-final state is invented.

Outline versions are local artifacts, not a fabricated persisted version-history ledger. No vectors, plagiarism percentages, signatures, TSA or blockchain transactions are fabricated. Enterprise applications may be pending; no ongoing B2B placement is created without authoritative acceptance.

Tier C is reviewed per table in operational_profile.json and table_coverage.csv. Current schema snapshot is exported outside Git; no columns, indexes or FKs are changed. Empty production-generated tables have operational AUTO_INCREMENT counters normalized for deterministic replay.

Type-D approval tokens are actual production-adapter opaque values frozen privately once; they are not PKI signatures. Explicit test-only clock seam fixes dates without changing application source.

Final revision: 1154 outline SHA256 values derive from exact emitted PDF bytes; no label-only hash. Introduction letters use production request/issue/lost/cancel with frozen synthetic QR entropy. Accepted Merkle fixtures filter thesis type; internship credential type unsupported.
