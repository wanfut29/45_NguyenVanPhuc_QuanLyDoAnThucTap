# AI-UP-G0-R2 — Gemini contract and configuration audit

Audit date: 2026-10-06. Source base: `0b462efefa0274fb2149c03719cb2cb419b83169`. Source inspection only; no real inference or new certification.


## Resolved model and configuration representation

INTENDED_PRODUCT_EMBEDDING_MODEL = `models/gemini-embedding-2`, resolved from the explicit modular adapter DEFAULT_MODEL (`src/modules/Intelligence/Infrastructure/Adapter/GeminiEmbeddingAdapter.php:20`), bridge default constructor (`src/modules/Intelligence/Presentation/IntelligenceBridge.php:118`) and existing model-specific research path. This is source-backed intent compatible with operator Gemini-embedding-only policy, not a guess from a UI badge. Current effective legacy deployment model is NOT_PROBED. Its conflicting configuration is known, not silently harmonized.

- `.env.example:35-46`: AI_PROVIDER=gemini, GEMINI_MODEL=models/gemini-2.5-flash, GEMINI_EMBEDDING_MODEL=models/text-embedding-004; alternate OmniRoute fields still exist. No credential value is included here.
- `src/includes/AiService.php:49-50`: GEMINI_MODEL is assigned to BOTH generation and embedding. GEMINI_EMBEDDING_MODEL is ignored. With the template settings, embedding calls target a generation model. Without GEMINI_MODEL, legacy fallback is models/gemini-embedding-001.
- Modular adapter uses models/gemini-embedding-2 and caller dimension default768; it does not consult GEMINI_EMBEDDING_MODEL, and the bridge uses mock automatically when the key is absent.
- Operator asserted connection YES; source representation YES; default route DIRECT_GOOGLE; product AI02 Gemini wiring NO; current live inference NOT_RUN. A base-URL override could be a gateway; actual deployed endpoint is not certified.

## Official Google comparison

Google primary pages retrieved 2026-10-06: [Embedding guide](https://ai.google.dev/gemini-api/docs/embeddings), [REST reference](https://ai.google.dev/api/embeddings), [Model lifecycle](https://ai.google.dev/gemini-api/docs/deprecations), [Retry guidance](https://ai.google.dev/gemini-api/docs/troubleshooting), [Quotas](https://ai.google.dev/gemini-api/docs/rate-limits), [Data terms](https://ai.google.dev/gemini-api/terms). OFFICIAL_PROVIDER_DOC is documentation evidence, not a provider call receipt.

| Field | Official provider contract | Approved source representation | Result / required action |
|---|---|---|---|
| Provider / endpoint | Google REST v1beta models/*:embedContent [REST] | Modular Google default; AiService configurable Google/OmniRoute/mock | PARTIAL; allow official destination and provider only in target product |
| Exact model | Stable gemini-embedding-2 [Guide]; 001 remains separate model | Modular2; template Flash generation + ignored text004; legacy default001 | MISMATCH; bind a single explicit embedding config and keep generation disabled |
| Revision | Cloud model identifier is an alias, not an E5 weights commit | No returned immutable model revision captured | PARTIAL; store requested/returned identifier when available and contract/version digest; do not invent a revision |
| Output shape | Default3072; supported128–3072, recommended768/1536/3072 [Guide] | Modular requests768 default, caller controls; legacy sends no dimension and accepts raw array | PARTIAL; pin product dimension, require finite exact shape and nonzero/unit norm |
| Dimension JSON | REST documents embedContentConfig.outputDimensionality; top-level outputDimensionality is deprecated [REST] | Modular top-level outputDimensionality; legacy absent | PARTIAL; deprecated is not proven rejected. Later offline request-contract tests bind current supported representation |
| Retrieval query vs document | Model2 uses textual task instructions; query/document formats differ [Guide] | Both modular and legacy send untyped text, no role-specific preparation | MISMATCH; introduce typed query/document builder after approved minimization |
| taskType | Model2 does not support taskType; model001 uses it [Guide] | Neither transport supplies taskType | MATCH for omission on2, but no search instructions; never import E5 prefixes or blindly add RETRIEVAL_QUERY to2 |
| Normalization | Model2 normalizes even reduced outputs;001 reduced outputs require local normalization [Guide] | Real modular vector only shape checked; legacy no normalization checks; mock normalizes itself | PARTIAL; validate norm/numeric/finite values; mock norm is not real-model evidence |
| Similarity | Vector direction/cosine for retrieval | Legacy cosine helpers and module cosine; same-size model identity not checked | PARTIAL; verify model/task/dimension/content provenance before cosine; not probability/plagiarism |
| Input limit | Model2 text limit8192 tokens [Guide] | Legacy truncates2000 chars, modular2048 chars; outline3000 then service2000; not token accounting | PARTIAL; bounded application excerpt policy is allowed, but record truncation/content version; do not call chars tokens |
| Batch semantics | Embedding output grouping must match independent inputs [Guide] | Modular loops individual requests; legacy sends batchEmbedContents without response-count/dimension contract | PARTIAL; verify cardinality/index mapping atomically; avoid accidental multimodal/input aggregation |
| Credential handling | Server credentials; official examples use x-goog-api-key [REST] | Gemini key query parameter; env()/getenv; endpoint configurable | PARTIAL; sanitize URLs/upstream errors, pin destination; no credentials in browser |
| Timeout / retry | Retry transient failures with bounded backoff/jitter; no client-error retry [Retry] | AiService60s/connect10s,3 retries (=4 attempts),1/2/4s delays; stream120s. Modular5s/connect2s default3 retries; bridge3s/2 retries;4290.2/0.4/0.8s, network linear; no real jitter;5xx loops immediately | MISMATCH to resilience guidance and short advisory budget; no source edit in G0 |
| Quota | Per-project, tier/model specific; RPM/TPM/RPD capacity not guaranteed [Quotas] | API suggestion per-session10/min; manual batches50 and fixed sleeps; no project budget | PARTIAL; internal request limit is not a Google quota guarantee; active limits NOT_VERIFIED |
| Error reporting | HTTP402 can be prepay;429 may be quota/rate; unsupported requests and unavailable models differ [Retry] | DefaultSemanticProvider always says old402/sidecar offline without probing | MISMATCH evidence semantics; static unavailable implementation must not claim live failure cause |
| Lifecycle | text004 shut down2026-01-14; Gemini2.0Flash2026-06-01;2 has no announced shutdown [Lifecycle] | Example ignores text004; analyzeDocument hardcodes2.0Flash; UI says1.5PRO | MISMATCH; target embedding-only removes generative dependency instead of selecting another LLM |
| Privacy / processing rights | Input uploader responsible for rights [REST]; unpaid/paid data handling differs [Terms] | View roles + regex; no current cloud-processing approval record or deployment-tier proof | PARTIAL; external processing NOT_FOUND; SEC denies outbound user-data flows until approved |

[Guide] = embedding guide; [REST] = REST reference; [Retry] = retry guide; [Quotas] = rate limits; [Lifecycle] = deprecations; [Terms] = data terms linked above. Overall CONTRACT = MISMATCH; CONTRACT_DRIFT = YES. Exact target model is resolved; no GEMINI_MODEL_CONTRACT_UNRESOLVED blocker remains. This audit does not claim the deployed model is2.

Proposed later search formatting for model2: query `task: search result | query: {content}`, document `title: {title} | text: {content}` (title none when absent). Symmetric textual similarity must use a separate task contract and must not reuse search-space vectors indiscriminately. [Google embedding guide](https://ai.google.dev/gemini-api/docs/embeddings).

## Historic E5 assumptions and experiment comparison

| Occurrence | Exact meaning | Classification |
|---|---|---|
| LocalEmbeddingAdapter:21-27,76-81,114-121 | e5-small, revision fd1525a9fd15316a2d503bf26ab031a61d056e98,384; mean/L2;cpu,float32,512 | HISTORICAL_RESEARCH_VALID, no product caller |
| docker/embedding/app.py:86-104,123-129,205-208 | query:/passage: once; local model/tokenizer loader; mean attention-mask pooling then L2 | HISTORICAL_RESEARCH_VALID; never Gemini's prefix/pooling contract |
| CertifiedEmbeddingClient:47-80; retrieval_runner:357 | Exact model/revision/384/local provider/REAL_LOCAL_MODEL/mean/L2 and manifest/weights validation | HISTORICAL_RESEARCH_VALID; Gemini-incompatible by design |
| src/tests/test_ai01_provider_provenance.php and runner contract/authorization fixtures |384/REAL_LOCAL_MODEL synthetic responses exercise reject/accept cases | TEST_ONLY, not real model certification |
| src/scripts/massive_seeder.php:68-73 | Random384 arrays, NOT an E5 model | TEST_ONLY; if copied to active product columns, ACTIVE_PRODUCT_CONFLICT at the consumer boundary |
| src/modules/Intelligence/Tests/benchmark_retrieval_suite.php | Legacy research can use local adapter or explicit simulation | TEST_ONLY; not product E5 fallback |
| research/report prose using multilingual-e5-base | Historical planned/old experiment label | HISTORICAL_RESEARCH_VALID as historical prose, OUTDATED if presented as current certified small model |

No live product route constructs LocalEmbeddingAdapter. E5 product leakage is a risk of shared bare-vector storage and old fixture writes, not evidence of current E5 product inference.

Runner vs intended Gemini: MODEL_ID_MATCH=NO; REVISION_MATCH=NO (pinned E5 vs cloud alias); DIMENSION_MATCH=NO (384 vs proposed768); TASK_TYPE_MATCH=NO; NORMALIZATION_MATCH=PARTIAL (unit vectors concept only, no provider binding); PREFIX_CONTRACT_MATCH=NO; SIMILARITY_MATCH=YES (cosine, insufficient for compatibility); PROVENANCE_MATCH=NO (REAL_LOCAL_MODEL vs remote). COMPATIBLE=NO. No experiment runner change, Gemini research certification, latency or effectiveness claim in G0.

## Activation conditions

EMB entry NOT_READY. Complete SEC/privacy/authorization and FAIL/LABEL gates, independent G1-F1, approved external processing policy and typed minimized payloads, strict vector provenance/invalidation, then offline request-contract tests. Real-provider smoke/effectiveness runs need a later explicit task; they are not implied by this audit. Historical001↔2 vectors require re-embedding; equal dimensions do not make their spaces comparable. [Google migration guidance](https://ai.google.dev/gemini-api/docs/embeddings).
