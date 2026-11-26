# Smart-Thesis — Full Test Plan (Pre-AI / Blockchain QA-0 Acceptance)

**Document Version:** 1.0.0  
**Phase:** QA-0 Pre-AI / Blockchain Full Functional Acceptance  
**Target Baseline:** Commit `28f4970` (`refactor(core): close final application boundary violations`)  
**Status:** Approved & Executed  

---

## 1. Objectives & Scope

### 1.1 Objectives
1. Perform comprehensive functional verification of the core Smart-Thesis application baseline prior to any AI (M8) or Blockchain (M9) capabilities being layered on.
2. Verify zero regressions, zero boundary violations, and strict compliance with all 53 frozen database tables and architectural invariants.
3. Establish 100% test pass rate (0 Failed, 0 Blocked) across all test runners, unit suites, integration suites, concurrency suites, and full lifecycle end-to-end scenarios.
4. Provide definitive sign-off on core stability to unlock M8 and M9 development tracks.

### 1.2 In-Scope
- **Identity & Access Management:** Local authentication, Google OAuth verification, password recovery with single-use tokens and rate limiting, role-based access control (Student, Lecturer, Dean, Admin, Enterprise).
- **Academic Management:** Academic years, semesters, rounds, criteria, quotas, student eligibility thresholds.
- **Topic Management:** Lecturer proposals, enterprise proposals, dean reviews, topic capacities, search, and duplication.
- **Registration & Allocation:** Student applications, supervisor approvals, Gale-Shapley matching, preference cancellation cascades, introduction letters with cryptographic QR tokens.
- **Submission & Document Lifecycle:** Outline submission, weekly logbook reports, final thesis ZIP uploads, file integrity scanners, TSA timestamping, and path traversal prevention.
- **Defense & Council Scheduling:** Administrative eligibility checks, council formation, CSP room/slot conflict avoidance, Dean Approval Token issuance.
- **Evaluation & Grading:** Individual council grading, weighted scoring, rubric evaluation, enterprise 13-criteria digital signatures, penalty calculations, grade finalization locks, and post-defense completion.
- **Concurrency & Race Conditions:** Concurrent slot competition, parallel weekly submissions, room timeslot collisions, concurrent grade finalizations, and simultaneous password reset token consumption.
- **Cross-Cutting Security:** Contextual CSRF validation, XSS output encoding, SQL injection prevention via prepared statements, AES-256 PII privacy vault, and audit logging.

### 1.3 Out-of-Scope (Strict Non-Goals)
- Machine Learning / AI model training, fine-tuning, or generative completions (Reserved for Milestone 8).
- Distributed ledger, smart contracts, or blockchain node synchronization (Reserved for Milestone 9).
- Modifying the 53 frozen database schemas or introducing new migration scripts.

---

## 2. Test Strategy & Test Levels

The test strategy employs a multi-tiered verification pyramid:

```
                  ┌───────────────────────────────┐
                  │ Level 5: Full E2E Scenarios   │
                  │ (Thesis E2E & Internship E2E) │
                  ├───────────────────────────────┤
                  │ Level 4: Concurrency & Races  │
                  │ (Row Locks, FOR UPDATE, CSP)  │
                  ├───────────────────────────────┤
                  │ Level 3: Security & Boundaries│
                  │ (CSRF, XSS, Vault, RBAC, IDOR)│
                  ├───────────────────────────────┤
                  │ Level 2: Subsystem & Modules  │
                  │ (Identity, Topics, Reg, Sub)  │
                  ├───────────────────────────────┤
                  │ Level 1: Domain Invariants    │
                  │ (Entities, Value Objects)     │
                  └───────────────────────────────┘
```

### Level 1: Domain Invariants & Unit Testing
- Verifies entity lifecycle transitions (`RegistrationStatus`, `OutlineStatus`, `GradingStatus`).
- Tests business domain invariants (e.g., scores in [0.0, 10.0], negative slots rejected).

### Level 2: Subsystem & Presentation Boundary Testing
- Verifies Presentation Bridges (`RegistrationBridge`, `SubmissionBridge`, `TopicBridge`).
- Confirms strict isolation between presentation controllers and application use cases.

### Level 3: Cross-Cutting Security & Hardening
- Verifies contextual CSRF matrix across all mutating POST endpoints (`test_p1_csrf_matrix.php`).
- Verifies XSS remediation and context-aware escaping (`test_p1_xss_output.php`).
- Verifies PII vault masking and AES-256 cryptographic privacy (`test_privacy.php`).
- Verifies rate limiter sliding windows on sensitive routes (`test_auth_hardening.php`).

### Level 4: Concurrency & Race Condition Testing
- Simulates simultaneous multi-process HTTP/CLI workers hitting race-sensitive endpoints.
- Verifies InnoDB row locks (`FOR UPDATE`), atomic counters, and transaction rollbacks:
  1. *Race 1:* Single slot topic approval with 2 concurrent students (`ApproveRegistration`).
  2. *Race 2:* Concurrent weekly submissions for same student and week.
  3. *Race 3:* Defense council timeslot and room collision (`INV-DEF-04`).
  4. *Race 4:* Double grade finalization on defense record (`RecordGrade`).
  5. *Race 5:* Simultaneous reset token consumption (`PasswordRecoveryService`).

### Level 5: Full Lifecycle End-to-End Scenarios
- **Scenario A: Full Thesis Lifecycle (14 Steps)**
  - Admin round config -> Topic proposal -> Dean approval -> Student registration -> Lecturer approval -> Outline submission & review -> Weekly progress reports -> Final thesis ZIP submission -> Secretary administrative review -> Defense council CSP scheduling -> Dean Approval Token -> Council grading -> Dean finalization -> Post-defense completion.
- **Scenario B: Full Internship / B2B Lifecycle (12 Steps)**
  - Enterprise self-registration -> Admin verification -> Internship topic publication -> Student application -> Mentor acceptance -> Introduction Letter issuance with QR token -> Enterprise QR scan & onboarding -> Weekly logbook submissions -> 13-criteria rubric evaluation with RSA-2048 digital signature -> Faculty cryptographic signature verification -> Final internship dossier ZIP submission -> Completed status lock.

### Level 6: HTTP Smoke & Browser Flows
- Live HTTP requests against Nginx/PHP-FPM web server to verify route availability, status codes (200, 302, 403), session persistence, and UI rendering.

---

## 3. Test Environments

| Component | Specification | Deployment Mode |
|---|---|---|
| **Web Server** | Nginx / Apache with PHP 8.2-FPM | Docker container `smart_php` (Port 8080) |
| **Database** | MySQL 8.0.36 InnoDB (utf8mb4) | Docker container `smart_mysql` (172.18.0.2:3306) |
| **CLI Runner** | PHP 8.5.4 CLI with OpenSSL, PDO, Curl | WSL2 Ubuntu 24.04 LTS host environment |
| **Primary Database** | `smart_thesis` | Active test database instance (53 tables) |
| **QA Golden Database**| `smart_thesis_qa` | Baseline snapshot for comparison |
| **Drill Database** | `smart_thesis_drill` | Backup & disaster recovery verification instance |

### Environment Configuration:
- `DB_HOST=172.18.0.2` (or `127.0.0.1:3306`)
- `DB_USER=thesis_user`
- `DB_PASSWORD=thesis_password`
- `DB_NAME=smart_thesis`
- `AI_PROVIDER=mock` (Offline deterministic embedding & plagiarism scanning)
- `RATE_LIMIT_ENABLED=true`

---

## 4. Execution Plan & Test Suite Commands

All suites must be executed sequentially with exit code 0 required for all steps:

### Step 1: Core Automated System Suite (26 Modules)
```bash
php src/tests/run_all.php
```
*Expected Result:* 26/26 Passed (100%), 0 Blocked, 0 Failed.

### Step 2: Full Thesis End-to-End Scenario (14 Steps / 23 Assertions)
```bash
php src/tests/test_qa0_thesis_e2e.php
```
*Expected Result:* 23/23 Passed (100%), 0 Failed.

### Step 3: Full Internship / B2B End-to-End Scenario (12 Steps / 22 Assertions)
```bash
php src/tests/test_qa0_internship_e2e.php
```
*Expected Result:* 22/22 Passed (100%), 0 Failed.

### Step 4: Concurrency, Race Condition & Edge Cases Suite (5 Scenarios / 15 Assertions)
```bash
php src/tests/test_qa0_concurrency_race.php
```
*Expected Result:* 15/15 Passed (100%), 0 Failed.

---

## 5. Pass / Fail Acceptance Criteria

| Metric | Target Acceptance Threshold | Actual QA-0 Result | Status |
|---|---|---|---|
| Total Suites Executed | 4 test suites (86 test assertions) | 4 test suites (86 assertions) | **PASS** |
| Critical Defects (S0) | 0 | 0 | **PASS** |
| Major Defects (S1) | 0 | 0 | **PASS** |
| Moderate Defects (S2)| 0 | 0 | **PASS** |
| Core Test Runner | 100% (26/26) | 100% (26/26) | **PASS** |
| Thesis E2E Runner | 100% (23/23) | 100% (23/23) | **PASS** |
| Internship E2E Runner| 100% (22/22) | 100% (22/22) | **PASS** |
| Concurrency Runner | 100% (15/15) | 100% (15/15) | **PASS** |
| Database Schema State| 53 tables, 0 alterations | 53 tables, 0 alterations | **FROZEN** |
