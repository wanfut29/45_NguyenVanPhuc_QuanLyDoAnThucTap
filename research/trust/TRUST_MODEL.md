# M9 Trust Model, Adversary Capabilities & Privacy Specification

---

## 1. Threat Model & Adversary Capabilities

The Trust Layer models an untrusted, adversarial post-issuance environment:

### In-Scope Threat Vectors
1. **Malicious Database Administrator / Compromised Database**:
   - *Attack*: An attacker with root SQL access modifies a student's thesis grade or defense council minutes in `registrations` or `grades` after graduation.
   - *Defense*: The altered database row generates a different canonical SHA-256 hash. The digital signature breaks, and the recomputed Merkle root fails to match the immutable root anchored on Ethereum Sepolia.
2. **Student Credential Forgery**:
   - *Attack*: A student modifies a PDF transcript or creates a fraudulent certificate claiming "Grade A" instead of "Grade C".
   - *Defense*: Third-party verifiers verify the digital signature using the institution's public key; tampered bytes cause signature verification failure.
3. **Institutional Repudiation**:
   - *Attack*: An institution attempts to retroactively deny that it issued an approved thesis or claims that an embarrassing research topic was never approved.
   - *Defense*: The public timestamp on the Ethereum Sepolia block provides an immutable, third-party proof that the specific artifact hash existed at that exact point in time.

### Out-of-Scope Threat Vectors
- Private key compromise through physical theft or compromised server memory (addressed via institutional key governance and hardware security modules).
- Sybil attacks or 51% consensus reorganization on public Ethereum Mainnet.

---

## 2. Non-Repudiation Terminology & Cryptographic Decomposition

In adherence to **Rule 66**, Smart-Thesis explicitly disclaims the blanket statement that *"Blockchain guarantees non-repudiation"*. Non-repudiation is achieved only through the orthogonal combination of distinct cryptographic primitives:

```text
+-----------------------+     +-------------------------------------------------------+
|  Cryptographic Layer  |     |               Specific Security Property              |
+-----------------------+     +-------------------------------------------------------+
| SHA-256 Digest        | --> | Integrity (Detects any byte-level artifact alteration) |
| Asymmetric Signature  | --> | Issuer Attribution & Authenticity (Proves who signed)  |
| Merkle Inclusion Path | --> | Batch Membership Evidence (Proves leaf belongs to root)|
| Ethereum Sepolia      | --> | Censorship-Resistant Public Timestamp & State Anchor  |
| Credential Registry   | --> | Lifecycle Status (Proves credential is not revoked)   |
| Key Governance (HSM)  | --> | Organizational Accountability & Key Custody           |
+-----------------------+     +-------------------------------------------------------+
```

---

## 3. Strict On-Chain Privacy Invariant (Zero-PII On-Chain)

In accordance with GDPR, Vietnamese Decree 13/2023/ND-CP on Personal Data Protection, and **Rule 65 & 84**:

### Absolute On-Chain Data Restrictions
The following data fields are **STRICTLY FORBIDDEN** from ever appearing in plaintext, base64, or reversibly encrypted form within any Ethereum transaction payload, event parameter, or contract storage:
- Student full name, student ID (MSSV), date of birth, identity card (CCCD/CMND).
- Email address, phone number, physical address.
- Grade numerical value, grade letter, council feedback comments.
- Full topic abstract, manuscript text, source code files, PDF documents.

### Permitted On-Chain Artifacts
The only data written to the blockchain comprises:
- `merkleRoot`: A 32-byte (`bytes32`) hash representing the root of a batch of academic credentials.
- `batchId`: An integer identifier for tracking issuance epochs.
- `issuerAddress`: The 20-byte Ethereum address (`address`) of the authorized university signer.
- `block.timestamp`: The consensus timestamp provided by the Ethereum blockchain.
