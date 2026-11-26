# M9.0 Trust Research Contract & Scientific Specification

---

## 1. Problem Statement & Primary Research Question

Academic institutions issue thousands of high-stakes records annually: thesis topic approvals, defense council minutes, evaluation grades, and final manuscript archives. Traditional verification mechanisms rely either on:
- Centralized database queries (vulnerable to insider modification and institutional collapse), or
- Classical PKI with Time Stamping Authorities (RFC 3161), which depends on trusted third-party certificate authorities and centralized TSA servers.

The primary research question governing M9 is:
> **RQ-TRUST-01**: What incremental verification value does public blockchain anchoring provide beyond the existing RSA-2048 + RFC 3161 TSA architecture and signed Verifiable Credentials, regarding tamper detection, censorship resistance, and verifier autonomy, and at what computational, gas, and latency cost?

---

## 2. Research Questions & Hypotheses

### RQ-TRUST-01 (Verification Independence & Survivability)
- **Question**: Can external third parties (e.g. employers, international universities) cryptographically verify the authenticity and timestamp of an academic thesis artifact if the issuing institution's database and primary server are completely offline?
- **Hypothesis $H_{T1}$**: Combining self-describing W3C Verifiable Credentials with Ethereum-anchored Merkle roots enables 100% autonomous, offline verification without querying the institution's operational API.

### RQ-TRUST-02 (Amortized Gas Efficiency via Merkle Batching)
- **Question**: What is the mathematical and empirical scaling of on-chain gas costs per academic record as Merkle tree batch size $N$ increases from 1 to 250 on Ethereum Sepolia?
- **Hypothesis $H_{T2}$**: Merkle tree batching reduces amortized transaction gas per credential from $\approx 45,000$ gas ($N=1$) to $< 1,000$ gas ($N \ge 100$), yielding an order-of-magnitude reduction in verification costs.

### RQ-TRUST-03 (Tamper Sensitivity & Adversarial Detection)
- **Question**: Does the multi-layered trust pipeline (SHA-256 canonicalization + Ed25519/RSA issuer signature + Merkle proof) detect 100% of single-byte content alterations, metadata tampering, and forged issuer keys?
- **Hypothesis $H_{T3}$**: Any single-bit change in canonical JSON payload causes immediate cascade failure in SHA-256 verification and Merkle root reconstruction, guaranteeing zero false acceptance of tampered records.

---

## 3. Four Trust Baselines for Systematic Comparison

To prevent unsupported claims regarding blockchain superiority, M9 evaluates four distinct trust architectures:

| Baseline ID | Architecture Name | Cryptographic Primitives | Timestamp / Anchor Mechanism | Verifier Autonomy | Dependencies |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TRUST-A** | Centralized PKI + TSA (Current Baseline) | SHA-256 + RSA-2048 Digital Signature | RFC 3161 Time Stamping Authority (`freetsa.org`) | Requires TSA root CA and institutional public key | Active TSA server, institutional web endpoint |
| **TRUST-B** | Decentralized Verifiable Credential | SHA-256 + RFC 8785 + Ed25519 / RSA-2048 | Self-contained signed assertion timestamp | Fully autonomous offline verification of signature | Issuer public key registry (DID / DNS) |
| **TRUST-C** | Single Anchor Blockchain | SHA-256 + Issuer Signature + EVM Storage | Direct single-root Ethereum transaction | Autonomous verification against blockchain block header | Ethereum RPC node, high gas cost per record |
| **TRUST-D** | Merkle Batched Blockchain Anchor (Proposed) | SHA-256 + Merkle Tree ($N=1..250$) + VC | Merkle Root anchored in minimal Solidity Smart Contract | Autonomous proof verification against Sepolia root | Ethereum RPC node, off-chain proof durability |

---

## 4. Absolute Authority Boundary for Trust Layer

```text
               +----------------------------------------+
               |           Smart-Thesis Core            |
               | (Authoritative Source of Academic Fact)|
               +----------------------------------------+
                                   |
                                   | Core Transaction COMMIT
                                   | (Finalized Defense Grade / Thesis)
                                   v
               +----------------------------------------+
               |        M9 Trust / Provenance           |
               |    - Canonicalizes Artifact            |
               |    - Issues Verifiable Credential      |
               |    - Assembles Merkle Tree Batch       |
               |    - Anchors Root on Sepolia           |
               +----------------------------------------+
```

### Strict Operational Invariants
- **Blockchain MUST NOT**:
  - Calculate grades or determine academic outcomes.
  - Approve thesis topics or defense minutes.
  - Become the operational source of truth for Core business operations.
- **Trust Layer MAY**:
  - Read finalized, immutable academic facts from Core.
  - Issue cryptographic proof artifacts and Verifiable Credentials.
  - Anchor state-free cryptographic hashes onto Ethereum.
  - Verify proof paths and report verification status to external verifiers.
- **Asynchronous Decoupling**:
  - Core database transactions **never wait on Ethereum RPC**. If Sepolia is experiencing high gas, congestion, or RPC timeouts, the academic defense completes and records normally. Anchoring executes via idempotent background queue workers.
