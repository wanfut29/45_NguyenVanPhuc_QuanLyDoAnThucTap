# Academic Agent A handoff — DDSS intelligence, domain and research

Engineering status: **PASS within Agent A ownership**, subject to exact final-HEAD confirmation in the exported execution manifest. This is a student academic prototype, not an institutional production contract or regulatory approval. No main merge, push or deployment performed.

## Git and ownership

- Base: `877b8b2750af0c5740a224a861212e3be1065217`, verified actual clean RC1.1 integration HEAD and ancestry.
- Isolated branch/worktree: `codex/ddss-academic-intelligence-a`, `/home/wann/Projects/Smart-Thesis-ddss-academic-intelligence-a`.
- Source worktrees/index states captured and preserved; integration worktree unchanged.
- Algorithm source commits: `3721da46d63dbb2cec8cb172f631c562867882ab` (audited additions), `dbb181a617873b4740f1d2b088b33501ebccc5c4` (floating-point underutilization boundary), `3d5eca0e5cfb6aaf49b9815b727dbc09eb9bef03` (normalized slot delta/missing replacement explanation).
- Primary benchmark executed at `3d5eca0e5cfb6aaf49b9815b727dbc09eb9bef03`; its exact raw SHA and fixture/script hashes are in DDSS_BENCHMARK_METADATA.json.
- Exact final commit/file manifest is external `final-manifest.json` and `FINAL_EXECUTION_REPORT.md`, enabling a final SHA without a self-referential report commit. Final tests/rebuilt benchmark run at that exact committed HEAD.
- No Presentation Bridge, endpoint, dashboard, JS, registry verifier, Academic Core schema, Trust contract or existing B test was edited. The handoff path itself is the explicitly requested documentation exception to research/algorithm ownership.

## Deliverables

- [Feature audit / pre-code plan](../research/DDSS_FEATURE_AUDIT.md): FIX/EXTEND/REUSE/SKIP dispositions and evidence.
- [Research evaluation protocol](../research/DDSS_RESEARCH_EVALUATION.md): RQ1–RQ4, seeds, generator, independent checks, metrics and reproduction.
- [Measured results](../research/DDSS_EXPERIMENT_RESULTS.md), [all paired results](../research/DDSS_BENCHMARK_COMPARISONS.csv), [scaling](../research/DDSS_CALCULATOR_SCALING.csv), [dataset/source metadata](../research/DDSS_BENCHMARK_METADATA.json).
- [Algorithm specification](../algorithms/DDSS_ALGORITHM_SPECIFICATION.md): actual formulas, hard versus soft constraints, bounds and trace.
- [Limitations](../research/DDSS_LIMITATIONS.md): no fabricated durations, skills, semantic/ML quality or institutional authority.
- Windows delivery: `D:/Projects/Reports/Smart-Thesis/DDSS-Academic-Intelligence-A/index.html`, with Markdown/HTML copies, raw measured JSON, logs and manifests. Source Git remains unchanged by export.

## Actual changeset and rationale

All module paths below are under `src/modules/Ddss/`; test paths under `src/tests/`. Each code change is in the three source commits above; final manifest lists every changed path and SHA-256.

| File | Reason / disposition |
|---|---|
| Domain/FunnelCalculator.php | EXTEND six-stage evidence, missing-data/duration status and population units; FIX permissive relative/invalid timestamp parsing; index milestone warnings |
| Domain/WorkloadCalculator.php | EXTEND keyed capacity delta, underutilization and distribution; FIX rounding-induced false below-capacity state |
| Domain/AssignmentMetrics.php | Reusable descriptive variance/objective/count metrics with empty-data/overflow guards; no FTE assumptions |
| Domain/CouncilOptimizer.php | REUSE existing DFS/hard filters; EXTEND necessary capacity certificates and opt-in bounded balancing using existing+new counts |
| Domain/ReviewedSkillMap.php | FIX canonical target recognition and ambiguous alias-chain/cycle rejection |
| Domain/SkillGapCalculator.php | FIX missing evidence vs measured zero; EXTEND aggregate self-declaration gaps/exact taxonomy groups; indexed scoped-topic validation |
| Domain/WhatIfSimulator.php | EXTEND version/parameter/relative-delta trace; FIX unknown-baseline comparison, duplicate-slot denominator and missing replacement violation; REUSE same engine for supervision balancing |
| Application/DdssService.php | Backward-compatible optional council balancing argument; same repository/DTO boundaries |
| Application/ExecuteVersionedPolicy.php | Strict reviewed server boolean opt-in; existing version/admission/COI rules retained |
| tests/test_ddss_academic_intelligence.php | 93 meaningful edge/ground-truth/determinism/constraint tests, including independent small oracle and numerical/input boundaries |
| tests/test_ddss_academic_application.php | 12 Application and actual authenticated HTTP/Core equivalence/no-mutation checks |
| tests/fixtures/ddss_benchmark_fixture.php | Deterministic in-memory generator, independent hard checker and tiny exhaustive oracle |
| tests/benchmark_ddss_academic.php | Reproducible 18 seeded cases, 36 paired comparisons, seven repeats and 200/1000/5000-row calculator scaling |

## Versioned interface requests for Agent B — contract supplement 1.1

Envelope `contract_version=1.0`, existing keys and four scenario names remain. Fields below are additive except explicitly corrected null/error semantics. No client-controlled authority/optimization setting is introduced.

| ID | Required presentation/integration behavior | Backend implementation / evidence |
|---|---|---|
| ACA-A-01 | Render stage_evidence and null duration as unavailable; label uncompleted share as descriptive, not ML/causal bottleneck. Use observed_unique_students for a unique-person KPI instead of registration count. Show deadline timezone/evidence and respect internship-only applicability. | FunnelCalculator; Domain93; actual Core/HTTP12 full-funnel comparison |
| ACA-A-02 | Display keyed capacity_delta, nullable underutilized, load_distribution and scoped formula caveat. Do not label below configured weighted capacity as idle FTE or a global load estimate. | WorkloadCalculator/AssignmentMetrics; Core73; Domain93; actual HTTP/Core workload equality |
| ACA-A-03 | Optional server configuration `optimize_council_balance: true` under an already admitted versioned configuration enables balancing. No browser flag. Render objective before/after, local budget/optimality, capacity-deficit certificates and NOT_VERIFIABLE COI distinctly. | CouncilOptimizer + ExecuteVersionedPolicy; Application12 opt-in comparison; independent benchmark constraints/oracle. Default false preserves existing callers. No actual registry activation performed. |
| ACA-A-04 | Coverage may now be null when declarations are absent. Render SELF_DECLARED versus VERIFIED unavailable, active-registration aggregate units and exact taxonomy groups. Never relabel grouping as semantic similarity or missing statement as proven incompetence. Ambiguous alias chains now fail INVALID_INPUT. | ReviewedSkillMap/SkillGapCalculator; Domain93; inherited HTTP68 retains source labels |
| ACA-A-05 | Simulator algorithm_version=1.1.0, parameters, policy_version, relative_delta and constraint_violations are available. Keep envelope snapshot.id and advisory flags. A null overload delta/relative percentage must not become zero. Duplicate council IDs count unique slots; no replacement has an explicit violation. Resource shortage uses existing quota scenario. | WhatIfSimulator; Domain93; HTTP68 and Application12. Scenario IDs intentionally change with algorithm revision; do not compare identities across different snapshots. |
| ACA-A-06 | Add explicit CI commands for the two new unit/Application suites; benchmark remains an opt-in research job. Keep existing B security/HTTP tests intact and rerun joint browser acceptance when UI adopts the new fields. | New owned test/benchmark scripts; new suites executed explicitly rather than silently modifying run_all.php or B inventories |

No other schema/request-body/endpoint change is needed. All formal admission dependencies remain isolated; project-demo settings cannot become official academic facts. Backend tests pass without Qdrant or embedding-provider access.

## Tests, experiment evidence and remaining limits

Expected/observed targeted inventory, with actual final results certified externally: Domain93, Application/HTTP12, Core73, regulatory97, SQL34, contract30, RC1.1 integration29, inherited HTTP68, UI16. PHP lint and mandatory regression required; optional service/empirical blocks are not relabeled PASS. Early test-network DNS setup and the new test's cURL cookie-flush failure were corrected; missing test-summary output is not accepted as success.

Benchmark: seeds1729/1730/1731,18 fixtures,36 paired comparisons,7 repetitions; all21 known-feasible paired cases improved the stated objective without violations,9 proven-infeasible and6 undetermined cases remain separate. Three tiny council oracle gaps are0, not a global-optimality claim. Exact timing distributions/environment are in measured tables. Rebuild fixture/logical hashes twice at final HEAD; raw timings may differ.

Global raw digest can change only for authenticated users.last_login_at; runner verifies changed columns and academic projection. HTTP request sequences separately assert strict post-login full-table equality. Mandatory regression uses a separate disposable instance so its expected fixture writes cannot contaminate DDSS no-mutation evidence.

Remaining limits: transition durations/verified competence/expertise/scheduling absent; bounded/all-or-none proposals; total-count rather than rank/FTE fairness; synthetic single-host studies; no real university/provider/semantic effectiveness claim. UI adoption/browser acceptance belongs to Agent B; production operation is not requested or certified by this student research task.

## Required execution report

SMART-THESIS EXECUTION REPORT
TASK: DDSS Academic Intelligence Completion
STATUS: PASS — engineering scope; research claims limited to measured synthetic scenarios.
BRANCH: codex/ddss-academic-intelligence-a
BASE HEAD: 877b8b2750af0c5740a224a861212e3be1065217
FINAL HEAD: exact SHA in exported final-manifest.json / FINAL_EXECUTION_REPORT.md
FILES CHANGED: full manifest plus changeset table above
ALGORITHMS EVALUATED: six-stage funnel/deadline rules, workload, bounded council/supervision balancing, deterministic taxonomy/skill gaps, four existing what-if scenarios
EXPERIMENTS:18 seeded fixtures;36 paired cases;7 repeats;3 calculator scales; small exhaustive oracle
TEST RESULTS: targeted counts/exits and lint recorded in final manifest
REGRESSION: mandatory37; optional9 PASS/2 BLOCKED/5 SKIPPED subject to final committed-source runner confirmation
SECURITY IMPACT: existing scope/CSRF/RBAC/IDOR/signature controls retained; no B security code weakened
ACADEMIC CORE CHANGED: NO academic fact/schema mutation; expected authentication timestamps disclosed separately
KNOWN LIMITATIONS: linked limitations; no fabricated approval or external effectiveness
INTERFACE REQUESTS FOR AGENT B: ACA-A-01 through ACA-A-06, supplement1.1
NEXT RECOMMENDED ACTION: Agent B adopts optional presentation/CI additions and performs joint browser acceptance; use reproducible synthetic results in the academic report with stated validity limits
