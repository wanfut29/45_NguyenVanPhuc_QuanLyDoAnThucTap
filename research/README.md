# Smart-Thesis Scientific Research Repository

This directory contains the formal scientific research frameworks, empirical evaluation protocols, experiment registries, and evidence artifacts for the two advanced extensions of the **Smart-Thesis** platform:

1. **M8 — Intelligence Layer**: AI-assisted academic decision support (Explainable Constraint-Aware Semantic Recommendation, Human-in-the-Loop Evaluation).
2. **M9 — Trust Layer**: Verifiable academic provenance (Decentralized credential verification, Merkle tree batching, Selective Ethereum anchoring).

---

## Canonical Principles & Absolute Authority Boundaries

```text
Core records authoritative facts.
AI helps humans make decisions.
Blockchain helps external parties verify finalized facts.
```

### Absolute Boundary Enforcement
- **AI MUST NOT**: Approve/reject topics, assign supervisors autonomously, finalize grades, declare definitive plagiarism, or mutate authoritative academic states.
- **AI MAY**: Retrieve, rank, screen similarity, recommend candidates, evaluate feasibility constraints, explain decisions, and provide grounded evidence.
- **Blockchain MUST NOT**: Calculate grades, approve academic workflows, or become the Core source of truth.
- **Trust Layer MAY**: Read finalized Core facts, canonicalize artifacts, issue digital signatures and Verifiable Credentials, construct Merkle trees, anchor roots to Ethereum Sepolia, and verify proofs.

---

## Directory Organization

```text
research/
├── README.md                          # Root index and governance
├── RESEARCH_MASTER_PLAN.md            # Program-wide research roadmap and methodology
├── CLAIM_EVIDENCE_MATRIX.md           # Claim-to-evidence verification matrix
├── DATA_ALGORITHM_OUTPUT_MATRIX.md    # End-to-end data pipeline & algorithm specifications
├── EXPERIMENT_REGISTRY.md             # Formal experiment catalog with execution logs
├── THREATS_TO_VALIDITY.md             # Internal, external, construct, and statistical validity analysis
│
├── ai/                                # M8 Intelligence Research Sub-repository
│   ├── README.md                      # AI research charter
│   ├── M8_0_RESEARCH_CONTRACT.md      # Frozen research questions, hypotheses, and authority boundary
│   ├── DATA_LINEAGE.md                # Data acquisition, redaction, and transformation pipeline
│   ├── DATASET_CARD.md                # DATA-0 (Synthetic) vs DATA-R (Research) specifications
│   ├── GOLD_SET_PROTOCOL.md           # Expert annotation protocol & inter-rater agreement (Kappa)
│   ├── EVALUATION_PROTOCOL.md         # Metric definitions (P@K, R@K, nDCG@K, MRR) and splits
│   ├── ALGORITHM_TRACEABILITY.md      # Mathematical models: TF-IDF, Embeddings, Constraint Reranking
│   ├── EXPERIMENTS.md                 # Execution plans for EXP-AI-001 through EXP-AI-105
│   └── results/                       # Empirically measured results (NO fabricated metrics)
│
└── trust/                             # M9 Trust Research Sub-repository
    ├── README.md                      # Trust layer charter
    ├── M9_0_RESEARCH_CONTRACT.md      # Comparative trust research questions (RSA vs VC vs Blockchain)
    ├── TRUST_MODEL.md                 # Threat model, adversary capabilities, non-repudiation analysis
    ├── CANONICALIZATION_SPEC.md       # Deterministic byte-level serialization & SHA-256 specification
    ├── BLOCKCHAIN_PROVENANCE.md       # W3C VC, Merkle tree formulation, and Sepolia anchoring
    ├── EVALUATION_PROTOCOL.md         # Gas cost models, latency metrics, tamper evaluation protocol
    ├── EXPERIMENTS.md                 # Execution plans for EXP-TRUST-001 through EXP-TRUST-T07
    └── results/                       # Empirical blockchain telemetry & gas benchmarks
```

---

## Master Rule on Evidence & Claims

```text
NO DATA           → NO CLAIM
NO BASELINE       → NO "IMPROVEMENT"
NO EXPERIMENT     → NO "OPTIMAL"
NO TELEMETRY      → NO COST/PERFORMANCE CLAIM
NO TRACEABILITY   → NO FEATURE ACCEPTANCE
```
