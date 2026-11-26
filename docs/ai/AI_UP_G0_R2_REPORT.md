# AI-UP-G0-R2 — Complete Gemini-only product discovery after credential remediation

**Verdict: READY_FOR_G1.** This means source evidence is sufficient for bounded SEC/FAIL/LABEL remediation; it does not mean the product Gemini path works or is certified. **AI-UP-EMB-01 entry: NOT_READY.**

Audit date: 2026-10-06, Asia/Saigon. Approved discovery base and audited source HEAD: `0b462efefa0274fb2149c03719cb2cb419b83169`. Audit worktree: `/home/ducph/Projects/Smart-Thesis-ai-secret-remediation-h1`. Documentation branch: `codex/ai-up-g0-r2`; initial branch `security/ai-secret-remediation-h1`. The documentation commit is the commit introducing these nine files; obtain its exact SHA from Git. Source remains the approved base.

## Scope and evidence standard

Authorized: discovery/source inspection, official Google documentation comparison, nine new documentation files and one documentation-only commit. Forbidden here: source/config/test/schema/DB/dataset/registry/runner/Trust/AUTHZ changes, provider calls, deployment, new dependencies, repeating the closed credential gate or beginning G1. The closed remediation base is accepted; no credentials, private .env values or historic credential-bearing contents were printed or reproduced. Initial tracked-file hashes are retained for preservation verification, not for a new secret certification.

Provider requests: Gemini0, OmniRoute0, E5 inference0, other AI0. No runtime/DB/Qdrant health probe, real inference, aggregate runner, production rendering or test certification was performed. Test files were read as source. Metadata/script verification of docs, source hashes and canonical schema is not product test evidence.

Evidence labels: SOURCE_VERIFIED, OFFICIAL_PROVIDER_DOC, OPERATOR_DECISION, SOURCE_INFERENCE, PROPOSED. Effective deployment configuration/DB populations/provider health are NOT_PROBED. They are outside this G0 rather than unexplained UNKNOWN implementation paths. Source precedence: this base runtime → canonical schema → configuration structure → exact certified evidence → architecture/governance → plan → report → assumptions. Earlier audit claims were not used as substitutes for source verification.

## Nine-step preflight and embedded PRE_CODE_CHECKLIST

The checklist is embedded here to honor the requested exact nine-file documentation allowlist; `.agent/templates/PRE_CODE_CHECKLIST.md` is read but not modified.

| Step / checklist item | Recorded result |
|---|---|
| 1 Read manifest / AGENTS | Root AGENTS contract and `.agent/SKILL_MANIFEST.yaml` version1.0.0 read; operator task boundaries accepted |
| 2 Mandatory skills | All seven core skills loaded, listed below |
| 3 Task skills | AI, academic Core, research, profile boundaries, database, backend, QA and UI skills loaded, listed below |
| 4 Repository preflight | Initial `git status --short` empty; branch security/ai-secret-remediation-h1; HEAD0b462efefa0274fb2149c03719cb2cb419b83169. Dedicated documentation branch created. Unrelated main checkout status snapshot retained |
| 5 Source/schema truth | Actual callers, transports, models, SQL, guards, vector writers and UI read. Canonical53-table metadata digest verified; missing columns/tables explicitly catalogued |
| 6 Change scope | Exactly nine docs/ai/AI_UP_G0_R2_* files; protected source/test/config/schema/registry/DB/research/Trust/AUTHZ/environment untouched |
| 7 Invariants | Core school facts authoritative; AI advisory; Trust post-fact; self-declared skills separate from finalized Electronic Profile. Inherited profile mismatch reported, not corrected |
| 8 Plan | Three executable G1 task definitions with exact allowlists/tests/stop gates; SEQUENTIAL_REQUIRED; no G1 implementation |
| 9 Mutation gate | Documentation-only writes allowed. CODE_ALLOWED for source execution in THIS G0 = NO. Discovery READY for bounded future G1 tasks with their own preflight |

Checklist details: Git destructive/bulk staging commands prohibited; surgical nine-path staging only. Current privacy/IDOR controls are **not** asserted to pass: source gaps are known and scoped to SEC. No external content/on-chain mutation in this task. Targeted future tests are proposed in G1_PLAN. Template-wide `tests/run_all.php` execution is deliberately not selected: user explicitly forbids runtime/provider tests in G0, and aggregate/provider-capable suites cannot support a zero-call claim. ALL_IMPLEMENTATION_CHECKS_SATISFIED = NO for current product; DOCUMENTATION_GATE = YES. Ready for source mutation in the final task template means sufficient discovery for future bounded G1, not permission to implement within G0.

Loaded core skill paths: `.agent/core/repository-safety/SKILL.md`, `source-of-truth/SKILL.md`, `business-invariants/SKILL.md`, `clean-architecture/SKILL.md`, `testing-evidence/SKILL.md`, `security-privacy/SKILL.md`, `execution-reporting/SKILL.md` (all under `.agent/core/`). Domain: `.agent/domain/academic-intelligence/SKILL.md`, `academic-core/SKILL.md`, `research-integrity/SKILL.md`, `personal-profile/SKILL.md`, `electronic-profile/SKILL.md`. Engineering: `.agent/engineering/ai-ml/SKILL.md`, `php-backend/SKILL.md`, `database-schema/SKILL.md`, `qa-regression/SKILL.md`, `ui-ux/SKILL.md`.

Relevant governance/schema/template sources inspected include `AGENTS.md`, `.agent/README.md`, `.agent/templates/PRE_CODE_CHECKLIST.md`, `docs/governance/AUTHORITY_REGISTRY.md`, Gemini/baseline planning and reconciliation documents, `docs/planning/evidence/base003c/live_schema_v2.json`, `current_schema.sql`, and canonicalizer source. Old skill/provider examples for OmniRoute/E5/generation do not override the explicit GEMINI_EMBEDDING_ONLY product policy. Historical E5 research remains preserved. No source invariant is waived by this documentation gate.

## Complete inventory and product flows

Inventory unit = named component, not live call/process/model/file count. Source-wired ACTIVE does not prove runtime success. Seventy-seven catalog components; fifty-four provider/vector-related paths: ACTIVE_PRODUCT21, ACTIVE_LEGACY7, IMPLEMENTED_NOT_WIRED7, TEST_ONLY16, DISABLED1, UNREACHABLE2, UNKNOWN0. Disabled/unreachable combined3. TEST_ONLY denotes purpose, not automatically safe HTTP isolation. Full tracked-text search: 7,324 keyword locations in886 files, vector-column/caller follow-up; 1,499 tracked entries and1,496 regular files hashed.

All required flows A–L are traced in INVENTORY: student SQL topic search; legacy topic and lecturer suggestions; lecturer student suggestions; topic/skill vector writes; generative topic analysis; outline submit/rescan; B2B Talent Hunter; unwired AI04 rules; absent AI05. Each distinguishes actor, server guard, candidate SQL scope, payload, provider/vector storage, ranking/output and failure.

| Lane | Implemented | Product wired | Tested/certified at this gate | Actual mechanism |
|---|---|---|---|---|
| AI02 | YES | NO | NOT_RUN / no current Gemini cert | Authorized BM25/TF-IDF; semantic and hybrid always fall back to lexical |
| AI03 | YES | NO | NOT_RUN / no current integrated cert | Typed constraints,0.5/0.35/0.15 design weights, preserved SELF_DECLARED skills |
| AIMatchMaker | YES | ACTIVE_LEGACY | NOT_RUN | Dense/keyword heuristics, arbitrary fallback and fake scores |
| AI04 | YES | NO | NOT_RUN / NOT_CERTIFIED | Local deterministic progress/health rules, not prediction or embeddings |
| AI05 | NO in approved base | NO | NOT_CERTIFIED | Registry-only candidate; existing analytics page is not AI05 |
| Modular Gemini/Qdrant | YES | NO | NOT_RUN / NOT_CERTIFIED | Gemini adapter/source contract differs from active legacy AiService |
| Enterprise talent | YES | YES legacy | NOT_RUN | Local stored-vector cosine, pseudo-map writer, constant trust scaling |

Student topics page uses SQL LIKE. A class named RetrieveRelevantTopics does not prove product retrieval wiring. New AI02 SQL source filters before lexical corpus/ranking and denies enterprise/IT roles; legacy query embedding occurs before candidate SQL and inherited cache visibility is incomplete. New AI03 lecturer student relationship scope is not fully established by its role allowance. “Test exists” is never a PASS.

## Provider and Gemini contract decisions

Operator target = **GEMINI_EMBEDDING_ONLY**. Allowed local support: BM25, TF-IDF, cosine, deterministic hybrid/rules/constraints/templates. Forbidden target product alternatives: generation, OmniRoute/other remote inference, E5 product fallback and mock/pseudo outside fixtures.

Connection representation YES; source/default route DIRECT_GOOGLE; credential architecture known (env loader/private env references) without reading key values. No real inference attempted. Base URL/provider overrides remain configurable; live deployment route is not certified.

Intended product model resolved from modular DEFAULT_MODEL/bridge/model-specific research: **models/gemini-embedding-2**. Existing contract = MISMATCH; drift YES. `.env.example` names generation Flash and retired text-embedding-004; AiService ignores the separate embedding model and shares GEMINI_MODEL with generation, defaulting to Gemini-001. Modular default768 lacks typed retrieval instructions/finite/norm verification and uses deprecated output dimensionality placement. This is sufficient to define remediation; do not assume a working endpoint from a connected key.

Google primary documentation, checked2026-10-06: [embedding guide](https://ai.google.dev/gemini-api/docs/embeddings), [API request contract](https://ai.google.dev/api/embeddings), [model lifecycle](https://ai.google.dev/gemini-api/docs/deprecations), [troubleshooting](https://ai.google.dev/gemini-api/docs/troubleshooting), [quota scope](https://ai.google.dev/gemini-api/docs/rate-limits), [processing terms](https://ai.google.dev/gemini-api/terms). Exact request/dimension/query-document/lifecycle/retry/privacy comparisons are in GEMINI_CONTRACT_AUDIT. No prices, quota capacity or account billing tier were inferred.

OmniRoute = REACHABLE_BY_CONFIG. Mock = ACTIVE_PRODUCT/config-capable; default absent-key modular mock not isolated to tests. Pseudo-vector = ACTIVE_PRODUCT in enterprise topic CRUD, plus guarded historical/demo writers. Gemini generative = ACTIVE_PRODUCT: topic analysis and outline report. Five named generation helpers/caller paths, two active product dependencies. Embedding-only-compatible NO; full RAG NO. No invalid active RAG claim identified. Other providers only via legacy configurable OpenAI-compatible gateway; no additional independent direct client found.

## Core submission and inherited business boundaries

AI can block SubmitOutline = YES. Policy = **ACCIDENTALLY_MANDATORY** external dependency. AiService initialization, missing/malformed embedding or required generated report failure can reject a valid upload before transaction and delete its file. AI inside Core transaction = NO; rescan also performs scan before transaction and only commits after success. Mandatory local hash/duplicate/file/registration checks remain valid and must be preserved; no evidence proves Google availability is an official integrity requirement. FAIL task separates vendor advisory unavailability from academic outcomes without inventing clean/pass/approval.

Inherited mismatch: `src/student/profile.php:17` calls getElectronicAcademicProfile and displays that record; there is no current personal skill-save/embedding flow on this page. This conflicts with intended separation. G0 reports it and protects the file; no inferred personal-profile implementation or Electronic Profile rewrite. A separate later scope is required if restoring that boundary, not part of G1 provider work.

## Security, privacy and enterprise findings

Payload inventory COMPLETE:9 PARTIAL_PROJECTION,14 UNMINIMIZED potential dispatch flows,0 full-object-then-redact actual provider paths. Static diagnostic literals distinguished from user content. PII potentially transmitted YES from unrestricted/regex-only free text; no live PII disclosure is asserted. Proposed field allowlist = PROPOSED_NOT_APPROVED; field categories and actor/purpose gates documented separately.

VIEW_PERMISSION != CLOUD_PROCESSING_PERMISSION. Current external-processing authority for user/academic records = NOT_FOUND; proposed policy work is PENDING, not consent. This is a known SEC input, not a reason to repeat discovery. G0 can READY while activation remains blocked. Safe refusal is mandatory until formally resolved; privacy policy cannot be created by an inferred view role.

Product authorization MIXED: server session roles exist, but some caller-supplied resource IDs escape resource/candidate guards. AI02 BM25 preauthorization YES; global embedding/Gemini preauthorization MIXED. B2B mapping PARTIAL, ownership PARTIAL, candidate visibility NOT_FOUND, IDOR risk YES. enterprises has no canonical users relation; ID/email convention is not binding proof. Talent query/invites need ownership/share gates. Enterprise trust scaling is constant for all candidates and does not improve ordering when positive; it scales thresholds/ties, not personalized ranking. No new Gemini call is made by current Talent Hunter.

## Vectors, schema and claims

Active product storage MYSQL_ONLY; Qdrant IMPLEMENTED_NOT_WIRED. Source represents384/768, unpinned/provider3072 dimension,10-number and associative fixtures. Provenance PARTIAL overall, absent for most active SQL arrays; mixed-vector risk YES. Content/policy cache invalidation incomplete. Canonical fields support a derived envelope/off-Core store; **Core migration for bounded Gemini embeddings = NO**. Optional metadata table does not exist and save can report success without persistence.

Future conditional schema-required capabilities: normalized durable account-enterprise binding, per-subject revocable consent/history, formal academic-period relation if existing round/date scope cannot satisfy the specified meaning. No DDL was written; application-level safe refusal is sufficient now. Missing source-used columns max_thesis_slots / skills.name / skill_requirements and feedback_text are catalogued, not added to schema.

Claim ledger: **22 misleading/unsupported issue clusters;8 unsupported percentage clusters**. Floors50–99, topic-id scores, default95%, GPA semantic substitute, scaled talent cosine,40% gain, cosine plagiarism% and trust engagement% are not calibrated research results. RLHF is actually fixed feedback offset. Engine/online and vector-success labels do not track actual contract/state. No invalid active RAG claim found; RAG is not implemented. AI04/AI05 prediction/period/certification claims are unsupported for this base. LABEL is required.

## Research boundary and next gate

Historical E5 = PRESERVED: multilingual-e5-small, pinned revisionfd1525a9fd15316a2d503bf26ab031a61d056e98, dimension384, mean pooling/L2, typed query:/passage:, REAL_LOCAL_MODEL strict artifact/runtime contract. Current experiment runner is E5-bound; Gemini model/dimension/task/instruction/provenance do not match, even where both use normalized cosine. No runner/dataset changes or certification transfer. Gemini research NOT_CERTIFIED; effectiveness NOT_MEASURED. No Gemini>E5/BM25 or hybrid-effectiveness conclusion.

G1 tasks READY: SEC, FAIL, LABEL. **SEQUENTIAL_REQUIRED: SEC → FAIL → LABEL → independent G1-F1 → AI-UP-EMB-01 after remaining gates.** Overlapping source paths rule out independent parallel patches. EMB remains NOT_READY until security/labels/fail-safe PASS independently, processing permission resolved, typed Gemini contract agreed, old-vector isolation/invalidation implemented and exact candidate provenance established. STOP after this documentation task.

## Deliverables and preservation checks

Exactly nine files:

1. AI_UP_G0_R2_REPORT.md — this decision, preflight and closure.
2. AI_UP_G0_R2_INVENTORY.md — complete catalog, callers and A–L flow traces.
3. AI_UP_G0_R2_PROVIDER_MAP.md — topology and legacy reachability.
4. AI_UP_G0_R2_GEMINI_CONTRACT_AUDIT.md — official/source contract comparison.
5. AI_UP_G0_R2_AIMATCHMAKER_AUDIT.md — rankings, feedback, GPA, eligibility and skill provenance.
6. AI_UP_G0_R2_PAYLOAD_ALLOWLIST.md — actual categories, proposed projections and separate permissions.
7. AI_UP_G0_R2_VECTOR_PROVENANCE.md — stores, writers, mixed-vector and schema capability.
8. AI_UP_G0_R2_CLAIM_AUDIT.md — counted claim ledger and truthful replacement scope.
9. AI_UP_G0_R2_G1_PLAN.md — exact task allowlists, tests, DoD, stop conditions and overlap ordering.

External audit metadata: `/home/ducph/Projects/evidence_AI_UP_G0_R2/`: preflight.json, approved_base_hashes.json, keyword_locations.json (locations/terms only), component_inventory.json, counts.json, schema_metadata_check.json, claim_ledger.json, main_worktree_status_before.txt, and final verification.json. No raw provider payload or credential in this evidence. Initial read-only canonicalizer import accidentally created one bytecode cache; only that exact generated .pyc and its empty parent were removed, with clean status verified. It was not a repository cleanup or tracked source mutation.

Final verification must assert all1,496 initial file hashes unchanged, canonical metadata unchanged, nine-path commit only, parent exactly approved base, audited worktree clean after commit and unrelated main checkout status byte-identical. Source-reference and whitespace checks are documentation validation, not runtime test/certification. No production-ready claim is made. The exact commit and check results are in the final execution response / verification.json.

## Loaded skill fingerprints at approved base

| Source | SHA256 |
|---|---|
| `.agent/core/repository-safety/SKILL.md` | `2b445b52f1b46098cbcf6415c676379be886484330ebfff2dddc9be5ad1fd6b2` |
| `.agent/core/source-of-truth/SKILL.md` | `11b50a2c5178ac4cdd46e6907c93b9b1ffcd2d4cb1bb572a074efdb3098c1fc8` |
| `.agent/core/business-invariants/SKILL.md` | `a30074831ef2e1e28533fce5c0fef62ee7dfa41863c609e50544a52650e2ec81` |
| `.agent/core/clean-architecture/SKILL.md` | `d300b513743f53e882e3bc52b26caebf641404b8638a6a1489561825a7570e18` |
| `.agent/core/testing-evidence/SKILL.md` | `cc0d25d3da4679a7363485138c027e6d8edacbbf77fb58ad63a21d2845ba2a36` |
| `.agent/core/security-privacy/SKILL.md` | `6c37c65fb5a9902351e98158d39cf5c61450fac3353a63424fd885cce91c46bd` |
| `.agent/core/execution-reporting/SKILL.md` | `9718dd97211f4680e5098b95501ce648620e616f934bce7441ee2761aad5a066` |
| `.agent/domain/academic-intelligence/SKILL.md` | `a25753187c6e471d87ca96d93c0b9426b685ffb1170ca86d6a854bddf1c6d0f6` |
| `.agent/domain/academic-core/SKILL.md` | `f4cc3b54b59311922cdddec7324966024c630da196567a4319d104d7315dc519` |
| `.agent/domain/research-integrity/SKILL.md` | `b44571320a200c8d96c46898bab91227fd1dc4adbf0062ecdbdd594742ace98c` |
| `.agent/domain/personal-profile/SKILL.md` | `b27c0547a59f56b186c7b21405fc38997669d317c2b47aba03c50c58e887845e` |
| `.agent/domain/electronic-profile/SKILL.md` | `daa38c2c35db53e0bf7c3b7895cbe49bbafbd793ef31f4ea38b4fa58b5b80cef` |
| `.agent/engineering/ai-ml/SKILL.md` | `534bd4ea35c8331f431aefd6d6069fd9b5d3b48c022a15eb4c6226d6906e3f67` |
| `.agent/engineering/php-backend/SKILL.md` | `ca6ac3ac04bf26bfc1d6a1be9cba5e91670e6e1c980707ae7d36f55998c4ec8a` |
| `.agent/engineering/database-schema/SKILL.md` | `41e576e2d49360a8934bb77fb21a3bcacea319be74135e53067330c4fb20ac05` |
| `.agent/engineering/qa-regression/SKILL.md` | `1bad658d3cd176e7126943c7feb43dcbbfe9c6139dd658b210184c47b6c25209` |
| `.agent/engineering/ui-ux/SKILL.md` | `130bfec6d1d06189196a67175701bdf7cd9ca449bf047b7b62a1006fc52766ca` |

## G0 Definition of Done evidence map

| Required item | Evidence / result |
|---|---|
| 1 Approved base | Preflight0b verified |
| 2–3 Complete inventory / active vs legacy | INVENTORY77 components /54 provider paths; statuses separated |
| 4–6 Gemini structure / official contract / legacy reachability | PROVIDER_MAP + GEMINI_CONTRACT_AUDIT; current drift and switches proven |
| 7–8 AI02 / AI03 | Source callers, SQL filters, scoring and absent product wiring verified |
| 9 AIMatchMaker | AIMATCHMAKER_AUDIT exact fallback/GPA/feedback/clamps |
| 10–11 AI04 / AI05 | AI04 rules unwired; AI05 absent in exact base |
| 12 Generative | Five ledger paths /two active dependencies |
| 13 SubmitOutline | Pre-transaction external coupling / failure deletion traced |
| 14–16 Payload / proposed allowlist / processing right | PAYLOAD_ALLOWLIST;0 full-object paths,14 unminimized, permission NOT_FOUND |
| 17–19 Store / dimensions / mixed risk | VECTOR_PROVENANCE; active MySQL, modular Qdrant, mixed YES |
| 20–21 AUTHZ / B2B | Server roles vs incomplete resource/share/binding guards explicitly distinguished |
| 22 Claims | CLAIM_AUDIT22 actionable clusters /8 percentage clusters |
| 23 Schema | Canonical digest verified; no DDL needed for bounded derived Gemini; conditional future needs |
| 24 G1 bounded scopes | G1_PLAN exact writable/protected paths, tests, stops and SEC→FAIL→LABEL |
| 25 Source unchanged | All1,496 original regular-file hashes match; staged commit allowlist nine docs only |
| 26 Provider calls zero | No inference/runtime/DB/provider-capable test execution in this task |
