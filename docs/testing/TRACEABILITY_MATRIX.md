# Smart-Thesis — Requirement Traceability Matrix (RTM)

**Document Version:** 1.1.0  
**Phase:** QA-0 Pre-AI / Blockchain Full Functional Acceptance  
**Pre-QA Baseline Commit:** `28f4970`  
**Final QA Baseline Commit:** `8a1a889` (`test(qa): certify pre-ai functional baseline`)  
**Status:** 100% Covered & Verified  

---

## 1. Traceability Overview

This matrix establishes end-to-end bidirectional traceability between business invariants, domain requirements, source implementations, and automated verification tests across the Smart-Thesis platform.

---

## 2. Requirements & Invariants Traceability Table

| Invariant ID | Requirement Description | Implementation Component | Test Suite File | Test Assertion / Step | Status |
|---|---|---|---|---|:---:|
| **INV-SEC-01** | Password hashing must use Argon2id / Bcrypt with salt | `PasswordHasherAdapter`, `PasswordHasher` | `test_identity_module.php` | `Password verification and rehashing` | **PASS** |
| **INV-SEC-02** | Password reset token must be single-use and rate-limited | `PasswordRecoveryService`, `RateLimiter` | `test_auth_hardening.php`, `test_qa0_concurrency_race.php` | `Race 5: Single-use token consumption` | **PASS** |
| **INV-SEC-03** | Unverified enterprises cannot publish topics or accept interns | `VerifyEnterprise`, `TopicBridge` | `test_b2b_portal.php`, `test_qa0_internship_e2e.php` | `Step 1 & 2: Unverified state block` | **PASS** |
| **INV-SEC-04** | All dynamic HTML output must be contextually encoded against XSS | `htmlspecialchars(..., ENT_QUOTES)` | `test_p1_xss_output.php` | `Full 55-file sink encoding verification` | **PASS** |
| **INV-SEC-05** | All mutating state changes require valid contextual CSRF tokens | `csrf_protect()`, `CsrfTokenManager` | `test_p1_csrf_matrix.php` | `Contextual CSRF matrix evaluation` | **PASS** |
| **INV-SEC-06** | File uploads must prevent path traversal and arbitrary code execution | `UploadSanitizer`, `SubmissionBridge` | `test_p0_security.php`, `test_submission_module.php` | `Malicious archive traversal rejection` | **PASS** |
| **INV-ACA-01** | Academic round must define separate outline and final deadlines | `RegistrationRound`, `RoundCriteria` | `test_academic_module.php`, `test_qa0_thesis_e2e.php` | `Step 1: Admin creates academic round` | **PASS** |
| **INV-ACA-02** | Ineligible students (`thesis_eligible = 0`) cannot register | `StudentEligibilityService` | `test_academic_module.php` | `Ineligible student registration blocked` | **PASS** |
| **INV-ACA-03** | Lecturer supervisory quota cannot exceed academic rank ceiling | `AcademicGateway`, `ApproveRegistration` | `test_academic_module.php`, `test_qa0_concurrency_race.php` | `Quota boundary enforcement test` | **PASS** |
| **INV-TOP-01** | Only approved topics in `open` status can accept registrations | `Topic`, `TopicStatus`, `TopicBridge` | `test_topics_module.php`, `test_qa0_thesis_e2e.php` | `Step 3: Topic open status check` | **PASS** |
| **INV-TOP-02** | Topic capacity (`max_slots`) must be strictly positive integer | `Topic::create()`, `TopicValidator` | `test_topics_module.php` | `Topic slot boundary validation` | **PASS** |
| **INV-TOP-03** | Topic duplication clones metadata while resetting approvals | `TopicDuplicator` | `test_advanced_features.php` | `Topic duplication lifecycle test` | **PASS** |
| **INV-REG-01** | Student can only register during active registration round | `RegisterTopic`, `AcademicGateway` | `test_registration_module.php` | `Registration round window validation` | **PASS** |
| **INV-REG-05** | Lecturer cannot exceed maximum allocated guidance quota | `ApproveRegistration`, `AcademicGateway` | `test_registration_module.php`, `test_qa0_concurrency_race.php` | `Race 1: Lecturer quota lock check` | **PASS** |
| **INV-REG-06** | Topic slots cannot be over-subscribed under concurrent requests | `ApproveRegistration`, `SqlRegistrationRepository` | `test_qa0_concurrency_race.php` | `Race 1: Concurrent slot competition` | **PASS** |
| **INV-REG-07** | Approving one registration automatically cancels other pending applications | `ApproveRegistration`, `rejectOtherPending` | `test_registration_module.php`, `test_qa0_thesis_e2e.php` | `Step 5: Preference cancellation cascade` | **PASS** |
| **INV-REG-08** | Stable matching allocation respects student and supervisor rankings | `GaleShapleyMatcher`, `AllocateRegistrations` | `test_matching.php` | `Gale-Shapley stability & optimality` | **PASS** |
| **INV-REG-09** | Supervisors can only approve registrations for their own topics (IDOR) | `ApproveRegistration` actor check | `test_m72a_presentation_boundaries.php` | `IDOR cross-lecturer approval rejection` | **PASS** |
| **INV-REG-10** | Introduction letter requires active registration & unique batch | `ManageIntroductionLetters` | `test_advanced_features.php`, `test_qa0_internship_e2e.php` | `Step 7: Letter issuance with QR token` | **PASS** |
| **INV-SUB-01** | Outline submission requires approved registration status | `SubmitOutline`, `SubmissionBridge` | `test_submission_module.php`, `test_qa0_thesis_e2e.php` | `Step 6: Student submits outline PDF` | **PASS** |
| **INV-SUB-02** | Final thesis submission requires approved outline & supervisor clearance | `SubmitFinalThesis`, `RegistrationGateway` | `test_submission_module.php`, `test_qa0_thesis_e2e.php` | `Step 9: Final thesis ZIP submission` | **PASS** |
| **INV-SUB-03** | Archive extract enforces path sanitization and size limits | `SecureZipExtractor`, `SubmissionBridge` | `test_submission_module.php` | `ZIP bomb & directory escape rejection` | **PASS** |
| **INV-SUB-04** | Concurrent weekly report submissions maintain idempotent row integrity | `SubmitWeeklyReport`, `SqlSubmissionRepository` | `test_qa0_concurrency_race.php` | `Race 2: Concurrent weekly submission` | **PASS** |
| **INV-SUB-05** | RFC 3161 TSA cryptographic timestamp token binds document hash | `DigitalSignatureService::certifyTsa` | `test_security_integrity.php`, `test_qa0_internship_e2e.php` | `Step 11b: TSA timestamping verification` | **PASS** |
| **INV-DEF-01** | Council must contain President, Secretary, Reviewer, and Members | `DefenseCouncil`, `CouncilMember` | `test_defense_module.php`, `test_qa0_thesis_e2e.php` | `Step 11: Council formation validity` | **PASS** |
| **INV-DEF-02** | Supervisor cannot serve as Reviewer or President for their student | `DefenseCouncilPolicy` | `test_defense_module.php` | `Supervisor conflict-of-interest check` | **PASS** |
| **INV-DEF-03** | Council schedule activation requires valid Dean Approval Token | `ApproveSchedule`, `ApprovalToken` | `test_defense_module.php`, `test_qa0_thesis_e2e.php` | `Step 11b: Dean Approval Token validation` | **PASS** |
| **INV-DEF-04** | No two defense councils can share the same room at overlapping times | `SqlDefenseCouncilRepository`, `CouncilScheduler` | `test_scheduler.php`, `test_qa0_concurrency_race.php` | `Race 3: Defense room collision rejection` | **PASS** |
| **INV-EVA-01** | Numerical grades must strictly fall within range [0.0, 10.0] | `GradeRecord`, `CouncilGrade` | `test_evaluation_module.php`, `test_qa0_thesis_e2e.php` | `Step 12: Council grading validity` | **PASS** |
| **INV-EVA-02** | Once finalized, grades are immutable and locked against write | `RecordGrade`, `GradingStatus` | `test_evaluation_module.php`, `test_qa0_concurrency_race.php` | `Race 4: Grade finalization lock` | **PASS** |
| **INV-EVA-03** | Late submissions trigger automated penalty reductions (0%, 25%, 50%) | `PenaltyLevel`, `EvaluateLateSubmission` | `test_compliance_rules.php` | `Late submission penalty enforcement` | **PASS** |
| **INV-EVA-04** | Post-defense project completion requires verified revisions | `CompleteRegistration`, `ReviewPostDefense` | `test_evaluation_module.php`, `test_qa0_thesis_e2e.php` | `Step 14: Post-defense completion` | **PASS** |
| **INV-B2B-01** | Corporate partner onboarding requires administrative verification | `VerifyEnterprise`, `EnterpriseProfile` | `test_b2b_portal.php`, `test_qa0_internship_e2e.php` | `Step 2: Admin verifies enterprise` | **PASS** |
| **INV-B2B-02** | Introduction letter QR code contains verifiable cryptographic token | `IntroductionLetterPolicy`, `QrTokenService` | `test_advanced_features.php`, `test_qa0_internship_e2e.php` | `Step 7c: QR token generation` | **PASS** |
| **INV-B2B-03** | Enterprise QR scan transitions student status to onboarded | `OnboardStudent`, `SqlIntroductionLetterRepository` | `test_b2b_portal.php`, `test_qa0_internship_e2e.php` | `Step 7d: Enterprise onboarding check-in` | **PASS** |
| **INV-B2B-04** | Enterprise evaluation requires 13-criteria rubric with RSA signature | `EnterpriseEvaluation`, `DigitalSignatureService` | `test_b2b_portal.php`, `test_qa0_internship_e2e.php` | `Step 9: Signed 13-criteria rubric` | **PASS** |
| **INV-B2B-05** | Signed evaluation payload is immutable and tamper-resistant | `VerifyEnterpriseEvaluation` | `test_security_integrity.php`, `test_qa0_internship_e2e.php` | `Step 10b: Tamper detection & rejection` | **PASS** |
| **INV-PRIV-01** | Student PII (phone, email, GPA) must be encrypted via AES-256 Vault | `DataRedactionService`, `PrivacyVault` | `test_privacy.php` | `PII encryption & role masking` | **PASS** |
| **INV-PRIV-02** | Audit logs must use immutable hash chains for tamper evidence | `AuditService` | `test_m73_operational_readiness.php` | `Audit chain integrity verification` | **PASS** |
| **INV-CONC-01**| Database transactions must rollback cleanly on any uncaught exception | `TransactionManager`, `SqlTransaction` | `test_shared_infrastructure.php` | `Atomic rollback test` | **PASS** |
| **INV-CONC-02**| Row-level locks (`FOR UPDATE`) prevent dirty reads on critical counts | `SqlRegistrationRepository`, `ApproveRegistration` | `test_qa0_concurrency_race.php` | `Race 1c: Database single approval check` | **PASS** |

---

## 3. Summary Metrics
- **Total Invariants Mapped:** 41  
- **Total Invariants Passed:** 41 / 41 (100%)  
- **Total Presentation & Root Functions Inventoried:** 170  
- **Total Functions Mapped to Automated Test / E2E / UAT:** 170 / 170 (100%)  
- **Uncovered Functions:** 0 (QA-0F Gate Passed)  
- **Failed Invariants:** 0  
- **Blocked Invariants:** 0  
- **Cryptographic Trust Status:** RSA-2048 / RFC 3161 TSA / SHA-256 (Implemented & Verified)  
- **Blockchain Status:** NONE (M9 Entry: READY)  

