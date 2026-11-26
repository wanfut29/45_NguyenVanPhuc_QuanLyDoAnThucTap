# AI-CODE-FLOW-01

Pre-code checklist completed before source edits. Branch feature/ai-code-flow-01; clean base 97db309a2c147693374b9f58fff3ace4551b94e7. Manifest and seven mandatory skills loaded; academic-intelligence, academic-core, AI/ML, PHP, schema, QA and UI skills loaded. Source-only trace limited to product topic search/API, AI02/AI03, canonical adapter and topic-vector writer/reader. Canonical SCHEMA-CANON-V2 verified in F2; no columns invented.

Plan: repair fixed official Gemini adapter and typed failure; keep one embedding client/port; finish existing AI02 semantic/hybrid with alpha .5 DESIGN_HEURISTIC; use existing topics.description_vector for bounded provenance envelope and regenerate unknown/legacy vectors; wire existing AI03 and routes/UI; keep generative/legacy paths out; provider/unit and disposable route E2E verification; one synthetic real smoke if server credential exists; exact-path commits only.

Scope: Intelligence embedding/retrieval/recommendation bridges/models, bounded product composition service, existing student topics/API/ajax and admin topic-vector writer, corresponding tests, sanitized env example and this required execution record. Operator explicitly authorized only student_topic_query and topic_embedding with PII-filtered input. Both are now PROCESSING_ALLOWED; eight other embedding/screening capabilities remain pending and three generative capabilities remain denied. API credentials never constitute consent.

Academic Core authoritative, AI advisory, skills SELF_DECLARED, personal profile separate, Trust post-fact. No academic approve/assign/grade/graduation actions. No B2B/Identity/Trust/schema/research/DATA-R changes. Source projections only title/description and validated query, redacted with existing service; no actor fields, grades, session or private notes sent.

UI actor student; task topic search/recommendation; labels advisory relevance and SELF_DECLARED skills, read-only ranking. States available/empty/unavailable/explicit lexical fallback; no AI confidence or accuracy claim.

Verification: provider G01–G10, semantic S01–S08, hybrid H01–H08, recommendations R01–R10, actual existing route/UI E2E with synthetic fixtures; targeted regression. Full unrelated external runner excluded per bounded user task. Stop on unsupported claims, schema changes or weakened authorization.

ALL CHECKS SATISFIED: YES
CODE_ALLOWED: YES (two-capability activation expressly authorized by operator)

Dimension 768: DESIGN_DECISION. Alpha .5: DESIGN_HEURISTIC. Research effectiveness NOT_MEASURED. Official contract: https://ai.google.dev/gemini-api/docs/embeddings (checked 2026-10-06). Embedding 2 uses task instructions in text, not taskType; fixed Google embedContent endpoint and server-side x-goog-api-key.

## Implemented product flow

Existing student/topics.php (query and AI tab), api/ai_suggest.php, ajax/get_ai_suggestions.php and student/recommendations.php now use StudentTopicIntelligence to compose the existing AI02/AI03 use cases. Server identity and existing visibleTopic guards establish the candidate set before query/document embeddings. Client student_id, enterprise_id and role never define that authority. B2B is not an input or dependency.

The only production client is GeminiEmbeddingAdapter behind the existing EmbeddingPortInterface. Dedicated query/document methods use fixed official embedContent with models/gemini-embedding-2, outputDimensionality 768, MODEL_L2_NORMALIZED, no taskType and GEMINI_SEARCH_V1 text instructions. Timeout is 5 seconds/attempt (2 seconds connection), at most two retries for 429/5xx; authentication failures, malformed vectors and transport timeouts fail explicitly. Endpoint override, product mocks and alternate providers are rejected. Test subclasses exist only under tests and test-only auto_prepend configuration. Public HTTP access to tests stays forbidden by unchanged .htaccess.

Each authorized topic projects only redacted title/description. The current student and topic lecturer names are used locally as a redaction dictionary, never as model metadata. Existing regex redaction handles email, phone and student IDs; it is not a universal named-entity detector. No full DB row, GPA, session, identity, private notes or authorization scope is serialized externally. Query text is validated and redacted. Empty product recommendation input uses a fixed neutral Academic thesis topic; server profile skills are never appended to a product Gemini request. SELF_DECLARED skills/expertise are scored locally. No student_skill_embedding permission is opened.

Derived envelopes stay in existing topics.description_vector: provider, model, dimension, format_version, content_hash, provenance and values. Bare legacy 384/768 arrays, unknown models and stale hashes regenerate through the same Gemini client; incompatible vectors never truncate/pad/compare. Conditional cache writes bind the current source title/description; cache write failure leaves Core and ranking intact. Test-double vectors are never persisted as REAL_REMOTE_MODEL. No new DDL, database authority or Qdrant dependency.

BM25 k1.2/b.75 remains unchanged. HYBRID uses alpha .5 over per-query min/max normalized lexical and semantic signals; ties/empty/one-item cases are deterministic and finite. SEMANTIC provider failure returns UNAVAILABLE with no ranking; HYBRID returns explicit actual_mode LEXICAL and GEMINI_UNAVAILABLE. Empty scope never claims semantic inference. Existing AI03 weights/constraints are retained; explanations expose actual retrieval/skill/expertise components. Decimal relevance replaces fake percentages; actionability is reflected in UI, while registration remains under unchanged Academic Core validation. No feedback is called RLHF. Legacy embedding/generative paths remain blocked by their independent policy gates; the admin topic writer uses the same client but batch_embedding still requires separate authorization.

## Fresh verification

| Suite | Passed/total | Evidence |
|---|---:|---|
| Gemini/vector/semantic/hybrid/privacy/policy | 31/31 | Unit test doubles; not real inference |
| Recommendation and existing HTTP routes/UI | 17/17 | Disposable MySQL + PHP; synthetic records |
| H2 enterprise ownership regression | 77/77 | Fail-closed mapping unchanged |
| AI02 authorization/provenance | 20/20 | Three prior assertions updated for the explicitly requested new semantic-unavailable contract; no authorization assertion removed |
| AI03 constraints/recommendations | 24/24 | Existing regression |
| Privacy | 7/7 | Existing regression |
| P0/P1 security | 44/44 | Existing regression |
| Canonicalization/VC | 5/5 | Existing regression |
| Total | 225/225 | No skipped tests counted |

Product E2E E01–E05: 5/5, including authenticated topic query, AI recommendation tab, existing AJAX, canonical-provider assertions and existing recommendations page. Actual UI scripts: 16/16 syntax checks; renderer execution confirms decimal score, escaping and disabled non-actionable CTA. Changed PHP files: 25/25 lint. git diff --check passes.

Real Gemini smoke: NOT_RUN_NO_CREDENTIAL; zero attempts. No server GEMINI_API_KEY was found in the checked process/root/src environment sources and the known product PHP runtime. This is not REAL_REMOTE_MODEL evidence; semantic/hybrid engineering results use explicit TEST_DOUBLE provenance, allowed by the task. All regression containers had network none and no published ports; external requests 0. Synthetic fixtures were removed, owned containers disposed after verification. No DATA-R experiment or effectiveness claim.

Evidence directory: /tmp/ai-code-flow-01-p6x8i9ir (fresh suite outputs, smoke status, integrity, lint, rendered pages and test-only transport trace). Initial failed fixture session-permission attempt is superseded by fresh passing runs. Main status was byte-for-byte identical at pre-commit verification: 423 unrelated dirty items preserved. At the final check, three new unrelated UI status entries appeared in main (src/includes/student_navbar.php, src/assets/css/student-theme.css, src/assets/js/student-theme.js); none of the 423 initial status entries disappeared or changed. This task issued no writes to those paths or to the main checkout; all are preserved, and no reset/restore/cleanup was attempted. Initial tracked hashes prove no changes outside the exact task paths. Schema, AUTHZ-1, Trust, Academic Core workflows, DATA-R and historical research runner unchanged. Earlier certification totals are not carried forward as current results; the table counts only freshly run suites for this task.

To reproduce: create an empty disposable database named ai_up_sec01_fixture from existing current_schema.sql DDL; run a local PHP/Apache snapshot with the existing vendor dependencies, APP_ENV=test, AI_SEC_DB_OWNER=TEST_DISPOSABLE, DB_HOST=localhost and fixture credentials, and network none. Set test-only auto_prepend_file to tests/fixtures/gemini_product_http_bootstrap.php, writable session.save_path, then run test_ai_code_flow01.php and test_ai_code_flow01_e2e.php. Never enable that bootstrap or synthetic credentials in product runtime. Production uses server-private GEMINI_API_KEY; .env.example freezes the model/dimension and contains no key.

Research effectiveness: NOT_MEASURED. No direct AI-code issue remains; live provider verification still requires a separately supplied server credential. This implementation is isolated on feature/ai-code-flow-01 and has not been merged or deployed.

Exact changed paths:

- `.env.example`
- `docs/ai/AI_CODE_FLOW_01.md`
- `src/admin/generate_vectors.php`
- `src/ajax/get_ai_suggestions.php`
- `src/api/ai_suggest.php`
- `src/modules/Intelligence/Application/RecommendTopicsForStudent.php`
- `src/modules/Intelligence/Application/RetrieveRelevantTopics.php`
- `src/modules/Intelligence/Domain/Model/EmbeddingUnavailable.php`
- `src/modules/Intelligence/Domain/Model/EmbeddingVector.php`
- `src/modules/Intelligence/Domain/Model/RetrievalProvenance.php`
- `src/modules/Intelligence/Domain/Model/TopicRecommendation.php`
- `src/modules/Intelligence/Domain/ReadModel/TopicIntelligenceView.php`
- `src/modules/Intelligence/Infrastructure/Adapter/DefaultSemanticProvider.php`
- `src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php`
- `src/modules/Intelligence/Infrastructure/Persistence/SqlAuthorizedTopicCandidateSource.php`
- `src/modules/Intelligence/Presentation/IntelligenceBridge.php`
- `src/modules/Intelligence/Presentation/TopicRecommendationBridge.php`
- `src/modules/Intelligence/Presentation/TopicRetrievalBridge.php`
- `src/services/AiExternalProcessingPolicy.php`
- `src/services/StudentTopicIntelligence.php`
- `src/student/recommendations.php`
- `src/student/topics.php`
- `src/tests/fixtures/GeminiProductTestAdapter.php`
- `src/tests/fixtures/gemini_product_http_bootstrap.php`
- `src/tests/test_ai02_authorized_retrieval.php`
- `src/tests/test_ai_code_flow01.php`
- `src/tests/test_ai_code_flow01_e2e.php`
