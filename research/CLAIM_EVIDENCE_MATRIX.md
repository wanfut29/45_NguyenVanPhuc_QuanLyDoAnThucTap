# Claim-Evidence Verification Matrix

This matrix operationalizes **Rule 99 (Claim-Evidence Rule)** across the Smart-Thesis project:
Every statement in academic reports, research papers, and software documentation must be backed by verifiable evidence. Statements lacking empirical evidence are strictly demoted to hypotheses or proposed protocols.

---

## 1. Classification Definitions

- **Capability Status**:
  - `CURRENT`: Actively running and verified in the production Core codebase.
  - `LEGACY`: Historical implementation (e.g. ad-hoc heuristics, ungrounded scoring).
  - `PROPOSED_M8`: Specified as part of the M8 Intelligence research program.
  - `PROPOSED_M9`: Specified as part of the M9 Trust research program.
  - `NOT_IMPLEMENTED`: Architectural anti-pattern or discarded concept.
- **Evidence Level**:
  - `SOURCE_VERIFIED`: Directly verifiable by static inspection of tracked Git repository files.
  - `RUNTIME_VERIFIED`: Verifiable in live runtime execution (MySQL schema, container configuration).
  - `TEST_VERIFIED`: Validated by passing automated regression or integration test suites.
  - `EMPIRICAL_BENCHMARK`: Backed by controlled experiments recorded in `research/EXPERIMENT_REGISTRY.md`.
  - `UNVERIFIED`: Proposed claim; no experimental ground truth collected yet.

---

## 2. Master Claim-Evidence Table

| Claim ID | Claim Statement | System Layer | Capability Status | Evidence Level | Verifiable Proof / Artifact Location |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **CLM-01** | Core database contains exactly 53 base tables and 0 views. | Core DB | `CURRENT` | `RUNTIME_VERIFIED` | `SHOW FULL TABLES` in `smart_mysql`; `docs/report/DATABASE_SCHEMA_COVERAGE.md`. |
| **CLM-02** | System enforces P0 security boundaries (IDOR, OAuth isolation, ERP auth). | Core Security | `CURRENT` | `TEST_VERIFIED` | `src/tests/test_p0_security.php` (20/20 PASS). |
| **CLM-03** | Contextual CSRF tokens protect all 46 state-modifying endpoints. | Core Security | `CURRENT` | `TEST_VERIFIED` | `src/tests/test_p1_csrf_matrix.php` (46/46 PASS). |
| **CLM-04** | Core business flows support full thesis and internship lifecycles. | Core Domain | `CURRENT` | `TEST_VERIFIED` | `src/tests/test_qa0_thesis_e2e.php`, `test_qa0_internship_e2e.php`. |
| **CLM-05** | Document integrity is protected by RSA-2048 signing and RFC 3161 TSA. | Trust Baseline | `CURRENT` | `TEST_VERIFIED` | `src/services/TSAProvider.php`, `src/tests/test_security_integrity.php`. |
| **CLM-06** | Semantic embeddings outperform lexical TF-IDF in topic retrieval. | M8 AI | `PROPOSED_M8` | `UNVERIFIED` | To be established via EXP-AI-001 vs EXP-AI-002/003. Must not claim until measured. |
| **CLM-07** | Gemini Embedding 2 produces superior Vietnamese academic retrieval. | M8 AI | `PROPOSED_M8` | `UNVERIFIED` | To be benchmarked in EXP-AI-003 against local multilingual E5. |
| **CLM-08** | Embedding dimension 768 is optimal across latency, memory, and nDCG. | M8 AI | `PROPOSED_M8` | `UNVERIFIED` | Dimension ablation (768 vs 1536 vs 3072) planned in EXP-AI-003..005. |
| **CLM-09** | Incorporating operational quotas eliminates illegal recommendations. | M8 AI | `PROPOSED_M8` | `UNVERIFIED` | Constraint ablation planned in EXP-AI-101..105. |
| **CLM-10** | Gale-Shapley matching guarantees stable matching with faculty quotas. | Core Allocation | `CURRENT` (Heuristic) | `SOURCE_VERIFIED` | `admin/allocation.php`. Coupled quota analysis pending formal proof. |
| **CLM-11** | Off-chain Merkle batching reduces on-chain gas per record by $\ge 90\%$. | M9 Trust | `PROPOSED_M9` | `UNVERIFIED` | Batch gas benchmark planned in EXP-TRUST-001 ($N=1..250$). |
| **CLM-12** | Blockchain anchoring provides non-repudiation and tamper-evidence. | M9 Trust | `PROPOSED_M9` | `UNVERIFIED` | Tamper suite EXP-TRUST-T01..T07 planned on Anvil / Sepolia. |
| **CLM-13** | Zero student or grade PII is transmitted to external AI or on-chain. | Security / Privacy| `PROPOSED_M8/M9`| `UNVERIFIED` | Privacy audit gate and Data Minimization views planned in M8.1 / M9.1. |

---

## 3. Explicitly Forbidden Claims (Until Measured)

The following statements are **strictly forbidden** from appearing in any report, paper, or documentation until the corresponding experiment is completed and logged in `research/EXPERIMENT_REGISTRY.md`:

1. *"Gemini Embedding 2 is superior to all baseline models."* (Requires EXP-AI-001 .. EXP-AI-003).
2. *"768 dimensions is optimal for academic semantic search."* (Requires EXP-AI-003 .. EXP-AI-005 ablation).
3. *"AI recommendations achieve 95% accuracy."* (DATA-0 cannot be used for accuracy; requires DATA-R gold set).
4. *"Gale-Shapley guarantees fairness in faculty allocation."* (Stability $\neq$ Fairness; coupled quotas invalidate standard DA stability theorem).
5. *"Blockchain makes the academic record tamper-proof at near-zero cost."* (Must report empirical gas in USD at prevailing ETH prices; must account for RPC dependency).
6. *"Blockchain guarantees absolute non-repudiation."* (Requires decomposition into signature, hash, anchor, and key governance).
