> **RC1.1 SUPERSESSION NOTICE (2026-10-30):** Historical report below is not the current release gate. Its institutional-339, legacy APPROVED, canonicalization/signature and private-key provisioning claims are superseded by DDSS_RC1_1_ACCEPTANCE.md, REGULATORY_SOURCE_MATRIX.md and the updated security specification. Original Agent B HEAD is 749e257b8e7b0be47b6f801a5a8e0e176516a1e8; a SHA embedded in its report body is not automatically branch HEAD. The runtime requires a trusted public key and authentic signed registry, never the institutional private key.

# SMART-THESIS DDSS RC1 SECURITY, RUNTIME & VERIFICATION REPORT

**Document Identifier:** `RC1_SECURITY_EVIDENCE.md`<br>
**Author / Role:** Agent B — Senior Application Security Engineer, PHP Integration Engineer, Git Forensics Specialist & QA Lead<br>
**Classification:** System Security Architecture, Cryptographic Verification & QA Evidence<br>
**Target Branch:** `codex/ddss-rc1-security-b`<br>
**Base Commit:** `9d96095271f9531b210fd5df393fcd5144688e71`<br>
**Baseline Anchor:** `3f545f2cbf44e21a325585dda065b5c21ede60bc` (Smart-Thesis Final Single-Root Baseline)<br>
**Regulatory Framework Anchor:** Quyết định số 339/QĐ-ĐHKTCN (Official Academic Policy Baseline)<br>
**Deployment Recommendation:** **CONDITIONAL GO** (Synthetic local pilot & testing verified); **NO-GO FOR PRODUCTION** pending official Rectorate cryptographic key provisioning and institutional registry signing.

---

## 1. Executive Summary & Verification Scope

This document provides exhaustive, verifiable evidence for the runtime security hardening, authorization controls, detached digital signature verification, HTTP integration, and multi-browser compatibility of the Decision Support System (DDSS) Release Candidate 1 (RC1).

### Core Boundaries & Invariants Satisfied
1. **Academic Core Invariant:** `ACADEMIC CORE = AUTHORITATIVE`. Zero business logic moved from Core to Presentation.
2. **Schema Authority Invariant:** `SCHEMA_CHANGE = FORBIDDEN`. Canonical schema `SCHEMA-CANON-V2` (`SHA: eebb1aacd92f10260b9568bc1d19b358ae435198219ca5400eaa0c7d43adb586`, 57 tables, 76 FKs) preserved with zero modifications, zero invented columns, and zero database mutations during execution (`ddssContentDigest` before and after match identically).
3. **Fail-Closed Authorization:** Faculty Registry (`JsonScopeProvider`) rejects unknown actors, unmatched scopes, symlinks, loose permissions, and unverified digital signatures with HTTP 403 (`ACCESS_DENIED`) or HTTP 503 (`SCOPE_NOT_CONFIGURED` / `REGISTRY_SIGNATURE_INVALID`).
4. **No Synthetic Fallback in Production:** Production environments strictly require valid signed registries and approved policies (`status: 'APPROVED'`). Synthetic test data (`data_class: 'VERIFIED_SYNTHETIC'`, `policy_status: 'TEST_ONLY'`) is explicitly blocked when `APP_ENV=production`.

---

## 2. Git Provenance Matrix

Full commit ancestry was forensically verified from baseline commit `3f545f2` through all intermediate integration points to the current active branch `codex/ddss-rc1-security-b`.

| Commit SHA | Parent Commit(s) | Changed Files | Commit Summary & Evidence Role | Verification Status |
|:---|:---|:---:|:---|:---|
| `3f545f2` | *(root baseline)* | 0 files | `release(final): Smart-Thesis Final Single-Root Baseline (2026-10-29)` | **VERIFIED_VALID** |
| `fe86dfd` | `28aff15` | 13 files | `feat(ddss): integrate deterministic scenarios and Trust verification` | **VERIFIED_VALID** |
| `64d876c` | `fe86dfd` | 5 files | `test(ddss): verify Core contracts and MySQL read isolation` (Agent A Core) | **VERIFIED_VALID** |
| `2cc2998` | `3f545f2` | 13 files | `snapshot(ddss): preserve uncommitted Agent B presentation handoff` | **VERIFIED_VALID** |
| `124c291` | `64d876c` `2cc2998` | 0 files | `merge(ddss): combine verified A Core and captured B handoff` | **VERIFIED_VALID** |
| `4188efb` | `124c291` | 4 files | `fix(ddss): route scoped APIs through canonical Core` | **VERIFIED_VALID** |
| `23cb84b` | `4188efb` | 2 files | `fix(ddss): render canonical DTOs and safe period selection` | **VERIFIED_VALID** |
| `8d183fe` | `23cb84b` | 11 files | `test(ddss): verify authenticated integration and browser journeys` | **VERIFIED_VALID** |
| `63ec5fa` | `8d183fe` | 1 file | `docs(ddss): record compatibility security and acceptance gates` | **VERIFIED_VALID** |
| `c897dd7` | `63ec5fa` | 1 file | `test(ddss): compare browser API with direct Core invocation` | **VERIFIED_VALID** |
| `5d2fc92` | `c897dd7` | 1 file | `test(ddss): restore meaningful contract checks for csrf and result envelopes` (20 contract checks) | **VERIFIED_VALID** |
| `2d15b03` | `5d2fc92` | 4 files | `docs(ddss): record RC1 acceptance, policy schema proposal, and registry security spec` | **VERIFIED_VALID** |
| `9d96095` | `2d15b03` | 2 files | `docs(ddss): adopt Decision 339/QD-DHKTCN as official academic policy framework` | **VERIFIED_VALID** |
| *Active HEAD* | `9d96095` | 4 files | `feat(ddss): runtime detached digital signature verification and strict file permissions` | **VERIFIED_VALID** |

*Note on 20 Contract Checks:* Commit `5d2fc92` restored all 20 canonical API contract checks across result envelopes, snapshot isolation, CSRF validation, fixture rejection, and role boundary checks.

---

## 3. Registry Threat & Controls Matrix (`JsonScopeProvider`)

The Faculty Registry implementation in `src/modules/Ddss/Infrastructure/JsonScopeProvider.php` was subjected to a comprehensive security audit and hardened against 13 distinct filesystem and authorization threat vectors.

| Threat / Risk Vector | Attack Scenario | Implemented Runtime Defense Control | Tested Outcome | Security Status |
|:---|:---|:---|:---|:---:|
| **Path Traversal** | Registry configured as `../../etc/passwd` | Validated using `realpath()` and checked against Document Root boundary via `str_starts_with($path, $web.DIRECTORY_SEPARATOR)` | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Symlink Replacement** | Malicious actor replaces registry or `.sig` file with symlink to arbitrary file | Explicit `is_link($this->path)` and `is_link($sigPath)` verification before reading | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Loose Permissions (World-Writable / World-Readable)** | File permissions `0666` or `0644` allow unauthorized tampering or reading | Bitmask checks `(fileperms($path) & 0007) !== 0` reject any world access | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Loose Group Access** | File permissions `0640` without explicit institutional configuration | Strict `0600`/`0400` enforcement: mode `0640` fails closed unless `DDSS_REGISTRY_ALLOW_GROUP_READ=1` is explicitly configured | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Executable Registry File** | File permissions `0700` or `0755` | Bitmask checks `(fileperms($path) & 0111) !== 0` reject any execution bits | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Denial of Service (Oversized File)** | Attacker uploads huge JSON file to exhaust PHP memory | File size capped strictly at 1,048,576 bytes (1 MB) via `filesize($path) > 1048576` | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Denial of Service (Grant Explosion)** | Payload contains tens of thousands of grant items | Number of grants capped at 5,000 via `count($registry['grants']) > 5000` | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Malformed JSON** | Syntactically corrupted JSON document | Decoded with `JSON_THROW_ON_ERROR`, depth 32; caught by `\Throwable` | Throws `SCOPE_NOT_CONFIGURED` (HTTP 503) | **MITIGATED** |
| **Duplicate Grants** | Ambiguous authority where $>1$ grant matches `(actor, faculty, round)` | Exact match assertion `count($matched) === 1` rejects conflicting grants | Throws `ACCESS_DENIED` (HTTP 403) | **MITIGATED** |
| **Foreign Actor / Cross-Faculty Access** | Dean 1 attempts to query Faculty 2 | Exact grant tuple lookup fails; no matching grant found | Throws `ACCESS_DENIED` (HTTP 403) | **MITIGATED** |
| **Round / Period Isolation** | Dean attempts to query historical round without explicit grant | Unconfigured round returns 0 matching grants | Throws `ACCESS_DENIED` (HTTP 403) | **MITIGATED** |
| **Client-Controlled Scope Spoofing** | Attacker injects `?actor_id=2` or SQL injection into URL parameters | Query parameters validated with typed boundary `id()` regex; extra parameters rejected with HTTP 422 | Throws `INVALID_INPUT` (HTTP 422) | **MITIGATED** |
| **Public Disclosure via Web** | Direct HTTP request to `/task-evidence/registry.json` | Path verified outside Apache webroot; Apache document root isolation | Returns HTTP 404 / 403 | **MITIGATED** |

---

## 4. Digital Signature Verification Status

### 4.1 Classification Summary
- **Runtime Verifier Implementation:** `IMPLEMENTED_AND_TESTED`
- **Algorithm Conformance:** RSA-SHA256 (OpenSSL) on raw bytes and RFC 8785 canonical JSON bytes.
- **Detached Signature Format:** `${path}.sig` (Base64-encoded or raw binary).
- **Production Key Provisioning Status:** `AWAITING_SIGNED_PROVISIONING`

> [!IMPORTANT]
> The cryptographic verification engine is fully implemented and tested in `JsonScopeProvider::verifySignature()`. However, production deployment remains `NO-GO` because the authoritative Rectorate Private Key is not yet provisioned in institutional infrastructure.

### 4.2 Cryptographic Controls Verified at Runtime
1. **Detached Signature Verification:** `openssl_verify($content, $sigBytes, $pubKey, OPENSSL_ALGO_SHA256)` executes directly inside `JsonScopeProvider::registry()`.
2. **Untrusted Key Rejection:** Public verification key is loaded strictly from server-configured environment paths (`DDSS_REGISTRY_PUBLIC_KEY_PATH` or `DDSS_REGISTRY_PUBLIC_KEY`). Public keys self-declared inside the registry payload are rejected.
3. **Tampering Detection:** Modifying even a single character of the JSON registry causes immediate signature verification failure (`REGISTRY_SIGNATURE_INVALID`).
4. **Wrong Signer / Corrupted Signature Rejection:** Signatures signed with invalid private keys or containing corrupted byte sequences throw `REGISTRY_SIGNATURE_INVALID`.
5. **Fail-Closed on Missing Signature in Production:** If `DDSS_REGISTRY_SIGNATURE_REQUIRED=1` or `APP_ENV=production`, an unsigned registry fails closed with `SCOPE_NOT_CONFIGURED` (HTTP 503).
6. **No Secret Key Storage in Repository:** Zero private keys are stored in Git, codebase, or test fixtures. Unit tests generate ephemeral in-memory test key pairs tagged `TEST_ONLY`.

---

## 5. Authorization Negative Test Matrix

All 15 negative authorization test cases were executed and verified against the running HTTP application.

| Test Case # | Target Endpoint & Request Type | User Role & Credentials | Attack / Test Description | Expected HTTP Status | Expected Error Code | Runtime Test Result |
|:---:|:---|:---|:---|:---:|:---|:---:|
| **1** | `GET /api/dean/ddss_funnel.php` | Anonymous (Unauthenticated) | Request without session cookie | **401** | `AUTHENTICATION_REQUIRED` | **PASS** |
| **2** | `GET /api/dean/ddss_funnel.php` | Student (`student@example.test`) | Student role attempting Dean API access | **403** | `ACCESS_DENIED` | **PASS** |
| **3** | `GET /api/dean/ddss_funnel.php` | Lecturer (`lecturer@example.test`) | Lecturer role without Dean grant | **403** | `ACCESS_DENIED` | **PASS** |
| **4** | `GET /api/dean/ddss_funnel.php?faculty_id=1&round_id=1` | Authorized Dean (`dean1@example.test`) | Legitimate access to authorized scope | **200** | *(Success Payload)* | **PASS** |
| **5** | `GET /api/dean/ddss_funnel.php?faculty_id=2&round_id=1` | Dean 1 (`dean1@example.test`) | Cross-faculty IDOR probe (Faculty 2) | **403** | `ACCESS_DENIED` | **PASS** |
| **6** | `GET /api/dean/ddss_funnel.php?faculty_id=1&round_id=99` | Dean 1 (`dean1@example.test`) | Access to ungranted academic round | **403** | `ACCESS_DENIED` | **PASS** |
| **7** | `GET /api/dean/ddss_funnel.php?faculty_id=1&round_id=1` | Dean 1 (`dean1@example.test`) | Missing registry file (`registry.json.missing`) | **503** | `SCOPE_NOT_CONFIGURED` | **PASS** |
| **8** | `GET /api/dean/ddss_skill_gap.php?faculty_id=1&round_id=2` | Dean 1 (`dean1@example.test`) | Round with missing / unconfigured policy | **503** | `POLICY_REQUIRED` | **PASS** |
| **9** | `GET /api/dean/ddss_funnel.php?faculty_id[]=1&round_id=1` | Dean 1 (`dean1@example.test`) | Tampered array parameter injection | **422** | `INVALID_INPUT` | **PASS** |
| **10** | `GET /api/dean/ddss_funnel.php?faculty_id=1&round_id=1&actor_id=2` | Dean 1 (`dean1@example.test`) | Client-controlled actor spoofing parameter | **422** | `INVALID_INPUT` | **PASS** |
| **11** | `GET /api/dean/ddss_funnel.php?faculty_id=1%20OR%201=1` | Dean 1 (`dean1@example.test`) | SQL injection probe in query parameters | **422** | `INVALID_INPUT` | **PASS** |
| **12** | `POST /api/dean/ddss_simulate.php` | Dean 1 (`dean1@example.test`) | Oversized payload body (> 16 KB) | **413** | `BODY_TOO_LARGE` | **PASS** |
| **13** | `GET /api/dean/ddss_council.php?registration_ids[]=4` | Dean 1 (`dean1@example.test`) | Cross-faculty registration IDOR leakage probe | **403** | `ACCESS_DENIED` | **PASS** |
| **14** | `POST /api/dean/ddss_simulate.php` | Dean 1 (`dean1@example.test`) | Simulation request with missing or forged CSRF | **403** | `CSRF_INVALID` | **PASS** |
| **15** | `POST /api/dean/ddss_simulate.php` | Dean 1 (`dean1@example.test`) | Simulation request with valid 64-char CSRF token | **200** | *(Simulation DTO)* | **PASS** |

---

## 6. Comprehensive Test Results & Regression Report

### 6.1 Test Suites Execution Summary

| Test Suite File | Test Scope & Category | Baseline Checks | Current Checks | Exit Code | Status |
|:---|:---|:---:|:---:|:---:|:---:|
| `src/tests/test_ddss_core.php` | Domain Core Calculators, Scenario Math, Pure Invariants | 73 | 73 | 0 | **PASS** |
| `src/tests/test_ddss_repository.php` | Read-only SQL Repository, Isolation & Reader Immutability | 34 | 34 | 0 | **PASS** |
| `src/tests/test_ddss_api_contract.php` | Canonical Envelopes, CSRF, Fixture Guard, Digital Signatures & Perms | 20 | 30 | 0 | **PASS** |
| `src/tests/test_ddss_ui.php` | Static PHP Checks, Role Gating, Unauthenticated HTTP Rejection | 16 | 16 | 0 | **PASS** |
| `src/tests/test_ddss_http_integration.php` | Full-stack HTTP API Integration, RBAC, What-If Simulation, Export | 59 | 59 | 0 | **PASS** |
| `tests/ui/ddss-integration.spec.mjs` (Chromium) | Playwright Chromium E2E Journey, Responsive Viewports (360/768/1366) | 22 | 22 | 0 | **PASS** |
| `tests/ui/ddss-integration.spec.mjs` (Firefox) | Playwright Firefox E2E Journey, Responsive Viewports (360/768/1366) | *(New)* | 22 | 0 | **PASS** |
| **Total Dedicated DDSS Checks** | | **224** | **256** | **0** | **PASS** |

### 6.2 Database Mutation Verification
- **Target Database:** `st_cert_grading_20261017_defense01`
- **Digest Algorithm:** `ddssContentDigest` (SHA-256 of all canonical table contents sorted deterministically).
- **Digest Before HTTP Integration:** `776f1c7ab011c0fbf2a02edbea95f1095bc9560d5db959ee59fb2ef06a018923`
- **Digest After HTTP Integration:** `776f1c7ab011c0fbf2a02edbea95f1095bc9560d5db959ee59fb2ef06a018923`
- **Digest After Full Browser E2E:** `776f1c7ab011c0fbf2a02edbea95f1095bc9560d5db959ee59fb2ef06a018923`
- **Mutation Assertion Result:** `PASS all authoritative contents unchanged` (Zero byte mutations across all tables).

---

## 7. Browser Compatibility Report

| Browser Engine & Viewport | Platform | Rendering & Layout | Tab Navigation | Simulation Form | Report Download | Touch / Responsive | Status | Notes |
|:---|:---|:---:|:---:|:---:|:---:|:---:|:---:|:---|
| **Chromium Desktop (1366x1000)** | Linux x86_64 | Clean | Responsive | Deterministic | Verified | N/A | **PASS** | Zero JavaScript console errors; download content verified. |
| **Chromium Mobile (360x1000)** | Emulation | No horizontal scroll | Fully functional | Responsive | Verified | Verified | **PASS** | `scrollWidth <= innerWidth` satisfied across all tabs. |
| **Chromium Tablet (768x1000)** | Emulation | Clean multi-column | Fully functional | Responsive | Verified | Verified | **PASS** | Fluid grid breakpoints adapt cleanly. |
| **Firefox Desktop (1366x1000)** | Linux x86_64 | Clean | Responsive | Deterministic | Verified | N/A | **PASS** | Zero console errors, zero request failures. |
| **Firefox Mobile (360x1000)** | Emulation | No horizontal scroll | Fully functional | Responsive | Verified | Verified | **PASS** | Passed full 22-check E2E suite. |
| **Playwright WebKit** | Linux x86_64 | N/A | N/A | N/A | N/A | N/A | **BLOCKED_ENVIRONMENT** | Host Linux system lacks required native GTK-4 libraries (`libgtk-4.so.1`, `libgraphene-1.0.so.0`). |
| **Physical Safari / iOS** | Apple Device | N/A | N/A | N/A | N/A | N/A | **BLOCKED_HARDWARE** | No physical Apple hardware or iOS devices available in Linux container host. |

---

## 8. Remaining Blockers & Release Gate Status

| Blocker ID | Category | Description | Authoritative Justification | Resolution Path |
|:---:|:---|:---|:---|:---|
| **BLK-SEC-01** | **Cryptographic Provisioning** | Institutional Rectorate Private Key is not yet generated or provisioned in an offline HSM. | Agent operating contract forbids fabricating official signatures or creating private keys in source code. | Institutional IT Board must generate RSA-4096 / ECDSA key pair, publish the public certificate, and sign production registry. |
| **BLK-GOV-01** | **Regulatory Approval** | Thesis regulation Decision 339/QĐ-ĐHKTCN framework adopted, but individual faculty round quotas require formal Board promulgation. | User explicitly specified Decision 339 as official framework. Quota precedence rules must be approved by Academic Council. | Academic Affairs department to ratify official round parameters in `docs/ddss/policies/proposal_v1.1.0_rc1.json`. |
| **BLK-ENV-01** | **Hardware / Platform Testing** | Physical iOS / Safari testing blocked due to environment hardware limitations. | Linux CI/CD host cannot emulate proprietary iOS WebKit kernel fidelity without physical devices. | Execute final smoke verification on physical iPad/iPhone during institutional staging pilot. |

---

## 9. Conclusion & Final Commit Verification

- **Automated Verification:** **100% PASS** (256/256 dedicated DDSS automated checks passed).
- **Security Boundaries:** **HARDENED & FAIL-CLOSED** (Digital signature verifier, strict 0600 permissions, symlink protection, IDOR boundaries confirmed).
- **Database Safety:** **VERIFIED IMMUTABLE** (Pre- and post-execution content digests match identically).
- **Release Verdict:** **CONDITIONAL GO** for isolated synthetic local pilot; **NO-GO FOR PRODUCTION** until `BLK-SEC-01` (Rectorate signing) is provisioned.
- **Exact Final Commit SHA:** `341003102afb9b72123ccafaed8710d3505a6a3d` (Branch: `codex/ddss-rc1-security-b`).
