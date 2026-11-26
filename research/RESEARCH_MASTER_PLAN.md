# Smart-Thesis Research Master Plan

## 1. Executive Summary & Problem Formulation

In higher education management, academic thesis lifecycle platforms (such as Smart-Thesis) face two orthogonal yet critical systemic challenges:

1. **Decision Latency and Allocation Inefficiency**: Faculty committees and students spend hundreds of person-hours manually screening topic duplicates, matching research interests with supervisor expertise, and ensuring faculty quota constraints are met.
2. **Provenance Fragility and Verification Opacity**: Academic credentials, thesis defense minutes, and final accepted manuscripts are subject to post-issuance tampering, institutional repudiation, and certificate forgery when shared with external accreditation bodies or prospective employers.

The objective of the **Advanced M8 AI + M9 Blockchain Implementation Program** is to construct, evaluate, and empirically benchmark:
- **M8 Intelligence Layer**: An explainable, constraint-aware, human-in-the-loop recommendation subsystem that performs semantic similarity screening, supervisor recommendation under operational quotas, and evidence-grounded explanation.
- **M9 Trust Layer**: A privacy-preserving, tamper-evident academic provenance architecture that generates W3C-compliant Verifiable Credentials, computes off-chain Merkle tree roots, and anchors roots onto the Ethereum Sepolia testnet.

---

## 2. Global Architecture & Architectural Invariants

```text
                          SMART-THESIS
                       MODULAR MONOLITH
                              │
                         CORE DOMAIN
               (Authoritative Source of Truth)
                              │
             ┌────────────────┴─────────────────┐
             │                                  │
             ▼                                  ▼
       INTELLIGENCE                           TRUST
            M8                                  M9
   (Decision Support)                 (External Verification)
             │                                  │
     Semantic Retrieval                  Credential / Proof
     Constraint-Aware Rerank             SHA-256 Canonicalization
     Deterministic Evidence              Merkle Tree Batching
     Human-in-the-Loop                   Ethereum Sepolia Anchor
             │                                  │
             └──────────── CORE ────────────────┘
```

### Invariant 1: Unidirectional Boundary Dependency
- `Core Domain` has **zero dependencies** on `Intelligence` or `Trust`.
- `Intelligence` reads only through read-models / domain queries; it cannot directly mutate core state.
- `Trust` reads only finalized, committed academic artifacts; it never initiates or blocks core business transactions.

### Invariant 2: Asynchronous Resilient Decoupling
- An outage or rate-limiting incident on Gemini or Qdrant **must never** prevent a student from submitting a thesis or a lecturer from reviewing a topic.
- A network partition, reorg, or RPC failure on Ethereum Sepolia **must never** rollback or stall an authoritative academic defense grade or topic approval.

---

## 3. Phased Execution Roadmap & Phase Gates

The implementation strictly proceeds through 16 discrete sequential milestones across two programs:

```text
PRE-FLIGHT AUDIT
   ↓
M8.0  AI Research Contract & Protocol Freeze
   ↓
M8.1  Research Dataset (DATA-R) & Gold-Set Protocol
   ↓
M8.2  Intelligence Bounded Context & Provider Adapters (Gemini, Local, Qdrant)
   ↓
M8.3  Semantic Similarity & Duplication Screening (TF-IDF vs Local vs Gemini 768/1536/3072)
   ↓
M8.4  Constraint-Aware Supervisor Recommendation & Evidence Generation
   ↓
M8.5  Matching vs Allocation Formal Analysis (Gale-Shapley Heuristic)
   ↓
M8.6  AI Telemetry, Cost Modeling, and Latency Benchmarking
   ↓
M8.7  Human Evaluation & M8 Baseline Freeze (M8_FINAL_REPORT.md)
   ↓
M8 FREEZE ENTRY GATE
   ↓
M9.0  Trust Research Contract & Comparative Trust Model
   ↓
M9.1  Deterministic Canonicalization & SHA-256 Engine
   ↓
M9.2  Off-Chain Verifiable Credential Subsystem
   ↓
M9.3  Local EVM (Anvil) Minimal Anchoring Smart Contract
   ↓
M9.4  Merkle Tree Batching & Durability Engine (N=1..250)
   ↓
M9.5  Ethereum Sepolia Testnet Integration & Gas Benchmark
   ↓
M9.6  Adversarial Tamper & Fault Recovery Evaluation
   ↓
M9.7  Comparative Trust Benchmark (RSA/TSA vs VC vs Merkle Sepolia) & Freeze
   ↓
FINAL SYSTEM-WIDE TEVV & DEFENSE CERTIFICATION
```

---

## 4. Zero-Cost Development Profile & Runtime Boundaries

To ensure complete reproducibility and eliminate proprietary vendor lock-in, the system enforces a strict zero-cost development stack:

| Component | Target Development / Research Solution | Commercial / Paid Alternative (Forbidden) |
| :--- | :--- | :--- |
| **Relational Core** | MySQL 8.4 (Docker `smart_mysql`) | Managed Cloud SQL Enterprise |
| **Application Runtime** | PHP 8.2+ Native Modular Monolith (`smart_php`) | Paid cloud serverless runtimes |
| **Vector Database** | Qdrant Local Engine (Docker container, memory/disk) | Pinecone, Milvus Cloud, Weaviate Cloud |
| **Local Semantic Baseline** | Sentence-Transformers / Multilingual E5 (Python runner) | Closed-source commercial endpoints |
| **Cloud Embedding** | Google Gemini Embedding 2 (`text-embedding-004` / `gemini-embedding-2`) Free Tier | OpenAI text-embedding-3 Large paid tier |
| **Blockchain Local** | Anvil / Foundry Local EVM (Local test harness) | Paid testnets or private consortium networks |
| **Public Testnet Anchor**| Ethereum Sepolia (Free Sepolia faucet test ETH) | Ethereum Mainnet, Polygon paid gas |
