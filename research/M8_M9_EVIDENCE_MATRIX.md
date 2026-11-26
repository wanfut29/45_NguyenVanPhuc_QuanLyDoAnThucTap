# M8 & M9 Forensic Evidence Matrix

## 1. Evidence Level Definitions

- **E0 (Design Only)**: Architecture specification, interface definitions, or uncompiled code files without automated test verification.
- **E1 (Unit / Deterministic Local Test)**: Executable source code verified by deterministic unit tests or local in-memory mocks without external dependencies.
- **E2 (Integrated Local Runtime Test)**: End-to-end integration verified against local daemons/databases (e.g. local MySQL, local Qdrant container, local Anvil EVM node).
- **E3 (Real External Provider / Testnet Execution)**: Confirmed execution against external third-party infrastructure (Google Gemini API, Ethereum Sepolia testnet) with recorded receipts/tx hashes.
- **E4 (Research Evaluation on DATA-R + Expert Ground Truth)**: Empirical scientific evaluation executed on real institutional dataset (`DATA-R`) with multi-rater gold labels and inter-annotator agreement metrics (Fleiss' Kappa).

---

## 2. Forensic Capability Matrix

| Capability | Implemented | Evidence Level | Dataset | External Runtime | Safe Claim |
| :--- | :---: | :---: | :--- | :--- | :--- |
| **Gemini Embedding Adapter** | YES | **E1** | In-memory string fixtures | Local CPU Mock (`$isMock=true` historical) | Adapter architecture, timeout handling, and vector parsing are implemented and verified via deterministic local mocks. Real Gemini cloud API connectivity is unexecuted in test suites. In production runtime, `$isMock=true` is forbidden and rejected by `GeminiEmbeddingAdapter` (`GEMINI_CONTRACT_INVALID`). |
| **Qdrant Vector Search Adapter** | YES | **E1** | Synthetic thesis vectors | In-memory PHP store fallback | Qdrant REST client and in-memory search fallback are implemented; benchmark executed via in-memory vector storage. Local Qdrant container was not verified during benchmark. |
| **Semantic Similarity Retrieval** | YES | **E1** | 30 synthetic topics, 10 synthetic queries | Local CPU In-Memory | Retrieval service pipeline and evaluation math (P@K, nDCG@K) are verified on synthetic test data. Relevance labels are developer-authored fixtures, not scientific gold standards. |
| **Constraint-Aware Recommendation** | YES | **E1** | 25 synthetic faculty, 12 synthetic proposals | Local In-Memory Repo | Reranking and constraint penalty algorithms function as designed; 0 quota/department violations were observed across the 12 synthetic test cases. |
| **Gale-Shapley Matching Heuristic** | YES | **E1** | 60 synthetic students, 15 synthetic faculty | Local PHP Engine | Many-to-One Gale-Shapley algorithm executed with 0 blocking pairs on the 60-student synthetic preference cohort. Coupled regional quotas are documented as a heuristic, not a proven theorem. |
| **AI Telemetry & Cost Accounting** | YES | **E1** | 200 synthetic requests | In-memory log buffer | Non-blocking telemetry buffering verified; cost is an arithmetic projection based on character counts, not billed dollars. Fixed 1500 RPM assumption is unverified for this project. |
| **Canonicalization (RFC 8785)** | YES | **E1** | Test JSON dictionaries | Local PHP Engine | RFC 8785-inspired canonicalization (UTF-8 NFC, sorted keys, zero whitespace) passes local regression tests. Official IETF conformance test suite has not been run. |
| **Verifiable Credentials (W3C Prototype)** | YES | **E1** | Synthetic academic awards | Local PHP Model | Academic signed credential prototype implemented with blinded pseudonymous student identifier (`SHA-256(id \|\| salt)`). Full W3C JSON-LD `@context` conformance is unverified. |
| **Cryptographic Signer (Ed25519)** | YES | **E1** | Canonical credential bytes | `ext-sodium` / OpenSSL | 64-byte detached Ed25519 digital signatures generated and verified using PHP built-in Libsodium (`sodium_crypto_sign_detached`). |
| **Binary Merkle Tree & Proof Engine** | YES | **E1** | N = 1..250 synthetic credentials | Local PHP Engine | Binary Merkle tree assembly and O(log N) inclusion proofs verified on local CPU; timing represents local single-run hrtime. |
| **Solidity Smart Contract (AcademicAnchor.sol)**| YES | **E0** | N/A (Solidity source file) | None (Uncompiled) | Solidity contract source written targeting ^0.8.20 with non-custodial root anchoring and event emission. Neither solc compilation nor local deployment was executed. |
| **EVM Blockchain Adapter** | YES | **E1** | Merkle root hashes | In-memory EVM Simulator | Adapter simulates Ethereum gas accounting based on standard EVM opcodes (45,437 gas). Transactions are local memory objects, not real EVM state receipts. |
| **Ethereum Sepolia Testnet Anchoring** | NO | **E0** | None | None | **NOT EXECUTED**. No contract was deployed to Sepolia (Chain ID 11155111); no transaction hashes or on-chain receipts exist in repository. |
| **Adversarial Tamper Suite** | YES | **E1** | 7 synthetic attack fixtures | Local Test Harness | All 7 defined adversarial test cases (1-byte edit, grade tampering, forged key, bad proof, revocation, superseded) were rejected by the verification pipeline. |

---

## 3. Scientific Effectiveness Disclaimer (D06 Remediation)

> [!WARNING]
> **EVIDENCE_CLASS: SYNTHETIC_MOCK_ONLY — NOT_CERTIFIED_FOR_SCIENTIFIC_EFFECTIVENESS**
> 
> All experiments labeled with Level **E1** above (`EXP-AI-001` through `EXP-AI-005`, `EXP-ALLOC-001` through `EXP-ALLOC-003`, `EXP-TRUST-001` through `EXP-TRUST-002`) were executed on synthetic in-memory fixtures. Institutional ground truth dataset `DATA-R` contains 0 evaluated records in these runs. Full empirical scientific benchmarking against live institutional baselines remains pending until formal operator authorization and external model funding. In the runtime codebase, `$isMock=true` is deprecated/forbidden, and `GeminiEmbeddingAdapter` strictly enforces production contracts (`GEMINI_CONTRACT_INVALID`).
