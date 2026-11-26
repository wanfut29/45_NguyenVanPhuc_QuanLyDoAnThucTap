# EXP-AI-TELEMETRY: Operational Telemetry & Cost Model Verification Report

## 1. Experimental Overview & Workload Design

This benchmark empirical evaluates the operational latency, throughput, token volume, and hosting economics of the M8 Intelligence layer under simulated university workloads:

1. **Offline Batch Indexing**: Batch processing and vectorization of 50 thesis topics into local Qdrant collection.
2. **Workload A (Online Duplication Screening)**: 100 queries searching vector database for semantic similarity.
3. **Workload B (Online Supervisor Recommendation)**: 100 requests combining embedding generation, candidate filtering, quota penalty calculation, and grounded evidence construction.

---

## 2. Quantitative Latency & Throughput Metrics

| Operation / Workload | Sample Count | Throughput | Latency P50 | Latency P95 | Latency P99 |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Offline Thesis Indexing** | 50 docs | **2907.5 docs/sec** | — | — | — |
| **Online Duplication Screening** | 100 queries | — | **47.872 ms** | **74.205 ms** | **1065.379 ms** |
| **Online Supervisor Recommendation** | 100 requests | — | **48.904 ms** | **142.422 ms** | **1111.245 ms** |

---

## 3. Economic Cost & Capacity Analysis (Audited)

- **Cost Classification**:
  - **OBSERVED PROVIDER CHARGE**: **NOT MEASURED** (Real Gemini cloud API has not been executed; all 200 operations ran in-memory via mock adapter).
  - **ESTIMATED PAID-EQUIVALENT COST**: Projections calculated using Google's published pay-as-you-go text embedding rate of **$0.00002 per 1,000 characters**:
    - Estimated cost per 10,000 Duplication Screenings (~2.54M chars): **$0.0508 USD**
    - Estimated cost per 10,000 Supervisor Recommendations (~2.18M chars): **$0.0436 USD**
    - Theoretical annual cost for 1,000 students (~500k chars): **$0.01 USD**
  - **FREE-TIER PROJECTED COST**: **$0.00 USD** if operated under Google Cloud promotional free tier. The static assumption of 1,500 RPM is unverified for this project.
- **Token Accounting Note**: Input volume was measured via character count (`mb_strlen`), not provider usage metadata or an official tokenizer.
- **Telemetry Verification**: All 200 AI operations produced non-blocking structured audit logs capturing `request_id`, `provider`, `model`, `dimension`, character volume, and `latency_ms`.

---

## 4. Operational Findings

1. **Non-Blocking Telemetry**: The telemetry adapter successfully recorded operational events into memory without blocking core transactional paths when the database connection was unconfigured.
2. **Character-Based Economic Sustainability**: At 500,000 characters annually for 1,000 students, theoretical embedding cost is negligible (< $0.05 USD/year) regardless of tier.
