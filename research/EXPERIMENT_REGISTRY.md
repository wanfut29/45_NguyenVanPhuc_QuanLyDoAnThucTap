# Master Experiment Registry

In accordance with **Rule 7**, every experimental trial executed within the Smart-Thesis research program must be formally registered and assigned an immutable experiment ID. No metric or result may be reported in research papers or documentation without a corresponding entry in this registry.

---

## 1. Registry Schema

Each experiment record tracks:
- `experiment_id`: Unique identifier (`EXP-AI-XXX`, `EXP-ALLOC-XXX`, `EXP-TRUST-XXX`)
- `git_commit`: Exact Git commit SHA at time of test run
- `dataset_id` & `dataset_hash`: Dataset identifier, version, and SHA-256 integrity hash
- `model` & `model_version`: Exact algorithmic model or embedding provider code
- `dimension` & `parameters`: Vector dimension, temperature, batch size, seed
- `runtime_environment`: Host OS, CPU, RAM, Docker container IDs, PHP/Python version
- `started_at` & `finished_at`: ISO 8601 timestamps
- `metrics`: Quantitative outcomes (P@K, nDCG@K, Gas, Latency)
- `artifact_paths`: Relative path to raw result files (CSV, JSONL, logs)

---

## 2. Planned Experiment Catalog

### M8 Intelligence: Semantic Retrieval Baselines & Ablations
| Experiment ID | Focus Area | Model / Strategy | Parameters | Status | Target Metric |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **EXP-AI-001** | Lexical Baseline | TF-IDF + Cosine | Top-5, unigram+bigram | `PLANNED` | P@5, R@5, nDCG@5, MRR |
| **EXP-AI-002** | Local Multilingual | Multilingual-E5-Base | 768 dim, Cosine, Local CPU | `PLANNED` | P@5, nDCG@5, Latency |
| **EXP-AI-003** | Cloud Embedding | Gemini Embedding 2 | 768 dim, Free Tier | `PLANNED` | P@5, nDCG@5, Cost, Latency |
| **EXP-AI-004** | Dimension Ablation | Gemini Embedding 2 | 1536 dim | `PLANNED` | nDCG@5, Index Size, Latency |
| **EXP-AI-005** | Dimension Ablation | Gemini Embedding 2 | 3072 dim | `PLANNED` | nDCG@5, Index Size, Latency |

### M8 Intelligence: Constraint-Aware Recommendation Ablations
| Experiment ID | Configuration | Constraints Applied | Reranking Logic | Status | Target Metric |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **EXP-AI-101** | Pure Semantic | None | Raw similarity rank | `PLANNED` | Overload rate, acceptance |
| **EXP-AI-102** | Semantic + Quota | Lecturer quota cap ($Q_{rem} > 0$) | Drop overloaded candidates | `PLANNED` | Feasible rate, Top-1 rank |
| **EXP-AI-103** | Semantic + Eligibility | Student eligibility & Dept | Hard filter on prerequisites | `PLANNED` | Prerequisite violation rate |
| **EXP-AI-104** | Full Operational | Quota + Eligibility + Capacity | Hard filter + penalty score | `PLANNED` | Zero-violation feasibility |
| **EXP-AI-105** | Explainable UI | Full Constraints + Evidence | Grounded evidence cards | `PLANNED` | Human acceptance & override |

### Allocation Subsystem: Matching Analysis
| Experiment ID | Algorithm | Constraint Model | Side-Two Ranking | Status | Target Metric |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **EXP-ALLOC-001**| Gale-Shapley (DA) | Student-Topic Many-to-One | GPA + Prerequisite Priority | `PLANNED` | Assigned rank, blocking pairs |
| **EXP-ALLOC-002**| FCFS Baseline | First-Come First-Served | Chronological timestamp | `PLANNED` | Unmatched rate, fairness |
| **EXP-ALLOC-003**| Coupled Quota DA | Faculty Quota & Topic Capacity | Coupled regional quota heuristic | `PLANNED` | Quota violations, Gini coeff |

### M9 Trust: Blockchain & Merkle Batching
| Experiment ID | Network | Anchoring Scheme | Batch Size ($N$) | Status | Target Metric |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **EXP-TRUST-001**| Anvil / Sepolia | Merkle Root Batch | $N \in \{1, 10, 25, 50, 100, 250\}$ | `PLANNED` | Amortized Gas/Record |
| **EXP-TRUST-002**| Ethereum Sepolia | Single Root Anchor | $N = 1$ | `PLANNED` | Total Gas, Inclusion Time |
| **EXP-TRUST-003**| Off-chain | W3C Verifiable Credential | $N = 1$ | `PLANNED` | Verification Latency (ms) |
| **EXP-TRUST-004**| OpenSSL / RFC3161| TSA + RSA-2048 Baseline | $N = 1$ | `PLANNED` | Verification Latency (ms) |

### M9 Trust: Adversarial Tamper & Fault Recovery
| Experiment ID | Attack Scenario | Tampered Target | Expected Result | Status |
| :--- | :--- | :--- | :--- | :--- |
| **EXP-TRUST-T01**| Clean Baseline | Untampered canonical artifact | Verification PASS (HTTP 200) | `PLANNED` |
| **EXP-TRUST-T02**| 1-Byte Payload Tamper | Changed byte in serialized JSON | Hash mismatch, REJECT | `PLANNED` |
| **EXP-TRUST-T03**| Modified Credential | Tampered grade or student name | Signature mismatch, REJECT | `PLANNED` |
| **EXP-TRUST-T04**| Forged Issuer Key | Signed with unauthorized private key | Public key unverified, REJECT | `PLANNED` |
| **EXP-TRUST-T05**| Invalid Merkle Proof | Altered sibling hash in proof path | Root mismatch, REJECT | `PLANNED` |
| **EXP-TRUST-T06**| Revoked Credential | Valid proof but flagged in Revocation Registry | Status REVOKED, REJECT | `PLANNED` |
| **EXP-TRUST-T07**| Superseded Credential | Valid old version replaced by new version | Status SUPERSEDED | `PLANNED` |

---

## 3. Logged Executions

### M8.3: Semantic Retrieval & Embedding Dimension Ablation (2026-09-12)
- **Artifact**: `research/ai/results/EXP_AI_RETRIEVAL_BENCHMARK.json`
- **Harness**: `src/modules/Intelligence/Tests/benchmark_retrieval_suite.php`
- **Dataset**: 30 synthetic Computer Science topics, 10 synthetic queries (Local Dev Fixture, Real DATA-R pending)
- **Execution Mode**: `SYNTHETIC_BENCHMARK` / `MOCK` (Deterministic Local Mock Vectors, No external Gemini API calls)

| Experiment ID | Model / Provider | Dimension | P@5 | R@5 | nDCG@5 | MRR | Latency P50 (ms) | Storage (KB/doc) | Execution Mode |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **EXP-AI-001** | TF-IDF + Cosine (Lexical) | — | 0.4200 | 0.7750 | 0.8413 | 1.0000 | 0.040 ms | 0.0 KB | `SYNTHETIC_BENCHMARK` |
| **EXP-AI-002** | Local E5 (Mock Vector) | 768 | 0.0800 | 0.1500 | 0.1281 | 0.1283 | 0.901 ms | 3.0 KB | `MOCK` |
| **EXP-AI-003** | Gemini 2 (Local Mock) | 768 | 0.0800 | 0.1417 | 0.0967 | 0.1833 | 0.837 ms | 3.0 KB | `MOCK` |
| **EXP-AI-004** | Gemini 2 (Local Mock) | 1536 | 0.0800 | 0.1417 | 0.1069 | 0.2333 | 1.603 ms | 6.0 KB | `MOCK` |
| **EXP-AI-005** | Gemini 2 (Local Mock) | 3072 | 0.0800 | 0.1417 | 0.1069 | 0.2333 | 3.294 ms | 12.0 KB | `MOCK` |

---

### M8.4: Constraint-Aware Supervisor Recommendation Ablation (2026-09-12)
- **Artifact**: `research/ai/results/EXP_AI_RECOMMENDATION_BENCHMARK.json`
- **Harness**: `src/modules/Intelligence/Tests/benchmark_recommendation_suite.php`
- **Cohort**: 25 Synthetic Faculty, 12 Synthetic Proposals
- **Execution Mode**: `SYNTHETIC_BENCHMARK` (Local in-memory reranking)

| Experiment ID | Configuration Description | Overload Rate | Ineligible Rate | Feasible Rate | Mean Sem@3 | Top-1 Preserve | Latency P50 (ms) | Execution Mode |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **EXP-AI-101** | Semantic Only (Unconstrained) | 30.6% | 50.0% | 33.3% | 0.2541 | 100.0% | 3.703 ms | `SYNTHETIC_BENCHMARK` |
| **EXP-AI-102** | Semantic + Quota Cap ($Q_{rem} > 0$) | 0.0% | 58.3% | 41.7% | 0.2194 | 66.7% | 3.344 ms | `SYNTHETIC_BENCHMARK` |
| **EXP-AI-103** | Semantic + Dept Eligibility | 33.3% | 0.0% | 66.7% | 0.2110 | 100.0% | 0.982 ms | `SYNTHETIC_BENCHMARK` |
| **EXP-AI-104** | Full Operational Constraints | 0.0% | 0.0% | 100.0% | 0.1566 | 66.7% | 0.964 ms | `SYNTHETIC_BENCHMARK` |
| **EXP-AI-105** | Full Constraints + Grounded Evidence | 0.0% | 0.0% | 100.0% | 0.1566 | 66.7% | 0.993 ms | `SYNTHETIC_BENCHMARK` |

---

### M8.5: Formal Allocation Mechanism Benchmark (2026-09-12)
- **Artifact**: `research/ai/results/EXP_ALLOCATION_BENCHMARK.json`
- **Harness**: `src/modules/Intelligence/Tests/benchmark_allocation_suite.php`
- **Cohort**: 60 Synthetic Students, 15 Synthetic Supervisors, 3 Departments
- **Execution Mode**: `SYNTHETIC_BENCHMARK` (Empirical cohort test; stability theorem is not formally proved under coupled quotas)

| Experiment ID | Mechanism | Blocking Pairs | Avg Student Rank | Top-1 % | Top-2 % | Quota Violations | Latency (ms) | Execution Mode |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **EXP-ALLOC-001** | First-Come First-Served (FCFS) | 66 | 2.350 | 25.0% | 56.7% | 0 | 0.093 ms | `SYNTHETIC_BENCHMARK` |
| **EXP-ALLOC-002** | Greedy Mutual Utility | 9 | 2.383 | 26.7% | 56.7% | 0 | 0.203 ms | `SYNTHETIC_BENCHMARK` |
| **EXP-ALLOC-003** | Constraint-Aware Gale-Shapley (CAGS) | 0 | 2.350 | 25.0% | 56.7% | 0 | 0.105 ms | `SYNTHETIC_BENCHMARK` |

---

### M8.6: Operational Telemetry & Cost Model Verification (2026-09-12)
- **Artifact**: `research/ai/results/EXP_AI_TELEMETRY_COST.json`
- **Harness**: `src/modules/Intelligence/Tests/benchmark_telemetry_cost_suite.php`
- **Volume**: 50 Indexed Theses, 100 Online Screening Queries, 100 Recommendation Requests (60,241 Characters Processed)
- **Execution Mode**: `SYNTHETIC_BENCHMARK` & `DERIVED_CALCULATION` (Token count = `mb_strlen` heuristic; Observed Provider Charge = NOT MEASURED)

| Metric Area | Parameter | Empirical Value | Theoretical Production Cost | Free Tier Status | Execution Mode |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Offline Indexing** | Throughput | 2,907.5 docs/sec | — | Zero Cost | `SYNTHETIC_BENCHMARK` |
| **Online Screening** | Latency P50 / P95 / P99 | 47.9 / 74.2 / 1065.4 ms | $0.0508 / 10,000 queries | Projected Free Tier | `SYNTHETIC_BENCHMARK` |
| **Supervisor Recommendation** | Latency P50 / P95 / P99 | 48.9 / 142.4 / 1111.2 ms | $0.0436 / 10,000 requests | Projected Free Tier | `SYNTHETIC_BENCHMARK` |
| **Annual Budget (1,000 Students)** | Combined Usage | ~500,000 chars/year | < $0.01 USD / year | Projected Free Tier | `DERIVED_CALCULATION` |

---

### M9.4: Merkle Tree Batch Scaling & Trust Baselines (2026-09-12)
- **Artifact**: `research/trust/results/EXP_TRUST_BATCH_SCALING.json`
- **Harness**: `src/modules/Trust/Tests/benchmark_merkle_batch.php`
- **Execution Mode**: `SYNTHETIC_BENCHMARK` (Local CPU tree build + simulated EVM gas constant 45,437 gas)

| Experiment ID | Focus Area | Parameters | Total Gas | Amortized Gas / Record | Proof Size | Execution Mode |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| **EXP-TRUST-001** | Merkle Batch Scaling | $N = 1$ | 45,437 gas (Sim) | 45,437.00 gas | 0 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-001** | Merkle Batch Scaling | $N = 10$ | 45,437 gas (Sim) | 4,543.70 gas | 128 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-001** | Merkle Batch Scaling | $N = 25$ | 45,437 gas (Sim) | 1,817.48 gas | 160 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-001** | Merkle Batch Scaling | $N = 50$ | 45,437 gas (Sim) | 908.74 gas | 192 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-001** | Merkle Batch Scaling | $N = 100$ | 45,437 gas (Sim) | **454.37 gas** (Formula) | 224 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-001** | Merkle Batch Scaling | $N = 250$ | 45,437 gas (Sim) | 181.75 gas | 256 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-002** | Trust Baselines | TRUST-A (PKI+TSA) | 0 gas | 0.00 gas | 768 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-002** | Trust Baselines | TRUST-B (Ed25519 VC)| 0 gas | 0.00 gas | 64 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-002** | Trust Baselines | TRUST-C (Single Anchor)| 45,437 gas (Sim) | 45,437.00 gas | 96 bytes | `SYNTHETIC_BENCHMARK` |
| **EXP-TRUST-002** | Trust Baselines | TRUST-D (Merkle Batch)| 45,437 gas (Sim) | 454.37 gas | 288 bytes | `SYNTHETIC_BENCHMARK` |

---

### M9.5: Adversarial Tamper Detection Suite (2026-09-12)
- **Artifact**: `research/trust/results/EXP_TRUST_TAMPER_SUITE.json`
- **Harness**: `src/modules/Trust/Tests/benchmark_tamper_suite.php`
- **Tamper Detection Outcome**: **All 7 defined adversarial test cases were rejected** (0.0% False Acceptance in evaluated cases)
- **Execution Mode**: `UNIT_TEST` / `SYNTHETIC_BENCHMARK`

| Experiment ID | Attack Surface Description | Expected Security Outcome | Actual System Behavior | Execution Mode |
| :--- | :--- | :---: | :---: | :---: |
| **EXP-TRUST-T01** | Clean Authentic Baseline | `VERIFIED_VALID` | `VERIFIED_VALID` | `UNIT_TEST` |
| **EXP-TRUST-T02** | 1-Byte Payload Tamper | `REJECT_INVALID_SIGNATURE` | `REJECT_INVALID_SIGNATURE` | `UNIT_TEST` |
| **EXP-TRUST-T03** | Altered Academic Grade (8.75 $\to$ 9.50) | `REJECT_INVALID_SIGNATURE` | `REJECT_INVALID_SIGNATURE` | `UNIT_TEST` |
| **EXP-TRUST-T04** | Forged Issuer Key (Adversary Keypair) | `REJECT_INVALID_SIGNATURE` | `REJECT_INVALID_SIGNATURE` | `UNIT_TEST` |
| **EXP-TRUST-T05** | Sibling Hash Bit-Flip in Merkle Proof | `REJECT_PROOF_MISMATCH` | `REJECT_PROOF_MISMATCH` | `UNIT_TEST` |
| **EXP-TRUST-T06** | Revoked Credential Query | `REJECT_REVOKED` | `REJECT_REVOKED` | `UNIT_TEST` |
| **EXP-TRUST-T07** | Superseded Credential Version Query | `FLAG_SUPERSEDED` | `FLAG_SUPERSEDED` | `UNIT_TEST` |

---

### M8.7: Live Gemini Provider & Local Qdrant Runtime (2026-09-13)
- **Artifacts**: `research/ai/results/GEMINI_LIVE_EVIDENCE.json`, `research/ai/results/QDRANT_E2_EVIDENCE.json`
- **Harnesses**: Live smoke test script (`src/modules/Intelligence/Tests/benchmark_gemini_live.php`), `src/tests/test_m8_qdrant_e2.php`
- **Execution Mode**: `REAL_PROVIDER_EXTERNAL` (Gemini API) & `LOCAL_INTEGRATED_E2` (Qdrant Docker Container)

| Experiment ID | Component / Target | Parameter | Observed Status / Metric | Latency Metric | Execution Mode |
| :--- | :--- | :--- | :--- | :---: | :---: |
| **EXP-AI-GEMINI-LIVE** | Gemini Cloud API | `gemini-embedding-2` | HTTP 429 RESOURCE_EXHAUSTED (credits depleted) | 1,532.71 ms / 1,586.32 ms (error-path network RTT; model inference NOT MEASURED) | `REAL_PROVIDER_EXTERNAL` |
| **EXP-AI-QDRANT-E2** | Local Qdrant Container | 50 points, 768d | v1.19.1 pinned; 7/7 tests passed; fallback=none default; dimension collision rejected | 1.057 ms (query P50) | `LOCAL_INTEGRATED_E2` |

---

### M8.8: Property-Based Allocation Invariants (2026-09-13)
- **Artifact**: `research/ai/results/ALLOCATION_PROPERTY_TESTS.json`
- **Harness**: `src/tests/test_m85_property_based_allocation.php`
- **Execution Mode**: `LOCAL_SYNTHETIC` (50 randomized market instances, 20–60 students, 5–15 supervisors)

| Experiment ID | Instances Evaluated | Invariant 1 (Single Assignment) | Invariant 2 (Quota Limit) | Invariant 3 (Determinism) | Execution Mode |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **EXP-ALLOC-PROPERTY-50**| 50 | 0 violations (100% PASS) | 0 violations (100% PASS) | Bit-identical outputs | `LOCAL_SYNTHETIC` |

---

### M9.6: Real Local EVM Runtime, RFC 8785 Standards & Robust Merkle Benchmark (2026-09-13)
- **Artifacts**: `research/trust/results/REAL_LOCAL_EVM_EVIDENCE.json`, `research/trust/RFC8785_CONFORMANCE_REPORT.md`, `research/trust/results/EXP_TRUST_MERKLE_CPU_BENCHMARK.json`
- **Harnesses**: `research/trust/scripts/deploy_and_test_local_evm.js`, `src/tests/test_m9_rfc8785_conformance.php`, `src/modules/Trust/Tests/benchmark_merkle_cpu_robust.php`
- **Execution Mode**: `LOCAL_INTEGRATED_E2` (Ganache Chain ID 1337), `STANDARDS_CONFORMANCE` (RFC 8785 Suite), `LOCAL_CPU_BENCHMARK` (100 repetitions), `PUBLIC_TESTNET` (Sepolia)

| Experiment ID | Target / Operation | Parameter | Measured Outcome / Receipt | Latency / Gas | Execution Mode |
| :--- | :--- | :---: | :--- | :---: | :---: |
| **EXP-TRUST-EVM-E2** | Contract Deployment | — | Tx 0x67b6... (Block 6) | 604,966 gas | `LOCAL_INTEGRATED_E2` |
| **EXP-TRUST-EVM-E2** | anchorRoot (Single) | $N = 1$ | Tx 0x3522... (Block 7) | 115,898 gas | `LOCAL_INTEGRATED_E2` |
| **EXP-TRUST-EVM-E2** | anchorRoot (Batch) | $N = 50$ | Tx 0x8059... (Block 8) | 115,898 gas (2,317.96 gas/rec) | `LOCAL_INTEGRATED_E2` |
| **EXP-TRUST-RFC8785** | JCS Standards Conformance | 11 vectors | 11/11 PASS (Preservation, IEEE-754, UTF-16) | Deterministic | `STANDARDS_CONFORMANCE` |
| **EXP-TRUST-MERKLE-CPU-ROBUST**| Merkle Tree Build | $N = 250$ | 100 repetitions | 0.1810 ms (P50) | `LOCAL_CPU_BENCHMARK` |
| **EXP-TRUST-MERKLE-CPU-ROBUST**| Proof Verification| $N = 250$ | 100 repetitions | 0.0048 ms (P50), 0.0059 ms (P95) | `LOCAL_CPU_BENCHMARK` |
| **EXP-TRUST-SEPOLIA** | Ethereum Sepolia Broadcast | — | BLOCKED / NOT DEPLOYED (Zero testnet keys configured) | 0 gas | `PUBLIC_TESTNET` |
