# M9 Trust Research Subsystem

This directory contains the formal research specifications, security architectures, cryptographic contracts, and empirical evaluation protocols for **M9 Trust**: Verifiable Academic Provenance in the Smart-Thesis platform.

---

## 1. Core Focus & Primary Scientific Question

The primary research question governing M9 is:
> *"What incremental verification value does public blockchain anchoring provide beyond an existing PKI architecture (RSA-2048 + RFC 3161 TSA) and signed Verifiable Credentials, and at what computational and financial cost?"*

Blockchain anchoring is **NOT** assumed to be inherently superior. It is systematically benchmarked across 4 trust configurations:
1. **TRUST-A**: Classical PKI (RSA-2048 Digital Signature + RFC 3161 TSA).
2. **TRUST-B**: Decentralized W3C Verifiable Credentials (signed off-chain).
3. **TRUST-C**: Verifiable Credentials with single-artifact Ethereum Sepolia anchoring.
4. **TRUST-D**: Verifiable Credentials with off-chain Merkle tree batching and Ethereum Sepolia root anchoring.

---

## 2. Directory Manifest

| File | Purpose |
| :--- | :--- |
| **`M9_0_RESEARCH_CONTRACT.md`** | Trust research questions, hypotheses, four baselines, authority boundaries. |
| **`TRUST_MODEL.md`** | Threat modeling, adversary capabilities, non-repudiation decomposition, PII privacy boundaries. |
| **`CANONICALIZATION_SPEC.md`** | Deterministic byte-level serialization, RFC 8785 JSON canonicalization, and SHA-256 hash generation. |
| **`BLOCKCHAIN_PROVENANCE.md`** | Minimal Solidity smart contract design, Merkle tree formulation, proof serialization, and Sepolia deployment. |
| **`EVALUATION_PROTOCOL.md`** | Formulas for amortized gas, inclusion latency, tamper sensitivity, and on-chain privacy metrics. |
| **`EXPERIMENTS.md`** | Execution recipes for Merkle batching (N=1..250), tamper attacks (T01..T07), and RPC fault recovery. |
| **`results/`** | Empirical logs from local Anvil EVM and Ethereum Sepolia testnet runs. |

---

## 3. Strict Boundary Rules
- **Zero PII On-Chain**: No student names, student IDs, emails, grades, or raw documents are ever committed to Ethereum.
- **Off-Chain Verification First**: Credentials must remain fully verifiable using issuer public keys even if Ethereum or external RPCs are offline.
- **Core Decoupling**: Academic graduation or topic approval commits in Core MySQL regardless of blockchain network availability.
