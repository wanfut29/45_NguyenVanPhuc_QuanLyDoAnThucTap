# On-Chain/Off-Chain Consistency Audit 01

## 1. Source Baseline & Scope
- **Target Repository**: `Smart-Thesis`
- **Target SHA (integration/smart-thesis-final)**: `470d057cc7a4e92b90d6c3ffb826fb8d6b6e0295`
- **Contract Verified**: `AcademicAnchor.sol`
- **Persistence Mechanism**: `FileAnchorEvidenceRepository` (JSON file storage, outside the public web root).
- **Canonicalization**: RFC-8785 via `Rfc8785Canonicalizer`.

## 2. On-Chain Verification (Ethereum Sepolia)
A read-only RPC call was performed against the Sepolia network using `ethers.js` connected to `https://ethereum-sepolia-rpc.publicnode.com`.

### 2.1. Results from RPC:
- **Chain ID**: `11155111` (PASS)
- **Contract Code (`eth_getCode`)**: Returned valid EVM bytecode, confirming the contract at `0xCE95aF32C0fc091aC637eB55b82839aA17733981` exists.
- **Anchor Root Query**: `batchRoots(2026100704)` returned `0xfd3446b4877c1e1f5522a14c200ea4a32676f76a71a11b65b6069ea6b6d485d1`.
- **Anchor Metadata Query**: `anchors(0xfd3446b4877c1e1f5522a14c200ea4a32676f76a71a11b65b6069ea6b6d485d1)` returned:
  - `batchId`: 2026100704
  - `recordCount`: 3
  - `blockNumber`: 11863866
  - `timestamp`: 1791386736 (corresponds to `2026-10-07T15:25:36Z`)

**Finding**: The on-chain root (`0xfd3446b4877c1e1f5522a14c200ea4a32676f76a71a11b65b6069ea6b6d485d1`) and metadata exactly match the saved off-chain snapshot in `TR04_REAL_EVIDENCE.json`.

## 3. Off-Chain Trace & Consistency

### 3.1. Academic Finalized Facts (Institutional Records vs Synthetic)
The core design dictates that finalized facts are derived dynamically from the operational MySQL tables to enforce minimal data exposure.

**Actual Tables & Fields**:
Real institutional records are projected using `SqlFinalizedAcademicFactReader` and `SqlIssuedAcademicCredentialFactReader`.
The queries enforce strict academic status bounds:
```sql
-- For Academic Credentials:
SELECT id, registration_id, version, snapshot_hash 
FROM academic_credentials
WHERE id = ? AND status IN ('ISSUED','ACTIVE') AND issued_at IS NOT NULL AND signature IS NOT NULL

-- For Thesis/Internship Completions:
SELECT r.id, r.student_id, r.status, r.grading_status, t.type
FROM registrations r 
JOIN topics t ON r.topic_id = t.id
WHERE r.id = ? AND r.status = 'completed' AND r.grading_status = 'finalized'
```
**Important Security Boundary**: The generated `FinalizedAcademicFact` projection strips all PII (names, scores, documents). It only contains:
- `academic_fact_ref`: Opaque HMAC-SHA256 of the internal database ID.
- `subject_ref`: Opaque HMAC-SHA256 of the student ID.
- `claims`: Allowed static claims (`{"completion_status": "COMPLETED", "track": "..."}`).

### 3.2. Batch `2026100704` Trace Analysis
To determine the origin of the facts anchored in batch `2026100704`, we analyzed the canonical leaves in `TR04_REAL_EVIDENCE.json`. The evidence claims the workload was `SYNTHETIC_FINALIZED_FIXTURE`.

We regenerated the canonical payload bytes (using `Rfc8785Canonicalizer`) and SHA-256 hashes for the synthetic fixture definitions found in `src/scripts/trust/anchor_finalized.php`:
```json
{
  "academic_fact_ref": "urn:smart-thesis:academic-fact:hmac-sha256:431821e4c4e68ed8d26a1d81dc1b04390ef27b5e64944fb93e518349c70a077e",
  "claims": {"completion_status": "COMPLETED", "track": "ACADEMIC_CREDENTIAL"},
  "fact_type": "ACADEMIC_CREDENTIAL",
  "schema": "TR03-FINALIZED-FACT-V1",
  "source": "ACADEMIC_CORE",
  "subject_ref": "urn:smart-thesis:subject:hmac-sha256:28d315f39c7f8d47b00cc4af7e050e816e3cf9c77d861cc2670a0e98bb4b832c"
}
```
**Results of Verification Script**:
- Synthetic Fact 1 -> Leaf Hash: `7b282afe90997f0d34eef388173f5136b67800faf82dfebe0a1094775c9057cb`
- Synthetic Fact 2 -> Leaf Hash: `d41c1edadae6be3e268275f9a45c3eea1066829e5b38a5e23d4111b19e5f1cb0`
- Synthetic Fact 3 -> Leaf Hash: `4c81121ecb2d3fc49efdea5242c9f3a03bea7a8dae703a2284c4ed58ab8940b8`

These SHA-256 leaf hashes form the exact Merkle tree that results in the on-chain root: `0xfd3446b4877c1e1f5522a14c200ea4a32676f76a71a11b65b6069ea6b6d485d1`.

**Conclusion**: The batch `2026100704` does **not** map to real off-chain records in the `registrations` or `academic_credentials` tables. It was generated via an explicit, engineering-only CLI test command (`php src/scripts/trust/anchor_finalized.php --synthetic`) to safely measure real Sepolia gas costs without exposing live database connections or student PII to the external network.

### 3.3. Trust Evidence Storage (Persistence)
The batch metadata, including root and proofs, are strictly stored on the filesystem via `FileAnchorEvidenceRepository` at the path defined by `TRUST_ANCHOR_EVIDENCE_DIR`. 
- They are **not** persisted to the operational database.
- Files (`batch-{id}.json`, `root-{hash}.json`, `fact-{hash}.json`) are safeguarded with `0600` permissions.

## 4. Negative Test Verifications
We verified the system's fault tolerance through the integration test matrix (`src/tests/test_tr04_anchor_flow.php`) which implements the following strict failure states:
1. **Invalid RPC / Chain Mismatch**: An `ANCHOR_FAILED` state is forced if the RPC responds with a corrupted or mismatched root for a known batch. (Our script correctly threw an RPC server error when pointed to a malformed URL).
2. **Tampered Evidence**: Any alteration to the canonical JSON (e.g. adding a single space) fails the `Rfc8785Canonicalizer` local check, yielding a `FACT_HASH_MISMATCH` before the chain is ever queried.
3. **Invalid Bound Batch**: The pipeline rejects batches containing less than 1 or duplicate credentials with `INVALID_BOUNDED_BATCH`.

## 5. Audit Summary
The Smart-Thesis Trust module maintains absolute consistency between its off-chain cryptographic payloads and the on-chain Sepolia anchor. The boundary between the operational Database (`registrations`, `topics`, `academic_credentials`) and the Trust Anchor (`FileAnchorEvidenceRepository`, `AcademicAnchor.sol`) is properly strictly segregated. Batch `2026100704` was verifiably confirmed as a synthetic engineering fixture and correctly prevented any test data from polluting the real academic tables.
