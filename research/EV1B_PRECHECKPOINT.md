# EV1B Pre-Checkpoint State Assessment

**Timestamp**: 2026-09-13T10:02:00+07:00  
**Current HEAD**: `42409662acf37b8c023a7dc71207cb4c6ab0e1f2` (`feat(research): checkpoint local ai and trust prototypes`)  
**Target Repository**: `/home/ducph/Projects/Smart-Thesis`  

---

## 1. Git Status Overview

### Modified Tracked Files (9 files):
- `research/EXPERIMENT_REGISTRY.md` (Updated with live E2 experiment entries)
- `research/ai/DATA_R_MANIFEST.json` (Dataset manifest lineage updates)
- `research/ai/GOLD_SET_PROTOCOL.md` (Annotation protocol updates)
- `research/ai/M8_FINAL_REPORT.md` (Audited report updates)
- `research/ai/results/EXP_AI_TELEMETRY_COST.json` (Telemetry cost model)
- `research/ai/results/EXP_AI_TELEMETRY_COST.md` (Telemetry report)
- `research/trust/M9_FINAL_REPORT.md` (Audited report updates)
- `src/modules/Intelligence/Infrastructure/Adapter/QdrantVectorSearchAdapter.php` (Point ID normalization and original ID handling)
- `src/tests/run_all.php` (Registered new suites: Qdrant E2, Property-based matching, RFC 8785, Failure independence)

### Key Untracked Research Artifacts:
- `research/ai/DATA_R_ACQUISITION_PROTOCOL.md`
- `research/ai/SAMPLING_RATIONALE.md`
- `research/ai/results/ALLOCATION_PROPERTY_TESTS.json`
- `research/ai/results/GEMINI_LIVE_EVIDENCE.json`
- `research/ai/results/QDRANT_E2_EVIDENCE.json`
- `research/trust/RFC8785_CONFORMANCE_REPORT.md`
- `research/trust/VC_CONFORMANCE_MATRIX.md`
- `research/trust/build/` (`AcademicAnchor.bin`, `AcademicAnchor.abi`)
- `research/trust/results/EXP_TRUST_MERKLE_CPU_BENCHMARK.json`
- `research/trust/results/EXP_TRUST_MERKLE_CPU_BENCHMARK.md`
- `research/trust/results/REAL_LOCAL_EVM_EVIDENCE.json`
- `research/trust/scripts/deploy_and_test_local_evm.js`
- `src/modules/Intelligence/Tests/benchmark_gemini_live.php`
- `src/modules/Trust/Tests/benchmark_merkle_cpu_robust.php`
- `src/tests/test_failure_independence.php`
- `src/tests/test_m85_property_based_allocation.php`
- `src/tests/test_m8_qdrant_e2.php`
- `src/tests/test_m9_rfc8785_conformance.php`

---

## 2. Identified Discrepancies Requiring Remediation (EV1B Scope)

1. **P0-01 (Gemini Evidence Classification)**:
   - Real network request reached Google API endpoint, but returned `HTTP 429 RESOURCE_EXHAUSTED` due to depleted project credits.
   - Classification must distinguish `Gemini Provider Reachability (E3-PARTIAL)` from `Gemini Successful Model Execution (NOT YET E3)`.
   - Latency 1532.71 ms must be clearly classified as 429 error-path network round-trip, not model inference latency.

2. **P0-02 (RFC 8785 Conformance Claim vs. Unicode NFC Normalization)**:
   - JCS/RFC 8785 mandates preserving JSON string sequences as-is; it forbids canonicalizers from altering Unicode normalization form.
   - Current canonicalizer performed NFC normalization during canonicalization, and test `JCS-04` asserted NFC conversion.
   - Status must be changed to `NON-CONFORMANT / REMEDIATION REQUIRED` until corrected to preserve raw strings, and IEEE-754 number serialization (exponential, integer doubles, `-0`) and UTF-16 code unit property sorting must be rigorously verified.

3. **P0-03 (Student Pseudonymization & Low Entropy Salt)**:
   - Current implementation used `SHA-256(student_id || static_salt)` with a hardcoded application salt (`smart_thesis_provenance_salt_2026`).
   - Must be upgraded to `HMAC-SHA-256(TRUST_PSEUDONYM_KEY, domain_separated_message)` where key is high-entropy external environment variable, retaining backward-compatible scheme tagging.

4. **P1-01 (Qdrant Silent Fallback & Version Pinning)**:
   - Default fallback must not silently swap retrieval mechanisms; default should be `AI_VECTOR_FALLBACK=none` with explicit `degraded_mode = true` telemetry.
   - Running container image digest and exact version must be discovered and pinned.
