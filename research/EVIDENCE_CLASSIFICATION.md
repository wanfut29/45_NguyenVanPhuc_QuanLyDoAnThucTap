# Master Evidence Classification Matrix (M8 & M9)

In accordance with **Forensic Evidence Audit M8/M9-EA**, this document classifies every experiment claimed in Smart-Thesis M8 and M9 into rigorous execution modes.

Execution Modes:
- `REAL_PROVIDER`: Genuine external cloud API call (e.g. Google Cloud, OpenAI).
- `LOCAL_MODEL`: Genuine local neural model executed on local hardware (e.g. PyTorch, ONNX, llama.cpp).
- `LOCAL_EVM`: Real EVM node running locally (Anvil / Hardhat / Ganache).
- `SEPOLIA_REAL_TX`: Genuine transaction broadcast and confirmed on Ethereum Sepolia testnet.
- `MOCK`: Provider mocked via deterministic local code / stubs.
- `FAKE`: Fabricated output without execution.
- `SYNTHETIC_BENCHMARK`: Programmatic benchmark executed on synthetic in-memory fixtures.
- `UNIT_TEST`: Automated unit/component test assertions.
- `DERIVED_CALCULATION`: Formulaic or arithmetic projection.

---

## Experiment Classification Table

| Experiment | Input Dataset | Provider | Execution Mode | Real External Call | Raw Artifact | Safe Claim |
| :--- | :--- | :--- | :--- | :---: | :--- | :--- |
| **EXP-AI-001** | 30 synthetic thesis topics, 10 synthetic queries | Internal PHP TF-IDF Engine | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_RETRIEVAL_BENCHMARK.json` | Baseline lexical ranking harness demonstrated on 30 synthetic topics. |
| **EXP-AI-002** | 30 synthetic thesis topics, 10 synthetic queries | Deterministic Mock Vector Generator | `MOCK` | NO | `EXP_AI_RETRIEVAL_BENCHMARK.json` | Mock vector interface harness validation (not real Multilingual-E5 neural output). |
| **EXP-AI-003** | 30 synthetic thesis topics, 10 synthetic queries | Deterministic Mock Vector Generator (`$isMock=true`) | `MOCK` | NO | `EXP_AI_RETRIEVAL_BENCHMARK.json` | Mock adapter retrieval harness tested at 768d without external API connectivity. |
| **EXP-AI-004** | 30 synthetic thesis topics, 10 synthetic queries | Deterministic Mock Vector Generator (`$isMock=true`) | `MOCK` | NO | `EXP_AI_RETRIEVAL_BENCHMARK.json` | Mock vector retrieval harness tested at 1536d. Storage/timing reflects in-memory array operations. |
| **EXP-AI-005** | 30 synthetic thesis topics, 10 synthetic queries | Deterministic Mock Vector Generator (`$isMock=true`) | `MOCK` | NO | `EXP_AI_RETRIEVAL_BENCHMARK.json` | Mock vector retrieval harness tested at 3072d. Storage/timing reflects in-memory array operations. |
| **EXP-AI-101** | 25 synthetic faculty, 12 synthetic proposals | Mock Vector + In-memory Reranker | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_RECOMMENDATION_BENCHMARK.json` | Unconstrained baseline observed 30.6% overload and 50.0% department mismatches on synthetic cohort. |
| **EXP-AI-102** | 25 synthetic faculty, 12 synthetic proposals | Mock Vector + Quota Filter | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_RECOMMENDATION_BENCHMARK.json` | Quota penalty logic eliminated overloads from top ranks on the evaluated synthetic test cases. |
| **EXP-AI-103** | 25 synthetic faculty, 12 synthetic proposals | Mock Vector + Dept Filter | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_RECOMMENDATION_BENCHMARK.json` | Department filter strictly excluded out-of-department faculty across the evaluated test cases. |
| **EXP-AI-104** | 25 synthetic faculty, 12 synthetic proposals | Mock Vector + Combined Constraints | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_RECOMMENDATION_BENCHMARK.json` | 0 constraint violations were observed across the 12 evaluated synthetic test cases. |
| **EXP-AI-105** | 25 synthetic faculty, 12 synthetic proposals | Mock Vector + Grounded Evidence Cards | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_RECOMMENDATION_BENCHMARK.json` | Explanatory evidence cards constructed with load and keyword tokens on synthetic test cases. |
| **EXP-ALLOC-001** | 60 synthetic students, 15 synthetic faculty | FCFS In-memory Simulator | `SYNTHETIC_BENCHMARK` | NO | `EXP_ALLOCATION_BENCHMARK.json` | First-come first-served produced 66 blocking pairs on the synthetic 60-student cohort. |
| **EXP-ALLOC-002** | 60 synthetic students, 15 synthetic faculty | Greedy Utility Maximizer | `SYNTHETIC_BENCHMARK` | NO | `EXP_ALLOCATION_BENCHMARK.json` | Greedy utility heuristic produced 9 blocking pairs on the synthetic 60-student cohort. |
| **EXP-ALLOC-003** | 60 synthetic students, 15 synthetic faculty | GaleShapleyMatcher | `SYNTHETIC_BENCHMARK` | NO | `EXP_ALLOCATION_BENCHMARK.json` | Gale-Shapley implementation achieved 0 blocking pairs on the evaluated synthetic cohort. |
| **EXP-AI-TELEMETRY**| 50 indexed docs, 200 synthetic requests | SqlTelemetryAdapter (In-memory buffer) | `SYNTHETIC_BENCHMARK` | NO | `EXP_AI_TELEMETRY_COST.json` | Telemetry logging pipeline buffered 200 events in memory without throwing uncaught exceptions. |
| **EXP-AI-COST** | Character count projections | Theoretical Formula ($0.00002 / 1k chars) | `DERIVED_CALCULATION` | NO | `EXP_AI_TELEMETRY_COST.json` | Mathematical multiplication of character volume by published Gemini pricing formula. |
| **EXP-TRUST-001** | N in {1, 10, 25, 50, 100, 250} synthetic credentials | MerkleTree (PHP) + EvmBlockchainAdapter | `SYNTHETIC_BENCHMARK` | NO | `EXP_TRUST_BATCH_SCALING.json` | Merkle tree assembly & proof verification executed on local CPU; gas is derived from EVM simulation. |
| **EXP-TRUST-002** | 4 Architectural Baselines | Local CPU implementations | `SYNTHETIC_BENCHMARK` | NO | `EXP_TRUST_BATCH_SCALING.json` | Comparative CPU timing & storage byte counts measured on local runtime for 4 prototype designs. |
| **EXP-TRUST-T01** | Clean signed credential | OpenSslCredentialSigner + Verifier | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Authentic credential prototype verified successfully in local test harness. |
| **EXP-TRUST-T02** | 1-Byte modified payload | OpenSslCredentialSigner + Verifier | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Altered JSON payload failed signature verification as expected in test harness. |
| **EXP-TRUST-T03** | Altered grade field | OpenSslCredentialSigner + Verifier | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Altered numerical grade failed signature verification as expected in test harness. |
| **EXP-TRUST-T04** | Adversary keypair signature | OpenSslCredentialSigner + Verifier | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Forged key signature rejected by verification service in test harness. |
| **EXP-TRUST-T05** | Flipped bit in sibling hash | MerkleProof + Verifier | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Corrupted Merkle proof path rejected by inclusion verifier in test harness. |
| **EXP-TRUST-T06** | Revoked credential status | CredentialVerificationService | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Revoked status flag rejected by verification service in test harness. |
| **EXP-TRUST-T07** | Superseded credential status | CredentialVerificationService | `UNIT_TEST` | NO | `EXP_TRUST_TAMPER_SUITE.json` | Superseded status flag returned transparently by verification service in test harness. |

---

## Provenance & Scientific Evaluation Disclaimer (Defect D06 Remediation)

> [!WARNING]
> **EVIDENCE_CLASS: SYNTHETIC_MOCK_ONLY — NOT_CERTIFIED_FOR_SCIENTIFIC_EFFECTIVENESS**
> 
> - **Zero Real Records Evaluated (DATA-R real records = 0)**: Benchmark experiments `EXP-AI-001` through `EXP-AI-005`, `EXP-AI-101` through `EXP-AI-105`, and `EXP-ALLOC-001` through `EXP-ALLOC-003` were executed entirely on synthetic, developer-authored in-memory fixtures. No real historical student or thesis records from the institution (`DATA-R`) were processed.
> - **Obsolete Simulation Pattern (`$isMock=true`) Strictly Rejected**: Historical benchmark runs utilized an in-memory simulation flag (`$isMock=true`). In the production runtime codebase, simulated mock vectors are strictly forbidden in product retrieval routes; `GeminiEmbeddingAdapter` enforces strict API contracts and throws `GEMINI_CONTRACT_INVALID` if mock vector flags or invalid models are passed.
> - **Empirical Scientific Evaluation Pending**: Metrics ($P@5$, $nDCG@5$) and dimension comparisons (768 vs 1536 vs 3072) recorded in synthetic JSON artifacts (`EXP_AI_RETRIEVAL_BENCHMARK.json`) demonstrate pipeline functional correctness and algorithmic boundary compliance only. They must NOT be cited as empirical proof of model retrieval accuracy or scientific effectiveness in production.
