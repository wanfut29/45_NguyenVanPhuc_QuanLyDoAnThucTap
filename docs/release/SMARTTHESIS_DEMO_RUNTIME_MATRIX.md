# SMART-THESIS — Academic Demonstration Runtime Verification Matrix

**Document ID:** `SMARTTHESIS_DEMO_RUNTIME_MATRIX`  
**Date:** 2026-10-30  
**Author:** Full-Stack QA Lead & Software Quality Engineer  
**Scope:** Step-by-step technical execution matrix for all defense scenes, including HTTP APIs, UI controls, negative test states, and screenshot evidence.  
**Target Environment:** `http://127.0.0.1:18086`  
**Branch:** `codex/smartthesis-final-release-review`  

---

## 1. Overview & Verification Standards

This runtime matrix provides an empirical, step-by-step mapping of the 15-minute academic defense demonstration against actual routes, UI controls, API endpoints, and database states. Both positive workflows and negative security boundaries are verified.

---

## 2. Comprehensive Demonstration Execution Matrix

| Scene # | Persona / Actor | Exact Route | Required Synthetic Fixture | Actual UI Control | Expected Action | Actual API Request | Observed Result | Screenshot Ref | Test Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :---: |
| **S1.1** | Guest / Auditor | `/index.php` | None (Public) | Navbar Brand Logo | Initial page load | `GET /index.php` | HTTP 200 OK; logo loaded; favicon 200 OK | `academic-12-responsive-1366.png` | **VERIFIED** |
| **S1.2** | Guest (Negative) | `/admin/dashboard.php` | None (Unauthenticated) | Direct URL request | Intercept unauthenticated access | `GET /admin/dashboard.php` | **HTTP 302 Found** -> Redirects to `/login.php` | Log recorded in HTTP audit | **PASS** |
| **S2.1** | Dean (`dean1`) | `/login.php` | Account `dean1` / `password` | Login Form | Enter credentials and submit | `POST /login.php` | HTTP 302 -> Redirects to `/dean/dashboard.php` | `academic-01-funnel-distinct-units.png` | **PASS** |
| **S2.2** | Dean (`dean1`) | `/dean/dashboard.php` | Context ID: 0 (Faculty 1, Round 1) | `#ddssContext` dropdown | Select active academic semester | `GET /api/dean/ddss_contexts.php` | HTTP 200; returns active rounds [1, 2]; badge displays `DỮ LIỆU SYNTHETIC · DEMO` | `academic-01-funnel-distinct-units.png` | **PASS** |
| **S2.3** | Dean (`dean1`) | `/dean/dashboard.php` | 6 Stage gates in snapshot | Tab `funnel` (`[data-ddss-tab="funnel"]`) | View progress funnel KPIs | `GET /api/dean/ddss_funnel.php?faculty_id=1&round_id=1` | HTTP 200; 6 gates rendered; total unique students KPI displayed | `academic-01-funnel-distinct-units.png` | **PASS** |
| **S2.4** | Dean (`dean1`) | `/dean/dashboard.php` | 3 Lecturers in Faculty 1 | Tab `workload` (`[data-ddss-tab="workload"]`) | Inspect supervision quota balancing | `GET /api/dean/ddss_workload.php?faculty_id=1&round_id=1` | HTTP 200; 3 lecturer workload cards; capacity deltas calculated | `academic-02-live-balance.png` | **PASS** |
| **S2.5** | Dean (`dean1`) | `/dean/dashboard.php` | Student self-declared skills | Tab `skill_gap` (`[data-ddss-tab="skill_gap"]`) | Inspect student skills vs topics | `GET /api/dean/ddss_skill_gap.php?faculty_id=1&round_id=1` | HTTP 200; self-declared provenance displayed; zero ML hallucination | `academic-06-skills.png` | **PASS** |
| **S2.6** | Dean (`dean1`) | `/dean/dashboard.php` | Quota simulation parameters | Tab `simulation` (`[data-ddss-tab="simulation"]`) | Select scenario `quota` | Form renders `quota-<id>-thesis` numeric inputs | Inputs populated with current quota values; absolute slots adjustable | `academic-08-simulation-quota.png` | **PASS** |
| **S2.7** | Dean (`dean1`) | `/dean/dashboard.php` | Adjust GV 2 thesis quota: 5 -> 7 | `#btnRunSimulation` | Click "Chạy mô phỏng" | `POST /api/dean/ddss_simulate.php` | HTTP 200; server computes projected variance delta; Core DB unchanged | `academic-08-simulation-quota.png` | **PASS** |
| **S2.8** | Dean (`dean1`) | `/dean/dashboard.php` | Research artifacts v1 | Tab `research` (`[data-ddss-tab="research"]`) | View benchmark evaluation | Reads `ddss-academic-benchmark.v1.json` | 36 paired tests rendered; 21 improved, 9 infeasible, 6 undetermined | `academic-10-benchmark.png` | **PASS** |
| **S3.1** | Lecturer (`lecturer1`)| `/lecturer/dashboard.php` | Active round `HK1 2025-2026` | Page navigation | Render lecturer overview | `GET /lecturer/dashboard.php` | HTTP 200 OK; active semester HK1 displayed; zero 500 crashes | Captured in browser pass | **PASS** |
| **S3.2** | Lecturer (`lecturer1`)| `/lecturer/grading_form.php` | Registration ID: 1 | Grading Form inputs | Enter rubric scores and click save | `POST /lecturer/save_grading.php` | HTTP 200 `DRAFT_SAVED`; draft associated with actor ID; hash audit logged | Logged in `test_unified_grading.php` | **PASS** |
| **S4.1** | Student (`student1`) | `/student/topics.php` | Approved topics pool | `#globalSearchInput` & `input[name="q"]` | Search topics by keyword | `GET /student/topics.php?q=AI` | HTTP 200; input exposes accessible `aria-label`; BM25 lexical items returned | Captured in browser pass | **PASS** |
| **S4.2** | Student (`student1`) | `/student/academic-credential.php` | Finalized registration #1 | Navigation link "Chứng nhận của tôi" | View electronic credential | `GET /student/academic-credential.php` | HTTP 200; status ACTIVE; separated from `profile.php`; verification token shown | Captured in browser pass | **PASS** |
| **S5.1** | Public Verifier | `/verify-academic-credential.php` | Valid verification token | Direct public link | Verify student credential | `GET /verify-academic-credential.php?token=<token>` | HTTP 200; status ACTIVE; Merkle root verified; `Blockchain: NOT_ANCHORED` | Captured in browser pass | **PASS** |
| **S5.2** | Public Verifier (Neg)| `/verify-academic-credential.php` | Tampered token (`token=invalid...`) | Direct public link | Tamper detection check | `GET /verify-academic-credential.php?token=invalid...` | **HTTP 404 Not Found** ("Không tìm thấy chứng nhận công khai") | Logged in `test_document_qr.php` | **PASS** |
| **S6.1** | Enterprise Partner | `/enterprise/dashboard.php` | Bound user `ddss_enterprise1` (FPT Software) | Login form & Dashboard view | Access enterprise portal | `GET /enterprise/dashboard.php` | HTTP 200 OK; corporate profile "FPT Software" displayed; intern roster visible | Captured in browser pass | **PASS** |
| **S6.2** | Enterprise (Negative)| `/enterprise/dashboard.php` | Unassigned user `ddss_enterprise_unbound` | Attempt access | Intercept unbound enterprise | `GET /enterprise/dashboard.php` | **HTTP 403 Forbidden** (`ENTERPRISE_RESOURCE_DENIED`); zero tenant leakage | Logged in enterprise regression | **PASS** |
| **S7.1** | Admin (`admin`) | `/admin/enterprise-memberships.php` | Unassigned accounts | Membership assignment form | Bind user to company | `POST /admin/enterprise-memberships.php` | HTTP 200; creates active relationship row; CSRF validated | Logged in enterprise regression | **PASS** |

---

## 3. Negative Security States & Boundary Enforcement Summary

| Test Case | Boundary Type | Trigger Condition | System Enforcement | Security Invariant Preserved |
| :--- | :--- | :--- | :--- | :--- |
| **NEG-01** | Unauthenticated RBAC | Direct request to `/admin/dashboard.php` without session | HTTP 302 Found redirecting to `/login.php` | Zero data leakage to anonymous visitors |
| **NEG-02** | Multi-Tenant Enterprise | Login with unassigned account `ddss_enterprise_unbound` | HTTP 403 `ENTERPRISE_RESOURCE_DENIED` | Tenant isolation strictly enforced |
| **NEG-03** | Credential Tamper | Mutating token in `/verify-academic-credential.php` | HTTP 404 with immediate request termination | Tamper-evident verification |
| **NEG-04** | ValueObject Invariant | Inserting `semester = 'SYNTHETIC'` | DomainException `INVALID_SEMESTER_FORMAT` | Academic Core integrity preserved |
| **NEG-05** | Registry Hardening | Altering permissions of `/task-evidence/registry.json` to `0644` | Scope resolution fails closed (`SCOPE_NOT_CONFIGURED`) | File-level permission isolation |

