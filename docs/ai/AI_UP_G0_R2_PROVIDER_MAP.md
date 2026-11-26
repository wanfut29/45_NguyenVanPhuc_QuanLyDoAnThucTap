# AI-UP-G0-R2 — Provider topology and product policy

Audit date: 2026-10-06 (Asia/Saigon). Approved source base: `0b462efefa0274fb2149c03719cb2cb419b83169`.
Audit root: `/home/ducph/Projects/Smart-Thesis-ai-secret-remediation-h1`; branch: `codex/ai-up-g0-r2`.
Evidence classes: SOURCE_VERIFIED, OFFICIAL_PROVIDER_DOC, OPERATOR_DECISION, SOURCE_INFERENCE, PROPOSED. No provider inference, DB query, runtime test or certification was performed.
Source references below are paths and one-based lines in this exact base. All application source, tests, schema, runner, DATA-R, Trust, AUTHZ and private environment remain unchanged.


## Current source topology versus target policy

OPERATOR_DECISION: GEMINI_EMBEDDING_ONLY for future product AI. BM25, cosine, deterministic hybrid/rules/constraints/templates are allowed support algorithms. E5 remains historical research. No generative Gemini, OmniRoute/OpenAI-compatible inference, another remote AI, or pseudo/mock outside fixtures is permitted in the target product. This policy is NOT yet enforced by the existing product.

```mermaid
flowchart LR
    UI[Student / lecturer / staff product routes] --> Legacy[AiService / AIMatchMaker]
    Legacy --> Select{Existing configuration switch}
    Select --> Gemini[Google embedding or generateContent]
    Select --> Omni[OmniRoute embeddings / chat]
    Select --> Mock[SHA vector / canned mock report]
    Legacy --> SQL[(MySQL vectors and suggestion cache)]
    B2B[Enterprise topic CRUD] --> Pseudo[Associative skill map]
    Pseudo --> SQL
    SQL --> Talent[Local Talent Hunter cosine]
    Modular[Unwired IntelligenceBridge] --> Adapter[Gemini adapter / automatic mock]
    Adapter --> Q[(Qdrant model+dimension collection)]
    AI02[Unwired AI02 / AI03] --> Lexical[Authorized BM25 / TF-IDF only]
    Research[Historical experiment runner] --> E5[Local E5 sidecar]
```

| Provider/path | Endpoint / model source / credentials | Caller and fallback | Reachability / provenance |
|---|---|---|---|
| AiService Google embeddings | REST v1beta, configurable GEMINI_BASE_URL; GEMINI_MODEL is reused as embedding model; GEMINI_API_KEY via env() | Active student recommendation and vector writers, outline scanner; missing provider key throws, API errors return null; no automatic provider switch on outage | ACTIVE_PRODUCT capability; effective live deployment not probed. Raw arrays, no provider/model/revision provenance persisted. |
| AiService Google generation | generateContent via shared model, analysis hardcodes gemini-2.0-flash | Topic analysis and outline analysis active. Mock mode returns canned academic assessment | ACTIVE_PRODUCT dependency, target FORBIDDEN. Successful current remote generation NOT_PROVEN. |
| OmniRoute | OpenAI-compatible /embeddings, /chat/completions, /models; configurable OMNIROUTE_BASE_URL/MODEL/EMBEDDING_MODEL, bearer OMNIROUTE_API_KEY | Selected when key exists and provider empty/omniroute. Priority over Gemini only when provider is empty; no runtime outage fallback to another provider | REACHABLE_BY_CONFIG. Empty example key does not disable implementation, nor prove active credential. |
| Explicit legacy mock | AiService AI_PROVIDER=mock or AI_MOCK=true; normalized 768 SHA pseudo-vector and canned text | Same active product callers can reach it by config | REACHABLE_BY_CONFIG (product-capable), never REAL_REMOTE; target fixture-only. |
| Modular Gemini adapter | Direct Google default, model models/gemini-embedding-2, caller-selectable dimension; getenv GEMINI_API_KEY | IntelligenceBridge automatically sets mock if key absent; direct constructor otherwise throws on missing key | REACHABLE_BY_CONFIG, IMPLEMENTED_NOT_WIRED to product. UNVERIFIED until success, SIMULATION in mock; future forbid automatic mock. |
| DefaultSemanticProvider | Always false; metadata calls itself Gemini001/768/BLOCKED with fixed old billing explanation | AI02/03 bridge default; never sends text or ranks vectors | DISABLED. Old failure narrative is not evidence of current quota/status. |
| Local E5 / Python loader | http://127.0.0.1:8000/embed or LOCAL_EMBEDDING_ENDPOINT; intfloat/multilingual-e5-small pinned revision; model files loaded offline | Research client, benchmarks, adversarial tests only; no product caller, no manufactured fallback | TEST_ONLY / HISTORICAL_RESEARCH_ONLY. Adapter construction is configurable but not wired into product. No E5 inference performed here. |
| Enterprise mock skill map | No endpoint/credential; EnterpriseTopicController::generateMockVector | Active B2B create/update, JSON associative keys; consumers expect numeric dense arrays | ACTIVE_PRODUCT pseudo mechanism. No Gemini provenance. |
| Demo random vectors / seed output | Random 384/768 arrays, 10-number capability values and skill-key maps; no model | Guarded/manual CLI fixtures, some old hardcoded Windows includes; stored in same columns as product vectors if run | TEST_ONLY / UNREACHABLE as catalogued; no semantic evidence. |
| Qdrant | QDRANT_HOST/PORT; default local6333, Cosine; memory only if explicit fallback policy | Unwired module bridge and benchmarks | REACHABLE_BY_CONFIG, IMPLEMENTED_NOT_WIRED for product. Store is not an AI model/provider; do not treat live availability as semantic certification. |
| Other remote AI models | Model-name arrays list OpenAI, Claude, Qwen, DeepSeek etc behind OmniRoute | getOmniRouteModels labels FREE/PAID statically; no independent direct client found | REACHABLE_BY_CONFIG through gateway only; pricing and upstream identity UNVERIFIED, target forbidden. |

Credential architecture KNOWN: `src/config/env.php:18` reads private `src/.env`; env() resolves $_ENV/getenv with defaults. AiService loads this utility; modular adapter directly uses getenv and relies on bootstrap/caller to load configuration. Example configuration is not a deployment receipt. No private credential value was read into or reproduced in this audit; prior secret gate remains closed. Keys in Gemini query URLs and raw upstream error payloads are residual logging risks; require structured sanitized error handling and an official-host allowlist in SEC. Configurable endpoints must not receive the key at arbitrary hosts.

## Generative and RAG ledger

Five named generative paths: (G01) AiService::getChatCompletion (158), (G02) ::streamChatCompletion (208), (G03) ::analyzeDocument (236), (G04) api/admin/analyze_topic.php (57), (G05) OutlineIntegrityScan (101). G01/G02 have no standalone product caller; G03 is reached by two actual product dependencies G04/G05. Active generative dependencies = **2**. Embedding-only compatible currently = **NO**. Both flows must be disabled or replaced by honest deterministic advisory/template behavior before EMB activation; do not substitute a different LLM.

FULL_RAG_CURRENTLY = NO: there is no product chain retrieving authorized evidence into a generation context with grounded response citations. Outline similarity plus a separate generated assessment is not a full RAG pipeline. Future permitted path is retrieval + deterministic evidence/template explanation; generation remains outside operator product policy.

## Evidence boundary

Route = DIRECT_GOOGLE is the default source representation, not a live endpoint proof. Environment base-URL overrides can also change the actual destination. Gemini, OmniRoute, E5 and all other inference requests = 0 in this audit. No historical network failure is reported as current provider health. No production primary-provider claim is made without effective deployment config/traffic evidence.
