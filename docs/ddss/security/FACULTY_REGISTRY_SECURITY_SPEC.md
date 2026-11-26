# DDSS Faculty Scope Registry — Security & Digital Signature Specification

**Document Version:** 1.0.0-RC1  
**Classification:** System Architecture & Cryptographic Specification  
**Status:** REQUIRED FOR PRODUCTION DEPLOYMENT (`BLOCKED_APPROVAL`)

---

## 1. Threat Model & Security Boundaries

### 1.1 Risks of Text-Based Department Scoping
In the canonical schema `SCHEMA-CANON-V2`, user profiles possess only an unstructured `users.department` column (e.g. `'CNTT'`, `'KT'`). Deriving Dean authority through `WHERE department = :dept` creates critical vulnerabilities:
1. **IDOR & Cross-Faculty Leakage:** Any actor possessing a manipulated session or unverified department can query foreign student records.
2. **Missing Round Boundaries:** A text field contains no awareness of academic years or registration rounds, breaking historical period isolation.
3. **Privilege Escalation:** Dean roles cannot be restricted to specific sub-cohorts without an external, operator-audited Access Control List (ACL).

### 1.2 JsonScopeProvider Architecture
To satisfy `SCHEMA_CHANGE = FORBIDDEN` while maintaining strict fail-closed security, `JsonScopeProvider` implements:
* **Out-of-Webroot Isolation:** File path must be outside Apache's document root. Canonical path traversal attacks (`../`) are rejected via `realpath()` validation.
* **Non-World-Writable Permissions:** The check `(fileperms($path) & 0002) !== 0` rejects any file writable by others. Permissions must be strictly `0600` or `0640` owned by `www-data`.
* **Resource Denial of Service Guards:** File size is strictly capped at 1 MB; grant array is capped at 5,000 items.
* **Exact Grant Match:** The `resolve()` method requires exactly 1 matching grant for `(actorId, facultyId, roundId)`. 0 or $>1$ matches throws `ACCESS_DENIED` (HTTP 403).

---

## 2. Asymmetric Digital Signature Protocol (Production Requirement)

> [!IMPORTANT]
> A simple SHA-256 hash manifest **is not a digital signature**. A hash only detects accidental corruption, not unauthorized tampering by an attacker with filesystem write access.

### 2.1 RC1.1 supported cryptographic profile

Production supports **ECDSA secp256r1 (P-256) + SHA-256**. RSA-PSS was an alternative in RC1; it is **not implemented** on the current PHP 8.3 verifier. RSA with OPENSSL_ALGO_SHA256 uses PKCS#1 v1.5 and must never be described as RSA-PSS. Production rejects RSA keys. Choosing ECDSA satisfies the specified OR alternative; an institution requiring RSA-PSS must keep deployment blocked pending an implementation and independent tests.

Registry content must already be exact RFC 8785 canonical bytes, UTF-8 without BOM/newline. Reuse Trust's Rfc8785Canonicalizer with object-preserving decoding. Noncanonical input is rejected even if signed. Duplicate JSON names cannot survive exact canonical-byte comparison. No ad-hoc decode/re-encode or fallback verification is permitted in production. Detached signature is `${path}.sig`, DER-encoded ECDSA signature, optionally strict Base64 encoded; it is not IEEE-P1363 concatenated r||s.

Public key selection is exclusively server configuration. Production requires DDSS_REGISTRY_KEY_CLASS=INSTITUTIONAL, DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED=1, DDSS_REGISTRY_KEY_REVOKED=0, a SHA-256 pin of OpenSSL's normalized public PEM in DDSS_REGISTRY_KEY_SHA256, and valid DDSS_REGISTRY_KEY_NOT_BEFORE / DDSS_REGISTRY_KEY_NOT_AFTER timestamps. Registry signed issued_at / expires_at bound replay validity. Missing/expired/revoked/wrong-algorithm or unpinned trust material fails closed. TEST_ONLY class is forbidden. These configuration assertions must be authenticated by institutional provisioning; a string is not proof of institutional authority.

Production always requires signature, even if DDSS_ALLOW_UNSIGNED=1. Only VERIFIED_INSTITUTIONAL scope data can be read in production. Non-production keeps raw-byte legacy RSA/EC verification for synthetic compatibility; it claims neither production trust nor canonical RFC 8785 mode. Registry filesystem checks still apply.

No private signing key is needed by the runtime verifier. It receives a trusted **public** verification key and authentic signed registry. The institutional private key remains exclusively under authorized institutional control. Test keys are ephemeral and never installed in a production trust store. No actual institutional provisioning has been performed.

Policy configuration now embeds schema 2.0.0 academic_policy. Legacy APPROVED cannot activate policy. Explicit TEST_ONLY is accepted only for VERIFIED_SYNTHETIC + APP_ENV=test. Operational admission uses VersionedAcademicPolicy; project approval supports hypotheses, not official academic decisions.
