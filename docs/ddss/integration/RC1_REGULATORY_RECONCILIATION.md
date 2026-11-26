# DDSS RC1 regulatory reconciliation

Status: PARTIAL — Domain safeguards and source reconciliation complete for Agent A; institutional verification and Agent B runtime adoption remain BLOCKED / pending respectively.

## Pre-code checklist
- [x] AGENTS/manifest reviewed; seven mandatory skills reused; PHP/schema/QA/Academic/Intelligence/Trust and research-integrity loaded.
- [x] Actual clean integration HEAD is 9d96095271f9531b210fd5df393fcd5144688e71; ancestry 3f545f2 -> c897dd7 -> 5d2fc92 -> 2d15b03 -> 9d96095 verified.
- [x] Separate clean branch codex/ddss-rc1-regulatory-a, current base 9d96095. Original dirty B/original/roadmap work preserved.
- [x] Scope: docs/ddss/policies, Ddss Domain/Application policy integrity, new domain unit tests, this reconciliation report. No registry/security infrastructure, endpoints/UI, B tests, authoritative schema or DB writes.
- [x] Original DOCX unchanged; actual SHA-256 48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35. Draft markers confirmed in paragraphs 9-11. Existing JSON declared a different hash and legal approval not independently evidenced.
- [x] Source-first audit: three reported decision identifiers are not interchangeable. Website references are corroboration, not original signed decisions.
- [x] Runtime inspection: current code does NOT load policy_v1.1.0_official.json or rank quota tables; it consumes private unversioned WorkloadPolicy from Bridge. Reported 3-tier activation is documentation-only, not implemented runtime truth.
- [x] Plan: bounded versioned-policy admission; quota precedence with exception/conflict provenance; truthful COI assurance; eligibility/timeline distinctions; unit/property/no-mutation tests; independent regression where supported.
- [x] Academic Core authoritative; DDSS advisory; Trust post-fact; no official policy activation or invented approvals. Missing evidence returns explicit unavailable states.
- [x] Pre-code checklist recorded here to respect ownership (no shared .agent template edits).
CODE_ALLOWED: YES for safe domain validation and documentation; institutional policy activation remains forbidden.
## Result and release boundary

The audited integration HEAD was **9d96095271f9531b210fd5df393fcd5144688e71**, not the earlier reported 2d15b03. Ancestry was verified as `3f545f2 -> c897dd7 -> 5d2fc92 -> 2d15b03 -> 9d96095`. Work was isolated on **codex/ddss-rc1-regulatory-a**. The managed worktree service rejected the WSL source root outside its workspace, so a native WSL Git worktree was created from that exact HEAD. Original/B/roadmap dirty files were preserved.

There is no evidence for an institutionally approved operational policy in the inspected artifacts. The draft retains an explicitly reported project-framework selection; this report does not revoke that choice, authenticate it from an AI report, or replace it automatically with 345. A separate institutional source/effectivity/approval process is still required.

Key corrected claims:
- `official` in a filename and historical `APPROVED` / `VERIFIED_AND_APPROVED` fields were not approval evidence.
- Local DOCX is visibly a draft and its actual bytes do not match the prior JSON hash. Public 339 curriculum metadata conflicts with the local graduation-regulation identification; the 345 faculty notice corroborates some conditions, not the full applicable regulation.
- Claimed November 1 policy effectivity, 10/8/4 council capacity, workload weights and a seven-day early warning had no independently verified authority. Reconciled records leave these unavailable rather than activate guessed values.
- Three-tier quota resolution was not runtime truth at the audited HEAD. The new resolver is implemented and tested, but B's Bridge still needs to call it.
- Existing private unversioned calculations are now explicitly classified as advisory configuration with institutional assurance NOT_VERIFIABLE. A valid private scope grant is not proof of legal validity.

## Deliverables

| Deliverable | Location |
|---|---|
| Regulatory Source Matrix, original hash and clause locators | [REGULATORY_SOURCE_MATRIX.md](../policies/REGULATORY_SOURCE_MATRIX.md) |
| Policy → source → implementation → test → approval evidence; state admission matrix | [POLICY_APPROVAL_PROVENANCE_MATRIX.md](../policies/POLICY_APPROVAL_PROVENANCE_MATRIX.md) |
| Conditional T1/T2/T3 precedence and comparison scope | [QUOTA_PRECEDENCE_REVIEW.md](../policies/QUOTA_PRECEDENCE_REVIEW.md) |
| Versioned schema / quarantined historical policy / proposal | `docs/ddss/policies/policy_schema.json`, `policy_v1.1.0_official.json`, `proposal_v1.1.0_rc1.json` |
| Domain changeset and reasoning | Table below and the task's scoped Git commits |
| Executed unit/regression evidence | External evidence directory described below |
| Unresolved Institutional Approval List | This report's numbered list below |
| Agent B interface contract requests | [INTERFACE_CHANGE_REQUESTS_RC1_A.md](../policies/INTERFACE_CHANGE_REQUESTS_RC1_A.md), ICR-A-01 through ICR-A-08 |

## Domain changeset

| File / entry point | Change and reason |
|---|---|
| `Domain/VersionedAcademicPolicy.php:7,36` | Validates versioned metadata, dates and admission states. No operational use of project-only, proposed, missing, conflicting, future or expired records. Complete references are structural requirements, not cryptographic proof. |
| `Domain/QuotaPrecedenceResolver.php:6` | Resolves explicit institutionally bounded individual exception, then rank/employment, then authenticated bounded legacy evidence. Unauthorized/excessive/stale/wrong-identity exceptions do not silently fall through. Each result explains tier, source, conflicts, scope and policy. |
| `Domain/AcademicEligibilityPolicy.php:7` | Verified GPA/conduct/research aptitude and reviewed student mode determine necessary registration conditions. Official eligibility remains null; default DB flags are not evidence. |
| `Application/ResolveWorkloadPolicy.php:8` | Builds an admitted workload policy from per-lecturer resolution and explicit scope comparability. Unknown components stay null; missing separately approved weights cannot yield an operational score. No DB/registry dependency added. |
| `Domain/WorkloadPolicy.php:6`, `WorkloadCalculator.php:6` | Nullable unavailable quotas; versioned admission rechecked at snapshot time; incompatible period/council scope suppresses ratios and overload claims. Unversioned callers receive explicit assurance classification. |
| `Domain/CouncilPolicy.php:23` | Versioned factory validates source role set/count, all-role supervisor exclusion, secretary faculty evidence, no internship board, and snapshot-bound admission. Does not invent chair academic-rank criteria. |
| `Domain/CouncilOptimizer.php` | Reports known violation vs unavailable relationship evidence separately; wrong student/supervisor evidence cannot clear COI. Scope is configured checks only, never a COI-free certificate. |
| `Application/DdssService.php:18` | Feasible configured council with unknown relationship checks becomes PARTIAL with an explicit warning. |
| `Domain/WarningPolicy.php:12` | Versioned warning needs separate internal-warning basis, calendar-day unit, approval reference and valid range. An extension clause cannot authorize an early-warning threshold. |
| `Domain/SimulationRequest.php:7`, `WhatIfSimulator.php:6` | Optional versioned hypothesis, deterministic scenario identity from snapshot/policy/parameters and HYPOTHETICAL_ONLY authority. No Academic Core writes. |
| `tests/test_ddss_regulatory_policy.php` | 97 executed synthetic assertions covering the requested 14 categories plus bounds, scope, membership, stale evidence, record hash and no-mutation cases. |

Prefixes are `src/modules/Ddss/` unless a test path is specified. Optional trailing constructor parameters preserve existing call sites. No endpoint, private registry implementation, B-owned test, dashboard, JS, Academic Core schema or authoritative table changed.

## Scoped commits

- `9533469beb0cb97ec46ff1ccbf0969de89c5c259`: source reconciliation, schema 2.0.0, quarantined records and handoff matrices.
- `09b8b5a31d21b1bf6c8736e869b0012460280280`: versioned Domain/Application admission, quotas, eligibility, council assurance, simulation identity and 97-assertion unit suite.
- Final documentation commit: this report; exact final HEAD is in external final-manifest.json. Tests were run against the combined final source, not claimed separately for each historical intermediate commit.

## Test execution and reproducibility

Tests ran in isolated task-owned PHP 8.3/MySQL 8 containers with the current task source mounted read-only. The full synthetic database uses the existing 57-table test schema, not a modified schema. Reader credentials permit SELECT only. The broad inherited regression suite uses a separate disposable synthetic schema. Its seed year is 2090-2091 to avoid inherited registration cleanup for 2026-2027 deleting DDSS fixture parents; this is test isolation, not an application/data migration.

| Command / verification | Observed result | Evidence |
|---|---|---|
| `php tests/test_ddss_core.php` | 73 PASS, 0 FAIL, exit 0 | `final-test_ddss_core.php.log` |
| `php tests/test_ddss_regulatory_policy.php` | 97 PASS, 0 FAIL, exit 0 | `final-test_ddss_regulatory_policy.php.log` |
| `php tests/test_ddss_repository.php` | 34 PASS, 0 FAIL, exit 0; SQL-backed SELECT-only synthetic data | `sql-regression.log` |
| `php tests/test_ddss_api_contract.php` (unchanged B test) | 20 PASS, 0 FAIL, exit 0 | `final-test_ddss_api_contract.php.log` |
| JSON Schema Draft 2020-12 validation, format checker enabled | 7 PASS, 0 FAIL: two records valid; invalid status/date/hash/extra field and draft institutional promotion rejected | `schema-tests.json` |
| PHP lint of all 13 changed/new PHP files | PASS | `lint.json` |
| `git diff --check` | PASS | Final task manifest |
| `php tests/run_all.php` | Mandatory 37/37 PASS; optional 9 PASS, 2 BLOCKED, 5 SKIPPED; exit 0 | `mandatory-final-regression.log`, `regression/suite_results.json` |

Test evidence is engineering execution, not a source-authority certification. The optional blocks are QDRANT_NOT_RUNNING (2); skips are EMPIRICAL_ARTIFACT_ABSENT (5). They are not relabeled PASS. No new empirical, real-provider, blockchain, browser or institution-wide legal assurance is claimed.

An initial unchanged API-contract run returned POLICY_REQUIRED because the task's private synthetic registry lacked reviewed_gpa for its two fake students. Only that external synthetic fixture was corrected and the same B test rerun; the first result is retained in `api-contract-unchanged.log`. No B test or production registry was edited. Final targeted logs and final full-suite evidence above are the release checks.

New policy-state tests use synthetic metadata to exercise admissions; they do not create a real project approval, Rector exception, signed regulation or legal attestation. Simulation tests compare snapshots before/after and repeat the same inputs; identities also change on policy-version changes. The production SQL repository remains read-only and unchanged.

External evidence: `/home/wann/Projects/evidence_DDSS_RC1_REGULATORY_A_20261030/`. This includes source extraction/metadata, original-policy copies, source-check notes and logs. Runtime env/registry files are private test materials, excluded from Git; do not publish credentials. Final commit/file hashes and execution report are stored externally so the final commit can be named without a self-referential report amendment.

## Unresolved Institutional Approval List

1. **BLOCKED — Original applicable decisions.** Obtain authentic complete 336/339/345 originals or authoritative copies, document identity, issuer/signature and scope. Resolve graduation-rule vs curriculum use of 339. The public sources are corroboration only.
2. **BLOCKED — Effectivity and supersession.** Establish signing/effective dates, replacement/amendment chain and the regulation applicable to each cohort/student mode/round. No guessed November 1 activation.
3. **BLOCKED — Attributable project adoption.** Preserve the reported 30/10/2026 framework choice but attach the actual approver/instruction artifact and its scope. A release report is not independent provenance; project approval still does not equal university issuance.
4. **BLOCKED — Exceptions and lecturer applicability.** Reviewed employment/visiting classification, individual exception authority/identity/date/limit, and the relationship between round and academic council are missing. Do not fall back to DB default 5 as an official quota.
5. **BLOCKED — Eligibility evidence.** A reviewed student-mode/conduct mapping, GPA provenance and research aptitude evidence are required to assess necessary conditions. Defense admission remains an Academic Core workflow.
6. **BLOCKED — Council facts.** Applicable source, role eligibility, secretary membership and verified relationship data must be supplied. Unknown family facts remain NOT_VERIFIABLE; no global COI_FREE claim.
7. **BLOCKED — Independent technical approvals.** No verified internal approval for council capacity, workload weights or early-warning/escalation thresholds was found. Seven working days of extension is a separate process.
8. **PENDING AGENT B — Runtime wiring and presentation.** Implement ICR-A-01..08 using authenticated server-side evidence, then rerun integration/security/browser acceptance. A-only completion cannot certify end-to-end RC1 readiness.

## Execution report

TASK: DDSS RC1 regulatory reconciliation and domain integrity.
STATUS: PARTIAL (Agent A engineering checks PASS; institutional approval BLOCKED; B runtime adoption pending).
SKILLS LOADED: repository mandatory seven core skills; PHP backend, schema, QA regression, academic core, intelligence, trust and research integrity; documents skill for read-only DOCX inspection. Preflight reused existing session reads as applicable.
BRANCH: codex/ddss-rc1-regulatory-a.
BASE HEAD: 9d96095271f9531b210fd5df393fcd5144688e71.
FINAL HEAD: recorded in external final-manifest.json and final execution report after scoped commits.
FILES CHANGED: policy schema/records, four policy matrices, this report; Domain/Application files and one owned unit test listed above.
BUSINESS WORKFLOW CHANGED: NO official workflow mutation; YES advisory admission/unknown-evidence semantics and PARTIAL council assurance.
ACADEMIC AUTHORITY CHANGED: NO.
SCHEMA CHANGED: NO Academic Core DB change. Policy JSON metadata schema is now 2.0.0. Canonical DB schema remains SCHEMA-CANON-V2, SHA eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586.
SECURITY IMPACT: Fail-closed version/date/authority/identity/conflict checks added in Domain. B's authentication/CSRF/RBAC/registry runtime unchanged; this task does not certify new security controls.
PRIVACY IMPACT: Synthetic isolated fixtures; no real student records sent externally; original DOCX unchanged; no credentials committed.
TESTS / REGRESSION: Executed results above; no invented PASS.
EVIDENCE CLASSIFICATION: UNIT_SYNTHETIC_POLICY_STATES_NOT_LEGAL_APPROVAL; UNIT_INTEGRATION_SYNTHETIC; SQL_BACKED_MYSQL_SYNTHETIC_SELECT_ONLY; CANONICAL_SQL_CONTRACT; engineering regression.
KNOWN GAPS / BLOCKERS: Eight-item list and ICR table above; optional service/data blockers stated separately.
UNRELATED DIRTY PRESERVED: YES. No reset/clean, forced update, main merge, push or production deployment.
NEXT RECOMMENDED TASK: Agent B integrates evidence-aware interfaces; institution supplies verified source/approval records; then joint RC1 acceptance is rerun.
