# Feature audit / pre-code checklist

Base: 877b8b2750af0c5740a224a861212e3be1065217; actual integration HEAD verified clean and expected ancestry confirmed. Source worktree/index statuses captured externally. Seven mandatory skills reused; academic core/intelligence, PHP, schema, research integrity, QA and synthetic-data guidance applied. Existing 37 mandatory suites take precedence over stale skill counts.

Academic Core authoritative; DDSS advisory; Trust post-fact. Scope restricted to DDSS Domain/Application, backend tests/fixtures, research/algorithm docs and explicitly requested handoff. No UI/endpoints/Presentation/registry/schema edits. Synthetic in-memory benchmark generation is explicitly authorized by this task; no official data generation.

| Feature | Existing implementation / evidence | Gap | Priority | Planned change |
|---|---|---|---|---|
| Academic funnel | FunnelCalculator six real-data counts; Core73 | Stage evidence/status/backlog/duration availability not exposed | P1 | EXTEND additive stage metadata; unavailable duration stays null |
| SLA | Existing thesis phase1 deadline warnings, calendar-day policy | Stage-level missing timestamps/deadlines hard to trace; permissive timestamp parsing accepts relative wall-clock input | P1 | EXTEND evidence mapping; no fabricated legal deadlines or ML |
| Workload | Scoped supervision/council counts and versioned quota resolver | No underutilization/variance explanation | P1 | EXTEND descriptive metrics; reuse existing admission/quotas |
| Council | Bounded feasibility DFS + candidate-order balancing | Ignores existing council load; no measured objective improvement; generic failure hides provable capacity deficits | P1 | EXTEND opt-in strict-improvement local balancing with same hard constraints |
| COI | Versioned roles, supervisor/membership and kinship evidence; Regulatory97 | No new authoritative relationship data | P1 | REUSE; verify unknown stays NOT_VERIFIABLE |
| Skill gap | ReviewedSkillMap + deterministic coverage | Canonical targets may need redundant self-alias; missing declarations conflated with empty evidence; no aggregate gap counts | P1 | FIX taxonomy edge; EXTEND evidence availability/aggregates |
| Topic similarity | Topic type/taxonomy distribution; semantics NOT_CONFIGURED | No evaluated embeddings/labels in DDSS scope; repeated linear topic-whitelist scans measured at 5000 rows | P2 | EXTEND exact taxonomy requirement-set groups; SKIP fabricated semantics; document optional dependency |
| What-if | Four deterministic pure scenarios; RC11 tests | Trace fields and unknown-baseline delta can mislead; resource shortage is quota scenario | P1 | FIX unknown delta; EXTEND scenario trace/relative deltas where meaningful |
| DTO / explainability | Contract1.0 ResultDto, strict endpoint envelope | New backend fields need B handoff | P1 | EXTEND additive metadata only; versioned interface request |
| Policy versioning | Existing schema2 admission, provenance, conflict handling | Institutional sources remain unresolved | P1 | REUSE and retain blockers; no new approval |
| Snapshot / read-only | Scoped SqlSnapshotRepository and immutable Snapshot; SQL34 | No need second SQL reader or event-history schema | P1 | REUSE; test no mutation and scope boundaries |
| Evaluation | Core fixtures and assertions; no comparable DDSS research benchmark | Missing seeded multi-size objective/timing evaluation | P1 | EXTEND deterministic fixtures, baseline comparison, repeat medians/IQR and independent small-case oracle |

Plan: implement only audited gaps; targeted edge/property tests; reproducible benchmark with independent constraint checks and small exhaustive objective oracle; integrated API regression without editing B files; isolated mandatory regression; commit scoped changes; export verified Windows Markdown/HTML/evidence.
CODE_ALLOWED: YES. No policy/production activation.
