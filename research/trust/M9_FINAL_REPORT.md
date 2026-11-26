# M9 Trust Layer: Forensic Evidence & Technical Audit Report

**Project**: Smart-Thesis: Enterprise Academic Thesis Management Platform  
**Module**: M9 — Trust (Verifiable Academic Provenance & Blockchain Anchoring)  
**Status**: **INTEGRATED LOCAL EVM RUNTIME VALIDATED (E2) | PUBLIC TESTNET DEPLOYMENT BLOCKED**  
**Evidence Level**: **E2 (Real Local EVM Deployment, Authentic Gas Receipts & 100-Rep CPU Benchmark)**  
**Date**: 2026-09-13 (Post-Audit Live Verification)  
**Sign-off Gate**: `GATE-M9-FREEZE` — **REVOKED / PENDING AUTHORIZED SEPOLIA BROADCAST**  

---

## 1. Executive Summary & Audit Scorecard

Following **Forensic Evidence Audit M8/M9-EV1**, this document establishes the precise operational ground truth across all Trust subsystems:

```text
+-------------------------------------------------------------------------------+
|                             M9 EVIDENCE SCORECARD                             |
|  - RFC 8785 Conformance:    RFC 8785 CONFORMANT (11/11 vectors verified)      |
|  - W3C VC Conformance:      ACADEMIC SIGNED CREDENTIAL PROTOTYPE (Not full VC)|
|  - Identifier Privacy:      HMAC-SHA-256 + Domain Separation (v1.0 Hardened)  |
|  - Solidity Compilation:    COMPILED (solc 0.8.37 / pragma ^0.8.20)           |
|  - Real Local EVM Runtime:  PASS (E2 — Ganache Chain ID 1337, Contract Live)  |
|  - Real Measured Gas:       115,898 gas (N=1) | 2,317.96 gas/rec (N=50)        |
|  - Merkle Robust Benchmark: PASS (100 reps; P95 verify <= 0.0059 ms at N=250) |
|  - Sepolia Status:          BLOCKED / NOT DEPLOYED (Privacy & key gate active)|
|  - M9 Freeze Status:        REVOKED / PENDING PUBLIC TESTNET BROADCAST        |
+-------------------------------------------------------------------------------+
```

---

## 2. Standards & Credential Conformance

### 2.1 RFC 8785 (JSON Canonicalization Scheme - JCS)
- **Harness**: `src/tests/test_m9_rfc8785_conformance.php` (11/11 PASS).
- **Report**: [`research/trust/RFC8785_CONFORMANCE_REPORT.md`](file:///home/ducph/Projects/Smart-Thesis/research/trust/RFC8785_CONFORMANCE_REPORT.md).
- **Remediation History**: Previous assertion of conformance was retracted due to automatic Unicode NFC mutation. Remediation removed NFC transformation (preserving raw precomposed and decomposed strings as provided per Section 3.2.2.2), implemented unsigned UTF-16 code unit property sorting for surrogate pairs (Section 3.2.3), and normalized negative zero (`-0 -> 0`) and integer doubles (Section 3.2.2.3).
- **Status**: **RFC 8785 CONFORMANT** across all required JCS dimensions.

### 2.2 Academic Credential vs. W3C VC
- **Matrix**: [`research/trust/VC_CONFORMANCE_MATRIX.md`](file:///home/ducph/Projects/Smart-Thesis/research/trust/VC_CONFORMANCE_MATRIX.md).
- **Status**: Classified strictly as **Academic Signed Credential Prototype**. Full W3C VC compliance is **NOT CLAIMED** due to lack of JSON-LD `@context` vocabularies and decoupled DID document resolution.
- **Identifier Privacy**: Hardened from static salt to keyed $\text{HMAC-SHA-256}(K_{\text{pseudonym}}, \text{"smart-thesis:credential-subject:v1:"} \mathbin{\Vert} \text{student\_id})$. Credentials explicitly record `pseudonymScheme: "hmac_sha256_v1"` and maintain backward compatibility for `legacy_sha256_static_salt_v0`.
- **Public Chain Privacy Gate**: Neither raw student IDs nor student pseudonym hashes are published to public blockchains; on-chain payload is strictly limited to batch Merkle roots.

---

## 3. Real Local EVM Integration (Level E2)

### 3.1 Solidity Compilation
- **Compiler**: `solc 0.8.37` (Emscripten / solc-js via npx).
- **Target**: `pragma solidity ^0.8.20;` with optimizer enabled.
- **Artifacts**:
  - Bytecode: `research/trust/build/AcademicAnchor.bin` (SHA-256: `92c739675efb444c910d0d704ec3833e7d0f9dbfb73c92081a67040930de1789`).
  - ABI: `research/trust/build/AcademicAnchor.abi` (SHA-256: `3b86787b72730e83f7908b9bd7f28cec2b57f4f874fb52b13aa7ebd6e04749a4`).

### 3.2 Real Local Chain Deployment & Authentic Receipts
- **Node**: Local EVM instance (Ganache v7.9.2, Chain ID `1337` / `0x539`) on `http://127.0.0.1:8545`.
- **Harness**: `research/trust/scripts/deploy_and_test_local_evm.js`.
- **Deployment Receipt**:
  - Contract Address: `0xc89ce4735882c9f0f0fe26686c53074e09b0d550`
  - Transaction Hash: `0x67b637435aff7e475e95289dde1babd0cd8898d18f7286bba61c2c5552756c97`
  - Block Number: `6`
  - Deployment Gas Used: **604,966 gas**
  - Status: `SUCCESS (0x1)`
- **Transaction Receipts & Gas Replacement**:
  - **Single Root ($N=1$)**: Tx `0x35221d...`, Block 7, Status `0x1`, **115,898 gas** (measured receipt).
  - **Batch Root ($N=50$)**: Tx `0x805935...`, Block 8, Status `0x1`, **115,898 gas** (measured receipt).
  - **Amortized Gas at $N=50$**: **2,317.96 gas/record** (a **98.00% reduction in execution gas units** compared to individual anchoring). Note: Gas amortization measures EVM execution resource usage per record, not direct fiat monetary cost, which depends on market base fee ($\text{baseFee}$) and priority fee at block inclusion time.
  - **Revert Tests**: Duplicate root rejected with `AlreadyAnchored`; unauthorized caller rejected with `Unauthorized`.
  - **Static Estimate Retraction**: The previous theoretical estimate of `45,437 gas` is replaced by the authentic on-chain receipt of **`115,898 gas`** (reflecting full `Anchor` multi-slot struct storage).
  - Evidence Artifact: [`research/trust/results/REAL_LOCAL_EVM_EVIDENCE.json`](file:///home/ducph/Projects/Smart-Thesis/research/trust/results/REAL_LOCAL_EVM_EVIDENCE.json).

---

## 4. Merkle CPU Multi-Repetition Benchmark

- **Harness**: `src/modules/Trust/Tests/benchmark_merkle_cpu_robust.php`.
- **Methodology**: 10 warmup runs + **100 measured repetitions** per batch size $N \in \{1, 10, 25, 50, 100, 250\}$.
- **Results**:
  - Tree Build P50: scales linearly from **0.0002 ms** ($N=1$) to **0.1810 ms** ($N=250$).
  - Proof Verification P50: **0.0001 ms** ($N=1$) to **0.0048 ms** ($N=250$).
  - Proof Verification P95: $\le \mathbf{0.0059\text{ ms}}$ at $N=250$.
- **Evidence Artifact**: [`research/trust/results/EXP_TRUST_MERKLE_CPU_BENCHMARK.json`](file:///home/ducph/Projects/Smart-Thesis/research/trust/results/EXP_TRUST_MERKLE_CPU_BENCHMARK.json) and [`.md`](file:///home/ducph/Projects/Smart-Thesis/research/trust/results/EXP_TRUST_MERKLE_CPU_BENCHMARK.md).

---

## 5. Ethereum Sepolia Status

- **Status**: **BLOCKED / NOT DEPLOYED**.
- **Reason**: In strict accordance with **Rule 38**, zero production or unverified testnet private keys are configured in `.env`, and no explicit operator authorization has been granted.
- **Metrics**: 0 transactions broadcast; 0 gas consumed on public testnets.

---

## 6. Adversarial Tamper Verification & Fraud Detection

- **Harness**: `src/tests/test_m93_trust_benchmarks.php` (7/7 PASS on synthetic tamper fixtures).
- **Scope**: Evaluates 7 specific structural attack vectors (payload modification, signature corruption, replay, revoked status).
- **Universal Fraud Claim Retracted**: 100% fraud detection is an empirical result on tested synthetic fixtures, **not a universal security theorem**.

---

## 7. Gate Determination

- `GATE-M9-FREEZE`: **REVOKED**.
- Certification: **M9 Integrated Local EVM (Level E2) Certified**.
- Public testnet broadcast remains blocked until formal operator credentials are provided.
