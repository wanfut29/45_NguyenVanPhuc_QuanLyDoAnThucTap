# Smart-Thesis Canonical Sync Blocker Remediation

Date: 2026-10-10
Status: REMEDIATION_PARTIAL

## Baseline and protection

- Official canonical branch: `integration/smart-thesis-final`
- Canonical HEAD verified unchanged: `35692a7aba5dd0f8405ce3d623919e94c6bfcc10`
- Candidate baseline: `35606d85d996a4ec78b3a552bdda6444934dce66`
- Remediation branch: `codex/canonical-sync-blocker-remediation`
- Implementation/test HEAD before the report-and-manifest snapshot: `a7919ff7e59a08caf4162cd1ecf1ee39d9ad1a92`
- Remediation commits:
  - `12b3ff6a0e0f0a09213791e3b55901ac46f1b87f` — guard testpack inventory to an isolated sandbox.
  - `a7919ff7e59a08caf4162cd1ecf1ee39d9ad1a92` — add offline Council BM2.5 XSS renderer regression.
- Main checkout remains `ui/index-redesign-01` at `bd59f3ae83e21f2f6005bc97d14d8d57e6320043`; its 459 ordinary `git status --short` entries were preserved.
- No canonical update, push, deployment, operational database connection, DDL/DML, Gemini/OmniRoute/OAuth/SMTP request, RPC request, or Sepolia transaction occurred.
- Canonical schema was not changed.

## Blocker decisions

| Blocker | Result | Evidence / remaining limit |
|---|---|---|
| Testpack inventory could reach `smart_thesis` | CLOSED IN CODE | Direct Docker/MySQL path removed from `inventory.py`. It accepts only the exact primary sandbox database; authorization and container guard run before source reads or output writes. Fake runtime tests reject operational/missing/conflicting identities and prove every query uses the guarded database. The real inventory command was not executed. |
| Council XSS | PARTIAL | Current active versioned BM2.5 renderer escapes dynamic values in HTML text contexts. New offline synthetic renderer test passed 5/5. Existing HTTP XSS tests were not run because their destructive fixture requires a confirmed disposable DB. Legacy `get_template.php` still interpolates HTML, but its only discovered editor pages return 404 outside CLI; no active web consumer was found. Do not re-enable those pages without separate context-aware sanitization and tests. |
| Academic assessment merge conflict | OPEN | The approved DOCX-derived project requirements are documented in `docs/business/ASSESSMENT_WORKFLOW_DOCX.md`; however the feature branch changes grading, registration, credential and e-profile flows and adds `academic_assessment_records`. A read-only merge-tree simulation against candidate `35606d8` and source `0b244b3` found 11 conflicts. No conflict was resolved or schema migrated because an integrated candidate and its regression evidence are still absent. |
| Research runner safety | OPEN / NOT RUN | Static review found an unsanitized `model_id` interpolated into a shell command passed to `proc_open`; the helper loads `SentenceTransformer`, which can fetch a model and write its local cache. The test file's HYBRID path can invoke that helper. The runner accepts `REAL_REMOTE` provenance although its implementation calls the local helper. Authorization filtering precedes ranking, but that does not make the runner safe to execute. No runner command or runner test was run. |
| UI and other dirty work | PARTIAL / PRESERVED | A file-level manifest records 87 registered worktrees. 13 reported dirty and 14 could not be status-checked from this WSL environment, including the old candidate worktree pointer and Windows-linked certification worktrees. The main UI checkout remains untouched. UI changes were not copied or integrated. |
| Benchmark provenance | OPEN / UNVERIFIED | Both modified canonical JSON files remain untouched. No raw run log, sample distribution, or reproducible benchmark execution evidence was found for their newer values. |

## Testpack inventory guard

`tools/testpack/inventory.py` no longer contains a direct `docker exec`, `op_sql`, or `smart_thesis.*` SQL route. It calls `authorize_inventory_database(CONFIG, DB, guard)` before reading snapshot files or writing artifacts. Each query then uses `mysql(sql, database)`; the runtime verifies the fixed sandbox config, Docker engine ID, container ownership label, and internal network. `setup.py` checks the fixed engine/config identity before creating Docker resources.

The primary inventory target is exactly `st_cert_smart_thesis_testpack_01`. Other testpack fixture databases remain explicit runtime fixtures and cannot be selected as the inventory target. The fake harness exercised a successful sandbox inventory and rejection of `smart_thesis` without opening a real connection.

## Council XSS

The active assessment route uses `AssessmentDocumentRenderer` and the pinned BM2.5 source view. User-entered narrative, names, identifiers, topic/location values, and approval display values are escaped with `htmlspecialchars(ENT_QUOTES | ENT_SUBSTITUTE, UTF-8)`. The new test `src/tests/test_council_xss_view_offline.php` renders synthetic malicious values through the real renderer and confirms script, event-handler, and JavaScript-anchor markup is emitted only as text while ordinary Vietnamese text remains visible.

The separate database-backed HTTP tests, including `test_council_document_flow.php`, `test_council_document_complete.php`, and `test_regulation_assessment_http.php`, remain NOT RUN. The legacy template API is not declared fixed; it remains a re-enable gate.

## Academic assessment conflict

The current project requirement source records the operator's approval to use the supplied DOCX as the project business standard and to add an assessment-record table. It also records the DOCX's draft status and limitations. This establishes target semantics, but does not validate merging a broad feature branch into the current candidate.

The merge-tree conflict paths were:

- `.agent/templates/PRE_CODE_CHECKLIST.md`
- `src/lecturer/grading_form.php`
- `src/lecturer/registrations.php`
- `src/lecturer/save_grading.php`
- `src/modules/Evaluation/Infrastructure/SqlGradeRepository.php`
- `src/modules/Evaluation/Presentation/EvaluationBridge.php`
- `src/modules/Profile/Application/GetElectronicAcademicProfile.php`
- `src/modules/Profile/Presentation/ElectronicProfileView.php`
- `src/student/e-profile-print.php`
- `src/student/e-profile.php`
- `src/tests/test_evaluation_module.php`

The source branch also carries enterprise, internship, credential, migration, test-data, and UI-adjacent changes beyond the assessment flow. No merge, migration, or Academic Core semantic change was made. Required next evidence is a narrow reviewed integration candidate and successful disposable-database tests for the selected assessment, authorization, transaction, locking, audit, publication, and e-profile behavior.

## Research runner

Static review was performed on certified candidate `a1cc3d32723f235d29dfd06bf12f244edead19ff` only. The runner reads query/corpus/qrels from a caller-provided directory and constructs an `authorizedCorpus` before retrieval. The local embed helper is invoked for semantic and hybrid modes. The shell-form `proc_open("python3 ... --model {$model_id}")` is unsafe for an untrusted model argument, and `SentenceTransformer(model_id)` may access the network and mutate a model cache. `REAL_REMOTE` is accepted and recorded even though the inspected path calls only the local adapter. The runner also loads the application bootstrap and does not establish a bounded, sealed research filesystem/runtime. Execution and its HYBRID test remain blocked until command construction, model provenance, network/cache boundaries, and fixture path isolation are corrected and verified.

## UI and worktree manifest

The exhaustive file-level snapshot is `WORKTREE_DIRTY_MANIFEST.csv`. It enumerates 87 worktrees, with per-worktree branch, HEAD, state, and porcelain paths. 14 statuses were unavailable from this WSL environment; their recorded errors are retained in the CSV. The root UI checkout is still `ui/index-redesign-01` at the baseline HEAD above; its expanded status includes 2,414 file-path records (ordinary collapsed status: 459 entries). All unrelated worktrees remain unchanged.

The canonical integration worktree still has exactly these dirty benchmark paths:

- `research/ai/results/ALLOCATION_PROPERTY_TESTS.json`
- `research/ai/results/QDRANT_E2_EVIDENCE.json`

No dirty worktree diff was staged, copied, restored, or discarded.

## Benchmark provenance

Candidate's committed allocation artifact records 50 synthetic instances and timestamp `2026-09-13T08:52:13+00:00`. Demo commit `a739329fc5a8b4c234d4e52f08caee94acd1c750` updates the timestamp to `2026-10-10T04:41:40+00:00`; no matching execution log, seed/run manifest, or raw trial record was found. The newer timestamp and claim remain UNVERIFIED.

Candidate's committed Qdrant artifact records 50 indexed points, 30 queries, query P50 1.042 ms, and P95 1.474 ms. The dirty canonical version changes the timestamp to `2026-10-10T04:41:40+00:00`, query P50 to 0.79 ms, P95 to 1.711 ms, and index metrics, without a raw sample set or run log. These values remain UNVERIFIED. Neither JSON was overwritten or promoted.

## Test catalog and evidence

| Suite | Result | Execution boundary |
|---|---:|---|
| `qaqc/tests/test_toolkit.py` / `python3 -B -m unittest discover -s qaqc/tests -p 'test_*.py' -v` | 73/73 PASS | 27 dataset checks (D01-D27), 23 DB-guard checks (G01-G23), 23 evidence-manifest checks (M01-M23); synthetic temporary fixtures only. |
| `tools/testpack/test_inventory_safety.py` | 12/12 PASS | Fake config, fake guard, fake SQL response; no Docker or DB. |
| `src/tests/test_council_xss_view_offline.php` | 5/5 PASS | Real renderer and view, synthetic in-memory document, no bootstrap or DB. |
| Python AST validation | 4/4 PASS | `inventory.py`, `inventory_safety.py`, `runtime.py`, `setup.py`. |
| PHP syntax | 4/4 PASS | New offline XSS test plus current grading form, save route, and document renderer. |
| `git diff --check` | PASS | Candidate remediation worktree. |

The prior 73/73 candidate result was rerun after the guard remediation. It is not evidence for application-level, Council HTTP, research-runner, UI, Trust, Submission, Credential, or E-Profile suites. `src/tests/run_all.php`, the guarded DB-backed assessment tests, and the research runner were not executed. The application test runtime was not independently verified disposable for this turn. No canonical mandatory-suite pass is claimed.

## Final state

- Operational DB modified: NO.
- Schema changed: NO.
- Research runner changed: NO.
- Dirty main checkout touched: NO.
- Canonical branch updated: NO.
- Research dataset frozen: NO.
- Research effectiveness: NOT_MEASURED.
- Production Ready: NO.
- Candidate is suitable for separate review of the testpack guard and offline Council test; it is not ready for canonical integration.

## Remaining blockers

1. Reconcile the 11 academic conflicts in a narrow candidate, then run the documented DB-backed regression suite on a verified disposable database.
2. Remediate and certify research-runner shell invocation, model provenance, network/cache behavior, and dataset path isolation before execution.
3. Review UI and other dirty work file-by-file; retrieve status for WSL-inaccessible worktrees before integration.
4. Obtain reproducible provenance for both benchmark variants, preserving the canonical and dirty versions.
5. Run the guarded application/Council/Trust and required canonical suites against the final candidate SHA.

REMEDIATION_PARTIAL
