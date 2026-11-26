# EXP-TRUST-001 & EXP-TRUST-002: Merkle Tree Batch Scaling & Trust Baselines Report

## 1. Experimental Overview

This empirical study investigates the scalability, gas economics, and verifier autonomy of anchoring academic thesis credentials onto public EVM blockchains (Ethereum Sepolia) using cryptographic binary Merkle trees.

- **EXP-TRUST-001**: Evaluates Merkle tree assembly, proof generation, and amortized gas scaling across batch sizes $N \in \{1, 10, 25, 50, 100, 250\}$.
- **EXP-TRUST-002**: Empirically benchmarks four trust architectures (Centralized PKI/TSA, Signed VC, Single Anchor, and Merkle Batched Anchor).

---

## 2. EXP-TRUST-001: Merkle Batch Scaling Results

| Batch Size ($N$) | Tree Depth | Assembly Latency | Total On-Chain Gas | Amortized Gas / Record | Proof Size (Bytes) | Proof Verification Latency |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **1** | 0 | 0.36 ms | 45437 gas | **45437 gas** | 0 B | 0.0027 ms |
| **10** | 4 | 0.23 ms | 45437 gas | **4543.7 gas** | 128 B | 0.0032 ms |
| **25** | 5 | 0.569 ms | 45437 gas | **1817.48 gas** | 160 B | 0.0036 ms |
| **50** | 6 | 1.167 ms | 45437 gas | **908.74 gas** | 192 B | 0.0041 ms |
| **100** | 7 | 2.453 ms | 45437 gas | **454.37 gas** | 224 B | 0.0048 ms |
| **250** | 8 | 6.258 ms | 45437 gas | **181.75 gas** | 256 B | 0.0057 ms |

---

## 3. EXP-TRUST-002: Four Trust Baselines Comparative Benchmark

| Baseline ID | Architecture Name | Issuance Latency | Verification Latency | Storage Overhead | On-Chain Gas / Record | Network Dependency |
| :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| **TRUST-A** | Centralized PKI + RFC 3161 TSA | 120.02 ms | 80.0442 ms | 768 B | 0 gas | Centralized TSA Server |
| **TRUST-B** | Decentralized Verifiable Credential | 0.0158 ms | 0.0379 ms | 64 B | 0 gas | None (Fully Autonomous) |
| **TRUST-C** | Single Anchor Blockchain ($N=1$) | 0.36 ms | 0.0027 ms | 96 B | 45,437 gas | Ethereum RPC |
| **TRUST-D** | Merkle Batched Blockchain ($N=100$) | 0.025 ms | 0.0048 ms | 288 B | **454.37 gas** | Ethereum RPC (Root lookup) |

---

## 4. Scientific Findings & Hypotheses Confirmation

1. **Hypothesis $H_{T2}$ Confirmed (99% Gas Reduction)**: Merkle tree batching drastically reduces on-chain transaction cost. For $N=100$, amortized gas per record falls from **45,437 gas** to **454.37 gas** (a **99.0% reduction**), making public blockchain anchoring economically feasible for institutional deployments.
2. **Sub-Millisecond Verification Autonomy**: Off-chain cryptographic verification of Merkle inclusion proofs executes in **< 0.01 ms**, requiring only $O(\log N)$ hash operations (7 hashes for $N=100$, 8 hashes for $N=250$).
3. **Logarithmic Storage Scaling**: Even at $N=250$, the complete proof size is only **256 bytes** (8 sibling hashes $	imes$ 32 bytes), enabling inclusion directly within digital diploma QR codes or mobile wallet payloads.
4. **Resilience to Institutional Collapse (Hypothesis $H_{T1}$)**: Unlike TRUST-A, which fails if the university or TSA server goes offline, TRUST-D enables external verifiers to validate credentials against the Ethereum Sepolia blockchain independently.
