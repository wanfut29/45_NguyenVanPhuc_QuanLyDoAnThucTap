# Data-Algorithm-Output Traceability Matrix

This matrix formalizes **Rule 5 (Research Traceability Contract)**, ensuring end-to-end auditability from raw database fields through algorithmic transformations to user-facing outputs and authority boundaries.

---

## Feature 1: UC-AI-01 Semantic Thesis Similarity & Duplication Screening

| Contract Field | Specification |
| :--- | :--- |
| **Feature ID** | `FEAT-AI-01` |
| **Research Question** | `RQ-AI-01`, `RQ-AI-02`, `RQ-AI-03` |
| **Data Source** | Core MySQL Database (`topics` table) |
| **Source Fields** | `topics.id`, `topics.title`, `topics.description`, `topics.type`, `topics.created_at` |
| **Acquisition Method** | Read-only asynchronous extraction via `TopicIntelligenceView` read-model |
| **Data Owner** | Academic Department / Faculty Council |
| **Privacy Classification** | Public / Academic Non-PII (Author identities and grades strictly excluded) |
| **Preprocessing** | NFC Unicode normalization, lowercasing, stop-word removal, regex whitespace collapse, structured text assembly: `Title: {title} \n Abstract: {description}` |
| **Algorithm** | Dense Vector Cosine Similarity vs Baseline Lexical TF-IDF Cosine Similarity |
| **Model** | Baseline: TF-IDF + Cosine; Local: Multilingual E5 / SBERT; Cloud: Gemini Embedding 2 |
| **Model Version** | Gemini: `models/gemini-embedding-2`; Local: `intfloat/multilingual-e5-base` |
| **Parameters** | Dimensions: $d \in \{768, 1536, 3072\}$; Distance Metric: Cosine; Top-K: $K = 5$ |
| **Output Schema** | `SimilarityResult { candidate_id: int, rank: int, semantic_score: float, evidence: text, model: string, dimension: int, generated_at: string }` |
| **Evidence** | Lexical n-gram overlap, semantic score distribution, extracted keyword matches |
| **Metric** | Precision@K, Recall@K, nDCG@K, MRR, Mean Search Latency (ms) |
| **Baseline** | Lexical TF-IDF + Cosine Similarity (`EXP-AI-001`) |
| **Experiment ID** | `EXP-AI-001`, `EXP-AI-002`, `EXP-AI-003`, `EXP-AI-004`, `EXP-AI-005` |
| **Failure Modes** | Provider timeout, rate limit (HTTP 429), Qdrant partition, malformed JSON response |
| **Authority Boundary** | **ADVISORY ONLY**. AI flags similarity score; faculty committee makes authoritative pass/fail decision. **AI NEVER labels "Plagiarism %" or rejects topics**. |
| **Telemetry** | `ai_telemetry_logs` (request_id, tokens, latency, provider, dimension, status) |
| **Provenance** | SHA-256 hash of normalized text concatenated with model code and version |

---

## Feature 2: UC-AI-02 Constraint-Aware Supervisor Recommendation

| Contract Field | Specification |
| :--- | :--- |
| **Feature ID** | `FEAT-AI-02` |
| **Research Question** | `RQ-AI-04`, `RQ-AI-05` |
| **Data Source** | Core MySQL (`users`, `topics`, `registrations`, `user_skills`, `skills`) |
| **Source Fields** | `users.id`, `users.full_name`, `users.department`, `users.max_thesis_slots`, `registrations.status`, `skills.name` |
| **Acquisition Method** | Authorized relational joins via `LecturerIntelligenceRepositoryInterface` |
| **Data Owner** | Academic Faculty / Department Deans |
| **Privacy Classification** | Internal Faculty Operational Data (Strictly role-gated to student/dean views) |
| **Preprocessing** | Aggregation of active supervised topics count ($C_{curr}$), remaining quota calculation ($Q_{rem} = Q_{max} - C_{curr}$), expertise keyword vectorization |
| **Algorithm** | Two-Stage Retrieval: (1) Vector/keyword semantic retrieval $\to$ (2) Constraint-filtering & Hard Penalty Reranking |
| **Model** | Vector search + Rule-based Deterministic Constraint Filter |
| **Parameters** | Quota penalty weight $\alpha = 0.5$; Hard constraint: $Q_{rem} > 0$ required for `FEASIBLE` status |
| **Output Schema** | `SupervisorRecommendation { lecturer_id: int, semantic_score: float, current_load: int, quota: int, constraint_status: enum(FEASIBLE, OVERLOAD, INELIGIBLE), rank: int, evidence: array }` |
| **Evidence** | Overlapping research keywords, past supervised topic titles, numerical load status ($C_{curr} / Q_{max}$) |
| **Metric** | Feasible Recommendation Rate, Top-1 Acceptance Rate, Constraint Violation Rate |
| **Baseline** | Unconstrained Semantic-only Recommendation (`EXP-AI-101`) |
| **Experiment ID** | `EXP-AI-101`, `EXP-AI-102`, `EXP-AI-103`, `EXP-AI-104`, `EXP-AI-105` |
| **Failure Modes** | Database connection timeout, zero eligible lecturers in department |
| **Authority Boundary** | **ADVISORY ONLY**. Recommendation card displayed to student/dean; assignment finalized only through human action and Core `FOR UPDATE` transaction. |
| **Telemetry** | Execution time, candidate count, constraint filter drop count logged to `ai_telemetry_logs` |
| **Provenance** | Snapshot timestamp of faculty load linked to recommendation ID |

---

## Feature 3: UC-AI-04 Recommendation Evidence & Explainability

| Contract Field | Specification |
| :--- | :--- |
| **Feature ID** | `FEAT-AI-04` |
| **Research Question** | `RQ-AI-05` |
| **Data Source** | `topics`, `users`, `user_skills`, `skills` |
| **Source Fields** | `skills.name`, historical approved `topics.title` |
| **Acquisition Method** | Grounded deterministic lookup from verified relational history |
| **Data Owner** | Smart-Thesis Faculty Registry |
| **Privacy Classification** | Internal Academic Profile |
| **Preprocessing** | Token intersection between candidate topic keywords and lecturer skill profile |
| **Algorithm** | Deterministic Grounded Evidence Assembler (Zero free-form LLM hallucination) |
| **Output Schema** | `EvidenceReport { matched_skills: string[], historical_topics_count: int, load_summary: string, explanation_text: string }` |
| **Evidence** | Exact string tokens matching faculty published expertise profile |
| **Authority Boundary** | Provides factual context to the human decision-maker; non-binding. |
