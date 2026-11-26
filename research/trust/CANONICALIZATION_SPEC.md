# M9 Deterministic Canonicalization & SHA-256 Specification

In accordance with **Rule 62** and **Rule 63**, calculating an artifact hash directly from raw database rows or unstandardized JSON strings (`json_encode($row)`) is strictly prohibited due to key ordering ambiguities, whitespace non-determinism, and floating-point serialization variances.

This document specifies the exact, reproducible byte-level transformation rules adhering to **RFC 8785 (JSON Canonicalization Scheme - JCS)**.

---

## 1. Canonicalization Transformation Rules

1. **Character Encoding**: The output stream must strictly be encoded in **UTF-8** with **zero Byte Order Mark (BOM)**.
2. **Unicode Normalization Form**: All textual string values must be converted to **Unicode Normalization Form C (NFC)** prior to serialization.
3. **Lexicographical Key Ordering**: All object member keys must be sorted lexicographically in ascending order based on their UTF-16 code units (as required by RFC 8785).
4. **Whitespace Rules**:
   - Zero structural whitespace between keys, colons, commas, and braces.
   - Separators must strictly be `:` and `,` without padding (`{"a":1,"b":2}`).
5. **Numeric Formatting**:
   - Integers are formatted as decimal strings without leading zeros.
   - Decimals/grades are formatted to exactly 2 decimal places (`8.50`, `9.00`).
   - Exponential notation (`1e-5`) and NaN / Infinity are strictly forbidden.
6. **Date & Time Standard**:
   - Dates and timestamps must strictly adhere to **ISO 8601 in UTC** with explicit `'Z'` suffix:
     `YYYY-MM-DDTHH:MM:SSZ` (e.g. `2026-09-12T14:30:00Z`).
   - Local offsets (`+07:00`) must be converted to UTC before serialization.
7. **Null and Boolean Representation**:
   - Null values are serialized as literal `null`. Optional empty arrays are serialized as `[]`.
   - Booleans are serialized as lowercase `true` or `false`.

---

## 2. Canonical Academic Credential Schema (Schema Version: `1.0.0`)

```json
{
  "$schema": "https://smart-thesis.edu.vn/schemas/academic-credential-v1.json",
  "academicClaim": {
    "councilDecision": "APPROVED",
    "defenseDate": "2026-06-25T08:00:00Z",
    "degreeLevel": "ENGINEER",
    "faculty": "Information Technology",
    "finalGrade": "8.75",
    "topicTitle": "Privacy-Preserving Verifiable Academic Credentials"
  },
  "credentialSubject": {
    "studentIdentifierHash": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"
  },
  "issuanceDate": "2026-06-30T10:00:00Z",
  "issuer": {
    "id": "did:web:smart-thesis.edu.vn:issuers:faculty-it",
    "name": "Can Tho University of Technology"
  },
  "schemaVersion": "1.0.0"
}
```

---

## 3. Cryptographic Hash Calculation: SHA-256

Let $\mathcal{C}(A)$ represent the canonical UTF-8 byte sequence produced by applying RFC 8785 canonicalization to academic artifact $A$.

The authoritative **Artifact Hash** is computed as:
$$\text{artifact\_hash} = \text{SHA-256}(\mathcal{C}(A))$$

### Invariant Verification Tests
The implementation suite must mathematically prove:
1. **Determinism**: Given identical canonical inputs at different runtimes, the resulting hash is byte-for-byte identical:
   $$\text{SHA-256}(\mathcal{C}(A)) = \text{SHA-256}(\mathcal{C}(A))$$
2. **Avalanche Effect (Tamper Sensitivity)**: Flipping a single bit or changing a single byte in $\mathcal{C}(A)$ causes $\ge 40\%$ of output hash bits to change, yielding an entirely distinct hex string:
   $$\mathcal{C}(A) \ne \mathcal{C}(A') \implies \text{SHA-256}(\mathcal{C}(A)) \ne \text{SHA-256}(\mathcal{C}(A'))$$
