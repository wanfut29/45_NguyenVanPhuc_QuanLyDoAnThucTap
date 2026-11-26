# Smart-Thesis Trust Threat Model (REPORT-R2.1)

## Assets and boundaries

Assets are the original document bytes, authoritative academic state, issuer keys, TSA responses, canonical credential payloads, Merkle roots/proofs, contract/network identity and verification bundles. Operational DB, signer/TSA, proof distribution, RPC/provider and EVM contract are separate trust boundaries.

| Subject/failure | Capability assumed | Covered control/evidence | Residual limitation |
|---|---|---|---|
| DBA | Can alter relational rows but does not automatically own issuer/TSA keys | RSA/TSA evidence can expose post-signature change | Compromised DBA plus signing key is outside this control |
| Application admin | Authorized application actions, not raw issuer key access by definition | RBAC/audit trails | Admin authorization does not make an event academically true |
| Valid issuer | Can sign legitimate or illegitimate payloads | Issuer identity, schema/version, audit and revocation policy | Signature proves key use, not truth |
| Signing-key attacker | Signs arbitrary payloads | Rotation/revocation and incident timestamps required | Current prototype does not complete public status resolution |
| TSA compromise/failure | Can misstate or withhold TSA evidence | Preserve TSA response and distinguish event/TSA/anchor time | TRUST-A remains dependent on TSA assumptions |
| RPC/provider failure | Drops, delays, forks or misreports transactions | Receipt/finality policy, retry idempotency and multiple RPC checks | Sepolia remains NOT_RUN |
| Contract owner compromise | Anchors unauthorized roots or changes privileged state | Allow-list, events and owner/key governance | Local EVM access-control tests are bounded E2 evidence |
| Verifier with incomplete bundle | Has file or proof but lacks issuer/network/status context | Fail closed on missing/stale proof, wrong issuer/contract, pending anchor | Proof availability is an operational dependency; verifier is not presumed malicious |

## Security claims

TRUST-A is RSA/TSA integrity in the Core. TRUST-B is a locally signed academic credential prototype and is not yet full W3C VC 2.0 interoperability because JSON-LD context/DID/status resolution is incomplete. TRUST-C/D have local Ganache EVM evidence only; public Sepolia anchoring is NOT_RUN. Merkle inclusion proves membership in a committed root under the encoding and key assumptions; it does not prove completeness, content truth, legal authorship or that an event should have occurred.

No plaintext file, StudentID, grade or other PII should be placed on a public chain. Hashes and metadata may remain linkable through auxiliary information, so “hash-only” is not a GDPR compliance conclusion. A lawful-basis, retention, erasure, linkability and data-protection assessment remains an operator/legal action.
