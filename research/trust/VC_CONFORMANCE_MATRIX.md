# W3C Verifiable Credentials (v1.1 / v2.0) Conformance Matrix

**Target Model**: `SmartThesis\Modules\Trust\Domain\Model\AcademicCredential`  
**Classification**: **Academic Signed Credential Prototype** (Not Full W3C VC Certified)  
**Date**: 2026-09-13  

---

## 1. Conformance Matrix

| W3C VC Dimension | Requirement / Specification | Prototype Implementation | Status | Forensic Analysis & Gap |
| :--- | :--- | :--- | :---: | :--- |
| **`@context`** | JSON-LD `@context` array mapping terms to IRIs (e.g. `https://www.w3.org/2018/credentials/v1`) | Embedded custom schema `$schema` string | `PARTIAL` | Does not include official W3C JSON-LD `@context` vocabulary URIs. |
| **`type`** | Array of type IRIs, including `VerifiableCredential` and domain type | Custom domain identifier (`credential_type = "academic_thesis_degree"`) | `PARTIAL` | Uses domain string instead of W3C type array `["VerifiableCredential", "AcademicDegreeCredential"]`. |
| **`issuer`** | URI or Object with `id` representing the issuing authority | Institutional identifier string (e.g. `did:smartthesis:institution:ctut` or URI) | `SUPPORTED` | Self-describing issuer URI representation. |
| **`credentialSubject`** | Object containing claims about the subject | Nested array containing blinded student ID, thesis title, degree, and GPA | `SUPPORTED` | Well-structured claims dictionary. |
| **`issuanceDate` / `validFrom`** | ISO 8601 UTC timestamp of issuance | `issuance_date` (ISO 8601 string, e.g. `2026-06-25T08:00:00Z`) | `SUPPORTED` | RFC 3339 / ISO 8601 compliant UTC timestamp. |
| **`proof`** | Cryptographic proof object containing `type`, `created`, `verificationMethod`, `proofValue` | Cryptographic signature field + detached proof structure | `PARTIAL` | Detached 64-byte Ed25519 signature is present, but not wrapped in standard Linked Data Proof (`Ed25519Signature2020`) JSON-LD object. |
| **`verificationMethod`** | URI to issuer's public key (e.g. `did:key:z6Mku...#key-1`) | Public key identifier string | `PARTIAL` | Embedded institutional key reference rather than resolvable DID document key URI. |
| **`credentialStatus`** | Pointer to revocation list / status registry (StatusList2021) | Lifecycle status (`ACTIVE`, `REVOKED`, `SUPERSEDED`) verified against on-chain anchor | `SUPPORTED` | Anchored lifecycle status verification via blockchain Merkle batch. |
| **Serialization** | UTF-8 JSON serialization | RFC 8785 (JCS) deterministic canonical byte representation | `SUPPORTED` | High-fidelity deterministic serialization. |
| **Revocation / Supersession** | Cryptographic verification of revoked / superseded versions | Built-in verification engine rejects revoked and flags superseded records | `SUPPORTED` | Full state machine support in `CredentialVerificationService`. |

---

## 2. Identifier Privacy & Cryptographic Analysis

### Formula: $\text{studentIdentifierHash} = \text{HMAC-SHA-256}(K_{\text{pseudonym}}, \text{"smart-thesis:credential-subject:v1:"} \mathbin{\Vert} \text{student\_id})$

1. **Key Entropy**: The pseudonymization key $K_{\text{pseudonym}}$ (`TRUST_PSEUDONYM_KEY`) is an external high-entropy secret ($\ge 256$ bits random entropy) managed outside the Git repository.
2. **Domain Separation**: The message context `"smart-thesis:credential-subject:v1:"` prevents cross-protocol identifier collision or dictionary reuse across different operational domains.
3. **Dictionary Resistance**: Because HMAC requires knowledge of the unexposed secret key $K_{\text{pseudonym}}$, an external adversary cannot precompute or exhaust the low-entropy student ID keyspace ($|S| \le 10^7$) via offline rainbow tables without compromising the key itself.
4. **Migration & Versioning**: Credentials explicitly tag `pseudonymScheme: "hmac_sha256_v1"` and `schemeVersion: "1.0"`. Legacy credentials produced under the deprecated static-salt scheme are labeled `legacy_sha256_static_salt_v0` (`schemeVersion: "0.1"`).
5. **On-Chain Privacy Gate**: Neither the raw student ID nor the student pseudonym hash is published directly onto public blockchain transactions; the public on-chain payload is strictly limited to batch Merkle roots and opaque cryptographic commitments.
6. **Scientific Classification**: This mechanism provides strong **keyed pseudonymization**, not anonymous zero-knowledge proof. In academic documentation, it is formally designated as a **domain-separated HMAC pseudonymous student identifier**.

---

## 3. Phase 4.3 Interoperability Upgrade (2026-11-21)

The following W3C VC Data Model 2.0, DID Web, Multi-TSA, and Multi-Network EVM components were implemented behind backward-compatible exports without altering `SCHEMA-CANON-V2` or weakening Core/Security gates:

| Component / Capability | Class / Endpoint | Implemented Local / API Behavior | Remaining Institutional Production Prerequisites |
|---|---|---|---|
| **W3C VC 2.0 JSON-LD + `eddsa-jcs-2022`** | `W3cVerifiableCredentialV2` + `verify-academic-credential.php?download=vc2` | Builds & verifies W3C VC 2.0 (`https://www.w3.org/ns/credentials/v2`, `DataIntegrityProof`, `eddsa-jcs-2022`, Zero-PII guard) alongside `SmartThesis-Portable-Proof-V1`. | External W3C VC 2.0 / Data Integrity Test Suite certification report against live production origin. |
| **`did:web` Document & Multikey (`Ed25519`)** | `DidWebDocument` + `src/api/trust/did.php` | Pure-PHP `Base58Btc` + multicodec (`0xed01`) Multikey `z6Mk...`, DID Core 1.0 JSON-LD export bound strictly to configured public key. | University IT DNS + HTTPS routing mapping `https://<domain>/.well-known/did.json` to `api/trust/did.php` and institutional Ed25519 key provisioning. |
| **Bitstring Status List v1.0** | `BitstringStatusList` + `src/api/trust/status-list.php` | Deterministic opaque-token indexing into GZIP+base64url (`u...`) `>= 131,072`-bit revocation bitstring read strictly from `academic_credentials.status`. | Production `TRUST_STATUS_LIST_URL` HTTPS publication & institutional signer key provisioning. |
| **Multi-TSA RFC 3161 Failover** | `FailoverRfc3161Provider` | Ordered HTTPS TSA endpoint + trust-anchor failover via `TSA_PROVIDERS_JSON` or `TSA_FAILOVER_URLS`; fail-closed `TSA_ALL_PROVIDERS_UNAVAILABLE`. | Procurement/provisioning of secondary commercial or national RFC 3161 CA trust anchors. |
| **Multi-Network EVM L2 / Mainnet Profiles** | `EvmNetworkProfile` + `MultiNetworkEvmAdapter` | Declarative profiles (`sepolia`, `base_sepolia`, `arbitrum_sepolia`, `polygon_amoy`, `base_mainnet`, `arbitrum_one`, `polygon_pos`) with `CHAIN_MISMATCH` & mainnet guard (`MAINNET_ANCHORING_NOT_AUTHORIZED`). | L2 RPC endpoint, funded relayer wallet, and institutional governance approval before mainnet/L2 deployment. |
| **Student Opt-In Credential Sharing** | `src/student/academic-credential.php` | Explicit opt-in "Sao chép liên kết xác minh" available strictly for `ACTIVE` credentials; keeps `student/profile.php` and `student/e-profile.php` separate. | None for code; institutional activation of credentials remains gated by Academic Core lifecycle. |
