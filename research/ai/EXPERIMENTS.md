# M8 Intelligence Experiment Execution Recipes

This document specifies the reproducible execution parameters, test harnesses, and validation commands for all M8 experiments.

---

## 1. EXP-AI-001: Sparse Lexical Baseline (TF-IDF + Cosine)

- **Objective**: Establish the classical baseline for academic topic similarity retrieval.
- **Dataset**: `DATA-R` Evaluation Split (500 index docs, 100 queries).
- **Harness**: `src/modules/Intelligence/Tests/benchmark_lexical.php` / Python scikit-learn runner.
- **Parameters**: `ngram_range=(1, 2)`, `sublinear_tf=True`, `min_df=2`, `stop_words='vietnamese'`.
- **Target Metrics**: P@5, R@5, nDCG@5, MRR, Mean Query Latency (ms).
- **Expected Outcome**: Lexical baseline provides baseline ranking; expected to struggle with synonymous expressions and cross-lingual IT loanwords.

---

## 2. EXP-AI-002: Local Multilingual Dense Embedding (`multilingual-e5-base`)

- **Objective**: Benchmark an open-weights, locally hosted embedding model running entirely on local CPU/GPU hardware without internet dependency.
- **Model**: `intfloat/multilingual-e5-base` (768 dimensions, 12 layers, 768 hidden size).
- **Harness**: Local Python runner invoking ONNX Runtime or Sentence-Transformers.
- **Parameters**: `batch_size=32`, `max_length=512`, `normalize_embeddings=True`.
- **Target Metrics**: nDCG@5, MRR, Local Latency P50/P95 (ms), Local RAM consumption (MB).

---

## 3. EXP-AI-003, EXP-AI-004, EXP-AI-005: Gemini Embedding 2 Dimension Ablation

- **Objective**: Quantify the impact of representation dimension (768 vs 1536 vs 3072) on retrieval quality, latency, index size, and API token cost.
- **Provider**: Google Gemini API (`models/gemini-embedding-2` / `text-embedding-004`).
- **Configurations**:
  - `EXP-AI-003`: Dimension $d = 768$
  - `EXP-AI-004`: Dimension $d = 1536$
  - `EXP-AI-005`: Dimension $d = 3072$
- **Target Metrics**:
  - Retrieval: nDCG@5, P@5, MRR
  - Vector Index: Storage size in Qdrant (MB), Memory consumption (MB)
  - Latency: P50 and P95 search latency in Qdrant (ms), P50 and P95 API embedding latency (ms)
  - Telemetry: Billed token count per 1,000 queries

---

## 4. EXP-AI-101 .. EXP-AI-105: Constraint-Aware Recommendation Ablation

- **Objective**: Evaluate how sequentially applying operational academic constraints impacts the feasibility and human utility of supervisor recommendations.
- **Ablation Series**:
  1. `EXP-AI-101`: Semantic similarity only (unconstrained ranking).
  2. `EXP-AI-102`: Semantic + Lecturer Quota ceiling ($Q_{\text{rem}} > 0$).
  3. `EXP-AI-103`: Semantic + Department Eligibility filter.
  4. `EXP-AI-104`: Full operational constraint satisfaction (Quota + Eligibility + Capacity).
  5. `EXP-AI-105`: Full constraints + Grounded Evidence explanation cards.
- **Evaluation Metrics**:
  - Overloaded Recommendation Rate: Percentage of top-3 recommendations assigned to faculty who have already exceeded their supervision quota.
  - Ineligible Recommendation Rate: Percentage of top-3 recommendations assigned to outside departments without cross-department agreements.
  - Feasible Recommendation Rate: Percentage of recommended candidates who can be immediately assigned without constraint violations.
  - Human Acceptance Rate: Percentage of recommended supervisors accepted by student or department dean.
