# SMART-THESIS — DDSS SECURITY GATE & AUTHORIZATION REVIEW

> **Evaluation Focus:** Critical Academic Security Gates (`CORE-001`, `CORE-002`) & DDSS Defense-in-Depth  
> **Candidate Commit:** `0c463ac1f37e92a824b9d9cbd979e84112a7484f`  
> **Candidate Tree SHA:** `406f189725c6401e8637449396f3c770303867c6`  
> **Evaluation Date:** October 30, 2026  
> **Security Status:** **ALL GATES VERIFIED & PASSING**

---

## 1. Scope & Security Invariants

In accordance with `AGENTS.md` and the Smart-Thesis security model:
1. **Grading Integrity (`CORE-001`):** No unauthorized actor may view, draft, or finalize grades. Only the specifically assigned supervisor or defense council member may grade an academic registration.
2. **User Management Safety (`CORE-002`):** Privileged account operations (creation, editing, role assignment, deactivation, deletion) must enforce role hierarchy, concurrency row locking, and prevent self-demotion or destruction of the last administrative account.
3. **DDSS Subsystem Security:** Executive decision analytics must enforce faculty-scoped fail-closed authorization, cryptographically verified registry profiles, and zero write exposure to academic facts.

---

## 2. Gate Review: `CORE-001` Grading Scope Authorization

### 2.1 Enforcement Mechanism
Grading authorization is enforced at both the HTTP presentation boundary and the core domain layer:
- **Presentation Endpoints:**
  - `src/lecturer/grading_form.php` (GET view)
  - `src/lecturer/save_grading.php` (POST submit/save draft)
- **Application Orchestrator:**
  - `SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge`
  - `SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow::context($registrationId, $actorId, true)`

### 2.2 Invariant Verification
1. **Live HTTP Boundary Verification (`test_mc1_http_authorization.php`):**
   - Attempt by unassigned lecturer to GET `/lecturer/grading_form.php?reg_id=1` returns **HTTP 403 `OBJECT_SCOPE_DENIED`**.
   - Attempt by unassigned lecturer to POST `/lecturer/save_grading.php` returns **HTTP 403 `OBJECT_SCOPE_DENIED`**.
   - Attempt by student to access grading routes returns **HTTP 403 `FORBIDDEN`**.
   - Attempt by IT Admin to submit grades returns **HTTP 403 `OBJECT_SCOPE_DENIED`** (IT Admins maintain system accounts but have no academic grading jurisdiction).
2. **Concurrency & Lock Guard:**
   - Grade evaluation transactions execute under row-level database locks (`SELECT ... FOR UPDATE`).
   - Grade drafts saved under `save_draft` or `rebind_draft` remain in `POLICY_PENDING` state until formal council quorum or supervisor submission occurs.
3. **Audit Logging:**
   - Every unauthorized grading attempt triggers a structured audit log entry with code `GRADING_DENIED`, capturing `actor_id`, `registration_id`, IP address, and timestamp.

---

## 3. Gate Review: `CORE-002` Privileged User Management

### 3.1 Enforcement Mechanism
Privileged user operations are governed by:
- `SmartThesis\Modules\Identity\Application\UserManagementPolicy`
- `SmartThesis\Modules\Identity\Infrastructure\UserManagementGuard`
- Endpoints: `src/admin/users.php` and `src/admin/students.php`

### 3.2 Invariant Verification
1. **Role Hierarchy Invariant (`test_mc1_user_management.php`):**
   - An actor cannot grant a role higher than their own authority.
   - Non-admin roles (Lecturer, Secretary, Dean) cannot create or modify administrator accounts.
2. **Self-Demotion & Self-Deletion Protection:**
   - An administrator logged into the system cannot delete their own account or downgrade their own role to prevent lockout.
3. **Last-Active-Privileged-Account Protection:**
   - The system queries for active administrators under a pessimistic lock (`SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 FOR UPDATE`).
   - Any operation that would leave the system with zero active administrators is rejected with domain error `LAST_ACTIVE_ADMIN_PROTECTED`.
4. **CSRF & HTTP Safety:**
   - Student archiving and user deactivation require a valid CSRF token and POST method. Unauthenticated or GET attempts are rejected with HTTP 403/405.

---

## 4. Gate Review: DDSS Subsystem Security Architecture

### 4.1 Authoritative Faculty Registry (Fail-Closed)
- **Problem:** User profiles in legacy systems may contain arbitrary text strings for `department` without authoritative faculty hierarchy.
- **Enforcement:** The DDSS `JsonScopeProvider` and `FACULTY_REGISTRY_SECURITY_SPEC.md` mandate that faculty scope must be resolved exclusively against a cryptographically anchored registry (`registry.json`).
- **Fail-Closed Behavior:**
  - If a user has no verified faculty mapping in `registry.json`, access is immediately denied (`SCOPE_UNKNOWN` -> HTTP 403).
  - Department text matching alone is strictly rejected.
  - Cross-faculty queries (e.g. Dean of Faculty A requesting data for Department in Faculty B) fail closed (`SCOPE_MISMATCH` -> HTTP 403).

### 4.2 Cryptographic Verification: ECDSA P-256 + RFC 8785 (JCS)
- Faculty registry profiles are authenticated using digital signatures:
  - **Algorithm:** `ECDSA_P256_SHA256` (OpenSSL standard curve `prime256v1`).
  - **Canonicalization:** **RFC 8785 (JSON Canonicalization Scheme - JCS)** ensures deterministic byte representation prior to hashing and verification.
  - **Signature Enforcement:** Evaluated in `test_ddss_rc11_integration.php` (29 checks). Any profile with a mutated byte, altered authority public key, or malformed signature fails closed.

### 4.3 Direct SQL Isolation
- **Verification:** Presentation controllers (`src/dean/dashboard.php`, `src/api/dean/*.php`) contain **zero inline SQL queries**.
- **Data Access:** Exclusively routed through `DdssReadOnlySqlReader` and `SqlSnapshotRepository`.
- **Read-Only Invariant:** Repositories only issue parameterized `SELECT` queries. All `INSERT`, `UPDATE`, `DELETE`, `ALTER`, or `DROP` statements are prohibited and fail validation.

### 4.4 Data Privacy & AI Containment
- DDSS calculations operate on local aggregated database snapshots.
- No student PII (full names, identification numbers, phone numbers) or thesis outlines are transmitted outside the host environment.
- Advisory simulations (e.g. Gale-Shapley matching, council optimization) execute deterministic in-memory algorithms, ensuring complete repeatability without external AI dependency.

---

## 5. Security Gate Summary

| Gate ID | Security Standard | Verification Suite | Status |
|---|---|---|:---:|
| `CORE-001` | Live HTTP Grading Authorization & Scope Check | `test_mc1_http_authorization.php` | **PASS** |
| `CORE-001` | Unified Grading Concurrency & Transaction Lock | `test_unified_grading.php` | **PASS** |
| `CORE-001` | Presentation Layer SQL Decoupling | `test_m72a_presentation_boundaries.php` | **PASS** |
| `CORE-002` | User Management Policy & Role Hierarchy | `test_mc1_user_management.php` | **PASS** |
| `CORE-002` | Last-Active-Admin Concurrency Lock Guard | `test_mc1_user_management.php` | **PASS** |
| `DDSS-SEC-01` | Faculty Registry Fail-Closed Scope Authorization | `test_ddss_api_contract.php` | **PASS** |
| `DDSS-SEC-02` | ECDSA P-256 + RFC 8785 (JCS) Profile Verification | `test_ddss_rc11_integration.php` | **PASS** |
| `DDSS-SEC-03` | Read-Only SQL Boundary & Injection Prevention | `test_ddss_repository.php` | **PASS** |
| `DDSS-SEC-04` | CSRF & Multi-Role HTTP Authentication | `test_ddss_http_integration.php` | **PASS** |
| `DDSS-SEC-05` | Zero PII Transmission to External Systems | `test_ddss_academic_intelligence.php`| **PASS** |
