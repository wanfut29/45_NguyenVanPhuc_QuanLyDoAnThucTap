# M8.0 AI Research Contract & Scientific Specification

---

## 1. Research Problem & Scientific Direction

In institutional academic management, matching students to research topics and eligible thesis supervisors is traditionally governed either by unassisted manual selection (leading to overloaded faculty and missed interdisciplinary matches) or by opaque, unconstrained matching heuristics (leading to illegal over-quota assignments and student frustration).

The primary scientific direction of M8 is:
**"Explainable Constraint-Aware Human-in-the-Loop Academic Recommendation"**

We investigate how dense multilingual vector representations, combined with deterministic operational constraint satisfaction, can provide transparent, quota-feasible decision support without violating institutional governance boundaries.

---

## 2. Research Questions (RQs) & Hypotheses (Hs)

### RQ-AI-01 (Semantic vs. Lexical Retrieval)
- **Question**: Do dense semantic embedding representations retrieve academically related prior thesis topics with significantly higher ranking quality (nDCG@5, MRR) than classical lexical baselines (TF-IDF + Cosine)?
- **Hypothesis $H_1$**: Dense multilingual semantic embeddings capture synonymy and conceptual similarity across Vietnamese academic terminology, yielding higher nDCG@5 compared to sparse lexical TF-IDF.
- **Null Hypothesis $H_{1,0}$**: There is no statistically significant difference in nDCG@5 between dense semantic embeddings and lexical TF-IDF on the Vietnamese academic evaluation corpus.

### RQ-AI-02 (Cloud vs. Local Multilingual Representation)
- **Question**: How does Google Gemini Embedding 2 compare with a locally reproducible open-weights multilingual embedding model (`multilingual-e5-base`) in retrieval quality, latency, and resource footprint on Vietnamese academic data?
- **Hypothesis $H_2$**: Gemini Embedding 2 demonstrates superior zero-shot transfer on domain-specific Vietnamese technical text, but incurs higher network latency and cloud dependency compared to local CPU/GPU inference.

### RQ-AI-03 (Embedding Dimension Ablation: 768 vs. 1536 vs. 3072)
- **Question**: What is the quantitative trade-off between embedding dimension ($d \in \{768, 1536, 3072\}$) in Gemini Embedding 2 regarding retrieval quality (nDCG@5), vector search latency, index memory footprint, and API token usage?
- **Hypothesis $H_3$**: Increasing dimension from 768 to 1536 yields diminishing returns in nDCG@5 ($< 2\%$ improvement) while doubling vector storage requirements and increasing search latency.

### RQ-AI-04 (Constraint-Aware Supervisor Feasibility)
- **Question**: Does incorporating operational faculty supervision constraints (supervision load, quota ceilings, department affiliation) directly into the recommendation pipeline eliminate infeasible supervisor recommendations compared to unconstrained semantic ranking?
- **Hypothesis $H_4$**: Hard constraint filtering combined with load-penalty reranking reduces illegal over-quota recommendations to zero without degrading the semantic relevance of the top recommended candidates.

### RQ-AI-05 (Explainability & Decision Acceptance)
- **Question**: Does providing deterministic, grounded evidence (shared skill keywords, past supervision history, load status) improve human reviewer acceptance and reduce recommendation override rates compared to opaque similarity scores?
- **Hypothesis $H_5$**: Presenting explicit constraint badges and keyword overlap evidence increases faculty/student trust and recommendation adoption rate.

---

## 3. Absolute AI Authority Boundary

In accordance with Section 1 of the Master Program, the Smart-Thesis Core platform remains the sole authoritative source of truth:

```text
               +----------------------------------------+
               |           Smart-Thesis Core            |
               | (Holds authoritative state, approvals, |
               |     registrations, grades, councils)   |
               +----------------------------------------+
                                   |
                     Read-only     | Core DB Transactions
                   Intelligence    | Enforce Invariants
                      Views        | (FOR UPDATE, Quotas)
                                   v
               +----------------------------------------+
               |        M8 Intelligence Layer           |
               |       (Advisory Decision Support)      |
               +----------------------------------------+
```

### Strict Restrictions
- **AI MUST NOT**:
  - Approve or reject a thesis topic.
  - Approve or reject a student registration.
  - Finalize a supervisor assignment.
  - Declare a definitive plagiarism violation.
  - Finalize or alter any grade.
  - Mutate any authoritative academic state or bypass database transactional locks.
- **AI MAY**:
  - Retrieve candidate prior works.
  - Calculate dense semantic similarity scores.
  - Filter candidates based on faculty quota and eligibility rules.
  - Present ranked candidate lists with grounded evidence cards.
  - Collect human feedback (accept / override / reject) for research telemetry.

---

## 4. Primary Use Cases

1. **UC-AI-01: Semantic Thesis Similarity**: Screens incoming topic proposals against historical thesis abstracts to identify overlap and prior literature.
2. **UC-AI-02: Supervisor Recommendation**: Recommends eligible faculty members whose research expertise matches a student's proposal while respecting department quota limits.
3. **UC-AI-03: Prior-Work Retrieval**: Allows students and faculty to search past approved theses using natural language research descriptions.
4. **UC-AI-04: Recommendation Evidence Generation**: Formulates deterministic factual explanations (keyword overlaps, past supervised topics, current quota headroom) for each recommendation.
5. **UC-AI-05: AI Feedback & Human Override**: Captures reviewer actions (accept, override, reject) to evaluate system utility without updating model weights online.

---

## 5. Dataset Requirements & Boundary (DATA-0 vs. DATA-R)

- **DATA-0 (Synthetic Faculty Dataset)**:
  - *Role*: Used exclusively for integration tests, UI verification, responsive testing, and concurrency stress tests.
  - *Constraint*: **Must NEVER be used to report AI model accuracy, retrieval performance, or paper benchmarks**.
- **DATA-R (Research Evaluation Dataset)**:
  - *Role*: Anonymized Vietnamese academic thesis corpus with frozen train/corpus and evaluation splits.
  - *Ground Truth*: 4-level relevance gold set evaluated by 3 faculty annotators with measured Fleiss' Kappa ($\kappa$).

---

## 6. Mathematical Evaluation Metrics

For a set of test queries $Q$, with relevance grades $r \in \{0, 1, 2, 3\}$:

1. **Precision@K**:
   $$\text{P}@K = \frac{1}{|Q|} \sum_{q \in Q} \frac{|\{\text{retrieved items in top } K \text{ with } r \ge 2\}|}{K}$$
2. **Recall@K**:
   $$\text{R}@K = \frac{1}{|Q|} \sum_{q \in Q} \frac{|\{\text{retrieved items in top } K \text{ with } r \ge 2\}|}{|\{\text{total relevant items for } q\}|}$$
3. **Normalized Discounted Cumulative Gain (nDCG@K)**:
   $$\text{DCG}@K = \sum_{i=1}^{K} \frac{2^{r_i} - 1}{\log_2(i + 1)}, \quad \text{nDCG}@K = \frac{\text{DCG}@K}{\text{IDCG}@K}$$
4. **Mean Reciprocal Rank (MRR)**:
   $$\text{MRR} = \frac{1}{|Q|} \sum_{q \in Q} \frac{1}{\text{rank}_q^*} \quad (\text{first item with } r \ge 2)$$

---

## 7. Operational Cost & Telemetry Model

Every AI request produces a record in `ai_telemetry_logs`:

$$Cost_{\text{req}} = \sum \text{Tokens}_{\text{input}} \times \text{Price}_{\text{model}}$$

- For free tier environments (development/research), pricing metadata records free quota usage, requests remaining, and theoretical cost at production pricing tiers ($0.00002 per 1k characters).
- P50, P95, and P99 latency percentiles are tracked separately for:
  - Embedding generation latency ($L_{\text{embed}}$)
  - Vector search latency ($L_{\text{search}}$)
  - Constraint filtering & database latency ($L_{\text{db}}$)
  - Total end-to-end request turnaround ($L_{\text{total}}$)

---

## 8. Failure & Resilience Policy

If the external embedding provider (Gemini) encounters:
- **HTTP 429 (Rate Limited)**: Bounded exponential backoff with jitter ($1\text{s}, 2\text{s}, 4\text{s}$, max 3 retries).
- **HTTP 5xx / Timeout (5000ms)**: Graceful fallback to local cached vectors or deterministic keyword filtering.
- **Provider Outage**: Asynchronous indexing jobs queue in `background_jobs`; Core submission commits successfully without blocking on AI.
