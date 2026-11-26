# M8 Intelligence Layer: Forensic Evidence & Technical Audit Report

**Project**: Smart-Thesis: Enterprise Academic Thesis Management Platform  
**Module**: M8 — Intelligence (AI-Assisted Academic Decision Support)  
**Status**: **INTEGRATED LOCAL RUNTIME VALIDATED (E2) | REAL DATA-R LABELS & CLOUD CREDITS PENDING**  
**Evidence Level**: **E2 (Integrated Local Qdrant Runtime & Real Live Provider Smoke Test)**  
**Date**: 2026-09-13 (Post-Audit Live Verification)  
**Sign-off Gate**: `GATE-M8-FREEZE` — **REVOKED / DEFERRED PENDING REAL DATA-R LABELS**  

---

## 1. Executive Summary & Audit Scorecard

Following **Forensic Evidence Audit M8/M9-EV1**, this document establishes the precise operational ground truth across all Intelligence subsystems:

```text
+-------------------------------------------------------------------------------+
|                             M8 EVIDENCE SCORECARD                             |
|  - Architectural Boundaries: PASS (E1 — Core Domain strictly isolated)         |
|  - Gemini Provider Reachability: E3-PARTIAL (Real network request to endpoint) |
|  - Gemini Model Execution:   BLOCKED_BY_PROVIDER_BILLING (HTTP 429 / NOT YET E3)|
|  - Real Local Qdrant Store:   PASS (E2 — v1.19.1 pinned, fallback=none default)|
|  - DATA-R Real Data:          PENDING (Protocol frozen; Current Real N = 0)   |
|  - Allocation Stability:      HEURISTIC ONLY (Universal theorem not claimed)  |
|  - M8 Freeze Status:          REVOKED / PENDING REAL DATA-R LABELS            |
+-------------------------------------------------------------------------------+
```

---

## 2. Research Questions & Forensic Verification

### RQ-AI-01: Sparse Lexical Retrieval vs. Dense Semantic Embedding
- **Evaluated Cohort**: 30 synthetic Computer Science thesis topics with 10 queries.
- **Labels**: Developer-assigned scale (0–3), not multi-rater faculty ground truth.
- **Finding**: Lexical TF-IDF achieved $P@5 = 0.4200$ and $nDCG@5 = 0.8413$ on domain terminology.
- **Safe Claim**: Hybrid retrieval is architecturally validated. Real semantic retrieval superiority claims are deferred until evaluated against expert-annotated real records.

### RQ-AI-02 & RQ-AI-03: Real Gemini Provider Evidence & Latency Honesty
- **Live Gemini Provider Execution (`EXP-AI-GEMINI-LIVE`)**:
  - Provider Reachability: **E3-PARTIAL** (Real internet transit to Google Cloud API confirmed).
  - Model Execution Status: **NOT YET E3** / **BLOCKED_BY_PROVIDER_BILLING**.
  - Scientific Effectiveness: **NOT E4** (Scientific evaluation cannot proceed without model inference vectors).
  - Network Request Target: `https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent`.
  - Secret Safety: API key loaded from environment; zero credentials committed or exposed.
  - HTTP Status: **HTTP 429** (`RESOURCE_EXHAUSTED`).
  - Provider Message: `"Your prepayment credits are depleted. Please go to AI Studio... to manage your project and billing."`
  - Latency Classification: **Error-path network round-trip** was measured at **1,532.71 ms** (Attempt 1) and **1,586.32 ms** (Attempt 2). This is network latency on the HTTP 429 error path, **NOT** model inference latency. Gemini model inference latency is **NOT MEASURED** pending billing resolution.
  - Multi-Attempt Evidence Artifact: [`research/ai/results/GEMINI_LIVE_EVIDENCE.json`](file:///home/ducph/Projects/Smart-Thesis/research/ai/results/GEMINI_LIVE_EVIDENCE.json).
- **Dimension 768 Selection**:
  - Retracted: Any claim that 768 is "mathematically optimal".
  - Safe Claim: Dimension 768 is the **standard engineering baseline** balancing index storage (3.0 KB/doc) against network bandwidth.

### RQ-AI-04 & RQ-AI-05: Real Local Qdrant Integration (Level E2)
- **Local Container**: `smart_qdrant` running on `http://127.0.0.1:6333`.
  - Pinned Image: `qdrant/qdrant:v1.19.1`
  - Image Digest: `sha256:12364fe851b9f17356fc88189fc06d1b521262e04659ec7345975b00c9246a10`
  - Build Commit: `6ab21cac18ebb6f4ae29102c7f8f5cc11affd5de`
- **Fallback Policy**:
  - Default Policy: `AI_VECTOR_FALLBACK=none` (unreachable Qdrant halts vector indexing and flags `degraded_mode = true` without silent in-memory substitution).
  - Explicit Fallback: `AI_VECTOR_FALLBACK=memory` permits in-memory fallback during local testing while maintaining `degraded_mode = true` telemetry.
- **Integration Test Suite**: `src/tests/test_m8_qdrant_e2.php` (7/7 PASS).
  - Versioned collections: `smart_thesis_topics_gemini_768_v1` and `1536_v1`.
  - Dimension mismatch: Qdrant correctly rejected 1536d vectors in 768d collection with **HTTP 400 Bad Request**.
  - Performance: 50 points indexed. Indexing P50 = **4.38 ms**, Query P50 = **1.06 ms**, Query P95 = **1.80 ms**.
  - Evidence Artifact: [`research/ai/results/QDRANT_E2_EVIDENCE.json`](file:///home/ducph/Projects/Smart-Thesis/research/ai/results/QDRANT_E2_EVIDENCE.json).

---

## 3. Allocation Subsystem Audit (Gale-Shapley Heuristic)

- **Property-Based Verification (`EXP-ALLOC-PROPERTY-50`)**:
  - Evaluated **50 randomized synthetic market instances** (20–60 students, 5–15 supervisors, quotas 2–6) via `src/tests/test_m85_property_based_allocation.php`.
  - Invariant 1 (Single Assignment): **0 violations** across all 50 instances.
  - Invariant 2 (Quota Capacity): **0 capacity violations** across all 50 instances.
  - Invariant 3 (Determinism): Confirmed bit-identical outputs across identical input matrices.
  - Empirical Blocking Pairs: 50/50 instances exhibited 0 blocking pairs under independent quotas.
- **Theoretical Scope**:
  - Universal stability theorem is **NOT CLAIMED**.
  - Documented strictly as a **DA-based constraint-aware allocation heuristic**.
  - Evidence Artifact: [`research/ai/results/ALLOCATION_PROPERTY_TESTS.json`](file:///home/ducph/Projects/Smart-Thesis/research/ai/results/ALLOCATION_PROPERTY_TESTS.json).

---

## 4. Real DATA-R Preparation & Governance

- **Governance Documentation**:
  - Acquisition Protocol: [`DATA_R_ACQUISITION_PROTOCOL.md`](file:///home/ducph/Projects/Smart-Thesis/research/ai/DATA_R_ACQUISITION_PROTOCOL.md)
  - Sampling Power Analysis: [`SAMPLING_RATIONALE.md`](file:///home/ducph/Projects/Smart-Thesis/research/ai/SAMPLING_RATIONALE.md)
  - Expert Annotation & Rubric: [`GOLD_SET_PROTOCOL.md`](file:///home/ducph/Projects/Smart-Thesis/research/ai/GOLD_SET_PROTOCOL.md)
- **Sample Size Accounting**:
  - Current Real Records: **$N_{\text{actual}} = 0$** (Protocol frozen; ingestion pending institutional approval).
  - Minimum Useful Sample: **$N_{\text{min}} = 150$** (Corpus) + **30** (Queries).
  - Target Sampling Size: **$N_{\text{target}} \le 500$** (Corpus) + **100** (Queries).

---

## 5. Failure Independence & Core Protection

- Automated Suite: `src/tests/test_failure_independence.php` (PASS).
  - **Gemini Cloud Outage**: Core topic registration transaction committed cleanly; AI failure was caught and marked `FAILED_RETRYABLE` with zero rollback of Core state.
  - **EVM Blockchain Outage**: Core grade finalization committed cleanly; anchor failure was queued for background retry.

---

## 6. Gate Determination

- `GATE-M8-FREEZE`: **REVOKED**.
- Certification: **M8 Integrated Local Runtime (Level E2) Certified**.
- Full scientific freeze requires: Institutional ingestion of real DATA-R records and multi-rater inter-annotator agreement evaluation.
