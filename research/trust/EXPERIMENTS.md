# M9 Trust Experiment Execution Recipes

This document specifies the exact execution environments, parameters, and verification procedures for all M9 Trust experiments.

---

## 1. EXP-TRUST-001: Merkle Tree Batch Scaling Benchmark

- **Objective**: Measure the amortized gas per record, tree construction time, and proof size as batch size $N$ scales across $N \in \{1, 10, 25, 50, 100, 250\}$.
- **Environment**: Local Anvil EVM node & Ethereum Sepolia Testnet.
- **Contract**: `AcademicAnchor.sol` deployed at verified testnet address.
- **Test Harness**: `src/modules/Trust/Tests/benchmark_merkle_batch.php`.
- **Measurement Protocol**:
  For each batch size $N$:
  1. Generate $N$ canonical test credentials.
  2. Measure elapsed CPU time to assemble the binary Merkle tree.
  3. Submit `anchorRoot(batchId, root, N)` to the blockchain.
  4. Extract `gas_used` from transaction receipt.
  5. Calculate $G_{\text{record}} = \text{GasUsed} / N$.
  6. Verify proof path for all $N$ leaves off-chain.

---

## 2. EXP-TRUST-002: Four Trust Baselines Comparative Benchmark

- **Objective**: Empirically compare the 4 architectural baselines (TRUST-A, TRUST-B, TRUST-C, TRUST-D) across verification latency, storage footprint, and network dependencies.
- **Baselines Evaluated**:
  - `TRUST-A`: RSA-2048 Digital Signature + RFC 3161 TSA (`src/services/TSAProvider.php`).
  - `TRUST-B`: Signed W3C Verifiable Credential (Ed25519) without blockchain.
  - `TRUST-C`: Verifiable Credential with single Ethereum Sepolia anchor ($N=1$).
  - `TRUST-D`: Verifiable Credential with Merkle Tree Batching ($N=100$) on Sepolia.
- **Recorded Metrics**: Issuance latency (ms), Off-chain verification latency (ms), Public network dependency (True/False), Storage overhead (bytes), Transaction cost ($G_{\text{record}}$).

---

## 3. EXP-TRUST-T01 .. EXP-TRUST-T07: Adversarial Tamper Suite

- **Objective**: Prove 100% tamper detection across all attack surfaces.
- **Attack Variations**:
  - `EXP-TRUST-T01`: Valid clean baseline $\to$ Expected: `VERIFIED_VALID`.
  - `EXP-TRUST-T02`: 1-Byte payload modification in credential JSON $\to$ Expected: `REJECT_HASH_MISMATCH`.
  - `EXP-TRUST-T03`: Altered grade field (e.g. `8.75` to `9.50`) $\to$ Expected: `REJECT_HASH_MISMATCH`.
  - `EXP-TRUST-T04`: Forged issuer signature $\to$ Expected: `REJECT_INVALID_SIGNATURE`.
  - `EXP-TRUST-T05`: Sibling hash bit flip in Merkle inclusion proof $\to$ Expected: `REJECT_PROOF_MISMATCH`.
  - `EXP-TRUST-T06`: Credential status queried after revocation event $\to$ Expected: `REJECT_REVOKED`.
  - `EXP-TRUST-T07`: Superseded credential version queried $\to$ Expected: `FLAG_SUPERSEDED`.
- **Target Detection Rate**: 100.0% (Zero false acceptances permitted).
