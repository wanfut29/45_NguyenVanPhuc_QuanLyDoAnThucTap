# M9 Blockchain Provenance & Smart Contract Architecture

This document specifies the minimal on-chain Solidity smart contract, Merkle tree batching formulation, proof serialization, and testnet deployment parameters for M9.

---

## 1. Minimal Smart Contract Scope & Governance Boundaries

In strict compliance with **Rule 68**, the Smart-Thesis on-chain contract is intentionally constrained to a **minimal cryptographic anchor**. 

### Forbidden Smart Contract Responsibilities
The smart contract **MUST NEVER**:
- Calculate or alter student grades.
- Manage thesis submission workflows or deadlines.
- Register student or lecturer relationships.
- Approve or reject defense councils.
- Store student identities, document files, or abstracts.

### Permitted Smart Contract Responsibilities
The smart contract **ONLY**:
1. Verifies that the sender is an authorized university issuer address (`onlyOwner` / `authorizedIssuer`).
2. Stores the 32-byte Merkle root along with epoch batch metadata.
3. Emits a canonical `RootAnchored` event containing the batch root, timestamp, and block number.

---

## 2. Minimal Solidity Interface (`IAcademicAnchor.sol`)

```solidity
// SPDX-License-Identifier: MIT
pragma solidity ^0.8.24;

interface IAcademicAnchor {
    event RootAnchored(
        uint256 indexed batchId,
        bytes32 indexed merkleRoot,
        address indexed issuer,
        uint256 timestamp,
        uint256 recordCount
    );

    event IssuerAuthorized(address indexed issuer);
    event IssuerRevoked(address indexed issuer);

    function anchorRoot(uint256 batchId, bytes32 merkleRoot, uint256 recordCount) external;
    function getRoot(uint256 batchId) external view returns (bytes32, address, uint256, uint256);
    function verifyProof(bytes32 leaf, bytes32[] calldata proof, bytes32 root) external pure returns (bool);
}
```

---

## 3. Merkle Tree Batching Formulation

To avoid incurring high on-chain gas costs for every individual thesis defense ($N=1$), academic credentials issued within an epoch (e.g. daily or per defense council) are batched into a balanced cryptographic Merkle tree:

```text
       Leaf 1: SHA256(Cred_1) ─┐
       Leaf 2: SHA256(Cred_2) ─┼── Node 12 ─┐
                               │            ├── Root: SHA256(Node 12 || Node 34)
       Leaf 3: SHA256(Cred_3) ─┐            │                     │
       Leaf 4: SHA256(Cred_4) ─┼── Node 34 ─┘                     ▼
                                                             Ethereum Sepolia
```

### Merkle Pair Hashing Rule
To prevent second pre-image attacks:
$$\text{Parent} = \text{SHA-256}(\min(\text{Left}, \text{Right}) \parallel \max(\text{Left}, \text{Right}))$$
Leaves are sorted lexicographically before building parent nodes. If the number of leaves is odd, the last leaf is duplicated to balance the tree.

---

## 4. Off-Chain Merkle Proof Durability & Verification

The verifier does not need the entire database or tree. The verifier requires:
1. **Target Artifact**: Canonical JSON credential $C$.
2. **Inclusion Proof**: Array of sibling hashes $P = \langle h_1, h_2, \dots, h_k \rangle$ where $k = \lceil \log_2 N \rceil$.
3. **Anchored Root**: $R$, retrieved from Ethereum Sepolia event or contract storage.

### Verification Equation
$$\text{Verify}(C, P, R) = \text{true} \iff \text{ReconstructRoot}(\text{SHA-256}(\mathcal{C}(C)), P) = R$$
Proof generation and verification execute in $< 5\text{ms}$ locally in PHP/JavaScript without requiring any on-chain gas.
