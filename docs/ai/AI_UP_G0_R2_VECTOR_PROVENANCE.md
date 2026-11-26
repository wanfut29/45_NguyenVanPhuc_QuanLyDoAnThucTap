# AI-UP-G0-R2 — Vector lineage, stores and canonical schema capability

Date: 2026-10-06. Source base: `0b462efefa0274fb2149c03719cb2cb419b83169`. No DB/Qdrant inspection or vector values were sampled. Stored population, current dimensions and live collection existence are NOT_PROBED; the table records writer/source contracts and possible persisted forms.

## Stores and writers

Active product storage classification: **MYSQL_ONLY**. Modular Qdrant is IMPLEMENTED_NOT_WIRED; local research artifact files and E5 manifests are separate historical evidence. BOTH would incorrectly imply two active product stores.

| Store / canonical field | Writers / consumers | Shapes represented in source | Provenance / lifecycle finding |
|---|---|---|---|
| topics.description_vector TEXT | AiService product create/approval; admin batch; scratch/reindex; AIMatchMaker | Provider-dependent unpinned legacy dimension; mock 768; demo 384/768 | Bare JSON array; no model/revision/content hash; edit failure can retain stale or missing vector |
| users.expertise_vector TEXT | Lecturer profile, admin batch, reindex; AIMatchMaker, lecturer recommendations, Talent Hunter | Same legacy provider-dependent array; demo 384/768 | No model/prompt/normalization marker; student writer coverage differs from readers |
| users.capability_vector LONGTEXT JSON_VALID | CLI scratch/student fixtures; some demo profile writers | Embedding array, 10-number fixture, associative skill map | Talent Hunter reads expertise_vector instead; valid JSON is not proof of a dense embedding |
| registrations.outline_vector MEDIUMTEXT | OutlineIntegrityScan through SubmitOutline / RescanOutline | Legacy AiService vector; scan rejects nonfinite/zero and mismatched count | outline_content_hash covers normalized local text, not embedding model or exact sanitized provider content; cosine count equality alone permits wrong-model comparison |
| enterprise_topics.skills_vector LONGTEXT JSON_VALID | EnterpriseTopicController::generateMockVector; maintenance; Talent Hunter | Associative skill-name→1 map, optional legacy dense arrays from maintenance | Product CRUD produces pseudo vector; dense numeric-index consumer mismatch; no source-model evidence |
| ai_suggestions cache (score/reason/topic/student) | Legacy suggestion paths / ajax cache reads | Scores, not embedding vectors | 24-hour TTL; joins current topic without full approval/open/deletion reauthorization at hit; no model/scope/content/policy contract |
| Qdrant thesis-model-dimension collection | Unwired SemanticSimilarityService / Qdrant adapter | Modular Gemini 768 default or simulation | Collection name model+dimension helps separation; same-dimension prompt/revision changes still mix. Payload topic ID alone lacks content hash/policy/version. ensureCollection false is ignored |
| ai_embedding_metadata (optional code lookup) | SqlRecommendationRepository | Intended provider metadata | ABSENT canonical table; save returns true without persistence if absent. Do not claim SQL provenance persisted |
| File / research artifacts | Certified E5 manifest and evidence; experiment runner outputs | E5 small384 contract and certified historical provenance | Preserved; no Gemini certification may be inferred. G0 audit metadata is outside product stores |

Canonical anchors: `docs/planning/evidence/base003c/current_schema.sql:15` (feedback), `:29` (suggestions), `:366` (enterprise topics), `:413` (enterprises), `:678` (registrations), `:770` (skills), `:901` (topics), `:952` (users). Canonical schema has 53 tables. SCHEMA-CANON-V2 SHA256 was recomputed from live_schema_v2.json using the canonicalizer and equals `eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586`. No live DB was queried.

## Contract comparison

| Axis | Active legacy AiService | Unwired modular Gemini | Historical certified E5 |
|---|---|---|---|
| Model | GEMINI_MODEL shared with chat; default models/gemini-embedding-001; template selects Flash | models/gemini-embedding-2 | intfloat/multilingual-e5-small |
| Revision / artifact identity | Absent | No pinned revision; source model ID only | fd1525a9fd15316a2d503bf26ab031a61d056e98 and pinned artifact manifest |
| Dimension | Unpinned for Google/Omni; SHA mock768 | Caller default768, checked count | 384, strict |
| Query versus document | No typed distinction | No retrieval instruction split | query: / passage: exactly once |
| Normalization / finite checks | Real response not validated; mock L2 | No explicit local L2/finite check | Mean pooling, L2, finite/unit-norm checks |
| Similarity | Multiple cosine implementations; some truncate unequal lengths | EmbeddingVector checks equal dimensions, not equal model/finite | Contract-validated cosine / dot of unit vectors |
| Provenance | Bare arrays / provider assumption | UNVERIFIED until response, REAL_REMOTE_PROVIDER or SIMULATION in DTO; metadata persistence incomplete | REAL_LOCAL_MODEL, hashes/runtime/weights validated |
| Product status | Source wired | No product caller | Research/test only |

Official Gemini-2 default dimension is 3072 and supported reduced range includes 768; those are provider capabilities, not measured stored vector lengths. Google says Gemini-2 and Gemini-001 occupy incompatible spaces, and Gemini-2 reduced outputs are normalized; callers still need finite, dimension and norm validation. See [embedding guide](https://ai.google.dev/gemini-api/docs/embeddings). Same dimension never establishes compatibility. Model, revision/lifecycle, instruction contract, normalization, sanitized content and provenance must agree.

## Risk verdicts

Vector provenance = PARTIAL across the codebase; ABSENT for most active SQL arrays. Mixed-vector risk = YES, source-supported even without sampling a single DB value. JSON_VALID cannot distinguish random vectors, skill maps, E5, mock, retired Google embeddings or current Gemini. Dimension risk includes 384, 768, provider/default3072, 10-number and associative forms. Existing cosineMatrix and AIMatchMaker silently shorten unequal arrays; IntegrityScan checks dimension but not model.

Content invalidation = PARTIAL: lecturer update can preserve old vector after a provider failure; existing admin/reindex tools mainly select missing vectors; topic create/approve follows different failure sequencing; B2B update rewrites a pseudo map; TTL cache does not encode row visibility, policy or content hashes. No global certified current vector-space or rebuild receipt exists.

## Proposed lineage contract — no migration executed

A derived embedding envelope or off-Core cache/manifest should contain: provider, model_id, model/lifecycle revision policy, dimension, instruction-contract version, normalization, similarity, runtime/client version, provenance, sanitized-content hash, source-record version, field projection version, processing policy receipt/version, generation timestamp and invalidation state. No raw PII, key, full transcript or unredacted document in this metadata. Server-only IDs connect the artifact to an authorized row.

Use a namespace containing the full contract digest; never compare vectors if digest, model, dimension, finite/norm checks or current content/permission fail. Metadata absent => unavailable/pending re-embed, not inferred REAL_REMOTE. Revalidate candidates before cache return. Query and document transformations need one shared typed contract. Batch requests require exact response count, index correspondence and each-vector validation; partial/misaligned success cannot mark a batch complete. Do not re-embed in G0 or consume historic vectors as if Gemini-2.

Existing TEXT/JSON can hold an envelope with planned reader compatibility, or an off-Core derived store can preserve current columns. This is an architecture proposal requiring later validation, not proof of an implemented store. Strong consistency/consent requirements may demand separate authorized storage; no core DDL is automatically justified by embeddings.

## Canonical capability audit

| Required capability | Status against schema / current source | Boundaries / conditional schema need |
|---|---|---|
| Store Gemini-derived vectors | SUPPORTED | Existing TEXT/JSON / derived off-Core store; readers need surgical changes, not Core DDL |
| Content and permission invalidation | PARTIAL | App-level content/policy digest + cache namespace can use existing representation; no current contract. Normalized durable job/history relations would require an explicit later schema request |
| Provider/model/vector provenance | PARTIAL | Envelope or versioned manifest possible without DDL; optional ai_embedding_metadata code currently persists nothing |
| B2B account→enterprise binding and candidate scope | PARTIAL | enterprises lacks user_id/FK; ID/email convention not proof. Fail closed without DDL now. SCHEMA_CHANGE_REQUIRED if normalized durable binding/sharing relations are chosen and no existing authoritative external mapping is supplied |
| External-processing policy/consent record | PARTIAL | No approved grant found. Config/versioned policy receipt may suffice for an institution-wide permitted use case; SCHEMA_CHANGE_REQUIRED if per-subject revocable durable consent with relational audit is mandatory |
| Evidence sources and academic period | PARTIAL | Core finalized facts and registration rounds exist. Academic-period relation and AI05 source absent; SCHEMA_CHANGE_REQUIRED if a new formal period relation is necessary and cannot be represented by existing authorized round/date scope |
| Feedback evidence / provenance | PARTIAL | ai_feedbacks prompt_text/is_relevant exists; feedback_text used by current endpoint does not. No schema addition needed to correct projection. Rich experiment labels/outcome lineage can remain external research artifacts; normalized new relations require separate approval |

No UNKNOWN is used to hide known missing columns. `users.max_thesis_slots`, `skills.name`, `topics.skill_requirements`, `ai_embedding_metadata`, `ai_telemetry`, `academic_periods` are absent from this canonical base. Actual alternatives include max_students_quota, skill_name, user_skills and registration_rounds, each with its own semantics. Do not alias school facts into invented meanings. Core schema migration needed for bounded Gemini embeddings = **NO**; future durable binding/consent/period normalization is conditional and separately governed.
