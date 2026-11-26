# AI-UP-G0-R2 — Complete component and caller inventory

Audit date: 2026-10-06 (Asia/Saigon). Approved source base: `0b462efefa0274fb2149c03719cb2cb419b83169`.
Audit root: `/home/ducph/Projects/Smart-Thesis-ai-secret-remediation-h1`; branch: `codex/ai-up-g0-r2`.
Evidence classes: SOURCE_VERIFIED, OFFICIAL_PROVIDER_DOC, OPERATOR_DECISION, SOURCE_INFERENCE, PROPOSED. No provider inference, DB query, runtime test or certification was performed.
Source references below are paths and one-based lines in this exact base. All application source, tests, schema, runner, DATA-R, Trust, AUTHZ and private environment remain unchanged.

## Counting and completeness

One row is one named component (not one process, successful call, model, or HTTP request). `provider path = YES` includes transports, embedding/vector-producing helpers, vector consumers and their direct product/research entry points. Pure lexical/health/authorization utilities are catalogued separately with `NO`. ACTIVE means source-wired and reachable under its guards; it does not prove a current live deployment or successful provider call. TEST_ONLY means fixture/research purpose, not proof of HTTP isolation. Deprecated components are separate from disabled/unreachable counts.

Full approved tracked text scan: 7,324 keyword locations in 886 files; 1,499 tracked entries, 1,496 regular files hashed. Binary/submodule entries are separately recorded. Search manifest includes every task-required term; references in reports, schemas, fixtures and incidental cryptographic SHA code were distinguished from AI dispatchers. Vector-column search additionally finds generators with no embedding keyword. Scan evidence: `/home/ducph/Projects/evidence_AI_UP_G0_R2/keyword_locations.json` and `component_inventory.json` (no raw user data or credential values).

AI provider paths: **54**. ACTIVE_LEGACY=7, ACTIVE_PRODUCT=21, DISABLED=1, IMPLEMENTED_NOT_WIRED=7, TEST_ONLY=16, UNREACHABLE=2. Unknown provider components: **0**. Inventory complete for the approved tracked base: **YES**. Runtime effective private configuration and actual DB vector contents remain intentionally unverified; these are evidence limits, not unclassified code.

| ID | Component | Source | Status | Provider path | Caller/guard/mechanism |
|---|---|---|---|---|---|
| C01 | AiService | `src/includes/AiService.php:21` | ACTIVE_LEGACY | YES | Product callers use configurable Gemini/OmniRoute/mock; shared model variable; no embedding provenance. |
| C02 | AIMatchMaker | `src/services/AIMatchMaker.php:23` | ACTIVE_LEGACY | YES | Reached by student pages/API/cache; heuristic and vector blend; forced 50-99 scores. |
| C03 | Talent Hunter service | `src/services/AITalentHunterService.php:25` | ACTIVE_LEGACY | YES | Reached by enterprise pages; MySQL cosine only, no remote invocation. |
| C04 | B2B mock vector writer | `src/controllers/EnterpriseTopicController.php:44` | ACTIVE_LEGACY | YES | Product create/update writes associative skill-key vectors, not Gemini. |
| C05 | Gemini adapter | `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php:102` | IMPLEMENTED_NOT_WIRED | YES | Module bridge/test callers only; explicit remote and SHA simulation modes. |
| C06 | E5 adapter | `src/modules/Intelligence/Infrastructure/Adapter/LocalEmbeddingAdapter.php:109` | IMPLEMENTED_NOT_WIRED | YES | No product caller; used by local research runner/fixtures; historical research retained. |
| C07 | Qdrant adapter | `src/modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php:49` | IMPLEMENTED_NOT_WIRED | YES | Intelligence bridge and research/test use; no current product route. |
| C08 | Default semantic provider | `src/modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php:28` | DISABLED | YES | Always unavailable and returns null; hardcoded historical billing narrative, no current probe. |
| C09 | Intelligence bridge | `src/modules/Intelligence/Presentation/IntelligenceBridge.php:110` | IMPLEMENTED_NOT_WIRED | YES | No UI/API caller; missing key automatically chooses mock. |
| C10 | Semantic similarity/indexing | `src/modules/Intelligence/Application/SemanticSimilarityService.php:34` | IMPLEMENTED_NOT_WIRED | YES | Embedding + Qdrant; no actor scope or redaction in API; not AI02. |
| C11 | Supervisor recommendation | `src/modules/Intelligence/Application/SupervisorRecommendationService.php:45` | IMPLEMENTED_NOT_WIRED | YES | Embeds proposal and lecturer skills; quota/department ranking; no product caller. |
| C12 | AI02 bridge | `src/modules/Intelligence/Presentation/TopicRetrievalBridge.php:25` | IMPLEMENTED_NOT_WIRED | NO | No product caller; BM25/TF-IDF dependencies with inert semantic port. |
| C13 | AI02 retrieval | `src/modules/Intelligence/Application/RetrieveRelevantTopics.php:69` | IMPLEMENTED_NOT_WIRED | NO | Pre-authorized corpus; all nonlexical requests degrade to BM25. |
| C14 | AI02 SQL scope | `src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php:37` | IMPLEMENTED_NOT_WIRED | NO | Student/lecturer/academic staff scope; enterprise and IT admin fail closed. |
| C15 | BM25 index | `src/modules/Intelligence/Infrastructure/Lexical/Bm25TopicSearchIndex.php:1` | IMPLEMENTED_NOT_WIRED | NO | Scoped corpus statistics consumed through AI02, local deterministic lexical ranking. |
| C16 | TF-IDF index | `src/modules/Intelligence/Infrastructure/Lexical/TfIdfTopicSearchIndex.php:1` | IMPLEMENTED_NOT_WIRED | NO | Local lexical cosine consumed through AI02. |
| C17 | AI03 bridge | `src/modules/Intelligence/Presentation/TopicRecommendationBridge.php:26` | IMPLEMENTED_NOT_WIRED | NO | No product UI/API caller; uses newer AI02, not AIMatchMaker. |
| C18 | AI03 recommendation | `src/modules/Intelligence/Application/RecommendTopicsForStudent.php:55` | IMPLEMENTED_NOT_WIRED | NO | Authorization binding, eligibility, slot/registration constraints, declared heuristic weights. |
| C19 | AI03 constraint source | `src/modules/Intelligence/Infrastructure/Persistence/SqlStudentConstraintSource.php:1` | IMPLEMENTED_NOT_WIRED | NO | SQL self-declared skills and academic constraints, no remote API. |
| C20 | AI04 bridge | `src/modules/Intelligence/Presentation/ProjectHealthBridge.php:20` | IMPLEMENTED_NOT_WIRED | NO | No product caller. |
| C21 | AI04 health rules | `src/modules/Intelligence/Application/AnalyzeProjectHealth.php:57` | IMPLEMENTED_NOT_WIRED | NO | Deterministic progress/feedback/completeness heuristics, not predictive embedding/model. |
| C22 | AI04 SQL source | `src/modules/Intelligence/Infrastructure/Persistence/SqlProjectHealthSource.php:232` | IMPLEMENTED_NOT_WIRED | NO | Track relationships checked; enterprise mapping uses ID-or-email fallback. |
| C23 | Module metadata repository | `src/modules/Intelligence/Infrastructure/Adapter/SqlRecommendationRepository.php:110` | IMPLEMENTED_NOT_WIRED | YES | Absent metadata table returns true without persistence; lecturer/topic projections reference absent columns. |
| C24 | Module telemetry | `src/modules/Intelligence/Infrastructure/Adapter/SqlTelemetryAdapter.php:35` | IMPLEMENTED_NOT_WIRED | NO | Optional SQL/in-memory telemetry; not permanent evidence of provider execution. |
| C25 | Vector value object | `src/modules/Intelligence/Domain/Model/EmbeddingVector.php:53` | IMPLEMENTED_NOT_WIRED | NO | Checks dimension equality, not model/provider identity or finite values. |
| C26 | Redaction utility | `src/services/DataRedactionService.php:22` | ACTIVE_LEGACY | NO | Regex masks selected patterns; securePayload unused in actual provider callers. |
| C27 | Privacy regex helper | `src/includes/helpers/PrivacyHelper.php:17` | ACTIVE_LEGACY | NO | Email/prefixed IDs/phone/CCCD patterns; no general person-name detection. |
| C28 | Student topics UI | `src/student/topics.php:69` | ACTIVE_PRODUCT | YES | Search SQL LIKE; source=ai invokes AIMatchMaker, not AI02. |
| C29 | Student recommendation UI | `src/student/recommendations.php:263` | ACTIVE_PRODUCT | YES | Fetches api/ai_suggest.php; misleading percent and missing-score 95 fallback. |
| C30 | Student suggestion API | `src/api/ai_suggest.php:18` | ACTIVE_PRODUCT | YES | Session student + POST/CSRF/size/rate checks; query redacted; no cloud-processing grant. |
| C31 | Suggestion cache | `src/ajax/get_ai_suggestions.php:21` | ACTIVE_PRODUCT | YES | 24h MySQL cache; no fresh topic visibility filter on hit. |
| C32 | Lecturer student recommendation | `src/lecturer/recommendations.php:38` | ACTIVE_PRODUCT | YES | All eligible active unassigned students; stored vectors; GPA fallback, no sharing scope. |
| C33 | Lecturer expertise update | `src/lecturer/profile.php:35` | ACTIVE_PRODUCT | YES | Own profile persisted first; optional embedding afterward; stale vector not invalidated on outage. |
| C34 | Lecturer topic creation page | `src/lecturer/add_topic.php:41` | ACTIVE_PRODUCT | YES | Core topic saved first; optional remote embedding; success label overstates embedding completion. |
| C35 | Lecturer topics page | `src/lecturer/topics.php:23` | ACTIVE_PRODUCT | YES | Remote embedding before TopicBridge business validation; caught Throwable. |
| C36 | Topic approval vector update | `src/admin/approve_topics.php:33` | ACTIVE_PRODUCT | YES | Approved Core transition first; remote field projection + redaction afterward. |
| C37 | Admin batch vectors | `src/admin/generate_vectors.php:16` | ACTIVE_PRODUCT | YES | POST/CSRF and admin/IT role; global corpus, no redaction/cloud grant. |
| C38 | Topic analysis API | `src/api/admin/analyze_topic.php:10` | ACTIVE_PRODUCT | YES | Generative legacy, role/CSRF but includes IT admin and no per-topic scope. |
| C39 | Integrity dashboard | `src/admin/integrity_check.php:73` | ACTIVE_PRODUCT | YES | Rescan API caller; static Gemini 1.5 PRO/online labels unrelated to transport. |
| C40 | Integrity rescan API | `src/api/ai_integrity_scan.php:12` | ACTIVE_PRODUCT | YES | Session roles and resource ID -> RescanOutline; IT admin broadly allowed. |
| C41 | Outline upload API | `src/api/submit_outline_ajax.php:11` | ACTIVE_PRODUCT | YES | Session student + CSRF -> SubmissionBridge. |
| C42 | Outline submission | `src/modules/Submission/Application/SubmitOutline.php:110` | ACTIVE_PRODUCT | YES | Provider-dependent scan before transaction; failure deletes stored upload and returns failure. |
| C43 | Outline scan | `src/modules/Submission/Infrastructure/OutlineIntegrityScan.php:46` | ACTIVE_PRODUCT | YES | Requires embedding and generative report after local duplicate hash check. |
| C44 | Scanner adapter | `src/modules/Submission/Infrastructure/IntegrityScannerAdapter.php:31` | ACTIVE_PRODUCT | YES | Constructs AiService; converts provider failures to INTEGRITY_FAILED. |
| C45 | Outline rescan | `src/modules/Submission/Application/RescanOutline.php:22` | ACTIVE_PRODUCT | YES | Session-derived role check; scan before transaction; preserves prior result on failure. |
| C46 | Talent Hunter UI | `src/enterprise/talent-hunter.php:43` | ACTIVE_PRODUCT | YES | Client topic ID reaches service without ownership check; client invite recipient insufficiently scoped. |
| C47 | Enterprise dashboard | `src/enterprise/dashboard.php:12` | ACTIVE_PRODUCT | YES | Assumes session user ID equals enterprise PK; shows talent score and static 40% gain. |
| C48 | Enterprise topic API | `src/api/enterprise/topics.php:24` | ACTIVE_PRODUCT | YES | Session enterprise ID assumption; own update/delete filters; mock vector writer. |
| C49 | Enterprise applications UI | `src/enterprise/applications.php:54` | ACTIVE_PRODUCT | NO | Application-linked read scope; raw vector exposed as skills; POST processApplication lacks owner input. |
| C50 | Feedback API | `src/api/submit_ai_feedback.php:24` | ACTIVE_PRODUCT | NO | Client topic ID not scoped; writes feedback_text absent in canonical table. |
| C51 | Retired outline service | `src/services/IntegrityService.php:44` | DEPRECATED | NO | Outline entry always throws; code scanner compatibility remains, no cloud AI. |
| C52 | CLI reindexer | `src/scripts/reindex_vectors.php:31` | ACTIVE_LEGACY | YES | Manual maintenance, raw student/class/skills + topic/expertise text; no product HTTP access. |
| C53 | CLI batch vectorizer | `src/scratch/batch_vectorize.php:26` | ACTIVE_LEGACY | YES | Manual maintenance writes capability/topics/B2B vectors; raw text and no redaction. |
| C54 | CLI provider diagnostic | `src/scripts/defense_healthcheck.php:30` | ACTIVE_LEGACY | YES | Static connection text invokes AiService; explicitly not executed here. |
| C55 | Core demo seed | `src/config/seed.php:18` | TEST_ONLY | YES | CLI + destructive DB guard; random 768 vector fixture, not semantic evidence. |
| C56 | Pro demo seed | `src/dev_tools/scripts/generate_pro_demo_data.php:4` | TEST_ONLY | YES | Destructive DB guard and denied directory; stores demo vectors/academic fixture rows. |
| C57 | Massive seed | `src/scripts/massive_seeder.php:68` | TEST_ONLY | YES | CLI + destructive DB guard; random 384 embeddings and 10-value capability arrays. |
| C58 | Old vector fixer | `src/scripts/fix_all_vectors.php:8` | UNREACHABLE | YES | CLI-only hardcoded Windows DB include cannot resolve in audited WSL deployment. |
| C59 | Old B2B vector initializer | `src/scripts/init_demo_vectors.php:8` | UNREACHABLE | YES | Same hardcoded Windows include; random 768 arrays. |
| C60 | Profile demo filler | `src/scripts/populate_demo_data.php:63` | TEST_ONLY | YES | CLI fixture intent; no destructive guard, writes random 768 arrays to shared columns if invoked. |
| C61 | SQL seed generator | `src/scripts/generate_seed.py:98` | TEST_ONLY | YES | File writer, skill-key maps and random suggestion scores; not Gemini. |
| C62 | Old mock SQL generator | `src/scripts/mock_data_generator.py:163` | UNREACHABLE | NO | Hardcoded Windows output path; fixture scores, no embedding inference. |
| C63 | Vector diagnostic | `src/scripts/check_vectors.php:9` | ACTIVE_LEGACY | NO | Read-only vector counts; denied scripts directory, no provider inference. |
| C64 | Demo academic seed | `src/scripts/seed_demo_data.php:41` | TEST_ONLY | NO | CLI + destructive guard; feedback fixture, no model execution. |
| C65 | Benchmark API fixture | `src/api/ai_suggest_bench.php:2` | TEST_ONLY | YES | Explicit PHP_SAPI CLI gate before fake session and AIMatchMaker. |
| C66 | Minimal benchmark fixture | `src/api/bench_endpoint.php:2` | TEST_ONLY | YES | Explicit CLI gate before fixed actor and AIMatchMaker. |
| C67 | CLI recommendation benchmark | `src/scripts/bench_api.php:3` | TEST_ONLY | YES | Explicit CLI gate; redacted query + active legacy service. |
| C68 | Historical Gemini live benchmark | `src/modules/Intelligence/Tests/benchmark_gemini_live.php:35` | TEST_ONLY | YES | Research caller intent; missing CLI guard and nested Tests not denied by root rule: config-reachable exposure. |
| C69 | Retrieval benchmark suite | `src/modules/Intelligence/Tests/benchmark_retrieval_suite.php:382` | TEST_ONLY | YES | Research sidecar or explicit SHA mock; no current product caller. |
| C70 | Supervisor benchmark suite | `src/modules/Intelligence/Tests/benchmark_recommendation_suite.php:232` | TEST_ONLY | YES | Explicit mock adapter, research constraints. |
| C71 | Telemetry benchmark suite | `src/modules/Intelligence/Tests/benchmark_telemetry_cost_suite.php:49` | TEST_ONLY | YES | Explicit mock adapter, research telemetry. |
| C72 | Python E5 sidecar | `docker/embedding/app.py:123` | TEST_ONLY | YES | Research runtime, local-files-only real model loader, CPU mean/L2. |
| C73 | Local embedding verifier | `scripts/ai/verify_real_local_embedding.py:110` | TEST_ONLY | YES | Research local-provider proof utility; not run. |
| C74 | Certified research client | `tools/experiments/CertifiedEmbeddingClient.php:47` | TEST_ONLY | YES | Local-only endpoint/model/revision/384/provenance contract; cannot accept Gemini. |
| C75 | Experiment runner | `tools/experiments/retrieval_runner.php:206` | TEST_ONLY | YES | Local E5 semantic/hybrid modes; historical evidence preserved. |
| C76 | Environment loader | `src/config/env.php:18` | ACTIVE_PRODUCT | NO | Reads src/.env plus process/$_ENV; credentials never copied into audit. |
| C77 | Faculty analytics page | `src/admin/analytics.php:8` | ACTIVE_LEGACY | NO | SQL descriptive aggregates, static period label/mean score; not absent AI05 implementation. |

## Supporting ports, models, tests and historical documents

Domain ports/read models under `src/modules/Intelligence/Domain/` belong to the corresponding unwired AI02/03/04/module components above; they do not dispatch providers. Topic/Submission domain models and SQL repositories persist existing derived-vector columns and are ACTIVE_PRODUCT consumers, not new inference providers. No added authority follows from their presence.

Provider-related `src/tests/test_ai01_provider_provenance.php`, `test_ai02_authorized_retrieval.php`, `test_ai03_recommendation_constraints.php`, `test_ai04_project_health.php`, `test_ai_service_connector.php`, `test_m82_intelligence_boundaries.php`, `test_m83_retrieval_benchmarks.php`, `test_m84_recommendation_constraints.php`, `test_m86_telemetry_cost.php`, `test_failure_independence.php`, `test_privacy.php`, `test_submission_module.php`, and research adversarial/runner contract/authorization tests are TEST_ONLY. Test source existence is not a current test PASS; the connector suite can call remote providers and must not be run in this G0. Exact files are enumerated in the scan manifest, without inferring status from filenames alone: mocks, injected ports and test harness call chains were inspected.

Historical E5 evidence and researcher manifests are HISTORICAL_RESEARCH_VALID; older e5-base prose is not the certified small/384 contract. Cryptographic SHA use in Trust remains post-fact provenance, not a pseudo embedding. No additional standalone remote AI client was found; OpenAI/Claude/Qwen/DeepSeek names in AiService are gateway model labels, not verified direct clients. Google Drive/Core API/TSA are non-AI services and not counted as AI providers.

AI05 registry references a different candidate. No FacultyStrategic/FacultyAnalytics/AnalyzeFaculty implementation or independent AI05 test exists in the approved tracked base. `src/admin/analytics.php` cannot establish AI05 presence or valid period analytics. No baseline reconciliation or historical branch integration was started.

## Product flows A–L

Each chain records actual call order. Missing bridge/application layer is explicitly legacy procedural behavior, not an invented module.

| Flow | Actor → UI/route → controller/application → service/domain → authorization → provider → storage → response |
|---|---|
| A student search | Student → student/topics.php?q=... → procedural SQL LIKE title/lecturer → role/currentUser and eligibility/type filters before SQL → no remote provider → MySQL topics → page results. This is not AI02 BM25. |
| B topic recommendation | Student → student/recommendations.php or topics.php modal → POST api/ai_suggest.php → AIMatchMaker::suggestTopics → student session, CSRF, length/rate; approved/open/unregistered topics after query embedding → configurable AiService or profile-vector fallback → MySQL users/topics/feedback → bounded heuristic percentages. topics.php?source=ai and ajax/get_ai_suggestions.php use empty-query profile/cache branch. |
| C lecturer recommendation | Same student UI → api/ai_suggest.php type=lecturers → AIMatchMaker::suggestLecturers → own student + CSRF; active lecturer/quota selection → optional query embedding BEFORE lecturer SQL → MySQL profile vectors → heuristic scores/assumed TS title. New SupervisorRecommendationService is unwired. |
| D students for lecturer | Lecturer → lecturer/recommendations.php → procedural SQL + AiService::cosineSimilarityMatrix → lecturer session and own topic vectors, but global active/eligible/unassigned student corpus without sharing predicate → no remote call, provider constructor still required → MySQL raw vectors → cosine/GPA score; invites accept client student ID without same-corpus revalidation. |
| E topic vectors | Lecturer add_topic.php → TopicBridge saves Core topic → AiService(getEmbedding, title/description redacted) → topics.description_vector. lecturer/topics.php embeds BEFORE TopicBridge validates creation. Admin approve_topics.php embeds AFTER successful human-authorized TopicBridge approval. B2B api/enterprise/topics.php uses EnterpriseTopicController → associative mock vectors, not Gemini. |
| F profile skills/expertise vectors | Lecturer → lecturer/profile.php POST → self + CSRF → save profile → redacted department/expertise → AiService → users.expertise_vector; outage leaves old vector. Current student/profile.php has NO skills-save/embedding path; it renders ProfileBridge electronic profile, a pre-existing contract discrepancy. Student vector writers are CLI/demo scripts, not a newly verified student-edit pipeline. |
| G topic analysis | Staff → admin UI → POST api/admin/analyze_topic.php → role incl IT + CSRF/size/rate → title/description by ID, regex → AiService::analyzeDocument → Gemini generateContent/OmniRoute chat/mock → response text; no per-topic cloud grant. |
| H outline upload | Student → api/submit_outline_ajax.php → SubmissionBridge → SubmitOutline → self active approved registration + file checks → store upload → IntegrityScannerAdapter → AiService scan → on success lock/revalidate/save pending outline and scan fields → JSON. Cloud outage can reject upload; no AI approval of the outline is legitimate. |
| I outline/rescan | Student-own or staff → admin/integrity_check.php / POST api/ai_integrity_scan.php → SubmissionBridge::rescanOutline → RescanOutline role/resource check → local copy → OutlineIntegrityScan local normalized hash, embedding, stored-vector cosine and generative report → MySQL registration vectors/scan fields only after success → result. Scanning occurs BEFORE beginTransaction, not inside row lock. |
| J enterprise talent | Enterprise → enterprise/dashboard.php or talent-hunter.php?topic_id=... → AITalentHunterService → role only; assumed user=enterprise ID, explicit topic request not owner checked; global active student vector corpus → no new Gemini call → MySQL stored vectors + constant trust multiplier → personal candidate details/percentages, invite mutation. |
| K AI04 | No product UI/route → ProjectHealthBridge → AnalyzeProjectHealth → typed actor, own/supervision/internship scope → SQL activity read model → deterministic health/development rules → response DTO only; no Gemini/vector persistence. Implemented YES, wired NO, current certification NO. |
| L AI05 | No current AI05 bridge/use case/source. Existing admin/analytics.php → role-gated global SQL descriptive aggregates → MySQL → charts plus static semester/mean-score labels. No period predicate and no AI05 certification. Registry-only candidate is not the audited implementation. |

New AI02/AI03/AI04 bridges have no production caller in the approved tracked source; references outside their own module are tests/research. Avoid calling a bridge product integrated merely because its class can be instantiated.
