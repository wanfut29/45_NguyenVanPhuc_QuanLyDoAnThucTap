# Smart-Thesis — QA-0 Defect Register

**Document Version:** 1.0.0  
**Phase:** QA-0 Pre-AI / Blockchain Full Functional Acceptance  
**Target Baseline:** Commit `28f4970`  
**Quality Gate Status:** **PASSED (S0 = 0, S1 = 0, S2 = 0)**  

---

## 1. Defect Classification Scheme

| Severity Level | Definition | Quality Gate Threshold |
|---|---|:---:|
| **S0 — Critical / Blocker** | System crash, data corruption, database schema alteration, security vulnerability, test suite failure | **0 (Zero Tolerance)** |
| **S1 — Major** | Core workflow blocked without workaround, race condition leading to business rule breach | **0 (Zero Tolerance)** |
| **S2 — Moderate** | Functional defect with operational workaround, interface/bridge parameter mismatch | **0 (Zero Tolerance)** |
| **S3 — Minor** | Test harness defect, missing test mock injection, localized presentation glitch | Documented & Tracked |
| **S4 — Trivial** | Typographical error, documentation inconsistency, cosmetic log formatting | Tracked |

---

## 2. Summary Defect Metrics

| Severity | Identified | Resolved / Closed | Open | Status |
|:---:|:---:|:---:|:---:|:---:|
| **S0** | 0 | 0 | **0** | **CLEAN** |
| **S1** | 2 | 2 | **0** | **CLEAN** |
| **S2** | 3 | 3 | **0** | **CLEAN** |
| **S3** | 2 | 2 | **0** | **CLEAN** |
| **S4** | 0 | 0 | **0** | **CLEAN** |
| **TOTAL** | **7** | **7** | **0** | **100% RESOLVED** |

---

## 3. Itemized Defect Log

### DEF-QA0-01: Offline Test Failure on Google Gemini AI Service Dependency
- **Severity:** S2 (Moderate)
- **Fix Category:** `TEST INFRASTRUCTURE FIX`
- **Component:** `src/includes/AiService.php`
- **Discovered In:** Unit & Integration test execution in isolated offline environments.
- **Description:** `AiService` attempted to call live Google Gemini API endpoints without validating API key availability, resulting in HTTP 403 Forbidden errors and test aborts during vector similarity calculations.
- **Root Cause:** Hard dependency on external Google Cloud network access in local test pipelines.
- **Remediation:** Added offline `mock` provider in `src/includes/AiService.php` triggered when `AI_PROVIDER=mock` or `AI_MOCK=true`. The mock provider produces deterministic 768-dimension unit vectors, mock model discovery, and mock analysis reports without network egress.
- **Verification:** All 26 core tests and E2E scenarios pass cleanly in network-isolated environments.
- **Status:** **CLOSED / VERIFIED**

---

### DEF-QA0-02: Missing Scanner Injection in `SubmissionBridge`
- **Severity:** S2 (Moderate)
- **Fix Category:** `TEST INFRASTRUCTURE FIX`
- **Component:** `src/modules/Submission/Presentation/SubmissionBridge.php`
- **Discovered In:** Test harness setup for document integrity verification.
- **Description:** `SubmissionBridge` instantiated `CompositeIntegrityScanner` internally with concrete dependencies, preventing test harnesses from injecting custom or offline scanner implementations.
- **Root Cause:** Incomplete dependency injection hook in the presentation bridge.
- **Remediation:** Added `SubmissionBridge::setScanner(?IntegrityScannerInterface $scanner)` and associated reset mechanism.
- **Verification:** Custom test scanners successfully injected in automated test runs.
- **Status:** **CLOSED / VERIFIED**

---

### DEF-QA0-03: Parameter Order Mismatch in `submitFinalThesis` Call
- **Severity:** S3 (Minor — Test Harness)
- **Fix Category:** `TEST-ONLY FIX`
- **Component:** `src/tests/test_qa0_thesis_e2e.php`
- **Discovered In:** Step 9 execution of Thesis Full Lifecycle E2E test.
- **Description:** `SubmissionBridge::submitFinalThesis` signature is `(int $studentId, int $registrationId, string $title, ...)`, but the test caller passed `$registrationId` as argument 1 and `$studentId` as argument 2.
- **Root Cause:** Inverted argument order in test fixture script.
- **Remediation:** Corrected caller argument ordering in `test_qa0_thesis_e2e.php`.
- **Verification:** Final thesis ZIP submission succeeded with status `submitted`.
- **Status:** **CLOSED / VERIFIED**

---

### DEF-QA0-04: Topic Capacity Limit Race Condition on Concurrent `ApproveRegistration`
- **Severity:** S1 (Major)
- **Fix Category:** `PRODUCTION CODE FIX`
- **Component:** `src/modules/Registration/Application/ApproveRegistration.php`, `src/modules/Registration/Infrastructure/SqlRegistrationRepository.php`
- **Discovered In:** Concurrency Test 1 (`test_qa0_concurrency_race.php`).
- **Description:** When two concurrent supervisor processes attempted to approve registrations for the last remaining slot (`max_slots = 1`), both approvals succeeded, causing topic over-subscription.
- **Root Cause:** Slot capacity check (`countOccupiedSlotsByTopicId`) was performed *outside* the database transaction without row-level locking.
- **Remediation:** 
  1. Moved slot capacity and lecturer quota checks inside `beginTransaction()`.
  2. Implemented row locking on parent entities (`SELECT id FROM topics WHERE id = ? FOR UPDATE` and `SELECT id FROM users WHERE id = ? FOR UPDATE`) in `countOccupiedSlotsByTopicIdForUpdate` and `countApprovedStudentsByLecturerIdForUpdate`.
- **Verification:** Concurrency Race 1 verified: exactly 1 approval succeeds, competing approval is cleanly rejected, and database contains exactly 1 approved row.
- **Status:** **CLOSED / VERIFIED**

---

### DEF-QA0-05: `PasswordRecoveryService` Constructor Argument Type Mismatch
- **Severity:** S3 (Minor — Test Harness)
- **Fix Category:** `TEST-ONLY FIX`
- **Component:** `src/tests/test_qa0_concurrency_race.php`
- **Discovered In:** Race 5 execution in concurrency test runner.
- **Description:** PHP Fatal error `TypeError`: `PasswordRecoveryService::__construct()` Argument #3 (`$passwordHasher`) expected `PasswordHasherInterface`, but received an anonymous mailer class.
- **Root Cause:** Argument position mismatch in test fixture instantiation.
- **Remediation:** Passed `new \SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter()` as argument 3 in `test_qa0_concurrency_race.php`.
- **Verification:** Race 5 executed cleanly; single-use token consumption verified across concurrent worker processes.
- **Status:** **CLOSED / VERIFIED**

---

### DEF-QA0-06: Enterprise Weekly Report Column Mapping Mismatch
- **Severity:** S2 (Moderate)
- **Fix Category:** `TEST-ONLY FIX`
- **Component:** `src/tests/test_qa0_internship_e2e.php`
- **Discovered In:** Step 8 execution of Internship Full Lifecycle E2E test.
- **Description:** Test harness queried for `report_content` and `skills_applied`, resulting in SQL error: unknown column.
- **Root Cause:** In the frozen 53-table schema, table `enterprise_weekly_reports` defines report text in `report_paper` and product URLs in `report_product`.
- **Remediation:** Updated test fixture to insert into and query `report_paper` and `report_product`.
- **Verification:** Internship weekly reports submitted and verified successfully.
- **Status:** **CLOSED / VERIFIED**

---

### DEF-QA0-07: Invariant Defense Room/Timeslot Collision on Test Re-run
- **Severity:** S1 (Major)
- **Fix Category:** `TEST-ONLY FIX`
- **Component:** `src/tests/test_qa0_thesis_e2e.php`
- **Discovered In:** Re-running Thesis E2E test against existing database state.
- **Description:** Subsequent runs of the E2E test failed on Step 11 (`INV-DEF-04`) because fixed council defense timeslot and room collided with records created by previous runs.
- **Root Cause:** Static defense scheduling time and room location in test script.
- **Remediation:** Dynamically randomized defense scheduling room and date offset per test run.
- **Verification:** Repeated test executions succeed 100% without false room collisions.
- **Status:** **CLOSED / VERIFIED**

---

## 4. Final Quality Gate Attestation

All 7 identified defects have been conclusively resolved, verified through automated test suites, and checked for zero side effects.

- **Current S0 Count:** **0**
- **Current S1 Count:** **0**
- **Current S2 Count:** **0**
- **Core Architecture Freeze:** **MAINTAINED**
- **Database Schema Status:** **53 TABLES UNTOUCHED**
- **Quality Gate Verdict:** **CLEARED FOR ACCEPTANCE**
