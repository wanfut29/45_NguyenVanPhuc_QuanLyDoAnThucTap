# EXP-RUNNER-01: Reproducible Retrieval Experiment Runner

## 1. Description
This document describes the Reproducible Retrieval Experiment Runner (`tools/experiments/retrieval_runner.php`) implemented to fulfill the `EXP-READY-01` requirements. 
The runner executes local experiments over isolated synthetic or authorized empirical datasets to measure system retrieval effectiveness.

## 2. Features
- **Modes**: `LEXICAL`, `SEMANTIC_REAL`, `HYBRID`.
- **Fail Closed Gates**: 
  - Strictly rejects `SEMANTIC_REAL` mode if embedding provenance is `SIMULATED`.
  - Manifest validation: Verifies dataset SHA256 hashes against `dataset_manifest.json`.
  - Rejects if any files are missing, duplicates are found, or authorization scopes are missing.
- **Metrics**: 
  - Standard IR metrics: nDCG@10, MRR, P@5, P@10, Recall@K.
  - Security Metric: `UNAUTHORIZED_LEAKAGE_COUNT` (isolated from relevance scores).
  - Performance: `latency_total_s`, `latency_per_query_ms`.
- **Output**: JSON structured result containing runner/git versions, timestamps, counts, mode, provenance, metrics, and security counts.

## 3. Synthetic Fixture
A synthetic smoke test fixture is located at `tests/fixtures/synthetic_dataset/`. 
It contains pseudo-documents, pseudo-queries, and qrels solely to verify the mathematical soundness of metric functions and fail-closed gates without accessing production data.
**Label: SYNTHETIC**
No score generated from this fixture may be reported as a research claim or empirical effectiveness.

## 4. Usage
```bash
php tools/experiments/retrieval_runner.php \
    --dataset=tests/fixtures/synthetic_dataset \
    --mode=LEXICAL \
    --provenance=REAL_LOCAL
```

## 5. Security and Data Governance
- The runner makes NO schema changes.
- The runner is strictly read-only and relies on isolated extracted jsonl datasets.
- Unauthorized leakage metric measures compliance against actor-bound `authorization_context` explicitly provided in query fixtures.

## 6. Implementation Tests
Metric logic and security gate compliance are tested by `tools/experiments/runner_tests.php`.
Formulas correctly implement standard DCG discounts and exact match precisions.
