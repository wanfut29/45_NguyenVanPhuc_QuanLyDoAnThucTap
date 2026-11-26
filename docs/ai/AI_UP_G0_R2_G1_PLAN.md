# AI-UP-G0-R2 — Executable bounded G1 remediation plan

Date: 2026-10-06. Input source: `0b462efefa0274fb2149c03719cb2cb419b83169` plus this documentation-only gate. **Plan only: none of these source/test changes was executed.** G0 = READY_FOR_G1; AI-UP-EMB-01 = NOT_READY.

## Shared operating contract

Each task starts a fresh nine-step AGENTS preflight on its actual parent candidate, reads the manifest/seven mandatory skills and task domain skills, verifies canonical schema, preserves unrelated dirty files and records an exact path allowlist. No deployment or provider inference is implied by READY. Use explicit staging and separate implementation/evidence commits. Tests use injected recording transports with zero real provider calls; positive network verification belongs to a later separately scoped Gemini gate.

Protected in all G1 tasks: database/ and schema snapshots; .env and credential stores; governance/AUTHORITY_REGISTRY; historical certifications/evidence and E5 adapters/sidecar; tools/experiments/; research/; DATA-R datasets; Trust/Blockchain; Identity/Academic Core official approval/grade/quota logic; src/student/profile.php and separate Electronic Profile; existing unrelated edits. No dependency installation, dataset fabrication, secret cleanup or runner change. Any additional writable path requires recorded scope justification before editing; do not silently widen the task.

ACADEMIC CORE = AUTHORITATIVE; AI = NON-AUTHORITATIVE ADVISORY; TRUST = POST-FACT PROVENANCE. Self-declared skills remain self-declared. No externally generated official approval, grade, plagiarism verdict or verified competency. No PII on-chain. No weakening CSRF/session/resource ownership/locking/upload validation.

## AI-UP-SEC-01 — Server-issued scopes and external-disclosure isolation

**Single objective:** prevent unauthorized row access or external AI disclosure, and make the product Gemini-embedding-only boundary enforceable without implementing the new Gemini retrieval contract.

**Confirmed defects:** legacy cache misses topic-state authorization at hit; active vectors/queries use partial regex projection or unredacted maintenance payloads without a found cloud-processing grant; B2B session→enterprise mapping is a convention, talent topic IDs/invite recipients can bypass ownership/sharing scope; global candidate corpus lacks sharing proof; nested live benchmark lacks CLI/auth isolation; AiService has product-reachable Omni/mock/generation selectors; modular bridge automatically mocks absent credentials; feedback endpoint accepts unchecked topic ID and writes noncanonical feedback_text. No claim of live exploitation.

**Exact writable existing paths:**

- `src/includes/AiService.php`
- `src/services/AIMatchMaker.php`
- `src/includes/helpers/PrivacyHelper.php`
- `src/services/DataRedactionService.php`
- `src/services/AITalentHunterService.php`
- `src/controllers/EnterpriseTopicController.php`
- `src/enterprise/talent-hunter.php`
- `src/enterprise/dashboard.php`
- `src/enterprise/applications.php`
- `src/api/enterprise/topics.php`
- `src/api/ai_suggest.php`
- `src/api/submit_ai_feedback.php`
- `src/ajax/get_ai_suggestions.php`
- `src/api/admin/analyze_topic.php`
- `src/api/ai_integrity_scan.php`
- `src/lecturer/topics.php`
- `src/lecturer/add_topic.php`
- `src/lecturer/profile.php`
- `src/lecturer/recommendations.php`
- `src/admin/approve_topics.php`
- `src/admin/generate_vectors.php`
- `src/scripts/defense_healthcheck.php`
- `src/scripts/reindex_vectors.php`
- `src/scratch/batch_vectorize.php`
- `src/modules/Intelligence/Presentation/IntelligenceBridge.php`
- `src/modules/Intelligence/Tests/benchmark_gemini_live.php`
- `src/.htaccess`

**Exact new paths permitted if needed:** `src/services/AiExternalProcessingPolicy.php`, `src/services/AiPayloadProjection.php`, `src/services/AiProductDisclosureScope.php`, `src/tests/test_ai_up_sec01.php`, `docs/ai/AI_UP_SEC_01_REPORT.md`. Helper placement must retain dependency inversion; no duplicate unofficial role/consent policy.

**Implementation boundaries:**
1. Session-issued actor identity and server-resolved resource/purpose scope precede record projection. Preserve legitimate school guards; reject caller-created role/scope/enterprise grants.
2. For B2B, require an existing authoritative account binding and allowed candidate-sharing relationship; absent proof => safe denial / unavailable talent feature. Do not manufacture ID/email equivalence, infer sharing from active/student role, or create a consent relation in source.
3. Reauthorize topic approval/open/deleted state on suggestions and cache reads; validate feedback topics before insertion using canonical prompt_text. Scope invite/application mutations to owned resources and eligible visible candidates.
4. Enforce independently resolved external-processing policy BEFORE preparing/disclosing semantic content. Until permission is found/approved, disable dispatch for those data classes; a functional local catalog/Core save must remain possible. Allowlist proposal is not operator approval.
5. Construct minimal fields first, then redact; prohibit identity/full academic record, arbitrary object serialization and academic truth in external prompts. Disable unsafe batch/reindex dispatch pending an approved projection/policy; preserve local no-op/unavailable status rather than sending broad data.
6. Product OmniRoute, automatic/mock/pseudo substitution and generateContent/chat must fail closed. Fixture mocks remain explicit isolated test dependency injection. Do not delete historical E5 evidence or change its research client.
7. Deny nested test HTTP access and require the live benchmark CLI guard; verify the actual Apache rules. No provider request is needed to verify denial.

**Tests (proposed, not run by G0):** `src/tests/test_ai_up_sec01.php` must record zero transport calls for forged role/enterprise IDs, other-enterprise topic, unshared candidate, hidden/deleted/revoked cached topic, invalid feedback topic, no processing policy, full-object input, unsafe batch and missing key. Positive fixtures must prove authorized minimal categories only, exact dispatch count, no identity fields and no caller self-grant. Use an explicitly artificial permission receipt; never treat it as production approval. Check HTTP test-route denial without running the live benchmark; verify CSRF/session negatives remain enforced. Select existing test_privacy, AI02 scope and submission tests only after checking their remote-call capability; no uncontrolled aggregate runner.

**Schema impact:** NONE. Safe denial is implementable now. If a durable relational B2B binding or revocable per-subject consent is truly needed, document missing representation and why a supplied authoritative mapping/versioned policy is insufficient, then STOP that activation lane for explicit schema/business authorization. G0 remains complete.

**Stop conditions:** ambiguous business row/share/cloud authority; requirement to infer consent; any protected path needed; source key exposure; disabling legitimate school checks; schema required; real network attempted by fixture tests. Keep unsafe path disabled rather than self-authorizing it.

**DoD:** all identified active/maintenance dispatches are scoped/projected or explicitly disabled; missing grants yield no external calls; B2B IDOR/forged invites fail; mock/generative/gateway substitution cannot masquerade as product Gemini; nested live test blocked; canonical fields used; fixtures and negative tests pass on the exact candidate; operator-facing pending-policy list is explicit. SEC PASS can mean proven safe refusal, not permission approval or semantic readiness.

## AI-UP-FAIL-01 — Keep vendor outages out of academic submission outcomes

**Single objective:** remove accidental external-AI dependence from valid outline submission while preserving all proven mandatory local integrity and Core validation.

**Confirmed defect:** `SubmitOutline.php:112-119` calls provider-dependent scan before transaction, deletes the stored upload and returns INTEGRITY_FAILED on provider failure. OutlineIntegrityScan requires both embedding and generateContent. Rescan also scans before transaction. AI_INSIDE_CORE_TRANSACTION = NO; do not claim this audit found an in-transaction network call. A valid local rule requiring integrity review does not prove a business requirement for Google availability.

**Exact writable existing paths:**

- `src/modules/Submission/Application/SubmitOutline.php`
- `src/modules/Submission/Application/RescanOutline.php`
- `src/modules/Submission/Infrastructure/IntegrityScannerAdapter.php`
- `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php`
- `src/includes/AiService.php`
- `src/api/submit_outline_ajax.php`
- `src/api/ai_integrity_scan.php`
- `src/api/admin/analyze_topic.php`
- `src/tests/test_submission_module.php`
- `src/tests/test_failure_independence.php`

**Exact new paths permitted if needed:** `src/modules/Submission/Domain/AiAdvisoryReadiness.php`, `src/tests/test_ai_up_fail01.php`, `docs/ai/AI_UP_FAIL_01_REPORT.md`. Do not add an academic approval status to represent vendor state. Existing interfaces/DTOs outside this list require documented scope resolution first.

**Implementation boundaries:** separate mandatory local hash/duplicate and upload/ownership checks from optional external advisory. Core submit can save a valid pending outline with advisory unavailable/pending; never fabricate score0, clean/pass, report success or approval when a provider is unavailable. Preserve local duplicate detection and legitimate official review. No generateContent replacement or paid/other-model fallback. Represent provider state as derived advisory evidence (existing compatible report envelope or off-Core receipt); retain existing official status semantics. If truth cannot be represented without conflating an official failure/clearance, STOP and present the precise representation gap instead of inventing a Core state. Avoid long network calls in transactions; keep/recheck registration lock and race handling. A failed rescan must preserve previous valid official evidence and report freshness/unavailability separately. Preserve file cleanup on true local-invalid or transaction-failed operations; vendor outage alone must not erase a valid submission.

**Tests (proposed):** new `test_ai_up_fail01.php` injects timeout,429,403,malformed vector, no key, policy denial and absent generative capability; valid self-owned upload still follows intended Core pending submission path with unavailable advisory and zero fabricated clearance. Local duplicate hash, invalid file, unauthorized/student-other registration, approved outline, stale registration, concurrent change and DB rollback remain rejected/consistent. Verify provider calls outside beginTransaction and revalidation/locks after scan; rescan failure preserves prior data; no orphaned/erased valid file caused solely by vendor outage. Rerun relevant existing submission/failure suites only with isolated transports.

**Schema impact:** NONE planned. Local derived receipt/envelope is preferred. Any new Core column/status is forbidden without separate proven need and authorization.

**Stop conditions:** no evidence distinguishing mandatory local checks from optional vendor analysis; proposed bypass of school integrity rule; false clean/pass; altered official approval/grade; PII cloud approval unresolved for an attempted dispatch; schema/protected path required.

**DoD:** failure matrix passes; Core-valid submit survives external unavailability without false integrity clearance; local security/integrity negatives pass; no provider call inside lock/transaction; rescan preserves valid evidence; no generative dependency; exact candidate/evidence recorded.

## AI-UP-LABEL-01 — Truthful mechanisms, scores and availability

**Single objective:** ensure visible AI claims and deterministic explanations match authorized real evidence and known unavailable states.

**Confirmed defects:** claim ledger CL01–CL22: floors50–99, topic-ID pseudo-score, fallback95%, GPA-based semantic percentage, scaled talent cosine,40% gain, cosine plagiarism%, trust-derived engagement%, RLHF/trend/title mislabels, engine/online/refresh badges, static model/free catalogue, hardcoded mean/period and toast-only policy/cache actions. No active invalid RAG claim was found; do not create an unrelated RAG cleanup task.

**Exact writable existing paths:**

- `src/services/AIMatchMaker.php`
- `src/includes/AiService.php`
- `src/student/topics.php`
- `src/student/recommendations.php`
- `src/lecturer/recommendations.php`
- `src/lecturer/add_topic.php`
- `src/lecturer/profile.php`
- `src/enterprise/talent-hunter.php`
- `src/enterprise/dashboard.php`
- `src/admin/integrity_check.php`
- `src/admin/generate_vectors.php`
- `src/admin/analytics.php`
- `src/api/ai_suggest.php`
- `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php`

**Exact new paths:** `src/tests/test_ai_up_label01.php`, `docs/ai/AI_UP_LABEL_01_REPORT.md`. Do not edit current authority registry or rewrite historical report/research evidence. Baseline-document discrepancy is reported here and reconciled only in a later authorized governance update.

**Implementation boundaries:** remove artificial scores and unsupported improvements; do not rename invented numbers. Return available mechanism/provenance and lexical/local/semantic/advisory states separately. GPA belongs to proven eligibility/explanation, not synthetic semantic confidence. Feedback is deterministic adjustment, not RLHF training. No inferred degree/trend. Provider/model label derives from actual contract/state; no static Online/free-availability promises. Core saved is distinct from vector pending/stale. AI04 rules are not certified prediction; AI05 absent/period unresolved must not be hidden behind hardcoded aggregates. Outline similarity is advisory, not copied fraction. Explanations use authorized local signals and templates, never generation.

**Tests (proposed):** `test_ai_up_label01.php` exercises unavailable/zero/negative score without floor/default, mock/pseudo provenance rejection, lexical-only response, feedback offset label, Core-save/vector-failure message, provider mismatch state and prior-state rescan. Inspect rendered affected pages for removed percentages/gains/static titles and meaningful empty state. Confirm no UI or API replacement creates new sensitive disclosure. No effectiveness benchmark is required to remove unsupported claims; no success metric may be invented.

**Schema impact:** NONE. **Stop conditions:** requested statistical probability without measurements; attempt to promote advisory to academic fact; generative explanation; protected historical evidence/registry rewrite; invented numeric empty-state fallback.

**DoD:** CL01–CL22 addressed or explicitly disabled with verified truthful labels, no artificial relevance/confidence values, UI/API provenance consistent with SEC/FAIL states, tests/render checks pass, no claim of new Gemini inference/certification/effectiveness.

## File overlap and integration order

| Pair | Material common files | Consequence |
|---|---|---|
| SEC ↔ FAIL | AiService; api/ai_integrity_scan; api/admin/analyze_topic | Policy/transport refusal and submission advisory behavior must be integrated together |
| SEC ↔ LABEL | AiService, AIMatchMaker, ai_suggest, lecturer/profile/add_topic/recommendations, enterprise pages, admin/generate_vectors | Response/provider/scope state precedes truthful renderers |
| FAIL ↔ LABEL | AiService; OutlineIntegrityScan | Label uses final advisory / local-integrity states |

**SEQUENTIAL_REQUIRED; PARALLEL_SAFE = NO.** Recommended order: **SEC → FAIL → LABEL → G1-F1**. Use the prior exact candidate as the next parent; do not apply independent overlapping patches or release intermediate candidates. SEC may expose the inherited vendor-dependent rejection until FAIL is integrated; no deployment/certification of that intermediate behavior is authorized. Per-task evidence is followed by integrated checks.

## G1-F1 independent certification handoff

Independent auditor verifies combined exact candidate against approved base and each implementation/evidence commit, explicit changed-path union and unchanged schema/research/credentials/Trust. Repeat scoped malicious-input/disclosure/file-lifecycle tests with recording transports and rendered-state checks. Confirm all product endpoints, batch/CLI and nested HTTP tests are isolated; any policy NOT_FOUND paths remain denied. Report PASS / PARTIAL / BLOCKED for security, labels and fail-safe separately; implementation self-claims do not satisfy independent certification. No positive real Gemini call is implied by G1-F1.

## AI-UP-EMB-01 entry prerequisites

| Entry condition | G0 finding / remaining action |
|---|---|
| Model / official contract | Known: intended models/gemini-embedding-2; existing legacy/modular drift must be implemented later |
| Provider route / credential architecture | Known direct Google default, env loader; no credential values or real inference checked |
| Authorization / payload categories | Known defects; SEC implementation and independent tests required |
| External-processing authority | NOT_FOUND for user records; VERIFIED or formally resolved policy required before activation |
| Legacy / mock / generative isolation | Plan known; SEC/FAIL/LABEL and G1-F1 must PASS |
| Store / mixed-vector migration | Plan known; full contract digest + sanitized-content/policy lineage, reject old incompatible artifacts; no G0 re-embed |
| Schema | No Core DDL needed for bounded derived Gemini vectors; conditional durable mapping/consent/period lanes remain separately gated |
| Query/document transformation | Need one typed Gemini-2 instruction contract; task_type unsupported for this model; test dimensions/finite/norm and exact batching |
| Product wiring | AI02/AI03 currently unwired; later authorized integration must preserve server-scoped candidates before embedding/ranking |
| Certification | Previous E5 / earlier AI certifications do not certify this new Gemini path; later independent Gemini candidate verification required |

**AI_UP_EMB_01_ENTRY = NOT_READY.** Do not connect new semantic/hybrid flows, rebuild vectors, call Gemini, alter experiment runner or claim measured effectiveness in G1/G0. Later research separately binds S1 BM25/S2 E5/S3 Gemini/S4 BM25+Gemini to dataset/run/metric contracts. Current Gemini research path is NOT_CERTIFIED and effectiveness is NOT_MEASURED.

STOP after this G0 documentation delivery. G1 execution needs its own task and exact candidate preflight; this document does not start it.
